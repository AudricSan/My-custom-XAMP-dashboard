<?php

namespace App\Models;

/**
 * Modèle pour gérer les informations système (optimisé avec cache court + sonde unique).
 */
class SystemInfo
{
    private const CACHE_FILE = __DIR__ . '/../../storage/cache/sysinfo.json';
    private const STATS_TTL = 20; // secondes pour CPU / RAM
    private const DB_TTL = 30;    // secondes pour version MySQL / MariaDB

    /**
     * Récupère toutes les informations système.
     *
     * @param bool $includeDb     Interroger MySQL/MariaDB (inutile pour le polling CPU/RAM).
     * @param bool $allowSlowProbe Autoriser l'appel PowerShell si le cache est expiré.
     */
    public static function getAll(bool $includeDb = true, bool $allowSlowProbe = true): array
    {
        $phpVersion = phpversion();
        $hostname = gethostname();
        $os = php_uname();

        // Informations disque (instantané)
        $htdocsPath = defined('HTDOCS_PATH') ? HTDOCS_PATH : dirname(__DIR__, 3);
        $disk_total = @disk_total_space($htdocsPath) ?: 0;
        $disk_free = @disk_free_space($htdocsPath) ?: 0;
        $disk_used = max(0, $disk_total - $disk_free);
        $disk_percent = $disk_total > 0 ? round($disk_used / $disk_total * 100, 1) : 0;
        $disk_total_gb = round($disk_total / 1024 / 1024 / 1024, 2);
        $disk_free_gb = round($disk_free / 1024 / 1024 / 1024, 2);
        $disk_used_gb = round($disk_used / 1024 / 1024 / 1024, 2);

        // CPU & RAM avec cache court (évite 2× powershell.exe à chaque chargement)
        $stats = self::getCachedSystemStats($allowSlowProbe);

        // Informations serveur (instantané)
        $apacheVersion = self::getApacheVersion();
        $serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'N/A';

        // Informations base de données avec cache court
        $db_info = $includeDb
            ? self::getCachedDatabaseInfo()
            : ['mysql_version' => '', 'mysql_port' => '', 'mariadb_version' => '', 'mariadb_port' => ''];

        return [
            'hostname' => $hostname,
            'os' => $os,
            'phpVersion' => $phpVersion,
            'disk_total_gb' => $disk_total_gb,
            'disk_free_gb' => $disk_free_gb,
            'disk_used_gb' => $disk_used_gb,
            'disk_percent' => $disk_percent,
            'mem_total' => $stats['mem_total'],
            'mem_free' => $stats['mem_free'],
            'mem_percent' => $stats['mem_percent'],
            'cpu_percent' => $stats['cpu_percent'],
            'apacheVersion' => $apacheVersion,
            'serverSoftware' => $serverSoftware,
            'mysqlVersion' => $db_info['mysql_version'],
            'mysqlPort' => $db_info['mysql_port'],
            'mariadbVersion' => $db_info['mariadb_version'],
            'mariadbPort' => $db_info['mariadb_port'],
        ];
    }

    /**
     * Retourne CPU / RAM depuis le cache si frais, sinon lance UNE seule sonde OS.
     */
    private static function getCachedSystemStats(bool $allowSlowProbe = true): array
    {
        $cache = self::loadCache();
        $now = time();

        if (isset($cache['stats'], $cache['stats_at']) && ($now - (int)$cache['stats_at']) < self::STATS_TTL) {
            return $cache['stats'];
        }

        if (!$allowSlowProbe && isset($cache['stats'])) {
            return $cache['stats'];
        }

        if (!$allowSlowProbe) {
            return [
                'mem_total' => '',
                'mem_free' => '',
                'mem_percent' => null,
                'cpu_percent' => null,
            ];
        }

        $stats = self::probeSystemStats();
        $cache['stats'] = $stats;
        $cache['stats_at'] = $now;
        self::saveCache($cache);

        return $stats;
    }

    /**
     * Récupère RAM + CPU en UNE seule commande sur Windows.
     */
    private static function probeSystemStats(): array
    {
        $result = [
            'mem_total' => '',
            'mem_free' => '',
            'mem_percent' => null,
            'cpu_percent' => null,
        ];

        if (stristr(PHP_OS, 'WIN')) {
            $cmd = 'powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -Command "'
                . '$os=Get-CimInstance Win32_OperatingSystem;'
                . '$cpu=(Get-CimInstance Win32_Processor|Measure-Object LoadPercentage -Average).Average;'
                . '[PSCustomObject]@{t=$os.TotalVisibleMemorySize;f=$os.FreePhysicalMemory;c=$cpu}|ConvertTo-Json -Compress" 2>NUL';
            $output = [];
            @exec($cmd, $output);
            $data = @json_decode(implode('', $output), true);

            if (is_array($data)) {
                if (isset($data['t'], $data['f']) && $data['t'] > 0) {
                    $totalKb = (float)$data['t'];
                    $freeKb = (float)$data['f'];
                    $usedKb = max(0, $totalKb - $freeKb);
                    $result['mem_total'] = round($totalKb / 1024 / 1024, 2) . ' Go';
                    $result['mem_free'] = round($freeKb / 1024 / 1024, 2) . ' Go';
                    $result['mem_percent'] = round(($usedKb / $totalKb) * 100, 1);
                }
                if (isset($data['c']) && is_numeric($data['c'])) {
                    $result['cpu_percent'] = round((float)$data['c'], 1);
                }
            }
            return $result;
        }

        // Linux / macOS
        if (is_readable('/proc/meminfo')) {
            $meminfo = (string)@file_get_contents('/proc/meminfo');
            $total = $available = 0;
            if (preg_match('/MemTotal:\s+(\d+)/', $meminfo, $m)) {
                $total = (int)$m[1];
                $result['mem_total'] = round($total / 1024 / 1024, 2) . ' Go';
            }
            if (preg_match('/MemAvailable:\s+(\d+)/', $meminfo, $m)) {
                $available = (int)$m[1];
                $result['mem_free'] = round($available / 1024 / 1024, 2) . ' Go';
            }
            if ($total > 0) {
                $result['mem_percent'] = round((($total - $available) / $total) * 100, 1);
            }
        }

        $current = self::readProcStat();
        if ($current && isset($_SESSION['last_cpu_stat'])) {
            $result['cpu_percent'] = self::calculateCpuPercent($_SESSION['last_cpu_stat'], $current);
        }
        $_SESSION['last_cpu_stat'] = $current;

        return $result;
    }

    private static function readProcStat(): ?array
    {
        if (!is_readable('/proc/stat')) {
            return null;
        }

        $stat = (string)@file_get_contents('/proc/stat');
        if (preg_match('/^cpu\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)/m', $stat, $m)) {
            return [
                'user' => (int)$m[1],
                'nice' => (int)$m[2],
                'system' => (int)$m[3],
                'idle' => (int)$m[4],
            ];
        }

        return null;
    }

    private static function calculateCpuPercent(array $prev, array $current): ?float
    {
        $total_diff = array_sum($current) - array_sum($prev);
        $idle_diff = $current['idle'] - $prev['idle'];

        if ($total_diff <= 0) {
            return null;
        }

        return round((($total_diff - $idle_diff) / $total_diff) * 100, 1);
    }

    private static function getApacheVersion(): string
    {
        if (!isset($_SERVER['SERVER_SOFTWARE'])) {
            return 'N/A';
        }

        if ($matches = preg_split('/(?<=\))\s.*$/', $_SERVER['SERVER_SOFTWARE'])) {
            return $matches[0];
        }

        return $_SERVER['SERVER_SOFTWARE'];
    }

    /**
     * Récupère les infos DB avec cache court (évite un timeout bloquant à chaque refresh).
     */
    private static function getCachedDatabaseInfo(): array
    {
        $cache = self::loadCache();
        $now = time();

        if (isset($cache['db'], $cache['db_at']) && ($now - (int)$cache['db_at']) < self::DB_TTL) {
            return $cache['db'];
        }

        $db = self::getDatabaseInfo();
        $cache['db'] = $db;
        $cache['db_at'] = $now;
        self::saveCache($cache);

        return $db;
    }

    private static function getDatabaseInfo(): array
    {
        $mysqlVersion = '';
        $mariadbVersion = '';
        $mysqlPort = '';
        $mariadbPort = '';

        if (function_exists('mysqli_connect')) {
            $dbHost = defined('DB_HOST') ? DB_HOST : '127.0.0.1';
            $dbUser = defined('DB_USER') ? DB_USER : 'root';
            $dbPass = defined('DB_PASS') ? DB_PASS : '';
            $dbPort = defined('DB_PORT') ? DB_PORT : '3306';

            // Test TCP rapide (0.3s) avant mysqli pour éviter tout blocage si MySQL est arrêté
            $errno = 0;
            $errstr = '';
            $socket = @fsockopen($dbHost, (int)$dbPort, $errno, $errstr, 0.3);
            if ($socket === false) {
                return [
                    'mysql_version' => '',
                    'mysql_port' => '',
                    'mariadb_version' => '',
                    'mariadb_port' => '',
                ];
            }
            fclose($socket);

            try {
                $mysqli = mysqli_init();
                if ($mysqli) {
                    mysqli_options($mysqli, MYSQLI_OPT_CONNECT_TIMEOUT, 1);
                    mysqli_report(MYSQLI_REPORT_OFF);
                    $connected = @mysqli_real_connect($mysqli, $dbHost, $dbUser, $dbPass, '', (int)$dbPort);
                } else {
                    $connected = false;
                }
            } catch (\Throwable $e) {
                $connected = false;
            }

            if ($connected) {
                $server_info = mysqli_get_server_info($mysqli);
                $host_info = mysqli_get_host_info($mysqli);
                $port = preg_match('/:(\d+)/', $host_info, $matches) ? $matches[1] : $dbPort;

                if (stripos($server_info, 'mariadb') !== false) {
                    $mariadbVersion = $server_info;
                    $mariadbPort = $port;
                }

                if (stripos($server_info, 'mysql') !== false || stripos($server_info, 'mariadb') === false) {
                    $mysqlVersion = $server_info;
                    $mysqlPort = $port;
                }

                mysqli_close($mysqli);
            }
        }

        return [
            'mysql_version' => $mysqlVersion,
            'mysql_port' => $mysqlPort,
            'mariadb_version' => $mariadbVersion,
            'mariadb_port' => $mariadbPort,
        ];
    }

    private static function loadCache(): array
    {
        if (!is_file(self::CACHE_FILE)) {
            return [];
        }
        $raw = @file_get_contents(self::CACHE_FILE);
        if ($raw === false) {
            return [];
        }
        $data = @json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    private static function saveCache(array $data): void
    {
        $dir = dirname(self::CACHE_FILE);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents(self::CACHE_FILE, json_encode($data), LOCK_EX);
    }
}

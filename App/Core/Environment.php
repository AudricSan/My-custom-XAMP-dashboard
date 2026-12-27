<?php

namespace App\Core;

/**
 * Détection et configuration de la double architecture XAMPP / WAMP.
 */
class Environment
{
    public const DEFAULT_HTDOCS = 'D:/audri/Documents/AudricDev';
    public const DEFAULT_XAMPP_ROOT = 'D:/audri/Xamp';
    public const DEFAULT_WAMP_ROOT = 'D:/audri/Wamp';

    private static ?array $preferences = null;

    /**
     * Chemin vers le fichier de préférences utilisateur (JSON).
     */
    public static function preferencesPath(): string
    {
        return dirname(__DIR__, 2) . '/storage/settings.json';
    }

    /**
     * Charge les préférences utilisateur (stack forcé, modules activés, etc.).
     */
    public static function loadPreferences(bool $refresh = false): array
    {
        if (self::$preferences !== null && !$refresh) {
            return self::$preferences;
        }

        $defaults = [
            'stack_override' => 'auto', // 'auto' | 'xampp' | 'wamp'
            'xampp_root' => self::DEFAULT_XAMPP_ROOT,
            'wamp_root' => self::DEFAULT_WAMP_ROOT,
            'shared_vhosts_path' => dirname(__DIR__, 2) . '/storage/shared/httpd-vhosts.conf',
            'shared_crt_path' => dirname(__DIR__, 2) . '/storage/shared/crt',
            'disabled_modules' => [],
        ];

        $path = self::preferencesPath();
        if (is_file($path)) {
            $raw = @file_get_contents($path);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $defaults = array_merge($defaults, $decoded);
                }
            }
        }

        if (!is_array($defaults['disabled_modules'])) {
            $defaults['disabled_modules'] = [];
        }

        self::$preferences = $defaults;
        return self::$preferences;
    }

    /**
     * Sauvegarde les préférences utilisateur.
     */
    public static function savePreferences(array $updates): bool
    {
        $prefs = array_merge(self::loadPreferences(), $updates);
        $path = self::preferencesPath();
        $dir = dirname($path);

        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return false;
        }

        $json = json_encode($prefs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }

        $ok = file_put_contents($path, $json, LOCK_EX) !== false;
        if ($ok) {
            self::$preferences = $prefs;
        }
        return $ok;
    }

    /**
     * Détecte le stack actif ('xampp' ou 'wamp').
     */
    public static function activeStack(): string
    {
        $prefs = self::loadPreferences();
        $override = strtolower((string)($prefs['stack_override'] ?? 'auto'));

        if ($override === 'xampp' || $override === 'wamp') {
            return $override;
        }

        // Détection via variable d'environnement Apache (SetEnv APP_ENV xampp|wamp)
        $envApp = strtolower((string)($_SERVER['APP_ENV'] ?? getenv('APP_ENV') ?: ''));
        if ($envApp === 'wamp' || $envApp === 'xampp') {
            return $envApp;
        }

        // Détection via PHP_BINARY ou SERVER_SOFTWARE
        $phpBin = str_replace('\\', '/', strtolower(PHP_BINARY));
        if (str_contains($phpBin, '/wamp')) {
            return 'wamp';
        }
        if (str_contains($phpBin, '/xamp')) {
            return 'xampp';
        }

        $software = strtolower((string)($_SERVER['SERVER_SOFTWARE'] ?? ''));
        if (str_contains($software, 'wamp')) {
            return 'wamp';
        }

        // Par défaut : XAMPP (stack principal)
        return 'xampp';
    }

    /**
     * Libellé lisible du stack actif.
     */
    public static function activeStackLabel(): string
    {
        return self::activeStack() === 'wamp' ? 'WAMP' : 'XAMPP';
    }

    /**
     * Racine du stack actif.
     */
    public static function stackRoot(?string $stack = null): string
    {
        $prefs = self::loadPreferences();
        $stack = $stack ?? self::activeStack();

        $root = $stack === 'wamp'
            ? ($prefs['wamp_root'] ?? self::DEFAULT_WAMP_ROOT)
            : ($prefs['xampp_root'] ?? self::DEFAULT_XAMPP_ROOT);

        return rtrim(str_replace('\\', '/', (string)$root), '/');
    }

    /**
     * Dossier racine partagé des projets (htdocs / www).
     */
    public static function htdocsPath(): string
    {
        return rtrim(str_replace('\\', '/', dirname(__DIR__, 3)), '/');
    }

    /**
     * Fichier httpd-vhosts.conf partagé entre XAMPP et WAMP.
     */
    public static function sharedVhostsPath(): string
    {
        $prefs = self::loadPreferences();
        return str_replace('\\', '/', (string)$prefs['shared_vhosts_path']);
    }

    /**
     * Dossier des certificats SSL partagés.
     */
    public static function sharedCertsPath(): string
    {
        $prefs = self::loadPreferences();
        return rtrim(str_replace('\\', '/', (string)$prefs['shared_crt_path']), '/');
    }

    /**
     * Fichier Apache partagé (directives communes XAMPP / WAMP).
     */
    public static function sharedApacheConfPath(): string
    {
        return dirname(self::sharedVhostsPath()) . '/httpd-shared.conf';
    }

    /**
     * Fichier PHP portable partagé (directives communes XAMPP / WAMP).
     */
    public static function sharedPhpIniPath(): string
    {
        return dirname(self::sharedVhostsPath()) . '/php-shared.ini';
    }

    /**
     * Dossier des logs Apache selon le stack actif.
     */
    public static function apacheLogsPath(?string $stack = null): string
    {
        $stack = $stack ?? self::activeStack();
        $root = self::stackRoot($stack);

        if ($stack === 'wamp') {
            return $root . '/logs';
        }

        return $root . '/apache/logs';
    }

    /**
     * Chemin du fichier error.log Apache selon le stack actif.
     */
    public static function apacheErrorLogFile(?string $stack = null): string
    {
        $stack = $stack ?? self::activeStack();
        $dir = self::apacheLogsPath($stack);
        return $stack === 'wamp' ? $dir . '/apache_error.log' : $dir . '/error.log';
    }

    /**
     * Chemin du fichier access.log Apache selon le stack actif.
     */
    public static function apacheAccessLogFile(?string $stack = null): string
    {
        $dir = self::apacheLogsPath($stack);
        return $dir . '/access.log';
    }

    /**
     * Chemin du fichier de log PHP selon le stack actif.
     */
    public static function phpErrorLogFile(?string $stack = null): string
    {
        $stack = $stack ?? self::activeStack();
        $root = self::stackRoot($stack);

        if ($stack === 'wamp') {
            return $root . '/logs/php_error.log';
        }

        return $root . '/php/logs/php_error_log';
    }

    /**
     * Dossier Apache natif du stack (pour référence / Include).
     */
    public static function nativeVhostsPath(?string $stack = null): string
    {
        $stack = $stack ?? self::activeStack();
        $root = self::stackRoot($stack);

        if ($stack === 'wamp') {
            $apacheDirs = @glob($root . '/bin/apache/apache*', GLOB_ONLYDIR) ?: [];
            rsort($apacheDirs, SORT_NATURAL);
            if (!empty($apacheDirs)) {
                return str_replace('\\', '/', $apacheDirs[0]) . '/conf/extra/httpd-vhosts.conf';
            }
            return $root . '/bin/apache/apache*/conf/extra/httpd-vhosts.conf';
        }

        return $root . '/apache/conf/extra/httpd-vhosts.conf';
    }

    /**
     * Vérifie réellement l'accès en écriture (contourne les faux négatifs is_writable sous Windows).
     */
    public static function isFileWritable(string $path): bool
    {
        if (is_writable($path)) {
            return true;
        }
        if (is_file($path)) {
            $handle = @fopen($path, 'ab');
            if ($handle !== false) {
                fclose($handle);
                return true;
            }
        }
        return false;
    }

    /**
     * Retourne un résumé diagnostique des chemins résolus.
     */
    public static function summary(): array
    {
        $stack = self::activeStack();
        $prefs = self::loadPreferences();

        return [
            'stack' => $stack,
            'stack_label' => self::activeStackLabel(),
            'stack_override' => $prefs['stack_override'] ?? 'auto',
            'htdocs_path' => self::htdocsPath(),
            'xampp_root' => self::stackRoot('xampp'),
            'wamp_root' => self::stackRoot('wamp'),
            'shared_vhosts_path' => self::sharedVhostsPath(),
            'shared_vhosts_exists' => is_file(self::sharedVhostsPath()),
            'shared_vhosts_writable' => self::isFileWritable(self::sharedVhostsPath()),
            'shared_crt_path' => self::sharedCertsPath(),
            'shared_apache_conf' => self::sharedApacheConfPath(),
            'shared_apache_conf_exists' => is_file(self::sharedApacheConfPath()),
            'shared_php_ini' => self::sharedPhpIniPath(),
            'shared_php_ini_exists' => is_file(self::sharedPhpIniPath()),
            'apache_logs_path' => self::apacheLogsPath($stack),
            'apache_error_log' => self::apacheErrorLogFile($stack),
            'apache_access_log' => self::apacheAccessLogFile($stack),
            'php_error_log' => self::phpErrorLogFile($stack),
            'native_vhosts_xampp' => self::nativeVhostsPath('xampp'),
            'native_vhosts_wamp' => self::nativeVhostsPath('wamp'),
        ];
    }
}

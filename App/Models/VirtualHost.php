<?php

namespace App\Models;

/**
 * Modèle pour gérer les VirtualHosts Apache de façon sûre (partagé XAMPP / WAMP).
 * Préserve systématiquement les commentaires, _default_:80 et tous les autres blocs.
 */
class VirtualHost
{
    /**
     * Retourne le chemin du fichier httpd-vhosts.conf configuré.
     */
    public static function configPath(): string
    {
        return defined('VHOSTS_CONF') ? VHOSTS_CONF : '';
    }

    /**
     * Parse le fichier en segments ordonnés ('raw' ou 'vhost') pour réécriture sans perte.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function parseSegments(): array
    {
        $vhostsConf = self::configPath();
        if ($vhostsConf === '' || !is_file($vhostsConf)) {
            return [];
        }

        $content = @file_get_contents($vhostsConf);
        if ($content === false) {
            return [];
        }
        // Normaliser les fins de ligne en LF pour un parsing fiable
        $lines = preg_split("/(\r\n|\n|\r)/", $content, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($lines === false) {
            return [];
        }

        $segments = [];
        $rawBuffer = '';
        $inVhost = false;
        $blockBuffer = '';
        $current = [];

        $count = count($lines);
        for ($i = 0; $i < $count; $i += 2) {
            $lineText = $lines[$i];
            $eol = $lines[$i + 1] ?? '';
            $fullLine = $lineText . $eol;
            $trim = trim($lineText);

            if (!$inVhost && preg_match('/^<VirtualHost\s+([^>]+)>/i', $trim, $m)) {
                if ($rawBuffer !== '') {
                    $segments[] = ['type' => 'raw', 'content' => $rawBuffer];
                    $rawBuffer = '';
                }

                $addr = trim($m[1]);
                $host = $addr;
                $port = 80;
                if (preg_match('/^([^:]+):(\d+)$/', $addr, $am)) {
                    $host = $am[1];
                    $port = (int)$am[2];
                }

                $inVhost = true;
                $blockBuffer = $fullLine;
                $current = [
                    'type' => 'vhost',
                    'addr' => $addr,
                    'ip' => $host,
                    'port' => $port,
                    'servername' => '',
                    'serveralias' => '',
                    'documentroot' => '',
                    'app_env' => '',
                    'editable' => (bool)preg_match('/^127\.0\.0\.(\d{1,3})$/', $host),
                    'block' => '',
                ];
                continue;
            }

            if ($inVhost) {
                $blockBuffer .= $fullLine;

                if (preg_match('/^ServerName\s+(.+)/i', $trim, $sm)) {
                    $current['servername'] = trim($sm[1]);
                } elseif (preg_match('/^ServerAlias\s+(.+)/i', $trim, $sam)) {
                    $current['serveralias'] = trim($sam[1]);
                } elseif (preg_match('/^DocumentRoot\s+"?([^"]+)"?/i', $trim, $dm)) {
                    $current['documentroot'] = trim($dm[1]);
                } elseif (preg_match('/^SetEnv\s+APP_ENV\s+(.+)/i', $trim, $em)) {
                    $current['app_env'] = trim($em[1]);
                }

                if (preg_match('/^<\/VirtualHost>/i', $trim)) {
                    $current['block'] = $blockBuffer;
                    $segments[] = $current;
                    $inVhost = false;
                    $blockBuffer = '';
                    $current = [];
                }
            } else {
                $rawBuffer .= $fullLine;
            }
        }

        if ($rawBuffer !== '') {
            $segments[] = ['type' => 'raw', 'content' => $rawBuffer];
        }
        if ($inVhost && $blockBuffer !== '') {
            $segments[] = ['type' => 'raw', 'content' => $blockBuffer];
        }

        return $segments;
    }

    /**
     * Récupère la liste simple des VirtualHosts.
     */
    public static function getAll(): array
    {
        $list = [];
        foreach (self::getAllDetailed() as $vh) {
            $host = $vh['ip'] === '_default_' ? 'localhost' : $vh['ip'];
            $url = 'http://' . $host . ($vh['port'] !== 80 ? ':' . $vh['port'] : '') . '/';
            $list[] = [
                'url' => $url,
                'name' => $vh['servername'] !== '' ? $vh['servername'] : $vh['addr'],
            ];
        }
        return $list;
    }

    /**
     * Récupère la liste détaillée de TOUS les VirtualHosts.
     */
    public static function getAllDetailed(): array
    {
        $vhosts = [];
        foreach (self::parseSegments() as $seg) {
            if ($seg['type'] === 'vhost') {
                $vhosts[] = $seg;
            }
        }
        return $vhosts;
    }

    /**
     * Trouve la prochaine IP disponible dans la plage 127.0.0.X (à partir de .10 ou libre).
     */
    public static function getNextAvailableIp(): string
    {
        $used = [];
        foreach (self::getAllDetailed() as $vh) {
            if (preg_match('/^127\.0\.0\.(\d{1,3})$/', $vh['ip'], $m)) {
                $used[(int)$m[1]] = true;
            }
        }

        for ($i = 2; $i <= 254; $i++) {
            if (!isset($used[$i])) {
                return "127.0.0.$i";
            }
        }

        return '127.0.0.2';
    }

    /**
     * Vérifie si une paire IP:Port est valide.
     */
    public static function isValidIp(string $ip): bool
    {
        if (!preg_match('/^127\.0\.0\.(\d{1,3})$/', $ip, $m)) {
            return false;
        }
        $octet = (int)$m[1];
        return $octet >= 1 && $octet <= 254;
    }

    /**
     * Vérifie si un ServerName est valide.
     */
    public static function isValidServerName(string $name): bool
    {
        return (bool)preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]*$/', $name);
    }

    /**
     * Construit un bloc Apache <VirtualHost> propre.
     */
    public static function buildBlock(
        string $servername,
        string $documentroot,
        string $ip,
        int $port = 80,
        string $appEnv = '',
        string $serveralias = ''
    ): string {
        $docRoot = rtrim(str_replace('\\', '/', $documentroot), '/');
        $lines = [];
        $lines[] = "<VirtualHost {$ip}:{$port}>";
        $lines[] = "  ServerName {$servername}";
        if ($serveralias !== '') {
            $lines[] = "  ServerAlias {$serveralias}";
        }
        $lines[] = "  DocumentRoot \"{$docRoot}\"";
        if ($appEnv !== '') {
            $lines[] = "  SetEnv APP_ENV {$appEnv}";
        }
        $lines[] = "  <Directory \"{$docRoot}\">";
        $lines[] = "    Options +FollowSymLinks";
        $lines[] = "    AllowOverride All";
        $lines[] = "    Require local";
        $lines[] = "  </Directory>";
        $lines[] = "</VirtualHost>";

        return implode("\n", $lines) . "\n";
    }

    /**
     * Crée ou met à jour un VirtualHost sans écraser les autres blocs ni commentaires.
     *
     * @return array{ok: bool, error?: string}
     */
    public static function save(
        string $servername,
        string $documentroot,
        string $ip,
        bool $editMode = false,
        int $port = 80,
        string $appEnv = '',
        string $serveralias = '',
        string $originalIp = '',
        int $originalPort = 80
    ): array {
        $vhostsConf = self::configPath();
        if ($vhostsConf === '') {
            return ['ok' => false, 'error' => 'Chemin VHOSTS_CONF non défini.'];
        }

        $dir = dirname($vhostsConf);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return ['ok' => false, 'error' => "Impossible de créer le dossier : $dir"];
        }

        if (!is_file($vhostsConf)) {
            @file_put_contents($vhostsConf, "# Virtual Hosts\n#\n");
        }

        if (!self::isValidIp($ip)) {
            return ['ok' => false, 'error' => 'Adresse IP invalide (attendu : 127.0.0.1 à 127.0.0.254).'];
        }

        if ($port < 1 || $port > 65535) {
            return ['ok' => false, 'error' => 'Port invalide (1 à 65535).'];
        }

        if (!self::isValidServerName($servername)) {
            return ['ok' => false, 'error' => 'ServerName invalide (lettres, chiffres, points et tirets uniquement).'];
        }

        $docRootNorm = rtrim(str_replace('\\', '/', $documentroot), '/');
        if ($docRootNorm === '' || !is_dir($docRootNorm)) {
            return ['ok' => false, 'error' => "Le dossier DocumentRoot n'existe pas : $docRootNorm"];
        }

        $appEnvClean = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($appEnv)) ?? '';
        $aliasClean = preg_replace('/[^a-zA-Z0-9.\s-]/', '', trim($serveralias)) ?? '';

        $segments = self::parseSegments();
        $newBlock = self::buildBlock($servername, $docRootNorm, $ip, $port, $appEnvClean, $aliasClean);

        if ($editMode) {
            $matchIp = $originalIp !== '' ? $originalIp : $ip;
            $matchPort = $originalPort > 0 ? $originalPort : $port;
            $replaced = false;
            $out = '';

            foreach ($segments as $seg) {
                if ($seg['type'] === 'vhost' && $seg['ip'] === $matchIp && (int)$seg['port'] === $matchPort) {
                    $out .= $newBlock;
                    $replaced = true;
                } elseif ($seg['type'] === 'vhost') {
                    $out .= $seg['block'];
                } else {
                    $out .= $seg['content'];
                }
            }

            if (!$replaced) {
                return ['ok' => false, 'error' => "VirtualHost introuvable pour {$matchIp}:{$matchPort}."];
            }

            $written = file_put_contents($vhostsConf, $out, LOCK_EX);
            return $written !== false
                ? ['ok' => true]
                : ['ok' => false, 'error' => "Échec d'écriture dans $vhostsConf"];
        }

        // Vérifier les doublons IP:Port en mode création
        foreach ($segments as $seg) {
            if ($seg['type'] === 'vhost' && $seg['ip'] === $ip && (int)$seg['port'] === $port) {
                return ['ok' => false, 'error' => "Un VirtualHost existe déjà sur {$ip}:{$port}."];
            }
        }

        $written = file_put_contents($vhostsConf, "\n" . $newBlock, FILE_APPEND | LOCK_EX);
        return $written !== false
            ? ['ok' => true]
            : ['ok' => false, 'error' => "Échec d'écriture dans $vhostsConf"];
    }

    /**
     * Supprime un VirtualHost par son IP et son port sans toucher aux autres blocs.
     */
    public static function delete(string $ip, int $port = 80): bool
    {
        $vhostsConf = self::configPath();
        if ($vhostsConf === '' || !is_file($vhostsConf)) {
            return false;
        }

        $segments = self::parseSegments();
        $out = '';
        $deleted = false;

        foreach ($segments as $seg) {
            if ($seg['type'] === 'vhost' && $seg['ip'] === $ip && (int)$seg['port'] === $port) {
                $deleted = true;
                continue;
            }
            $out .= $seg['type'] === 'vhost' ? $seg['block'] : $seg['content'];
        }

        if (!$deleted) {
            return false;
        }

        return file_put_contents($vhostsConf, $out, LOCK_EX) !== false;
    }

    /**
     * Récupère un VirtualHost par son IP et son port.
     */
    public static function findByIpAndPort(string $ip, int $port = 80): ?array
    {
        foreach (self::getAllDetailed() as $vh) {
            if ($vh['ip'] === $ip && (int)$vh['port'] === $port) {
                return $vh;
            }
        }
        return null;
    }

    /**
     * Compatibilité : récupère un VirtualHost par son IP (premier port trouvé).
     */
    public static function findByIp(string $ip): ?array
    {
        foreach (self::getAllDetailed() as $vh) {
            if ($vh['ip'] === $ip) {
                return $vh;
            }
        }
        return null;
    }
}

<?php

namespace App\Models;

/**
 * Modèle pour lire les logs Apache / PHP en toute sécurité.
 */
class ApacheLog
{
    /**
     * Lit les dernières lignes d'un fichier de log autorisé.
     *
     * @return string[]
     */
    public static function tail(string $file, int $limit = 100, array $allowedDirs = []): array
    {
        if (!self::isAllowedLog($file, $allowedDirs)) {
            return [];
        }

        if (!is_file($file)) {
            return [];
        }

        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        return array_slice($lines, -$limit);
    }

    /**
     * Sécurité : restreindre la lecture aux dossiers de logs configurés.
     */
    private static function isAllowedLog(string $file, array $allowedDirs = []): bool
    {
        $real = realpath($file);
        if ($real === false) {
            return false;
        }

        if (empty($allowedDirs) && defined('APACHE_LOGS_PATH')) {
            $allowedDirs = [APACHE_LOGS_PATH];
        }

        $realNorm = strtolower(str_replace('\\', '/', $real));
        foreach ($allowedDirs as $dir) {
            $base = realpath((string)$dir);
            if ($base === false) {
                continue;
            }
            $baseNorm = rtrim(strtolower(str_replace('\\', '/', $base)), '/') . '/';
            if (str_starts_with($realNorm, $baseNorm)) {
                return true;
            }
        }

        return false;
    }
}

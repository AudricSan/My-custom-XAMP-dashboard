<?php

namespace App\Controllers;

use App\Core\Environment;
use App\Helpers\Functions;
use App\Models\ApacheLog;

/**
 * Contrôleur pour la visualisation des logs Apache et PHP (XAMPP / WAMP).
 */
class ApacheLogController
{
    public function index(): void
    {
        $errorLogFile = Environment::apacheErrorLogFile();
        $accessLogFile = Environment::apacheAccessLogFile();
        $phpLogFile = Environment::phpErrorLogFile();

        $logType = (string)($_GET['type'] ?? 'error');
        $allowedTypes = ['error', 'access', 'php'];
        if (!in_array($logType, $allowedTypes, true)) {
            $logType = 'error';
        }

        $lines = isset($_GET['lines']) ? (int)$_GET['lines'] : 50;
        $lines = max(10, min($lines, 1000));

        $logFile = match ($logType) {
            'access' => $accessLogFile,
            'php' => $phpLogFile,
            default => $errorLogFile,
        };

        $allowedDirs = [
            Environment::apacheLogsPath(),
            dirname($phpLogFile),
        ];

        $fileExists = is_file($logFile);
        $logLines = $fileExists ? ApacheLog::tail($logFile, $lines, $allowedDirs) : [];
        $logContent = array_reverse($logLines);
        $fileSize = $fileExists ? $this->formatFileSize((int)filesize($logFile)) : 'N/A';

        Functions::view('pages/logs', [
            'logType' => $logType,
            'logContent' => $logContent,
            'lines' => $lines,
            'fileExists' => $fileExists,
            'fileSize' => $fileSize,
            'errorLogPath' => $errorLogFile,
            'accessLogPath' => $accessLogFile,
            'phpLogPath' => $phpLogFile,
            'stackLabel' => Environment::activeStackLabel(),
        ]);
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' Go';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' Mo';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' Ko';
        }
        return $bytes . ' octets';
    }
}

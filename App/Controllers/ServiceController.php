<?php

namespace App\Controllers;

use App\Core\Environment;
use App\Helpers\Functions;

/**
 * Contrôleur pour la gestion des services (compatible XAMPP et WAMP).
 */
class ServiceController
{
    public function index(): void
    {
        $message = '';
        $messageType = '';

        if (isset($_GET['action'], $_GET['service'])) {
            $result = $this->executeServiceAction((string)$_GET['service'], (string)$_GET['action']);
            $message = $result['message'];
            $messageType = $result['type'];
        }

        $services = $this->getServicesStatus();

        Functions::view('pages/services', [
            'services' => $services,
            'message' => $message,
            'messageType' => $messageType,
            'stackLabel' => Environment::activeStackLabel(),
            'stackRoot' => Environment::stackRoot(),
        ]);
    }

    private function getServicesStatus(): array
    {
        $stack = Environment::activeStack();
        $root = Environment::stackRoot($stack);

        if ($stack === 'wamp') {
            return [
                'apache' => [
                    'name' => 'Apache (WAMP)',
                    'icon' => 'web',
                    'status' => $this->checkProcessStatus('httpd.exe', 'httpd'),
                    'win_service' => 'wampapache64',
                    'start_cmd' => '',
                    'stop_cmd' => '',
                ],
                'mysql' => [
                    'name' => 'MySQL / MariaDB (WAMP)',
                    'icon' => 'storage',
                    'status' => $this->checkProcessStatus('mysqld.exe', 'mysqld'),
                    'win_service' => 'wampmysqld64',
                    'start_cmd' => '',
                    'stop_cmd' => '',
                ],
            ];
        }

        $services = [
            'apache' => [
                'name' => 'Apache',
                'icon' => 'web',
                'status' => $this->checkProcessStatus('httpd.exe', 'httpd'),
                'start_cmd' => $root . '/apache_start.bat',
                'stop_cmd' => $root . '/apache_stop.bat',
            ],
            'mysql' => [
                'name' => 'MySQL / MariaDB',
                'icon' => 'storage',
                'status' => $this->checkProcessStatus('mysqld.exe', 'mysqld'),
                'start_cmd' => $root . '/mysql_start.bat',
                'stop_cmd' => $root . '/mysql_stop.bat',
            ],
        ];

        if (is_file($root . '/filezilla_start.bat')) {
            $services['filezilla'] = [
                'name' => 'FileZilla FTP',
                'icon' => 'cloud_upload',
                'status' => $this->checkProcessStatus('FileZillaServer.exe', 'filezilla'),
                'start_cmd' => $root . '/filezilla_start.bat',
                'stop_cmd' => $root . '/filezilla_stop.bat',
            ];
        }

        if (is_file($root . '/mercury_start.bat')) {
            $services['mercury'] = [
                'name' => 'Mercury Mail',
                'icon' => 'mail',
                'status' => $this->checkProcessStatus('mercury.exe', 'mercury'),
                'start_cmd' => $root . '/mercury_start.bat',
                'stop_cmd' => $root . '/mercury_stop.bat',
            ];
        }

        return $services;
    }

    private function checkProcessStatus(string $winImage, string $unixName): bool
    {
        $output = [];
        if (stristr(PHP_OS, 'WIN')) {
            @exec('tasklist /FI "IMAGENAME eq ' . $winImage . '" 2>NUL', $output);
            foreach ($output as $line) {
                if (stripos($line, $winImage) !== false) {
                    return true;
                }
            }
            return false;
        }

        @exec('pgrep -x ' . escapeshellarg($unixName), $output);
        return !empty($output);
    }

    private function executeServiceAction(string $service, string $action): array
    {
        $services = $this->getServicesStatus();
        if (!isset($services[$service])) {
            return ['message' => 'Service inconnu.', 'type' => 'error'];
        }

        $data = $services[$service];
        $name = $data['name'];

        if (Environment::activeStack() === 'wamp') {
            $svc = $data['win_service'] ?? '';
            if ($svc === '') {
                return ['message' => "Contrôle non disponible pour $name.", 'type' => 'error'];
            }
            return [
                'message' => "Sur WAMP, utilise l'icône Wampserver ou la commande administrateur : net {$action} {$svc}",
                'type' => 'error',
            ];
        }

        if (($action === 'start' || $action === 'restart') && !is_file($data['start_cmd'])) {
            return ['message' => "Script de démarrage introuvable : {$data['start_cmd']}", 'type' => 'error'];
        }
        if (($action === 'stop' || $action === 'restart') && !is_file($data['stop_cmd'])) {
            return ['message' => "Script d'arrêt introuvable : {$data['stop_cmd']}", 'type' => 'error'];
        }

        switch ($action) {
            case 'start':
                $this->executeCommand($data['start_cmd']);
                sleep(2);
                return ['message' => "$name a été démarré.", 'type' => 'success'];
            case 'stop':
                $this->executeCommand($data['stop_cmd']);
                sleep(2);
                return ['message' => "$name a été arrêté.", 'type' => 'success'];
            case 'restart':
                $this->executeCommand($data['stop_cmd']);
                sleep(2);
                $this->executeCommand($data['start_cmd']);
                sleep(2);
                return ['message' => "$name a été redémarré.", 'type' => 'success'];
            default:
                return ['message' => 'Action invalide.', 'type' => 'error'];
        }
    }

    private function executeCommand(string $command): void
    {
        if (stristr(PHP_OS, 'WIN')) {
            pclose(popen('start /B "" "' . $command . '"', 'r'));
        } else {
            exec(escapeshellcmd($command) . ' > /dev/null 2>&1 &');
        }
    }
}

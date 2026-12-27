<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Environment;
use App\Models\Project;
use App\Models\VirtualHost;
use App\Helpers\Functions;

/**
 * Contrôleur pour la gestion des VirtualHosts (partagé XAMPP / WAMP).
 */
class VirtualHostController
{
    public function index(): void
    {
        $defaultIp = VirtualHost::getNextAvailableIp();
        $message = '';
        $messageType = 'success';
        $editVhost = null;

        // Préparation pour édition
        if (isset($_GET['edit']) && VirtualHost::isValidIp((string)$_GET['edit'])) {
            $port = isset($_GET['port']) ? (int)$_GET['port'] : 80;
            $editVhost = VirtualHost::findByIpAndPort((string)$_GET['edit'], $port);
        }

        if (isset($_GET['success'])) {
            $message = 'VirtualHost enregistré avec succès.';
            $messageType = 'success';
        } elseif (isset($_GET['deleted'])) {
            $message = 'VirtualHost supprimé.';
            $messageType = 'success';
        } elseif (isset($_GET['error'])) {
            $message = (string)$_GET['error'];
            $messageType = 'error';
        }

        $existingVhosts = VirtualHost::getAllDetailed();
        $env = Environment::summary();
        $projectFolders = Project::getAll();
        natcasesort($projectFolders);

        $projectOptions = [];
        foreach ($projectFolders as $folder) {
            $base = $env['htdocs_path'] . '/' . $folder;
            $hasPublic = is_dir($base . '/public');
            $projectOptions[] = [
                'name' => $folder,
                'path' => $base,
                'docroot' => $hasPublic ? $base . '/public' : $base,
                'has_public' => $hasPublic,
            ];
        }

        Functions::view('pages/vhost_form', [
            'defaultIp' => $defaultIp,
            'message' => $message,
            'messageType' => $messageType,
            'editVhost' => $editVhost,
            'existingVhosts' => $existingVhosts,
            'env' => $env,
            'projectFolders' => array_values($projectFolders),
            'projectOptions' => $projectOptions,
        ]);
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Functions::redirect('/vhosts');
        }

        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            Functions::redirect('/vhosts?error=' . urlencode('Jeton CSRF invalide. Recharge la page.'));
        }

        $servername = trim((string)($_POST['servername'] ?? ''));
        $documentroot = trim((string)($_POST['documentroot'] ?? ''));
        $ip = trim((string)($_POST['ip'] ?? ''));
        $port = (int)($_POST['port'] ?? 80);
        $appEnv = trim((string)($_POST['app_env'] ?? ''));
        $serveralias = trim((string)($_POST['serveralias'] ?? ''));
        $editMode = isset($_POST['edit_mode']);
        $originalIp = trim((string)($_POST['original_ip'] ?? ''));
        $originalPort = (int)($_POST['original_port'] ?? $port);

        if ($servername === '' || $documentroot === '' || $ip === '') {
            Functions::redirect('/vhosts?error=' . urlencode('Champs obligatoires manquants.'));
        }

        $result = VirtualHost::save(
            $servername,
            $documentroot,
            $ip,
            $editMode,
            $port,
            $appEnv,
            $serveralias,
            $originalIp,
            $originalPort
        );

        if ($result['ok']) {
            Functions::redirect('/vhosts?success=1');
        }

        Functions::redirect('/vhosts?error=' . urlencode($result['error'] ?? 'Écriture impossible.'));
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Functions::redirect('/vhosts');
        }

        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            Functions::redirect('/vhosts?error=' . urlencode('Jeton CSRF invalide.'));
        }

        $ip = trim((string)($_POST['ip'] ?? ''));
        $port = (int)($_POST['port'] ?? 80);
        $redirectTo = (string)($_POST['redirect'] ?? '/vhosts');

        if (!str_starts_with($redirectTo, '/') || str_starts_with($redirectTo, '//')) {
            $redirectTo = '/vhosts';
        }

        if (!VirtualHost::isValidIp($ip)) {
            Functions::redirect('/vhosts?error=' . urlencode('IP invalide.'));
        }

        if (VirtualHost::delete($ip, $port)) {
            $sep = str_contains($redirectTo, '?') ? '&' : '?';
            Functions::redirect($redirectTo . $sep . 'deleted=1');
        }

        Functions::redirect('/vhosts?error=' . urlencode('Impossible de supprimer ce VirtualHost.'));
    }
}

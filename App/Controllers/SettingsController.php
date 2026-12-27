<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Environment;
use App\Core\ModuleManager;
use App\Helpers\Functions;

/**
 * Contrôleur de la page Paramètres : stack actif (auto/xampp/wamp) et activation des modules.
 */
class SettingsController
{
    public function index(): void
    {
        $message = '';
        $messageType = 'success';

        if (isset($_GET['saved'])) {
            $message = 'Paramètres enregistrés.';
        } elseif (isset($_GET['error'])) {
            $message = (string)$_GET['error'];
            $messageType = 'error';
        }

        Functions::view('pages/settings', [
            'modules' => ModuleManager::all(),
            'disabledIds' => ModuleManager::disabledIds(),
            'env' => Environment::summary(),
            'prefs' => Environment::loadPreferences(),
            'message' => $message,
            'messageType' => $messageType,
        ]);
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Functions::redirect('/settings');
        }

        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            Functions::redirect('/settings?error=' . urlencode('Jeton CSRF invalide.'));
        }

        $stackOverride = strtolower((string)($_POST['stack_override'] ?? 'auto'));
        if (!in_array($stackOverride, ['auto', 'xampp', 'wamp'], true)) {
            $stackOverride = 'auto';
        }

        $xamppRoot = trim((string)($_POST['xampp_root'] ?? Environment::DEFAULT_XAMPP_ROOT));
        $wampRoot = trim((string)($_POST['wamp_root'] ?? Environment::DEFAULT_WAMP_ROOT));
        $sharedVhosts = trim((string)($_POST['shared_vhosts_path'] ?? Environment::sharedVhostsPath()));

        $okPrefs = Environment::savePreferences([
            'stack_override' => $stackOverride,
            'xampp_root' => $xamppRoot !== '' ? $xamppRoot : Environment::DEFAULT_XAMPP_ROOT,
            'wamp_root' => $wampRoot !== '' ? $wampRoot : Environment::DEFAULT_WAMP_ROOT,
            'shared_vhosts_path' => $sharedVhosts !== '' ? $sharedVhosts : Environment::sharedVhostsPath(),
        ]);

        $enabledModules = $_POST['modules'] ?? [];
        if (!is_array($enabledModules)) {
            $enabledModules = [];
        }

        $okModules = ModuleManager::saveEnabled($enabledModules);

        if ($okPrefs && $okModules) {
            Functions::redirect('/settings?saved=1');
        }

        Functions::redirect('/settings?error=' . urlencode("Impossible d'écrire dans storage/settings.json."));
    }
}

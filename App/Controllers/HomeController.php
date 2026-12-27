<?php

namespace App\Controllers;

use App\Core\ModuleManager;
use App\Helpers\Functions;

/**
 * Contrôleur pour la page d'accueil (assemble les widgets des modules activés).
 */
class HomeController
{
    public function index(): void
    {
        if (isset($_GET['phpinfo'])) {
            phpinfo();
            exit();
        }

        Functions::view('home', [
            'widgets' => ModuleManager::renderWidgets(),
        ]);
    }
}

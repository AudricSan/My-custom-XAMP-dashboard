<?php

namespace App\Modules\Tools;

use App\Core\ModuleInterface;
use App\Core\ModuleManager;

class Module implements ModuleInterface
{
    public function id(): string { return 'tools'; }
    public function name(): string { return 'Outils'; }
    public function description(): string { return 'Liens rapides : phpinfo(), phpMyAdmin, modules actifs et Paramètres.'; }
    public function icon(): string { return 'build'; }
    public function order(): int { return 20; }
    public function navLinks(): array { return []; }
    public function routes(): array { return []; }
    public function hasWidget(): bool { return true; }

    public function renderWidget(): string
    {
        return ModuleManager::renderPartial(dirname(__DIR__, 3) . '/Views/modules/tools.php', [
            'moduleLinks' => ModuleManager::navLinks(),
        ]);
    }
}

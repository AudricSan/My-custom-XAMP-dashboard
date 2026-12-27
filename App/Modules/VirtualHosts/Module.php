<?php

namespace App\Modules\VirtualHosts;

use App\Controllers\VirtualHostController;
use App\Core\ModuleInterface;
use App\Core\ModuleManager;
use App\Models\VirtualHost;

class Module implements ModuleInterface
{
    public function id(): string { return 'vhosts'; }
    public function name(): string { return 'Virtual Hosts'; }
    public function description(): string { return 'Création, édition et suppression des VirtualHosts partagés XAMPP/WAMP.'; }
    public function icon(): string { return 'dns'; }
    public function order(): int { return 30; }

    public function navLinks(): array
    {
        return [
            ['label' => 'Gérer les Vhosts', 'url' => '/vhosts'],
        ];
    }

    public function routes(): array
    {
        return [
            '/vhosts' => [VirtualHostController::class, 'index'],
            '/vhosts/store' => [VirtualHostController::class, 'store'],
            '/vhosts/delete' => [VirtualHostController::class, 'delete'],
        ];
    }

    public function hasWidget(): bool { return true; }

    public function renderWidget(): string
    {
        return ModuleManager::renderPartial(dirname(__DIR__, 3) . '/Views/modules/vhosts.php', [
            'virtualhosts' => VirtualHost::getAllDetailed(),
        ]);
    }
}

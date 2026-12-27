<?php

namespace App\Modules\ServerInfo;

use App\Core\Environment;
use App\Core\ModuleInterface;
use App\Core\ModuleManager;
use App\Models\SystemInfo;

class Module implements ModuleInterface
{
    public function id(): string { return 'server-info'; }
    public function name(): string { return 'Infos Serveur'; }
    public function description(): string { return 'Configuration machine, stack actif (XAMPP/WAMP), Apache, PHP, MySQL/MariaDB.'; }
    public function icon(): string { return 'settings'; }
    public function order(): int { return 10; }
    public function navLinks(): array { return []; }
    public function routes(): array { return []; }
    public function hasWidget(): bool { return true; }

    public function renderWidget(): string
    {
        return ModuleManager::renderPartial(dirname(__DIR__, 3) . '/Views/modules/server_info.php', [
            'sysInfo' => SystemInfo::getAll(true, false),
            'stackLabel' => Environment::activeStackLabel(),
            'stackRoot' => Environment::stackRoot(),
        ]);
    }
}

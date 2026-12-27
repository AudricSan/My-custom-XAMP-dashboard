<?php

namespace App\Modules\Services;

use App\Controllers\ServiceController;
use App\Core\ModuleInterface;

class Module implements ModuleInterface
{
    public function id(): string { return 'services'; }
    public function name(): string { return 'Services'; }
    public function description(): string { return 'Statut et contrôle d\'Apache, MySQL/MariaDB, FileZilla et Mercury.'; }
    public function icon(): string { return 'power_settings_new'; }
    public function order(): int { return 50; }

    public function navLinks(): array
    {
        return [
            ['label' => 'Gérer les services', 'url' => '/services'],
        ];
    }

    public function routes(): array
    {
        return [
            '/services' => [ServiceController::class, 'index'],
        ];
    }

    public function hasWidget(): bool { return false; }
    public function renderWidget(): string { return ''; }
}

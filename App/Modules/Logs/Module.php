<?php

namespace App\Modules\Logs;

use App\Controllers\ApacheLogController;
use App\Core\ModuleInterface;

class Module implements ModuleInterface
{
    public function id(): string { return 'logs'; }
    public function name(): string { return 'Logs Apache & PHP'; }
    public function description(): string { return 'Lecture des logs d\'erreur et d\'accès du stack actif (XAMPP/WAMP).'; }
    public function icon(): string { return 'article'; }
    public function order(): int { return 60; }

    public function navLinks(): array
    {
        return [
            ['label' => 'Voir les logs', 'url' => '/logs'],
        ];
    }

    public function routes(): array
    {
        return [
            '/logs' => [ApacheLogController::class, 'index'],
        ];
    }

    public function hasWidget(): bool { return false; }
    public function renderWidget(): string { return ''; }
}

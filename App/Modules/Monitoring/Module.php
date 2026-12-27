<?php

namespace App\Modules\Monitoring;

use App\Controllers\Api\MonitoringController;
use App\Core\ModuleInterface;
use App\Core\ModuleManager;

class Module implements ModuleInterface
{
    public function id(): string { return 'monitoring'; }
    public function name(): string { return 'Monitoring CPU / RAM'; }
    public function description(): string { return 'Jauges temps réel et graphiques d\'historique sur 1 heure.'; }
    public function icon(): string { return 'monitoring'; }
    public function order(): int { return 70; }
    public function navLinks(): array { return []; }

    public function routes(): array
    {
        return [
            '/api/monitoring/current' => [MonitoringController::class, 'current'],
            '/api/monitoring/history' => [MonitoringController::class, 'history'],
        ];
    }

    public function hasWidget(): bool { return true; }

    public function renderWidget(): string
    {
        return ModuleManager::renderPartial(dirname(__DIR__, 3) . '/Views/modules/monitoring.php');
    }
}

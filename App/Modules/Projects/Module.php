<?php

namespace App\Modules\Projects;

use App\Core\ModuleInterface;
use App\Core\ModuleManager;
use App\Models\Project;

class Module implements ModuleInterface
{
    public function id(): string { return 'projects'; }
    public function name(): string { return 'Mes Projets'; }
    public function description(): string { return 'Liste des dossiers présents à la racine partagée avec date de modification.'; }
    public function icon(): string { return 'folder'; }
    public function order(): int { return 40; }
    public function navLinks(): array { return []; }
    public function routes(): array { return []; }
    public function hasWidget(): bool { return true; }

    public function renderWidget(): string
    {
        $projectsData = Project::getAllWithMetadata();
        return ModuleManager::renderPartial(dirname(__DIR__, 3) . '/Views/modules/projects.php', [
            'projectsData' => $projectsData,
            'projectColors' => Project::getProjectColors($projectsData),
        ]);
    }
}

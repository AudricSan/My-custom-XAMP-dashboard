<?php

namespace App\Core;

/**
 * Contrat que chaque module du dashboard doit implémenter.
 * Pour ajouter un module : créer App/Modules/<Nom>/Module.php implémentant cette interface.
 * Pour supprimer un module : le désactiver dans /settings ou supprimer son dossier.
 */
interface ModuleInterface
{
    /** Identifiant unique (slug, ex: 'projects', 'vhosts'). */
    public function id(): string;

    /** Nom affiché dans les paramètres. */
    public function name(): string;

    /** Description courte. */
    public function description(): string;

    /** Nom d'icône Material Symbols. */
    public function icon(): string;

    /** Ordre d'affichage sur la page d'accueil (plus petit = plus haut). */
    public function order(): int;

    /** Indique si le module apparaît dans le widget Outils. */
    public function navLinks(): array;

    /** Routes HTTP exposées : ['/chemin' => [ClasseController::class, 'methode']]. */
    public function routes(): array;

    /** Indique si le module fournit un widget sur la page d'accueil. */
    public function hasWidget(): bool;

    /** Rendu HTML du widget d'accueil (appelé uniquement si le module est activé). */
    public function renderWidget(): string;
}

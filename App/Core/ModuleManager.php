<?php

namespace App\Core;

/**
 * Auto-découverte, activation/désactivation et rendu des modules.
 */
class ModuleManager
{
    /** @var array<string, ModuleInterface>|null */
    private static ?array $modules = null;

    /**
     * Découvre tous les modules dans App/Modules/<Nom>/Module.php.
     *
     * @return array<string, ModuleInterface>
     */
    public static function all(bool $refresh = false): array
    {
        if (self::$modules !== null && !$refresh) {
            return self::$modules;
        }

        $modules = [];
        $modulesDir = dirname(__DIR__) . '/Modules';

        if (is_dir($modulesDir)) {
            $entries = @scandir($modulesDir) ?: [];
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $moduleFile = $modulesDir . '/' . $entry . '/Module.php';
                if (!is_file($moduleFile)) {
                    continue;
                }

                $class = 'App\\Modules\\' . $entry . '\\Module';
                if (!class_exists($class)) {
                    require_once $moduleFile;
                }

                if (class_exists($class) && is_subclass_of($class, ModuleInterface::class)) {
                    /** @var ModuleInterface $instance */
                    $instance = new $class();
                    $modules[$instance->id()] = $instance;
                }
            }
        }

        uasort($modules, static function (ModuleInterface $a, ModuleInterface $b): int {
            return $a->order() <=> $b->order();
        });

        self::$modules = $modules;
        return self::$modules;
    }

    /**
     * Liste des IDs de modules désactivés par l'utilisateur.
     *
     * @return string[]
     */
    public static function disabledIds(): array
    {
        $prefs = Environment::loadPreferences();
        $disabled = $prefs['disabled_modules'] ?? [];
        return is_array($disabled) ? array_values(array_map('strval', $disabled)) : [];
    }

    /**
     * Vérifie si un module est activé.
     */
    public static function isEnabled(string $id): bool
    {
        return !in_array($id, self::disabledIds(), true);
    }

    /**
     * Retourne uniquement les modules activés, triés par ordre.
     *
     * @return array<string, ModuleInterface>
     */
    public static function enabled(): array
    {
        $result = [];
        foreach (self::all() as $id => $module) {
            if (self::isEnabled($id)) {
                $result[$id] = $module;
            }
        }
        return $result;
    }

    /**
     * Enregistre la liste des modules activés (les autres sont marqués désactivés).
     *
     * @param string[] $enabledIds
     */
    public static function saveEnabled(array $enabledIds): bool
    {
        $enabledSet = array_fill_keys(array_map('strval', $enabledIds), true);
        $disabled = [];

        foreach (self::all() as $id => $module) {
            if (!isset($enabledSet[$id])) {
                $disabled[] = $id;
            }
        }

        return Environment::savePreferences(['disabled_modules' => $disabled]);
    }

    /**
     * Agrège les routes de tous les modules activés.
     *
     * @return array<string, array{0: class-string, 1: string}>
     */
    public static function routes(): array
    {
        $routes = [];
        foreach (self::enabled() as $module) {
            foreach ($module->routes() as $path => $handler) {
                $routes[$path] = $handler;
            }
        }
        return $routes;
    }

    /**
     * Agrège les liens rapides exposés par les modules activés.
     *
     * @return array<int, array{label: string, url: string, external?: bool}>
     */
    public static function navLinks(): array
    {
        $links = [];
        foreach (self::enabled() as $module) {
            foreach ($module->navLinks() as $link) {
                $links[] = $link;
            }
        }
        return $links;
    }

    /**
     * Retourne le HTML des widgets de tous les modules activés ayant un widget.
     */
    public static function renderWidgets(): array
    {
        $widgets = [];
        foreach (self::enabled() as $id => $module) {
            if ($module->hasWidget()) {
                $widgets[$id] = $module->renderWidget();
            }
        }
        return $widgets;
    }

    /**
     * Rend une vue partielle (widget) en isolant son scope.
     */
    public static function renderPartial(string $viewFile, array $data = []): string
    {
        if (!is_file($viewFile)) {
            return '';
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        return (string)ob_get_clean();
    }
}

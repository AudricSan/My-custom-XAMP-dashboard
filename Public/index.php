<?php
/**
 * Front Controller - Point d'entrée unique du dashboard modulaire
 */

if (session_id() === '') {
    session_start();
}

require_once __DIR__ . '/../App/config/Settings.php';

use App\Controllers\Api\ServerStatusController;
use App\Controllers\HomeController;
use App\Controllers\SettingsController;
use App\Core\ModuleManager;

// Récupérer et nettoyer l'URI
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestUri = (string)strtok($requestUri, '?');

$scriptName = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($scriptName !== '' && $scriptName !== '/' && str_starts_with($requestUri, $scriptName)) {
    $requestUri = substr($requestUri, strlen($scriptName));
}

$requestUri = '/' . trim($requestUri, '/');
if ($requestUri !== '/') {
    $requestUri = rtrim($requestUri, '/');
}

// Routes cœur (toujours actives)
$coreRoutes = [
    '/' => [HomeController::class, 'index'],
    '/settings' => [SettingsController::class, 'index'],
    '/settings/store' => [SettingsController::class, 'store'],
    '/api/server-status' => [ServerStatusController::class, 'index'],
];

// Fusionner avec les routes des modules activés
$routes = array_merge($coreRoutes, ModuleManager::routes());

if (isset($routes[$requestUri])) {
    [$controllerClass, $method] = $routes[$requestUri];
    $controller = new $controllerClass();
    $controller->$method();
} else {
    http_response_code(404);
    echo '<h1>404 - Page non trouvée</h1>';
    echo '<p><a href="' . htmlspecialchars(BASE_URL . '/', ENT_QUOTES, 'UTF-8') . '">Retour à l\'accueil</a></p>';
}

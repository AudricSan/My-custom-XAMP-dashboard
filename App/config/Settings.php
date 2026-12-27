<?php
// Configuration globale du dashboard (double architecture XAMPP / WAMP)

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Core\Environment;

// Chemin racine partagé (D:/audri/Documents/AudricDev)
define('HTDOCS_PATH', Environment::htdocsPath());

// Stack actif : 'xampp' ou 'wamp'
define('ACTIVE_STACK', Environment::activeStack());
define('ACTIVE_STACK_LABEL', Environment::activeStackLabel());
define('STACK_ROOT', Environment::stackRoot());

// Dossiers système / outils exclus de la liste des projets
// (les dossiers de développement non-web restent visibles : c'est volontaire)
define('EXCLUDED_DIRS', [
    '00_PHPInfo',
    '00_PHPModels',
    '00_SQL',
    'dashboard',
    'dashboard.back',
    'img',
    'wamplangues',
    'wampthemes',
    'webalizer',
    'xampp',
]);

// Fichier VirtualHosts partagé XAMPP / WAMP
define('VHOSTS_CONF', Environment::sharedVhostsPath());
define('SHARED_CRT_PATH', Environment::sharedCertsPath());

// Chemin du dossier des logs Apache selon le stack actif
define('APACHE_LOGS_PATH', Environment::apacheLogsPath());

// Configuration de base de données (MySQL / MariaDB)
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');

// Intervalle de rafraîchissement des infos système (en millisecondes)
define('REFRESH_INTERVAL', 30000);

// Titre du dashboard
define('DASHBOARD_TITLE', 'Audric Server');
define('DASHBOARD_SUBTITLE', ACTIVE_STACK_LABEL . ' · Apache · MySQL · PHP');

// Base URL pour les assets et liens (détection automatique du sous-dossier)
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
$scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
define('BASE_URL', $scriptDir !== '' && $scriptDir !== '.' ? $scriptDir : '');

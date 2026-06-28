<?php
session_start();

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/autoload.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\EtudiantController;
use App\Controllers\NoteController;
use App\Controllers\AbsenceController;
use App\Controllers\AdminController;
use App\Controllers\InscriptionController;

// Récupération de la route
$route = $_GET['route'] ?? '';
$route    = trim($route, '/');
$segments = explode('/', $route);
$module   = strtolower($segments[0] ?? '');
$action   =            $segments[1] ?? 'index';

// strtolower uniquement sur $module, PAS sur $action
// Cela préserve la casse de validerInscription, rejeterInscription, etc.

switch ($module) {

    case '':
    case 'dashboard':
        require_once APP_PATH . '/controllers/DashboardController.php';
        $ctrl = new DashboardController();
        $ctrl->index();
        break;

    case 'login':
        require_once APP_PATH . '/controllers/AuthController.php';
        $ctrl = new AuthController();
        $ctrl->login();
        break;

    case 'logout':
        require_once APP_PATH . '/controllers/AuthController.php';
        $ctrl = new AuthController();
        $ctrl->logout();
        break;

    case 'etudiants':
            // Certaines actions d'import sont gérées par ImportController
            if (in_array($action, ['import','importStore','telechargerModele'], true)) {
                require_once APP_PATH . '/controllers/ImportController.php';
                $ctrl = new App\Controllers\ImportController();
                $method = $action;
                if (isset($segments[2])) {
                    $ctrl->$method($segments[2]);
                } else {
                    $ctrl->$method();
                }
                break;
            }

            require_once APP_PATH . '/controllers/EtudiantController.php';
            $ctrl = new EtudiantController();
            $method = in_array(strtolower($action), [
                'index','create','store','edit','update','delete','show',
                'attente','validerinscription','rejeterinscription',
                'inscritsattente'
            ]) ? $action : 'index';
            if (isset($segments[2])) {
                $ctrl->$method($segments[2]);
            } else {
                $ctrl->$method();
            }
        break;

    case 'notes':
        require_once APP_PATH . '/controllers/NoteController.php';
        $ctrl = new NoteController();
        $method = in_array($action, ['index','saisie','store','releve','exportReleve','bulletin'])
                  ? $action : 'index';
        if (isset($segments[2])) {
            $ctrl->$method($segments[2]);
        } else {
            $ctrl->$method();
        }
        break;

    case 'absences':
        require_once APP_PATH . '/controllers/AbsenceController.php';
        $ctrl = new AbsenceController();
        $method = in_array($action, ['index','saisie','store','edit','update','delete','paretudiant','exportcsv','getetudiantsbypromotion'])
                  ? $action : 'index';
        if (isset($segments[2])) {
            $ctrl->$method($segments[2]);
        } else {
            $ctrl->$method();
        }
        break;

    case 'inscription':
        require_once APP_PATH . '/controllers/InscriptionController.php';
        $ctrl = new InscriptionController();
        $method = in_array($action, ['form', 'store', 'getniveaux']) ? $action : 'form';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ctrl->store();
        } else {
            $ctrl->$method();
        }
        break;

    case 'admin':
        require_once APP_PATH . '/controllers/AdminController.php';
        $ctrl = new AdminController();
        $method = in_array($action, ['index','filieres','ues','ecs','promotions','parametres',
                         'store','update','delete','inscriptions_attente',
                         'valider_inscription','rejeter_inscription',
                         'annees','storeAnnee','activerAnnee','deleteAnnee',
                         'getProfil','updateProfil','updatePassword'])
                  ? $action : 'index';
        if (isset($segments[2])) {
            $ctrl->$method($segments[2]);
        } else {
            $ctrl->$method();
        }
        break;

    default:
        http_response_code(404);
        echo "<h2 style='font-family:Arial;text-align:center;margin-top:80px'>
              404 — Page introuvable</h2>";
        break;
}

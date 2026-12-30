<?php

require_once __DIR__ . '/cors.php';
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require __DIR__ . '/../vendor/autoload.php';

// Charger les variables d'environnement
\App\Utils\EnvLoader::load();

// repositories
use App\Repositories\AccountRepository;
use App\Repositories\UserRepository;
use App\Repositories\EventRepository;
use App\Repositories\EventModificationRepository;
use App\Repositories\SessionRepository;
use App\Repositories\ContactMessageRepository;
// Validator
use App\Validators\EventValidator;
use App\Validators\EventModificationValidator;
use App\Validators\ContactValidator;
use App\Validators\UserValidator;
// services
use App\Services\AccountService;
use App\Services\SessionService;
use App\Services\UserService;
use App\Services\EventService;
use App\Services\EventModificationService;
use App\Services\EventModerationService;
use App\Services\EmailService;
use App\Services\ContactService;
// Utils
use App\Utils\ApiAuth;

// repositories
$userRepository = new UserRepository();
$eventRepository = new EventRepository();
$eventModificationRepository = new EventModificationRepository();
$sessionRepository = new SessionRepository();
$contactMessageRepository = new ContactMessageRepository();
// Validator
$eventValidator = new EventValidator();
$eventModificationValidator = new EventModificationValidator();
$contactValidator = new ContactValidator();
// services
$sessionService = new SessionService($sessionRepository);
$eventService = new EventService($eventRepository, $eventValidator);
$emailService = new EmailService($userRepository);
$accountService = new AccountService(
  new AccountRepository(),
  $userRepository,
  $eventRepository,
  $emailService,
  new UserValidator()
);
$userService = new UserService($userRepository, $accountService);
$eventModerationService = new EventModerationService($eventRepository, $userRepository, $emailService);
$eventModificationService = new EventModificationService(
  $eventRepository,
  $eventModificationRepository,
  $userRepository,
  $emailService,
  $eventModificationValidator
);
$contactService = new ContactService($contactMessageRepository, $contactValidator);

$request = json_decode(file_get_contents("php://input"), true);

// Vérifier que la requête est valide
if (!$request || !isset($request['resource']) || !isset($request['action'])) {
  $response = ['success' => false, 'message' => 'Requête invalide - resource et action requis'];
  echo json_encode($response);
  exit;
}

// Vérifier l'authentification
$userId = ApiAuth::requireUserId($sessionService, $request);

// Vérifier que l'utilisateur est admin ou modérateur
$currentUser = $userRepository->getUserById($userId);
if (!$currentUser || (!$currentUser->is_admin && !$currentUser->is_moderator)) {
  $response = ['success' => false, 'message' => 'Accès non autorisé - Droits administrateur ou modérateur requis'];
  echo json_encode($response);
  exit;
}

$resource = $request['resource'];
$action = $request['action'];

// Router selon la ressource
switch ($resource) {

  // ============================================
  // GESTION DES ÉVÉNEMENTS
  // ============================================
  case 'events':
    switch ($action) {

      case 'getAll':
        $response = $eventService->getAllEventsForAdmin();
        break;

      case 'getPending':
        $response = $eventService->getPendingEvents();
        break;

      case 'approve':
        if (!isset($request['id'])) {
          $response = ['success' => false, 'message' => 'ID non fourni'];
        } else {
          // Vérifier que l'utilisateur est admin (pas seulement modérateur)
          if (!$currentUser->is_admin) {
            $response = ['success' => false, 'message' => 'Droits administrateur requis'];
          } else {
            $response = $eventModerationService->approveEvent((int) $request['id']);
          }
        }
        break;

      case 'reject':
        if (!isset($request['id'])) {
          $response = ['success' => false, 'message' => 'ID non fourni'];
        } else {
          // Vérifier que l'utilisateur est admin (pas seulement modérateur)
          if (!$currentUser->is_admin) {
            $response = ['success' => false, 'message' => 'Droits administrateur requis'];
          } else {
            $response = $eventModerationService->rejectEvent((int) $request['id']);
          }
        }
        break;

      case 'delete':
        if (!isset($request['id'])) {
          $response = ['success' => false, 'message' => 'ID non fourni'];
        } else {
          // Vérifier que l'utilisateur est admin (pas seulement modérateur)
          if (!$currentUser->is_admin) {
            $response = ['success' => false, 'message' => 'Droits administrateur requis'];
          } else {
            $response = $eventModerationService->adminDeleteEvent((int) $request['id']);
          }
        }
        break;

      case 'getPendingModifications':
        // Récupérer toutes les modifications en attente
        $response = $eventModificationService->getPendingModifications();
        break;

      case 'approveModification':
        if (!isset($request['modification_id'])) {
          $response = ['success' => false, 'message' => 'ID de modification non fourni'];
        } else {
          // Vérifier que l'utilisateur est admin
          if (!$currentUser->is_admin) {
            $response = ['success' => false, 'message' => 'Droits administrateur requis'];
          } else {
            $response = $eventModificationService->approveModification((int) $request['modification_id']);
          }
        }
        break;

      case 'rejectModification':
        if (!isset($request['modification_id']) || !isset($request['reason'])) {
          $response = ['success' => false, 'message' => 'Données incomplètes'];
        } else {
          // Vérifier que l'utilisateur est admin
          if (!$currentUser->is_admin) {
            $response = ['success' => false, 'message' => 'Droits administrateur requis'];
          } else {
            $response = $eventModificationService->rejectModification(
              (int) $request['modification_id'], 
              $request['reason']
            );
          }
        }
        break;

      case 'getPendingDeletions':
        // Récupérer tous les événements en attente de suppression
        $response = $eventModificationService->getPendingDeletions();
        break;

      case 'approveDeletion':
        if (!isset($request['event_id'])) {
          $response = ['success' => false, 'message' => 'ID d\'événement non fourni'];
        } else {
          // Vérifier que l'utilisateur est admin
          if (!$currentUser->is_admin) {
            $response = ['success' => false, 'message' => 'Droits administrateur requis'];
          } else {
            $adminMessage = $request['admin_message'] ?? null;
            $response = $eventModificationService->approveDeletion(
              (int) $request['event_id'], 
              $adminMessage
            );
          }
        }
        break;

      case 'rejectDeletion':
        if (!isset($request['event_id']) || !isset($request['reason'])) {
          $response = ['success' => false, 'message' => 'Données incomplètes'];
        } else {
          // Vérifier que l'utilisateur est admin
          if (!$currentUser->is_admin) {
            $response = ['success' => false, 'message' => 'Droits administrateur requis'];
          } else {
            $response = $eventModificationService->rejectDeletion(
              (int) $request['event_id'], 
              $request['reason']
            );
          }
        }
        break;

      default:
        $response = ['success' => false, 'message' => 'Action non reconnue pour la ressource events'];
        break;
    }
    break;

  // ============================================
  // GESTION DES UTILISATEURS
  // ============================================
  case 'users':
    // Vérifier que l'utilisateur est admin (pas seulement modérateur)
    if (!$currentUser->is_admin) {
      $response = ['success' => false, 'message' => 'Droits administrateur requis pour gérer les utilisateurs'];
      break;
    }

    switch ($action) {

      case 'getAll':
        $response = $userService->getAllUsers();
        break;

      case 'updateRoles':
        if (!isset($request['id'])) {
          $response = ['success' => false, 'message' => 'ID non fourni'];
        } else {
          $isAdmin = isset($request['is_admin']) ? (bool) $request['is_admin'] : false;
          $isOrganizer = isset($request['is_organizer']) ? (bool) $request['is_organizer'] : false;
          $isModerator = isset($request['is_moderator']) ? (bool) $request['is_moderator'] : false;
          
          $response = $userService->updateUserRoles((int) $request['id'], $isAdmin, $isOrganizer, $isModerator);
        }
        break;

      case 'updateInfo':
        if (!isset($request['id']) || !isset($request['name']) || !isset($request['email'])) {
          $response = ['success' => false, 'message' => 'Données incomplètes'];
        } else {
          $response = $userService->updateUserInfo(
            (int) $request['id'],
            $request['name'],
            $request['email']
          );
        }
        break;

      case 'delete':
        if (!isset($request['id'])) {
          $response = ['success' => false, 'message' => 'ID non fourni'];
        } else {
          $response = $userService->adminDeleteUser((int) $request['id']);
        }
        break;

      case 'create':
        if (!isset($request['name']) || !isset($request['email']) || !isset($request['password'])) {
          $response = ['success' => false, 'message' => 'Données incomplètes'];
        } else {
          $response = $userService->createUserByAdmin(
            $request['name'],
            $request['email'],
            $request['password']
          );
        }
        break;

      case 'exportData':
        if (!isset($request['id'])) {
          $response = ['success' => false, 'message' => 'ID non fourni'];
        } else {
          $response = $accountService->exportData((int) $request['id']);
        }
        break;

      case 'sendData':
        if (!isset($request['id'])) {
          $response = ['success' => false, 'message' => 'ID non fourni'];
        } else {
          $response = $accountService->sendDataByEmail((int) $request['id']);
        }
        break;

      case 'processInactive':
        // Même traitement que la purge quotidienne, lancé à la demande
        $response = [
          'success' => true,
          'message' => 'Contrôle des comptes inactifs terminé',
          'data' => $accountService->processInactiveAccounts()
        ];
        break;

      default:
        $response = ['success' => false, 'message' => 'Action non reconnue pour la ressource users'];
        break;
    }
    break;

  // ============================================
  // MESSAGES DE CONTACT
  // ============================================
  case 'contact_messages':
    switch ($action) {

      case 'getAll':
        $response = $contactService->getAllMessages();
        break;

      case 'markAsTreated':
        if (!isset($request['id'])) {
          $response = ['success' => false, 'message' => 'ID non fourni'];
        } else {
          $response = $contactService->markAsTreated((int) $request['id']);
        }
        break;

      case 'delete':
        if (!isset($request['id'])) {
          $response = ['success' => false, 'message' => 'ID non fourni'];
        } else {
          // Vérifier que l'utilisateur est admin (pas seulement modérateur)
          if (!$currentUser->is_admin) {
            $response = ['success' => false, 'message' => 'Droits administrateur requis'];
          } else {
            $response = $contactService->deleteMessage((int) $request['id']);
          }
        }
        break;

      default:
        $response = ['success' => false, 'message' => 'Action non reconnue pour la ressource contact_messages'];
        break;
    }
    break;

  // ============================================
  // RESSOURCE NON RECONNUE
  // ============================================
  default:
    $response = ['success' => false, 'message' => 'Ressource non reconnue'];
    break;
}

echo json_encode($response);

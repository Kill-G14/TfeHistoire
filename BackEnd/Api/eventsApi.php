<?php

require_once __DIR__ . '/cors.php';
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require __DIR__ . '/../vendor/autoload.php';

// Charger les variables d'environnement
\App\Utils\EnvLoader::load();

// Models
// repositories 
use App\Repositories\EventRepository;
use App\Repositories\EventModificationRepository;
use App\Repositories\UserRepository;
use App\Repositories\SessionRepository;
// Validator
use App\Validators\EventValidator;
use App\Validators\EventModificationValidator;
// services
use App\Services\EventService;
use App\Services\EventModificationService;
use App\Services\EmailService;
use App\Services\SessionService;
// Utils
use App\Utils\ApiAuth;

// Models
// repositories 
$eventRepository = new EventRepository();
$eventModificationRepository = new EventModificationRepository();
$userRepository = new UserRepository();
$sessionRepository = new SessionRepository();
// Validator
$eventValidator = new EventValidator();
$eventModificationValidator = new EventModificationValidator();
// services
$sessionService = new SessionService($sessionRepository);
$eventService = new EventService($eventRepository, $eventValidator);
$emailService = new EmailService($userRepository);
$eventModificationService = new EventModificationService(
  $eventRepository, 
  $eventModificationRepository, 
  $userRepository, 
  $emailService, 
  $eventModificationValidator
);

$request = json_decode(file_get_contents("php://input"), true);

// Vérifier que la requête est valide
if (!$request || !isset($request['action'])) {
  $response = ['success' => false, 'message' => 'Requête invalide'];
  echo json_encode($response);
  exit;
}

switch ($request['action']) {

  case 'getAll':
    $response = $eventService->getAllEvents();
    break;

  case 'getFingerprint':
    $response = $eventService->getEventsFingerprint();
    break;

  case 'getById':
    if (!isset($request['id'])) {
      $response = ['success' => false, 'message' => 'ID non fourni'];
    } else {
      $response = $eventService->getEventById((int) $request['id']);
    }
    break;

  case 'create':
    $userId = ApiAuth::requireUserId($sessionService, $request);
    $response = $eventService->createEvent($request, $userId);
    break;

  case 'update':
    $userId = ApiAuth::requireUserId($sessionService, $request);
    if (!isset($request['id'])) {
      $response = ['success' => false, 'message' => 'ID non fourni'];
    } else {
      $response = $eventService->updateEvent((int) $request['id'], $request, $userId);
    }
    break;

  case 'getMyEvents':
    $userId = ApiAuth::requireUserId($sessionService, $request);
    $response = $eventService->getEventsByUserId($userId);
    break;

  case 'requestModification':
    $userId = ApiAuth::requireUserId($sessionService, $request);
    if (!isset($request['event_id']) || !isset($request['new_date']) || !isset($request['new_time'])
        || !isset($request['new_description']) || !is_string($request['new_description'])) {
      $response = ['success' => false, 'message' => 'Données incomplètes'];
    } else {
      $response = $eventModificationService->requestModification(
        (int) $request['event_id'],
        $userId,
        $request['new_date'],
        $request['new_time'],
        $request['new_description']
      );
    }
    break;

  case 'requestDeletion':
    $userId = ApiAuth::requireUserId($sessionService, $request);
    if (!isset($request['event_id']) || !isset($request['deletion_message'])) {
      $response = ['success' => false, 'message' => 'Données incomplètes'];
    } else {
      $response = $eventModificationService->requestDeletion(
        (int) $request['event_id'], 
        $userId, 
        $request['deletion_message']
      );
    }
    break;

  default:
    $response = ['success' => false, 'message' => 'Action non reconnue'];
    break;
}

echo json_encode($response);

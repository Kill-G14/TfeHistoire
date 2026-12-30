<?php

// Headers CORS
require_once __DIR__ . '/cors.php';
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

// Gérer les requêtes OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit();
}

// Autoload Composer
require_once __DIR__ . '/../vendor/autoload.php';

// Charger les variables d'environnement
\App\Utils\EnvLoader::load();

// Imports
use App\Repositories\ReservationRepository;
use App\Repositories\EventRepository;
use App\Repositories\UserRepository;
use App\Repositories\SessionRepository;
use App\Services\ReservationService;
use App\Services\SessionService;
use App\Services\EmailService;
use App\Utils\ApiAuth;

// Instances
$reservationRepository = new ReservationRepository();
$eventRepository = new EventRepository();
$userRepository = new UserRepository();
$sessionRepository = new SessionRepository();
$sessionService = new SessionService($sessionRepository);
$emailService = new EmailService($userRepository);
$reservationService = new ReservationService(
  $reservationRepository,
  $eventRepository,
  $userRepository,
  $emailService
);

// Récupération des données de la requête
$request = json_decode(file_get_contents("php://input"), true);

// Vérifier que la requête est valide
if (!$request || !isset($request['action'])) {
  $response = ['success' => false, 'message' => 'Requête invalide'];
  echo json_encode($response);
  exit;
}

switch ($request['action']) {
  case 'create':
    // Créer une réservation
    $eventId = $request['event_id'] ?? 0;
    $quantity = $request['quantity'] ?? 1;
    $userId = ApiAuth::requireUserId($sessionService, $request);
    $response = $reservationService->createReservation($userId, $eventId, $quantity);
    break;

  case 'getMyReservations':
    // Récupérer les réservations de l'utilisateur
    $userId = ApiAuth::requireUserId($sessionService, $request);
    $response = $reservationService->getUserReservations($userId);
    break;

  case 'cancel':
    // Annuler une réservation
    $reservationId = $request['reservation_id'] ?? 0;
    $userId = ApiAuth::requireUserId($sessionService, $request);
    $response = $reservationService->cancelReservation($reservationId, $userId);
    break;

  default:
    $response = ['success' => false, 'message' => 'Action non reconnue'];
    break;
}

echo json_encode($response);

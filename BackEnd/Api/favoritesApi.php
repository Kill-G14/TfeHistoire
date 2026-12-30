<?php

require_once __DIR__ . '/cors.php';
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

require __DIR__ . '/../vendor/autoload.php';

// Charger les variables d'environnement
\App\Utils\EnvLoader::load();

// Models
// repositories 
use App\Repositories\FavoriteRepository;
use App\Repositories\EventRepository;
use App\Repositories\SessionRepository;
// services
use App\Services\FavoriteService;
use App\Services\SessionService;
// Utils
use App\Utils\ApiAuth;

// Models
// repositories 
$favoriteRepository = new FavoriteRepository();
$eventRepository = new EventRepository();
$sessionRepository = new SessionRepository();
// services
$sessionService = new SessionService($sessionRepository);
$favoriteService = new FavoriteService($favoriteRepository, $eventRepository);

$request = json_decode(file_get_contents("php://input"), true);

// Vérifier que la requête est valide
if (!$request || !isset($request['action'])) {
  $response = ['success' => false, 'message' => 'Requête invalide'];
  echo json_encode($response);
  exit;
}

// Vérifier l'authentification
$userId = ApiAuth::requireUserId($sessionService, $request);

switch ($request['action']) {
  case 'getMyFavorites':
    $response = $favoriteService->getUserFavorites($userId);
    break;

  case 'getMyFavoritesWithDetails':
    $response = $favoriteService->getFavoriteEventsWithDetails($userId);
    break;

  case 'add':
    if (!isset($request['event_id'])) {
      $response = ['success' => false, 'message' => 'ID de l\'événement non fourni'];
    } else {
      $response = $favoriteService->addFavorite($userId, (int) $request['event_id']);
    }
    break;

  case 'remove':
    if (!isset($request['event_id'])) {
      $response = ['success' => false, 'message' => 'ID de l\'événement non fourni'];
    } else {
      $response = $favoriteService->removeFavorite($userId, (int) $request['event_id']);
    }
    break;

  default:
    $response = ['success' => false, 'message' => 'Action non reconnue'];
    break;
}

echo json_encode($response);

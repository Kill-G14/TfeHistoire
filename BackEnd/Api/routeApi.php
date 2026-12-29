<?php

require_once __DIR__ . '/cors.php';
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require __DIR__ . '/../vendor/autoload.php';

// Gérer les requêtes OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

header("Content-Type: application/json");

// Charger les variables d'environnement
\App\Utils\EnvLoader::load();

$request = json_decode(file_get_contents("php://input"), true);

// Vérifier que la requête est valide
if (!$request || !isset($request['action'])) {
  $response = ['success' => false, 'message' => 'Requête invalide'];
  echo json_encode($response);
  exit;
}

switch ($request['action']) {

  case 'getRoute':
    // Récupérer les coordonnées de départ et d'arrivée
    if (!isset($request['startLat']) || !isset($request['startLng']) || 
        !isset($request['endLat']) || !isset($request['endLng'])) {
      $response = [
        'success' => false,
        'message' => 'Coordonnées manquantes'
      ];
      break;
    }

    $startLat = floatval($request['startLat']);
    $startLng = floatval($request['startLng']);
    $endLat = floatval($request['endLat']);
    $endLng = floatval($request['endLng']);

    // Valider les coordonnées
    if ($startLat < -90 || $startLat > 90 || $endLat < -90 || $endLat > 90 ||
        $startLng < -180 || $startLng > 180 || $endLng < -180 || $endLng > 180) {
      $response = [
        'success' => false,
        'message' => 'Coordonnées invalides'
      ];
      break;
    }

    // RATE LIMITING : chaque calcul consomme le quota de la clé OpenRouteService
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $checkLimit = \App\Utils\RateLimiter::check('route', $ip);
    if (!$checkLimit['allowed']) {
      $response = [
        'success' => false,
        'message' => $checkLimit['message'] ?? 'Trop de tentatives'
      ];
      break;
    }
    \App\Utils\RateLimiter::recordAttempt('route', $ip);

    // Le détail technique d'une erreur va dans les logs, pas dans la réponse
    $unavailableMessage = 'Impossible de calculer cet itinéraire pour le moment';

    // Construire l'URL de l'API OpenRouteService
    $url = \App\Utils\EnvLoader::get('OPENROUTE_BASE_URL') . '/directions/driving-car/geojson';

    // Préparer le body JSON avec les coordonnées
    $bodyData = [
      'coordinates' => [
        [$startLng, $startLat],  // Point de départ [longitude, latitude]
        [$endLng, $endLat]        // Point d'arrivée [longitude, latitude]
      ]
    ];

    // Initialiser cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($bodyData));
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt_array($ch, \App\Utils\Helpers::getCurlSslOptions());
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
      'Accept: application/json, application/geo+json, application/gpx+xml, img/png; charset=utf-8',
      'Content-Type: application/json; charset=utf-8',
      'Authorization: ' . \App\Utils\EnvLoader::get('OPENROUTE_API_KEY')
    ]);

    // Exécuter la requête
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    // Vérifier les erreurs
    if ($curlError) {
      \App\Utils\Logger::error('OpenRouteService connection error', ['error' => $curlError]);
      $response = [
        'success' => false,
        'message' => $unavailableMessage
      ];
      break;
    }

    if ($httpCode !== 200) {
      \App\Utils\Logger::error('OpenRouteService error', ['status' => $httpCode, 'body' => $result]);
      $response = [
        'success' => false,
        'message' => $unavailableMessage
      ];
      break;
    }

    // Décoder la réponse
    $routeData = json_decode($result, true);

    if (!$routeData || !isset($routeData['features'])) {
      \App\Utils\Logger::error('Invalid OpenRouteService response');
      $response = [
        'success' => false,
        'message' => $unavailableMessage
      ];
      break;
    }

    // Retourner les données de l'itinéraire
    $response = [
      'success' => true,
      'message' => 'Itinéraire calculé avec succès',
      'data' => $routeData
    ];
    break;

  default:
    $response = [
      'success' => false,
      'message' => 'Action non reconnue'
    ];
    break;
}

echo json_encode($response);
exit;

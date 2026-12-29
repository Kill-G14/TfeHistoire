<?php

// Import d'événements depuis un fichier (AdminOffice). Séparé de adminApi.php, qui ne reçoit
// que du JSON : ici le fichier arrive dans un formulaire multipart.
require_once __DIR__ . '/cors.php';
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

use App\Repositories\EventRepository;
use App\Repositories\SessionRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\EventImportService;
use App\Services\SessionService;
use App\Utils\Logger;
use App\Utils\SpreadsheetReader;
use App\Validators\EventValidator;
use App\Validators\UserValidator;

function sendImportError(string $message, int $status = 200): void {
  http_response_code($status);
  echo json_encode(['success' => false, 'message' => $message]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  sendImportError('Méthode non autorisée', 405);
}

// Requête plus grosse que post_max_size : PHP vide $_POST et $_FILES
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
  sendImportError('Le fichier est trop volumineux pour le serveur (max 2 Mo)');
}

$userRepository = new UserRepository();
$authService = new AuthService($userRepository, new UserValidator(), new SessionService(new SessionRepository()));

$token = $_POST['token'] ?? null;
$userId = is_string($token) ? $authService->checkToken($token) : null;
if (!$userId) {
  sendImportError('Session expirée, veuillez vous reconnecter', 401);
}

// Vérifier que l'utilisateur est admin (pas seulement modérateur)
$currentUser = $userRepository->getUserById($userId);
if (!$currentUser || !$currentUser->is_admin) {
  sendImportError('Droits administrateur requis', 403);
}

$file = $_FILES['file'] ?? null;
if (!$file || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
  sendImportError('Aucun fichier reçu');
}
if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > 2 * 1024 * 1024) {
  sendImportError('Le fichier est trop volumineux (max 2 Mo)');
}
if ($file['error'] !== UPLOAD_ERR_OK) {
  sendImportError('Erreur lors de l\'envoi du fichier');
}

$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if ($extension === 'xls') {
  sendImportError('L\'ancien format Excel (.xls) n\'est pas pris en charge. Dans Excel : Enregistrer sous > Classeur Excel (.xlsx)');
}
if (!in_array($extension, SpreadsheetReader::ALLOWED_EXTENSIONS, true)) {
  sendImportError('Format de fichier non autorisé. Formats acceptés : CSV, Excel (.xlsx), JSON');
}

// Le fichier est lu depuis le dossier temporaire et n'est jamais conservé sur le serveur
$importService = new EventImportService(new EventRepository(), new EventValidator());

try {
  switch ($_POST['action'] ?? '') {
    case 'preview':
      $response = $importService->preview($file['tmp_name'], $extension);
      break;
    case 'import':
      $isApproved = ($_POST['status'] ?? '') === 'approved';
      $locations = json_decode((string) ($_POST['locations'] ?? ''), true);
      $response = $importService->import(
        $file['tmp_name'],
        $extension,
        $userId,
        $isApproved,
        is_array($locations) ? $locations : []
      );
      break;
    default:
      $response = ['success' => false, 'message' => 'Action non reconnue'];
  }
} catch (\Throwable $e) {
  Logger::error('Event import failed', ['error' => $e->getMessage()]);
  sendImportError('Erreur lors de la lecture du fichier', 500);
}

echo json_encode($response);

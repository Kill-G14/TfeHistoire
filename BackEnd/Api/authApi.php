<?php

// Headers CORS
require_once __DIR__ . '/cors.php';
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

require __DIR__ . '/../vendor/autoload.php';

// Charger les variables d'environnement
\App\Utils\EnvLoader::load();

// Models
// repositories 
use App\Repositories\AccountRepository;
use App\Repositories\EventRepository;
use App\Repositories\UserRepository;
use App\Repositories\SessionRepository;
use App\Repositories\PasswordResetRepository;
// Validator
use App\Validators\UserValidator;
// services
use App\Services\AccountService;
use App\Services\AuthService;
use App\Services\SessionService;
use App\Services\EmailService;
use App\Services\MaintenanceService;
use App\Services\PasswordResetService;
// Utils
use App\Utils\ApiAuth;
use App\Utils\RateLimiter;

// Models
// repositories 
$userRepository = new UserRepository();
$sessionRepository = new SessionRepository();
$passwordResetRepository = new PasswordResetRepository();
// Validator
$userValidator = new UserValidator();
// services
$sessionService = new SessionService($sessionRepository);
$authService = new AuthService($userRepository, $userValidator, $sessionService);
$emailService = new EmailService($userRepository);
$accountService = new AccountService(
  new AccountRepository(),
  $userRepository,
  new EventRepository(),
  $emailService,
  $userValidator
);
$passwordResetService = new PasswordResetService($passwordResetRepository, $userRepository, $emailService, $sessionService);

$request = json_decode(file_get_contents("php://input"), true);

// Vérifier que la requête est valide
if (!$request || !isset($request['action'])) {
  $response = ['success' => false, 'message' => 'Requête invalide'];
  echo json_encode($response);
  exit;
}

switch ($request['action']) {
  case 'register':
    // RATE LIMITING : Limiter les tentatives d'inscription (protection contre spam/bots)
    $email = $request['email'] ?? '';
    $checkLimit = RateLimiter::check('register', $email);
    
    if (!$checkLimit['allowed']) {
      $response = [
        'success' => false, 
        'message' => $checkLimit['message'] ?? 'Trop de tentatives'
      ];
      break;
    }
    
    // Les conditions d'utilisation doivent être acceptées (contrôle aussi côté serveur)
    if (($request['accept_terms'] ?? false) !== true) {
      $response = [
        'success' => false,
        'message' => 'Vous devez accepter les conditions d\'utilisation pour créer un compte'
      ];
      break;
    }

    // Traiter l'inscription
    $response = $authService->register($request);
    
    // Si inscription échouée, enregistrer la tentative
    if (!$response['success']) {
      RateLimiter::recordAttempt('register', $email);
    } else {
      // Si inscription réussie, réinitialiser le compteur
      RateLimiter::reset('register', $email);
    }
    break;

  case 'login':
    // RATE LIMITING : Protection contre brute force sur le login
    $email = $request['email'] ?? '';
    $checkLimit = RateLimiter::check('login', $email);
    
    if (!$checkLimit['allowed']) {
      $response = [
        'success' => false, 
        'message' => $checkLimit['message'] ?? 'Trop de tentatives de connexion'
      ];
      break;
    }
    
    // Traiter la connexion
    $response = $authService->login($request);
    
    // Si login échoué, enregistrer la tentative
    if (!$response['success']) {
      RateLimiter::recordAttempt('login', $email);
    } else {
      // Si login réussi, réinitialiser le compteur
      RateLimiter::reset('login', $email);
    }
    break;

  case 'getCurrentUser':
    $userId = ApiAuth::requireUserId($sessionService, $request);
    $response = $authService->getCurrentUser($userId);
    break;

  case 'logout':
    if (!isset($request['token'])) {
      $response = ['success' => false, 'message' => 'Token non fourni'];
    } else {
      $response = $authService->logout($request['token']);
    }
    break;

  case 'updateLanguage':
    $userId = ApiAuth::requireUserId($sessionService, $request);
    $response = $authService->updateLanguage($userId, $request['language'] ?? null);
    break;

  case 'updateName':
    $userId = ApiAuth::requireUserId($sessionService, $request);
    $response = $accountService->updateName($userId, $request['name'] ?? null);
    break;

  case 'deleteAccount':
    $userId = ApiAuth::requireUserId($sessionService, $request);

    // RATE LIMITING : une session volée ne doit pas permettre d'essayer des mots de passe
    $checkLimit = RateLimiter::check('delete_account', (string) $userId);
    if (!$checkLimit['allowed']) {
      $response = [
        'success' => false,
        'message' => $checkLimit['message'] ?? 'Trop de tentatives'
      ];
      break;
    }

    $response = $accountService->deleteOwnAccount($userId, $request['password'] ?? null);

    if (!$response['success']) {
      RateLimiter::recordAttempt('delete_account', (string) $userId);
    } else {
      RateLimiter::reset('delete_account', (string) $userId);
    }
    break;

  case 'requestPasswordReset':
    // RATE LIMITING : Protection contre les abus de reset de mot de passe
    $email = $request['email'] ?? '';
    $checkLimit = RateLimiter::check('password_reset', $email);
    
    if (!$checkLimit['allowed']) {
      $response = [
        'success' => false, 
        'message' => $checkLimit['message'] ?? 'Trop de tentatives'
      ];
      break;
    }
    
    $response = $passwordResetService->requestPasswordReset($email, $request['language'] ?? null);
    
    // Enregistrer la tentative même en cas de succès (pour éviter l'énumération)
    RateLimiter::recordAttempt('password_reset', $email);
    break;

  case 'resetPassword':
    if (!isset($request['email']) || !isset($request['code']) || !isset($request['newPassword'])) {
      $response = ['success' => false, 'message' => 'Données manquantes'];
      break;
    }

    // RATE LIMITING : empêcher d'essayer tous les codes possibles
    $email = (string) $request['email'];
    $checkLimit = RateLimiter::check('password_reset_code', $email);

    if (!$checkLimit['allowed']) {
      $response = [
        'success' => false,
        'message' => $checkLimit['message'] ?? 'Trop de tentatives'
      ];
      break;
    }

    $response = $passwordResetService->resetPassword(
      $email,
      (string) $request['code'],
      (string) $request['newPassword']
    );

    if (!$response['success']) {
      RateLimiter::recordAttempt('password_reset_code', $email);
    } else {
      RateLimiter::reset('password_reset_code', $email);
    }
    break;

  default:
    $response = ['success' => false, 'message' => 'Action non reconnue'];
    break;
}

echo json_encode($response);

// Purge quotidienne, une fois la réponse prête
if ($request['action'] === 'login' && $response['success']) {
  // La purge peut envoyer des e-mails : ne pas faire attendre la personne qui se connecte
  if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
  }
  (new MaintenanceService($sessionService, $passwordResetRepository, $accountService))->runDaily();
}

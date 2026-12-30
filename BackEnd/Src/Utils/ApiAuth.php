<?php

namespace App\Utils;

use App\Services\SessionService;

class ApiAuth {
  /**
   * Identifiant de l'utilisateur connecté, pour une action réservée aux membres.
   * Sans session valide, répond une erreur en JSON et arrête le script.
   */
  public static function requireUserId(SessionService $sessionService, array $request): int {
    $token = $request['token'] ?? null;
    $userId = is_string($token) ? $sessionService->getUserIdByToken($token) : null;

    if (!$userId) {
      echo json_encode(['success' => false, 'message' => 'Token invalide ou expiré']);
      exit;
    }

    return $userId;
  }
}

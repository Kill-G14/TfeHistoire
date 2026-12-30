<?php

namespace App\Repositories;

use App\Utils\Database;
use PDO;

class SessionRepository {
  private PDO $pdo;

  public function __construct() {
    $this->pdo = Database::getConnection();
  }

  private function getPdo(): PDO {
    return $this->pdo;
  }

  /**
   * Créer une session avec expiration
   * 
   * @param string $token Token de 64 caractères
   * @param int $userId
   * @param int $expiresAt Timestamp d'expiration
   * @return bool
   */
  public function createSession(string $token, int $userId, int $expiresAt): bool {
    $query = "INSERT INTO sessions (token, user_id, expires_at, created_at) 
              VALUES (:token, :userId, FROM_UNIXTIME(:expiresAt), NOW())";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':token', $token);
    $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
    $stmt->bindParam(':expiresAt', $expiresAt, PDO::PARAM_INT);
    return $stmt->execute();
  }

  /**
   * Mettre à jour la date d'expiration d'une session (renouvellement)
   * 
   * @param string $token
   * @param int $newExpiresAt Nouveau timestamp d'expiration
   * @return bool
   */
  public function updateSessionExpiration(string $token, int $newExpiresAt): bool {
    $query = "UPDATE sessions 
              SET expires_at = FROM_UNIXTIME(:expiresAt), 
                  last_activity = NOW()
              WHERE token = :token";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':token', $token);
    $stmt->bindParam(':expiresAt', $newExpiresAt, PDO::PARAM_INT);
    return $stmt->execute();
  }

  /**
   * Noter que le compte est utilisé : au plus une écriture par jour.
   * Annule un éventuel avertissement de suppression pour inactivité.
   */
  public function updateUserActivity(int $userId): bool {
    $query = "UPDATE users
              SET last_activity_at = NOW(), inactivity_warned_at = NULL, updated_at = updated_at
              WHERE id = :userId AND (last_activity_at < CURDATE() OR inactivity_warned_at IS NOT NULL)";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
    return $stmt->execute();
  }

  /**
   * Supprimer une session par token
   * 
   * @param string $token
   * @return bool
   */
  public function deleteSessionByToken(string $token): bool {
    $query = "DELETE FROM sessions WHERE token = :token";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':token', $token);
    return $stmt->execute();
  }

  /**
   * Supprimer toutes les sessions d'un utilisateur
   * 
   * @param int $userId
   * @return bool
   */
  public function deleteUserSessions(int $userId): bool {
    $query = "DELETE FROM sessions WHERE user_id = :userId";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
    return $stmt->execute();
  }

  /**
   * Récupérer l'ID utilisateur depuis un token (non expiré, compte non supprimé)
   * 
   * @param string $token
   * @return int|null
   */
  public function getUserIdByToken(string $token): ?int {
    $query = "SELECT session.user_id FROM sessions session
              INNER JOIN users user ON user.id = session.user_id
              WHERE session.token = :token 
              AND (session.expires_at IS NULL OR session.expires_at > NOW())
              AND user.is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    $result = $stmt->fetchColumn();
    return $result ? (int)$result : null;
  }

  /**
   * Supprimer les sessions expirées (nettoyage)
   * Purge quotidienne, voir MaintenanceService
   * 
   * @return int Nombre de sessions supprimées
   */
  public function deleteExpiredSessions(): int {
    $query = "DELETE FROM sessions WHERE expires_at < NOW()";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->execute();
    return $stmt->rowCount();
  }
}

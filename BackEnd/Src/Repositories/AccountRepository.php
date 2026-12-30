<?php

namespace App\Repositories;

use App\Utils\Database;
use PDO;

/**
 * Données d'un compte réparties dans toutes les tables : effacement définitif et export.
 */
class AccountRepository {
  private PDO $pdo;

  public function __construct() {
    $this->pdo = Database::getConnection();
  }

  private function getPdo(): PDO {
    return $this->pdo;
  }

  private function execute(string $query, array $params): \PDOStatement {
    $stmt = $this->getPdo()->prepare($query);
    $stmt->execute($params);
    return $stmt;
  }

  // Événements publiés à venir d'un organisateur : ceux dont les participants doivent être prévenus
  public function getUpcomingEventIds(int $userId): array {
    return $this->execute(
      "SELECT id FROM events
       WHERE user_id = :user_id AND is_deleted = FALSE AND is_approved = TRUE AND date >= CURDATE()",
      ['user_id' => $userId]
    )->fetchAll(PDO::FETCH_COLUMN);
  }

  /**
   * Effacer définitivement les données personnelles d'un compte : tout est effacé, ou rien.
   * La ligne du compte reste, vidée : la supprimer entraînerait (ON DELETE CASCADE)
   * les événements passés et les réservations d'autres personnes.
   *
   * @param bool $cancelEvents Annuler aussi les événements à venir ou non publiés
   * @return array Images des événements retirés
   */
  public function eraseAccount(int $userId, string $email, bool $cancelEvents): array {
    $pdo = $this->getPdo();
    $pdo->beginTransaction();

    try {
      $user = ['user_id' => $userId];

      foreach (['sessions', 'password_resets', 'favorites'] as $table) {
        $this->execute("DELETE FROM $table WHERE user_id = :user_id", $user);
      }
      $this->execute("DELETE FROM contact_messages WHERE email = :email", ['email' => $email]);

      // Libérer les places des événements à venir
      $this->execute(
        "UPDATE reservations reservation
         INNER JOIN events event ON event.id = reservation.event_id
         SET reservation.status = 'cancelled'
         WHERE reservation.user_id = :user_id AND reservation.status = 'confirmed' AND event.date >= CURDATE()",
        $user
      );

      if ($cancelEvents) {
        $this->execute(
          "UPDATE events SET is_deleted = TRUE
           WHERE user_id = :user_id AND (date >= CURDATE() OR is_approved = FALSE OR deletion_requested = TRUE)",
          $user
        );
      }

      $images = $this->execute(
        "SELECT DISTINCT image_event FROM events
         WHERE user_id = :user_id AND is_deleted = TRUE AND image_event IS NOT NULL",
        $user
      )->fetchAll(PDO::FETCH_COLUMN);

      // Événements retirés : vider aussi leur contenu (le titre reste, pour l'historique des participants)
      $this->execute(
        "DELETE event_modification FROM event_modifications event_modification
         INNER JOIN events event ON event.id = event_modification.event_id
         WHERE event.user_id = :user_id AND event.is_deleted = TRUE",
        $user
      );
      $this->execute(
        "UPDATE events SET description = '', address = '', latitude = NULL, longitude = NULL, image_event = NULL
         WHERE user_id = :user_id AND is_deleted = TRUE",
        $user
      );
      $this->execute("UPDATE events SET deletion_message = NULL WHERE user_id = :user_id", $user);

      $this->execute(
        "UPDATE users SET email = CONCAT('deleted-', id, '@invalid'), name = '', password = '', language = 'fr',
                is_admin = FALSE, is_organizer = FALSE, is_moderator = FALSE,
                inactivity_warned_at = NULL, is_deleted = TRUE
         WHERE id = :user_id",
        $user
      );

      $pdo->commit();
      return $images;
    } catch (\Throwable $exception) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $exception;
    }
  }

  // --- Export : seulement des données de la personne, jamais celles d'un organisateur ou d'un participant ---

  public function getEventsForExport(int $userId): array {
    return $this->execute(
      "SELECT title, description, category, address, postal_code, city, country, date, time, ticket_quantity,
              image_event, deletion_message, created_at,
              CASE WHEN is_deleted THEN 'deleted' WHEN is_approved THEN 'approved'
                   WHEN is_rejected THEN 'rejected' ELSE 'pending' END AS status
       FROM events WHERE user_id = :user_id ORDER BY created_at",
      ['user_id' => $userId]
    )->fetchAll();
  }

  public function getModificationsForExport(int $userId): array {
    return $this->execute(
      "SELECT event.title AS event_title, event_modification.old_date, event_modification.old_time,
              event_modification.new_date, event_modification.new_time, event_modification.new_description,
              event_modification.status, event_modification.rejection_reason, event_modification.created_at
       FROM event_modifications event_modification
       INNER JOIN events event ON event.id = event_modification.event_id
       WHERE event.user_id = :user_id ORDER BY event_modification.created_at",
      ['user_id' => $userId]
    )->fetchAll();
  }

  public function getReservationsForExport(int $userId): array {
    return $this->execute(
      "SELECT reservation.id, event.title AS event_title, event.date AS event_date, event.time AS event_time,
              event.city AS event_city, reservation.quantity, reservation.status, reservation.created_at
       FROM reservations reservation
       INNER JOIN events event ON event.id = reservation.event_id
       WHERE reservation.user_id = :user_id ORDER BY reservation.created_at",
      ['user_id' => $userId]
    )->fetchAll();
  }

  public function getFavoritesForExport(int $userId): array {
    return $this->execute(
      "SELECT event.title AS event_title, event.date AS event_date, event.city AS event_city, favorite.created_at
       FROM favorites favorite
       INNER JOIN events event ON event.id = favorite.event_id
       WHERE favorite.user_id = :user_id AND favorite.is_deleted = FALSE ORDER BY favorite.created_at",
      ['user_id' => $userId]
    )->fetchAll();
  }

  // Sans les tokens : ils donneraient accès au compte
  public function getSessionsForExport(int $userId): array {
    return $this->execute(
      "SELECT created_at, last_activity, expires_at FROM sessions WHERE user_id = :user_id ORDER BY created_at",
      ['user_id' => $userId]
    )->fetchAll();
  }

  public function getContactMessagesForExport(string $email): array {
    return $this->execute(
      "SELECT name, email, subject, message, created_at FROM contact_messages WHERE email = :email ORDER BY created_at",
      ['email' => $email]
    )->fetchAll();
  }
}

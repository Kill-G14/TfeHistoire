<?php

namespace App\Repositories;

use App\Models\ContactMessage;
use App\Utils\Database;
use PDO;

class ContactMessageRepository {
  private PDO $pdo;

  public function __construct() {
    $this->pdo = Database::getConnection();
  }

  private function getPdo(): PDO {
    return $this->pdo;
  }

  // Créer un nouveau message de contact
  public function create(string $name, string $email, string $subject, string $message): ?int {
    $query = "INSERT INTO contact_messages (name, email, subject, message)
              VALUES (:name, :email, :subject, :message)";

    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':subject', $subject);
    $stmt->bindParam(':message', $message);

    if ($stmt->execute()) {
      return (int) $this->getPdo()->lastInsertId();
    }

    return null;
  }

  // Récupérer tous les messages non supprimés (les plus récents en premier)
  public function getAll(): array {
    $query = "SELECT * FROM contact_messages WHERE is_deleted = FALSE ORDER BY created_at DESC";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->execute();
    $stmt->setFetchMode(PDO::FETCH_CLASS, ContactMessage::class);
    return $stmt->fetchAll();
  }

  // Récupérer un message par ID
  public function getById(int $id): ?ContactMessage {
    $query = "SELECT * FROM contact_messages WHERE id = :id AND is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $stmt->setFetchMode(PDO::FETCH_CLASS, ContactMessage::class);
    $contactMessage = $stmt->fetch();
    return $contactMessage ?: null;
  }

  // Marquer un message comme traité
  public function markAsTreated(int $id): bool {
    $query = "UPDATE contact_messages SET is_treated = TRUE WHERE id = :id";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    return $stmt->execute();
  }

  // Supprimer un message (soft delete)
  public function delete(int $id): bool {
    $query = "UPDATE contact_messages SET is_deleted = TRUE WHERE id = :id";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    return $stmt->execute();
  }
}

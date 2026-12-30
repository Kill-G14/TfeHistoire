<?php

namespace App\Repositories;

use App\Models\User;
use App\Utils\Database;
use PDO;

class UserRepository {
  private PDO $pdo;

  public function __construct() {
    $this->pdo = Database::getConnection();
  }

  private function getPdo(): PDO {
    return $this->pdo;
  }

  // Récupérer un utilisateur par ID
  public function getUserById(int $id): ?User {
    $query = "SELECT * FROM users WHERE id = :id AND is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $stmt->setFetchMode(PDO::FETCH_CLASS, User::class);
    $user = $stmt->fetch();
    return $user ?: null;
  }

  // Récupérer un utilisateur par email
  public function getUserByEmail(string $email): ?User {
    $query = "SELECT * FROM users WHERE email = :email AND is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    $stmt->setFetchMode(PDO::FETCH_CLASS, User::class);
    $user = $stmt->fetch();
    return $user ?: null;
  }

  // La colonne email est unique, comptes supprimés compris : libérer l'adresse
  // d'un compte supprimé pour qu'elle puisse être réutilisée
  private function releaseDeletedEmail(string $email): void {
    $query = "UPDATE users SET email = CONCAT('deleted-', id, '@invalid')
              WHERE email = :email AND is_deleted = TRUE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
  }

  // Créer un nouvel utilisateur
  public function createUser(string $email, string $password, string $name, string $language = 'fr'): ?int {
    $this->releaseDeletedEmail($email);

    $query = "INSERT INTO users (email, password, name, language, created_at, updated_at)
              VALUES (:email, :password, :name, :language, NOW(), NOW())";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password', $password);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':language', $language);

    if ($stmt->execute()) {
      return (int) $this->getPdo()->lastInsertId();
    }

    return null;
  }

  // Mettre à jour la langue des e-mails d'un utilisateur
  public function updateLanguage(int $id, string $language): bool {
    $query = "UPDATE users SET language = :language, updated_at = NOW()
              WHERE id = :id AND is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->bindParam(':language', $language);
    return $stmt->execute();
  }

  // Mettre à jour le nom et l'email d'un utilisateur (admin)
  public function updateUserInfo(int $id, string $name, string $email): bool {
    $this->releaseDeletedEmail($email);

    $query = "UPDATE users SET name = :name, email = :email, updated_at = NOW()
              WHERE id = :id AND is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':email', $email);
    return $stmt->execute();
  }

  // Changer le nom d'un utilisateur (depuis son profil)
  public function updateName(int $id, string $name): bool {
    $query = "UPDATE users SET name = :name WHERE id = :id AND is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->bindParam(':name', $name);
    return $stmt->execute();
  }

  // Comptes à avertir : 3 ans d'inactivité atteints dans moins de 30 jours, pas encore prévenus
  public function getUsersToWarn(int $inactivityYears, int $warningDays, int $limit): array {
    $query = "SELECT * FROM users
              WHERE is_deleted = FALSE AND is_admin = FALSE AND inactivity_warned_at IS NULL
                AND last_activity_at <= NOW() - INTERVAL :years YEAR + INTERVAL :days DAY
              ORDER BY last_activity_at LIMIT :max_rows";
    return $this->fetchInactiveUsers($query, $inactivityYears, $warningDays, $limit);
  }

  // Comptes à supprimer : 3 ans d'inactivité, et avertis depuis au moins 30 jours
  public function getUsersToDelete(int $inactivityYears, int $warningDays, int $limit): array {
    $query = "SELECT * FROM users
              WHERE is_deleted = FALSE AND is_admin = FALSE
                AND last_activity_at <= NOW() - INTERVAL :years YEAR
                AND inactivity_warned_at <= NOW() - INTERVAL :days DAY
              ORDER BY last_activity_at LIMIT :max_rows";
    return $this->fetchInactiveUsers($query, $inactivityYears, $warningDays, $limit);
  }

  private function fetchInactiveUsers(string $query, int $inactivityYears, int $warningDays, int $limit): array {
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':years', $inactivityYears, PDO::PARAM_INT);
    $stmt->bindParam(':days', $warningDays, PDO::PARAM_INT);
    $stmt->bindParam(':max_rows', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $stmt->setFetchMode(PDO::FETCH_CLASS, User::class);
    return $stmt->fetchAll();
  }

  // Noter l'envoi de l'avertissement (remis à zéro dès que le compte est utilisé, voir SessionRepository)
  public function markInactivityWarned(int $id): bool {
    $stmt = $this->getPdo()->prepare("UPDATE users SET inactivity_warned_at = NOW() WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    return $stmt->execute();
  }

  // Comptes supprimés mais dont les données n'ont pas encore été effacées
  public function getHiddenUsers(): array {
    $query = "SELECT * FROM users WHERE is_deleted = TRUE AND (name <> '' OR password <> '')";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->execute();
    $stmt->setFetchMode(PDO::FETCH_CLASS, User::class);
    return $stmt->fetchAll();
  }

  // Vérifier si un email existe déjà
  public function emailExists(string $email): bool {
    $query = "SELECT COUNT(*) as count FROM users WHERE email = :email AND is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    $result = $stmt->fetch();
    return $result['count'] > 0;
  }

  // Mettre à jour le mot de passe
  public function updatePassword(int $id, string $hashedPassword): bool {
    $query = "UPDATE users SET password = :password, updated_at = NOW() WHERE id = :id";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->bindParam(':password', $hashedPassword);
    return $stmt->execute();
  }

  // Récupérer tous les utilisateurs
  public function getAllUsers(): array {
    $query = "SELECT * FROM users WHERE is_deleted = FALSE ORDER BY created_at DESC";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->execute();
    $stmt->setFetchMode(PDO::FETCH_CLASS, User::class);
    return $stmt->fetchAll();
  }

  // Mettre à jour les droits d'un utilisateur (admin)
  public function updateUserRoles(int $id, bool $isAdmin, bool $isOrganizer, bool $isModerator): bool {
    $query = "UPDATE users SET 
              is_admin = :is_admin, 
              is_organizer = :is_organizer, 
              is_moderator = :is_moderator,
              updated_at = NOW() 
              WHERE id = :id AND is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->bindParam(':is_admin', $isAdmin, PDO::PARAM_INT);
    $stmt->bindParam(':is_organizer', $isOrganizer, PDO::PARAM_INT);
    $stmt->bindParam(':is_moderator', $isModerator, PDO::PARAM_INT);
    return $stmt->execute();
  }

  /**
   * Récupérer tous les utilisateurs administrateurs
   */
  public function getAllAdmins(): array {
    $query = "SELECT id, email, name FROM users 
              WHERE is_admin = TRUE AND is_deleted = FALSE";
    $stmt = $this->getPdo()->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}


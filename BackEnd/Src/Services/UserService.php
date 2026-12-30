<?php

namespace App\Services;

use App\Models\User;
use App\Models\ModelsDTO\UserDTO;
use App\Repositories\UserRepository;
use App\Utils\Logger;
use App\Validators\UserValidator;

class UserService {
  private UserRepository $userRepository;
  private AccountService $accountService;

  public function __construct(UserRepository $userRepository, AccountService $accountService) {
    $this->userRepository = $userRepository;
    $this->accountService = $accountService;
  }

  // Récupérer tous les utilisateurs (admin)
  public function getAllUsers(): array {
    $users = $this->userRepository->getAllUsers();
    
    $userDTOs = array_map(function($user) {
      return (new UserDTO($user))->toArray() + [
        'last_activity_at' => $user->last_activity_at,
        'inactivity_warned_at' => $user->inactivity_warned_at,
        'planned_deletion_date' => $this->accountService->getPlannedDeletionDate($user)
      ];
    }, $users);

    return [
      'success' => true,
      'message' => 'Utilisateurs récupérés avec succès',
      'data' => $userDTOs
    ];
  }

  // Mettre à jour les droits d'un utilisateur (admin)
  public function updateUserRoles(int $id, bool $isAdmin, bool $isOrganizer, bool $isModerator): array {
    $user = $this->userRepository->getUserById($id);

    if (!$user) {
      return [
        'success' => false,
        'message' => 'Utilisateur non trouvé'
      ];
    }

    // Sans administrateur, plus personne ne pourrait rendre ce droit
    if (!$isAdmin && $this->accountService->isLastAdmin($user)) {
      return [
        'success' => false,
        'message' => 'Impossible de retirer les droits du dernier administrateur'
      ];
    }

    $success = $this->userRepository->updateUserRoles($id, $isAdmin, $isOrganizer, $isModerator);

    if (!$success) {
      Logger::error('Failed to update user roles', ['user_id' => $id]);
      return [
        'success' => false,
        'message' => 'Erreur lors de la mise à jour des droits'
      ];
    }

    Logger::info('User roles updated successfully', ['user_id' => $id]);

    return [
      'success' => true,
      'message' => 'Droits mis à jour avec succès'
    ];
  }

  // Mettre à jour les informations d'un utilisateur (admin)
  public function updateUserInfo(int $id, string $name, string $email): array {
    $user = $this->userRepository->getUserById($id);

    if (!$user) {
      return [
        'success' => false,
        'message' => 'Utilisateur non trouvé'
      ];
    }

    // Vérifier si l'email est déjà utilisé par un autre utilisateur
    if ($email !== $user->email) {
      $existingUser = $this->userRepository->getUserByEmail($email);
      if ($existingUser && $existingUser->id !== $id) {
        return [
          'success' => false,
          'message' => 'Cet email est déjà utilisé par un autre utilisateur'
        ];
      }
    }

    // Valider le format de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return [
        'success' => false,
        'message' => 'Format d\'email invalide'
      ];
    }

    // Valider le nom (non vide et longueur)
    $nameLength = mb_strlen(trim($name));
    if ($nameLength < 2 || $nameLength > UserValidator::MAX_LENGTH) {
      return [
        'success' => false,
        'message' => 'Le nom doit contenir entre 2 et ' . UserValidator::MAX_LENGTH . ' caractères'
      ];
    }

    $success = $this->userRepository->updateUserInfo($id, trim($name), trim($email));

    if (!$success) {
      Logger::error('Failed to update user info', ['user_id' => $id]);
      return [
        'success' => false,
        'message' => 'Erreur lors de la mise à jour des informations'
      ];
    }

    Logger::info('User info updated successfully', ['user_id' => $id]);

    return [
      'success' => true,
      'message' => 'Informations mises à jour avec succès'
    ];
  }

  // Créer un utilisateur (admin)
  public function createUserByAdmin(string $name, string $email, string $password): array {
    // Valider le format de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return [
        'success' => false,
        'message' => 'Format d\'email invalide'
      ];
    }

    // Valider le nom (non vide et longueur)
    $nameLength = mb_strlen(trim($name));
    if ($nameLength < 2 || $nameLength > UserValidator::MAX_LENGTH) {
      return [
        'success' => false,
        'message' => 'Le nom doit contenir entre 2 et ' . UserValidator::MAX_LENGTH . ' caractères'
      ];
    }

    // Valider le mot de passe (longueur)
    if (strlen($password) < UserValidator::MIN_PASSWORD_LENGTH) {
      return [
        'success' => false,
        'message' => 'Le mot de passe doit contenir au moins ' . UserValidator::MIN_PASSWORD_LENGTH . ' caractères'
      ];
    }

    // Vérifier si l'email est déjà utilisé
    if ($this->userRepository->emailExists($email)) {
      return [
        'success' => false,
        'message' => 'Cet email est déjà utilisé'
      ];
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $userId = $this->userRepository->createUser(trim($email), $hashedPassword, trim($name));

    if (!$userId) {
      Logger::error('Failed to create user by admin', ['email' => $email]);
      return [
        'success' => false,
        'message' => 'Erreur lors de la création de l\'utilisateur'
      ];
    }

    Logger::info('User created by admin successfully', ['user_id' => $userId]);

    $createdUser = $this->userRepository->getUserById($userId);

    return [
      'success' => true,
      'message' => 'Utilisateur créé avec succès',
      'data' => (new UserDTO($createdUser))->toArray()
    ];
  }

  // Supprimer un utilisateur (admin) : ses données sont effacées définitivement
  public function adminDeleteUser(int $id): array {
    $user = $this->userRepository->getUserById($id);

    if (!$user) {
      return [
        'success' => false,
        'message' => 'Utilisateur non trouvé'
      ];
    }

    return $this->accountService->closeAccount($user);
  }
}

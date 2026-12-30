<?php

namespace App\Validators;

use App\Utils\Helpers;

class UserValidator {
  // Taille des colonnes name et email de la table users
  public const MAX_LENGTH = 255;
  // Même règle que config.MIN_PASSWORD_LENGTH (assets/js/config.js)
  public const MIN_PASSWORD_LENGTH = 8;

  // Valider les données d'inscription
  public function validateRegister(array $data): array {
    $errors = [];

    // Email
    if (Helpers::isEmpty($data['email'] ?? null)) {
      $errors['email'] = 'Veuillez saisir votre adresse email pour créer votre compte';
    } elseif (!Helpers::isValidEmail($data['email'])) {
      $errors['email'] = 'Cette adresse email n\'est pas valide. Veuillez vérifier le format (exemple : nom@domaine.com)';
    } elseif (mb_strlen($data['email']) > self::MAX_LENGTH) {
      $errors['email'] = 'Cette adresse email est trop longue';
    }

    // Password
    if (Helpers::isEmpty($data['password'] ?? null)) {
      $errors['password'] = 'Veuillez choisir un mot de passe pour sécuriser votre compte';
    } elseif (strlen($data['password']) < self::MIN_PASSWORD_LENGTH) {
      $errors['password'] = 'Votre mot de passe est trop court. Utilisez au moins ' . self::MIN_PASSWORD_LENGTH . ' caractères pour plus de sécurité';
    }

    // Name
    if (Helpers::isEmpty($data['name'] ?? null)) {
      $errors['name'] = 'Veuillez indiquer votre nom pour personnaliser votre profil';
    } elseif (mb_strlen($data['name']) < 2) {
      $errors['name'] = 'Votre nom est trop court. Veuillez saisir au moins 2 caractères';
    } elseif (mb_strlen($data['name']) > self::MAX_LENGTH) {
      $errors['name'] = 'Votre nom est trop long (' . self::MAX_LENGTH . ' caractères maximum)';
    } elseif (Helpers::containsHtml($data['name'])) {
      $errors['name'] = 'Votre nom ne peut pas contenir de code HTML ou de balises';
    }

    return $errors;
  }

  // Valider les données de connexion
  public function validateLogin(array $data): array {
    $errors = [];

    // Email
    if (Helpers::isEmpty($data['email'] ?? null)) {
      $errors['email'] = 'Veuillez saisir votre adresse email pour vous connecter';
    } elseif (!Helpers::isValidEmail($data['email'])) {
      $errors['email'] = 'L\'adresse email saisie n\'est pas valide. Veuillez vérifier le format';
    }

    // Password
    if (Helpers::isEmpty($data['password'] ?? null)) {
      $errors['password'] = 'Veuillez saisir votre mot de passe pour accéder à votre compte';
    }

    return $errors;
  }

  // Valider les données de mise à jour
  public function validateUpdate(array $data): array {
    $errors = [];

    // Name
    if (isset($data['name']) && !Helpers::isEmpty($data['name'])) {
      if (strlen($data['name']) < 2) {
        $errors['name'] = 'Le nom saisi est trop court. Veuillez entrer au moins 2 caractères';
      } elseif (Helpers::containsHtml($data['name'])) {
        $errors['name'] = 'Le nom ne peut pas contenir de code HTML ou de balises';
      }
    }

    return $errors;
  }
}

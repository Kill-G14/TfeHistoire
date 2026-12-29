<?php

namespace App\Validators;

use App\Utils\Helpers;

class ContactValidator {
  // Tailles des colonnes de la table contact_messages (message : limite choisie, la colonne en accepte plus)
  private const MAX_LENGTHS = ['name' => 255, 'email' => 255, 'subject' => 255, 'message' => 5000];

  // Valider les données du formulaire de contact
  public function validate(array $data): array {
    $errors = [];

    // Name
    if (Helpers::isEmpty($data['name'] ?? null)) {
      $errors['name'] = 'Veuillez indiquer votre nom';
    } elseif (mb_strlen($data['name']) < 2) {
      $errors['name'] = 'Le nom est trop court. Veuillez saisir au moins 2 caractères';
    } elseif (Helpers::containsHtml($data['name'])) {
      $errors['name'] = 'Le nom ne peut pas contenir de code HTML ou de balises';
    }

    // Email
    if (Helpers::isEmpty($data['email'] ?? null)) {
      $errors['email'] = 'Veuillez indiquer votre adresse email';
    } elseif (!Helpers::isValidEmail($data['email'])) {
      $errors['email'] = 'L\'adresse email n\'est pas valide';
    }

    // Subject
    if (Helpers::isEmpty($data['subject'] ?? null)) {
      $errors['subject'] = 'Veuillez indiquer le sujet de votre demande';
    } elseif (mb_strlen($data['subject']) < 3) {
      $errors['subject'] = 'Le sujet est trop court. Veuillez saisir au moins 3 caractères';
    } elseif (Helpers::containsHtml($data['subject'])) {
      $errors['subject'] = 'Le sujet ne peut pas contenir de code HTML ou de balises';
    }

    // Message
    if (Helpers::isEmpty($data['message'] ?? null)) {
      $errors['message'] = 'Veuillez décrire votre demande';
    } elseif (mb_strlen($data['message']) < 10) {
      $errors['message'] = 'Le message est trop court. Veuillez saisir au moins 10 caractères';
    } elseif (Helpers::containsHtml($data['message'])) {
      $errors['message'] = 'Le message ne peut pas contenir de code HTML ou de balises';
    }

    foreach (self::MAX_LENGTHS as $field => $maxLength) {
      if (!isset($errors[$field]) && mb_strlen($data[$field]) > $maxLength) {
        $errors[$field] = 'Texte trop long (' . $maxLength . ' caractères maximum)';
      }
    }

    return $errors;
  }
}

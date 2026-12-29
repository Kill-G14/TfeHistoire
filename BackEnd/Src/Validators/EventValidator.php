<?php

namespace App\Validators;

use App\Utils\Helpers;

class EventValidator {
  // Tailles des colonnes de la table events (description : limite choisie, la colonne en accepte plus)
  public const MAX_LENGTHS = [
    'title' => 255,
    'description' => 5000,
    'country' => 100,
    'city' => 100,
    'postal_code' => 20,
    'address' => 255,
  ];

  // Mêmes listes que le formulaire de création (createEvent.html et utils/countries.js) :
  // les filtres, les drapeaux et les traductions du site reposent sur ces noms exacts
  public const CATEGORIES = [
    'Festival Médiéval', 'Carnaval', 'Reconstitution Historique',
    'Fête Traditionnelle', 'Célébration Religieuse', 'Autre',
  ];
  public const COUNTRIES = [
    'Albanie', 'Allemagne', 'Andorre', 'Autriche', 'Belgique', 'Biélorussie', 'Bosnie-Herzégovine',
    'Bulgarie', 'Chypre', 'Croatie', 'Danemark', 'Espagne', 'Estonie', 'Finlande', 'France', 'Grèce',
    'Hongrie', 'Irlande', 'Islande', 'Italie', 'Kosovo', 'Lettonie', 'Liechtenstein', 'Lituanie',
    'Luxembourg', 'Macédoine du Nord', 'Malte', 'Moldavie', 'Monaco', 'Monténégro', 'Norvège',
    'Pays-Bas', 'Pologne', 'Portugal', 'République Tchèque', 'Roumanie', 'Royaume-Uni', 'Russie',
    'Saint-Marin', 'Serbie', 'Slovaquie', 'Slovénie', 'Suède', 'Suisse', 'Ukraine', 'Vatican',
  ];

  // Valider les données d'un événement ($allowPastDate : import d'événements déjà passés)
  public function validate(array $data, bool $allowPastDate = false): array {
    $errors = [];

    // Title
    if (Helpers::isEmpty($data['title'] ?? null)) {
      $errors['title'] = 'Veuillez donner un titre à votre événement pour attirer les visiteurs';
    } elseif (mb_strlen($data['title']) < 3) {
      $errors['title'] = 'Le titre est trop court. Veuillez saisir au moins 3 caractères pour décrire votre événement';
    }

    // Description
    if (Helpers::isEmpty($data['description'] ?? null)) {
      $errors['description'] = 'Veuillez décrire votre événement pour donner envie aux participants de venir';
    } elseif (mb_strlen($data['description']) < 10) {
      $errors['description'] = 'La description est trop courte. Décrivez votre événement avec au moins 10 caractères';
    }

    // Country
    if (Helpers::isEmpty($data['country'] ?? null)) {
      $errors['country'] = 'Veuillez sélectionner le pays où se déroule votre événement';
    }

    // City
    if (Helpers::isEmpty($data['city'] ?? null)) {
      $errors['city'] = 'Veuillez indiquer la ville où aura lieu votre événement';
    }

    // Postal code
    if (Helpers::isEmpty($data['postal_code'] ?? null)) {
      $errors['postal_code'] = 'Le code postal est nécessaire pour localiser précisément votre événement';
    }

    // Address
    if (Helpers::isEmpty($data['address'] ?? null)) {
      $errors['address'] = 'Veuillez saisir l\'adresse complète du lieu de l\'événement';
    }

    // Aucun HTML dans les champs texte : le front échappe déjà, mais le back ne doit pas
    // dépendre du front (une requête peut être envoyée sans passer par l'interface)
    $textFields = [
      'title' => 'Le titre',
      'description' => 'La description',
      'country' => 'Le pays',
      'city' => 'La ville',
      'postal_code' => 'Le code postal',
      'address' => 'L\'adresse',
      'category' => 'La catégorie',
    ];
    foreach ($textFields as $field => $label) {
      $maxLength = self::MAX_LENGTHS[$field] ?? null;
      if ($maxLength && !isset($errors[$field]) && mb_strlen($data[$field]) > $maxLength) {
        $errors[$field] = $label . ' ne peut pas dépasser ' . $maxLength . ' caractères';
      }
      if (!isset($errors[$field]) && Helpers::containsHtml($data[$field] ?? null)) {
        $errors[$field] = $label . ' ne peut pas contenir de code HTML ou de balises';
      }
    }

    // Date
    if (Helpers::isEmpty($data['date'] ?? null)) {
      $errors['date'] = 'Veuillez indiquer la date à laquelle aura lieu votre événement';
    } elseif (!Helpers::isValidDate($data['date'])) {
      $errors['date'] = 'Le format de la date n\'est pas valide. Utilisez le format AAAA-MM-JJ (exemple : 2026-12-25)';
    } elseif (!$allowPastDate && $data['date'] < date('Y-m-d')) {
      $errors['date'] = 'La date de l\'événement ne peut pas être passée';
    }

    // Time
    if (Helpers::isEmpty($data['time'] ?? null)) {
      $errors['time'] = 'Veuillez préciser l\'heure de début de votre événement';
    } elseif (!Helpers::isValidTime($data['time'])) {
      $errors['time'] = 'Le format de l\'heure n\'est pas valide. Utilisez le format HH:MM (exemple : 14:30)';
    }

    // Category
    if (Helpers::isEmpty($data['category'] ?? null)) {
      $errors['category'] = 'Veuillez choisir une catégorie pour aider les visiteurs à trouver votre événement';
    } elseif (!isset($errors['category']) && !in_array($data['category'], self::CATEGORIES, true)) {
      $errors['category'] = 'Cette catégorie n\'existe pas';
    }

    // Pays : uniquement ceux de la liste proposée
    if (!isset($errors['country']) && !in_array($data['country'], self::COUNTRIES, true)) {
      $errors['country'] = 'Ce pays n\'est pas dans la liste proposée';
    }

    // Ticket quantity (optionnel) - capacité maximale de l'événement, 0/vide = illimité
    if (isset($data['ticket_quantity']) && !Helpers::isEmpty($data['ticket_quantity'])) {
      if (!preg_match('/^\d{1,7}$/', (string) $data['ticket_quantity'])) {
        $errors['ticket_quantity'] = 'Le nombre de places doit être un nombre entier positif';
      }
    }

    // Latitude (optionnel)
    if (isset($data['latitude']) && !Helpers::isEmpty($data['latitude'])) {
      if (!is_numeric($data['latitude']) || $data['latitude'] < -90 || $data['latitude'] > 90) {
        $errors['latitude'] = 'La latitude doit être un nombre compris entre -90 et 90 degrés';
      }
    }

    // Longitude (optionnel)
    if (isset($data['longitude']) && !Helpers::isEmpty($data['longitude'])) {
      if (!is_numeric($data['longitude']) || $data['longitude'] < -180 || $data['longitude'] > 180) {
        $errors['longitude'] = 'La longitude doit être un nombre compris entre -180 et 180 degrés';
      }
    }

    // Image Event (optionnel)
    if (isset($data['image_event']) && !Helpers::isEmpty($data['image_event'])) {
      // Vérifier que c'est un nom de fichier valide (avec extension d'image)
      $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
      $extension = strtolower(pathinfo($data['image_event'], PATHINFO_EXTENSION));

      if (!in_array($extension, $allowedExtensions)) {
        $errors['image_event'] = 'Le format de l\'image n\'est pas supporté. Utilisez JPG, JPEG, PNG ou WEBP uniquement';
      }
    }

    return $errors;
  }
}

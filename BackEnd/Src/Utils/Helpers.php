<?php

namespace App\Utils;

class Helpers {
  /**
   * Options cURL de vérification du certificat HTTPS, à utiliser pour tout appel à un service externe
   */
  public static function getCurlSslOptions(): array {
    $options = [
      CURLOPT_SSL_VERIFYPEER => true,
      CURLOPT_SSL_VERIFYHOST => 2
    ];

    // Sous Windows (développement), PHP n'a pas de liste de certificats : utiliser celle du système
    if (PHP_OS_FAMILY === 'Windows') {
      $options[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
    }

    return $options;
  }

  // Valider une adresse email
  public static function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
  }

  // Détecter une balise HTML dans un texte saisi (<b>, </div>, <script, <!-- ...).
  // Un simple "<" suivi d'un espace ou d'un chiffre (ex. "2 < 3") reste autorisé.
  public static function containsHtml($value): bool {
    return is_string($value) && preg_match('/<[a-zA-Z\/!?]/', $value) === 1;
  }

  // Valider une date au format Y-m-d
  public static function isValidDate(string $date): bool {
    $dateTime = \DateTime::createFromFormat('Y-m-d', $date);
    return $dateTime && $dateTime->format('Y-m-d') === $date;
  }

  // Valider une heure au format H:i
  public static function isValidTime(string $time): bool {
    $timeObj = \DateTime::createFromFormat('H:i', $time);
    return $timeObj && $timeObj->format('H:i') === $time;
  }

  // Vérifier si une chaîne est vide
  public static function isEmpty(?string $value): bool {
    return $value === null || trim($value) === '';
  }
}

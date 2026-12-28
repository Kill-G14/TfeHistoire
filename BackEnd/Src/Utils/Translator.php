<?php

namespace App\Utils;

/**
 * Textes des e-mails dans la langue de l'utilisateur.
 *
 * Une langue = un fichier BackEnd/lang/<code>.php qui retourne un tableau de textes.
 * Ajouter une langue : copier fr.php sous le nouveau code et traduire, rien d'autre à modifier.
 */
class Translator {
  // Langue d'origine du site : sert de secours pour une langue ou un texte absent
  public const DEFAULT_LANGUAGE = 'fr';

  private static array $loaded = [];

  // Une langue est acceptée si son fichier de textes existe (code de 2 lettres uniquement :
  // la valeur vient du client, elle ne doit jamais permettre d'ouvrir un autre fichier)
  public static function isSupported($language): bool {
    return is_string($language)
      && preg_match('/^[a-z]{2}$/', $language) === 1
      && is_file(self::getFilePath($language));
  }

  // Langue utilisable : celle demandée si elle existe, sinon la langue par défaut
  public static function normalize($language): string {
    return self::isSupported($language) ? $language : self::DEFAULT_LANGUAGE;
  }

  /**
   * Texte traduit. Les {nom} sont remplacés par $params (valeurs insérées telles quelles :
   * l'appelant échappe ce qui ira dans du HTML).
   */
  public static function get(string $language, string $key, array $params = []): string {
    $text = self::load(self::normalize($language))[$key]
      ?? self::load(self::DEFAULT_LANGUAGE)[$key]
      ?? $key;

    foreach ($params as $name => $value) {
      $text = str_replace('{' . $name . '}', (string) $value, $text);
    }

    return $text;
  }

  private static function load(string $language): array {
    if (!isset(self::$loaded[$language])) {
      $texts = require self::getFilePath($language);
      self::$loaded[$language] = is_array($texts) ? $texts : [];
    }
    return self::$loaded[$language];
  }

  private static function getFilePath(string $language): string {
    return __DIR__ . '/../../lang/' . $language . '.php';
  }
}

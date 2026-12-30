<?php

namespace App\Utils;

class Logger {
  private const LOG_FILE = __DIR__ . '/../../logs/app.log';
  private const ERROR_FILE = __DIR__ . '/../../logs/error.log';

  // Logger une information
  public static function info(string $message, array $context = []): void {
    self::log('INFO', $message, $context, self::LOG_FILE);
  }

  // Logger une erreur
  public static function error(string $message, array $context = []): void {
    self::log('ERROR', $message, $context, self::ERROR_FILE);
  }

  // Logger un avertissement
  public static function warning(string $message, array $context = []): void {
    self::log('WARNING', $message, $context, self::LOG_FILE);
  }

  // Logger un debug
  public static function debug(string $message, array $context = []): void {
    self::log('DEBUG', $message, $context, self::LOG_FILE);
  }

  // Retirer les lignes plus anciennes que le nombre de jours indiqué
  public static function purge(int $daysToKeep): void {
    self::purgeFile(self::LOG_FILE, $daysToKeep);
    self::purgeFile(self::ERROR_FILE, $daysToKeep);
  }

  public static function purgeFile(string $file, int $daysToKeep): void {
    if (!is_file($file)) {
      return;
    }

    $oldestDate = date('Y-m-d', strtotime('-' . $daysToKeep . ' days'));
    $source = fopen($file, 'r');

    // Les lignes sont dans l'ordre chronologique : chercher la première à garder
    $keptFrom = 0;
    while (($line = fgets($source)) !== false) {
      if (preg_match('/^\[(\d{4}-\d{2}-\d{2}) /', $line, $matches) && $matches[1] >= $oldestDate) {
        break;
      }
      $keptFrom = ftell($source);
    }

    if ($keptFrom === 0) {
      fclose($source);
      return;
    }

    // Copie puis remplacement : une interruption ne laisse pas un fichier à moitié écrit
    $temporaryFile = $file . '.tmp';
    $target = fopen($temporaryFile, 'w');
    stream_copy_to_stream($source, $target, null, $keptFrom);
    fclose($source);
    fclose($target);
    rename($temporaryFile, $file);
  }

  // Méthode privée pour écrire dans le fichier
  private static function log(string $level, string $message, array $context, string $file): void {
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' | Context: ' . json_encode($context) : '';
    $logMessage = sprintf("[%s] [%s] %s%s\n", $timestamp, $level, $message, $contextStr);

    // Créer le dossier logs s'il n'existe pas
    $logDir = dirname($file);
    if (!is_dir($logDir)) {
      mkdir($logDir, 0777, true);
    }

    error_log($logMessage, 3, $file);
  }
}

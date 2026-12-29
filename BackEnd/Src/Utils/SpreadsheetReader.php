<?php

namespace App\Utils;

use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use ZipArchive;

/**
 * Lit un tableau (CSV, Excel .xlsx ou JSON) et renvoie ses lignes sous forme de textes.
 * Chaque ligne est un tableau de cellules ; la clé est le numéro de ligne dans le fichier.
 */
class SpreadsheetReader {
  public const ALLOWED_EXTENSIONS = ['csv', 'xlsx', 'json'];

  // Un .xlsx est une archive compressée : on limite la taille décompressée (protection "zip bomb")
  private const MAX_XML_SIZE = 8 * 1024 * 1024;

  /**
   * @throws InvalidArgumentException Avec un message affichable si le fichier est illisible
   */
  public static function read(string $path, string $extension): array {
    switch ($extension) {
      case 'csv':
        return self::readCsv($path);
      case 'xlsx':
        return self::readXlsx($path);
      case 'json':
        return self::readJson($path);
      default:
        throw new InvalidArgumentException('Format de fichier non autorisé. Formats acceptés : CSV, Excel (.xlsx), JSON');
    }
  }

  // ---------- CSV ----------

  private static function readCsv(string $path): array {
    $content = self::toUtf8((string) file_get_contents($path));
    if (strpos($content, "\0") !== false) {
      throw new InvalidArgumentException('Ce fichier n\'est pas un CSV valide');
    }

    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $content);
    rewind($stream);

    $separator = self::detectSeparator($content);
    $rows = [];
    $lineNumber = 1;
    while (($cells = fgetcsv($stream, 0, $separator, '"', '')) !== false) {
      $rows[$lineNumber] = array_map(fn($cell) => trim((string) $cell), $cells);
      $lineNumber++;
    }
    fclose($stream);

    return $rows;
  }

  // Excel en français enregistre les CSV en Windows-1252, les autres outils en UTF-8
  private static function toUtf8(string $content): string {
    if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
      return substr($content, 3);
    }
    return mb_check_encoding($content, 'UTF-8')
      ? $content
      : mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
  }

  // Le séparateur dépend du pays : on garde celui qui revient le plus dans la ligne d'en-tête
  private static function detectSeparator(string $content): string {
    $header = strtok($content, "\r\n") ?: '';
    $counts = [];
    foreach ([';', ',', "\t"] as $separator) {
      $counts[$separator] = substr_count($header, $separator);
    }
    arsort($counts);
    return (string) array_key_first($counts);
  }

  // ---------- JSON ----------

  // Format attendu : [{"titre": "...", "date": "..."}, ...]
  private static function readJson(string $path): array {
    $items = json_decode(self::toUtf8((string) file_get_contents($path)), true);
    if (!is_array($items) || count(array_filter($items, 'is_array')) !== count($items)) {
      throw new InvalidArgumentException('Le fichier JSON doit contenir une liste d\'événements');
    }

    $headers = [];
    foreach ($items as $item) {
      foreach (array_keys($item) as $key) {
        $headers[$key] = true;
      }
    }
    $headers = array_map('strval', array_keys($headers));

    $rows = [1 => $headers];
    foreach ($items as $item) {
      $cells = [];
      foreach ($headers as $header) {
        $value = $item[$header] ?? '';
        $cells[] = is_scalar($value) ? trim((string) $value) : '';
      }
      $rows[] = $cells;
    }
    return $rows;
  }

  // ---------- Excel (.xlsx) ----------

  private static function readXlsx(string $path): array {
    if (!class_exists(ZipArchive::class)) {
      throw new InvalidArgumentException('La lecture des fichiers Excel n\'est pas activée sur ce serveur. Utilisez un fichier CSV');
    }

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
      throw new InvalidArgumentException('Ce fichier n\'est pas un fichier Excel (.xlsx) valide');
    }

    try {
      $sharedStrings = self::readSharedStrings($zip);
      $sheet = self::loadXml($zip, self::findFirstSheet($zip));
      if (!$sheet) {
        throw new InvalidArgumentException('Aucune feuille lisible dans ce fichier Excel');
      }

      $rows = [];
      $lineNumber = 0;
      foreach ($sheet->getElementsByTagNameNS('*', 'row') as $row) {
        $lineNumber = (int) $row->getAttribute('r') ?: $lineNumber + 1;
        $rows[$lineNumber] = self::readXlsxRow($row, $sharedStrings);
      }
      return $rows;
    } finally {
      $zip->close();
    }
  }

  private static function readXlsxRow(DOMElement $row, array $sharedStrings): array {
    $cells = [];
    $column = -1;
    foreach ($row->getElementsByTagNameNS('*', 'c') as $cell) {
      // Excel n'écrit pas les cellules vides : la position vient de la référence (ex. "C4")
      $column = self::columnIndex($cell->getAttribute('r')) ?? $column + 1;
      if ($column > 100) {
        continue;
      }

      if ($cell->getAttribute('t') === 'inlineStr') {
        $value = self::readText($cell);
      } else {
        $valueNode = $cell->getElementsByTagNameNS('*', 'v')->item(0);
        $value = $valueNode ? $valueNode->textContent : '';
        if ($cell->getAttribute('t') === 's') {
          $value = $sharedStrings[(int) $value] ?? '';
        }
      }
      $cells[$column] = trim($value);
    }

    // Combler les cellules manquantes pour garder l'alignement avec les en-têtes
    return $cells ? array_replace(array_fill(0, max(array_keys($cells)) + 1, ''), $cells) : [];
  }

  // "C4" -> 2
  private static function columnIndex(string $reference): ?int {
    if (!preg_match('/^([A-Z]{1,3})\d+$/', $reference, $matches)) {
      return null;
    }
    $index = 0;
    foreach (str_split($matches[1]) as $letter) {
      $index = $index * 26 + ord($letter) - 64;
    }
    return $index - 1;
  }

  private static function readSharedStrings(ZipArchive $zip): array {
    $document = self::loadXml($zip, 'xl/sharedStrings.xml');
    $strings = [];
    if ($document) {
      foreach ($document->getElementsByTagNameNS('*', 'si') as $item) {
        $strings[] = self::readText($item);
      }
    }
    return $strings;
  }

  // Un texte mis en forme est découpé en plusieurs balises <t>
  private static function readText(DOMElement $element): string {
    $text = '';
    foreach ($element->getElementsByTagNameNS('*', 't') as $node) {
      // <rPh> contient une aide phonétique (japonais), pas le texte affiché
      if ($node->parentNode->localName !== 'rPh') {
        $text .= $node->textContent;
      }
    }
    return $text;
  }

  // La première feuille du classeur n'est pas toujours sheet1.xml
  private static function findFirstSheet(ZipArchive $zip): string {
    $workbook = self::loadXml($zip, 'xl/workbook.xml');
    $relations = self::loadXml($zip, 'xl/_rels/workbook.xml.rels');
    $sheet = $workbook ? $workbook->getElementsByTagNameNS('*', 'sheet')->item(0) : null;
    if ($sheet && $relations) {
      $relationId = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
      foreach ($relations->getElementsByTagNameNS('*', 'Relationship') as $relation) {
        if ($relation->getAttribute('Id') === $relationId) {
          $target = $relation->getAttribute('Target');
          return $target[0] === '/' ? ltrim($target, '/') : 'xl/' . $target;
        }
      }
    }
    return 'xl/worksheets/sheet1.xml';
  }

  private static function loadXml(ZipArchive $zip, string $name): ?DOMDocument {
    $stat = $zip->statName($name);
    if (!$stat) {
      return null;
    }
    if ($stat['size'] > self::MAX_XML_SIZE) {
      throw new InvalidArgumentException('Ce fichier Excel est trop volumineux. Découpez-le en plusieurs fichiers');
    }

    $xml = (string) $zip->getFromName($name, self::MAX_XML_SIZE);
    $document = new DOMDocument();
    // Un fichier Excel ne contient jamais de DOCTYPE : on le refuse (attaques par entités XML)
    if (stripos($xml, '<!DOCTYPE') !== false || !@$document->loadXML($xml, LIBXML_NONET)) {
      throw new InvalidArgumentException('Ce fichier Excel est endommagé ou illisible');
    }
    return $document;
  }
}

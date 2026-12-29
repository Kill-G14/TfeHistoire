<?php

namespace App\Services;

use App\Models\Event;
use App\Repositories\EventRepository;
use App\Utils\Logger;
use App\Utils\SpreadsheetReader;
use App\Validators\EventValidator;
use DateTime;
use InvalidArgumentException;

/**
 * Import d'événements depuis un fichier CSV, Excel ou JSON (AdminOffice).
 * preview() analyse le fichier sans rien enregistrer, import() crée les lignes valides.
 */
class EventImportService {
  private const MAX_ROWS = 1000;

  // Intitulés de colonnes acceptés, sans accent, espace ni majuscule
  private const COLUMN_NAMES = [
    'title' => ['titre', 'title', 'nom', 'name', 'evenement', 'event'],
    'description' => ['description', 'details'],
    'category' => ['categorie', 'category', 'type'],
    'country' => ['pays', 'country'],
    'city' => ['ville', 'city'],
    'postal_code' => ['codepostal', 'cp', 'postalcode', 'zip', 'zipcode'],
    'address' => ['adresse', 'address', 'lieu'],
    'date' => ['date', 'datedebut', 'startdate'],
    'time' => ['heure', 'time', 'heuredebut', 'starttime', 'horaire'],
    'ticket_quantity' => ['places', 'nombredeplaces', 'nbplaces', 'capacite', 'ticketquantity', 'capacity'],
    'latitude' => ['latitude', 'lat'],
    'longitude' => ['longitude', 'lng', 'lon', 'long'],
  ];

  private const REQUIRED_COLUMNS = [
    'title' => 'Titre',
    'description' => 'Description',
    'category' => 'Catégorie',
    'country' => 'Pays',
    'city' => 'Ville',
    'postal_code' => 'Code postal',
    'address' => 'Adresse',
    'date' => 'Date',
    'time' => 'Heure',
  ];

  // Tailles des colonnes de la table events
  private const MAX_LENGTHS = [
    'title' => 255,
    'country' => 100,
    'city' => 100,
    'postal_code' => 20,
    'address' => 255,
  ];

  // Mêmes listes que le formulaire de création (createEvent.html et utils/countries.js) :
  // les filtres, les drapeaux et les traductions du site reposent sur ces noms exacts
  private const CATEGORIES = [
    'Festival Médiéval', 'Carnaval', 'Reconstitution Historique',
    'Fête Traditionnelle', 'Célébration Religieuse', 'Autre',
  ];
  private const COUNTRIES = [
    'Albanie', 'Allemagne', 'Andorre', 'Autriche', 'Belgique', 'Biélorussie', 'Bosnie-Herzégovine',
    'Bulgarie', 'Chypre', 'Croatie', 'Danemark', 'Espagne', 'Estonie', 'Finlande', 'France', 'Grèce',
    'Hongrie', 'Irlande', 'Islande', 'Italie', 'Kosovo', 'Lettonie', 'Liechtenstein', 'Lituanie',
    'Luxembourg', 'Macédoine du Nord', 'Malte', 'Moldavie', 'Monaco', 'Monténégro', 'Norvège',
    'Pays-Bas', 'Pologne', 'Portugal', 'République Tchèque', 'Roumanie', 'Royaume-Uni', 'Russie',
    'Saint-Marin', 'Serbie', 'Slovaquie', 'Slovénie', 'Suède', 'Suisse', 'Ukraine', 'Vatican',
  ];

  private EventRepository $eventRepository;
  private EventValidator $eventValidator;

  public function __construct(EventRepository $eventRepository, EventValidator $eventValidator) {
    $this->eventRepository = $eventRepository;
    $this->eventValidator = $eventValidator;
  }

  // Analyser le fichier et indiquer ce qui sera importé, ligne par ligne
  public function preview(string $path, string $extension): array {
    try {
      $rows = $this->analyzeFile($path, $extension);
    } catch (InvalidArgumentException $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }

    return [
      'success' => true,
      'message' => 'Fichier analysé',
      'data' => ['rows' => $rows]
    ];
  }

  // Enregistrer les lignes valides ; les lignes en erreur et les doublons sont ignorés.
  // $locations : positions trouvées à partir des adresses, par numéro de ligne
  public function import(string $path, string $extension, int $userId, bool $isApproved, array $locations = []): array {
    // Le fichier est réanalysé : on ne fait pas confiance au résultat affiché par le navigateur
    try {
      $rows = $this->analyzeFile($path, $extension);
    } catch (InvalidArgumentException $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }

    $events = [];
    foreach ($rows as $row) {
      if ($row['status'] === 'ready') {
        $event = $this->addLocation($row['event'], $locations[$row['line']] ?? null);
        $events[] = $this->buildEvent($event, $userId);
      }
    }

    if (empty($events)) {
      return ['success' => false, 'message' => 'Aucun événement à importer dans ce fichier'];
    }

    if (!$this->eventRepository->createEvents($events, $isApproved)) {
      Logger::error('Failed to import events', ['user_id' => $userId]);
      return ['success' => false, 'message' => 'Erreur lors de l\'import : aucun événement n\'a été créé'];
    }

    Logger::info('Events imported', ['user_id' => $userId, 'count' => count($events)]);

    return [
      'success' => true,
      'message' => count($events) . ' événement(s) importé(s)',
      'data' => ['imported' => count($events), 'skipped' => count($rows) - count($events)]
    ];
  }

  /**
   * @throws InvalidArgumentException Si le fichier est illisible ou incomplet
   */
  private function analyzeFile(string $path, string $extension): array {
    $lines = array_filter(
      SpreadsheetReader::read($path, $extension),
      fn($cells) => implode('', $cells) !== ''
    );
    if (count($lines) < 2) {
      throw new InvalidArgumentException('Le fichier ne contient aucun événement');
    }
    if (count($lines) - 1 > self::MAX_ROWS) {
      throw new InvalidArgumentException('Le fichier contient trop d\'événements (maximum ' . self::MAX_ROWS . '). Découpez-le en plusieurs fichiers');
    }

    $headerLine = array_key_first($lines);
    $columns = $this->matchColumns($lines[$headerLine]);
    unset($lines[$headerLine]);

    $rows = [];
    $seenEvents = [];
    foreach ($lines as $lineNumber => $cells) {
      $event = [];
      foreach ($columns as $field => $index) {
        $event[$field] = $cells[$index] ?? '';
      }
      $rows[] = $this->analyzeRow($lineNumber, $this->normalizeEvent($event), $seenEvents);
    }
    return $rows;
  }

  // Associer chaque champ à la position de sa colonne dans le fichier
  private function matchColumns(array $headers): array {
    $columns = [];
    foreach ($headers as $index => $header) {
      $simplifiedHeader = $this->simplify($header);
      foreach (self::COLUMN_NAMES as $field => $names) {
        if (!isset($columns[$field]) && in_array($simplifiedHeader, $names, true)) {
          $columns[$field] = $index;
        }
      }
    }

    $missingColumns = array_diff_key(self::REQUIRED_COLUMNS, $columns);
    if (!empty($missingColumns)) {
      throw new InvalidArgumentException(
        'Colonnes manquantes : ' . implode(', ', $missingColumns) . '. La première ligne du fichier doit contenir le nom des colonnes'
      );
    }
    return $columns;
  }

  private function analyzeRow(int $lineNumber, array $event, array &$seenEvents): array {
    $errors = $this->eventValidator->validate($event);

    // Messages adaptés à un fichier plutôt qu'à un formulaire
    if ($event['date'] !== '' && isset($errors['date'])) {
      $errors['date'] = 'Date non reconnue : « ' . $event['date'] . ' » (exemple attendu : 25/12/2027)';
    }
    if ($event['time'] !== '' && isset($errors['time'])) {
      $errors['time'] = 'Heure non reconnue : « ' . $event['time'] . ' » (exemple attendu : 14:30)';
    }
    foreach (self::REQUIRED_COLUMNS as $field => $label) {
      if ($event[$field] === '') {
        $errors[$field] = $label . ' : valeur manquante';
      }
    }

    if (!isset($errors['category']) && !in_array($event['category'], self::CATEGORIES, true)) {
      $errors['category'] = 'Catégorie inconnue : « ' . $event['category'] . ' »';
    }
    if (!isset($errors['country']) && !in_array($event['country'], self::COUNTRIES, true)) {
      $errors['country'] = 'Pays inconnu : « ' . $event['country'] . ' » (nom attendu en français)';
    }
    foreach (self::MAX_LENGTHS as $field => $maxLength) {
      if (!isset($errors[$field]) && mb_strlen($event[$field]) > $maxLength) {
        $errors[$field] = self::REQUIRED_COLUMNS[$field] . ' : ' . $maxLength . ' caractères maximum';
      }
    }
    $quantity = $event['ticket_quantity'] ?? '';
    if ($quantity !== '' && !preg_match('/^\d{1,7}$/', $quantity)) {
      $errors['ticket_quantity'] = 'Le nombre de places doit être un nombre entier positif';
    }

    $row = [
      'line' => $lineNumber,
      'status' => 'ready',
      'messages' => array_values($errors),
      'event' => $event
    ];
    if (!empty($errors)) {
      $row['status'] = 'error';
      return $row;
    }

    // Même titre, même ville et même date : déjà présent sur le site ou plus haut dans le fichier
    $eventKey = $this->simplify($event['title']) . '|' . $this->simplify($event['city']) . '|' . $event['date'];
    if (isset($seenEvents[$eventKey])) {
      $row['status'] = 'duplicate';
      $row['messages'][] = 'Identique à la ligne ' . $seenEvents[$eventKey];
      return $row;
    }
    $seenEvents[$eventKey] = $lineNumber;
    if ($this->eventRepository->eventExists($event['title'], $event['city'], $event['date'])) {
      $row['status'] = 'duplicate';
      $row['messages'][] = 'Cet événement existe déjà sur le site';
      return $row;
    }

    // Avertissements : la ligne reste importable
    if ($event['date'] < date('Y-m-d')) {
      $row['messages'][] = 'La date est déjà passée';
    }
    return $row;
  }

  // Ramener les valeurs du fichier au format attendu par le site
  private function normalizeEvent(array $event): array {
    $event['date'] = $this->normalizeDate($event['date']);
    $event['time'] = $this->normalizeTime($event['time']);
    $event['category'] = $this->findOfficialName($event['category'], self::CATEGORIES);
    $event['country'] = $this->findOfficialName($event['country'], self::COUNTRIES);

    // "48,85" est l'écriture française de 48.85
    foreach (['latitude', 'longitude'] as $field) {
      if (isset($event[$field])) {
        $event[$field] = str_replace(',', '.', $event[$field]);
      }
    }

    // Excel retire le zéro initial des codes postaux à 5 chiffres (06300 devient 6300)
    $hasFiveDigits = in_array($event['country'], ['France', 'Italie', 'Espagne', 'Allemagne'], true);
    if ($hasFiveDigits && preg_match('/^\d{3,4}$/', $event['postal_code'])) {
      $event['postal_code'] = str_pad($event['postal_code'], 5, '0', STR_PAD_LEFT);
    }
    return $event;
  }

  // Une valeur non reconnue est renvoyée telle quelle : la validation la signalera
  private function normalizeDate(string $value): string {
    // Excel stocke une date sous forme de nombre de jours depuis le 30/12/1899
    if (preg_match('/^\d{5}(\.\d+)?$/', $value)) {
      return (new DateTime('1899-12-30'))->modify('+' . (int) $value . ' days')->format('Y-m-d');
    }

    // Retirer l'heure éventuelle, puis uniformiser les séparateurs
    $date = preg_replace('/[T ]\d{1,2}:.*$/', '', $value);
    $date = str_replace(['-', '.'], '/', $date);
    foreach (['Y/m/d', 'Y/n/j', 'd/m/Y', 'j/n/Y', 'd/m/y', 'j/n/y'] as $format) {
      $parsedDate = DateTime::createFromFormat($format, $date);
      if ($parsedDate && $parsedDate->format($format) === $date) {
        return $parsedDate->format('Y-m-d');
      }
    }
    return $value;
  }

  private function normalizeTime(string $value): string {
    // Excel stocke une heure sous forme de fraction de journée (0,5 = midi)
    if (preg_match('/^0(\.\d+)?$|^0?\.\d+$|^\d(\.\d+)?E-\d+$/i', $value)) {
      $minutes = (int) round((float) $value * 1440) % 1440;
      return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    // 14:30, 14:30:00, 14h30, 14h
    if (preg_match('/^(\d{1,2})\s*[:hH]\s*(\d{2})?(:\d{2})?$/', $value, $matches)) {
      return sprintf('%02d:%02d', $matches[1], $matches[2] ?? 0);
    }
    return $value;
  }

  // "festival medieval" -> "Festival Médiéval"
  private function findOfficialName(string $value, array $officialNames): string {
    foreach ($officialNames as $officialName) {
      if ($this->simplify($officialName) === $this->simplify($value)) {
        return $officialName;
      }
    }
    return $value;
  }

  // Retirer accents, majuscules, espaces et ponctuation pour comparer deux textes
  private function simplify(string $value): string {
    $value = strtr(mb_strtolower($value), [
      'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c',
      'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'í' => 'i',
      'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
    ]);
    return preg_replace('/[^\p{L}\p{N}]/u', '', $value);
  }

  // Compléter la position d'un événement si le fichier ne la donne pas
  private function addLocation(array $event, $location): array {
    if ($this->hasLocation($event) || !is_array($location)) {
      return $event;
    }

    $latitude = $location['latitude'] ?? null;
    $longitude = $location['longitude'] ?? null;
    if (is_numeric($latitude) && abs($latitude) <= 90 && is_numeric($longitude) && abs($longitude) <= 180) {
      $event['latitude'] = (string) $latitude;
      $event['longitude'] = (string) $longitude;
    }
    return $event;
  }

  private function hasLocation(array $event): bool {
    return ($event['latitude'] ?? '') !== '' && ($event['longitude'] ?? '') !== '';
  }

  private function buildEvent(array $data, int $userId): Event {
    $hasLocation = $this->hasLocation($data);

    $event = new Event();
    $event->user_id = $userId;
    $event->title = $data['title'];
    $event->description = $data['description'];
    $event->country = $data['country'];
    $event->city = $data['city'];
    $event->postal_code = $data['postal_code'];
    $event->address = $data['address'];
    $event->latitude = $hasLocation ? (float) $data['latitude'] : null;
    $event->longitude = $hasLocation ? (float) $data['longitude'] : null;
    $event->date = $data['date'];
    $event->time = $data['time'];
    $event->category = $data['category'];
    $event->ticket_quantity = (int) ($data['ticket_quantity'] ?? 0);
    $event->image_event = null;
    return $event;
  }
}

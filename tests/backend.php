<?php

// Tests du serveur, sans base de données ni envoi d'e-mail.
// Lancer depuis la racine du projet : php tests/backend.php

if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit;
}

require __DIR__ . '/../BackEnd/vendor/autoload.php';

use App\Utils\Helpers;
use App\Utils\Logger;
use App\Utils\Translator;
use App\Validators\ContactValidator;
use App\Validators\EventModificationValidator;
use App\Validators\EventValidator;
use App\Validators\UserValidator;

$passed = 0;
$failed = 0;

function check(string $name, bool $condition): void {
  global $passed, $failed;
  $condition ? $passed++ : $failed++;
  if (!$condition) {
    echo "ÉCHEC : $name\n";
  }
}

// --- Événements ---
$validEvent = [
  'title' => 'Fête médiévale',
  'description' => 'Une description assez longue',
  'country' => 'Belgique',
  'city' => 'Liège',
  'postal_code' => '4000',
  'address' => 'Rue du Test 1',
  'date' => date('Y-m-d', strtotime('+30 days')),
  'time' => '14:30',
  'category' => 'Autre',
];
$eventValidator = new EventValidator();

check('événement valide', $eventValidator->validate($validEvent) === []);
check('événement du jour', $eventValidator->validate(['date' => date('Y-m-d')] + $validEvent) === []);
check('import : date passée acceptée', $eventValidator->validate(['date' => '2020-01-01'] + $validEvent, true) === []);

$invalidValues = [
  'title' => str_repeat('a', 256),
  'description' => 'court',
  'country' => 'Atlantide',
  'city' => '<b>Liège</b>',
  'postal_code' => str_repeat('1', 21),
  'date' => '2020-01-01',
  'time' => '25:00',
  'category' => 'Inconnue',
  'ticket_quantity' => '-1',
  'latitude' => '91',
  'image_event' => 'image.gif',
];
foreach ($invalidValues as $field => $value) {
  $errors = $eventValidator->validate([$field => $value] + $validEvent);
  check("événement refusé : $field", array_keys($errors) === [$field]);
}

$modificationValidator = new EventModificationValidator();
check('modification valide', $modificationValidator->validate($validEvent['date'], '14:30', 'Une description assez longue') === []);
check('modification passée refusée', $modificationValidator->validate('2020-01-01', '14:30', 'Une description assez longue') !== []);

// --- Comptes et contact ---
$userValidator = new UserValidator();
$validUser = ['email' => 'test@example.org', 'password' => 'motdepasse', 'name' => 'Élo'];
check('inscription valide', $userValidator->validateRegister($validUser) === []);
check('mot de passe trop court', array_keys($userValidator->validateRegister(['password' => '1234567'] + $validUser)) === ['password']);
check('e-mail invalide', array_keys($userValidator->validateRegister(['email' => 'test'] + $validUser)) === ['email']);
check('nom valide', $userValidator->validateName('Élo') === null);
foreach (['vide' => ' ', 'trop court' => 'E', 'trop long' => str_repeat('a', 256), 'avec HTML' => '<b>Élo</b>'] as $case => $name) {
  check("nom refusé : $case", $userValidator->validateName($name) !== null);
}

$contactValidator = new ContactValidator();
$validContact = ['name' => 'Élo', 'email' => 'test@example.org', 'subject' => 'Question', 'message' => 'Un message assez long'];
check('contact valide', $contactValidator->validate($validContact) === []);
check('contact trop long', array_keys($contactValidator->validate(['message' => str_repeat('a', 5001)] + $validContact)) === ['message']);

// --- Outils ---
check('balise HTML détectée', Helpers::containsHtml('<script>') && !Helpers::containsHtml('2 < 3'));

// --- Textes des e-mails : mêmes clés et mêmes {variables} dans toutes les langues ---
$getVariables = function (string $text): array {
  preg_match_all('/\{\w+\}/', $text, $matches);
  sort($matches[0]);
  return $matches[0];
};
$reference = require __DIR__ . '/../BackEnd/lang/fr.php';
foreach (['en', 'nl', 'de', 'es', 'it'] as $language) {
  $texts = require __DIR__ . "/../BackEnd/lang/$language.php";
  check("e-mails $language : mêmes clés", array_diff_key($reference, $texts) === [] && array_diff_key($texts, $reference) === []);
  foreach ($reference as $key => $text) {
    check("e-mails $language : variables de $key", $getVariables($text) === $getVariables($texts[$key] ?? ''));
  }
}
check('langue inconnue : français', Translator::get('xx', 'signature') === $reference['signature']);

// --- Purge des logs ---
$logFile = tempnam(sys_get_temp_dir(), 'log');
$recentLine = '[' . date('Y-m-d H:i:s') . "] [INFO] récent\n";
file_put_contents($logFile, "[2020-01-01 10:00:00] [INFO] ancien\nsuite de l'ancien\n" . $recentLine);
Logger::purgeFile($logFile, 30);
check('purge des logs', file_get_contents($logFile) === $recentLine);
Logger::purgeFile($logFile, 30);
check('purge des logs : rien à retirer', file_get_contents($logFile) === $recentLine);
unlink($logFile);

echo "$passed réussis, $failed en échec\n";
exit($failed === 0 ? 0 : 1);

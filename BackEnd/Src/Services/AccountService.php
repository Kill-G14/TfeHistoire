<?php

namespace App\Services;

use App\Models\ModelsDTO\UserDTO;
use App\Models\User;
use App\Repositories\AccountRepository;
use App\Repositories\EventRepository;
use App\Repositories\UserRepository;
use App\Utils\Logger;
use App\Validators\UserValidator;

/**
 * Droits d'une personne sur son compte (nom, copie des données, effacement) et suppression des comptes inactifs.
 * Les durées sont celles annoncées dans la politique de confidentialité.
 */
class AccountService {
  private const INACTIVITY_YEARS = 3;
  private const WARNING_DAYS = 30;
  // Comptes traités par passage : chaque compte peut envoyer des e-mails
  private const BATCH_SIZE = 10;
  private const STORAGE_DIR = __DIR__ . '/../../storage/';

  private AccountRepository $accountRepository;
  private UserRepository $userRepository;
  private EventRepository $eventRepository;
  private EmailService $emailService;
  private UserValidator $userValidator;

  public function __construct(
    AccountRepository $accountRepository,
    UserRepository $userRepository,
    EventRepository $eventRepository,
    EmailService $emailService,
    UserValidator $userValidator
  ) {
    $this->accountRepository = $accountRepository;
    $this->userRepository = $userRepository;
    $this->eventRepository = $eventRepository;
    $this->emailService = $emailService;
    $this->userValidator = $userValidator;
  }

  // Changer son nom
  public function updateName(int $userId, $name): array {
    $name = is_string($name) ? trim($name) : '';
    $error = $this->userValidator->validateName($name);
    if ($error) {
      return ['success' => false, 'message' => $error];
    }

    $this->userRepository->updateName($userId, $name);
    Logger::info('User name updated', ['user_id' => $userId]);

    return [
      'success' => true,
      'message' => 'Nom modifié avec succès',
      'data' => (new UserDTO($this->userRepository->getUserById($userId)))->toArray()
    ];
  }

  // Copie des données d'un compte : réservée aux admins, à la demande de la personne
  public function exportData(int $userId): array {
    $user = $this->userRepository->getUserById($userId);
    if (!$user) {
      return ['success' => false, 'message' => 'Utilisateur non trouvé'];
    }

    $data = [
      'exported_at' => date('Y-m-d H:i:s'),
      'account' => (new UserDTO($user))->toArray() + [
        'language' => $user->language,
        'last_activity_at' => $user->last_activity_at
      ],
      'events' => $this->accountRepository->getEventsForExport($userId),
      'event_modifications' => $this->accountRepository->getModificationsForExport($userId),
      'reservations' => $this->accountRepository->getReservationsForExport($userId),
      'favorites' => $this->accountRepository->getFavoritesForExport($userId),
      'sessions' => $this->accountRepository->getSessionsForExport($userId),
      'contact_messages' => $this->accountRepository->getContactMessagesForExport($user->email)
    ];

    Logger::info('User data exported', ['user_id' => $userId]);

    return ['success' => true, 'message' => 'Données exportées', 'data' => $data];
  }

  // Envoyer la copie des données à l'adresse du compte, jamais à une autre
  public function sendDataByEmail(int $userId): array {
    $export = $this->exportData($userId);
    if (!$export['success']) {
      return $export;
    }

    $json = json_encode($export['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!$this->emailService->sendAccountDataEmail($this->userRepository->getUserById($userId), $json)) {
      return ['success' => false, 'message' => 'L\'e-mail n\'a pas pu être envoyé'];
    }

    return ['success' => true, 'message' => 'Données envoyées par e-mail'];
  }

  // Supprimer son propre compte, après confirmation par le mot de passe
  public function deleteOwnAccount(int $userId, $password): array {
    $user = $this->userRepository->getUserById($userId);

    if (!$user || !is_string($password) || !password_verify($password, $user->password)) {
      return ['success' => false, 'message' => 'Mot de passe incorrect'];
    }

    return $this->closeAccount($user);
  }

  /**
   * Effacer définitivement un compte : annule ses événements à venir, prévient leurs participants,
   * puis confirme l'effacement à la personne.
   */
  public function closeAccount(User $user): array {
    // Sans administrateur, plus personne ne pourrait gérer le site
    if ($this->isLastAdmin($user)) {
      return ['success' => false, 'message' => 'Impossible de supprimer le dernier administrateur'];
    }

    // À lire avant l'effacement : le contenu des événements annulés est vidé
    $cancelledEvents = [];
    foreach ($this->accountRepository->getUpcomingEventIds($user->id) as $eventId) {
      $cancelledEvents[] = [
        'event' => $this->eventRepository->getEventById($eventId),
        'participants' => $this->eventRepository->getUsersWithReservations($eventId)
      ];
    }

    try {
      $images = $this->accountRepository->eraseAccount($user->id, $user->email, true);
    } catch (\Throwable $exception) {
      Logger::error('Failed to erase account', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
      return ['success' => false, 'message' => 'Erreur lors de la suppression du compte'];
    }

    $this->deleteUnusedImages($images);
    Logger::info('Account erased', ['user_id' => $user->id, 'cancelled_events' => count($cancelledEvents)]);

    foreach ($cancelledEvents as $cancelledEvent) {
      $this->notifyParticipants($cancelledEvent['event'], $cancelledEvent['participants'], $user->id);
    }
    $this->emailService->sendAccountDeletedEmail($user);

    return ['success' => true, 'message' => 'Compte supprimé définitivement'];
  }

  public function isLastAdmin(User $user): bool {
    return $user->is_admin && count($this->userRepository->getAllAdmins()) <= 1;
  }

  /**
   * Avertir les comptes bientôt inactifs depuis 3 ans, puis supprimer ceux avertis depuis 30 jours.
   * Les administrateurs ne sont jamais concernés.
   */
  public function processInactiveAccounts(): array {
    $warnedCount = 0;
    $deletedCount = 0;

    foreach ($this->userRepository->getUsersToWarn(self::INACTIVITY_YEARS, self::WARNING_DAYS, self::BATCH_SIZE) as $user) {
      // E-mail non parti : pas d'avertissement noté, donc pas de suppression, nouvel essai au passage suivant
      if ($this->emailService->sendInactivityWarningEmail($user, $this->calculateDeletionDate($user))) {
        $this->userRepository->markInactivityWarned($user->id);
        $warnedCount++;
      }
    }

    foreach ($this->userRepository->getUsersToDelete(self::INACTIVITY_YEARS, self::WARNING_DAYS, self::BATCH_SIZE) as $user) {
      if ($this->closeAccount($user)['success']) {
        $deletedCount++;
      }
    }

    return ['warned' => $warnedCount, 'deleted' => $deletedCount];
  }

  // Comptes supprimés avant l'effacement définitif : ils étaient seulement masqués, leurs données restaient en base.
  // Leurs événements encore publiés ne sont pas annulés.
  public function eraseHiddenAccounts(): int {
    $users = $this->userRepository->getHiddenUsers();
    foreach ($users as $user) {
      $this->deleteUnusedImages($this->accountRepository->eraseAccount($user->id, $user->email, false));
    }
    return count($users);
  }

  // Date de suppression pour inactivité, ou null si le compte n'est pas concerné (affichage dans l'AdminOffice)
  public function getPlannedDeletionDate(User $user): ?string {
    $warningOn = strtotime('-' . self::WARNING_DAYS . ' days', $this->getInactivityTime($user));
    return $user->is_admin || $warningOn > time() ? null : $this->calculateDeletionDate($user);
  }

  // 3 ans après la dernière activité, mais jamais moins de 30 jours après l'avertissement
  private function calculateDeletionDate(User $user): string {
    $warnedAt = $user->inactivity_warned_at ? strtotime($user->inactivity_warned_at) : time();
    return date('Y-m-d', max($this->getInactivityTime($user), strtotime('+' . self::WARNING_DAYS . ' days', $warnedAt)));
  }

  private function getInactivityTime(User $user): int {
    return strtotime($user->last_activity_at . ' +' . self::INACTIVITY_YEARS . ' years');
  }

  private function notifyParticipants($event, array $participants, int $organizerId): void {
    foreach ($participants as $participant) {
      if ($participant['id'] === $organizerId) {
        continue;
      }
      $this->emailService->sendEventDeletionEmail(
        $participant['email'],
        $participant['name'],
        [
          'title' => $event->title,
          'date' => $event->date,
          'time' => $event->time,
          'address' => $event->address,
          'city' => $event->city,
          'country' => $event->country
        ],
        '',
        null,
        $participant['language']
      );
    }
  }

  // Un import peut donner la même image à plusieurs événements : garder celles encore utilisées
  private function deleteUnusedImages(array $imageNames): void {
    foreach ($imageNames as $imageName) {
      if ($imageName !== basename($imageName) || $this->eventRepository->isImageUsed($imageName)) {
        continue;
      }
      $files = [self::STORAGE_DIR . 'images/' . $imageName];
      foreach (glob(self::STORAGE_DIR . 'thumbnails/*', GLOB_ONLYDIR) ?: [] as $thumbnailDir) {
        $files[] = $thumbnailDir . '/' . $imageName;
      }
      foreach (array_filter($files, 'is_file') as $file) {
        unlink($file);
      }
    }
  }
}

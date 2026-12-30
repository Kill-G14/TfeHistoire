<?php

namespace App\Services;

use App\Models\Event;
use App\Repositories\EventRepository;
use App\Repositories\UserRepository;
use App\Utils\Logger;

/**
 * Décisions d'un admin sur un événement (approuver, rejeter, supprimer) et e-mails qui en découlent.
 */
class EventModerationService {
  private EventRepository $eventRepository;
  private UserRepository $userRepository;
  private EmailService $emailService;

  public function __construct(EventRepository $eventRepository, UserRepository $userRepository, EmailService $emailService) {
    $this->eventRepository = $eventRepository;
    $this->userRepository = $userRepository;
    $this->emailService = $emailService;
  }

  // Approuver un événement (admin)
  public function approveEvent(int $id): array {
    $event = $this->eventRepository->getEventById($id);

    if (!$event) {
      return [
        'success' => false,
        'message' => 'Événement non trouvé'
      ];
    }

    $success = $this->eventRepository->approveEvent($id);

    if (!$success) {
      Logger::error('Failed to approve event', ['event_id' => $id]);
      return [
        'success' => false,
        'message' => 'Erreur lors de l\'approbation de l\'événement'
      ];
    }

    Logger::info('Event approved successfully', ['event_id' => $id]);

    if (!$event->is_approved) {
      $this->notifyOrganizer($event, 'approved');
    }

    return [
      'success' => true,
      'message' => 'Événement approuvé avec succès'
    ];
  }

  // Rejeter un événement (admin)
  public function rejectEvent(int $id): array {
    $event = $this->eventRepository->getEventById($id);

    if (!$event) {
      return [
        'success' => false,
        'message' => 'Événement non trouvé'
      ];
    }

    $success = $this->eventRepository->rejectEvent($id);

    if (!$success) {
      Logger::error('Failed to reject event', ['event_id' => $id]);
      return [
        'success' => false,
        'message' => 'Erreur lors du rejet de l\'événement'
      ];
    }

    Logger::info('Event rejected successfully', ['event_id' => $id]);

    if (!$event->is_rejected) {
      $this->notifyOrganizer($event, 'rejected');
    }

    return [
      'success' => true,
      'message' => 'Événement rejeté avec succès'
    ];
  }

  // Supprimer un événement directement (admin), sans demande de l'organisateur
  public function adminDeleteEvent(int $id): array {
    $event = $this->eventRepository->getEventById($id);

    if (!$event) {
      return [
        'success' => false,
        'message' => 'Événement non trouvé'
      ];
    }

    $success = $this->eventRepository->deleteEvent($id);

    if (!$success) {
      Logger::error('Failed to delete event', ['event_id' => $id]);
      return [
        'success' => false,
        'message' => 'Erreur lors de la suppression de l\'événement'
      ];
    }

    Logger::info('Event deleted by admin', ['event_id' => $id]);

    $this->notifyOrganizer($event, 'deleted');
    $this->notifyParticipants($event);

    return [
      'success' => true,
      'message' => 'Événement supprimé avec succès'
    ];
  }

  private function notifyOrganizer(Event $event, string $decision): void {
    $organizer = $this->userRepository->getUserById($event->user_id);
    if ($organizer) {
      $this->emailService->sendOrganizerDecision($organizer, $event->title, $decision);
    }
  }

  // Un événement passé n'est pas « annulé » : ses participants ne sont pas prévenus
  private function notifyParticipants(Event $event): void {
    if ($event->date < date('Y-m-d')) {
      return;
    }

    $organizer = $this->userRepository->getUserById($event->user_id);
    foreach ($this->eventRepository->getUsersWithReservations($event->id) as $participant) {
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
        $organizer->email ?? null,
        $participant['language'] ?? 'fr'
      );
    }
  }
}

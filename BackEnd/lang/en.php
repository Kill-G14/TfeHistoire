<?php

// Textes des e-mails en anglais (voir fr.php pour la liste de référence des clés)

return [
  // Commun à tous les e-mails
  'greeting' => 'Hello {name},',
  'signature' => 'Kind regards,',
  'team' => 'The MemoriaEventia team',
  'dateFormat' => 'j F Y',
  'dateAtTime' => '{date} at {time}',
  'labelEvent' => 'Event:',
  'labelDate' => 'Date:',
  'labelLocation' => 'Location:',
  'labelSeats' => 'Number of seats:',
  'labelReference' => 'Reference:',
  'labelOrganizedBy' => 'Organised by:',
  'labelEmail' => 'Email:',
  'viewReservations' => 'View my bookings',
  'viewReservationsLink' => 'View my bookings (login required): {url}',
  'loginRequiredNote' => '(login required)',
  'contactOrganizer' => 'For any questions, contact the organiser:',

  // Réservation confirmée
  'reservationConfirmed.subject' => 'Booking confirmed: {title}',
  'reservationConfirmed.title' => 'Booking confirmed!',
  'reservationConfirmed.intro' => 'Your booking has been successfully confirmed for the following event:',
  'reservationConfirmed.introText' => 'Your booking has been confirmed for:',
  'reservationConfirmed.tickets' => 'Your tickets (one per seat, with a QR code) are attached to this message as a PDF. You can also find them at any time in your profile (login required).',
  'reservationConfirmed.contact' => 'For any questions, contact the organiser directly: MemoriaEventia connects visitors with organisers.',
  'reservationConfirmed.contactText' => 'For any questions, contact the organiser directly.',

  // Réservation annulée
  'reservationCancelled.subject' => 'Booking cancelled: {title}',
  'reservationCancelled.title' => 'Booking cancelled',
  'reservationCancelled.intro' => 'Your booking for the following event has been cancelled:',
  'reservationCancelled.introText' => 'Your booking has been cancelled for:',
  'reservationCancelled.notRequested' => 'If you did not request this cancellation, please contact us immediately.',

  // Événement modifié (date ou heure)
  'eventModified.subject' => 'Event update: {title}',
  'eventModified.title' => 'Event updated',
  'eventModified.intro' => 'The event you booked has been changed:',
  'eventModified.oldDate' => 'Previous date:',
  'eventModified.newDate' => 'New date:',

  // Événement annulé par l'organisateur
  'eventCancelled.subject' => 'Event cancelled: {title}',
  'eventCancelled.title' => 'Event cancelled',
  'eventCancelled.intro' => 'We regret to inform you that the following event has been cancelled:',
  'eventCancelled.introText' => 'The following event has been cancelled:',
  'eventCancelled.plannedDate' => 'Scheduled date:',
  'eventCancelled.organizerMessage' => 'Message from the organiser:',
  'eventCancelled.apology' => 'We apologise for any inconvenience.',

  // Décision d'un admin, envoyée à l'organisateur
  'organizer.reason' => 'Reason:',
  'organizer.viewEvents' => 'View my events',
  'organizer.approved.subject' => 'Event published: {title}',
  'organizer.approved.intro' => 'Your event has been approved. It is now visible on the site:',
  'organizer.rejected.subject' => 'Event declined: {title}',
  'organizer.rejected.intro' => 'Your event was not approved and will not be published:',
  'organizer.deleted.subject' => 'Event deleted: {title}',
  'organizer.deleted.intro' => 'Your event has been deleted by the administrators. Attendees were notified if it was still to come:',
  'organizer.modificationRejected.subject' => 'Change declined: {title}',
  'organizer.modificationRejected.intro' => 'Your change request has been declined. The event remains unchanged:',
  'organizer.deletionRejected.subject' => 'Deletion declined: {title}',
  'organizer.deletionRejected.intro' => 'Your deletion request has been declined. The event remains published:',

  // Réinitialisation du mot de passe
  'passwordReset.subject' => 'Reset your password',
  'passwordReset.title' => 'Password reset',
  'passwordReset.intro' => 'You have requested to reset your password.',
  'passwordReset.codeLabel' => 'Your reset code:',
  'passwordReset.expires' => 'This code expires in {duration}',
  'passwordReset.minutes' => '{count} minutes',
  'passwordReset.instructions' => 'Enter this code on the reset page to create a new password.',
  'passwordReset.notRequestedHtml' => '<strong>If you did not request this reset</strong>, please ignore this email.',
  'passwordReset.notRequested' => 'If you did not request this reset, please ignore this email.',
  'passwordReset.unchanged' => 'Your current password remains unchanged.',

  // Compte inactif, puis compte supprimé
  'accountInactive.subject' => 'Your MemoriaEventia account is about to be deleted',
  'accountInactive.intro' => 'You have not used your MemoriaEventia account for almost 3 years. In line with our privacy policy, it will be permanently deleted on {date}.',
  'accountInactive.details' => 'To keep it, simply log in before that date. If you do not, your data will be erased and cannot be recovered.',
  'accountInactive.link' => 'Log in',
  'accountDeleted.subject' => 'Your MemoriaEventia account has been deleted',
  'accountDeleted.intro' => 'Your account has been deleted and your personal data has been permanently erased.',
  'accountDeleted.details' => 'Your upcoming bookings and events have been cancelled. This is the last message sent to this address.',

  // Copie des données, envoyée par un admin à la demande de la personne
  'accountData.subject' => 'Your MemoriaEventia data',
  'accountData.intro' => 'As you requested, please find attached a copy of the data linked to your MemoriaEventia account.',
  'accountData.details' => 'The file is in JSON format and can be read with any text editor. It contains personal data: do not share it. If you did not request it, please contact us.',
];

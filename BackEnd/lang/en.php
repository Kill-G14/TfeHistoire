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
];

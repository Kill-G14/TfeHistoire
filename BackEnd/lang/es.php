<?php

// Textes des e-mails en espagnol (voir fr.php pour la liste de référence des clés)

return [
  // Commun à tous les e-mails
  'greeting' => 'Hola {name}:',
  'signature' => 'Atentamente,',
  'team' => 'El equipo de MemoriaEventia',
  'dateFormat' => 'd/m/Y',
  'dateAtTime' => '{date} a las {time}',
  'labelEvent' => 'Evento:',
  'labelDate' => 'Fecha:',
  'labelLocation' => 'Lugar:',
  'labelSeats' => 'Número de plazas:',
  'labelReference' => 'Referencia:',
  'labelOrganizedBy' => 'Organizado por:',
  'labelEmail' => 'Correo electrónico:',
  'viewReservations' => 'Ver mis reservas',
  'viewReservationsLink' => 'Ver mis reservas (es necesario iniciar sesión): {url}',
  'loginRequiredNote' => '(es necesario iniciar sesión)',
  'contactOrganizer' => 'Para cualquier pregunta, contacte con el organizador:',

  // Réservation confirmée
  'reservationConfirmed.subject' => 'Reserva confirmada: {title}',
  'reservationConfirmed.title' => '¡Reserva confirmada!',
  'reservationConfirmed.intro' => 'Su reserva para el siguiente evento se ha confirmado correctamente:',
  'reservationConfirmed.introText' => 'Su reserva se ha confirmado para:',
  'reservationConfirmed.tickets' => 'Sus entradas (una por plaza, con código QR) se adjuntan a este mensaje en PDF. También puede encontrarlas en cualquier momento en su perfil (es necesario iniciar sesión).',
  'reservationConfirmed.contact' => 'Para cualquier pregunta, contacte directamente con el organizador: MemoriaEventia pone en contacto a visitantes y organizadores.',
  'reservationConfirmed.contactText' => 'Para cualquier pregunta, contacte directamente con el organizador.',

  // Réservation annulée
  'reservationCancelled.subject' => 'Reserva cancelada: {title}',
  'reservationCancelled.title' => 'Reserva cancelada',
  'reservationCancelled.intro' => 'Su reserva para el siguiente evento ha sido cancelada:',
  'reservationCancelled.introText' => 'Su reserva ha sido cancelada para:',
  'reservationCancelled.notRequested' => 'Si no ha solicitado esta cancelación, póngase en contacto con nosotros de inmediato.',

  // Événement modifié (date ou heure)
  'eventModified.subject' => 'Cambio en el evento: {title}',
  'eventModified.title' => 'Evento modificado',
  'eventModified.intro' => 'El evento para el que ha reservado ha sido modificado:',
  'eventModified.oldDate' => 'Fecha anterior:',
  'eventModified.newDate' => 'Nueva fecha:',

  // Événement annulé par l'organisateur
  'eventCancelled.subject' => 'Cancelación del evento: {title}',
  'eventCancelled.title' => 'Evento cancelado',
  'eventCancelled.intro' => 'Le informamos de que el siguiente evento ha sido cancelado:',
  'eventCancelled.introText' => 'El siguiente evento ha sido cancelado:',
  'eventCancelled.plannedDate' => 'Fecha prevista:',
  'eventCancelled.organizerMessage' => 'Mensaje del organizador:',
  'eventCancelled.apology' => 'Lamentamos las molestias ocasionadas.',

  // Réinitialisation du mot de passe
  'passwordReset.subject' => 'Restablecimiento de su contraseña',
  'passwordReset.title' => 'Restablecimiento de contraseña',
  'passwordReset.intro' => 'Ha solicitado restablecer su contraseña.',
  'passwordReset.codeLabel' => 'Su código de restablecimiento:',
  'passwordReset.expires' => 'Este código caduca en {duration}',
  'passwordReset.minutes' => '{count} minutos',
  'passwordReset.instructions' => 'Introduzca este código en la página de restablecimiento para crear una nueva contraseña.',
  'passwordReset.notRequestedHtml' => '<strong>Si no ha solicitado este restablecimiento</strong>, ignore este correo.',
  'passwordReset.notRequested' => 'Si no ha solicitado este restablecimiento, ignore este correo.',
  'passwordReset.unchanged' => 'Su contraseña actual no ha cambiado.',
];

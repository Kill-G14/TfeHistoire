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

  // Décision d'un admin, envoyée à l'organisateur
  'organizer.reason' => 'Motivo:',
  'organizer.viewEvents' => 'Ver mis eventos',
  'organizer.approved.subject' => 'Evento publicado: {title}',
  'organizer.approved.intro' => 'Su evento ha sido aprobado. Ya es visible en el sitio:',
  'organizer.rejected.subject' => 'Evento rechazado: {title}',
  'organizer.rejected.intro' => 'Su evento no ha sido aprobado y no se publicará:',
  'organizer.deleted.subject' => 'Evento eliminado: {title}',
  'organizer.deleted.intro' => 'Su evento ha sido eliminado por la administración. Se ha avisado a los participantes si aún no se había celebrado:',
  'organizer.modificationRejected.subject' => 'Modificación rechazada: {title}',
  'organizer.modificationRejected.intro' => 'Su solicitud de modificación ha sido rechazada. El evento no cambia:',
  'organizer.deletionRejected.subject' => 'Eliminación rechazada: {title}',
  'organizer.deletionRejected.intro' => 'Su solicitud de eliminación ha sido rechazada. El evento sigue publicado:',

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

  // Compte inactif, puis compte supprimé
  'accountInactive.subject' => 'Su cuenta de MemoriaEventia se eliminará pronto',
  'accountInactive.intro' => 'No ha utilizado su cuenta de MemoriaEventia desde hace casi 3 años. Conforme a nuestra política de privacidad, se eliminará definitivamente el {date}.',
  'accountInactive.details' => 'Para conservarla, solo tiene que iniciar sesión antes de esa fecha. De lo contrario, sus datos se borrarán sin posibilidad de recuperación.',
  'accountInactive.link' => 'Iniciar sesión',
  'accountDeleted.subject' => 'Su cuenta de MemoriaEventia se ha eliminado',
  'accountDeleted.intro' => 'Su cuenta se ha eliminado y sus datos personales se han borrado definitivamente.',
  'accountDeleted.details' => 'Sus reservas y eventos futuros se han cancelado. Este es el último mensaje enviado a esta dirección.',

  // Copie des données, envoyée par un admin à la demande de la personne
  'accountData.subject' => 'Sus datos de MemoriaEventia',
  'accountData.intro' => 'Como ha solicitado, adjuntamos una copia de los datos vinculados a su cuenta de MemoriaEventia.',
  'accountData.details' => 'El archivo está en formato JSON y puede leerse con un editor de texto. Contiene datos personales: no lo comparta. Si no ha solicitado nada, póngase en contacto con nosotros.',
];

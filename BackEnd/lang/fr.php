<?php

// Textes des e-mails envoyés aux utilisateurs (voir Src/Utils/Translator.php)
// Les {nom} sont remplacés à l'envoi. Les textes contenant du HTML sont signalés par « Html ».

return [
  // Commun à tous les e-mails
  'greeting' => 'Bonjour {name},',
  'signature' => 'Cordialement,',
  'team' => "L'équipe MemoriaEventia",
  'dateFormat' => 'd/m/Y',
  'dateAtTime' => '{date} à {time}',
  'labelEvent' => 'Événement :',
  'labelDate' => 'Date :',
  'labelLocation' => 'Lieu :',
  'labelSeats' => 'Nombre de places :',
  'labelReference' => 'Référence :',
  'labelOrganizedBy' => 'Organisé par :',
  'labelEmail' => 'Email :',
  'viewReservations' => 'Voir mes réservations',
  'viewReservationsLink' => 'Voir mes réservations (connexion requise) : {url}',
  'loginRequiredNote' => '(connexion requise)',
  'contactOrganizer' => "Pour toute question, contactez l'organisateur :",

  // Réservation confirmée
  'reservationConfirmed.subject' => 'Réservation confirmée : {title}',
  'reservationConfirmed.title' => 'Réservation confirmée !',
  'reservationConfirmed.intro' => "Votre réservation a été confirmée avec succès pour l'événement suivant :",
  'reservationConfirmed.introText' => 'Votre réservation a été confirmée pour :',
  'reservationConfirmed.tickets' => 'Vos billets (un par place, avec QR code) sont joints à ce message en PDF. Vous pouvez aussi les retrouver à tout moment dans votre profil (connexion requise).',
  'reservationConfirmed.contact' => "Pour toute question, contactez directement l'organisateur : MemoriaEventia met en relation les visiteurs et les organisateurs.",
  'reservationConfirmed.contactText' => "Pour toute question, contactez directement l'organisateur.",

  // Réservation annulée
  'reservationCancelled.subject' => 'Réservation annulée : {title}',
  'reservationCancelled.title' => 'Réservation annulée',
  'reservationCancelled.intro' => "Votre réservation pour l'événement suivant a été annulée :",
  'reservationCancelled.introText' => 'Votre réservation a été annulée pour :',
  'reservationCancelled.notRequested' => "Si vous n'avez pas demandé cette annulation, veuillez nous contacter immédiatement.",

  // Événement modifié (date ou heure)
  'eventModified.subject' => "Modification d'événement : {title}",
  'eventModified.title' => 'Événement modifié',
  'eventModified.intro' => "L'événement pour lequel vous avez réservé a été modifié :",
  'eventModified.oldDate' => 'Ancienne date :',
  'eventModified.newDate' => 'Nouvelle date :',

  // Événement annulé par l'organisateur
  'eventCancelled.subject' => "Annulation d'événement : {title}",
  'eventCancelled.title' => 'Événement annulé',
  'eventCancelled.intro' => "Nous vous informons que l'événement suivant a été annulé :",
  'eventCancelled.introText' => "L'événement suivant a été annulé :",
  'eventCancelled.plannedDate' => 'Date prévue :',
  'eventCancelled.organizerMessage' => "Message de l'organisateur :",
  'eventCancelled.apology' => 'Nous nous excusons pour ce désagrément.',

  // Réinitialisation du mot de passe
  'passwordReset.subject' => 'Réinitialisation de votre mot de passe',
  'passwordReset.title' => 'Réinitialisation de mot de passe',
  'passwordReset.intro' => 'Vous avez demandé la réinitialisation de votre mot de passe.',
  'passwordReset.codeLabel' => 'Votre code de réinitialisation :',
  'passwordReset.expires' => 'Ce code expire dans {duration}',
  'passwordReset.minutes' => '{count} minutes',
  'passwordReset.instructions' => 'Entrez ce code sur la page de réinitialisation pour créer un nouveau mot de passe.',
  'passwordReset.notRequestedHtml' => "<strong>Si vous n'avez pas demandé cette réinitialisation</strong>, ignorez cet email.",
  'passwordReset.notRequested' => "Si vous n'avez pas demandé cette réinitialisation, ignorez cet email.",
  'passwordReset.unchanged' => 'Votre mot de passe actuel reste inchangé.',
];

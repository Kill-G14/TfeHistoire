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

  // Décision d'un admin, envoyée à l'organisateur
  'organizer.reason' => 'Motif :',
  'organizer.viewEvents' => 'Voir mes événements',
  'organizer.approved.subject' => 'Événement publié : {title}',
  'organizer.approved.intro' => 'Votre événement a été approuvé. Il est maintenant visible sur le site :',
  'organizer.rejected.subject' => 'Événement refusé : {title}',
  'organizer.rejected.intro' => "Votre événement n'a pas été approuvé et ne sera pas publié :",
  'organizer.deleted.subject' => 'Événement supprimé : {title}',
  'organizer.deleted.intro' => "Votre événement a été supprimé par l'administration. Les participants ont été prévenus s'il était à venir :",
  'organizer.modificationRejected.subject' => 'Modification refusée : {title}',
  'organizer.modificationRejected.intro' => "Votre demande de modification a été refusée. L'événement reste inchangé :",
  'organizer.deletionRejected.subject' => 'Suppression refusée : {title}',
  'organizer.deletionRejected.intro' => "Votre demande de suppression a été refusée. L'événement reste publié :",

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

  // Compte inactif, puis compte supprimé
  'accountInactive.subject' => 'Votre compte MemoriaEventia va être supprimé',
  'accountInactive.intro' => "Vous n'avez pas utilisé votre compte MemoriaEventia depuis près de 3 ans. Conformément à notre politique de confidentialité, il sera supprimé définitivement le {date}.",
  'accountInactive.details' => 'Pour le conserver, connectez-vous simplement avant cette date. Sans connexion, vos données seront effacées sans possibilité de retour.',
  'accountInactive.link' => 'Me connecter',
  'accountDeleted.subject' => 'Votre compte MemoriaEventia a été supprimé',
  'accountDeleted.intro' => 'Votre compte a été supprimé et vos données personnelles ont été effacées définitivement.',
  'accountDeleted.details' => "Vos réservations et vos événements à venir ont été annulés. C'est le dernier message envoyé à cette adresse.",

  // Copie des données, envoyée par un admin à la demande de la personne
  'accountData.subject' => 'Vos données MemoriaEventia',
  'accountData.intro' => "Comme vous l'avez demandé, vous trouverez en pièce jointe une copie des données liées à votre compte MemoriaEventia.",
  'accountData.details' => "Le fichier est au format JSON, lisible avec un simple éditeur de texte. Il contient des données personnelles : ne le transmettez pas. Si vous n'avez rien demandé, contactez-nous.",
];

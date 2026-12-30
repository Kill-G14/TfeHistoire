<?php

// Textes des e-mails en néerlandais (voir fr.php pour la liste de référence des clés)

return [
  // Commun à tous les e-mails
  'greeting' => 'Beste {name},',
  'signature' => 'Met vriendelijke groeten,',
  'team' => 'Het MemoriaEventia-team',
  'dateFormat' => 'd-m-Y',
  'dateAtTime' => '{date} om {time}',
  'labelEvent' => 'Evenement:',
  'labelDate' => 'Datum:',
  'labelLocation' => 'Plaats:',
  'labelSeats' => 'Aantal plaatsen:',
  'labelReference' => 'Referentie:',
  'labelOrganizedBy' => 'Georganiseerd door:',
  'labelEmail' => 'E-mail:',
  'viewReservations' => 'Mijn reserveringen bekijken',
  'viewReservationsLink' => 'Mijn reserveringen bekijken (aanmelden vereist): {url}',
  'loginRequiredNote' => '(aanmelden vereist)',
  'contactOrganizer' => 'Voor vragen kunt u contact opnemen met de organisator:',

  // Réservation confirmée
  'reservationConfirmed.subject' => 'Reservering bevestigd: {title}',
  'reservationConfirmed.title' => 'Reservering bevestigd!',
  'reservationConfirmed.intro' => 'Uw reservering voor het volgende evenement is bevestigd:',
  'reservationConfirmed.introText' => 'Uw reservering is bevestigd voor:',
  'reservationConfirmed.tickets' => 'Uw tickets (één per plaats, met QR-code) zitten als pdf in de bijlage van dit bericht. U vindt ze ook altijd terug in uw profiel (aanmelden vereist).',
  'reservationConfirmed.contact' => 'Voor vragen kunt u rechtstreeks contact opnemen met de organisator: MemoriaEventia brengt bezoekers en organisatoren met elkaar in contact.',
  'reservationConfirmed.contactText' => 'Voor vragen kunt u rechtstreeks contact opnemen met de organisator.',

  // Réservation annulée
  'reservationCancelled.subject' => 'Reservering geannuleerd: {title}',
  'reservationCancelled.title' => 'Reservering geannuleerd',
  'reservationCancelled.intro' => 'Uw reservering voor het volgende evenement is geannuleerd:',
  'reservationCancelled.introText' => 'Uw reservering is geannuleerd voor:',
  'reservationCancelled.notRequested' => 'Hebt u deze annulering niet aangevraagd? Neem dan onmiddellijk contact met ons op.',

  // Événement modifié (date ou heure)
  'eventModified.subject' => 'Wijziging van evenement: {title}',
  'eventModified.title' => 'Evenement gewijzigd',
  'eventModified.intro' => 'Het evenement waarvoor u gereserveerd hebt, is gewijzigd:',
  'eventModified.oldDate' => 'Vorige datum:',
  'eventModified.newDate' => 'Nieuwe datum:',

  // Événement annulé par l'organisateur
  'eventCancelled.subject' => 'Annulering van evenement: {title}',
  'eventCancelled.title' => 'Evenement geannuleerd',
  'eventCancelled.intro' => 'We moeten u helaas laten weten dat het volgende evenement geannuleerd is:',
  'eventCancelled.introText' => 'Het volgende evenement is geannuleerd:',
  'eventCancelled.plannedDate' => 'Geplande datum:',
  'eventCancelled.organizerMessage' => 'Bericht van de organisator:',
  'eventCancelled.apology' => 'Onze excuses voor het ongemak.',

  // Décision d'un admin, envoyée à l'organisateur
  'organizer.reason' => 'Reden:',
  'organizer.viewEvents' => 'Mijn evenementen bekijken',
  'organizer.approved.subject' => 'Evenement gepubliceerd: {title}',
  'organizer.approved.intro' => 'Uw evenement is goedgekeurd. Het is nu zichtbaar op de site:',
  'organizer.rejected.subject' => 'Evenement geweigerd: {title}',
  'organizer.rejected.intro' => 'Uw evenement is niet goedgekeurd en wordt niet gepubliceerd:',
  'organizer.deleted.subject' => 'Evenement verwijderd: {title}',
  'organizer.deleted.intro' => 'Uw evenement is door de beheerders verwijderd. De deelnemers zijn verwittigd als het nog moest plaatsvinden:',
  'organizer.modificationRejected.subject' => 'Wijziging geweigerd: {title}',
  'organizer.modificationRejected.intro' => 'Uw wijzigingsverzoek is geweigerd. Het evenement blijft ongewijzigd:',
  'organizer.deletionRejected.subject' => 'Verwijdering geweigerd: {title}',
  'organizer.deletionRejected.intro' => 'Uw verzoek tot verwijdering is geweigerd. Het evenement blijft gepubliceerd:',

  // Réinitialisation du mot de passe
  'passwordReset.subject' => 'Uw wachtwoord opnieuw instellen',
  'passwordReset.title' => 'Wachtwoord opnieuw instellen',
  'passwordReset.intro' => 'U hebt gevraagd om uw wachtwoord opnieuw in te stellen.',
  'passwordReset.codeLabel' => 'Uw herstelcode:',
  'passwordReset.expires' => 'Deze code vervalt na {duration}',
  'passwordReset.minutes' => '{count} minuten',
  'passwordReset.instructions' => 'Voer deze code in op de herstelpagina om een nieuw wachtwoord aan te maken.',
  'passwordReset.notRequestedHtml' => '<strong>Hebt u dit niet aangevraagd?</strong> Negeer dan deze e-mail.',
  'passwordReset.notRequested' => 'Hebt u dit niet aangevraagd? Negeer dan deze e-mail.',
  'passwordReset.unchanged' => 'Uw huidige wachtwoord blijft ongewijzigd.',

  // Compte inactif, puis compte supprimé
  'accountInactive.subject' => 'Uw MemoriaEventia-account wordt binnenkort verwijderd',
  'accountInactive.intro' => 'U hebt uw MemoriaEventia-account bijna 3 jaar niet gebruikt. Volgens ons privacybeleid wordt het op {date} definitief verwijderd.',
  'accountInactive.details' => 'Wilt u het behouden, meld u dan vóór die datum aan. Anders worden uw gegevens gewist en kunnen ze niet worden hersteld.',
  'accountInactive.link' => 'Aanmelden',
  'accountDeleted.subject' => 'Uw MemoriaEventia-account is verwijderd',
  'accountDeleted.intro' => 'Uw account is verwijderd en uw persoonsgegevens zijn definitief gewist.',
  'accountDeleted.details' => 'Uw komende reserveringen en evenementen zijn geannuleerd. Dit is het laatste bericht aan dit adres.',

  // Copie des données, envoyée par un admin à la demande de la personne
  'accountData.subject' => 'Uw MemoriaEventia-gegevens',
  'accountData.intro' => 'Zoals gevraagd vindt u in de bijlage een kopie van de gegevens die aan uw MemoriaEventia-account gekoppeld zijn.',
  'accountData.details' => 'Het bestand is in JSON-formaat en is leesbaar met een gewone teksteditor. Het bevat persoonsgegevens: deel het niet. Hebt u niets gevraagd, neem dan contact met ons op.',
];

<?php

// Textes des e-mails en allemand (voir fr.php pour la liste de référence des clés)

return [
  // Commun à tous les e-mails
  'greeting' => 'Hallo {name},',
  'signature' => 'Mit freundlichen Grüßen',
  'team' => 'Ihr MemoriaEventia-Team',
  'dateFormat' => 'd.m.Y',
  'dateAtTime' => '{date} um {time}',
  'labelEvent' => 'Veranstaltung:',
  'labelDate' => 'Datum:',
  'labelLocation' => 'Ort:',
  'labelSeats' => 'Anzahl der Plätze:',
  'labelReference' => 'Referenz:',
  'labelOrganizedBy' => 'Veranstaltet von:',
  'labelEmail' => 'E-Mail:',
  'viewReservations' => 'Meine Reservierungen ansehen',
  'viewReservationsLink' => 'Meine Reservierungen ansehen (Anmeldung erforderlich): {url}',
  'loginRequiredNote' => '(Anmeldung erforderlich)',
  'contactOrganizer' => 'Bei Fragen wenden Sie sich bitte an den Veranstalter:',

  // Réservation confirmée
  'reservationConfirmed.subject' => 'Reservierung bestätigt: {title}',
  'reservationConfirmed.title' => 'Reservierung bestätigt!',
  'reservationConfirmed.intro' => 'Ihre Reservierung für die folgende Veranstaltung wurde erfolgreich bestätigt:',
  'reservationConfirmed.introText' => 'Ihre Reservierung wurde bestätigt für:',
  'reservationConfirmed.tickets' => 'Ihre Tickets (eines pro Platz, mit QR-Code) sind dieser Nachricht als PDF beigefügt. Sie finden sie außerdem jederzeit in Ihrem Profil (Anmeldung erforderlich).',
  'reservationConfirmed.contact' => 'Bei Fragen wenden Sie sich bitte direkt an den Veranstalter: MemoriaEventia bringt Besucher und Veranstalter zusammen.',
  'reservationConfirmed.contactText' => 'Bei Fragen wenden Sie sich bitte direkt an den Veranstalter.',

  // Réservation annulée
  'reservationCancelled.subject' => 'Reservierung storniert: {title}',
  'reservationCancelled.title' => 'Reservierung storniert',
  'reservationCancelled.intro' => 'Ihre Reservierung für die folgende Veranstaltung wurde storniert:',
  'reservationCancelled.introText' => 'Ihre Reservierung wurde storniert für:',
  'reservationCancelled.notRequested' => 'Falls Sie diese Stornierung nicht veranlasst haben, kontaktieren Sie uns bitte umgehend.',

  // Événement modifié (date ou heure)
  'eventModified.subject' => 'Änderung der Veranstaltung: {title}',
  'eventModified.title' => 'Veranstaltung geändert',
  'eventModified.intro' => 'Die Veranstaltung, für die Sie reserviert haben, wurde geändert:',
  'eventModified.oldDate' => 'Bisheriges Datum:',
  'eventModified.newDate' => 'Neues Datum:',

  // Événement annulé par l'organisateur
  'eventCancelled.subject' => 'Absage der Veranstaltung: {title}',
  'eventCancelled.title' => 'Veranstaltung abgesagt',
  'eventCancelled.intro' => 'Wir müssen Ihnen leider mitteilen, dass die folgende Veranstaltung abgesagt wurde:',
  'eventCancelled.introText' => 'Die folgende Veranstaltung wurde abgesagt:',
  'eventCancelled.plannedDate' => 'Geplantes Datum:',
  'eventCancelled.organizerMessage' => 'Nachricht des Veranstalters:',
  'eventCancelled.apology' => 'Wir entschuldigen uns für die Unannehmlichkeiten.',

  // Décision d'un admin, envoyée à l'organisateur
  'organizer.reason' => 'Grund:',
  'organizer.viewEvents' => 'Meine Veranstaltungen ansehen',
  'organizer.approved.subject' => 'Veranstaltung veröffentlicht: {title}',
  'organizer.approved.intro' => 'Ihre Veranstaltung wurde genehmigt. Sie ist jetzt auf der Website sichtbar:',
  'organizer.rejected.subject' => 'Veranstaltung abgelehnt: {title}',
  'organizer.rejected.intro' => 'Ihre Veranstaltung wurde nicht genehmigt und wird nicht veröffentlicht:',
  'organizer.deleted.subject' => 'Veranstaltung gelöscht: {title}',
  'organizer.deleted.intro' => 'Ihre Veranstaltung wurde von der Verwaltung gelöscht. Die Teilnehmer wurden benachrichtigt, falls sie noch bevorstand:',
  'organizer.modificationRejected.subject' => 'Änderung abgelehnt: {title}',
  'organizer.modificationRejected.intro' => 'Ihr Änderungsantrag wurde abgelehnt. Die Veranstaltung bleibt unverändert:',
  'organizer.deletionRejected.subject' => 'Löschung abgelehnt: {title}',
  'organizer.deletionRejected.intro' => 'Ihr Löschantrag wurde abgelehnt. Die Veranstaltung bleibt veröffentlicht:',

  // Réinitialisation du mot de passe
  'passwordReset.subject' => 'Zurücksetzen Ihres Passworts',
  'passwordReset.title' => 'Passwort zurücksetzen',
  'passwordReset.intro' => 'Sie haben das Zurücksetzen Ihres Passworts angefordert.',
  'passwordReset.codeLabel' => 'Ihr Code zum Zurücksetzen:',
  'passwordReset.expires' => 'Dieser Code läuft in {duration} ab',
  'passwordReset.minutes' => '{count} Minuten',
  'passwordReset.instructions' => 'Geben Sie diesen Code auf der Seite zum Zurücksetzen ein, um ein neues Passwort festzulegen.',
  'passwordReset.notRequestedHtml' => '<strong>Falls Sie das Zurücksetzen nicht angefordert haben</strong>, ignorieren Sie diese E-Mail.',
  'passwordReset.notRequested' => 'Falls Sie das Zurücksetzen nicht angefordert haben, ignorieren Sie diese E-Mail.',
  'passwordReset.unchanged' => 'Ihr aktuelles Passwort bleibt unverändert.',

  // Compte inactif, puis compte supprimé
  'accountInactive.subject' => 'Ihr MemoriaEventia-Konto wird bald gelöscht',
  'accountInactive.intro' => 'Sie haben Ihr MemoriaEventia-Konto seit fast 3 Jahren nicht genutzt. Gemäß unserer Datenschutzerklärung wird es am {date} endgültig gelöscht.',
  'accountInactive.details' => 'Um es zu behalten, melden Sie sich einfach vor diesem Datum an. Andernfalls werden Ihre Daten unwiderruflich gelöscht.',
  'accountInactive.link' => 'Anmelden',
  'accountDeleted.subject' => 'Ihr MemoriaEventia-Konto wurde gelöscht',
  'accountDeleted.intro' => 'Ihr Konto wurde gelöscht und Ihre personenbezogenen Daten wurden endgültig entfernt.',
  'accountDeleted.details' => 'Ihre bevorstehenden Reservierungen und Veranstaltungen wurden storniert. Dies ist die letzte Nachricht an diese Adresse.',

  // Copie des données, envoyée par un admin à la demande de la personne
  'accountData.subject' => 'Ihre MemoriaEventia-Daten',
  'accountData.intro' => 'Wie gewünscht finden Sie im Anhang eine Kopie der mit Ihrem MemoriaEventia-Konto verknüpften Daten.',
  'accountData.details' => 'Die Datei ist im JSON-Format und mit jedem Texteditor lesbar. Sie enthält personenbezogene Daten: Geben Sie sie nicht weiter. Falls Sie nichts angefordert haben, kontaktieren Sie uns bitte.',
];

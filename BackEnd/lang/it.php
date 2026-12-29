<?php

// Textes des e-mails en italien (voir fr.php pour la liste de référence des clés)

return [
  // Commun à tous les e-mails
  'greeting' => 'Gentile {name},',
  'signature' => 'Cordiali saluti,',
  'team' => 'Il team di MemoriaEventia',
  'dateFormat' => 'd/m/Y',
  'dateAtTime' => '{date} alle {time}',
  'labelEvent' => 'Evento:',
  'labelDate' => 'Data:',
  'labelLocation' => 'Luogo:',
  'labelSeats' => 'Numero di posti:',
  'labelReference' => 'Riferimento:',
  'labelOrganizedBy' => 'Organizzato da:',
  'labelEmail' => 'Email:',
  'viewReservations' => 'Visualizza le mie prenotazioni',
  'viewReservationsLink' => 'Visualizza le mie prenotazioni (accesso richiesto): {url}',
  'loginRequiredNote' => '(accesso richiesto)',
  'contactOrganizer' => "Per qualsiasi domanda, contatta l'organizzatore:",

  // Réservation confirmée
  'reservationConfirmed.subject' => 'Prenotazione confermata: {title}',
  'reservationConfirmed.title' => 'Prenotazione confermata!',
  'reservationConfirmed.intro' => "La tua prenotazione per il seguente evento è stata confermata con successo:",
  'reservationConfirmed.introText' => 'La tua prenotazione è stata confermata per:',
  'reservationConfirmed.tickets' => 'I tuoi biglietti (uno per posto, con codice QR) sono allegati a questo messaggio in PDF. Puoi trovarli in qualsiasi momento anche nel tuo profilo (accesso richiesto).',
  'reservationConfirmed.contact' => "Per qualsiasi domanda, contatta direttamente l'organizzatore: MemoriaEventia mette in contatto visitatori e organizzatori.",
  'reservationConfirmed.contactText' => "Per qualsiasi domanda, contatta direttamente l'organizzatore.",

  // Réservation annulée
  'reservationCancelled.subject' => 'Prenotazione annullata: {title}',
  'reservationCancelled.title' => 'Prenotazione annullata',
  'reservationCancelled.intro' => 'La tua prenotazione per il seguente evento è stata annullata:',
  'reservationCancelled.introText' => 'La tua prenotazione è stata annullata per:',
  'reservationCancelled.notRequested' => 'Se non hai richiesto questo annullamento, contattaci immediatamente.',

  // Événement modifié (date ou heure)
  'eventModified.subject' => "Modifica dell'evento: {title}",
  'eventModified.title' => 'Evento modificato',
  'eventModified.intro' => "L'evento per cui hai prenotato è stato modificato:",
  'eventModified.oldDate' => 'Data precedente:',
  'eventModified.newDate' => 'Nuova data:',

  // Événement annulé par l'organisateur
  'eventCancelled.subject' => "Annullamento dell'evento: {title}",
  'eventCancelled.title' => 'Evento annullato',
  'eventCancelled.intro' => 'Ti informiamo che il seguente evento è stato annullato:',
  'eventCancelled.introText' => 'Il seguente evento è stato annullato:',
  'eventCancelled.plannedDate' => 'Data prevista:',
  'eventCancelled.organizerMessage' => "Messaggio dell'organizzatore:",
  'eventCancelled.apology' => 'Ci scusiamo per il disagio.',

  // Réinitialisation du mot de passe
  'passwordReset.subject' => 'Reimpostazione della password',
  'passwordReset.title' => 'Reimpostazione della password',
  'passwordReset.intro' => 'Hai richiesto la reimpostazione della tua password.',
  'passwordReset.codeLabel' => 'Il tuo codice di reimpostazione:',
  'passwordReset.expires' => 'Questo codice scade tra {duration}',
  'passwordReset.minutes' => '{count} minuti',
  'passwordReset.instructions' => 'Inserisci questo codice nella pagina di reimpostazione per creare una nuova password.',
  'passwordReset.notRequestedHtml' => '<strong>Se non hai richiesto questa reimpostazione</strong>, ignora questa email.',
  'passwordReset.notRequested' => 'Se non hai richiesto questa reimpostazione, ignora questa email.',
  'passwordReset.unchanged' => 'La tua password attuale rimane invariata.',
];

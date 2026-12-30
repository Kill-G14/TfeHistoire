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

  // Décision d'un admin, envoyée à l'organisateur
  'organizer.reason' => 'Motivo:',
  'organizer.viewEvents' => 'Visualizza i miei eventi',
  'organizer.approved.subject' => 'Evento pubblicato: {title}',
  'organizer.approved.intro' => 'Il tuo evento è stato approvato. Ora è visibile sul sito:',
  'organizer.rejected.subject' => 'Evento rifiutato: {title}',
  'organizer.rejected.intro' => 'Il tuo evento non è stato approvato e non sarà pubblicato:',
  'organizer.deleted.subject' => 'Evento eliminato: {title}',
  'organizer.deleted.intro' => "Il tuo evento è stato eliminato dall'amministrazione. I partecipanti sono stati avvisati se doveva ancora svolgersi:",
  'organizer.modificationRejected.subject' => 'Modifica rifiutata: {title}',
  'organizer.modificationRejected.intro' => "La tua richiesta di modifica è stata rifiutata. L'evento rimane invariato:",
  'organizer.deletionRejected.subject' => 'Eliminazione rifiutata: {title}',
  'organizer.deletionRejected.intro' => "La tua richiesta di eliminazione è stata rifiutata. L'evento rimane pubblicato:",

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

  // Compte inactif, puis compte supprimé
  'accountInactive.subject' => 'Il tuo account MemoriaEventia sta per essere eliminato',
  'accountInactive.intro' => 'Non utilizzi il tuo account MemoriaEventia da quasi 3 anni. In base alla nostra informativa sulla privacy, sarà eliminato definitivamente il {date}.',
  'accountInactive.details' => 'Per conservarlo, ti basta accedere prima di quella data. In caso contrario i tuoi dati saranno cancellati e non potranno essere recuperati.',
  'accountInactive.link' => 'Accedi',
  'accountDeleted.subject' => 'Il tuo account MemoriaEventia è stato eliminato',
  'accountDeleted.intro' => 'Il tuo account è stato eliminato e i tuoi dati personali sono stati cancellati definitivamente.',
  'accountDeleted.details' => "Le tue prenotazioni e i tuoi eventi futuri sono stati annullati. Questo è l'ultimo messaggio inviato a questo indirizzo.",

  // Copie des données, envoyée par un admin à la demande de la personne
  'accountData.subject' => 'I tuoi dati MemoriaEventia',
  'accountData.intro' => 'Come richiesto, trovi in allegato una copia dei dati collegati al tuo account MemoriaEventia.',
  'accountData.details' => 'Il file è in formato JSON, leggibile con un semplice editor di testo. Contiene dati personali: non condividerlo. Se non hai richiesto nulla, contattaci.',
];

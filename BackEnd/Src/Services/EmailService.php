<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use App\Utils\Logger;
use App\Utils\Translator;

class EmailService {
  private UserRepository $userRepository;
  private string $fromEmail;
  private string $fromName;
  private string $driver;

  public function __construct(UserRepository $userRepository) {
    $this->userRepository = $userRepository;
    
    // Configuration depuis .env
    $this->fromEmail = $_ENV['MAIL_FROM_EMAIL'] ?? 'noreply@memoriaeventia.com';
    $this->fromName = $_ENV['MAIL_FROM_NAME'] ?? 'MemoriaEventia';
    // MAIL_DRIVER : smtp (envoi réel) ou simulation (aucun envoi, juste un log)
    $this->driver = strtolower($_ENV['MAIL_DRIVER'] ?? 'simulation');

    if (!in_array($this->driver, ['smtp', 'simulation'], true)) {
      Logger::error('MAIL_DRIVER inconnu : aucun e-mail ne sera envoyé', ['driver' => $this->driver]);
    }
  }

  /**
   * Envoyer un email par le serveur SMTP de l'hébergeur (boîte mail Infomaniak)
   */
  private function sendEmail(string $to, string $toName, string $subject, string $htmlContent, string $textContent = '', array $attachments = []): bool {
    if ($this->driver === 'smtp') {
      return $this->sendViaSmtp($to, $toName, $subject, $htmlContent, $textContent, $attachments);
    }

    if ($this->driver === 'simulation') {
      Logger::info('Email simulation (aucun envoi)', [
        'to' => $to,
        'subject' => $subject,
        'attachments' => array_column($attachments, 'filename')
      ]);
      return true;
    }

    return false;
  }

  /**
   * Envoyer un email via SMTP (PHPMailer). Paramètres lus dans le .env :
   * MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_ENCRYPTION (tls|ssl)
   */
  private function sendViaSmtp(string $to, string $toName, string $subject, string $htmlContent, string $textContent, array $attachments = []): bool {
    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
      Logger::error('MAIL_DRIVER=smtp mais PHPMailer n\'est pas installé (composer require phpmailer/phpmailer)');
      return false;
    }

    try {
      $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
      $mail->isSMTP();
      $mail->Host = $_ENV['MAIL_HOST'] ?? '';
      $mail->Port = (int) ($_ENV['MAIL_PORT'] ?? 587);
      $mail->SMTPAuth = true;
      $mail->Username = $_ENV['MAIL_USERNAME'] ?? '';
      $mail->Password = $_ENV['MAIL_PASSWORD'] ?? '';
      $mail->SMTPSecure = strtolower($_ENV['MAIL_ENCRYPTION'] ?? 'tls') === 'ssl'
        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
      $mail->CharSet = 'UTF-8';
      $mail->Timeout = 10;

      // Infomaniak impose que l'expéditeur soit l'adresse de la boîte authentifiée
      $mail->setFrom($this->fromEmail, $this->fromName);
      $mail->addAddress($to, $toName);
      $mail->Subject = $subject;
      $mail->isHTML(true);
      $mail->Body = $htmlContent;
      if (!empty($textContent)) {
        $mail->AltBody = $textContent;
      }

      foreach ($attachments as $attachment) {
        $mail->addStringAttachment(
          $attachment['content'],
          $attachment['filename'],
          \PHPMailer\PHPMailer\PHPMailer::ENCODING_BASE64,
          $attachment['mime_type']
        );
      }

      $mail->send();
      Logger::info('Email envoyé avec succès (SMTP)', ['to' => $to, 'subject' => $subject]);
      return true;
    } catch (\Exception $e) {
      // Le message d'erreur ne contient jamais le mot de passe
      Logger::error('Erreur lors de l\'envoi SMTP', ['to' => $to, 'error' => $e->getMessage()]);
      return false;
    }
  }

  // Les valeurs viennent d'utilisateurs : échappées avant d'entrer dans le HTML d'un e-mail
  private function escape($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
  }

  // Date et heure lisibles, selon les habitudes de la langue (« 25/12/2027 à 14:30 »)
  private function formatDateTime(string $language, string $date, string $time): string {
    return Translator::get($language, 'dateAtTime', [
      'date' => date(Translator::get($language, 'dateFormat'), strtotime($date)),
      'time' => substr($time, 0, 5)
    ]);
  }

  // Texte écrit par une personne (message, motif), sous un intitulé
  private function getQuoteHtml(string $label, string $text): string {
    return "<div style='background-color: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0;'>"
      . "<p style='margin: 0;'><strong>{$label}</strong></p>"
      . "<p style='margin: 10px 0 0 0; font-style: italic;'>" . nl2br($this->escape($text)) . '</p></div>';
  }

  // Ligne « contactez l'organisateur » (vide si son compte n'existe plus)
  private function getOrganizerContactHtml(string $language, ?string $organizerEmail): string {
    if (!$organizerEmail) {
      return '';
    }
    $email = $this->escape($organizerEmail);
    return '<p>' . Translator::get($language, 'contactOrganizer') . '</p>'
      . '<p><strong>📧 ' . Translator::get($language, 'labelEmail') . "</strong> <a href='mailto:{$email}'>{$email}</a></p>";
  }

  /**
   * Envoyer un email de confirmation de réservation
   */
  /**
   * $reservationDetails (optionnel) : reservation_id, organizer_name, organizer_email
   */
  public function sendReservationConfirmation(
    string $to,
    string $toName,
    array $eventData,
    int $quantity,
    array $reservationDetails = [],
    string $language = Translator::DEFAULT_LANGUAGE
  ): bool {
    // Textes dans la langue du destinataire
    $tr = fn(string $key, array $params = []) => Translator::get($language, $key, $params);
    $safe = fn($value) => $this->escape($value);

    $subject = '✅ ' . $tr('reservationConfirmed.subject', ['title' => $eventData['title']]);

    $dateAtTime = $this->formatDateTime($language, $eventData['date'], $eventData['time']);

    $profileUrl = $this->getProfileUrl('reservations');
    $reference = isset($reservationDetails['reservation_id'])
      ? 'MEM-' . str_pad((string) $reservationDetails['reservation_id'], 6, '0', STR_PAD_LEFT)
      : null;
    $organizerName = $reservationDetails['organizer_name'] ?? null;
    $organizerEmail = $reservationDetails['organizer_email'] ?? null;

    $referenceHtml = $reference ? "<p><strong>🔖 {$tr('labelReference')}</strong> {$safe($reference)}</p>" : '';
    $organizerHtml = $organizerName
      ? "<p><strong>🎫 {$tr('labelOrganizedBy')}</strong> {$safe($organizerName)}" . ($organizerEmail ? " (<a href='mailto:{$safe($organizerEmail)}'>{$safe($organizerEmail)}</a>)" : '') . "</p>"
      : '';
    $profileButtonHtml = $profileUrl
      ? "<p style='text-align: center; margin: 25px 0;'>
          <a href='{$safe($profileUrl)}' style='background-color: #1a3a52; color: #ffffff; padding: 12px 24px; border-radius: 6px; text-decoration: none; display: inline-block;'>{$tr('viewReservations')}</a>
        </p>"
      : '';

    $htmlContent = "
      <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #1a3a52;'>{$tr('reservationConfirmed.title')}</h2>
        <p>{$tr('greeting', ['name' => "<strong>{$safe($toName)}</strong>"])}</p>
        <p>{$tr('reservationConfirmed.intro')}</p>

        <div style='background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
          <h3 style='color: #1a3a52; margin-top: 0;'>{$safe($eventData['title'])}</h3>
          <p><strong>📅 {$tr('labelDate')}</strong> {$safe($dateAtTime)}</p>
          <p><strong>📍 {$tr('labelLocation')}</strong> {$safe($eventData['address'])}, {$safe($eventData['city'])}, {$safe($eventData['country'])}</p>
          <p><strong>👥 {$tr('labelSeats')}</strong> {$quantity}</p>
          {$referenceHtml}
          {$organizerHtml}
        </div>

        {$profileButtonHtml}

        <p>{$tr('reservationConfirmed.tickets')}</p>
        <p>{$tr('reservationConfirmed.contact')}</p>

        <p style='margin-top: 30px;'>{$tr('signature')}<br><strong>{$tr('team')}</strong></p>
      </div>
    ";

    $textContent = $tr('reservationConfirmed.title') . "\n\n";
    $textContent .= $tr('greeting', ['name' => $toName]) . "\n\n";
    $textContent .= $tr('reservationConfirmed.introText') . "\n\n";
    $textContent .= "{$tr('labelEvent')} {$eventData['title']}\n";
    $textContent .= "{$tr('labelDate')} {$dateAtTime}\n";
    $textContent .= "{$tr('labelLocation')} {$eventData['address']}, {$eventData['city']}, {$eventData['country']}\n";
    $textContent .= "{$tr('labelSeats')} {$quantity}\n";
    if ($reference) {
      $textContent .= "{$tr('labelReference')} {$reference}\n";
    }
    if ($organizerName) {
      $textContent .= "{$tr('labelOrganizedBy')} {$organizerName}" . ($organizerEmail ? " ({$organizerEmail})" : '') . "\n";
    }
    $textContent .= "\n";
    if ($profileUrl) {
      $textContent .= $tr('viewReservationsLink', ['url' => $profileUrl]) . "\n\n";
    }
    $textContent .= $tr('reservationConfirmed.contactText') . "\n\n";
    $textContent .= $tr('signature') . "\n" . $tr('team');

    // Billets PDF en pièce jointe (généré par l'appelant, absent si la génération a échoué)
    $attachments = [];
    if (!empty($reservationDetails['pdf_content'])) {
      $attachments[] = [
        'content' => $reservationDetails['pdf_content'],
        'filename' => $reservationDetails['pdf_filename'] ?? 'billets.pdf',
        'mime_type' => 'application/pdf',
      ];
    }

    return $this->sendEmail($to, $toName, $subject, $htmlContent, $textContent, $attachments);
  }

  /**
   * Lien vers une section du profil (reservations, events).
   * Ne contient aucun jeton : l'accès exige toujours la connexion.
   * Retourne null si FRONTEND_URL n'est pas configurée (le mail part alors sans lien).
   */
  private function getProfileUrl(string $section): ?string {
    $frontendUrl = rtrim($_ENV['FRONTEND_URL'] ?? '', '/');
    return $frontendUrl !== '' ? $frontendUrl . '/profile?section=' . $section : null;
  }

  /**
   * Envoyer un email d'annulation de réservation
   */
  public function sendReservationCancellation(
    string $to,
    string $toName,
    array $eventData,
    string $language = Translator::DEFAULT_LANGUAGE
  ): bool {
    // Textes dans la langue du destinataire
    $tr = fn(string $key, array $params = []) => Translator::get($language, $key, $params);
    $safe = fn($value) => $this->escape($value);

    $subject = '❌ ' . $tr('reservationCancelled.subject', ['title' => $eventData['title']]);
    $profileUrl = $this->getProfileUrl('reservations');
    $dateAtTime = $this->formatDateTime($language, $eventData['date'], $eventData['time']);

    $htmlContent = "
      <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #dc3545;'>{$tr('reservationCancelled.title')}</h2>
        <p>{$tr('greeting', ['name' => "<strong>{$safe($toName)}</strong>"])}</p>
        <p>{$tr('reservationCancelled.intro')}</p>

        <div style='background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
          <h3 style='color: #1a3a52; margin-top: 0;'>{$safe($eventData['title'])}</h3>
          <p><strong>📅 {$tr('labelDate')}</strong> {$dateAtTime}</p>
          <p><strong>📍 {$tr('labelLocation')}</strong> {$safe($eventData['address'])}, {$safe($eventData['city'])}, {$safe($eventData['country'])}</p>
        </div>

        <p>{$tr('reservationCancelled.notRequested')}</p>
        " . ($profileUrl ? "<p><a href='" . htmlspecialchars($profileUrl, ENT_QUOTES, 'UTF-8') . "'>{$tr('viewReservations')}</a> {$tr('loginRequiredNote')}</p>" : '') . "

        <p style='margin-top: 30px;'>{$tr('signature')}<br><strong>{$tr('team')}</strong></p>
      </div>
    ";

    $textContent = $tr('reservationCancelled.title') . "\n\n";
    $textContent .= $tr('greeting', ['name' => $toName]) . "\n\n";
    $textContent .= $tr('reservationCancelled.introText') . "\n\n";
    $textContent .= "{$tr('labelEvent')} {$eventData['title']}\n";
    $textContent .= "{$tr('labelDate')} {$dateAtTime}\n";
    $textContent .= "{$tr('labelLocation')} {$eventData['address']}, {$eventData['city']}, {$eventData['country']}\n\n";
    if ($profileUrl) {
      $textContent .= $tr('viewReservationsLink', ['url' => $profileUrl]) . "\n\n";
    }
    $textContent .= $tr('signature') . "\n" . $tr('team');

    return $this->sendEmail($to, $toName, $subject, $htmlContent, $textContent);
  }

  /**
   * Envoyer un email de modification d'événement
   */
  public function sendEventModificationEmail(
    string $to, 
    string $toName, 
    array $eventData,
    ?string $organizerEmail,
    string $language = Translator::DEFAULT_LANGUAGE
  ): bool {
    // Textes dans la langue du destinataire
    $tr = fn(string $key, array $params = []) => Translator::get($language, $key, $params);
    $safe = fn($value) => $this->escape($value);

    $subject = '⚠️ ' . $tr('eventModified.subject', ['title' => $eventData['title']]);
    $oldDateAtTime = $this->formatDateTime($language, $eventData['old_date'], $eventData['old_time']);
    $newDateAtTime = $this->formatDateTime($language, $eventData['new_date'], $eventData['new_time']);

    $htmlContent = "
      <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #ffc107;'>{$tr('eventModified.title')}</h2>
        <p>{$tr('greeting', ['name' => "<strong>{$safe($toName)}</strong>"])}</p>
        <p>{$tr('eventModified.intro')}</p>

        <div style='background-color: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ffc107;'>
          <h3 style='color: #1a3a52; margin-top: 0;'>{$safe($eventData['title'])}</h3>
          <p><strong>📅 {$tr('eventModified.oldDate')}</strong> {$oldDateAtTime}</p>
          <p><strong>📅 {$tr('eventModified.newDate')}</strong> <span style='color: #ffc107;'>{$newDateAtTime}</span></p>
        </div>

        {$this->getOrganizerContactHtml($language, $organizerEmail)}

        <p style='margin-top: 30px;'>{$tr('signature')}<br><strong>{$tr('team')}</strong></p>
      </div>
    ";

    $textContent = $tr('eventModified.title') . "\n\n";
    $textContent .= $tr('greeting', ['name' => $toName]) . "\n\n";
    $textContent .= $tr('eventModified.intro') . "\n\n";
    $textContent .= "{$tr('labelEvent')} {$eventData['title']}\n";
    $textContent .= "{$tr('eventModified.oldDate')} {$oldDateAtTime}\n";
    $textContent .= "{$tr('eventModified.newDate')} {$newDateAtTime}\n\n";
    if ($organizerEmail) {
      $textContent .= "{$tr('contactOrganizer')} {$organizerEmail}\n\n";
    }
    $textContent .= $tr('signature') . "\n" . $tr('team');

    return $this->sendEmail($to, $toName, $subject, $htmlContent, $textContent);
  }

  /**
   * Envoyer un email de suppression d'événement
   */
  public function sendEventDeletionEmail(
    string $to, 
    string $toName, 
    array $eventData, 
    string $deletionMessage,
    ?string $organizerEmail,
    string $language = Translator::DEFAULT_LANGUAGE
  ): bool {
    // Textes dans la langue du destinataire (le message de l'organisateur reste tel qu'il l'a écrit)
    $tr = fn(string $key, array $params = []) => Translator::get($language, $key, $params);
    $safe = fn($value) => $this->escape($value);

    // Pas de message quand un admin supprime l'événement directement
    $messageHtml = $deletionMessage !== ''
      ? $this->getQuoteHtml($tr('eventCancelled.organizerMessage'), $deletionMessage)
      : '';

    $subject = '🚫 ' . $tr('eventCancelled.subject', ['title' => $eventData['title']]);
    $dateAtTime = $this->formatDateTime($language, $eventData['date'], $eventData['time']);

    $htmlContent = "
      <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #dc3545;'>{$tr('eventCancelled.title')}</h2>
        <p>{$tr('greeting', ['name' => "<strong>{$safe($toName)}</strong>"])}</p>
        <p>{$tr('eventCancelled.intro')}</p>

        <div style='background-color: #f8d7da; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #dc3545;'>
          <h3 style='color: #1a3a52; margin-top: 0;'>{$safe($eventData['title'])}</h3>
          <p><strong>📅 {$tr('eventCancelled.plannedDate')}</strong> {$dateAtTime}</p>
          <p><strong>📍 {$tr('labelLocation')}</strong> {$safe($eventData['address'])}, {$safe($eventData['city'])}, {$safe($eventData['country'])}</p>
        </div>

        {$messageHtml}

        {$this->getOrganizerContactHtml($language, $organizerEmail)}

        <p>{$tr('eventCancelled.apology')}</p>

        <p style='margin-top: 30px;'>{$tr('signature')}<br><strong>{$tr('team')}</strong></p>
      </div>
    ";

    $textContent = $tr('eventCancelled.title') . "\n\n";
    $textContent .= $tr('greeting', ['name' => $toName]) . "\n\n";
    $textContent .= $tr('eventCancelled.introText') . "\n\n";
    $textContent .= "{$tr('labelEvent')} {$eventData['title']}\n";
    $textContent .= "{$tr('eventCancelled.plannedDate')} {$dateAtTime}\n";
    $textContent .= "{$tr('labelLocation')} {$eventData['address']}, {$eventData['city']}, {$eventData['country']}\n\n";
    if ($deletionMessage !== '') {
      $textContent .= "{$tr('eventCancelled.organizerMessage')}\n{$deletionMessage}\n\n";
    }
    if ($organizerEmail) {
      $textContent .= "{$tr('contactOrganizer')} {$organizerEmail}\n\n";
    }
    $textContent .= $tr('signature') . "\n" . $tr('team');

    return $this->sendEmail($to, $toName, $subject, $htmlContent, $textContent);
  }

  /**
   * Prévenir l'organisateur d'une décision de modération
   *
   * @param string $decision approved, rejected, deleted, modificationRejected ou deletionRejected
   * @param string $reason Motif écrit par l'admin ('' : aucun)
   */
  public function sendOrganizerDecision(User $organizer, string $eventTitle, string $decision, string $reason = ''): bool {
    // Textes dans la langue du destinataire
    $language = $organizer->language;
    $tr = fn(string $key, array $params = []) => Translator::get($language, $key, $params);
    $safe = fn($value) => $this->escape($value);

    $subject = $tr("organizer.{$decision}.subject", ['title' => $eventTitle]);
    $intro = $tr("organizer.{$decision}.intro");
    $profileUrl = $this->getProfileUrl('events');
    $reasonHtml = $reason !== '' ? $this->getQuoteHtml($tr('organizer.reason'), $reason) : '';
    $profileHtml = $profileUrl
      ? "<p><a href='{$safe($profileUrl)}'>{$tr('organizer.viewEvents')}</a> {$tr('loginRequiredNote')}</p>"
      : '';

    $htmlContent = "
      <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <p>{$tr('greeting', ['name' => "<strong>{$safe($organizer->name)}</strong>"])}</p>
        <p>{$intro}</p>
        <h3 style='color: #1a3a52;'>{$safe($eventTitle)}</h3>
        {$reasonHtml}
        {$profileHtml}
        <p style='margin-top: 30px;'>{$tr('signature')}<br><strong>{$tr('team')}</strong></p>
      </div>
    ";

    $textContent = $tr('greeting', ['name' => $organizer->name]) . "\n\n{$intro}\n{$eventTitle}\n\n";
    if ($reason !== '') {
      $textContent .= "{$tr('organizer.reason')}\n{$reason}\n\n";
    }
    if ($profileUrl) {
      $textContent .= "{$tr('organizer.viewEvents')} : {$profileUrl}\n\n";
    }
    $textContent .= $tr('signature') . "\n" . $tr('team');

    return $this->sendEmail($organizer->email, $organizer->name, $subject, $htmlContent, $textContent);
  }

  // Avertir qu'un compte inutilisé sera bientôt supprimé
  public function sendInactivityWarningEmail(User $user, string $deletionDate): bool {
    $tr = fn(string $key, array $params = []) => Translator::get($user->language, $key, $params);
    $date = date($tr('dateFormat'), strtotime($deletionDate));

    return $this->sendAccountEmail($user, 'accountInactive', ['date' => $date], $this->getProfileUrl('favorites'));
  }

  // Confirmer l'effacement d'un compte : dernier message envoyé à cette adresse
  public function sendAccountDeletedEmail(User $user): bool {
    return $this->sendAccountEmail($user, 'accountDeleted');
  }

  // Copie des données d'un compte (JSON), en pièce jointe
  public function sendAccountDataEmail(User $user, string $json): bool {
    return $this->sendAccountEmail($user, 'accountData', [], null, [[
      'content' => $json,
      'filename' => 'memoriaeventia-data.json',
      'mime_type' => 'application/json'
    ]]);
  }

  private function sendAccountEmail(User $user, string $textKey, array $params = [], ?string $url = null, array $attachments = []): bool {
    // Textes dans la langue du destinataire
    $tr = fn(string $key, array $params = []) => Translator::get($user->language, $key, $params);
    $safe = fn($value) => $this->escape($value);

    $subject = $tr("{$textKey}.subject");
    $intro = $tr("{$textKey}.intro", $params);
    $details = $tr("{$textKey}.details", $params);
    $linkHtml = $url ? "<p><a href='{$safe($url)}'>{$tr("{$textKey}.link")}</a></p>" : '';

    $htmlContent = "
      <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <p>{$tr('greeting', ['name' => "<strong>{$safe($user->name)}</strong>"])}</p>
        <p>{$intro}</p>
        <p>{$details}</p>
        {$linkHtml}
        <p style='margin-top: 30px;'>{$tr('signature')}<br><strong>{$tr('team')}</strong></p>
      </div>
    ";

    $textContent = $tr('greeting', ['name' => $user->name]) . "\n\n{$intro}\n\n{$details}\n\n";
    if ($url) {
      $textContent .= "{$tr("{$textKey}.link")} : {$url}\n\n";
    }
    $textContent .= $tr('signature') . "\n" . $tr('team');

    return $this->sendEmail($user->email, $user->name, $subject, $htmlContent, $textContent, $attachments);
  }

  /**
   * Envoyer un email aux administrateurs ($message : texte brut, sans HTML)
   */
  public function sendEmailToAdmins(string $subject, string $message): bool {
    $admins = $this->userRepository->getAllAdmins();
    
    if (empty($admins)) {
      Logger::warning('Tentative d\'envoi d\'email aux admins mais aucun admin trouvé');
      return false;
    }

    $messageHtml = nl2br($this->escape($message));
    $success = true;
    foreach ($admins as $admin) {
      $htmlContent = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
          <h2 style='color: #1a3a52;'>Notification Administrateur</h2>
          <div style='background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
            {$messageHtml}
          </div>
          <p style='margin-top: 30px;'>L'équipe MemoriaEventia</p>
        </div>
      ";
      
      $result = $this->sendEmail($admin['email'], $admin['name'], $subject, $htmlContent, $message);
      if (!$result) {
        $success = false;
      }
    }

    return $success;
  }

  /**
   * Envoyer un email de notification de nouvelle demande aux admins
   */
  public function notifyAdminsNewModificationRequest(array $eventData, array $userData): bool {
    $subject = '🔔 Nouvelle demande de modification d\'événement';
    
    $message = "Une nouvelle demande de modification d'événement a été soumise :\n\n";
    $message .= "Événement : {$eventData['title']}\n";
    $message .= "Créateur : {$userData['name']} ({$userData['email']})\n";
    $message .= "Ancienne date : {$this->formatDateTime('fr', $eventData['old_date'], $eventData['old_time'])}\n";
    $message .= "Nouvelle date : {$this->formatDateTime('fr', $eventData['new_date'], $eventData['new_time'])}\n\n";
    if (!empty($eventData['new_description'])) {
      $message .= "La description est également modifiée.\n\n";
      $message .= "Ancienne description :\n---\n{$eventData['old_description']}\n---\n\n";
      $message .= "Nouvelle description :\n---\n{$eventData['new_description']}\n---\n\n";
    }
    $message .= "Veuillez vous connecter à l'interface d'administration pour valider ou rejeter cette demande.";

    return $this->sendEmailToAdmins($subject, $message);
  }

  /**
   * Envoyer un email de notification de nouvelle demande de suppression aux admins
   */
  public function notifyAdminsNewDeletionRequest(array $eventData, array $userData, string $deletionMessage): bool {
    $subject = '🔔 Nouvelle demande de suppression d\'événement';
    
    $message = "Une nouvelle demande de suppression d'événement a été soumise :\n\n";
    $message .= "Événement : {$eventData['title']}\n";
    $message .= "Créateur : {$userData['name']} ({$userData['email']})\n";
    $message .= "Date : {$this->formatDateTime('fr', $eventData['date'], $eventData['time'])}\n\n";
    $message .= "Message de l'organisateur :\n";
    $message .= "---\n";
    $message .= $deletionMessage . "\n";
    $message .= "---\n\n";
    $message .= "Veuillez vous connecter à l'interface d'administration pour valider ou rejeter cette demande.";

    return $this->sendEmailToAdmins($subject, $message);
  }

  /**
   * Envoyer un email de réinitialisation de mot de passe
   */
  public function sendPasswordResetEmail($user, string $code, string $language = Translator::DEFAULT_LANGUAGE): bool {
    $to = $user->email;
    $toName = $user->name;

    // Textes dans la langue du destinataire
    $tr = fn(string $key, array $params = []) => Translator::get($language, $key, $params);
    $safe = fn($value) => $this->escape($value);

    $subject = '🔐 ' . $tr('passwordReset.subject');
    $duration = $tr('passwordReset.minutes', ['count' => 10]);

    $htmlContent = "
      <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #1a3a52;'>🔐 {$tr('passwordReset.title')}</h2>
        <p>{$tr('greeting', ['name' => "<strong>{$safe($toName)}</strong>"])}</p>
        <p>{$tr('passwordReset.intro')}</p>

        <div style='background-color: #f8f9fa; padding: 30px; border-radius: 8px; margin: 20px 0; text-align: center;'>
          <p style='margin: 0 0 15px 0; color: #6c757d; font-size: 14px;'>{$tr('passwordReset.codeLabel')}</p>
          <div style='font-size: 32px; font-weight: bold; color: #1a3a52; letter-spacing: 8px; font-family: monospace;'>
            {$code}
          </div>
          <p style='margin: 15px 0 0 0; color: #dc3545; font-size: 14px;'>⏱️ {$tr('passwordReset.expires', ['duration' => "<strong>{$duration}</strong>"])}</p>
        </div>

        <p>{$tr('passwordReset.instructions')}</p>

        <div style='background-color: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ffc107;'>
          <p style='margin: 0; color: #856404;'>
            ⚠️ {$tr('passwordReset.notRequestedHtml')}<br>
            {$tr('passwordReset.unchanged')}
          </p>
        </div>

        <p style='margin-top: 30px;'>{$tr('signature')}<br><strong>{$tr('team')}</strong></p>
      </div>
    ";

    $textContent = $tr('passwordReset.title') . "\n\n";
    $textContent .= $tr('greeting', ['name' => $toName]) . "\n\n";
    $textContent .= $tr('passwordReset.intro') . "\n\n";
    $textContent .= "{$tr('passwordReset.codeLabel')} {$code}\n\n";
    $textContent .= $tr('passwordReset.expires', ['duration' => $duration]) . ".\n\n";
    $textContent .= $tr('passwordReset.instructions') . "\n\n";
    $textContent .= $tr('passwordReset.notRequested') . "\n\n";
    $textContent .= $tr('signature') . "\n" . $tr('team');

    return $this->sendEmail($to, $toName, $subject, $htmlContent, $textContent);
  }
}

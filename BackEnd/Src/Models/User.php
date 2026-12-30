<?php

namespace App\Models;

class User {
  public int $id;
  public string $email;
  public string $password;
  public string $name;
  // Langue des e-mails envoyés à l'utilisateur (voir Utils/Translator.php)
  public string $language = 'fr';
  public bool $is_admin;
  public bool $is_organizer;
  public bool $is_moderator;
  public bool $is_deleted;
  public string $created_at;
  public string $updated_at;
  // Suppression des comptes inactifs (voir Services/AccountService.php)
  public string $last_activity_at;
  public ?string $inactivity_warned_at = null;
}

<?php

namespace App\Services;

use App\Repositories\PasswordResetRepository;
use App\Utils\Logger;
use App\Utils\RateLimiter;

/**
 * Purge des données périmées, une fois par jour au plus.
 * Lancée à la suite d'une connexion : aucun cron à configurer chez l'hébergeur.
 */
class MaintenanceService {
  // Durée annoncée dans la politique de confidentialité
  private const LOG_RETENTION_DAYS = 30;
  private const MARKER_FILE = __DIR__ . '/../../logs/.last_purge';

  private SessionService $sessionService;
  private PasswordResetRepository $passwordResetRepository;
  private AccountService $accountService;

  public function __construct(
    SessionService $sessionService,
    PasswordResetRepository $passwordResetRepository,
    AccountService $accountService
  ) {
    $this->sessionService = $sessionService;
    $this->passwordResetRepository = $passwordResetRepository;
    $this->accountService = $accountService;
  }

  // Une erreur ici ne doit jamais gêner la connexion de l'utilisateur
  public function runDaily(): void {
    try {
      $today = date('Y-m-d');
      if (is_file(self::MARKER_FILE) && file_get_contents(self::MARKER_FILE) === $today) {
        return;
      }
      // Noté avant la purge : deux connexions simultanées ne la lancent pas deux fois
      file_put_contents(self::MARKER_FILE, $today);

      $this->purge();
    } catch (\Throwable $exception) {
      Logger::error('Daily purge failed', ['error' => $exception->getMessage()]);
    }
  }

  public function purge(): void {
    Logger::purge(self::LOG_RETENTION_DAYS);
    Logger::info('Daily purge done', [
      'sessions' => $this->sessionService->cleanupExpiredSessions(),
      'password_resets' => $this->passwordResetRepository->deleteExpired(),
      'rate_limiter' => RateLimiter::cleanup(),
      'hidden_accounts' => $this->accountService->eraseHiddenAccounts(),
      'inactive_accounts' => $this->accountService->processInactiveAccounts()
    ]);
  }
}

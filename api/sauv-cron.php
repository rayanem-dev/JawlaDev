<?php
// Programmateur des sauvegardes des applications : à appeler toutes les 15 minutes par une tâche cron de l'hébergeur
// (curl -s "https://jawladev.com/api/sauv-cron.php?t=JETON"). Il décide lui-même s'il est l'heure (réglage « heure » du panneau, heure d'Alger).
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_securite.php';
require __DIR__ . '/_apps.php';
require __DIR__ . '/_sauv.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
$cli = PHP_SAPI === 'cli';
if (!$cli) {
  if (cle_liens() === '' || !hash_equals(sv_jeton_cron(), (string)($_GET['t'] ?? ''))) { http_response_code(403); echo '{"ok":false}'; exit; }
  if (!limite('svcron', 60, 3600)) { http_response_code(429); echo '{"ok":false,"err":"limite"}'; exit; }
}
@set_time_limit(900);
echo json_encode(sv_cron());

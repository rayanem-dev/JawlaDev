<?php
// Sauvegarde automatique : à appeler par une tâche planifiée (cPanel → Tâches cron) ou avant une publication.
// Exemple : curl -s "https://jawladev.com/api/backup-cron.php?t=JETON&site=all"   (le jeton est affiché dans le panneau)
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_backup.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
$cli = PHP_SAPI === 'cli';
if (!$cli) {
  $t = (string)($_GET['t'] ?? '');
  if (cle_liens() === '' || !hash_equals(bk_jeton_cron(), $t)) { http_response_code(403); echo '{"ok":false}'; exit; }
  if (!limite('bkcron', 30, 3600)) { http_response_code(429); echo '{"ok":false,"err":"limite"}'; exit; }
}
$site = $cli ? ($argv[1] ?? 'all') : (string)($_GET['site'] ?? 'all');
$ids = $site === 'all' ? array_keys(SITES_BK) : (isset(SITES_BK[$site]) ? [$site] : []);
$res = [];
foreach ($ids as $id) { if ($site === 'all' && bk_site($id)['dossier'] === '') continue; $res[] = bk_site_tout($id); }
echo json_encode(['ok' => true, 'date' => date('c'), 'resultats' => $res], JSON_UNESCAPED_UNICODE);

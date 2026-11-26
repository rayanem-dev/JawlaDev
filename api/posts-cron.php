<?php
// Publication programmée : à appeler toutes les 15 minutes par une tâche planifiée (cPanel → Tâches cron).
// Exemple : curl -s "https://jawladev.com/api/posts-cron.php?t=JETON"   (le jeton est affiché dans le panneau)
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_pack.php';
require __DIR__ . '/_backup.php';
require __DIR__ . '/_social.php';
require __DIR__ . '/_series.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
if (PHP_SAPI !== 'cli') {
  if (cle_liens() === '' || !hash_equals(soc_jeton_cron(), (string)($_GET['t'] ?? ''))) { http_response_code(403); echo '{"ok":false}'; exit; }
  if (!limite('postscron', 120, 3600)) { http_response_code(429); echo '{"ok":false}'; exit; }
}
$cree = ser_entretien();   // séries en mode automatique : on garde 3 publications d'avance
$n = 0;
foreach (soc_posts() as $p) {
  if ($n >= 10) break;
  if (($p['statut'] ?? '') !== 'programme' || (int)($p['quand'] ?? 0) <= 0 || (int)$p['quand'] > time()) continue;
  soc_publier($p['id']); $n++;
}
echo json_encode(['ok' => true, 'date' => date('c'), 'publies' => $n, 'planifies' => $cree]);

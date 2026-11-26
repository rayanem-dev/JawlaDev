<?php
// Relances automatiques : à appeler chaque jour par une tâche planifiée (cPanel → Tâches cron).
// Exemple : curl -s "https://jawladev.com/api/sequences-cron.php?t=JETON"   (le jeton est affiché dans le panneau)
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_pack.php';
require __DIR__ . '/_commerce.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
if (PHP_SAPI !== 'cli') {
  if (cle_liens() === '' || !hash_equals(seq_jeton(), (string)($_GET['t'] ?? ''))) { http_response_code(403); echo '{"ok":false}'; exit; }
  if (!limite('seqcron', 30, 3600)) { http_response_code(429); echo '{"ok":false}'; exit; }
}
function seq_jeton(): string { return hash_hmac('sha256', 'seq-cron', cle_liens()); }
$conf = pk_conf(); $envoyes = []; $max = 30; $now = time();
foreach (store_read('prospects', []) as $p) {
  if (count($envoyes) >= $max) break;
  $q = $p['seq'] ?? null; if (!is_array($q) || !empty($q['stop']) || !empty($q['fin'])) continue;
  $prod = (string)($q['prod'] ?? ''); if (!pk_ok($prod) || empty($conf[$prod]['actif'])) continue;
  $arret = !empty($p['archive']) || !empty($p['optout']) || in_array($p['statut'] ?? '', ['client', 'perdu', 'devis'], true) || !email_ok((string)($p['email'] ?? ''));
  $step = (int)($q['step'] ?? 0); $due = (int)($q['debut'] ?? 0) + $conf[$prod]['delais'][$step] * 86400;
  if ($arret) { $id = $p['id']; store_update('prospects', function ($l) use ($id) { foreach ($l as &$x) if ($x['id'] === $id && is_array($x['seq'])) { $x['seq']['stop'] = true; } return $l; }, []); continue; }
  if ($due > $now) continue;
  [$ok] = pk_envoyer($p, $prod, pk_lang((string)($p['lang'] ?? 'fr')), 'r' . ($step + 1));
  if ($ok) { $id = $p['id']; $envoyes[] = [$p['email'], $prod, 'r' . ($step + 1)];
    store_update('prospects', function ($l) use ($id, $step) { foreach ($l as &$x) if ($x['id'] === $id && is_array($x['seq'])) { $x['seq']['step'] = $step + 1; if ($step + 1 >= 3) $x['seq']['fin'] = true; } return $l; }, []); }
}
$rappels = lc_rappels();   // licences et essais qui se terminent dans 7 jours ou moins
echo json_encode(['ok' => true, 'date' => date('c'), 'envoyes' => count($envoyes), 'rappels_licences' => $rappels], JSON_UNESCAPED_UNICODE);

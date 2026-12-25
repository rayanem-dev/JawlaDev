<?php
// Historique des versions d'une application, lu automatiquement sur son site (fichier nouveautes.json) et mis en cache une heure.
// Les entrées techniques ou internes (sécurité du serveur, administration…) sont remplacées par une phrase générale pour le public.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=300'); header('X-Content-Type-Options: nosniff');
const SOURCES = ['siraj' => 'https://siraj.jawladev.com/nouveautes.json', 'sijil' => 'https://sijil.jawladev.com/nouveautes.json', 'mahd' => 'https://mahd.jawladev.com/nouveautes.json', 'nadi' => 'https://nadi.jawladev.com/nouveautes.json', 'boutika' => 'https://boutika.jawladev.com/nouveautes.json', 'pompa' => 'https://pompa.jawladev.com/nouveautes.json', 'horeca' => 'https://horeca.jawladev.com/nouveautes.json', 'insaat' => 'https://insaat.jawladev.com/nouveautes.json', 'darsy' => 'https://darsy.jawladev.com/nouveautes.json', 'domino' => 'https://domino.jawladev.com/nouveautes.json', 'jana' => 'https://jana.jawladev.com/nouveautes.json'];   // liste fermée : aucune adresse saisie par l'utilisateur
$app = (string)($_GET['app'] ?? ''); if (!isset(SOURCES[$app])) { echo '{"ok":false}'; exit; }
// Dernières récitations ajoutées (liste publique du site, lue avec le jeton normal de la page, comme le ferait un navigateur)
if (($_GET['k'] ?? '') === 'albums') {
  $cc = store_read('nouveautes-albums-' . $app, []);
  if (!empty($cc['liste']) && (int)($cc['t'] ?? 0) > time() - 3600) { echo json_encode(['ok' => true, 'liste' => $cc['liste']], JSON_UNESCAPED_UNICODE); exit; }
  if (!limite('nouveautes-albums', 20, 600)) { echo json_encode(['ok' => !empty($cc['liste']), 'liste' => $cc['liste'] ?? []], JSON_UNESCAPED_UNICODE); exit; }
  $base = 'https://insaat.jawladev.com'; $ua = 'JawlaDev-Vitrine/1.0 (+https://jawladev.com/)'; $ck = [];
  $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_USERAGENT => $ua, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS];
  $c1 = curl_init($base . '/'); curl_setopt_array($c1, $o + [CURLOPT_HEADERFUNCTION => function ($ch, $l) use (&$ck) { if (stripos($l, 'set-cookie:') === 0 && preg_match('/^set-cookie:\s*([^=;\s]+)=([^;]*)/i', $l, $m)) $ck[$m[1]] = $m[2]; return strlen($l); }]);
  curl_exec($c1); curl_close($c1); $liste = [];
  if (!empty($ck['XSRF-TOKEN'])) {
    $c2 = curl_init($base . '/api/v1/albums?perPage=10&orderBy=created_at&orderDir=desc');
    curl_setopt_array($c2, $o + [CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-XSRF-TOKEN: ' . urldecode($ck['XSRF-TOKEN']), 'X-Requested-With: XMLHttpRequest', 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($ck), $ck)), 'Referer: ' . $base . '/']]);
    $r2 = curl_exec($c2); $code2 = (int)curl_getinfo($c2, CURLINFO_HTTP_CODE); curl_close($c2);
    $j2 = $code2 === 200 ? json_decode((string)$r2, true) : null;
    foreach ((array)($j2['pagination']['data'] ?? []) as $x) if (is_array($x) && !empty($x['name'])) $liste[] = ['id' => (int)($x['id'] ?? 0), 'nom' => mb_substr(trim((string)$x['name']), 0, 160), 'date' => substr((string)($x['created_at'] ?? ''), 0, 10)];
  }
  if ($liste) { store_update('nouveautes-albums-' . $app, fn($o2) => ['t' => time(), 'liste' => $liste], []); echo json_encode(['ok' => true, 'liste' => $liste], JSON_UNESCAPED_UNICODE); }
  else echo json_encode(['ok' => !empty($cc['liste']), 'liste' => $cc['liste'] ?? []], JSON_UNESCAPED_UNICODE);
  exit;
}
$cache = store_read('nouveautes-' . $app, []);
if (!empty($cache['versions']) && (int)($cache['t'] ?? 0) > time() - 3600) { echo json_encode(['ok' => true, 'versions' => $cache['versions']], JSON_UNESCAPED_UNICODE); exit; }
if (!limite('nouveautes', 30, 600)) { echo json_encode(['ok' => !empty($cache['versions']), 'versions' => $cache['versions'] ?? []], JSON_UNESCAPED_UNICODE); exit; }

$technique = '/(politique de s[ée]curit|s[ée]curit[ée] du serveur|administration|CSP|security polic|server security|admin(istration)? (area|panel)|الأمان في الخادم|سياسة الأمان|لوحة الإدارة|الإدارة)/iu';
$general = ['fr' => 'Améliorations de fiabilité et de traductions.', 'en' => 'Reliability and translation improvements.', 'ar' => 'تحسينات في الموثوقية والترجمة.'];
$c = curl_init(SOURCES[$app]);
curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 2, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'JawlaDev-Vitrine/1.0 (+https://jawladev.com/)']);
$r = curl_exec($c); $code = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
$j = $code === 200 ? json_decode((string)$r, true) : null; $out = [];
foreach ((array)($j['versions'] ?? []) as $v) {
  if (!is_array($v) || !preg_match('/^\d+(\.\d+){1,3}$/', (string)($v['version'] ?? ''))) continue;
  $notes = [];
  foreach (['fr', 'en', 'ar'] as $l) {
    $items = array_values(array_filter(array_map(fn($x) => trim((string)$x), (array)($v[$l] ?? [])), fn($x) => $x !== '' && !preg_match($technique, $x)));
    $t = $items ? implode(' ; ', $items) : '';
    if (mb_strlen($t) > 400) { $t = mb_substr($t, 0, 400); $c = max(mb_strrpos($t, ' ; ') ?: 0, mb_strrpos($t, '. ') ?: 0, mb_strrpos($t, ' ') ?: 0); $t = rtrim(mb_substr($t, 0, $c > 150 ? $c : 400), " ;,.") . '…'; }
    $notes[$l] = $t !== '' ? $t : $general[$l];
  }
  $out[] = ['version' => (string)$v['version'], 'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($v['date'] ?? '')) ? $v['date'] : '', 'notes' => $notes];
}
if ($out) { $out = array_slice($out, 0, 40); store_update('nouveautes-' . $app, fn($o) => ['t' => time(), 'versions' => $out], []); echo json_encode(['ok' => true, 'versions' => $out], JSON_UNESCAPED_UNICODE); }
else echo json_encode(['ok' => !empty($cache['versions']), 'versions' => $cache['versions'] ?? []], JSON_UNESCAPED_UNICODE);

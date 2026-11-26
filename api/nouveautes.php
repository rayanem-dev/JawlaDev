<?php
// Historique des versions d'une application, lu automatiquement sur son site (fichier nouveautes.json) et mis en cache une heure.
// Les entrées techniques ou internes (sécurité du serveur, administration…) sont remplacées par une phrase générale pour le public.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=300'); header('X-Content-Type-Options: nosniff');
const SOURCES = ['insaat' => 'https://insaat.jawladev.com/nouveautes.json'];   // liste fermée : aucune adresse saisie par l'utilisateur
$app = (string)($_GET['app'] ?? ''); if (!isset(SOURCES[$app])) { echo '{"ok":false}'; exit; }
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
    $notes[$l] = $items ? mb_substr(implode(' ; ', $items), 0, 400) : $general[$l];
  }
  $out[] = ['version' => (string)$v['version'], 'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($v['date'] ?? '')) ? $v['date'] : '', 'notes' => $notes];
}
if ($out) { $out = array_slice($out, 0, 40); store_update('nouveautes-' . $app, fn($o) => ['t' => time(), 'versions' => $out], []); echo json_encode(['ok' => true, 'versions' => $out], JSON_UNESCAPED_UNICODE); }
else echo json_encode(['ok' => !empty($cache['versions']), 'versions' => $cache['versions'] ?? []], JSON_UNESCAPED_UNICODE);

<?php
// Statistiques publiques d'Insaat (récitants, sourates, espace) pour la page « Soutenir » de la vitrine.
// Le site d'Insaat n'autorise la lecture de ces chiffres qu'avec son propre jeton de page (protection CSRF) :
// on le demande côté serveur avec le jeton normal de la page (sans se faire passer pour un navigateur), puis on garde le résultat une heure (_data/insaat-stats.json).
declare(strict_types=1);
require __DIR__ . '/_lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600');
header('X-Content-Type-Options: nosniff');
const INSAAT = 'https://insaat.jawladev.com';
$cache = store_read('insaat-stats', []);
if (!empty($cache['stats']) && (int)($cache['t'] ?? 0) > time() - 3600) { echo json_encode(['ok' => true, 'stats' => $cache['stats']]); exit; }
if (!limite('insaatstats', 20, 600)) { echo json_encode(['ok' => !empty($cache['stats']), 'stats' => $cache['stats'] ?? null]); exit; }

function insaat_stats(): ?array {
  if (!function_exists('curl_init')) return null;
  $ua = 'JawlaDev-Vitrine/1.0 (+https://jawladev.com/)'; $cookies = [];
  $base = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_USERAGENT => $ua, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS];
  $c = curl_init(INSAAT . '/');
  curl_setopt_array($c, $base + [CURLOPT_HEADERFUNCTION => function ($ch, $l) use (&$cookies) {
    if (stripos($l, 'set-cookie:') === 0 && preg_match('/^set-cookie:\s*([^=;\s]+)=([^;]*)/i', $l, $m)) $cookies[$m[1]] = $m[2];
    return strlen($l); }]);
  curl_exec($c); curl_close($c);
  if (empty($cookies['XSRF-TOKEN'])) return null;
  $cookie = implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($cookies), $cookies));
  $c = curl_init(INSAAT . '/api/v1/site-stats');
  curl_setopt_array($c, $base + [CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-XSRF-TOKEN: ' . urldecode($cookies['XSRF-TOKEN']), 'X-Requested-With: XMLHttpRequest', 'Cookie: ' . $cookie, 'Referer: ' . INSAAT . '/soutenir']]);
  $r = curl_exec($c); $code = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
  $j = $code === 200 ? json_decode((string)$r, true) : null;
  $s = is_array($j) ? ($j['stats'] ?? null) : null;
  return is_array($s) ? ['artists' => (int)($s['artists'] ?? 0), 'tracks' => (int)($s['tracks'] ?? 0), 'bytes' => (float)($s['bytes'] ?? 0)] : null;
}
$s = insaat_stats();
if ($s) { store_update('insaat-stats', fn($o) => ['t' => time(), 'stats' => $s], []); echo json_encode(['ok' => true, 'stats' => $s]); }
else echo json_encode(['ok' => !empty($cache['stats']), 'stats' => $cache['stats'] ?? null]);

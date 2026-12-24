<?php
// Console centrale : lecture des clients et licences de chaque application, via leur API d'administration signée (contrat : docs/API-ADMIN-APPS.md).
// L'application reste la source de vérité ; la vitrine ne fait que lire (étape 1 : lecture seule, aucune écriture dans une application).
declare(strict_types=1);
const AP_APPS = ['sijil' => 'Sijil', 'siraj' => 'Siraj', 'boutika' => 'Boutika', 'pompa' => 'Pompa', 'horeca' => 'Tamwin', 'mahd' => 'Mahd', 'nadi' => 'Nadi', 'sila' => 'Sila', 'lamsa' => 'Lamsa', 'madar' => 'Madar', 'jard' => 'Jard'];   // Insaat (gratuite, sans compte), Darsy+ (comptes de familles) et Domino ne sont pas concernées
const AP_STATUTS = ['actif', 'essai', 'grace', 'lecture_seule', 'suspendu', 'expire', 'archive'];
const AP_TYPES = ['essai', 'mensuel', 'annuel', 'gratuit', 'autre'];

function ap_cle_chiffrement(): string { $k = cle_liens(); if ($k === '') throw new RuntimeException('Panneau non configuré (secret manquant).'); return hash('sha256', 'ap|' . $k, true); }
function ap_chiffre(string $p): string { $iv = random_bytes(12); $tag = ''; $c = openssl_encrypt($p, 'aes-256-gcm', ap_cle_chiffrement(), OPENSSL_RAW_DATA, $iv, $tag); return base64_encode($iv . $tag . $c); }
function ap_dechiffre(string $s): string {
  $b = base64_decode($s, true); if ($b === false || strlen($b) < 29) return '';
  $r = openssl_decrypt(substr($b, 28), 'aes-256-gcm', ap_cle_chiffrement(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
  return $r === false ? '' : $r;
}
function ap_secret(string $app): string { $c = store_read('appscles', []); return is_array($c) && isset($c[$app]) ? ap_dechiffre((string)$c[$app]) : ''; }
function ap_conf_etat(): array { $c = store_read('appscles', []); $o = []; foreach (AP_APPS as $id => $_) $o[$id] = is_array($c) && !empty($c[$id]); return $o; }
function ap_cle_enregistre(string $app, string $secret): void {
  if (!isset(AP_APPS[$app])) throw new RuntimeException('Application inconnue.');
  store_update('appscles', function ($c) use ($app, $secret) { $c = is_array($c) ? $c : []; if ($secret === '') unset($c[$app]); else $c[$app] = ap_chiffre($secret); return $c; }, []);
  store_update('appscache', function ($c) use ($app) { $c = is_array($c) ? $c : []; unset($c[$app]); return $c; }, []);
}
function ap_journal(string $act, string $app): void { jr_log($act, $app); }

// Signature : HMAC-SHA256(secret, METHODE \n chemin \n heure \n nonce \n sha256(corps)), en hexadécimal.
function ap_signe(string $secret, string $m, string $chemin, int $t, string $nonce, string $corps = ''): string {
  return hash_hmac('sha256', $m . "\n" . $chemin . "\n" . $t . "\n" . $nonce . "\n" . hash('sha256', $corps), $secret);
}
function ap_url(string $app, string $chemin): string {
  $base = getenv('JD_APPS_BASE') ?: 'https://{app}.jawladev.com';   // JD_APPS_BASE : serveur d'essai
  return rtrim(str_replace('{app}', $app, $base), '/') . $chemin;
}
function ap_appel(string $app, string $chemin, ?array $corps = null, string $idem = '', int $delai = 12): array {
  $secret = ap_secret($app);
  if ($secret === '') return ['ok' => false, 'err' => 'non_configure'];
  if (!function_exists('curl_init')) return ['ok' => false, 'err' => 'curl'];
  $t = time(); $nonce = bin2hex(random_bytes(12)); $url = ap_url($app, $chemin); $path = (string)parse_url($url, PHP_URL_PATH);
  $m = $corps === null ? 'GET' : 'POST'; $body = $corps === null ? '' : json_encode($corps, JSON_UNESCAPED_UNICODE);
  $h = ['Accept: application/json', 'X-JD-Time: ' . $t, 'X-JD-Nonce: ' . $nonce, 'X-JD-Sig: ' . ap_signe($secret, $m, $path, $t, $nonce, $body)];
  if ($corps !== null) { $h[] = 'Content-Type: application/json'; $h[] = 'X-JD-Idem: ' . $idem; }
  $c = curl_init($url);
  $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $delai, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_FOLLOWLOCATION => false, CURLOPT_MAXFILESIZE => 3000000,
    CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'JawlaDev-Console/1.0', CURLOPT_HTTPHEADER => $h];
  if ($corps !== null) { $o[CURLOPT_POST] = true; $o[CURLOPT_POSTFIELDS] = $body; }
  curl_setopt_array($c, $o);
  $r = curl_exec($c); $code = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
  if ($r === false || $code === 0) return ['ok' => false, 'err' => 'injoignable'];
  if ($corps !== null && in_array($code, [400, 404, 409, 422], true)) { $j = json_decode((string)$r, true); return ['ok' => false, 'err' => is_array($j) && isset($j['err']) ? mb_substr(preg_replace('/[^\w.-]/u', '', (string)$j['err']), 0, 40) : 'http_' . $code]; }
  if ($code === 401 || $code === 403) return ['ok' => false, 'err' => 'refuse'];
  if ($code === 404) return ['ok' => false, 'err' => 'absent'];
  if ($code !== 200) return ['ok' => false, 'err' => 'http_' . $code];
  $j = json_decode((string)$r, true);
  return is_array($j) ? ['ok' => true, 'data' => $j] : ['ok' => false, 'err' => 'format'];
}
// Normalisation stricte : on ne garde que les champs du contrat, tronqués et validés (une application ne peut rien injecter d'autre dans le panneau).
function ap_normalise(string $app, array $j): array {
  $d = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$v) ? substr((string)$v, 0, 10) : '';
  $txt = fn($v, $n) => mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)$v)), 0, $n);
  $n = fn($v) => is_numeric($v) ? max(0, (int)$v) : null;
  $cl = [];
  foreach (array_slice(is_array($j['clients'] ?? null) ? $j['clients'] : [], 0, 2000) as $x) {
    if (!is_array($x)) continue; $l = is_array($x['licence'] ?? null) ? $x['licence'] : [];
    $cl[] = ['id' => $txt($x['id'] ?? '', 60), 'nom' => $txt($x['nom'] ?? '', 120), 'email' => $txt($x['contact_email'] ?? '', 120),
      'type' => in_array($l['type'] ?? '', AP_TYPES, true) ? $l['type'] : 'autre', 'statut' => in_array($l['statut'] ?? '', AP_STATUTS, true) ? $l['statut'] : 'inconnu',
      'debut' => $d($l['debut'] ?? ''), 'fin' => $d($l['fin'] ?? ''), 'utilisateurs' => $n($x['utilisateurs'] ?? null), 'limite' => $n($x['limite_utilisateurs'] ?? null),
      'modules' => array_slice(array_map(fn($m) => $txt($m, 30), is_array($x['modules'] ?? null) ? $x['modules'] : []), 0, 20), 'cree' => $d($x['cree'] ?? ''), 'connexion' => $d($x['derniere_connexion'] ?? '')];
  }
  // Comptes personnels (Sijil Solo) : chiffres seulement, facultatif ; ce ne sont pas des clients.
  $so = is_array($j['solo'] ?? null) ? ['comptes' => $n($j['solo']['comptes'] ?? null), 'actifs_30_jours' => $n($j['solo']['actifs_30_jours'] ?? null), 'plafond' => $n($j['solo']['plafond'] ?? null)] : null;
  return ['version' => $txt($j['version'] ?? '', 30), 'clients' => $cl] + ($so && $so['comptes'] !== null ? ['solo' => $so] : []);
}
// État de toutes les applications (cache 5 minutes ; $forcer = actualiser une application ou toutes).
function ap_etat(string $forcer = ''): array {
  $cache = store_read('appscache', []); $cache = is_array($cache) ? $cache : []; $conf = ap_conf_etat(); $out = []; $now = time();
  foreach (AP_APPS as $id => $nom) {
    if (!$conf[$id]) { $out[$id] = ['conf' => false, 'ok' => false, 'err' => 'non_configure']; continue; }
    $c = $cache[$id] ?? null;
    if ($c && ($forcer === '' || $forcer !== 'all' && $forcer !== $id) && $now - (int)($c['t'] ?? 0) < 300) { $out[$id] = ['conf' => true] + $c['r'] + ['maj' => (int)$c['t']]; continue; }
    $r = ap_appel($id, '/jawla-admin/v1/clients');
    $res = $r['ok'] ? ['ok' => true] + ap_normalise($id, $r['data']) : ['ok' => false, 'err' => $r['err']];
    $cache[$id] = ['t' => $now, 'r' => $res]; $out[$id] = ['conf' => true] + $res + ['maj' => $now];
  }
  store_update('appscache', fn() => $cache, []);
  return $out;
}

// Action d'écriture (contrat v2) : une seule à la fois, validée ici avant l'envoi ; l'application reste maîtresse du résultat.
function ap_action(string $app, array $d): array {
  $t = (string)($d['type'] ?? ''); $c = [];
  $date = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) ? (string)$v : null;
  $id = preg_replace('/[^\w.\-]/', '', (string)($d['id'] ?? ''));
  if ($t === 'evaluation') {
    $nom = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)($d['nom'] ?? ''))); $em = trim((string)($d['email'] ?? '')); $j = (int)($d['jours'] ?? 0);
    if ($nom === '' || mb_strlen($nom) > 120 || !filter_var($em, FILTER_VALIDATE_EMAIL) || $j < 1 || $j > 60) return ['ok' => false, 'err' => 'valeurs'];
    $chemin = '/jawla-admin/v1/evaluation'; $c = ['nom' => $nom, 'contact_email' => $em, 'jours' => $j];
  } else {
    if ($id === '') return ['ok' => false, 'err' => 'valeurs'];
    $chemin = '/jawla-admin/v1/licence'; $c = ['id' => $id, 'action' => $t];
    if ($t === 'prolonger') { $j = (int)($d['jours'] ?? 0); if ($j < 1 || $j > 400) return ['ok' => false, 'err' => 'valeurs']; $c['jours'] = $j; }
    elseif ($t === 'fin') { $x = $date($d['date'] ?? ''); if (!$x) return ['ok' => false, 'err' => 'valeurs']; $c['date'] = $x; }
    elseif ($t === 'convertir') { $ty = (string)($d['licence'] ?? ''); $x = $date($d['fin'] ?? ''); $l = (int)($d['limite'] ?? 0);
      if (!in_array($ty, ['mensuel', 'annuel'], true) || !$x) return ['ok' => false, 'err' => 'valeurs']; $c += ['type' => $ty, 'fin' => $x]; if ($l > 0) $c['limite_utilisateurs'] = $l; }
    elseif (!in_array($t, ['suspendre', 'reactiver'], true)) return ['ok' => false, 'err' => 'valeurs'];
  }
  $idem = preg_match('/^[0-9a-f]{16,64}$/', (string)($d['idem'] ?? '')) ? (string)$d['idem'] : bin2hex(random_bytes(12));
  $r = ap_appel($app, $chemin, $c, $idem);
  if (!$r['ok']) return $r;
  store_update('appscache', function ($x) use ($app) { $x = is_array($x) ? $x : []; unset($x[$app]); return $x; }, []);
  return ['ok' => true];
}

// Après une action réussie : la fiche du prospect (même e-mail) suit l'état du client dans l'application, et ses relances s'arrêtent.
function ap_lie_prospect(string $app, string $type, string $email, array $d): void {
  $nom = AP_APPS[$app] ?? $app;
  $txt = ['evaluation' => 'Évaluation accordée dans ' . $nom . ' (' . (int)($d['jours'] ?? 0) . ' jours)', 'prolonger' => 'Licence ' . $nom . ' prolongée de ' . (int)($d['jours'] ?? 0) . ' jours', 'convertir' => 'Licence ' . $nom . ' activée (' . preg_replace('/[^a-z]/', '', (string)($d['licence'] ?? '')) . ' jusqu\'au ' . preg_replace('/[^0-9\-]/', '', (string)($d['fin'] ?? '')) . ')',
    'suspendre' => 'Accès ' . $nom . ' suspendu', 'reactiver' => 'Accès ' . $nom . ' réactivé', 'fin' => 'Fin de licence ' . $nom . ' modifiée'][$type] ?? '';
  if ($txt === '') return;
  store_update('prospects', function ($l) use ($email, $type, $txt, $app) {
    foreach ($l as &$x) if (strcasecmp((string)($x['email'] ?? ''), $email) === 0) {
      $x['historique'][] = ['d' => date('c'), 'type' => 'app', 'txt' => $txt]; $x['maj'] = date('c');
      if ($type === 'evaluation' && in_array($x['statut'] ?? '', ['nouveau', 'contacte'], true)) $x['statut'] = 'demo';
      if ($type === 'convertir') $x['statut'] = 'client';
      if (in_array($type, ['evaluation', 'convertir'], true) && is_array($x['seq'] ?? null)) $x['seq']['stop'] = true;
      if ($x['app'] === '') $x['app'] = $app;
    }
    return $l;
  }, []);
}

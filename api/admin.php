<?php
// API du panneau d'administration (accès par mot de passe). Réponses JSON ; chaque écriture exige le jeton CSRF.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_backup.php';
require __DIR__ . '/_pack.php';
require __DIR__ . '/_social.php';
require __DIR__ . '/_series.php';
require __DIR__ . '/_commerce.php';
require __DIR__ . '/_paiements.php';
require __DIR__ . '/_apps.php';
require __DIR__ . '/_securite.php';
require __DIR__ . '/_kit.php';
require __DIR__ . '/_kitsync.php';
require __DIR__ . '/_sauv.php';
header('X-Robots-Tag: noindex, nofollow');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('jdadm');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();
if (!same_origin()) json_out(['ok' => false, 'err' => 'origine'], 403);
$secret = is_file(__DIR__ . '/_secret.php') ? (require __DIR__ . '/_secret.php') : [];
$hash = is_array($secret) ? (string)($secret['hash'] ?? '') : '';
$d = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? body_json() : [];
$a = (string)($_GET['a'] ?? '');

if ($a === 'login') {
  if ($hash === '') json_out(['ok' => false, 'err' => 'non_configure'], 503);
  // Seuls les échecs comptent : 8 mots de passe faux en 15 minutes bloquent l'adresse.
  $bloque = store_read('limites', []); $now = time(); $essais = 0;
  foreach (($bloque['echec|' . client_ip()] ?? []) as $t) if ($t > $now - 900) $essais++;
  if ($essais >= 8) json_out(['ok' => false, 'err' => 'limite'], 429);
  usleep(400000);
  if (!password_verify((string)($d['pw'] ?? ''), $hash)) {
    store_update('limites', function ($t) use ($now) { $k = 'echec|' . client_ip(); $t[$k] = array_values(array_filter($t[$k] ?? [], fn($x) => $x > $now - 900)); $t[$k][] = $now; return $t; }, []);
    jr_log('echec_mot_de_passe');
    json_out(['ok' => false, 'err' => 'mdp'], 401);
  }
  if (tp_actif()) { session_regenerate_id(true); $_SESSION['pw'] = time(); jr_log('mot_de_passe_ok', 'code requis'); json_out(['ok' => true, 'etape2' => true]); }
  session_regenerate_id(true);
  $_SESSION['ok'] = time(); $_SESSION['csrf'] = bin2hex(random_bytes(16));
  jr_log('connexion');
  json_out(['ok' => true, 'csrf' => $_SESSION['csrf']]);
}
if ($a === 'login2') {   // 2e étape : code de l'application d'authentification (ou code de secours)
  if (empty($_SESSION['pw']) || time() - (int)$_SESSION['pw'] > 300 || !tp_actif()) json_out(['ok' => false, 'err' => 'expire'], 401);
  $bloque = store_read('limites', []); $now = time(); $essais = 0;
  foreach (($bloque['echec|' . client_ip()] ?? []) as $t) if ($t > $now - 900) $essais++;
  if ($essais >= 8) json_out(['ok' => false, 'err' => 'limite'], 429);
  usleep(400000);
  if (!tp_connexion((string)($d['code'] ?? ''))) {
    store_update('limites', function ($t) use ($now) { $k = 'echec|' . client_ip(); $t[$k] = array_values(array_filter($t[$k] ?? [], fn($x) => $x > $now - 900)); $t[$k][] = $now; return $t; }, []);
    jr_log('echec_code_2fa'); json_out(['ok' => false, 'err' => 'code'], 401);
  }
  unset($_SESSION['pw']); session_regenerate_id(true);
  $_SESSION['ok'] = time(); $_SESSION['csrf'] = bin2hex(random_bytes(16));
  jr_log('connexion', '2fa'); json_out(['ok' => true, 'csrf' => $_SESSION['csrf']]);
}
$connecte = !empty($_SESSION['ok']) && time() - (int)$_SESSION['ok'] < 8 * 3600;
if ($a === 'session') json_out(['ok' => true, 'connecte' => $connecte, 'csrf' => $connecte ? $_SESSION['csrf'] : null, 'configure' => $hash !== '']);
if (!$connecte) json_out(['ok' => false, 'err' => 'auth'], 401);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !hash_equals($_SESSION['csrf'], (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) json_out(['ok' => false, 'err' => 'csrf'], 403);

if (in_array($a, ['logout', 'bk_save', 'bk_run', 'bk_delete', 'bk_restore', 'bk_download', 'pack_envoyer', 'soc_compte', 'soc_reseau', 'post_publish', 'devis_envoyer', 'devis_delete', 'lic_save', 'lic_delete', 'pay_save', 'pay_void', 'pay_send', 'doc_link', 'kit_sync', 'kit_token', 'form_save', 'prospect_delete', 'envoyer', 'kit_envoyer', 'sv_conf', 'sv_run', 'sv_lien', 'sv_restore'], true))
  jr_log($a, (string)($d['app'] ?? $d['id'] ?? $d['site'] ?? ''));
if ($a !== 'logout') session_write_close();   // libère le verrou de session : les contrôles lents n'empêchent pas les autres actions
switch ($a) {
  case 'logout': session_destroy(); json_out(['ok' => true]);

  case 'etat':   // suivi des applications, kits, tâches, publications
    json_out(['ok' => true, 'suivi' => store_read('suivi', new stdClass), 'prospects' => store_read('prospects', []), 'sauv' => sv_alertes()]);

  case 'suivi_save':
    $s = $d['suivi'] ?? null;
    if (!is_array($s) || strlen(json_encode($s)) > 600000) json_out(['ok' => false, 'err' => 'taille'], 413);
    store_update('suivi', fn($x) => $s, new stdClass);
    json_out(['ok' => true]);

  case 'bk_get':
    $c = bk_conf(); $sites = [];
    foreach (SITES_BK as $id => $nom) { $x = bk_site($id); $sites[$id] = ['nom' => $nom, 'dossier' => $x['dossier'], 'fichiers' => $x['fichiers'],
      'db' => ['host' => $x['db']['host'], 'name' => $x['db']['name'], 'user' => $x['db']['user'], 'has_pass' => $x['db']['pass'] !== '']]; }
    $host = preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'jawladev.com');
    json_out(['ok' => true, 'keep' => $c['keep'], 'sites' => $sites, 'liste' => bk_liste(), 'serveur' => ['dehors' => bk_dehors(), 'dossier' => bk_dir(), 'zip' => class_exists('ZipArchive'), 'openssl' => function_exists('openssl_encrypt'), 'mysql' => extension_loaded('pdo_mysql'), 'libre' => (int)@disk_free_space(bk_dir())],
      'cron' => ['url' => ($https ? 'https' : 'http') . '://' . $host . '/api/backup-cron.php?t=' . bk_jeton_cron() . '&site=all']]);

  case 'bk_save':
    $in = $d['sites'] ?? []; if (!is_array($in)) json_out(['ok' => false], 422);
    try {
      $cur = bk_conf(); $new = ['keep' => max(1, min(60, (int)($d['keep'] ?? 7))), 'sites' => []];
      foreach (SITES_BK as $id => $_) {
        $x = is_array($in[$id] ?? null) ? $in[$id] : []; $old = $cur['sites'][$id] ?? [];
        $dos = trim((string)($x['dossier'] ?? '')); if ($dos !== '') $dos = bk_dossier_ok($dos);
        $db = is_array($x['db'] ?? null) ? $x['db'] : []; $pw = (string)($db['pass'] ?? '');
        $new['sites'][$id] = ['dossier' => $dos, 'fichiers' => !empty($x['fichiers']),
          'db' => ['host' => une_ligne((string)($db['host'] ?? ''), 120), 'name' => une_ligne((string)($db['name'] ?? ''), 80), 'user' => une_ligne((string)($db['user'] ?? ''), 80),
                   'pass' => $pw !== '' ? bk_chiffre($pw) : (string)($old['db']['pass'] ?? '')]];
      }
      store_update('backupconf', fn($o) => $new, []);
      json_out(['ok' => true]);
    } catch (Throwable $e) { json_out(['ok' => false, 'err' => $e->getMessage()], 422); }

  case 'bk_detect':   // propose les dossiers possibles et lit les accès à la base du site
    $id = (string)($d['id'] ?? ''); if (!isset(SITES_BK[$id])) json_out(['ok' => false], 422);
    $out = ['ok' => true, 'candidats' => bk_candidats($id), 'compte' => bk_dossiers_compte(), 'home' => bk_home(), 'db' => null];
    try {
      $dos = trim((string)($d['dossier'] ?? '')) ?: bk_site($id)['dossier'];
      if ($dos !== '') { $dos = bk_dossier_ok($dos); $f = bk_detecte_db($dos);
        if ($f && !empty($d['appliquer'])) {   // enregistré côté serveur : le mot de passe ne revient jamais au navigateur
          $c = bk_conf(); $c['sites'][$id]['dossier'] = $dos; $c['sites'][$id]['db'] = ['host' => $f['host'], 'name' => $f['name'], 'user' => $f['user'], 'pass' => $f['pass'] !== '' ? bk_chiffre($f['pass']) : ''];
          store_update('backupconf', fn($o) => $c, []);
        }
        $out['db'] = $f ? ['host' => $f['host'], 'name' => $f['name'], 'user' => $f['user']] : null; }
    } catch (Throwable $e) { $out['erreur'] = $e->getMessage(); }
    json_out($out);

  case 'bk_run':
    $id = (string)($d['id'] ?? ''); $what = (string)($d['what'] ?? 'both');
    if (!isset(SITES_BK[$id]) || !in_array($what, ['code', 'db', 'both'], true)) json_out(['ok' => false], 422);
    if (!limite('bkrun', 60, 3600)) json_out(['ok' => false, 'err' => 'limite'], 429);
    $r = ['code' => null, 'db' => null, 'erreurs' => []];
    if ($what !== 'db') { try { $r['code'] = bk_zip($id); } catch (Throwable $e) { $r['erreurs'][] = 'Code : ' . $e->getMessage(); } }
    if ($what !== 'code') { try { $r['db'] = bk_dump($id); } catch (Throwable $e) { $r['erreurs'][] = 'Base : ' . $e->getMessage(); } }
    bk_nettoie($id);
    json_out(['ok' => !$r['erreurs'], 'r' => $r, 'liste' => bk_liste()]);

  case 'bk_delete':
    $n = (string)($d['nom'] ?? ''); if (!preg_match(BK_RE, $n) || !is_file(bk_dir() . '/' . $n)) json_out(['ok' => false], 404);
    @unlink(bk_dir() . '/' . $n); json_out(['ok' => true, 'liste' => bk_liste()]);

  case 'bk_restore':
    if (empty($d['confirme'])) json_out(['ok' => false, 'err' => 'confirmation'], 422);
    try { $r = bk_restaure((string)($d['nom'] ?? '')); json_out(['ok' => true, 'r' => $r, 'liste' => bk_liste()]); }
    catch (Throwable $e) { json_out(['ok' => false, 'err' => $e->getMessage()], 422); }

  case 'bk_download':   // GET : le cookie de session (SameSite=Strict) fait foi
    $n = (string)($_GET['nom'] ?? ''); $f = bk_dir() . '/' . $n;
    if (!preg_match(BK_RE, $n) || !is_file($f)) { http_response_code(404); exit; }
    header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $n . '"');
    header('Content-Length: ' . filesize($f)); header('Cache-Control: private, no-store'); header('X-Content-Type-Options: nosniff');
    readfile($f); exit;

  case 'pack_apercu':   // aperçu de l'e-mail (pack ou relance) sans rien envoyer
    $prod = (string)($d['prod'] ?? ''); $type = (string)($d['type'] ?? 'pack');
    if (!pk_ok($prod) || !in_array($type, ['pack', 'r1', 'r2', 'r3'], true)) json_out(['ok' => false], 422);
    [$sj, $html] = pk_construit($prod, pk_lang((string)($d['lang'] ?? 'fr')), $type, ['id' => str_repeat('0', 12), 'nom' => une_ligne((string)($d['nom'] ?? 'Madame, Monsieur'), 60)]);
    $html = preg_replace('#<img src="[^"]*t\.php\?k=o[^>]*>#', '', $html) ?? $html;
    json_out(['ok' => true, 'sujet' => $sj, 'html' => $html, 'docs' => pk_catalogue()[$prod]['docs'][pk_lang((string)($d['lang'] ?? 'fr'))]]);

  case 'pack_envoyer':
    $prod = (string)($d['prod'] ?? ''); $id = (string)($d['id'] ?? ''); $lg = pk_lang((string)($d['lang'] ?? 'fr'));
    if (!pk_ok($prod)) json_out(['ok' => false], 422);
    if (!limite('packenv', 40, 3600)) json_out(['ok' => false, 'err' => 'limite'], 429);
    $cible = null; foreach (store_read('prospects', []) as $x) if ($x['id'] === $id) $cible = $x;
    if (!$cible) json_out(['ok' => false, 'err' => 'introuvable'], 404);
    [$ok, $err] = pk_envoyer($cible, $prod, $lg, 'pack');
    json_out(['ok' => $ok, 'err' => $err ?: null, 'prospects' => store_read('prospects', [])]);

  case 'seq_get':
    $h = preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'jawladev.com');
    json_out(['ok' => true, 'conf' => pk_conf(), 'cron' => ($https ? 'https' : 'http') . '://' . $h . '/api/sequences-cron.php?t=' . hash_hmac('sha256', 'seq-cron', cle_liens()),
      'catalogue' => array_map(fn($p) => ['nom' => $p['nom'], 'gratuit' => $p['gratuit'], 'docs' => $p['docs']], pk_catalogue())]);

  case 'seq_save':
    $in = $d['conf'] ?? null; if (!is_array($in)) json_out(['ok' => false], 422);
    $out = ['seq' => []];
    foreach (array_keys(pk_catalogue()) as $id) { $x = is_array($in[$id] ?? null) ? $in[$id] : [];
      $out['seq'][$id] = ['actif' => ($x['actif'] ?? true) !== false, 'pack_auto' => ($x['pack_auto'] ?? true) !== false, 'delais' => array_map(fn($n) => max(1, min(60, (int)$n)), array_slice((array)($x['delais'] ?? [3, 7, 14]), 0, 3))]; }
    store_update('commerce', fn($o) => $out, []);
    json_out(['ok' => true, 'conf' => pk_conf()]);

  case 'seq_etat':   // arrêter ou (re)lancer les relances d'un prospect
    $id = (string)($d['id'] ?? ''); $act = (string)($d['act'] ?? ''); $prod = (string)($d['prod'] ?? '');
    if (!in_array($act, ['stop', 'start'], true) || ($act === 'start' && !pk_ok($prod))) json_out(['ok' => false], 422);
    store_update('prospects', function ($l) use ($id, $act, $prod) {
      foreach ($l as &$x) if ($x['id'] === $id) {
        if ($act === 'stop') { if (is_array($x['seq'] ?? null)) $x['seq']['stop'] = true; $x['historique'][] = ['d' => date('c'), 'type' => 'note', 'txt' => 'Relances automatiques arrêtées']; }
        else { $x['seq'] = ['prod' => $prod, 'step' => 0, 'debut' => time(), 'stop' => false, 'fin' => false]; $x['optout'] = false; $x['historique'][] = ['d' => date('c'), 'type' => 'note', 'txt' => 'Relances automatiques lancées (' . $prod . ')']; }
        $x['maj'] = date('c');
      }
      return $l;
    }, []);
    json_out(['ok' => true, 'prospects' => store_read('prospects', [])]);

  case 'serie_get':
    $o = []; foreach (SER_PRODUITS as $pr) { $o[$pr] = ['conf' => ser_conf($pr), 'items' => ser_items($pr)]; }
    json_out(['ok' => true, 'series' => $o]);

  case 'serie_save':
    $pr = (string)($d['prod'] ?? ''); if (!in_array($pr, SER_PRODUITS, true)) json_out(['ok' => false], 422);
    $in = is_array($d['conf'] ?? null) ? $d['conf'] : []; $cfg = ser_conf_brute(); $cur = ser_conf($pr);
    $textes = []; foreach ((array)($in['textes'] ?? []) as $fid => $ls) if (preg_match('/^f\d{1,2}$/', (string)$fid) && is_array($ls)) foreach (['fr', 'en', 'ar'] as $l) if (isset($ls[$l]) && trim((string)$ls[$l]) !== '') $textes[$fid][$l] = propre((string)$ls[$l], 1500);
    $cfg[$pr] = ['actif' => !empty($in['actif']), 'mode' => ($in['mode'] ?? 'auto') === 'manuel' ? 'manuel' : 'auto', 'every' => max(1, min(60, (int)($in['every'] ?? 3))),
      'heure' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($in['heure'] ?? '')) ? $in['heure'] : '10:00', 'langue' => in_array($in['langue'] ?? '', ['fr', 'en', 'ar'], true) ? $in['langue'] : 'fr',
      'cibles' => array_values(array_intersect(SOC_RESEAUX, (array)($in['cibles'] ?? ['telegram']))), 'pos' => isset($in['pos']) ? max(0, (int)$in['pos']) : $cur['pos'],
      'off' => array_values(array_filter((array)($in['off'] ?? []), fn($i) => preg_match('/^f\d{1,2}$/', (string)$i))), 'textes' => $textes,
      'ordre' => array_values(array_filter((array)($in['ordre'] ?? []), fn($i) => preg_match('/^f\d{1,2}$/', (string)$i)))];
    store_update('series', fn($o) => $cfg, []);
    json_out(['ok' => true, 'series' => [$pr => ['conf' => ser_conf($pr), 'items' => ser_items($pr)]]]);

  case 'serie_planifier':
    $pr = (string)($d['prod'] ?? ''); $n = max(1, min(30, (int)($d['n'] ?? 4)));
    if (!in_array($pr, SER_PRODUITS, true)) json_out(['ok' => false], 422);
    $k = ser_planifier($pr, $n); json_out(['ok' => $k > 0, 'crees' => $k, 'posts' => soc_posts(), 'series' => [$pr => ['conf' => ser_conf($pr), 'items' => ser_items($pr)]]]);

  case 'soc_get':
    $h = preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'jawladev.com'); $t = tg_conf();
    $imgs = [];
    foreach (SER_PRODUITS as $pr) {
      foreach (['carre', 'story', 'paysage'] as $f) foreach (['fr', 'en', 'ar'] as $lg) if (soc_img_ok("$pr/$f-$lg.jpg")) $imgs[] = "$pr/$f-$lg.jpg";
      foreach (ser_defaut()[$pr] ?? [] as $ft) foreach (['carre', 'story'] as $f) foreach (['fr', 'en', 'ar'] as $lg) if (soc_img_ok("$pr/{$ft['id']}-$f-$lg.jpg")) $imgs[] = "$pr/{$ft['id']}-$f-$lg.jpg";
    }
    $vids = []; foreach (@scandir(__DIR__ . '/../assets/video') ?: [] as $f) if (soc_video_ok($f)) $vids[] = $f;
    $cf = soc_comptes(); $ia = fn($n, $idk) => ['token' => !empty($cf[$n]['token']), 'id' => (string)($cf[$n][$idk] ?? ''), 'expire' => (string)($cf[$n]['expire'] ?? '')];
    json_out(['ok' => true, 'posts' => soc_posts(), 'telegram' => ['token' => $t['token'] !== '', 'chat' => $t['chat']], 'facebook' => $ia('facebook', 'page_id'), 'instagram' => $ia('instagram', 'ig_id'), 'linkedin' => $ia('linkedin', 'org'), 'images' => $imgs, 'videos' => $vids,
      'cron' => ($https ? 'https' : 'http') . '://' . $h . '/api/posts-cron.php?t=' . soc_jeton_cron()]);

  case 'soc_compte':   // enregistre le jeton du bot Telegram (chiffré) et le canal
    $tok = trim((string)($d['token'] ?? '')); $chat = trim((string)($d['chat'] ?? ''));
    if ($tok !== '' && !preg_match('/^\d{6,12}:[A-Za-z0-9_-]{30,}$/', $tok)) json_out(['ok' => false, 'err' => 'jeton'], 422);
    if (!preg_match('/^(@[A-Za-z][A-Za-z0-9_]{4,}|-?\d{5,})$/', $chat)) json_out(['ok' => false, 'err' => 'canal'], 422);
    try {
      $cur = soc_comptes(); $cur['telegram'] = ['token' => $tok !== '' ? bk_chiffre($tok) : (string)($cur['telegram']['token'] ?? ''), 'chat' => $chat];
      store_update('comptes', fn($o) => $cur, []);
    } catch (Throwable $e) { json_out(['ok' => false, 'err' => $e->getMessage()], 500); }
    json_out(['ok' => true]);

  case 'soc_reseau':   // enregistre un compte (Facebook, Instagram, LinkedIn) : jeton chiffré + identifiant
    $net = (string)($d['net'] ?? ''); if (!in_array($net, ['facebook', 'instagram', 'linkedin'], true)) json_out(['ok' => false], 422);
    $tok = trim((string)($d['token'] ?? '')); if ($tok !== '' && !preg_match('/^[A-Za-z0-9_\-\.\~\+\/=]{20,700}$/', $tok)) json_out(['ok' => false, 'err' => 'jeton'], 422);
    $idn = trim((string)($d['id'] ?? '')); if (!preg_match('/^\d{5,25}$/', $idn)) json_out(['ok' => false, 'err' => 'identifiant'], 422);
    $exp = trim((string)($d['expire'] ?? '')); if ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) json_out(['ok' => false, 'err' => 'date'], 422);
    try { $cur = soc_comptes(); $old = $cur[$net] ?? [];
      $cur[$net] = ['token' => $tok !== '' ? bk_chiffre($tok) : (string)($old['token'] ?? ''), ($net === 'facebook' ? 'page_id' : ($net === 'instagram' ? 'ig_id' : 'org')) => $idn, 'expire' => $exp];
      store_update('comptes', fn($o) => $cur, []); } catch (Throwable $e2) { json_out(['ok' => false, 'err' => $e2->getMessage()], 500); }
    json_out(['ok' => true]);

  case 'soc_reseau_test':
    $net = (string)($d['net'] ?? ''); $c = soc_compte($net === 'instagram' ? 'instagram' : $net);
    if ($net === 'facebook') { if ($c['token'] === '') json_out(['ok' => false, 'err' => 'Facebook non configuré']); [$code, $j, $er] = http_json('GET', graph_base() . '/' . rawurlencode((string)$c['page_id']) . '?fields=name&access_token=' . rawurlencode($c['token']));
      json_out(!empty($j['name']) ? ['ok' => true, 'nom' => $j['name']] : ['ok' => false, 'err' => $er ?: graph_erreur($j, $code)]); }
    if ($net === 'instagram') { $tok = $c['token'] !== '' ? $c['token'] : soc_compte('facebook')['token']; if ($tok === '' || empty($c['ig_id'])) json_out(['ok' => false, 'err' => 'Instagram non configuré']);
      [$code, $j, $er] = http_json('GET', graph_base() . '/' . rawurlencode((string)$c['ig_id']) . '?fields=username&access_token=' . rawurlencode($tok));
      json_out(!empty($j['username']) ? ['ok' => true, 'nom' => '@' . $j['username']] : ['ok' => false, 'err' => $er ?: graph_erreur($j, $code)]); }
    if ($net === 'linkedin') { if ($c['token'] === '') json_out(['ok' => false, 'err' => 'LinkedIn non configuré']);
      [$code, $j, $er] = http_json('GET', li_base() . '/rest/organizations/' . preg_replace('/\D/', '', (string)$c['org']), ['Authorization: Bearer ' . $c['token'], 'LinkedIn-Version: 202405', 'X-Restli-Protocol-Version: 2.0.0']);
      json_out($code === 200 ? ['ok' => true, 'nom' => (string)($j['localizedName'] ?? 'page LinkedIn')] : ['ok' => false, 'err' => $er ?: (string)($j['message'] ?? "erreur HTTP $code")]); }
    json_out(['ok' => false], 422);

  case 'soc_test':   // vérifie le bot et le canal ; envoie un petit message si demandé
    $t = tg_conf(); if ($t['token'] === '' || $t['chat'] === '') json_out(['ok' => false, 'err' => 'Telegram non configuré'], 422);
    [$ok, $me] = tg_api($t['token'], 'getMe'); if (!$ok) json_out(['ok' => false, 'err' => 'Jeton refusé : ' . $me]);
    [$ok2, $ch] = tg_api($t['token'], 'getChat', ['chat_id' => $t['chat']]); if (!$ok2) json_out(['ok' => false, 'err' => 'Canal introuvable ou bot non administrateur : ' . $ch]);
    if (!empty($d['message'])) { [$ok3, $m] = tg_api($t['token'], 'sendMessage', ['chat_id' => $t['chat'], 'text' => '✅ Connexion JawlaDev : message de test.']); if (!$ok3) json_out(['ok' => false, 'err' => 'Envoi refusé : ' . $m]); }
    json_out(['ok' => true, 'bot' => (string)($me['username'] ?? ''), 'canal' => (string)($ch['title'] ?? $ch['username'] ?? '')]);

  case 'post_save':
    $x = $d['post'] ?? null; if (!is_array($x)) json_out(['ok' => false], 422);
    $texte = propre((string)($x['texte'] ?? ''), 4000); if ($texte === '') json_out(['ok' => false, 'err' => 'texte'], 422);
    $prod = in_array($x['prod'] ?? '', ['siraj', 'sijil', 'darsy', 'horeca', 'boutika', 'insaat', 'pompa', 'mahd', 'nadi', 'jana', 'domino'], true) ? $x['prod'] : '';
    $media = null; $m = $x['media'] ?? null;
    if (is_array($m) && (($m['type'] ?? '') === 'image' && soc_img_ok((string)($m['key'] ?? '')) || ($m['type'] ?? '') === 'video' && soc_video_ok((string)($m['key'] ?? '')))) $media = ['type' => $m['type'], 'key' => $m['key']];
    $cibles = array_values(array_intersect(SOC_RESEAUX, is_array($x['cibles'] ?? null) ? $x['cibles'] : []));
    if (!$cibles) json_out(['ok' => false, 'err' => 'cibles'], 422);
    $quand = max(0, min((int)($x['quand'] ?? 0), time() + 366 * 86400));
    $statut = ($x['statut'] ?? '') === 'programme' && $quand > 0 ? 'programme' : 'brouillon';
    $id = preg_match('/^[a-f0-9]{12}$/', (string)($x['id'] ?? '')) ? (string)$x['id'] : '';
    $res = null;
    store_update('posts', function ($l) use ($id, $texte, $prod, $media, $cibles, $quand, $statut, &$res) {
      if ($id !== '') foreach ($l as &$p) if ($p['id'] === $id) { $p = array_merge($p, ['texte' => $texte, 'prod' => $prod, 'media' => $media, 'cibles' => $cibles, 'quand' => $quand, 'statut' => in_array($p['statut'], ['publie', 'partiel', 'echec'], true) && $statut === 'brouillon' ? $p['statut'] : $statut]); if ($statut === 'programme') $p['etats'] = []; $res = $p; return $l; }
      $res = ['id' => bin2hex(random_bytes(6)), 'texte' => $texte, 'prod' => $prod, 'media' => $media, 'cibles' => $cibles, 'quand' => $quand, 'statut' => $statut, 'etats' => [], 'cree' => date('c')];
      array_unshift($l, $res); return array_slice($l, 0, 1000);
    }, []);
    json_out(['ok' => true, 'post' => $res, 'posts' => soc_posts()]);

  case 'post_delete':
    $id = (string)($d['id'] ?? ''); store_update('posts', fn($l) => array_values(array_filter($l, fn($p) => $p['id'] !== $id)), []);
    json_out(['ok' => true, 'posts' => soc_posts()]);

  case 'post_publish':
    if (!limite('postpub', 60, 3600)) json_out(['ok' => false, 'err' => 'limite'], 429);
    @set_time_limit(180); [$ok, $err] = soc_publier((string)($d['id'] ?? ''));
    json_out(['ok' => $ok, 'err' => $err ?: null, 'posts' => soc_posts()]);

  case 'post_fait':   // « publié à la main » sur un réseau non automatique
    $id = (string)($d['id'] ?? ''); $net = (string)($d['net'] ?? ''); if (!in_array($net, SOC_RESEAUX, true)) json_out(['ok' => false], 422);
    store_update('posts', function ($l) use ($id, $net) { foreach ($l as &$p) if ($p['id'] === $id && in_array($net, $p['cibles'], true)) {
      $p['etats'][$net] = ['statut' => 'fait', 'date' => date('c'), 'erreur' => '']; $all = true;
      foreach ($p['cibles'] as $n) if (!in_array($p['etats'][$n]['statut'] ?? '', ['publie', 'fait'], true)) $all = false;
      if ($all) $p['statut'] = 'publie'; } return $l; }, []);
    json_out(['ok' => true, 'posts' => soc_posts()]);

  case 'soc_img':   // GET : aperçu d'un visuel (session requise)
    $k = (string)($_GET['k'] ?? ''); if (!soc_img_ok($k)) { http_response_code(404); exit; }
    header('Content-Type: image/jpeg'); header('Cache-Control: private, max-age=3600'); readfile(soc_dir() . '/' . $k); exit;

  case 'soc_zip':   // GET : pack d'un produit dans une langue (visuels + vidéo)
    $pr = (string)($_GET['prod'] ?? ''); $lg = (string)($_GET['lang'] ?? '');
    if (!preg_match('/^(siraj|sijil|darsy)$/', $pr) || !in_array($lg, ['fr', 'en', 'ar'], true) || !class_exists('ZipArchive')) { http_response_code(404); exit; }
    $tmp = tempnam(sys_get_temp_dir(), 'pk'); $z = new ZipArchive; $z->open($tmp, ZipArchive::OVERWRITE);
    foreach (['carre', 'story', 'paysage'] as $f) if (soc_img_ok("$pr/$f-$lg.jpg")) $z->addFile(soc_dir() . "/$pr/$f-$lg.jpg", "$pr-$f-$lg.jpg");
    if (soc_video_ok("$pr-$lg.mp4")) $z->addFile(__DIR__ . "/../assets/video/$pr-$lg.mp4", "$pr-$lg.mp4");
    $z->addFromString('LISEZMOI.txt', "Pack réseaux $pr ($lg) : visuels carré (feed), story (vertical) et paysage (lien), vidéo.\nLien à partager : " . SITE_URL . "/?s=<réseau>#$pr\n");
    $z->close(); header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="pack-reseaux-' . $pr . '-' . $lg . '.zip"'); header('Content-Length: ' . filesize($tmp)); header('Cache-Control: private, no-store');
    readfile($tmp); @unlink($tmp); exit;

  case 'com_get':
    $vis = store_read('visites', []); $tot = []; $src = []; $jours = []; $lim7 = date('Y-m-d', strtotime('-7 days')); $lim30 = date('Y-m-d', strtotime('-30 days'));
    foreach ($vis as $j => $pages) { if ($j < $lim30) continue; foreach ($pages as $pg => $x) { $tot[$pg]['n30'] = ($tot[$pg]['n30'] ?? 0) + $x['n']; if ($j >= $lim7) $tot[$pg]['n7'] = ($tot[$pg]['n7'] ?? 0) + $x['n']; foreach (($x['s'] ?? []) as $k => $n) $src[$k] = ($src[$k] ?? 0) + $n; $jours[$j] = ($jours[$j] ?? 0) + $x['n']; } }
    ksort($jours); arsort($src);
    $dv = array_map(fn($x) => $x + ['total' => dv_total($x), 'lien' => dv_lien($x['id'])], dv_liste());
    json_out(['ok' => true, 'societe' => cm_societe(), 'offres' => cm_offres(), 'devis' => $dv, 'licences' => lc_liste(), 'visites' => ['pages' => $tot, 'sources' => array_slice($src, 0, 10, true), 'jours' => $jours]]);

  case 'secu_get':   // double authentification + journal
    json_out(['ok' => true, 'totp' => tp_etat(), 'journal' => jr_liste()]);

  case 'totp_init':
    jr_log('totp_init'); json_out(['ok' => true] + tp_init());

  case 'totp_active':
    $codes = tp_active((string)($d['code'] ?? '')); if ($codes === null) { jr_log('totp_active_echec'); json_out(['ok' => false, 'err' => 'code'], 422); }
    jr_log('totp_active'); json_out(['ok' => true, 'codes' => $codes, 'totp' => tp_etat()]);

  case 'totp_recup':   // nouveaux codes de secours (exige un code valide)
    if (!tp_connexion((string)($d['code'] ?? ''))) { jr_log('totp_recup_echec'); json_out(['ok' => false, 'err' => 'code'], 422); }
    jr_log('totp_recup'); json_out(['ok' => true, 'codes' => tp_nouveaux_codes(), 'totp' => tp_etat()]);

  case 'totp_off':   // désactivation : exige un code valide
    if (!tp_connexion((string)($d['code'] ?? ''))) { jr_log('totp_off_echec'); json_out(['ok' => false, 'err' => 'code'], 422); }
    tp_off(); jr_log('totp_off'); json_out(['ok' => true, 'totp' => tp_etat()]);

  case 'sv_get':   // sauvegardes des applications multisites : état de chaque application (lecture), réglages, adresse de la tâche cron
    $h = (string)($_SERVER['HTTP_HOST'] ?? 'jawladev.com');
    json_out(['ok' => true, 'apps' => AP_APPS, 'etat' => sv_etat(!empty($d['refresh'])), 'conf' => sv_conf(), 'twofa' => tp_actif(),
      'cron' => ($https ? 'https' : 'http') . '://' . $h . '/api/sauv-cron.php?t=' . sv_jeton_cron()]);

  case 'sv_conf':
    $h = (string)($d['heure'] ?? ''); if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h)) json_out(['ok' => false, 'err' => 'heure'], 422);
    store_update('sauvconf', fn($o) => ['actif' => !empty($d['actif']), 'heure' => $h], []);
    json_out(['ok' => true, 'conf' => sv_conf()]);

  case 'sv_run':   // sauvegarde manuelle d'un espace ou de tous ; double authentification obligatoire comme toute écriture dans une application
    $app = (string)($d['app'] ?? ''); if (!isset(AP_APPS[$app])) json_out(['ok' => false, 'err' => 'app'], 422);
    if (!tp_actif()) json_out(['ok' => false, 'err' => '2fa'], 403);
    @set_time_limit(300);
    $r = sv_lancer($app, (string)($d['espace'] ?? 'tous'), 'manuelle');
    json_out($r + ['etat' => sv_etat()[$app] ?? null]);

  case 'sv_lien':   // lien à usage unique donné par l'application ; journalisé
    $app = (string)($d['app'] ?? ''); if (!isset(AP_APPS[$app])) json_out(['ok' => false, 'err' => 'app'], 422);
    if (!tp_actif()) json_out(['ok' => false, 'err' => '2fa'], 403);
    json_out(sv_lien($app, (string)($d['id'] ?? '')));

  case 'sv_restore':   // restauration d'UN espace pour le support : double authentification, nom de l'espace retapé, journal
    $app = (string)($d['app'] ?? ''); if (!isset(AP_APPS[$app])) json_out(['ok' => false, 'err' => 'app'], 422);
    if (!tp_actif()) json_out(['ok' => false, 'err' => '2fa'], 403);
    @set_time_limit(330);
    $r = sv_restaurer($app, (string)($d['id'] ?? ''), (string)($d['espace'] ?? ''), (string)($d['confirme'] ?? ''));
    jr_log($r['ok'] ? 'sv_restore_ok' : 'sv_restore_echec', $app . ' ' . preg_replace('/[^\w.\-]/', '', (string)($d['espace'] ?? '')) . ($r['ok'] ? '' : ' ' . ($r['err'] ?? '')));
    json_out($r + ['etat' => sv_etat()[$app] ?? null]);

  case 'apps_get':   // console centrale : clients et licences lus dans chaque application (lecture seule)
    $f = (string)($d['refresh'] ?? ''); if ($f !== '' && $f !== 'all' && !isset(AP_APPS[$f])) $f = '';
    if ($f !== '') ap_journal('actualiser', $f);
    json_out(['ok' => true, 'apps' => AP_APPS, 'etat' => ap_etat($f)]);

  case 'apps_action':   // écriture dans une application (contrat v2) : double authentification obligatoire, journal, relecture
    $app = (string)($d['app'] ?? '');
    if (!isset(AP_APPS[$app])) json_out(['ok' => false, 'err' => 'app'], 422);
    if (!tp_actif()) json_out(['ok' => false, 'err' => '2fa'], 403);
    $em = strtolower(trim((string)($d['email'] ?? ''))); $cnom = (string)($d['nom'] ?? '');
    if ($em === '' && ($d['id'] ?? '') !== '') { $cache = store_read('appscache', []); foreach ((array)($cache[$app]['r']['clients'] ?? []) as $cx) if (($cx['id'] ?? '') === $d['id']) { $em = strtolower((string)$cx['email']); $cnom = (string)$cx['nom']; } }
    $r = ap_action($app, $d); if ($r['ok'] && $em !== '') ap_lie_prospect($app, (string)($d['type'] ?? ''), $em, $d);
    jr_log('app_' . preg_replace('/[^a-z]/', '', (string)($d['type'] ?? '')) . ($r['ok'] ? '' : '_echec'), $app . ' ' . preg_replace('/[^\w.\-]/', '', (string)($d['id'] ?? $d['nom'] ?? '')) . ($r['ok'] ? '' : ' ' . ($r['err'] ?? '')));
    json_out($r + ['etat' => $r['ok'] ? ap_etat($app) : null, 'prospects' => store_read('prospects', [])]);

  case 'apps_cle':   // enregistre (ou retire) la clé secrète de l'API d'administration d'une application ; jamais renvoyée
    $app = (string)($d['app'] ?? ''); $cle = trim((string)($d['cle'] ?? ''));
    if (!isset(AP_APPS[$app])) json_out(['ok' => false, 'err' => 'app'], 422);
    if ($cle !== '' && (strlen($cle) < 32 || strlen($cle) > 200 || !preg_match('/^[A-Za-z0-9+\/=_\-.]+$/', $cle))) json_out(['ok' => false, 'err' => 'cle'], 422);
    ap_cle_enregistre($app, $cle); ap_journal($cle === '' ? 'cle_retiree' : 'cle_enregistree', $app);
    json_out(['ok' => true, 'etat' => ap_etat($app)]);

  case 'societe_save':
    $in = is_array($d['societe'] ?? null) ? $d['societe'] : []; $of = is_array($d['offres'] ?? null) ? $d['offres'] : [];
    $c = cm_conf(); $c['societe'] = $in; $c['offres'] = array_slice(array_values(array_filter($of, fn($x) => is_array($x))), 0, 60);
    store_update('commerce', fn($o) => array_merge($o, ['societe' => $c['societe'], 'offres' => $c['offres']]), []);
    json_out(['ok' => true, 'societe' => cm_societe(), 'offres' => cm_offres()]);

  case 'devis_save':
    $x = $d['devis'] ?? null; if (!is_array($x)) json_out(['ok' => false], 422);
    $id = preg_match('/^[a-f0-9]{12}$/', (string)($x['id'] ?? '')) ? (string)$x['id'] : ''; $res = null;
    store_update('devis', function ($l) use ($x, $id, &$res) {
      $old = null; foreach ($l as $y) if ($id !== '' && $y['id'] === $id) $old = $y;
      $n = dv_nettoie($x, $old);
      if ($n['num'] === '') { $an = date('Y'); $k = 0; foreach ($l as $y) if (strpos((string)$y['num'], "DEV-$an-") === 0) $k = max($k, (int)substr($y['num'], -3)); $n['num'] = sprintf('DEV-%s-%03d', $an, $k + 1); }
      if ($old) { foreach ($l as &$y) if ($y['id'] === $id) $y = $n; } else array_unshift($l, $n);
      $res = $n; return array_slice($l, 0, 1000);
    }, []);
    json_out(['ok' => true, 'devis' => array_map(fn($z) => $z + ['total' => dv_total($z), 'lien' => dv_lien($z['id'])], dv_liste())]);

  case 'devis_envoyer':
    $id = (string)($d['id'] ?? ''); $dv = null; foreach (dv_liste() as $z) if ($z['id'] === $id) $dv = $z;
    if (!$dv || !email_ok($dv['email']) || !$dv['lignes']) json_out(['ok' => false, 'err' => 'Adresse e-mail ou lignes manquantes'], 422);
    if (!limite('devisenv', 40, 3600)) json_out(['ok' => false, 'err' => 'limite'], 429);
    $T = dv_texte($dv['langue']); $S = cm_societe(); $lien = dv_lien($id);
    $corps = ['fr' => "Bonjour {$dv['client']},\n\nVoici votre devis {$dv['num']} : $lien\n\nVous pouvez le consulter, l'imprimer en PDF et l'accepter directement depuis cette page. Il est valable {$dv['validite']} jours.\n\nCordialement,\n{$S['nom']}\n", 'en' => "Hello {$dv['client']},\n\nHere is your quote {$dv['num']}: $lien\n\nYou can view it, print it as a PDF and accept it directly from that page. It is valid for {$dv['validite']} days.\n\nBest regards,\n{$S['nom']}\n", 'ar' => "مرحبًا {$dv['client']}،\n\nإليكم عرض السعر {$dv['num']}: $lien\n\nيمكنكم الاطلاع عليه وطباعته بصيغة PDF وقبوله مباشرة من هذه الصفحة. وهو صالح لمدة {$dv['validite']} يومًا.\n\nمع أطيب التحيات،\n{$S['nom']}\n"][$dv['langue']];
    $from = in_array($dv['prod'], BOITES, true) ? $dv['prod'] . '@jawladev.com' : MAILBOX_DEFAUT;
    $ok = envoyer_mail($from, $dv['email'], $T['titre'] . ' ' . $dv['num'], $corps, $from, MAILBOX_DEFAUT);
    if ($ok) { store_update('devis', function ($l) use ($id) { foreach ($l as &$y) if ($y['id'] === $id) { $y['statut'] = 'envoye'; $y['envoye'] = date('c'); } return $l; }, []);
      if ($dv['pid'] !== '') store_update('prospects', function ($l) use ($dv) { foreach ($l as &$x) if ($x['id'] === $dv['pid']) { $x['historique'][] = ['d' => date('c'), 'type' => 'envoye', 'txt' => 'Devis ' . $dv['num'] . ' envoyé']; $x['maj'] = date('c'); if (in_array($x['statut'], ['nouveau', 'contacte', 'demo'], true)) $x['statut'] = 'devis'; if (is_array($x['seq'] ?? null)) $x['seq']['stop'] = true; } return $l; }, []); }
    json_out(['ok' => $ok, 'err' => $ok ? null : 'envoi', 'lien' => $lien, 'devis' => array_map(fn($z) => $z + ['total' => dv_total($z), 'lien' => dv_lien($z['id'])], dv_liste()), 'prospects' => store_read('prospects', [])]);

  case 'devis_statut':
    $id = (string)($d['id'] ?? ''); $st = (string)($d['statut'] ?? ''); if (!in_array($st, ['brouillon', 'envoye', 'accepte', 'refuse'], true)) json_out(['ok' => false], 422);
    store_update('devis', function ($l) use ($id, $st) { foreach ($l as &$y) if ($y['id'] === $id) $y['statut'] = $st; return $l; }, []);
    json_out(['ok' => true, 'devis' => array_map(fn($z) => $z + ['total' => dv_total($z), 'lien' => dv_lien($z['id'])], dv_liste())]);

  case 'devis_delete':
    $id = (string)($d['id'] ?? ''); store_update('devis', fn($l) => array_values(array_filter($l, fn($y) => $y['id'] !== $id)), []);
    json_out(['ok' => true, 'devis' => array_map(fn($z) => $z + ['total' => dv_total($z), 'lien' => dv_lien($z['id'])], dv_liste())]);

  case 'pay_get':   // registre des paiements (reçus)
    json_out(['ok' => true, 'paiements' => array_map(fn($z) => $z + ['lien' => pay_lien($z['id'])], pay_liste()), 'modes' => PAY_MODES, 'societe' => cm_societe()]);

  case 'pay_save':   // enregistre un paiement : reçu numéroté, licence du cahier et fiche du prospect mises à jour
    $n = pay_nettoie(is_array($d['pay'] ?? null) ? $d['pay'] : []); if (!$n) json_out(['ok' => false, 'err' => 'valeurs'], 422);
    $r = pay_ajoute($n); jr_log('pay_save', $r['num'] . ' ' . $r['montant']);
    json_out(['ok' => true, 'recu' => $r + ['lien' => pay_lien($r['id'])], 'paiements' => array_map(fn($z) => $z + ['lien' => pay_lien($z['id'])], pay_liste()), 'prospects' => store_read('prospects', []), 'licences' => lc_liste()]);

  case 'pay_void':   // annule un reçu (jamais supprimé : la numérotation reste continue)
    $id = (string)($d['id'] ?? ''); $motif = une_ligne((string)($d['motif'] ?? ''), 160); if ($motif === '') json_out(['ok' => false, 'err' => 'motif'], 422);
    store_update('paiements', function ($l) use ($id, $motif) { foreach ($l as &$y) if ($y['id'] === $id && $y['statut'] === 'recu') { $y['statut'] = 'annule'; $y['motif'] = $motif; $y['annule_le'] = date('c'); } return $l; }, []);
    json_out(['ok' => true, 'paiements' => array_map(fn($z) => $z + ['lien' => pay_lien($z['id'])], pay_liste())]);

  case 'pay_send':   // envoie le reçu par e-mail (lien signé imprimable en PDF)
    $id = (string)($d['id'] ?? ''); $pp = null; foreach (pay_liste() as $z) if ($z['id'] === $id) $pp = $z;
    if (!$pp || !email_ok($pp['email'])) json_out(['ok' => false, 'err' => 'email'], 422);
    if (!limite('payenv', 40, 3600)) json_out(['ok' => false, 'err' => 'limite'], 429);
    $T = pay_texte($pp['langue']); $S = cm_societe(); $lien = pay_lien($id);
    $corps = ['fr' => "Bonjour {$pp['client']},\n\nVoici votre reçu de paiement {$pp['num']} : $lien\n\nVous pouvez le consulter et l'imprimer en PDF depuis cette page.\n\nMerci pour votre confiance.\n{$S['nom']}\n",
      'en' => "Hello {$pp['client']},\n\nHere is your payment receipt {$pp['num']}: $lien\n\nYou can view it and print it as a PDF from that page.\n\nThank you for your trust.\n{$S['nom']}\n",
      'ar' => "مرحبًا {$pp['client']}،\n\nهذا وصل الدفع {$pp['num']} : $lien\n\nيمكنكم الاطلاع عليه وطباعته بصيغة PDF من تلك الصفحة.\n\nشكرًا لثقتكم.\n{$S['nom']}\n"][$pp['langue']] ?? '';
    $from = in_array($pp['prod'], BOITES, true) ? $pp['prod'] . '@jawladev.com' : MAILBOX_DEFAUT;
    $ok = envoyer_mail($from, $pp['email'], $T['titre'] . ' ' . $pp['num'], $corps, $from, MAILBOX_DEFAUT);
    if ($ok) { store_update('paiements', function ($l) use ($id) { foreach ($l as &$y) if ($y['id'] === $id) $y['envoye'] = date('c'); return $l; }, []);
      if ($pp['pid'] !== '') store_update('prospects', function ($l) use ($pp) { foreach ($l as &$x) if ($x['id'] === $pp['pid']) { $x['historique'][] = ['d' => date('c'), 'type' => 'envoye', 'txt' => 'Reçu ' . $pp['num'] . ' envoyé']; $x['maj'] = date('c'); } return $l; }, []); }
    json_out(['ok' => $ok, 'err' => $ok ? null : 'envoi', 'paiements' => array_map(fn($z) => $z + ['lien' => pay_lien($z['id'])], pay_liste()), 'prospects' => store_read('prospects', [])]);

  case 'lic_save':
    $x = $d['lic'] ?? null; if (!is_array($x)) json_out(['ok' => false], 422);
    $id = preg_match('/^[a-f0-9]{12}$/', (string)($x['id'] ?? '')) ? (string)$x['id'] : '';
    store_update('licences', function ($l) use ($x, $id) { $old = null; foreach ($l as $y) if ($id !== '' && $y['id'] === $id) $old = $y; $n = lc_nettoie($x, $old);
      if ($old && $old['fin'] !== $n['fin']) $n['rappel_envoye'] = '';
      if ($old) { foreach ($l as &$y) if ($y['id'] === $id) $y = $n; } else array_unshift($l, $n); return array_slice($l, 0, 2000); }, []);
    json_out(['ok' => true, 'licences' => lc_liste()]);

  case 'lic_delete':
    $id = (string)($d['id'] ?? ''); store_update('licences', fn($l) => array_values(array_filter($l, fn($y) => $y['id'] !== $id)), []);
    json_out(['ok' => true, 'licences' => lc_liste()]);

  case 'saison_get':   // thème saisonnier de la vitrine
    json_out(['ok' => true, 'conf' => sa_conf()]);

  case 'saison_save':
    $x = $d['conf'] ?? null; if (!is_array($x)) json_out(['ok' => false], 422);
    store_update('saison', fn() => ['actif' => !empty($x['actif']), 'force' => (string)($x['force'] ?? ''), 'decalage' => (int)($x['decalage'] ?? 0), 'neige' => !empty($x['neige']), 'guirlande' => !empty($x['guirlande']), 'fetes' => is_array($x['fetes'] ?? null) ? $x['fetes'] : []], []);
    jr_log('saison_save', (!empty($x['actif']) ? 'actif' : 'désactivé') . ((string)($x['force'] ?? '') !== '' ? ' · forcé : ' . substr((string)$x['force'], 0, 12) : ''));
    json_out(['ok' => true, 'conf' => sa_conf()]);

  case 'wa_get':   // réglage du bouton WhatsApp de la vitrine + clics des 30 derniers jours
    json_out(['ok' => true, 'conf' => (function () { $c = store_read('whatsapp', []); $c = is_array($c) ? $c : []; return ['actif' => !empty($c['actif']), 'numero' => preg_replace('/\D/', '', (string)($c['numero'] ?? '')), 'flottant' => !array_key_exists('flottant', $c) || !empty($c['flottant']), 'msg' => ['fr' => (string)($c['msg']['fr'] ?? ''), 'en' => (string)($c['msg']['en'] ?? ''), 'ar' => (string)($c['msg']['ar'] ?? '')]]; })(),
      'defauts' => wa_conf()['msg'], 'clics' => (function () { $v = store_read('wa_clics', []); $o = []; $n = 0; foreach ((array)$v as $j => $a) if ($j >= date('Y-m-d', strtotime('-30 days'))) foreach ($a as $k => $x) if ($k[0] !== '_') { $o[$k] = ($o[$k] ?? 0) + (int)$x; $n += (int)$x; } arsort($o); return ['total' => $n, 'apps' => array_slice($o, 0, 12, true)]; })()]);

  case 'wa_save':
    $x = $d['conf'] ?? null; if (!is_array($x)) json_out(['ok' => false], 422);
    $num = preg_replace('/\D/', '', (string)($x['numero'] ?? ''));
    if (!empty($x['actif']) && (strlen($num) < 8 || strlen($num) > 15)) json_out(['ok' => false, 'err' => 'numero'], 422);
    $m = []; foreach (['fr', 'en', 'ar'] as $l) $m[$l] = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)($x['msg'][$l] ?? ''))), 0, 200);
    store_update('whatsapp', fn() => ['actif' => !empty($x['actif']), 'numero' => $num, 'flottant' => !empty($x['flottant']), 'msg' => $m], []);
    jr_log('wa_save', !empty($x['actif']) ? 'activé' : 'désactivé');
    json_out(['ok' => true]);

  case 'kit_etat':   // catalogue du kit commercial + état de l'actualisation
    $c = ks_conf();
    json_out(['ok' => true, 'apps' => KIT_APPS, 'sync' => array_keys(KS_SRC), 'maj' => $c['maj'] ?? new stdClass, 'jeton' => !empty($c['token']),
      'emails' => kit_emails(), 'docs' => array_map(function ($x) { $x['t'] = (int)@filemtime(__DIR__ . '/../assets/docs/' . $x['f']); $x['k'] = (int)@filesize(__DIR__ . '/../assets/docs/' . $x['f']) >> 10; return $x; }, kit_docs())]);

  case 'kit_token':   // jeton GitHub en lecture seule (chiffré ; vide = retirer)
    $t = trim((string)($d['token'] ?? '')); if ($t !== '' && !preg_match('/^[A-Za-z0-9_\-]{20,255}$/', $t)) json_out(['ok' => false, 'err' => 'format'], 422);
    store_update('kitsync', function ($c) use ($t) { if ($t === '') unset($c['token']); else $c['token'] = bk_chiffre($t); return $c; }, []);
    json_out(['ok' => true]);

  case 'kit_sync':   // télécharge la dernière version du kit d'une application depuis GitHub
    $ap = (string)($d['app'] ?? ''); if (!isset(KS_SRC[$ap])) json_out(['ok' => false, 'err' => 'inconnu'], 422);
    if (!limite('kitsync', 60, 3600)) json_out(['ok' => false, 'err' => 'limite'], 429);
    @set_time_limit(300); json_out(ks_sync($ap));

  case 'kit_get':   // boîte à outils : e-mails prêts, documents, par application
    json_out(['ok' => true, 'apps' => KIT_APPS, 'emails' => array_map(fn($e) => array_diff_key($e, ['x' => 1]), kit_emails()), 'docs' => kit_docs()]);

  case 'kit_mail':   // aperçu d'un e-mail du kit, repères remplacés
    $e = kit_email((string)($d['f'] ?? '')); if (!$e) json_out(['ok' => false, 'err' => 'introuvable'], 404);
    [$sj, $html, $txt] = kit_construit($e, une_ligne((string)($d['prenom'] ?? ''), 60), une_ligne((string)($d['commerce'] ?? ''), 80), array_slice((array)($d['docs'] ?? []), 0, 6));
    json_out(['ok' => true, 'sujet' => $sj, 'html' => $html, 'texte' => $txt, 'format' => $e['format']]);

  case 'kit_envoyer':   // envoi direct d'un e-mail du kit, depuis la boîte de l'application
    $e = kit_email((string)($d['f'] ?? '')); if (!$e || $e['format'] !== 'html') json_out(['ok' => false, 'err' => 'introuvable'], 404);
    $to = une_ligne((string)($d['a'] ?? ''), 120); if (!email_ok($to)) json_out(['ok' => false, 'err' => 'email'], 422);
    if (!limite('envoi', 40, 3600)) json_out(['ok' => false, 'err' => 'limite'], 429);
    [$sj, $html, $txt] = kit_construit($e, une_ligne((string)($d['prenom'] ?? ''), 60), une_ligne((string)($d['commerce'] ?? ''), 80), array_slice((array)($d['docs'] ?? []), 0, 6));
    $de = in_array($e['app'], BOITES, true) ? $e['app'] : 'contact'; $adr = $de . '@jawladev.com';
    $ok = pk_mail_html($adr, $to, $sj, $html, $txt, $adr);
    $id = (string)($d['id'] ?? '');
    if ($ok && $id !== '') store_update('prospects', function ($l) use ($id, $adr, $sj) {
      foreach ($l as &$x) if ($x['id'] === $id) { if (is_array($x['seq'] ?? null)) $x['seq']['stop'] = true; $x['historique'][] = ['d' => date('c'), 'type' => 'envoye', 'txt' => "E-mail du kit envoyé depuis $adr : $sj"]; $x['maj'] = date('c'); if (($x['statut'] ?? '') === 'nouveau') $x['statut'] = 'contacte'; }
      return $l; }, []);
    json_out(['ok' => $ok, 'err' => $ok ? null : 'envoi']);

  case 'doc_link':   // lien signé valable N jours vers un document commercial
    $f = (string)($d['f'] ?? ''); $j = max(1, min(90, (int)($d['jours'] ?? 30)));
    if (!doc_ok($f) || cle_liens() === '') json_out(['ok' => false, 'err' => 'doc'], 422);
    $e = time() + $j * 86400;
    json_out(['ok' => true, 'url' => ($https ? 'https' : 'http') . '://' . preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'jawladev.com') . '/api/doc.php?f=' . rawurlencode($f) . '&e=' . $e . '&s=' . doc_signe($f, $e), 'jours' => $j]);

  case 'form_get':
    json_out(['ok' => true, 'conf' => form_conf() ?: new stdClass]);

  case 'form_save':
    $c = $d['conf'] ?? null; if (!is_array($c)) json_out(['ok' => false], 422);
    $net = function ($x) { $o = ['actif' => ($x['actif'] ?? true) !== false, 'auto' => !empty($x['auto'])];
      foreach (['to', 'cc'] as $k) { $v = une_ligne((string)($x[$k] ?? ''), 120); if ($v !== '' && !email_ok($v)) json_out(['ok' => false, 'err' => 'email_' . $k], 422); $o[$k] = $v; }
      $o['prefix'] = une_ligne((string)($x['prefix'] ?? ''), 60); $o['auto_txt'] = propre((string)($x['auto_txt'] ?? ''), 1500); return $o; };
    $out = ['general' => $net($c['general'] ?? []), 'apps' => []];
    foreach (($c['apps'] ?? []) as $id => $x) if (preg_match('/^[a-z0-9\-]{1,30}$/', (string)$id) && is_array($x)) $out['apps'][$id] = $net($x);
    store_update('formconfig', fn($o) => $out, []);
    json_out(['ok' => true]);

  case 'prospect_save':   // création ou mise à jour d'une fiche (jamais d'écrasement des autres)
    $p = $d['prospect'] ?? null;
    if (!is_array($p)) json_out(['ok' => false], 422);
    $ch = ['nom' => 80, 'societe' => 80, 'email' => 120, 'tel' => 30, 'app' => 30, 'statut' => 20, 'notes' => 4000];
    $clean = []; foreach ($ch as $k => $m) if (isset($p[$k])) $clean[$k] = une_ligne((string)$p[$k], $m);
    if (isset($p['notes'])) $clean['notes'] = propre((string)$p['notes'], 4000);
    if (isset($p['archive'])) $clean['archive'] = (bool)$p['archive'];
    if (isset($p['optout'])) $clean['optout'] = (bool)$p['optout'];
    if (isset($p['lang']) && in_array($p['lang'], ['fr', 'en', 'ar'], true)) $clean['lang'] = $p['lang'];
    if (isset($clean['statut']) && !in_array($clean['statut'], ['nouveau','contacte','demo','devis','client','perdu'], true)) json_out(['ok' => false, 'err' => 'statut'], 422);
    $hist = isset($p['note_hist']) ? une_ligne((string)$p['note_hist'], 300) : '';
    $id = (string)($p['id'] ?? '');
    if ($id === '') { $r = ajouter_prospect($clean + ['source' => 'manuel']); json_out(['ok' => true, 'prospect' => $r]); }
    $res = null;
    store_update('prospects', function ($l) use ($id, $clean, $hist, &$res) {
      foreach ($l as &$x) if ($x['id'] === $id) {
        $x = array_merge($x, $clean); $x['maj'] = date('c');
        if (!empty($clean['optout']) && is_array($x['seq'] ?? null)) $x['seq']['stop'] = true;
        if ($hist !== '') $x['historique'][] = ['d' => date('c'), 'type' => 'note', 'txt' => $hist];
        $res = $x;
      }
      return $l;
    }, []);
    json_out(['ok' => $res !== null, 'prospect' => $res]);

  case 'prospect_delete':
    $id = (string)($d['id'] ?? '');
    store_update('prospects', fn($l) => array_values(array_filter($l, fn($x) => $x['id'] !== $id)), []);
    json_out(['ok' => true]);

  case 'prospect_bulk':   // archivage / suppression groupés (nettoyage) ; journalisé
    $ids = array_values(array_unique(array_filter(array_map('strval', (array)($d['ids'] ?? [])), fn($x) => preg_match('/^[A-Za-z0-9_\-]{1,40}$/', $x))));
    $op = (string)($d['op'] ?? '');
    if (!$ids || count($ids) > 2000 || !in_array($op, ['delete', 'archive'], true)) json_out(['ok' => false, 'err' => 'demande'], 422);
    $n = 0; $set = array_flip($ids);
    store_update('prospects', function ($l) use ($set, $op, &$n) {
      $l = is_array($l) ? $l : []; $out = [];
      foreach ($l as $x) {
        if (isset($set[(string)($x['id'] ?? '')])) { $n++; if ($op === 'archive') { $x['archive'] = true; $x['maj'] = date('c'); $out[] = $x; } }
        else $out[] = $x;
      }
      return $out;
    }, []);
    jr_log($op === 'delete' ? 'prospect_delete_groupe' : 'prospect_archive', $n . ' fiches');
    json_out(['ok' => true, 'n' => $n]);

  case 'envoyer':   // e-mail à un prospect, depuis la boîte de l'application choisie
    $de = preg_replace('/[^a-z]/', '', strtolower((string)($d['de'] ?? 'contact')));
    if (!in_array($de, BOITES, true)) json_out(['ok' => false, 'err' => 'boite'], 422);
    $to = une_ligne((string)($d['a'] ?? ''), 120);
    if (!email_ok($to)) json_out(['ok' => false, 'err' => 'email'], 422);
    $sujet = une_ligne((string)($d['sujet'] ?? ''), 150); $txt = propre((string)($d['texte'] ?? ''), 8000);
    if ($sujet === '' || $txt === '') json_out(['ok' => false, 'err' => 'vide'], 422);
    if (!limite('envoi', 40, 3600)) json_out(['ok' => false, 'err' => 'limite'], 429);
    $adr = $de . '@jawladev.com';
    $ok = envoyer_mail($adr, $to, $sujet, $txt, $adr);
    $id = (string)($d['id'] ?? '');
    if ($ok && $id !== '') store_update('prospects', function ($l) use ($id, $adr, $sujet) {
      foreach ($l as &$x) if ($x['id'] === $id) { if (is_array($x['seq'] ?? null)) $x['seq']['stop'] = true; $x['historique'][] = ['d' => date('c'), 'type' => 'envoye', 'txt' => "E-mail envoyé depuis $adr : $sujet"]; $x['maj'] = date('c'); if ($x['statut'] === 'nouveau') $x['statut'] = 'contacte'; }
      return $l;
    }, []);
    json_out(['ok' => $ok, 'err' => $ok ? null : 'envoi']);

  case 'verifier':   // contrôle d'une application en ligne (adresses fixes, aucune adresse saisie par l'utilisateur)
    $SITES = ['vitrine' => ['https://jawladev.com/'], 'darsy' => ['https://darsy.jawladev.com/'], 'horeca' => ['https://horeca.jawladev.com/'],
      'sijil' => ['https://sijil.jawladev.com/', 'https://jawladev.com/sijil/'], 'boutika' => ['https://boutika.jawladev.com/'],
      'insaat' => ['https://insaat.jawladev.com/'], 'pompa' => ['https://pompa.jawladev.com/'], 'siraj' => ['https://siraj.jawladev.com/'], 'mahd' => ['https://mahd.jawladev.com/'], 'domino' => ['https://domino.jawladev.com/']];
    $id = (string)($d['id'] ?? '');
    if (!isset($SITES[$id])) json_out(['ok' => false, 'err' => 'inconnu'], 422);
    if (!limite('verif', 120, 600)) json_out(['ok' => false, 'err' => 'limite'], 429);
    json_out(['ok' => true, 'r' => verifier_site($SITES[$id])]);
}
json_out(['ok' => false, 'err' => 'inconnu'], 404);

function http_get(string $url, bool $corps = true): array {
  $h = ['code' => 0, 'url' => $url, 'headers' => '', 'body' => ''];
  if (function_exists('curl_init')) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
      CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_USERAGENT => 'JawlaDev-Controle/1.0', CURLOPT_HTTPHEADER => ['Origin: https://jawladev.com'],
      CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => 3000000]);
    $r = curl_exec($c);
    if ($r !== false) {
      $hs = curl_getinfo($c, CURLINFO_HEADER_SIZE);
      $h = ['code' => (int)curl_getinfo($c, CURLINFO_HTTP_CODE), 'url' => (string)curl_getinfo($c, CURLINFO_EFFECTIVE_URL), 'headers' => substr($r, 0, $hs), 'body' => $corps ? substr($r, $hs, 2000000) : ''];
    }
    curl_close($c);
  }
  return $h;
}
function verifier_site(array $bases): array {
  $res = ['en_ligne' => false, 'base' => $bases[0], 'controles' => []];
  foreach ($bases as $b) {
    $r = http_get($b);
    if ($r['code'] === 200) { $res['en_ligne'] = true; $res['base'] = $b; $page = $r; break; }
  }
  $c = &$res['controles'];
  if (!$res['en_ligne']) return $res;
  $b = $res['base'];
  $c['https'] = str_starts_with($page['url'], 'https://');
  // Scripts de la page (même site) pour retrouver le pied de page quand il est dans un fichier à part.
  $tout = $page['body'];
  if (preg_match_all('#<script[^>]+src=["\']([^"\']+)["\']#i', $page['body'], $m)) {
    foreach (array_slice($m[1], 0, 6) as $src) {
      if (preg_match('#^https?://#i', $src) && !str_starts_with($src, rtrim($b, '/'))) continue;
      $u = preg_match('#^https?://#i', $src) ? $src : rtrim($b, '/') . '/' . ltrim($src, '/');
      $tout .= "\n" . http_get($u)['body'];
    }
  }
  $c['pied'] = stripos($tout, 'BasDePage') !== false || stripos($tout, 'bdp-') !== false;
  $c['lien'] = (bool)preg_match('#jawladev\.com/?["\']#i', $tout);
  $c['github'] = !preg_match('#github\.io|raw\.githubusercontent\.com#i', $tout);   // vrai = propre
  $v = http_get(rtrim($b, '/') . '/version.json?t=' . time());
  $j = $v['code'] === 200 ? json_decode($v['body'], true) : null;
  $c['version'] = is_array($j) && isset($j['version']) ? (string)$j['version'] : null;
  $c['cors'] = (bool)preg_match('#access-control-allow-origin:\s*(https://jawladev\.com|\*)#i', $v['headers']);
  $i = http_get(rtrim($b, '/') . '/icon-512.png', false);
  $c['icone'] = $i['code'] === 200;
  $c['manifest'] = http_get(rtrim($b, '/') . '/manifest.json', false)['code'] === 200;
  return $res;
}

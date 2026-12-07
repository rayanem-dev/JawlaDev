<?php
// Actualisation du kit commercial : télécharge sur GitHub les documents (PDF, PowerPoint) et les e-mails des dépôts des applications,
// les range dans assets/docs/ (fermé au public) et reconstruit assets/docs/emails/index.json. Même règles que outils/kit-import.py.
// Dépôts privés : jeton GitHub en lecture seule collé par le propriétaire dans le panneau (chiffré, jamais renvoyé).
declare(strict_types=1);
const KS_ORG = 'rayanem-dev';
const KS_LANGS = ['fr', 'en', 'ar'];
// docs : dossiers (ou fichiers) du dépôt ; em : [dossier, nom premier, direction, relance, court] avec {l} = langue (le dossier peut contenir {l}).
const KS_SRC = [
  'siraj'   => ['repo' => 'da3m',         'docs' => ['kit'],                                       'em' => ['kit/emails', 'premier-contact-{l}.html', 'direction-{l}.html', 'relance-{l}.html', null]],
  'sijil'   => ['repo' => 'pointage-app', 'docs' => ['kit', 'docs/Sijil-Presentation.pptx'],       'em' => ['kit/emails', 'Sijil-email-premier-contact-{l}.html', 'Sijil-email-direction-{l}.html', 'Sijil-email-relance-{l}.html', null]],
  'boutika' => ['repo' => 'boutika',      'docs' => ['kit'],                                       'em' => ['kit/emails', 'premier-contact-{l}.html', 'direction-{l}.html', 'relance-{l}.html', null]],
  'pompa'   => ['repo' => 'pompa',        'docs' => ['kit/manuel', 'kit/flyer', 'kit/presentation'], 'em' => ['kit/emails/{l}', '1-premier-contact.html', '2-version-direction.html', '3-relance.html', '4-message-court.txt']],
  'mahd'    => ['repo' => 'mahd',         'docs' => ['kit/docs'],                                  'em' => ['kit/emails', 'premier-{l}.html', 'direction-{l}.html', 'relance-{l}.html', 'court-{l}.txt']],
  'domino'  => ['repo' => 'domino',       'docs' => ['kit'],                                       'em' => ['kit/emails', 'Domino-email-01-premier-contact-{l}.html', 'Domino-email-02-direction-{l}.html', 'Domino-email-03-relance-{l}.html', 'Domino-email-04-message-court-{l}.html']],
];
function ks_conf(): array { $c = store_read('kitsync', []); return is_array($c) ? $c : []; }
function ks_token(): string { $c = ks_conf(); return !empty($c['token']) ? bk_dechiffre((string)$c['token']) : ''; }
function ks_base(): string { return rtrim(getenv('JD_GH_API') ?: 'https://api.github.com', '/'); }
// GET sur l'API GitHub ; $vers = chemin de fichier pour enregistrer le corps (gros fichiers), sinon le corps est renvoyé.
function ks_get(string $repo, string $path, bool $brut, ?string $vers = null): array {
  if (!function_exists('curl_init')) return ['code' => 0, 'body' => '', 'err' => 'curl'];
  $url = ks_base() . '/repos/' . KS_ORG . '/' . rawurlencode($repo) . '/contents/' . implode('/', array_map('rawurlencode', explode('/', $path)));
  $h = ['User-Agent: JawlaDev-Kit', 'X-GitHub-Api-Version: 2022-11-28', 'Accept: ' . ($brut ? 'application/vnd.github.raw+json' : 'application/vnd.github+json')];
  if (($t = ks_token()) !== '') $h[] = 'Authorization: Bearer ' . $t;
  $c = curl_init($url); $fp = null;
  $o = [CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => 120, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP, CURLOPT_MAXFILESIZE => 45000000];
  if ($vers !== null) { $fp = fopen($vers, 'wb'); $o[CURLOPT_FILE] = $fp; } else $o[CURLOPT_RETURNTRANSFER] = true;
  $okopt = @curl_setopt_array($c, $o); $r = $okopt ? curl_exec($c) : false; $code = (int)curl_getinfo($c, CURLINFO_HTTP_CODE);
  $ce = $code === 0 ? trim('curl ' . ($okopt ? '' : 'option refusée ') . 'n°' . curl_errno($c) . ' ' . curl_error($c) . ' ip=' . (string)curl_getinfo($c, CURLINFO_PRIMARY_IP)) : ''; curl_close($c); if ($fp) fclose($fp);
  $corps = $vers === null && is_string($r) ? $r : '';
  if ($code === 0 && ini_get('allow_url_fopen')) {   // repli : flux PHP (certains hébergeurs filtrent curl autrement)
    $ctx = stream_context_create(['http' => ['method' => 'GET', 'header' => implode("\r\n", $h), 'timeout' => 60, 'ignore_errors' => true]]);
    $b = @file_get_contents($url, false, $ctx); $hc = $http_response_header[0] ?? '';
    if ($b !== false && preg_match('~ (\d{3}) ~', $hc, $m)) { if ($vers !== null) { file_put_contents($vers, $b); $b = ''; } return ['code' => (int)$m[1], 'body' => (string)$b, 'err' => '']; }
    $ce .= ' ; flux PHP : ' . ($b === false ? 'échec' : 'réponse illisible');
  }
  return ['code' => $code, 'body' => $corps, 'err' => $ce];
}
// Explication lisible d'un échec GitHub (code HTTP + message), sans jamais afficher le jeton.
function ks_pourquoi(array $r): string {
  if ($r['code'] === 0) return 'pas de réponse de GitHub' . ($r['err'] !== '' ? ' (' . mb_substr($r['err'], 0, 120) . ')' : '') . ' : l\'hébergeur bloque peut-être les connexions sortantes';
  $m = json_decode($r['body'], true); $m = is_array($m) ? (string)($m['message'] ?? '') : '';
  $aide = [401 => 'jeton refusé ou expiré', 403 => 'limite de requêtes atteinte ou accès refusé : enregistrez un jeton GitHub', 404 => 'dépôt ou dossier introuvable (dépôt privé : jeton nécessaire)'][$r['code']] ?? '';
  return 'HTTP ' . $r['code'] . ($aide !== '' ? ' — ' . $aide : '') . ($m !== '' ? ' (« ' . mb_substr($m, 0, 100) . ' »)' : '');
}
function ks_liste(string $repo, string $dir, array &$cache): ?array {   // [nom => sha] des fichiers du dossier, null si illisible
  $k = $repo . '|' . $dir; if (array_key_exists($k, $cache)) return $cache[$k];
  $r = ks_get($repo, $dir, false); $cache[$k] = null; $cache['!' . $k] = ks_pourquoi($r);
  if ($r['code'] === 200) { $j = json_decode($r['body'], true); if (is_array($j)) { $o = []; foreach ($j as $x) if (is_array($x) && ($x['type'] ?? '') === 'file') $o[(string)$x['name']] = (string)($x['sha'] ?? ''); $cache[$k] = $o; } }
  return $cache[$k];
}
function ks_dest_doc(string $app, string $nom): ?string {   // nom de fichier accepté pour cette application, sinon null
  if (!preg_match('/^[A-Za-z0-9._-]{1,120}\.(pdf|pptx)$/', $nom)) return null;
  return strtolower(explode('-', $nom)[0]) === $app ? $nom : null;
}
function ks_ecrit(string $dest, string $tmp, string $ext): bool {
  $tete = (string)@file_get_contents($tmp, false, null, 0, 5);
  $ok = $ext === 'pdf' ? str_starts_with($tete, '%PDF') : str_starts_with($tete, 'PK');
  if (!$ok || !@rename($tmp, $dest)) { @unlink($tmp); return false; }
  @chmod($dest, 0644); return true;
}
// Actualise une application : renvoie le compte rendu (nouveaux, mis à jour, inchangés, erreurs).
function ks_sync(string $app): array {
  $s = KS_SRC[$app] ?? null; if (!$s) return ['ok' => false, 'err' => 'inconnu'];
  $docs = __DIR__ . '/../assets/docs'; $emd = $docs . '/emails/' . $app;
  if (!is_dir($emd) && !@mkdir($emd, 0755, true)) return ['ok' => false, 'err' => 'ecriture'];
  if (!is_writable($docs) || !is_writable($emd)) return ['ok' => false, 'err' => 'ecriture'];
  $conf = ks_conf(); $shas = $conf['shas'][$app] ?? []; $nv = []; $cache = []; $res = ['nouveaux' => 0, 'maj' => 0, 'inchanges' => 0, 'erreurs' => [], 'ignores' => []];
  $note = function (string $cle, string $sha, bool $existe) use (&$shas, &$res) { $res[$existe ? 'maj' : 'nouveaux']++; $shas[$cle] = $sha; };
  // documents
  foreach ($s['docs'] as $chem) {
    if (preg_match('/\.(pdf|pptx)$/', $chem)) { $dir = dirname($chem); $noms = [basename($chem)]; } else { $dir = $chem; $noms = null; }
    $l = ks_liste($s['repo'], $dir, $cache);
    if ($l === null) { $res['erreurs'][] = "dossier $dir illisible : " . ($cache['!' . $s['repo'] . '|' . $dir] ?? ''); continue; }
    foreach ($noms ?? array_keys($l) as $nom) {
      if (!isset($l[$nom])) { $res['erreurs'][] = "$nom absent"; continue; }
      $d = ks_dest_doc($app, $nom); if ($d === null) continue;
      $cle = 'doc|' . $d; $cible = $docs . '/' . $d;
      if (($shas[$cle] ?? '') === $l[$nom] && is_file($cible)) { $res['inchanges']++; continue; }
      $tmp = $cible . '.tmp' . getmypid(); $r = ks_get($s['repo'], $dir . '/' . $nom, true, $tmp);
      if ($r['code'] !== 200 || !ks_ecrit($cible, $tmp, strtolower(pathinfo($d, PATHINFO_EXTENSION)))) { @unlink($tmp); $res['erreurs'][] = "$nom : échec (" . ks_pourquoi($r) . ")"; continue; }
      $note($cle, $l[$nom], isset($shas[$cle]));
    }
  }
  // e-mails
  [$dossier, $p, $r1, $r2, $ct] = $s['em']; $types = ['premier' => $p, 'direction' => $r1, 'relance' => $r2, 'court' => $ct];
  foreach (KS_LANGS as $lg) {
    $dir = str_replace('{l}', $lg, $dossier); $l = ks_liste($s['repo'], $dir, $cache);
    if ($l === null) { $res['erreurs'][] = "dossier $dir illisible : " . ($cache['!' . $s['repo'] . '|' . $dir] ?? ''); continue; }
    foreach ($types as $ty => $modele) {
      if (!$modele) continue; $nom = str_replace('{l}', $lg, $modele); if (!isset($l[$nom])) continue;
      $ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION)); if (!in_array($ext, ['html', 'txt'], true)) continue;
      $cle = 'mail|' . "$ty-$lg.$ext"; $cible = $emd . "/$ty-$lg.$ext";
      if (($shas[$cle] ?? '') === $l[$nom] && is_file($cible)) { $res['inchanges']++; continue; }
      $r = ks_get($s['repo'], $dir . '/' . $nom, true);
      if ($r['code'] !== 200 || $r['body'] === '' || strlen($r['body']) > 2000000) { $res['erreurs'][] = "$nom : échec (" . ks_pourquoi($r) . ")"; continue; }
      if (preg_match('/github\.io|raw\.githubusercontent/i', $r['body'])) { $res['ignores'][] = "$nom : contient une adresse GitHub"; continue; }
      if (@file_put_contents($cible, $r['body']) === false) { $res['erreurs'][] = "$nom : écriture"; continue; }
      $note($cle, $l[$nom], isset($shas[$cle]));
    }
  }
  $res['erreurs'] = array_values(array_unique($res['erreurs']));
  ks_index();
  store_update('kitsync', function ($c) use ($app, $shas, $res) { $c['shas'][$app] = $shas; $c['maj'][$app] = ['d' => date('c'), 'n' => $res['nouveaux'], 'm' => $res['maj'], 'e' => count($res['erreurs']), 'x' => array_slice($res['erreurs'], 0, 6)]; return $c; }, []);
  $res['ok'] = true; return $res;
}
// Reconstruit l'index des e-mails à partir des fichiers présents (type-langue.ext dans emails/<app>/).
function ks_index(): void {
  $base = __DIR__ . '/../assets/docs/emails'; $idx = [];
  foreach (array_keys(KIT_APPS) as $app) foreach (glob("$base/$app/*.{html,txt}", GLOB_BRACE) ?: [] as $p) {
    if (!preg_match('/^(premier|direction|relance|court)-(fr|en|ar)\.(html|txt)$/', basename($p), $m)) continue;
    $t = (string)file_get_contents($p);
    if ($m[3] === 'html') { $sujet = preg_match('~<title>(.*?)</title>~is', $t, $x) ? html_entity_decode(trim($x[1]), ENT_QUOTES, 'UTF-8') : ''; }
    else { $sujet = preg_match('/^\s*(?:Objet|Subject|الموضوع)\s*:\s*(.+)/u', $t, $x) ? trim($x[1]) : ''; }
    $idx[] = ['app' => $app, 'type' => $m[1], 'lang' => $m[2], 'f' => "$app/" . basename($p), 'sujet' => mb_substr($sujet, 0, 150), 'format' => $m[3]];
  }
  @file_put_contents($base . '/index.json', json_encode($idx, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

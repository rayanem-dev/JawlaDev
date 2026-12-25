<?php
// JawlaDev : fonctions communes (formulaire de contact + panneau d'administration).
// Aucun secret dans ce fichier : le mot de passe vient de _secret.php, créé à la publication à partir du secret GitHub ADMIN_PASSWORD.
declare(strict_types=1);
const MAILBOX_DEFAUT = 'contact@jawladev.com';
const BOITES = ['contact','boutika','darsy','horeca','insaat','pompa','sijil','siraj','domino','nadi'];

function data_dir(): string {
  $d = __DIR__ . '/../_data';
  if (!is_dir($d)) { @mkdir($d, 0750, true); }
  $h = $d . '/.htaccess';
  if (!is_file($h)) { @file_put_contents($h, "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n"); }
  return $d;
}
function json_out($data, int $code = 200): never {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  header('X-Content-Type-Options: nosniff');
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
function body_json(): array {
  $raw = file_get_contents('php://input', false, null, 0, 262144);
  $j = json_decode($raw ?: '', true);
  return is_array($j) ? $j : [];
}
function client_ip(): string { return preg_replace('/[^0-9a-fA-F:.]/', '', $_SERVER['REMOTE_ADDR'] ?? '0'); }
function same_origin(): bool {
  $o = $_SERVER['HTTP_ORIGIN'] ?? '';
  if ($o === '') return true;
  $host = parse_url($o, PHP_URL_HOST) ?: '';
  $mien = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
  return $host === $mien || $host === 'jawladev.com' || $host === 'localhost';
}
// Lecture / écriture JSON sous verrou (un fichier = une table).
function store_read(string $name, $def) {
  $f = data_dir() . "/$name.json";
  if (!is_file($f)) return $def;
  $j = json_decode((string)file_get_contents($f), true);
  return $j === null ? $def : $j;
}
function store_update(string $name, callable $fn, $def) {
  $f = data_dir() . "/$name.json";
  $fp = fopen($f, 'c+');
  if (!$fp) json_out(['ok' => false, 'err' => 'stockage'], 500);
  flock($fp, LOCK_EX);
  $cur = json_decode((string)stream_get_contents($fp), true);
  if ($cur === null) $cur = $def;
  $new = $fn($cur);
  ftruncate($fp, 0); rewind($fp);
  fwrite($fp, json_encode($new, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
  fflush($fp); flock($fp, LOCK_UN); fclose($fp);
  return $new;
}
// Limite de débit par adresse : $max actions par $fenetre secondes.
function limite(string $cle, int $max, int $fenetre): bool {
  $ok = true;
  store_update('limites', function ($t) use ($cle, $max, $fenetre, &$ok) {
    $now = time(); $k = $cle . '|' . client_ip();
    foreach ($t as $kk => $v) { $t[$kk] = array_values(array_filter($v, fn($x) => $x > $now - 86400)); if (!$t[$kk]) unset($t[$kk]); }
    $l = array_values(array_filter($t[$k] ?? [], fn($x) => $x > $now - $fenetre));
    if (count($l) >= $max) { $ok = false; } else { $l[] = $now; }
    $t[$k] = $l; return $t;
  }, []);
  return $ok;
}
function propre(string $s, int $max): string {
  $s = str_replace("\0", '', $s);
  $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? '';
  return mb_substr(trim($s), 0, $max);
}
function une_ligne(string $s, int $max): string { return propre(preg_replace('/[\r\n]+/', ' ', $s) ?? '', $max); }
function email_ok(string $e): bool { return strlen($e) <= 120 && filter_var($e, FILTER_VALIDATE_EMAIL) !== false; }

function envoyer_mail(string $de, string $a, string $sujet, string $texte, string $reponse = '', string $cc = ''): bool {
  $h = ['MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64',
        'From: JawlaDev <' . $de . '>', 'X-Mailer: JawlaDev'];
  if ($reponse !== '' && email_ok($reponse)) $h[] = 'Reply-To: ' . $reponse;
  if ($cc !== '' && email_ok($cc)) $h[] = 'Cc: ' . $cc;
  $subj = '=?UTF-8?B?' . base64_encode($sujet) . '?=';
  return @mail($a, $subj, chunk_split(base64_encode($texte)), implode("\r\n", $h), '-f' . $de);
}
function ajouter_prospect(array $p): array {
  $res = [];
  store_update('prospects', function ($l) use ($p, &$res) {
    $now = date('c');
    $res = array_merge(['id' => bin2hex(random_bytes(6)), 'nom' => '', 'societe' => '', 'email' => '', 'tel' => '', 'app' => '', 'statut' => 'nouveau',
      'source' => 'manuel', 'notes' => '', 'cree' => $now, 'maj' => $now, 'archive' => false, 'historique' => [], 'lang' => '', 'origine' => '', 'seq' => null, 'packs' => [], 'optout' => false], $p);
    array_unshift($l, $res);
    return array_slice($l, 0, 5000);
  }, []);
  return $res;
}

// Réglages des formulaires (panneau d'administration) : général + un par application.
function form_conf(): array {
  $c = store_read('formconfig', []);
  return is_array($c) ? $c : [];
}
function form_regle(array $c, string $app): array {
  $g = $c['general'] ?? []; $a = ($app !== '' && isset($c['apps'][$app])) ? $c['apps'][$app] : [];
  return [
    'actif' => ($a['actif'] ?? true) !== false && ($g['actif'] ?? true) !== false,
    'to' => (string)(($a['to'] ?? '') ?: ($g['to'] ?? '') ?: MAILBOX_DEFAUT),
    'cc' => (string)(($a['cc'] ?? '') ?: ($g['cc'] ?? '')),
    'prefix' => (string)(($a['prefix'] ?? '') ?: 'Contact vitrine'),
    'auto' => !empty($a['auto']) || (!isset($a['auto']) && !empty($g['auto'])),
    'auto_txt' => (string)(($a['auto_txt'] ?? '') ?: ($g['auto_txt'] ?? '')),
  ];
}

// Liens signés vers les documents commerciaux (assets/docs/ n'est plus accessible directement).
function cle_liens(): string {
  $f = __DIR__ . '/_secret.php';
  $s = is_file($f) ? (require $f) : [];
  return is_array($s) ? (string)($s['key'] ?? '') : '';
}
function doc_ok(string $f): bool { return (bool)preg_match('/^[A-Za-z0-9._-]{1,120}\.(pptx|pdf|docx|xlsx)$/', $f) && is_file(__DIR__ . '/../assets/docs/' . $f); }
function doc_signe(string $f, int $exp): string { return hash_hmac('sha256', $f . '|' . $exp, cle_liens()); }

function servir_doc(string $f, bool $inline = false): never {
  $types = ['pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'pdf' => 'application/pdf',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
  $path = __DIR__ . '/../assets/docs/' . $f;
  header('Content-Type: ' . $types[strtolower(pathinfo($f, PATHINFO_EXTENSION))]);
  header('Content-Disposition: ' . ($inline && str_ends_with(strtolower($f), '.pdf') ? 'inline' : 'attachment') . '; filename="' . $f . '"');
  header('Content-Length: ' . filesize($path)); header('Cache-Control: private, no-store'); header('X-Content-Type-Options: nosniff');
  readfile($path); exit;
}

// Réglage du bouton WhatsApp de la vitrine (api/wa.php, panneau → Réglages → WhatsApp).
function wa_conf(): array {
  $c = store_read('whatsapp', []); $c = is_array($c) ? $c : [];
  $num = preg_replace('/\D/', '', (string)($c['numero'] ?? ''));
  $def = ['fr' => 'Bonjour, je souhaite des informations sur {app}.', 'en' => 'Hello, I would like information about {app}.', 'ar' => 'مرحبًا، أودّ الحصول على معلومات حول {app}.'];
  $m = []; foreach ($def as $l => $d) { $t = trim((string)($c['msg'][$l] ?? '')); $m[$l] = $t !== '' ? mb_substr($t, 0, 200) : $d; }
  return ['actif' => !empty($c['actif']) && strlen($num) >= 8 && strlen($num) <= 15, 'numero' => $num, 'flottant' => !array_key_exists('flottant', $c) || !empty($c['flottant']), 'msg' => $m];
}
// ---------- thème saisonnier de la vitrine (assets/saison.js) ----------
const SA_FETES = ['hegire', 'achoura', 'mawlid', 'ramadan', 'fitr', 'adha', 'nov1', 'juil5', 'nouvelan', 'yennayer', 'hiver'];
function sa_conf(): array {
  $c = store_read('saison', []); $c = is_array($c) ? $c : [];
  $f = []; foreach (SA_FETES as $id) { $r = is_array($c['fetes'][$id] ?? null) ? $c['fetes'][$id] : [];
    $o = []; if (array_key_exists('actif', $r) && !$r['actif']) $o['actif'] = false;
    $du = (string)($r['du'] ?? ''); $au = (string)($r['au'] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $du) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $au) && $du <= $au) { $o['du'] = $du; $o['au'] = $au; }
    if ($o) $f[$id] = $o; }
  $force = (string)($c['force'] ?? '');
  return ['actif' => !array_key_exists('actif', $c) || !empty($c['actif']), 'force' => ($force === 'off' || in_array($force, SA_FETES, true)) ? $force : '',
    'decalage' => max(-3, min(3, (int)($c['decalage'] ?? 0))), 'neige' => !array_key_exists('neige', $c) || !empty($c['neige']), 'guirlande' => !array_key_exists('guirlande', $c) || !empty($c['guirlande']), 'fetes' => (object)$f];
}

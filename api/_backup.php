<?php
// Sauvegardes : code (zip) et base MySQL (dump .sql.gz) de chaque site, depuis le panneau ou par tâche planifiée.
declare(strict_types=1);
const SITES_BK = ['vitrine' => 'Vitrine JawlaDev', 'siraj' => 'Siraj', 'insaat' => 'Insaat', 'darsy' => 'Darsy+', 'horeca' => 'Tamwin', 'sijil' => 'Sijil', 'boutika' => 'Boutika', 'pompa' => 'Pompa', 'mahd' => 'Mahd', 'domino' => 'Domino', 'jana' => 'Jana (administration)', 'nadi' => 'Nadi', 'sila' => 'Sila', 'lamsa' => 'Lamsa', 'madar' => 'Madar', 'jard' => 'Jard'];
const BK_RE = '/^([a-z0-9]+)__(\d{8}-\d{6})__(code|db|avant)__([a-f0-9]{6})\.(zip|sql\.gz)$/';

function bk_docroot(): string { return rtrim(str_replace('\\', '/', (string)realpath(__DIR__ . '/..')), '/'); }
function bk_home(): string { return dirname(bk_docroot()); }
// Dossier des sauvegardes : de préférence hors du dossier web ; sinon _data/backups (interdit d'accès).
function bk_dir(): string {
  $out = bk_home() . '/_jawladev-backups';
  if (!is_dir($out)) @mkdir($out, 0750, true);
  if (is_dir($out) && is_writable($out)) return $out;
  $in = bk_docroot() . '/_data/backups';
  if (!is_dir($in)) @mkdir($in, 0750, true);
  @file_put_contents($in . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
  return $in;
}
function bk_dehors(): bool { return strpos(bk_dir(), bk_docroot() . '/') !== 0; }

// ---- chiffrement des mots de passe de base (clé dérivée du secret du panneau) ----
function bk_cle(): string { $k = cle_liens(); if ($k === '') throw new RuntimeException('Panneau non configuré (secret manquant).'); return hash('sha256', 'bk|' . $k, true); }
function bk_chiffre(string $p): string { $iv = random_bytes(12); $tag = ''; $c = openssl_encrypt($p, 'aes-256-gcm', bk_cle(), OPENSSL_RAW_DATA, $iv, $tag); return base64_encode($iv . $tag . $c); }
function bk_dechiffre(string $s): string {
  $b = base64_decode($s, true); if ($b === false || strlen($b) < 29) return '';
  $r = openssl_decrypt(substr($b, 28), 'aes-256-gcm', bk_cle(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
  return $r === false ? '' : $r;
}

// ---- réglages ----
function bk_conf(): array {
  $c = store_read('backupconf', []);
  $c = is_array($c) ? $c : [];
  $c['keep'] = max(1, min(60, (int)($c['keep'] ?? 30)));
  $c['sites'] = is_array($c['sites'] ?? null) ? $c['sites'] : [];
  if (empty($c['sites']['vitrine']['dossier'])) $c['sites']['vitrine']['dossier'] = bk_docroot();
  return $c;
}
function bk_site(string $id): array {
  if (!isset(SITES_BK[$id])) throw new RuntimeException('Site inconnu.');
  $s = bk_conf()['sites'][$id] ?? [];
  return ['dossier' => (string)($s['dossier'] ?? ''), 'fichiers' => !empty($s['fichiers']),
          'db' => ['host' => (string)($s['db']['host'] ?? ''), 'name' => (string)($s['db']['name'] ?? ''), 'user' => (string)($s['db']['user'] ?? ''), 'pass' => (string)($s['db']['pass'] ?? '')]];
}
// Un dossier de site doit être sous le compte d'hébergement, exister, et ne pas être le compte entier ni le dossier des sauvegardes.
function bk_dossier_ok(string $p): string {
  $r = realpath($p); if ($r === false || !is_dir($r)) throw new RuntimeException('Dossier introuvable : ' . $p);
  $r = rtrim(str_replace('\\', '/', $r), '/'); $h = bk_home();
  if ($r === $h || strpos($r . '/', $h . '/') !== 0) throw new RuntimeException('Dossier hors du compte d\'hébergement.');
  if (strpos($r . '/', bk_dir() . '/') === 0 || strpos(bk_dir() . '/', $r . '/') === 0 && $r !== bk_docroot()) throw new RuntimeException('Dossier invalide.');
  return $r;
}
function bk_candidats(string $id): array {
  $h = bk_home(); $d = bk_docroot(); $c = [];
  foreach (["$h/$id.jawladev.com", "$h/$id", "$h/public_html/$id", "$h/$id.jawladev.com/public_html", "$h/domains/$id.jawladev.com/public_html", "$d/$id", "$h/public_html/$id.jawladev.com"] as $p)
    if (is_dir($p)) $c[] = rtrim(str_replace('\\', '/', (string)realpath($p)), '/');
  return array_values(array_unique($c));
}
function bk_dossiers_compte(): array {
  $o = []; foreach (@scandir(bk_home()) ?: [] as $n) if ($n[0] !== '.' && is_dir(bk_home() . '/' . $n) && count($o) < 80) $o[] = $n; return $o;
}

// ---- détection des accès à la base dans le dossier du site (Laravel .env ou fichier config PHP) ----
function bk_detecte_db(string $dossier): ?array {
  $lire = function (string $f): string { return (is_file($f) && filesize($f) < 300000) ? (string)file_get_contents($f) : ''; };
  $env = $lire("$dossier/.env");
  if ($env !== '' && preg_match('/^DB_DATABASE=(.+)$/m', $env)) {
    $g = function ($k) use ($env) {
      if (!preg_match('/^' . $k . '=(.*)$/m', $env, $m)) return '';
      $v = trim($m[1], " \t\r");
      if (strlen($v) >= 2 && $v[0] === '"' && substr($v, -1) === '"') return str_replace(['\\"', '\\\\'], ['"', '\\'], substr($v, 1, -1));
      return trim($v, "'");
    };
    return ['host' => $g('DB_HOST') ?: 'localhost', 'name' => $g('DB_DATABASE'), 'user' => $g('DB_USERNAME'), 'pass' => $g('DB_PASSWORD')];
  }
  $fichiers = [];
  foreach (['config.php', 'php/config.php', 'inc/config.php', 'php/inc/config.php', 'public/config.php', 'config/config.php', 'api/config.php', 'includes/config.php', 'php/public/config.php'] as $f) $fichiers[] = "$dossier/$f";
  foreach (['', 'php/', 'inc/', 'php/inc/'] as $sub) foreach (@glob("$dossier/{$sub}config*.php") ?: [] as $f) $fichiers[] = $f;
  foreach (array_unique($fichiers) as $f) {
    $t = $lire($f); if ($t === '') continue;
    $v = function (array $cles) use ($t) { foreach ($cles as $k) { if (preg_match('/[\'"]' . $k . '[\'"]\s*(?:=>|,)\s*[\'"]([^\'"]*)[\'"]/i', $t, $m)) return $m[1]; } return ''; };
    $name = $v(['DB_NAME', 'DB_DATABASE', 'dbname', 'database', 'name']); $user = $v(['DB_USER', 'DB_USERNAME', 'username', 'user']);
    if ($name !== '' && $user !== '') return ['host' => $v(['DB_HOST', 'host']) ?: 'localhost', 'name' => $name, 'user' => $user, 'pass' => $v(['DB_PASS', 'DB_PASSWORD', 'password', 'pass'])];
  }
  return null;
}

// ---- liste, nettoyage ----
function bk_liste(?string $site = null): array {
  $o = [];
  foreach (@scandir(bk_dir()) ?: [] as $f) if (preg_match(BK_RE, $f, $m) && ($site === null || $m[1] === $site)) {
    $d = DateTime::createFromFormat('Ymd-His', $m[2]);
    $o[] = ['nom' => $f, 'site' => $m[1], 'date' => $d ? $d->format('c') : '', 'type' => $m[3], 'taille' => (int)@filesize(bk_dir() . '/' . $f)];
  }
  usort($o, fn($a, $b) => strcmp($b['date'], $a['date']));
  return $o;
}
function bk_nettoie(string $site): void {
  $keep = bk_conf()['keep'];
  foreach (['code', 'db', 'avant'] as $t) {
    $l = array_values(array_filter(bk_liste($site), fn($x) => $x['type'] === $t));
    foreach (array_slice($l, $t === 'avant' ? 3 : $keep) as $x) @unlink(bk_dir() . '/' . $x['nom']);
  }
}
function bk_nom(string $id, string $type): string { return bk_dir() . "/{$id}__" . date('Ymd-His') . "__{$type}__" . bin2hex(random_bytes(3)); }

// ---- sauvegarde du code (zip) ----
function bk_zip(string $id, string $type = 'code'): array {
  @set_time_limit(600); @ini_set('memory_limit', '512M');
  if (!class_exists('ZipArchive')) throw new RuntimeException('Extension zip absente du serveur.');
  $s = bk_site($id); $src = bk_dossier_ok($s['dossier']);
  $dest = bk_nom($id, $type) . '.zip';
  $excl = ['.git/', 'node_modules/', 'storage/logs/', 'storage/framework/cache/', 'storage/framework/sessions/', 'storage/framework/views/', '_data/backups/', 'cache/', 'tmp/'];
  if (!$s['fichiers']) { $excl[] = 'storage/app/'; $excl[] = 'public/storage/'; $excl[] = 'storage/uploads/'; }
  $z = new ZipArchive; if ($z->open($dest, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Création du zip impossible.');
  $n = 0; $total = 0; $cap = 1500 * 1024 * 1024; $bd = bk_dir();
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LEAVES_ONLY);
  foreach ($it as $f) {
    if ($f->isLink() || !$f->isFile()) continue;
    $abs = str_replace('\\', '/', $f->getPathname());
    if (strpos($abs, $bd . '/') === 0) continue;
    $rel = ltrim(substr($abs, strlen($src)), '/');
    foreach ($excl as $e) if (strpos($rel . '/', $e) === 0 || strpos($rel, $e) === 0) continue 2;
    $sz = $f->getSize(); if ($sz > 300 * 1024 * 1024) continue;
    $total += $sz; if ($total > $cap) { $z->close(); @unlink($dest); throw new RuntimeException('Site trop volumineux (> 1,5 Go) : décochez « inclure les fichiers envoyés ».'); }
    $z->addFile($abs, $rel);
    if (++$n % 150 === 0) { $z->close(); if ($z->open($dest) !== true) throw new RuntimeException('Zip interrompu.'); }   // évite la limite de fichiers ouverts
  }
  if ($z->close() === false || !is_file($dest)) throw new RuntimeException('Écriture du zip impossible (espace disque ?).');
  if ($n === 0) { @unlink($dest); throw new RuntimeException('Aucun fichier à sauvegarder dans ce dossier.'); }
  return ['nom' => basename($dest), 'fichiers' => $n, 'taille' => (int)filesize($dest)];
}

// ---- sauvegarde de la base MySQL (dump SQL compressé, en PHP pur : pas besoin de mysqldump) ----
function bk_dump(string $id): array {
  @set_time_limit(900); @ini_set('memory_limit', '512M');
  $s = bk_site($id); $db = $s['db'];
  if ($db['name'] === '' || $db['user'] === '') throw new RuntimeException('Accès à la base non renseignés.');
  $pdo = new PDO('mysql:host=' . ($db['host'] ?: 'localhost') . ';dbname=' . $db['name'] . ';charset=utf8mb4', $db['user'], bk_dechiffre($db['pass']),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false]);
  $dest = bk_nom($id, 'db') . '.sql.gz'; $gz = gzopen($dest, 'wb6'); if (!$gz) throw new RuntimeException('Création du fichier impossible.');
  $w = function (string $t) use ($gz) { gzwrite($gz, $t); };
  $w("-- Sauvegarde JawlaDev : $id · " . date('c') . "\n-- Base : {$db['name']}\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
  $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
  $nl = 0;
  foreach ($tables as $row) {
    $t = $row[0]; $q = '`' . str_replace('`', '``', $t) . '`';
    $cr = $pdo->query("SHOW CREATE TABLE $q")->fetch(PDO::FETCH_NUM);
    $w("DROP TABLE IF EXISTS $q;\n" . $cr[1] . ";\n\n");
    $st = $pdo->query("SELECT * FROM $q"); $batch = []; 
    $flush = function () use (&$batch, $q, $w) { if ($batch) { $w("INSERT INTO $q VALUES " . implode(",\n", $batch) . ";\n"); $batch = []; } };
    while ($r = $st->fetch(PDO::FETCH_NUM)) {
      $vals = [];
      foreach ($r as $v) {
        if ($v === null) $vals[] = 'NULL';
        elseif (is_int($v) || is_float($v)) $vals[] = (string)$v;
        elseif (!mb_check_encoding($v, 'UTF-8')) $vals[] = '0x' . bin2hex($v);
        else $vals[] = $pdo->quote($v);
      }
      $batch[] = '(' . implode(',', $vals) . ')'; $nl++;
      if (count($batch) >= 200) $flush();
    }
    $flush(); $st->closeCursor(); $w("\n");
  }
  $w("SET FOREIGN_KEY_CHECKS=1;\n-- Fin : " . count($tables) . " tables, $nl lignes\n"); gzclose($gz);
  return ['nom' => basename($dest), 'tables' => count($tables), 'lignes' => $nl, 'taille' => (int)filesize($dest)];
}

// ---- restauration du code : sauvegarde de sécurité d'abord, puis remplacement des fichiers du zip ----
function bk_restaure(string $nom): array {
  if (!preg_match(BK_RE, $nom, $m) || $m[3] === 'db') throw new RuntimeException('Sauvegarde de code invalide.');
  $f = bk_dir() . '/' . $nom; if (!is_file($f)) throw new RuntimeException('Sauvegarde introuvable.');
  $id = $m[1]; $dossier = bk_dossier_ok(bk_site($id)['dossier']);
  $avant = bk_zip($id, 'avant');
  $z = new ZipArchive; if ($z->open($f) !== true) throw new RuntimeException('Zip illisible.');
  $n = 0;
  for ($i = 0; $i < $z->numFiles; $i++) {
    $e = $z->getNameIndex($i);
    if ($e === false || substr($e, -1) === '/' || strpos($e, '..') !== false || $e[0] === '/' || strpos($e, ':') !== false) continue;
    $to = $dossier . '/' . $e; $dir = dirname($to);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $in = $z->getStream($e); if (!$in) continue;
    $out = @fopen($to, 'wb'); if (!$out) { fclose($in); continue; }
    stream_copy_to_stream($in, $out); fclose($in); fclose($out); $n++;
  }
  $z->close();
  return ['restaures' => $n, 'avant' => $avant['nom']];
}

// ---- sauvegarde complète d'un site (code + base si renseignée), avec nettoyage ----
function bk_site_tout(string $id): array {
  $s = bk_site($id); $r = ['site' => $id, 'code' => null, 'db' => null, 'erreurs' => []];
  if ($s['dossier'] !== '') { try { $r['code'] = bk_zip($id); } catch (Throwable $e) { $r['erreurs'][] = 'Code : ' . $e->getMessage(); } }
  else $r['erreurs'][] = 'Code : dossier du site non renseigné.';
  if ($s['db']['name'] !== '') { try { $r['db'] = bk_dump($id); } catch (Throwable $e) { $r['erreurs'][] = 'Base : ' . $e->getMessage(); } }
  bk_nettoie($id);
  return $r;
}
function bk_jeton_cron(): string { return hash_hmac('sha256', 'backup-cron', cle_liens()); }

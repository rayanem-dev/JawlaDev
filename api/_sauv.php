<?php
// Sauvegardes des applications multisites (docs/SAUVEGARDES-MULTISITES.md) : la console centralise le programmateur (minuit, heure d'Alger),
// affiche toutes les sauvegardes, télécharge (lien à usage unique donné par l'application) et restaure pour le support.
// Les applications gardent leurs fichiers et appliquent la rotation ; la console ne stocke que l'état et le dernier résultat.
declare(strict_types=1);

const SV_TYPES = ['auto', 'manuelle', 'avant_restauration'];
const SV_PORTEES = ['espace', 'editeur', 'solo'];

function sv_conf(): array {
  $c = store_read('sauvconf', []); $c = is_array($c) ? $c : [];
  $h = (string)($c['heure'] ?? '00:00');
  return ['actif' => !array_key_exists('actif', $c) || !empty($c['actif']), 'heure' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h) ? $h : '00:00'];
}
function sv_jeton_cron(): string { return hash_hmac('sha256', 'sauv-cron', cle_liens()); }
function sv_txt($v, int $n): string { return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)$v)), 0, $n); }
function sv_id_ok(string $id): bool { return (bool)preg_match('/^[A-Za-z0-9_.\-]{1,80}$/', $id); }
function sv_date($v): string { return preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$v) ? sv_txt($v, 32) : ''; }

// Ne garde que les champs du contrat (une application ne peut rien injecter d'autre dans le panneau).
function sv_normalise(array $j): array {
  $l = [];
  foreach (array_slice(is_array($j['sauvegardes'] ?? null) ? $j['sauvegardes'] : [], 0, 1500) as $x) {
    if (!is_array($x) || !sv_id_ok((string)($x['id'] ?? ''))) continue;
    $l[] = ['id' => (string)$x['id'], 'espace' => sv_txt($x['espace'] ?? '', 80),
      'type' => in_array($x['type'] ?? '', SV_TYPES, true) ? $x['type'] : 'auto', 'portee' => in_array(($x['portee'] ?? '') === 'application' ? 'editeur' : ($x['portee'] ?? ''), SV_PORTEES, true) ? (($x['portee'] ?? '') === 'application' ? 'editeur' : $x['portee']) : 'espace',
      'date' => sv_date($x['date'] ?? ''), 'taille' => is_numeric($x['taille'] ?? null) ? max(0, (int)$x['taille']) : null,
      'sha256' => preg_match('/^[a-f0-9]{64}$/', (string)($x['sha256'] ?? '')) ? $x['sha256'] : '', 'version_app' => sv_txt($x['version_app'] ?? '', 30),
      'statut' => sv_txt($x['statut'] ?? 'ok', 20), 'garde' => ($x['garde'] ?? '') === 'mensuelle' ? 'mensuelle' : 'quotidienne'];
  }
  return ['liste' => $l, 'derniere_ok' => sv_date($j['derniere_ok'] ?? ''), 'prochaine' => sv_date($j['prochaine'] ?? '')];
}

// Lecture d'une application (cache 2 minutes). $forcer = relire maintenant.
function sv_lire(string $app, bool $forcer = false): array {
  $cache = store_read('sauvcache', []); $cache = is_array($cache) ? $cache : [];
  $c = $cache[$app] ?? null;
  if (!$forcer && is_array($c) && ($c['t'] ?? 0) > time() - 120) return $c['r'];
  $r = ap_appel($app, '/jawla-admin/v1/sauvegardes');
  $r = $r['ok'] ? ['ok' => true] + sv_normalise($r['data']) : ['ok' => false, 'err' => $r['err'] ?? 'erreur'];
  store_update('sauvcache', function ($o) use ($app, $r) { $o = is_array($o) ? $o : []; $o[$app] = ['t' => time(), 'r' => $r]; return $o; }, []);
  return $r;
}
function sv_etat(bool $forcer = false): array {
  $conf = ap_conf_etat(); $run = store_read('sauvetat', []); $run = is_array($run) ? $run : []; $out = [];
  foreach (AP_APPS as $id => $nom) {
    if (empty($conf[$id])) { $out[$id] = ['nom' => $nom, 'conf' => false]; continue; }
    $out[$id] = ['nom' => $nom, 'conf' => true, 'lu' => sv_lire($id, $forcer), 'derniere' => $run[$id] ?? null];
  }
  return $out;
}

// Lancer une sauvegarde (la prochaine heure comme à la demande). L'application la fait ; la requête peut être longue.
function sv_lancer(string $app, string $espace, string $type): array {
  if ($espace !== 'tous' && !sv_id_ok($espace)) return ['ok' => false, 'err' => 'espace'];
  if (!in_array($type, ['auto', 'manuelle'], true)) return ['ok' => false, 'err' => 'type'];
  $r = ap_appel($app, '/jawla-admin/v1/sauvegarde', ['espace' => $espace, 'type' => $type], bin2hex(random_bytes(12)), 240);
  sv_lire($app, true);
  return $r['ok'] ? ['ok' => true, 'n' => (int)($r['data']['n'] ?? 1)] : $r;
}
// Lien de téléchargement à usage unique (5 minutes), fourni par l'application : on ne relaie jamais le fichier.
function sv_lien(string $app, string $id): array {
  if (!sv_id_ok($id)) return ['ok' => false, 'err' => 'id'];
  $r = ap_appel($app, '/jawla-admin/v1/sauvegardes/' . rawurlencode($id) . '/fichier');
  if (!$r['ok']) return $r;
  $u = (string)($r['data']['url'] ?? '');
  $h = (string)parse_url($u, PHP_URL_HOST); $base = (string)parse_url(ap_url($app, '/'), PHP_URL_HOST);
  if (!preg_match('#^https?://#', $u) || $h === '' || $h !== $base) return ['ok' => false, 'err' => 'lien'];   // le lien doit rester sur l'adresse de l'application
  return ['ok' => true, 'url' => $u, 'expire' => sv_txt($r['data']['expire_le'] ?? $r['data']['expire'] ?? '', 40), 'taille' => (int)($r['data']['taille'] ?? 0)];
}
function sv_restaurer(string $app, string $id, string $espace, string $confirme): array {
  if (!sv_id_ok($id) || !sv_id_ok($espace) || $confirme === '') return ['ok' => false, 'err' => 'valeurs'];
  $r = ap_appel($app, '/jawla-admin/v1/restauration', ['id' => $id, 'espace' => $espace, 'confirme' => $confirme], bin2hex(random_bytes(12)), 300);
  sv_lire($app, true);
  return $r['ok'] ? ['ok' => true, 'avant' => sv_txt($r['data']['avant'] ?? '', 80)] : $r;
}

// Fuseau d'Alger (UTC+1 sans heure d'été) : date du jour, minutes depuis minuit.
function sv_alger(): array { $t = new DateTime('now', new DateTimeZone('Africa/Algiers')); return [$t->format('Y-m-d'), (int)$t->format('H') * 60 + (int)$t->format('i')]; }

// Tâche planifiée (toutes les 15 minutes) : lance les sauvegardes automatiques une fois par jour, à l'heure réglée, avec jusqu'à 3 essais espacés de 30 minutes.
function sv_cron(bool $force = false): array {
  $conf = sv_conf(); [$jour, $min] = sv_alger();
  if (!$force) {
    if (!$conf['actif']) return ['ok' => true, 'action' => 'inactif'];
    [$h, $m] = array_map('intval', explode(':', $conf['heure']));
    if ($min < $h * 60 + $m) return ['ok' => true, 'action' => 'pas_encore'];
  }
  $etat = store_read('sauvetat', []); $etat = is_array($etat) ? $etat : []; $res = []; $conf_cle = ap_conf_etat();
  foreach (AP_APPS as $id => $nom) {
    if (empty($conf_cle[$id])) continue;
    $e = $etat[$id] ?? [];
    if (!$force) {
      if (($e['jour'] ?? '') === $jour && !empty($e['ok'])) continue;                       // déjà fait aujourd'hui
      if (($e['jour'] ?? '') === $jour && (int)($e['essais'] ?? 0) >= 3) continue;           // 3 essais déjà tentés
      if (($e['jour'] ?? '') === $jour && ($e['t'] ?? 0) > time() - 1800) continue;          // attendre 30 min entre deux essais
    }
    $r = sv_lancer($id, 'tous', 'auto');
    $essais = (($e['jour'] ?? '') === $jour ? (int)($e['essais'] ?? 0) : 0) + 1;
    $etat[$id] = ['jour' => $jour, 't' => time(), 'd' => date('c'), 'ok' => !empty($r['ok']), 'err' => $r['ok'] ? '' : (string)($r['err'] ?? 'erreur'), 'essais' => $essais];
    $res[$id] = $etat[$id];
    jr_log($r['ok'] ? 'sauvegarde_auto' : 'sauvegarde_auto_echec', $id . ($r['ok'] ? '' : ' ' . ($r['err'] ?? '')));
  }
  store_update('sauvetat', function ($o) use ($etat) { return $etat; }, []);
  $echecs = array_filter($res, fn($x) => !$x['ok'] && $x['essais'] >= 3);
  if ($echecs) {   // alerte e-mail une fois les 3 essais épuisés
    $txt = "La sauvegarde automatique de minuit a échoué après 3 essais pour : " . implode(', ', array_map(fn($k) => AP_APPS[$k] . ' (' . $echecs[$k]['err'] . ')', array_keys($echecs))) . ".\n\nVoir le panneau → Réglages → Sauvegardes des applications.";
    envoyer_mail('contact@jawladev.com', 'contact@jawladev.com', 'Sauvegardes : échec', $txt);
  }
  return ['ok' => true, 'action' => 'fait', 'res' => $res];
}

// Alertes pour « À faire maintenant » : échec du dernier passage ou aucune sauvegarde automatique réussie depuis plus de 26 h.
function sv_alertes(): array {
  $conf = ap_conf_etat(); $run = store_read('sauvetat', []); $cache = store_read('sauvcache', []); $out = [];
  foreach (AP_APPS as $id => $nom) {
    if (empty($conf[$id])) continue;
    $e = is_array($run) ? ($run[$id] ?? null) : null; $r = is_array($cache) ? ($cache[$id]['r'] ?? null) : null;
    if (is_array($e) && empty($e['ok'])) { $out[] = [$id, $nom . ' : sauvegarde automatique en échec (' . ($e['err'] ?? 'erreur') . ')']; continue; }
    $der = is_array($r) && !empty($r['ok']) ? ($r['derniere_ok'] ?? '') : '';
    if ($der !== '' && strtotime($der) < time() - 26 * 3600) $out[] = [$id, $nom . ' : aucune sauvegarde automatique depuis plus de 26 h'];
  }
  return $out;
}

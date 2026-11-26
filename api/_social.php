<?php
// Réseaux sociaux : comptes liés (Telegram pour l'instant), publications et calendrier éditorial.
declare(strict_types=1);
const SOC_RESEAUX = ['telegram', 'facebook', 'instagram', 'linkedin', 'tiktok', 'youtube'];
const SOC_AUTO = ['telegram'];   // réseaux publiés automatiquement ; les autres sont préparés (texte, visuel, rappel) puis marqués « fait » à la main

function soc_dir(): string { return __DIR__ . '/../assets/docs/social'; }
function soc_img_ok(string $k): bool { return (bool)preg_match('#^(siraj|sijil|darsy)/((f\d{1,2}-)?(carre|story|paysage))-(fr|en|ar)\.jpg$#', $k) && is_file(soc_dir() . '/' . $k); }
function soc_video_ok(string $k): bool { return (bool)preg_match('#^[a-z]{3,10}-(fr|en|ar)\.mp4$#', $k) && is_file(__DIR__ . '/../assets/video/' . $k); }
function soc_media_chemin(?array $m): ?string {
  if (!$m) return null;
  if (($m['type'] ?? '') === 'image' && soc_img_ok((string)($m['key'] ?? ''))) return soc_dir() . '/' . $m['key'];
  if (($m['type'] ?? '') === 'video' && soc_video_ok((string)($m['key'] ?? ''))) return __DIR__ . '/../assets/video/' . $m['key'];
  return null;
}
function soc_texte(array $p, string $net): string {
  $lien = SITE_URL . '/' . ($net !== '' ? '?s=' . $net : '') . (($p['prod'] ?? '') !== '' ? '#' . $p['prod'] : '');
  return str_replace('{lien}', $lien, (string)($p['texte'] ?? ''));
}

// ---- comptes (le jeton est chiffré comme les mots de passe de base de données) ----
function soc_comptes(): array { $c = store_read('comptes', []); return is_array($c) ? $c : []; }
function tg_conf(): array { $t = soc_comptes()['telegram'] ?? []; return ['token' => !empty($t['token']) ? bk_dechiffre((string)$t['token']) : '', 'chat' => (string)($t['chat'] ?? '')]; }

// ---- Telegram (Bot API) ----
function tg_api(string $token, string $methode, array $champs = [], array $fichiers = []): array {
  if (!function_exists('curl_init')) return [false, 'curl absent'];
  $base = getenv('JD_TG_API') ?: 'https://api.telegram.org';   // la variable ne sert qu'aux tests locaux
  $c = curl_init("$base/bot$token/$methode");
  foreach ($fichiers as $k => $chemin) $champs[$k] = new CURLFile($chemin);
  curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $champs, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_CONNECTTIMEOUT => 8]);
  $r = curl_exec($c); $err = curl_error($c); curl_close($c);
  if ($r === false) return [false, $err ?: 'réseau'];
  $j = json_decode((string)$r, true);
  if (!is_array($j)) return [false, 'réponse illisible'];
  return !empty($j['ok']) ? [true, $j['result'] ?? []] : [false, (string)($j['description'] ?? 'refusé')];
}
function tg_publier(array $p): array {
  $c = tg_conf(); if ($c['token'] === '' || $c['chat'] === '') return [false, 'Telegram non configuré'];
  $txt = soc_texte($p, 'telegram'); $m = $p['media'] ?? null; $f = soc_media_chemin($m);
  if ($f && ($m['type'] ?? '') === 'image') { $long = mb_strlen($txt) > 1000;
    [$ok, $r] = tg_api($c['token'], 'sendPhoto', ['chat_id' => $c['chat']] + ($long ? [] : ['caption' => $txt]), ['photo' => $f]);
    if ($ok && $long) [$ok, $r] = tg_api($c['token'], 'sendMessage', ['chat_id' => $c['chat'], 'text' => $txt]);
    return [$ok, $ok ? '' : (string)$r]; }
  if ($f && ($m['type'] ?? '') === 'video') { $long = mb_strlen($txt) > 1000;
    [$ok, $r] = tg_api($c['token'], 'sendVideo', ['chat_id' => $c['chat'], 'supports_streaming' => 'true'] + ($long ? [] : ['caption' => $txt]), ['video' => $f]);
    if ($ok && $long) [$ok, $r] = tg_api($c['token'], 'sendMessage', ['chat_id' => $c['chat'], 'text' => $txt]);
    return [$ok, $ok ? '' : (string)$r]; }
  [$ok, $r] = tg_api($c['token'], 'sendMessage', ['chat_id' => $c['chat'], 'text' => $txt]);
  return [$ok, $ok ? '' : (string)$r];
}

// ---- publications ----
function soc_posts(): array { $l = store_read('posts', []); return is_array($l) ? $l : []; }
// Publie un post sur ses réseaux automatiques ; les autres restent « à faire » jusqu'à confirmation manuelle.
function soc_publier(string $id): array {
  $res = null;
  foreach (soc_posts() as $p) if ($p['id'] === $id) $res = $p;
  if (!$res) return [false, 'introuvable'];
  $etats = is_array($res['etats'] ?? null) ? $res['etats'] : [];
  foreach ($res['cibles'] as $net) {
    if (($etats[$net]['statut'] ?? '') === 'publie' || ($etats[$net]['statut'] ?? '') === 'fait') continue;
    if (in_array($net, SOC_AUTO, true)) { [$ok, $err] = tg_publier($res); $etats[$net] = ['statut' => $ok ? 'publie' : 'echec', 'date' => date('c'), 'erreur' => $ok ? '' : $err]; }
    else $etats[$net] = ['statut' => 'a_faire', 'date' => date('c'), 'erreur' => ''];
  }
  $auto = array_filter($res['cibles'], fn($n) => in_array($n, SOC_AUTO, true));
  $echec = false; $reste = false;
  foreach ($res['cibles'] as $n) { $s = $etats[$n]['statut'] ?? ''; if ($s === 'echec') $echec = true; if ($s === 'a_faire') $reste = true; }
  $statut = $echec ? 'echec' : ($reste ? 'partiel' : 'publie');
  store_update('posts', function ($l) use ($id, $etats, $statut) { foreach ($l as &$x) if ($x['id'] === $id) { $x['etats'] = $etats; $x['statut'] = $statut; } return $l; }, []);
  return [!$echec, $echec ? 'Un réseau a échoué : voir le détail' : ''];
}
function soc_jeton_cron(): string { return hash_hmac('sha256', 'posts-cron', cle_liens()); }

<?php
// Réseaux sociaux : comptes liés (Telegram pour l'instant), publications et calendrier éditorial.
declare(strict_types=1);
const SOC_RESEAUX = ['telegram', 'facebook', 'instagram', 'linkedin', 'tiktok', 'youtube'];
const SOC_AUTO = ['telegram', 'facebook', 'instagram', 'linkedin'];   // réseaux publiés automatiquement ; les autres sont préparés (texte, visuel, rappel) puis marqués « fait » à la main

function soc_dir(): string { return __DIR__ . '/../assets/docs/social'; }
function soc_img_ok(string $k): bool { return (bool)preg_match('#^(siraj|sijil|darsy|horeca|boutika|pompa|insaat|mahd)/((f\d{1,2}-)?(carre|story|paysage))-(fr|en|ar)\.jpg$#', $k) && is_file(soc_dir() . '/' . $k); }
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
    if (in_array($net, SOC_AUTO, true)) { [$ok, $err] = soc_publier_reseau($res, $net); $etats[$net] = ['statut' => $ok ? 'publie' : 'echec', 'date' => date('c'), 'erreur' => $ok ? '' : $err]; }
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

// ---- Facebook (page), Instagram (compte professionnel) et LinkedIn (page) : jetons collés dans le panneau, chiffrés ----
function soc_compte(string $net): array {
  $c = soc_comptes()[$net] ?? []; $o = $c; $o['token'] = !empty($c['token']) ? bk_dechiffre((string)$c['token']) : ''; return $o;
}
function soc_publier_reseau(array $p, string $net): array {
  switch ($net) { case 'telegram': return tg_publier($p); case 'facebook': return fb_publier($p); case 'instagram': return ig_publier($p); case 'linkedin': return li_publier($p); }
  return [false, 'réseau non géré'];
}
function http_json(string $methode, string $url, array $entetes = [], $corps = null, int $delai = 90): array {
  $c = curl_init($url);
  curl_setopt_array($c, [CURLOPT_CUSTOMREQUEST => $methode, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $delai, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_HEADER => true, CURLOPT_HTTPHEADER => $entetes]);
  if ($corps !== null) curl_setopt($c, CURLOPT_POSTFIELDS, $corps);
  $r = curl_exec($c); $err = curl_error($c); $code = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); $hs = (int)curl_getinfo($c, CURLINFO_HEADER_SIZE); curl_close($c);
  if ($r === false) return [0, [], $err ?: 'réseau', ''];
  $tete = substr($r, 0, $hs); $json = json_decode(substr($r, $hs), true);
  return [$code, is_array($json) ? $json : [], '', $tete];
}
function graph_base(): string { return rtrim(getenv('JD_GRAPH_API') ?: 'https://graph.facebook.com/v21.0', '/'); }
function graph_erreur(array $j, int $code): string { return (string)($j['error']['message'] ?? ('erreur HTTP ' . $code)); }
function fb_publier(array $p): array {
  $c = soc_compte('facebook'); if ($c['token'] === '' || empty($c['page_id'])) return [false, 'Facebook non configuré'];
  $txt = soc_texte($p, 'facebook'); $m = $p['media'] ?? null; $f = soc_media_chemin($m); $pid = rawurlencode((string)$c['page_id']);
  if ($f && ($m['type'] ?? '') === 'image') { $ch = ['source' => new CURLFile($f), 'message' => $txt, 'access_token' => $c['token'], 'published' => 'true']; $ep = 'photos'; }
  elseif ($f && ($m['type'] ?? '') === 'video') { $ch = ['source' => new CURLFile($f), 'description' => $txt, 'access_token' => $c['token']]; $ep = 'videos'; }
  else { $ch = ['message' => $txt, 'access_token' => $c['token']]; $ep = 'feed'; }
  [$code, $j, $err] = http_json('POST', graph_base() . "/$pid/$ep", [], $ch, 180);
  if ($err !== '') return [false, $err];
  return $code >= 200 && $code < 300 && (!empty($j['id']) || !empty($j['post_id'])) ? [true, ''] : [false, graph_erreur($j, $code)];
}
// Instagram lit l'image à une adresse publique : on lui donne un lien signé valable 1 heure (api/m.php).
function soc_lien_media(string $type, string $key, int $duree = 3600): string { $e = time() + $duree; return SITE_URL . '/api/m.php?t=' . $type . '&k=' . rawurlencode($key) . '&e=' . $e . '&s=' . substr(hash_hmac('sha256', "m|$type|$key|$e", cle_liens()), 0, 32); }
function ig_publier(array $p): array {
  $c = soc_compte('instagram'); $fb = soc_compte('facebook'); $tok = $c['token'] !== '' ? $c['token'] : $fb['token'];
  if ($tok === '' || empty($c['ig_id'])) return [false, 'Instagram non configuré'];
  $m = $p['media'] ?? null; if (!$m || ($m['type'] ?? '') !== 'image' || !soc_media_chemin($m)) return [false, 'Instagram demande une image (choisissez un visuel)'];
  $ig = rawurlencode((string)$c['ig_id']); $txt = soc_texte($p, 'instagram');
  [$code, $j, $err] = http_json('POST', graph_base() . "/$ig/media", [], ['image_url' => soc_lien_media('image', $m['key']), 'caption' => $txt, 'access_token' => $tok]);
  if ($err !== '') return [false, $err]; if (empty($j['id'])) return [false, graph_erreur($j, $code)];
  [$code2, $j2, $err2] = http_json('POST', graph_base() . "/$ig/media_publish", [], ['creation_id' => $j['id'], 'access_token' => $tok]);
  if ($err2 !== '') return [false, $err2]; return !empty($j2['id']) ? [true, ''] : [false, graph_erreur($j2, $code2)];
}
function li_base(): string { return rtrim(getenv('JD_LI_API') ?: 'https://api.linkedin.com', '/'); }
function li_echappe(string $t): string { return preg_replace('/([\\|{}@\[\]()<>#*_~])/', '\\\\$1', $t) ?? $t; }
function li_publier(array $p): array {
  $c = soc_compte('linkedin'); if ($c['token'] === '' || empty($c['org'])) return [false, 'LinkedIn non configuré'];
  $org = 'urn:li:organization:' . preg_replace('/\D/', '', (string)$c['org']);
  $h = ['Authorization: Bearer ' . $c['token'], 'LinkedIn-Version: 202405', 'X-Restli-Protocol-Version: 2.0.0', 'Content-Type: application/json'];
  $post = ['author' => $org, 'commentary' => li_echappe(soc_texte($p, 'linkedin')), 'visibility' => 'PUBLIC', 'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []], 'lifecycleState' => 'PUBLISHED', 'isReshareDisabledByAuthor' => false];
  $m = $p['media'] ?? null; $f = soc_media_chemin($m);
  if ($f && ($m['type'] ?? '') === 'image') {
    [$code, $j, $err] = http_json('POST', li_base() . '/rest/images?action=initializeUpload', $h, json_encode(['initializeUploadRequest' => ['owner' => $org]]));
    if ($err !== '') return [false, $err]; $up = (string)($j['value']['uploadUrl'] ?? ''); $img = (string)($j['value']['image'] ?? '');
    if ($up === '' || $img === '') return [false, (string)($j['message'] ?? 'LinkedIn : envoi d\'image refusé')];
    [$c2, , $e2] = http_json('PUT', $up, ['Authorization: Bearer ' . $c['token'], 'Content-Type: application/octet-stream'], (string)file_get_contents($f));
    if ($e2 !== '' || $c2 >= 300) return [false, $e2 ?: "LinkedIn : téléversement refusé ($c2)"];
    $post['content'] = ['media' => ['id' => $img]];
  }
  [$code, $j, $err, $tete] = http_json('POST', li_base() . '/rest/posts', $h, json_encode($post));
  if ($err !== '') return [false, $err];
  return $code === 201 || $code === 200 ? [true, ''] : [false, (string)($j['message'] ?? "LinkedIn : erreur HTTP $code")];
}

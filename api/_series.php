<?php
// Séries de publications : une fonctionnalité phare à la fois, à un rythme réglable (tous les N jours, à telle heure).
declare(strict_types=1);
const SER_PRODUITS = ['siraj', 'sijil', 'darsy', 'horeca', 'boutika', 'pompa', 'insaat', 'mahd'];

function ser_defaut(): array { $j = json_decode((string)@file_get_contents(soc_dir() . '/series.json'), true); return is_array($j) ? $j : []; }
function ser_conf_brute(): array { $c = store_read('series', []); return is_array($c) ? $c : []; }
function ser_conf(string $prod): array {
  $x = ser_conf_brute()[$prod] ?? [];
  $cibles = array_values(array_intersect(SOC_RESEAUX, is_array($x['cibles'] ?? null) ? $x['cibles'] : ['telegram']));
  return ['actif' => !empty($x['actif']), 'mode' => ($x['mode'] ?? 'auto') === 'manuel' ? 'manuel' : 'auto',
    'every' => max(1, min(60, (int)($x['every'] ?? 3))), 'heure' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($x['heure'] ?? '')) ? $x['heure'] : '10:00',
    'langue' => in_array($x['langue'] ?? '', ['fr', 'en', 'ar'], true) ? $x['langue'] : 'fr', 'cibles' => $cibles ?: ['telegram'],
    'pos' => max(0, (int)($x['pos'] ?? 0)), 'off' => array_values(array_filter((array)($x['off'] ?? []), fn($i) => preg_match('/^f\d{1,2}$/', (string)$i))),
    'textes' => is_array($x['textes'] ?? null) ? $x['textes'] : [], 'ordre' => is_array($x['ordre'] ?? null) ? array_values(array_filter($x['ordre'], fn($i) => preg_match('/^f\d{1,2}$/', (string)$i))) : []];
}
// Fonctionnalités dans l'ordre choisi, textes personnalisés appliqués.
function ser_items(string $prod): array {
  $def = ser_defaut()[$prod] ?? []; $c = ser_conf($prod); $par = []; foreach ($def as $f) $par[$f['id']] = $f;
  $ids = $c['ordre']; foreach (array_keys($par) as $i) if (!in_array($i, $ids, true)) $ids[] = $i;
  $out = [];
  foreach ($ids as $i) if (isset($par[$i])) { $f = $par[$i]; $f['defaut'] = $f['texte']; foreach (['fr', 'en', 'ar'] as $l) if (!empty($c['textes'][$i][$l])) $f['texte'][$l] = (string)$c['textes'][$i][$l]; $f['actif'] = !in_array($i, $c['off'], true); $out[] = $f; }
  return $out;
}
// Prochaines heures de publication : tous les N jours à l'heure choisie (heure d'Alger), à partir de $depuis.
function ser_creneau(int $depuis, int $every, string $heure): int {
  $tz = new DateTimeZone('Africa/Algiers'); $d = (new DateTime('@' . $depuis))->setTimezone($tz);
  [$h, $m] = array_map('intval', explode(':', $heure)); $d->setTime($h, $m, 0);
  if ($d->getTimestamp() <= $depuis) $d->modify('+1 day');
  return $d->getTimestamp();
}
function ser_jour_heure(int $ts, string $heure): int { $d = (new DateTime('@' . $ts))->setTimezone(new DateTimeZone('Africa/Algiers')); [$h, $m] = array_map('intval', explode(':', $heure)); return $d->setTime($h, $m, 0)->getTimestamp(); }
// Crée $n publications programmées pour la série du produit ; avance le pointeur. Retourne le nombre créé.
function ser_planifier(string $prod, int $n): int {
  if (!in_array($prod, SER_PRODUITS, true)) return 0;
  $c = ser_conf($prod); $items = array_values(array_filter(ser_items($prod), fn($f) => $f['actif'])); if (!$items) return 0;
  $posts = soc_posts(); $dernier = 0;
  foreach ($posts as $p) if (($p['serie']['prod'] ?? '') === $prod && in_array($p['statut'], ['programme', 'brouillon'], true) && (int)($p['quand'] ?? 0) > $dernier) $dernier = (int)$p['quand'];
  $t = $dernier > 0 ? $dernier + $c['every'] * 86400 : ser_creneau(time(), $c['every'], $c['heure']);
  if ($dernier > 0) $t = ser_jour_heure($t, $c['heure']);   // même jour, à l'heure choisie
  $pos = $c['pos']; $nouveaux = [];
  for ($k = 0; $k < $n; $k++) {
    $f = $items[$pos % count($items)]; $lg = $c['langue']; $num = $f['id'];
    $nouveaux[] = ['id' => bin2hex(random_bytes(6)), 'texte' => (string)($f['texte'][$lg] ?? $f['texte']['fr']), 'prod' => $prod, 'media' => soc_img_ok("$prod/$num-carre-$lg.jpg") ? ['type' => 'image', 'key' => "$prod/$num-carre-$lg.jpg"] : null,
      'cibles' => $c['cibles'], 'quand' => $t, 'statut' => 'programme', 'etats' => [], 'cree' => date('c'), 'serie' => ['prod' => $prod, 'feat' => $num]];
    $pos++; $t = ser_jour_heure($t + $c['every'] * 86400, $c['heure']);
  }
  $cfg = ser_conf_brute(); $cfg[$prod] = array_merge($cfg[$prod] ?? [], ['pos' => $pos % max(1, count($items))]);
  store_update('series', fn($o) => $cfg, []);
  store_update('posts', function ($l) use ($nouveaux) { foreach ($nouveaux as $x) array_unshift($l, $x); return array_slice($l, 0, 1000); }, []);
  return count($nouveaux);
}
// Mode automatique : garde toujours au moins 3 publications de la série en attente dans le calendrier.
function ser_entretien(): int {
  $n = 0;
  foreach (SER_PRODUITS as $prod) {
    $c = ser_conf($prod); if (!$c['actif'] || $c['mode'] !== 'auto') continue;
    $futur = 0; foreach (soc_posts() as $p) if (($p['serie']['prod'] ?? '') === $prod && ($p['statut'] ?? '') === 'programme') $futur++;
    if ($futur < 3) $n += ser_planifier($prod, 3 - $futur);
  }
  return $n;
}

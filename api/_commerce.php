<?php
// Devis, licences et visites : gestion commerciale de la vitrine.
declare(strict_types=1);

// ---------- société (en-tête des devis) et offres ----------
function cm_conf(): array { $c = store_read('commerce', []); return is_array($c) ? $c : []; }
function cm_societe(): array {
  $s = cm_conf()['societe'] ?? []; $o = [];
  foreach (['nom' => 'JawlaDev', 'adresse' => '', 'ville' => '', 'nif' => '', 'rc' => '', 'email' => 'contact@jawladev.com', 'tel' => '', 'mention' => ''] as $k => $def) $o[$k] = une_ligne((string)($s[$k] ?? $def), 160);
  return $o;
}
function cm_offres(): array {
  $l = cm_conf()['offres'] ?? []; $o = [];
  foreach ((array)$l as $x) if (is_array($x) && trim((string)($x['nom'] ?? '')) !== '') $o[] = ['nom' => une_ligne((string)$x['nom'], 120), 'prod' => preg_replace('/[^a-z]/', '', (string)($x['prod'] ?? '')), 'prix' => max(0, (float)($x['prix'] ?? 0))];
  return array_slice($o, 0, 60);
}

// ---------- devis ----------
function dv_liste(): array { $l = store_read('devis', []); return is_array($l) ? $l : []; }
function dv_total(array $d): array {
  $ht = 0.0; foreach ($d['lignes'] as $x) $ht += (float)$x['q'] * (float)$x['pu'];
  $rem = $ht * max(0, min(100, (float)($d['remise'] ?? 0))) / 100; $net = $ht - $rem;
  $tva = $net * max(0, min(100, (float)($d['tva'] ?? 0))) / 100;
  return ['ht' => round($ht, 2), 'remise' => round($rem, 2), 'net' => round($net, 2), 'tva' => round($tva, 2), 'ttc' => round($net + $tva, 2)];
}
function dv_sig(string $id): string { return substr(hash_hmac('sha256', 'devis|' . $id, cle_liens()), 0, 24); }
function dv_lien(string $id): string { return SITE_URL . '/api/devis.php?n=' . rawurlencode($id) . '&s=' . dv_sig($id); }
function dv_nettoie(array $x, ?array $old): array {
  $lignes = []; foreach ((array)($x['lignes'] ?? []) as $l) if (is_array($l) && trim((string)($l['d'] ?? '')) !== '') $lignes[] = ['d' => une_ligne((string)$l['d'], 200), 'q' => max(0, (float)($l['q'] ?? 1)), 'pu' => max(0, (float)($l['pu'] ?? 0))];
  $d = ['id' => $old['id'] ?? bin2hex(random_bytes(6)), 'num' => $old['num'] ?? '', 'pid' => preg_match('/^[a-f0-9]{12}$/', (string)($x['pid'] ?? '')) ? $x['pid'] : '',
    'client' => une_ligne((string)($x['client'] ?? ''), 120), 'societe' => une_ligne((string)($x['societe'] ?? ''), 120), 'email' => une_ligne((string)($x['email'] ?? ''), 120),
    'prod' => preg_replace('/[^a-z]/', '', (string)($x['prod'] ?? '')), 'lignes' => array_slice($lignes, 0, 30), 'remise' => max(0, min(100, (float)($x['remise'] ?? 0))), 'tva' => max(0, min(100, (float)($x['tva'] ?? 0))),
    'validite' => max(1, min(365, (int)($x['validite'] ?? 30))), 'notes' => propre((string)($x['notes'] ?? ''), 1500), 'langue' => in_array($x['langue'] ?? '', ['fr', 'en', 'ar'], true) ? $x['langue'] : 'fr',
    'statut' => $old['statut'] ?? 'brouillon', 'cree' => $old['cree'] ?? date('c'), 'envoye' => $old['envoye'] ?? '', 'vu' => $old['vu'] ?? '', 'reponse' => $old['reponse'] ?? ''];
  return $d;
}
function dv_texte(string $l): array {
  return ['fr' => ['titre' => 'Devis', 'pour' => 'Pour', 'date' => 'Date', 'valide' => 'Valable jusqu\'au', 'des' => 'Désignation', 'qte' => 'Qté', 'pu' => 'Prix unitaire', 'tot' => 'Total', 'ht' => 'Total HT', 'rem' => 'Remise', 'net' => 'Net', 'tva' => 'TVA', 'ttc' => 'Total TTC', 'acc' => 'Accepter ce devis', 'imp' => 'Imprimer / enregistrer en PDF', 'ok' => 'Merci : devis accepté. Nous vous contactons très vite.', 'ref' => 'Refuser', 'refus' => 'Devis refusé. Merci de votre retour.', 'notes' => 'Conditions', 'dir' => 'ltr', 'cur' => 'DA'],
          'en' => ['titre' => 'Quote', 'pour' => 'For', 'date' => 'Date', 'valide' => 'Valid until', 'des' => 'Description', 'qte' => 'Qty', 'pu' => 'Unit price', 'tot' => 'Total', 'ht' => 'Subtotal', 'rem' => 'Discount', 'net' => 'Net', 'tva' => 'VAT', 'ttc' => 'Total incl. VAT', 'acc' => 'Accept this quote', 'imp' => 'Print / save as PDF', 'ok' => 'Thank you: quote accepted. We will contact you very soon.', 'ref' => 'Decline', 'refus' => 'Quote declined. Thank you for your answer.', 'notes' => 'Terms', 'dir' => 'ltr', 'cur' => 'DZD'],
          'ar' => ['titre' => 'عرض سعر', 'pour' => 'إلى', 'date' => 'التاريخ', 'valide' => 'صالح حتى', 'des' => 'البيان', 'qte' => 'الكمية', 'pu' => 'سعر الوحدة', 'tot' => 'المجموع', 'ht' => 'المجموع دون رسم', 'rem' => 'التخفيض', 'net' => 'الصافي', 'tva' => 'الرسم على القيمة المضافة', 'ttc' => 'المجموع بالرسم', 'acc' => 'قبول عرض السعر', 'imp' => 'طباعة / حفظ بصيغة PDF', 'ok' => 'شكرًا: تم قبول عرض السعر. سنتصل بكم قريبًا جدًا.', 'ref' => 'رفض', 'refus' => 'تم رفض عرض السعر. شكرًا على ردكم.', 'notes' => 'الشروط', 'dir' => 'rtl', 'cur' => 'د.ج']][$l] ?? [];
}
function dv_html(array $d, string $message = ''): string {
  $T = dv_texte($d['langue']); $S = cm_societe(); $t = dv_total($d); $h = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES);
  $n = fn($x) => number_format((float)$x, 2, ',', ' ') . ' ' . $T['cur']; $date = substr($d['envoye'] ?: $d['cree'], 0, 10); $fin = date('Y-m-d', strtotime($date . ' +' . $d['validite'] . ' days'));
  $lig = ''; foreach ($d['lignes'] as $l) $lig .= '<tr><td>' . $h($l['d']) . '</td><td class="n">' . $h(rtrim(rtrim(number_format((float)$l['q'], 2, ',', ' '), '0'), ',')) . '</td><td class="n">' . $n($l['pu']) . '</td><td class="n">' . $n($l['q'] * $l['pu']) . '</td></tr>';
  $tot = '<tr><td colspan="3" class="r">' . $T['ht'] . '</td><td class="n">' . $n($t['ht']) . '</td></tr>' . ($t['remise'] > 0 ? '<tr><td colspan="3" class="r">' . $T['rem'] . ' (' . $h(rtrim(rtrim(number_format($d['remise'], 2, ',', ''), '0'), ',')) . ' %)</td><td class="n">− ' . $n($t['remise']) . '</td></tr><tr><td colspan="3" class="r">' . $T['net'] . '</td><td class="n">' . $n($t['net']) . '</td></tr>' : '')
       . ($d['tva'] > 0 ? '<tr><td colspan="3" class="r">' . $T['tva'] . ' (' . $h(rtrim(rtrim(number_format($d['tva'], 2, ',', ''), '0'), ',')) . ' %)</td><td class="n">' . $n($t['tva']) . '</td></tr>' : '') . '<tr class="g"><td colspan="3" class="r">' . ($d['tva'] > 0 ? $T['ttc'] : $T['net']) . '</td><td class="n">' . $n($t['ttc']) . '</td></tr>';
  $sig = '<p class="id">' . $h($S['nom']) . ($S['adresse'] !== '' ? '<br>' . $h($S['adresse'] . ' ' . $S['ville']) : '') . ($S['nif'] !== '' ? '<br>NIF : ' . $h($S['nif']) : '') . ($S['rc'] !== '' ? ' · RC : ' . $h($S['rc']) : '') . '<br>' . $h($S['email']) . ($S['tel'] !== '' ? ' · ' . $h($S['tel']) : '') . '</p>';
  $btn = $message !== '' ? '<p class="msg">' . $h($message) . '</p>' : (in_array($d['statut'], ['envoye'], true) ? '<form method="post" class="no"><input type="hidden" name="n" value="' . $h($d['id']) . '"><input type="hidden" name="s" value="' . dv_sig($d['id']) . '"><button name="act" value="accepter" class="ok">' . $T['acc'] . '</button> <button name="act" value="refuser">' . $T['ref'] . '</button> <button type="button" onclick="window.print()">' . $T['imp'] . '</button></form>' : '<p class="no"><button type="button" onclick="window.print()">' . $T['imp'] . '</button></p>');
  return '<!doctype html><html lang="' . $d['langue'] . '" dir="' . $T['dir'] . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . $h($T['titre'] . ' ' . $d['num']) . '</title><style>body{font:15px/1.5 Segoe UI,Tahoma,Arial,sans-serif;color:#1f2230;margin:0;background:#f2f4f8}main{max-width:820px;margin:20px auto;background:#fff;padding:28px;border-radius:14px}h1{margin:0;font-size:1.8rem}.top{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap}table{width:100%;border-collapse:collapse;margin:18px 0}th,td{padding:8px 10px;border-bottom:1px solid #e3e7ef;text-align:start}th{background:#f2f4f8}.n{text-align:end;white-space:nowrap}.r{text-align:end}.g td{font-weight:700;font-size:1.1rem;border-top:2px solid #1f2230}.id{color:#555;font-size:.9rem}.msg{background:#e6f6ec;padding:12px;border-radius:8px}button{font:inherit;padding:10px 18px;border-radius:8px;border:1px solid #c9d0dd;background:#fff;cursor:pointer}button.ok{background:#1e9e5a;border-color:#1e9e5a;color:#fff}@media print{.no{display:none}body{background:#fff}main{margin:0;padding:0}}</style></head><body><main><div class="top"><div><h1>' . $h($T['titre']) . ' ' . $h($d['num']) . '</h1>' . $sig . '</div><div><p><b>' . $T['pour'] . ' :</b><br>' . $h($d['client']) . ($d['societe'] !== '' ? '<br>' . $h($d['societe']) : '') . '</p><p>' . $T['date'] . ' : ' . $h($date) . '<br>' . $T['valide'] . ' : ' . $h($fin) . '</p></div></div>'
    . '<table><tr><th>' . $T['des'] . '</th><th class="n">' . $T['qte'] . '</th><th class="n">' . $T['pu'] . '</th><th class="n">' . $T['tot'] . '</th></tr>' . $lig . $tot . '</table>' . ($d['notes'] !== '' ? '<p><b>' . $T['notes'] . '</b><br>' . nl2br($h($d['notes'])) . '</p>' : '') . $btn . '</main></body></html>';
}

// ---------- licences ----------
function lc_liste(): array { $l = store_read('licences', []); return is_array($l) ? $l : []; }
function lc_nettoie(array $x, ?array $old): array {
  $date = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) ? (string)$v : '';
  return ['id' => $old['id'] ?? bin2hex(random_bytes(6)), 'client' => une_ligne((string)($x['client'] ?? ''), 120), 'email' => une_ligne((string)($x['email'] ?? ''), 120),
    'prod' => preg_replace('/[^a-z]/', '', (string)($x['prod'] ?? '')), 'type' => in_array($x['type'] ?? '', ['essai', 'mensuel', 'annuel', 'gratuit', 'autre'], true) ? $x['type'] : 'essai',
    'debut' => $date($x['debut'] ?? ''), 'fin' => $date($x['fin'] ?? ''), 'montant' => max(0, (float)($x['montant'] ?? 0)), 'statut' => in_array($x['statut'] ?? '', ['actif', 'annule'], true) ? $x['statut'] : 'actif',
    'langue' => in_array($x['langue'] ?? '', ['fr', 'en', 'ar'], true) ? $x['langue'] : 'fr', 'rappel' => !empty($x['rappel']), 'notes' => propre((string)($x['notes'] ?? ''), 800), 'rappel_envoye' => $old['rappel_envoye'] ?? '', 'cree' => $old['cree'] ?? date('c')];
}
// Rappel au client 7 jours avant la fin de sa licence ou de son essai (appelé par la tâche quotidienne).
function lc_rappels(): int {
  $n = 0; $txt = ['fr' => ['s' => '{p} : votre %s se termine le {d}', 'b' => "Bonjour {c},\n\nVotre %s {p} se termine le {d}. Pour continuer sans interruption, répondez simplement à ce message : nous nous occupons du reste.\n\nCordialement,\nL'équipe JawlaDev\nhttps://jawladev.com/", 't' => ['essai' => 'essai', 'gratuit' => 'accès', 'mensuel' => 'abonnement', 'annuel' => 'abonnement', 'autre' => 'accès']],
    'en' => ['s' => '{p}: your %s ends on {d}', 'b' => "Hello {c},\n\nYour {p} %s ends on {d}. To continue without interruption, simply reply to this message: we take care of the rest.\n\nBest regards,\nThe JawlaDev team\nhttps://jawladev.com/", 't' => ['essai' => 'trial', 'gratuit' => 'access', 'mensuel' => 'subscription', 'annuel' => 'subscription', 'autre' => 'access']],
    'ar' => ['s' => '{p}: ينتهي %s في {d}', 'b' => "مرحبًا {c}،\n\nينتهي %s {p} الخاص بكم في {d}. للمتابعة دون انقطاع يكفي أن تردّوا على هذه الرسالة وسنتكفل بالباقي.\n\nمع أطيب التحيات،\nفريق JawlaDev\nhttps://jawladev.com/", 't' => ['essai' => 'التجربة', 'gratuit' => 'الاستعمال', 'mensuel' => 'الاشتراك', 'annuel' => 'الاشتراك', 'autre' => 'الاستعمال']]];
  $liste = lc_liste();
  foreach ($liste as $x) {
    if (empty($x['rappel']) || ($x['statut'] ?? '') !== 'actif' || $x['rappel_envoye'] !== '' || $x['fin'] === '' || !email_ok((string)$x['email'])) continue;
    $reste = (strtotime($x['fin']) - strtotime(date('Y-m-d'))) / 86400; if ($reste > 7 || $reste < 0) continue;
    $T = $txt[$x['langue']] ?? $txt['fr']; $p = ucfirst($x['prod']) ?: 'JawlaDev'; $ty = $T['t'][$x['type']] ?? $T['t']['autre'];
    $sj = str_replace(['{p}', '{d}', '%s'], [$p, $x['fin'], $ty], $T['s']); $b = str_replace(['{c}', '{p}', '{d}', '%s'], [$x['client'], $p, $x['fin'], $ty], $T['b']);
    $from = in_array($x['prod'], BOITES, true) ? $x['prod'] . '@jawladev.com' : MAILBOX_DEFAUT;
    if (envoyer_mail($from, (string)$x['email'], $sj, $b, $from, MAILBOX_DEFAUT)) { $id = $x['id']; store_update('licences', function ($l) use ($id) { foreach ($l as &$y) if ($y['id'] === $id) $y['rappel_envoye'] = date('c'); return $l; }, []); $n++; }
  }
  return $n;
}

// ---------- visites (sans cookie, sans adresse IP : compteurs par jour, page et origine) ----------
function vs_enregistre(string $page, string $src, string $lang): void {
  $jour = date('Y-m-d');
  store_update('visites', function ($v) use ($jour, $page, $src, $lang) {
    foreach (array_keys($v) as $j) if ($j < date('Y-m-d', strtotime('-120 days'))) unset($v[$j]);
    $v[$jour][$page]['n'] = ($v[$jour][$page]['n'] ?? 0) + 1;
    if ($src !== '') $v[$jour][$page]['s'][$src] = ($v[$jour][$page]['s'][$src] ?? 0) + 1;
    $v[$jour][$page]['l'][$lang] = ($v[$jour][$page]['l'][$lang] ?? 0) + 1;
    return $v;
  }, []);
}

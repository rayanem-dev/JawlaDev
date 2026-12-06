<?php
// Paiements et reçus électroniques : registre tenu à la main (espèces, virement, CCP, chèque…), reçus numérotés REC-AAAA-NNN,
// lien signé imprimable en PDF, annulation (jamais de suppression : la numérotation reste continue).
declare(strict_types=1);

const PAY_MODES = ['especes' => 'Espèces', 'virement' => 'Virement', 'ccp' => 'CCP', 'cheque' => 'Chèque', 'carte' => 'Carte', 'autre' => 'Autre'];
function pay_liste(): array { $l = store_read('paiements', []); return is_array($l) ? $l : []; }
function pay_sig(string $id): string { return substr(hash_hmac('sha256', 'recu|' . $id, cle_liens()), 0, 24); }
function pay_lien(string $id): string { return SITE_URL . '/api/recu.php?n=' . rawurlencode($id) . '&s=' . pay_sig($id); }
function pay_nettoie(array $x): ?array {
  $date = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) && strtotime((string)$v) !== false ? (string)$v : '';
  $montant = round((float)($x['montant'] ?? 0), 2);
  $client = une_ligne((string)($x['client'] ?? ''), 120);
  if ($client === '' || $montant <= 0 || $montant > 1e9) return null;
  $d = $date($x['date'] ?? '') ?: date('Y-m-d');
  return ['client' => $client, 'email' => email_ok((string)($x['email'] ?? '')) ? (string)$x['email'] : '', 'prod' => preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($x['prod'] ?? ''))),
    'montant' => $montant, 'tva' => max(0, min(100, (float)($x['tva'] ?? 0))), 'mode' => isset(PAY_MODES[$x['mode'] ?? '']) ? $x['mode'] : 'especes', 'ref' => une_ligne((string)($x['ref'] ?? ''), 60),
    'date' => $d, 'du' => $date($x['du'] ?? ''), 'au' => $date($x['au'] ?? ''), 'libelle' => une_ligne((string)($x['libelle'] ?? ''), 160), 'notes' => propre((string)($x['notes'] ?? ''), 600),
    'langue' => in_array($x['langue'] ?? '', ['fr', 'en', 'ar'], true) ? $x['langue'] : 'fr',
    'pid' => preg_match('/^[a-f0-9]{12}$/', (string)($x['pid'] ?? '')) ? (string)$x['pid'] : '', 'lid' => preg_match('/^[a-f0-9]{12}$/', (string)($x['lid'] ?? '')) ? (string)$x['lid'] : ''];
}
// Enregistre un paiement : numéro, reçu, mise à jour de la licence du cahier et de la fiche du prospect.
function pay_ajoute(array $n): array {
  $res = null;
  store_update('paiements', function ($l) use ($n, &$res) {
    $an = substr($n['date'], 0, 4); $k = 0; foreach ($l as $y) if (strpos((string)$y['num'], "REC-$an-") === 0) $k = max($k, (int)substr((string)$y['num'], -3));
    $res = $n + ['id' => bin2hex(random_bytes(6)), 'num' => sprintf('REC-%s-%03d', $an, $k + 1), 'statut' => 'recu', 'motif' => '', 'envoye' => '', 'vu' => '', 'cree' => date('c')];
    array_unshift($l, $res); return array_slice($l, 0, 5000);
  }, []);
  if ($res['lid'] !== '' && $res['au'] !== '') store_update('licences', function ($l) use ($res) {
    foreach ($l as &$y) if ($y['id'] === $res['lid']) { $y['fin'] = $res['au']; $y['montant'] = $res['montant']; $y['statut'] = 'actif'; $y['rappel_envoye'] = '';
      if ($y['type'] === 'essai') $y['type'] = (strtotime($res['au']) - strtotime($res['du'] ?: $res['date'])) / 86400 > 200 ? 'annuel' : 'mensuel'; }
    return $l; }, []);
  if ($res['pid'] !== '') store_update('prospects', function ($l) use ($res) {
    foreach ($l as &$x) if ($x['id'] === $res['pid']) { $x['historique'][] = ['d' => date('c'), 'type' => 'paiement', 'txt' => 'Paiement ' . number_format($res['montant'], 2, ',', ' ') . ' DA enregistré (' . $res['num'] . ')']; $x['statut'] = 'client'; $x['maj'] = date('c'); if (is_array($x['seq'] ?? null)) $x['seq']['stop'] = true; }
    return $l; }, []);
  return $res;
}
function pay_texte(string $l): array {
  return ['fr' => ['titre' => 'Reçu de paiement', 'recu' => 'Reçu de', 'le' => 'Date', 'mode' => 'Mode de paiement', 'ref' => 'Référence', 'periode' => 'Période couverte', 'des' => 'Désignation', 'ht' => 'Montant HT', 'tva' => 'TVA', 'ttc' => 'Total payé', 'montant' => 'Montant reçu', 'imp' => 'Imprimer / enregistrer en PDF', 'annule' => 'ANNULÉ', 'merci' => 'Merci pour votre confiance.', 'cur' => 'DA', 'dir' => 'ltr', 'num' => 'N°', 'au' => 'au'],
    'en' => ['titre' => 'Payment receipt', 'recu' => 'Received from', 'le' => 'Date', 'mode' => 'Payment method', 'ref' => 'Reference', 'periode' => 'Period covered', 'des' => 'Description', 'ht' => 'Amount excl. VAT', 'tva' => 'VAT', 'ttc' => 'Total paid', 'montant' => 'Amount received', 'imp' => 'Print / save as PDF', 'annule' => 'VOID', 'merci' => 'Thank you for your trust.', 'cur' => 'DZD', 'dir' => 'ltr', 'num' => 'No.', 'au' => 'to'],
    'ar' => ['titre' => 'وصل دفع', 'recu' => 'استلمنا من', 'le' => 'التاريخ', 'mode' => 'طريقة الدفع', 'ref' => 'المرجع', 'periode' => 'الفترة المغطاة', 'des' => 'البيان', 'ht' => 'المبلغ دون رسم', 'tva' => 'الرسم على القيمة المضافة', 'ttc' => 'المبلغ المدفوع', 'montant' => 'المبلغ المستلم', 'imp' => 'طباعة / حفظ PDF', 'annule' => 'ملغى', 'merci' => 'شكرًا لثقتكم.', 'cur' => 'دج', 'dir' => 'rtl', 'num' => 'رقم', 'au' => 'إلى']][in_array($l, ['fr', 'en', 'ar'], true) ? $l : 'fr'];
}
function pay_modes(string $l): array {
  return ['fr' => PAY_MODES, 'en' => ['especes' => 'Cash', 'virement' => 'Bank transfer', 'ccp' => 'CCP', 'cheque' => 'Cheque', 'carte' => 'Card', 'autre' => 'Other'],
    'ar' => ['especes' => 'نقدًا', 'virement' => 'تحويل بنكي', 'ccp' => 'بريد الجزائر (CCP)', 'cheque' => 'شيك', 'carte' => 'بطاقة', 'autre' => 'أخرى']][in_array($l, ['fr', 'en', 'ar'], true) ? $l : 'fr'];
}
function pay_html(array $p): string {
  $T = pay_texte($p['langue']); $S = cm_societe(); $h = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES); $M = pay_modes($p['langue']);
  $n = fn($x) => number_format((float)$x, 2, ',', ' ') . ' ' . $T['cur'];
  $ht = $p['tva'] > 0 ? round($p['montant'] / (1 + $p['tva'] / 100), 2) : $p['montant']; $tva = round($p['montant'] - $ht, 2);
  $des = $p['libelle'] !== '' ? $p['libelle'] : ($p['prod'] !== '' ? ucfirst($p['prod']) : '—');
  $per = $p['du'] !== '' && $p['au'] !== '' ? $h($p['du']) . ' ' . $T['au'] . ' ' . $h($p['au']) : ($p['au'] !== '' ? $h($p['au']) : '');
  $sig = '<p class="id">' . $h($S['nom']) . ($S['adresse'] !== '' ? '<br>' . $h($S['adresse'] . ' ' . $S['ville']) : '') . ($S['nif'] !== '' ? '<br>NIF : ' . $h($S['nif']) : '') . ($S['rc'] !== '' ? ' · RC : ' . $h($S['rc']) : '') . '<br>' . $h($S['email']) . ($S['tel'] !== '' ? ' · ' . $h($S['tel']) : '') . '</p>';
  $rows = '<tr><td>' . $h($des) . ($per !== '' ? '<div class="m">' . $T['periode'] . ' : ' . $per . '</div>' : '') . '</td><td class="n">' . $n($ht) . '</td></tr>'
    . ($p['tva'] > 0 ? '<tr><td class="r">' . $T['tva'] . ' (' . $h(rtrim(rtrim(number_format($p['tva'], 2, ',', ''), '0'), ',')) . ' %)</td><td class="n">' . $n($tva) . '</td></tr>' : '')
    . '<tr class="g"><td class="r">' . $T['ttc'] . '</td><td class="n">' . $n($p['montant']) . '</td></tr>';
  $ann = $p['statut'] === 'annule' ? '<div class="ann">' . $T['annule'] . '</div>' . ($p['motif'] !== '' ? '<p class="m">' . $h($p['motif']) . '</p>' : '') : '';
  return '<!doctype html><html lang="' . $p['langue'] . '" dir="' . $T['dir'] . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . $h($T['titre'] . ' ' . $p['num']) . '</title>'
    . '<style>body{font:15px/1.5 Segoe UI,Tahoma,Arial,sans-serif;color:#1f2230;background:#f2f4f8;margin:0}main{max-width:720px;margin:24px auto;background:#fff;border-radius:14px;padding:28px;position:relative}h1{margin:0 0 4px;font-size:1.5rem}.id{color:#555;font-size:.9rem;margin:0 0 18px}table{width:100%;border-collapse:collapse;margin:14px 0}td{padding:9px 8px;border-bottom:1px solid #e5e8ef}.n{text-align:end;white-space:nowrap}.r{text-align:end;color:#555}.g td{font-weight:700;border-top:2px solid #1f2230;font-size:1.05rem}.m{color:#667089;font-size:.85rem}.ann{position:absolute;inset:40% 0 auto;text-align:center;font-size:4rem;font-weight:800;color:#d6453d55;transform:rotate(-12deg);pointer-events:none}.no button{font:inherit;padding:9px 16px;border-radius:9px;border:0;background:#2f6feb;color:#fff;cursor:pointer}@media print{body{background:#fff}main{margin:0;box-shadow:none}.no{display:none}}</style></head><body><main>'
    . $sig . '<h1>' . $T['titre'] . ' ' . $h($p['num']) . '</h1><p class="m">' . $T['le'] . ' : ' . $h($p['date']) . '</p>'
    . '<p>' . $T['recu'] . ' <b>' . $h($p['client']) . '</b></p><table><tr><th style="text-align:start">' . $T['des'] . '</th><th class="n">' . $T['montant'] . '</th></tr>' . $rows . '</table>'
    . '<p>' . $T['mode'] . ' : <b>' . $h($M[$p['mode']] ?? $p['mode']) . '</b>' . ($p['ref'] !== '' ? ' · ' . $T['ref'] . ' : ' . $h($p['ref']) : '') . '</p>' . $ann
    . '<p class="m">' . $T['merci'] . '</p><p class="no"><button onclick="print()">' . $T['imp'] . '</button></p></main></body></html>';
}

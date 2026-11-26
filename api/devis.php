<?php
// Page publique d'un devis (lien signé) : consultation, impression en PDF, acceptation ou refus par le client.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_commerce.php';
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer');
$id = (string)($_GET['n'] ?? $_POST['n'] ?? ''); $s = (string)($_GET['s'] ?? $_POST['s'] ?? '');
if (cle_liens() === '' || !preg_match('/^[a-f0-9]{12}$/', $id) || !hash_equals(dv_sig($id), $s)) { http_response_code(404); echo 'Devis introuvable.'; exit; }
$d = null; foreach (dv_liste() as $x) if ($x['id'] === $id) $d = $x;
if (!$d || $d['statut'] === 'brouillon') { http_response_code(404); echo 'Devis introuvable.'; exit; }
$msg = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && in_array($_POST['act'] ?? '', ['accepter', 'refuser'], true) && $d['statut'] === 'envoye') {
  $acc = $_POST['act'] === 'accepter'; $T = dv_texte($d['langue']);
  store_update('devis', function ($l) use ($id, $acc) { foreach ($l as &$x) if ($x['id'] === $id) { $x['statut'] = $acc ? 'accepte' : 'refuse'; $x['reponse'] = date('c'); } return $l; }, []);
  if ($d['pid'] !== '') pk_evenement_devis($d['pid'], $acc ? 'Devis ' . $d['num'] . ' ACCEPTÉ par le client' : 'Devis ' . $d['num'] . ' refusé par le client', $acc ? 'client' : null);
  envoyer_mail(MAILBOX_DEFAUT, MAILBOX_DEFAUT, 'Devis ' . $d['num'] . ($acc ? ' accepté' : ' refusé') . ' — ' . $d['client'], "Le client {$d['client']} ({$d['email']}) a " . ($acc ? 'ACCEPTÉ' : 'refusé') . " le devis {$d['num']}.", $d['email']);
  $d['statut'] = $acc ? 'accepte' : 'refuse'; $msg = $acc ? $T['ok'] : $T['refus'];
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && $d['vu'] === '') {
  store_update('devis', function ($l) use ($id) { foreach ($l as &$x) if ($x['id'] === $id && $x['vu'] === '') $x['vu'] = date('c'); return $l; }, []);
  if ($d['pid'] !== '') pk_evenement_devis($d['pid'], 'Devis ' . $d['num'] . ' consulté par le client', null);
}
header('Content-Type: text/html; charset=utf-8'); echo dv_html($d, $msg);
function pk_evenement_devis(string $pid, string $txt, ?string $statut): void {
  store_update('prospects', function ($l) use ($pid, $txt, $statut) { foreach ($l as &$x) if ($x['id'] === $pid) { $x['historique'][] = ['d' => date('c'), 'type' => 'devis', 'txt' => $txt]; $x['maj'] = date('c'); if ($statut) $x['statut'] = $statut; } return $l; }, []);
}

<?php
// Page publique d'un reçu de paiement (lien signé) : consultation et impression en PDF.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_pack.php';
require __DIR__ . '/_commerce.php';
require __DIR__ . '/_paiements.php';
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer');
$id = (string)($_GET['n'] ?? ''); $s = (string)($_GET['s'] ?? '');
if (cle_liens() === '' || !preg_match('/^[a-f0-9]{12}$/', $id) || !hash_equals(pay_sig($id), $s)) { http_response_code(404); echo 'Reçu introuvable.'; exit; }
$p = null; foreach (pay_liste() as $x) if ($x['id'] === $id) $p = $x;
if (!$p) { http_response_code(404); echo 'Reçu introuvable.'; exit; }
if ($p['vu'] === '') {
  store_update('paiements', function ($l) use ($id) { foreach ($l as &$x) if ($x['id'] === $id && $x['vu'] === '') $x['vu'] = date('c'); return $l; }, []);
}
header('Content-Type: text/html; charset=utf-8'); echo pay_html($p);

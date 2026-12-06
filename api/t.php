<?php
// Liens suivis des e-mails commerciaux : ouverture (pixel), clic (redirection vers une destination connue), téléchargement.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_pack.php';
header('X-Robots-Tag: noindex, nofollow');
$k = (string)($_GET['k'] ?? ''); $pid = (string)($_GET['p'] ?? ''); $s = (string)($_GET['s'] ?? '');
if (cle_liens() === '') { http_response_code(404); exit; }
if ($k === 'o') {   // pixel invisible
  $x = (string)($_GET['x'] ?? '');
  if (hash_equals(pk_sig("o|$pid|$x"), $s)) pk_evenement($pid, 'ouvert', 'E-mail ouvert (' . $x . ')');
  header('Content-Type: image/gif'); header('Cache-Control: no-store');
  echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'); exit;
}
if ($k === 'c') {   // clic : seules les destinations de la liste sont possibles
  $u = (string)($_GET['u'] ?? ''); $dest = pk_destinations();
  if (!isset($dest[$u]) || !hash_equals(pk_sig("c|$u|$pid"), $s)) { http_response_code(403); exit; }
  pk_evenement($pid, 'clic', 'A cliqué : ' . (strpos($u, 'essai-') === 0 ? 'lien d\'essai ' . substr($u, 6) : (strpos($u, 'eval-') === 0 ? 'demande d\'évaluation ' . substr($u, 5) : 'vidéo / fiche ' . substr($u, 6))), strpos($u, 'essai-') === 0 ? 'demo' : null);
  header('Location: ' . $dest[$u], true, 302); exit;
}
if ($k === 'd') {   // téléchargement d'un document (lien valable 60 jours)
  $f = (string)($_GET['f'] ?? ''); $e = (int)($_GET['e'] ?? 0);
  if (!doc_ok($f) || $e < time() || !hash_equals(pk_sig("d|$f|$e|$pid"), $s)) { http_response_code(403); echo 'Lien expiré ou invalide.'; exit; }
  pk_evenement($pid, 'telecharge', 'A téléchargé : ' . $f);
  servir_doc($f);
}
http_response_code(404);

<?php
// Téléchargement d'un document commercial par lien signé et limité dans le temps (généré depuis le panneau).
declare(strict_types=1);
require __DIR__ . '/_lib.php';
header('X-Robots-Tag: noindex, nofollow');
$f = (string)($_GET['f'] ?? ''); $e = (int)($_GET['e'] ?? 0); $s = (string)($_GET['s'] ?? '');
if (!doc_ok($f)) { http_response_code(404); exit; }
if (cle_liens() === '' || $e < time() || $e > time() + 91 * 86400 || !hash_equals(doc_signe($f, $e), $s)) { http_response_code(403); echo 'Lien expiré ou invalide.'; exit; }
servir_doc($f, !empty($_GET['v']));

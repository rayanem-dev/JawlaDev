<?php
// Téléchargement d'un document commercial par lien signé et limité dans le temps (généré depuis le panneau).
declare(strict_types=1);
require __DIR__ . '/_lib.php';
header('X-Robots-Tag: noindex, nofollow');
$f = (string)($_GET['f'] ?? ''); $e = (int)($_GET['e'] ?? 0); $s = (string)($_GET['s'] ?? '');
if (!doc_ok($f)) { http_response_code(404); exit; }
if (cle_liens() === '' || $e < time() || $e > time() + 91 * 86400 || !hash_equals(doc_signe($f, $e), $s)) { http_response_code(403); echo 'Lien expiré ou invalide.'; exit; }
$types = ['pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'pdf' => 'application/pdf',
  'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
$path = __DIR__ . '/../assets/docs/' . $f;
header('Content-Type: ' . $types[strtolower(pathinfo($f, PATHINFO_EXTENSION))]);
header('Content-Disposition: attachment; filename="' . $f . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($path);

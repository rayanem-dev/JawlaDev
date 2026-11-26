<?php
// Média à adresse publique et temporaire (lien signé) : nécessaire à Instagram, qui lit l'image depuis une adresse web.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_pack.php';
require __DIR__ . '/_backup.php';
require __DIR__ . '/_social.php';
$t = (string)($_GET['t'] ?? ''); $k = (string)($_GET['k'] ?? ''); $e = (int)($_GET['e'] ?? 0); $s = (string)($_GET['s'] ?? '');
if (cle_liens() === '' || !in_array($t, ['image', 'video'], true) || $e < time() || $e > time() + 7200 || !hash_equals(substr(hash_hmac('sha256', "m|$t|$k|$e", cle_liens()), 0, 32), $s)) { http_response_code(403); exit; }
$f = soc_media_chemin(['type' => $t, 'key' => $k]); if (!$f) { http_response_code(404); exit; }
header('Content-Type: ' . ($t === 'image' ? 'image/jpeg' : 'video/mp4')); header('Content-Length: ' . filesize($f)); header('Cache-Control: private, max-age=600'); header('X-Robots-Tag: noindex'); readfile($f);

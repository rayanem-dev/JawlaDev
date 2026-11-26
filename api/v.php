<?php
// Compteur de visites de la vitrine : page, origine (?s=) et langue. Aucun cookie, aucune adresse IP conservée.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_commerce.php';
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !same_origin()) { http_response_code(204); exit; }
$d = body_json(); $page = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($d['p'] ?? ''))); $src = substr(preg_replace('/[^a-z0-9_\-]/', '', strtolower((string)($d['s'] ?? ''))), 0, 30);
$lang = in_array($d['l'] ?? '', ['fr', 'en', 'ar'], true) ? $d['l'] : 'fr';
if ($page === '' || strlen($page) > 30 || !limite('visite', 400, 3600)) { http_response_code(204); exit; }
vs_enregistre($page, $src, $lang); http_response_code(204);

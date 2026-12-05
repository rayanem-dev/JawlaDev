<?php
// Bouton WhatsApp de la vitrine : lecture publique du réglage (activé ou non, numéro, messages) et compteur de clics (sans cookie ni adresse IP).
// Réglages : panneau d'administration → Réglages → WhatsApp (_data/whatsapp.json).
declare(strict_types=1);
require __DIR__ . '/_lib.php';
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {   // un clic : application et langue seulement
  if (!same_origin() || !limite('wa', 120, 3600)) { http_response_code(204); exit; }
  $d = body_json(); $app = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($d['app'] ?? ''))); $l = in_array($d['l'] ?? '', ['fr', 'en', 'ar'], true) ? $d['l'] : 'fr';
  if ($app === '' || strlen($app) > 30) $app = 'accueil';
  store_update('wa_clics', function ($v) use ($app, $l) {
    $j = date('Y-m-d'); foreach (array_keys($v) as $k) if ($k < date('Y-m-d', strtotime('-120 days'))) unset($v[$k]);
    $v[$j][$app] = ($v[$j][$app] ?? 0) + 1; $v[$j]['_' . $l] = ($v[$j]['_' . $l] ?? 0) + 1; return $v; }, []);
  http_response_code(204); exit;
}
$c = wa_conf(); header('Content-Type: application/json; charset=utf-8');
echo json_encode($c['actif'] ? ['ok' => true, 'actif' => true, 'numero' => $c['numero'], 'flottant' => $c['flottant'], 'msg' => $c['msg']] : ['ok' => true, 'actif' => false]);

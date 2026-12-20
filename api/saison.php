<?php
// Thème saisonnier de la vitrine : lecture publique du réglage (actif, fête forcée, décalage de l'Hégire, fenêtres par fête).
// Réglages : panneau d'administration → Réglages → Saisons (_data/saison.json).
declare(strict_types=1);
require __DIR__ . '/_lib.php';
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex'); header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => true, 'conf' => sa_conf()]);

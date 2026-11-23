<?php
// Formulaire de contact de la vitrine : envoie le message à contact@jawladev.com et le classe dans les prospects.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['ok' => false], 405);
if (!same_origin()) json_out(['ok' => false, 'err' => 'origine'], 403);
$d = body_json();
// Pot de miel (champ caché que seuls les robots remplissent) et délai minimal de saisie.
if (($d['site'] ?? '') !== '' || (int)($d['t'] ?? 0) > 0 && (time() * 1000 - (int)$d['t']) < 2500) json_out(['ok' => true]);
if (!limite('contact', 4, 3600)) json_out(['ok' => false, 'err' => 'limite'], 429);
$nom = une_ligne((string)($d['nom'] ?? ''), 80);
$email = une_ligne((string)($d['email'] ?? ''), 120);
$tel = une_ligne((string)($d['tel'] ?? ''), 30);
$app = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($d['app'] ?? '')));
$msg = propre((string)($d['message'] ?? ''), 3000);
if ($nom === '' || !email_ok($email) || mb_strlen($msg) < 5) json_out(['ok' => false, 'err' => 'champs'], 422);
$sujet = 'Contact vitrine' . ($app !== '' ? ' — ' . $app : '') . ' — ' . $nom;
$texte = "Nom : $nom\nE-mail : $email\nTéléphone : $tel\nApplication : " . ($app ?: '(aucune)') . "\n\n$msg\n";
$envoye = envoyer_mail(MAILBOX_DEFAUT, MAILBOX_DEFAUT, $sujet, $texte, $email);
ajouter_prospect(['nom' => $nom, 'email' => $email, 'tel' => $tel, 'app' => $app, 'source' => 'formulaire', 'notes' => $msg,
  'historique' => [['d' => date('c'), 'type' => 'recu', 'txt' => 'Message reçu par le formulaire' . ($envoye ? '' : ' (e-mail non envoyé : à lire ici)')]]]);
json_out(['ok' => true]);

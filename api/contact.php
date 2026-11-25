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
$lang = in_array($d['lang'] ?? '', ['fr', 'en', 'ar'], true) ? $d['lang'] : 'fr';
$r = form_regle(form_conf(), $app);
if (($d['motif'] ?? '') === 'soutien') $r['prefix'] = 'Soutien au projet';
if (!$r['actif']) json_out(['ok' => false, 'err' => 'ferme'], 503);
$sujet = $r['prefix'] . ($app !== '' ? ' — ' . $app : '') . ' — ' . $nom;
$texte = "Nom : $nom\nE-mail : $email\nTéléphone : $tel\nApplication : " . ($app ?: '(aucune)') . "\nLangue : $lang\n\n$msg\n";
$envoye = envoyer_mail(MAILBOX_DEFAUT, $r['to'], $sujet, $texte, $email, $r['cc']);
ajouter_prospect(['nom' => $nom, 'email' => $email, 'tel' => $tel, 'app' => $app, 'source' => 'formulaire', 'notes' => $msg,
  'historique' => [['d' => date('c'), 'type' => 'recu', 'txt' => 'Message reçu par le formulaire' . ($envoye ? '' : ' (e-mail non envoyé : à lire ici)')]]]);
if ($r['auto']) {   // réponse automatique au visiteur, depuis la boîte de l'application
  $def = ['fr' => "Bonjour $nom,\n\nMerci pour votre message : nous l'avons bien reçu et nous vous répondons très vite.\n\nL'équipe JawlaDev\nhttps://jawladev.com/",
          'en' => "Hello $nom,\n\nThank you for your message: we have received it and will reply very soon.\n\nThe JawlaDev team\nhttps://jawladev.com/",
          'ar' => "مرحبًا $nom،\n\nشكرًا على رسالتك: لقد استلمناها وسنرد عليك قريبًا جدًا.\n\nفريق JawlaDev\nhttps://jawladev.com/"];
  $from = in_array($app, BOITES, true) ? $app . '@jawladev.com' : MAILBOX_DEFAUT;
  $sj = ['fr' => 'Nous avons bien reçu votre message', 'en' => 'We have received your message', 'ar' => 'استلمنا رسالتك'][$lang];
  envoyer_mail($from, $email, $sj, $r['auto_txt'] !== '' ? str_replace('{nom}', $nom, $r['auto_txt']) : $def[$lang]);
}
json_out(['ok' => true]);

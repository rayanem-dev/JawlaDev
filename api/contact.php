<?php
// Formulaire de contact de la vitrine : envoie le message à contact@jawladev.com et le classe dans les prospects.
declare(strict_types=1);
require __DIR__ . '/_lib.php';
require __DIR__ . '/_pack.php';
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
if (($d['motif'] ?? '') === 'evaluation') $r['prefix'] = "Demande d'évaluation";
if (($d['motif'] ?? '') === 'projet') $r['prefix'] = 'Demande de développement';
if (($d['motif'] ?? '') === 'serveur') $r['prefix'] = 'Demande serveurs et infrastructure';
if (($d['motif'] ?? '') === 'hebergement') $r['prefix'] = 'Demande hébergement et domaines';
if (!$r['actif']) json_out(['ok' => false, 'err' => 'ferme'], 503);
$sujet = $r['prefix'] . ($app !== '' ? ' — ' . $app : '') . ' — ' . $nom;
$texte = "Nom : $nom\nE-mail : $email\nTéléphone : $tel\nApplication : " . ($app ?: '(aucune)') . "\nLangue : $lang\n\n$msg\n";
$envoye = envoyer_mail(MAILBOX_DEFAUT, $r['to'], $sujet, $texte, $email, $r['cc']);
$origine = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string)($d['origine'] ?? ''))); $origine = substr($origine, 0, 30);
$motif = in_array($d['motif'] ?? '', ['demo', 'info', 'soutien', 'evaluation', 'projet', 'serveur', 'hebergement'], true) ? $d['motif'] : '';
$deja = null; foreach (store_read('prospects', []) as $x) if (strcasecmp((string)($x['email'] ?? ''), $email) === 0) { $deja = $x; break; }
$pro = ajouter_prospect(['nom' => $nom, 'email' => $email, 'tel' => $tel, 'app' => $app, 'source' => 'formulaire', 'notes' => $msg, 'lang' => $lang, 'origine' => $origine, 'motif' => $motif, 'optout' => (bool)($deja['optout'] ?? false),
  'historique' => [['d' => date('c'), 'type' => 'recu', 'txt' => ($motif === 'evaluation' ? 'Demande d\'évaluation reçue par le formulaire' : 'Message reçu par le formulaire') . ($origine !== '' ? ' (origine : ' . $origine . ')' : '') . ($envoye ? '' : ' (e-mail non envoyé : à lire ici)')]]]);
// Pack automatique et relances : seulement pour Siraj, Sijil et Darsy+, sur une demande de démo ou d'information, jamais pour un prospect désinscrit.
$packEnvoye = false;
if (pk_ok($app) && $motif !== '' && $motif !== 'soutien' && $motif !== 'evaluation' && $motif !== 'projet' && $motif !== 'serveur' && $motif !== 'hebergement' && empty($pro['optout'])) {
  $pc = pk_conf()[$app];
  $dejaSeq = is_array($deja['seq'] ?? null) && empty($deja['seq']['stop']) && empty($deja['seq']['fin']) && ($deja['seq']['prod'] ?? '') === $app;
  if ($pc['actif'] && !$dejaSeq) {
    if ($pc['pack_auto']) { [$packEnvoye] = pk_envoyer($pro, $app, $lang, 'pack'); }
    $id = $pro['id'];
    store_update('prospects', function ($l) use ($id, $app) { foreach ($l as &$x) if ($x['id'] === $id) $x['seq'] = ['prod' => $app, 'step' => 0, 'debut' => time(), 'stop' => false, 'fin' => false]; return $l; }, []);
  }
}
if ($r['auto'] && !$packEnvoye) {   // réponse automatique au visiteur, depuis la boîte de l'application
  if ($motif === 'evaluation') $def = ['fr' => "Bonjour $nom,\n\nMerci pour votre demande d'évaluation : nous préparons votre compte d'essai gratuit (durée à convenir) et revenons vers vous très vite avec vos accès.\n\nL'équipe JawlaDev\nhttps://jawladev.com/",
          'en' => "Hello $nom,\n\nThank you for your trial request: we are preparing your free trial account (duration to be agreed) and will get back to you very soon with your access.\n\nThe JawlaDev team\nhttps://jawladev.com/",
          'ar' => "مرحبًا $nom،\n\nشكرًا على طلب التقييم: نجهّز حسابك التجريبي المجاني (المدة حسب الاتفاق) وسنوافيك بالبيانات قريبًا جدًا.\n\nفريق JawlaDev\nhttps://jawladev.com/"];
  else $def = ['fr' => "Bonjour $nom,\n\nMerci pour votre message : nous l'avons bien reçu et nous vous répondons très vite.\n\nL'équipe JawlaDev\nhttps://jawladev.com/",
          'en' => "Hello $nom,\n\nThank you for your message: we have received it and will reply very soon.\n\nThe JawlaDev team\nhttps://jawladev.com/",
          'ar' => "مرحبًا $nom،\n\nشكرًا على رسالتك: لقد استلمناها وسنرد عليك قريبًا جدًا.\n\nفريق JawlaDev\nhttps://jawladev.com/"];
  $from = in_array($app, BOITES, true) ? $app . '@jawladev.com' : MAILBOX_DEFAUT;
  $sj = ['fr' => 'Nous avons bien reçu votre message', 'en' => 'We have received your message', 'ar' => 'استلمنا رسالتك'][$lang];
  envoyer_mail($from, $email, $sj, $r['auto_txt'] !== '' ? str_replace('{nom}', $nom, $r['auto_txt']) : $def[$lang]);
}
// Démo en un clic après l'inscription (lien suivi et signé : l'ouverture est inscrite dans la fiche du prospect).
$demo = null;
if ($motif === 'demo' && in_array($app, ['sijil', 'siraj', 'horeca', 'pompa', 'mahd', 'boutika', 'nadi'], true) && pk_ok($app) && empty($pro['optout'])) {
  $demo = ['url' => pk_lien_clic("essai-$app", $pro['id']), 'cred' => (($m = pk_catalogue()[$app]['essai']['mode'] ?? '') === 'demo-club') ? 'club' : $m === 'demo'];
}
json_out(['ok' => true] + ($demo ? ['demo' => $demo] : []));


<?php
// Packs commerciaux par produit (Siraj, Sijil, Darsy+) : e-mails prêts à envoyer, liens suivis, relances automatiques.
declare(strict_types=1);
const SITE_URL = 'https://jawladev.com';
const PACK_LANGS = ['fr', 'en', 'ar'];
const SIG_TEL = ''; // Téléphone / WhatsApp affiché sous la signature des e-mails (laisser vide pour ne rien afficher).

// Libellé d'un document selon son nom de fichier (présentation, dépliant, manuel).
function pk_doc_libelle(string $f, array $T): string {
  if (preg_match('~flyer|depliant~i', $f)) return $T['doc_flyer'] ?? $T['doc'];
  if (preg_match('~manuel~i', $f)) return $T['doc_manuel'] ?? $T['doc'];
  return $T['doc'];
}

function pk_catalogue(): array {
  return [
    'siraj' => ['nom' => 'Siraj', 'color' => '#D9822B', 'logo' => 'logo-siraj.png', 'boite' => 'siraj', 'gratuit' => false,
      'essai' => ['url' => 'https://siraj.jawladev.com/', 'mode' => 'demande'],
      'docs' => ['fr' => ['Siraj-presentation-fr.pptx'], 'ar' => ['Siraj-presentation-ar.pptx'], 'en' => ['Siraj-presentation-en.pptx']],
      'fr' => ['tag' => 'Gérez votre école de soutien simplement', 'subj' => 'Siraj : élèves, séances et paiements au même endroit',
        'acc' => 'Vous gérez votre école de soutien sans courir après les cahiers ni les paiements oubliés.',
        'pts' => ['Élèves, groupes et calendrier partagé, avec l\'appel fait en quelques secondes', 'Paiements suivis, reçus numérotés et des comptes clairs : encaissé, dépenses, résultat', 'Un espace parents pour voir les paiements et le suivi des séances']],
      'en' => ['tag' => 'Manage your tutoring school simply', 'pts' => ['Students, groups, a shared calendar and attendance in seconds', 'Payments, numbered receipts and clear accounting (collected, spent, result)', 'A parent space: payments and session follow-up']],
      'ar' => ['tag' => 'سيّر مدرسة الدعم بكل بساطة', 'pts' => ['التلاميذ والأفواج وتقويم مشترك وتسجيل الحضور في ثوانٍ', 'المدفوعات ووصولات مرقّمة ومحاسبة واضحة (المحصَّل والمصاريف والنتيجة)', 'فضاء للأولياء لمتابعة المدفوعات والحصص']]],
    'sijil' => ['nom' => 'Sijil', 'color' => '#2A6FDB', 'logo' => 'logo-sijil.png', 'boite' => 'sijil', 'gratuit' => false,
      'essai' => ['url' => 'https://sijil.jawladev.com/?c=DEMO', 'mode' => 'demo'],
      'docs' => ['fr' => ['Sijil-Presentation.pptx'], 'ar' => ['Sijil-Presentation.pptx'], 'en' => ['Sijil-Presentation.pptx']],
      'fr' => ['tag' => 'La gestion du temps de travail du personnel en rotation', 'pts' => ['Pointage en un clic, calendrier et rotation travail / repos', 'Demandes (congés, attestations…) et documents au même endroit', 'Attachement validé puis facture, avec exports PDF et Excel']],
      'en' => ['tag' => 'Working time management for rotating staff', 'pts' => ['One-click attendance, calendar and work / rest rotation', 'Requests (leave, certificates…) and documents in one place', 'Validated statement then invoice, with PDF and Excel exports']],
      'ar' => ['tag' => 'تسيير وقت العمل للمستخدمين بنظام المناوبة', 'pts' => ['تسجيل الحضور بنقرة وتقويم ومداورة عمل / راحة', 'الطلبات (عطل، شهادات…) والوثائق في مكان واحد', 'كشف معتمد ثم فاتورة مع تصدير PDF وExcel']]],
    'darsy' => ['nom' => 'Darsy+', 'color' => '#3B5BDB', 'logo' => 'logo-darsy.png', 'boite' => 'darsy', 'gratuit' => true,
      'essai' => ['url' => 'https://darsy.jawladev.com/?demo=1', 'mode' => 'demo'],
      'docs' => ['fr' => ['Darsy-Presentation-fr.pptx', 'Darsy-Manuel-fr.pdf'], 'ar' => ['Darsy-Presentation-ar.pptx', 'Darsy-Manuel-ar.pdf'], 'en' => ['Darsy-Presentation-en.pptx', 'Darsy-Manuel-en.pdf']],
      'fr' => ['tag' => 'Suivi des cours particuliers, des paiements et des rappels', 'pts' => ['Plusieurs enfants, chacun avec ses cours et son agenda de la semaine', 'Paiements aux professeurs suivis, reste à payer et rappels automatiques', 'Gratuit pour toute la famille, installable sur le téléphone']],
      'en' => ['tag' => 'Tracking of private lessons, payments and reminders', 'pts' => ['Several children, each with their own courses and weekly schedule', 'Teacher payments tracked, amount left to pay and automatic reminders', 'Free for the whole family, installs on your phone']],
      'ar' => ['tag' => 'متابعة الدروس الخصوصية والمدفوعات والتذكيرات', 'pts' => ['عدة أطفال، لكل طفل دروسه وجدول أسبوعه', 'متابعة مدفوعات الأساتذة والمتبقي للدفع وتذكيرات تلقائية', 'مجاني لكل العائلة ويُثبَّت على الهاتف']]],
    'mahd' => ['nom' => 'Mahd', 'color' => '#3f6fa3', 'logo' => 'logo-mahd.png', 'boite' => 'mahd', 'gratuit' => false,
      'essai' => ['url' => 'https://mahd.jawladev.com/', 'mode' => 'demande'],
      'docs' => ['fr' => ['Mahd-presentation-fr.pptx', 'Mahd-flyer-A5-recto-verso-fr.pdf'], 'en' => ['Mahd-presentation-en.pptx', 'Mahd-flyer-A5-recto-verso-en.pdf'], 'ar' => ['Mahd-presentation-ar.pptx', 'Mahd-flyer-A5-recto-verso-ar.pdf']],
      'fr' => ['tag' => 'Toute votre crèche, simplement.', 'subj' => 'Mahd : gagnez du temps chaque jour à la crèche',
        'acc' => 'En un coup d\'œil, vous voyez qui est présent, qui n\'a pas encore payé et ce que vous avez encaissé ce mois-ci.',
        'pts' => ['Les présences du jour, les impayés et les encaissements du mois sur un seul écran', 'Une fiche complète par enfant : parents, personnes autorisées à le récupérer, allergies, notes médicales', 'Une carte par enfant avec QR code, prête à imprimer']],
      'en' => ['tag' => 'Your whole daycare, made simple.', 'pts' => ['Today\'s attendance, unpaid fees, this month\'s collections', 'Child record: parents, authorised pick-up people, allergies, medical notes', 'Child card with QR code and barcode, ready to print']],
      'ar' => ['tag' => 'حضانتك كلها، ببساطة.', 'pts' => ['حاضرون اليوم، غير المدفوع، المحصَّل هذا الشهر', 'ملف الطفل : الأولياء، المرخّص لهم بالاستلام، الحساسية، الملاحظات الطبية', 'بطاقة الطفل برمز QR وشريط الرمز، جاهزة للطباعة']]],
    'boutika' => ['nom' => 'Boutika', 'color' => '#3E7D1F', 'logo' => 'logo-boutika.png', 'boite' => 'boutika', 'gratuit' => false,
      'essai' => ['url' => 'https://boutika.jawladev.com/', 'mode' => 'demande'],
      'docs' => ['fr' => ['Boutika-presentation-fr.pptx', 'Boutika-flyer.pdf'], 'en' => ['Boutika-presentation-en.pptx', 'Boutika-flyer-en.pdf'], 'ar' => ['Boutika-presentation-ar.pptx']],
      'fr' => ['tag' => 'La caisse, le stock et la livraison de votre commerce', 'pts' => ['Vente tactile : recherche, scan de code-barres, remises, ticket imprimable', 'Kiosque, cosmétique, alimentation ou commerce général, avec modèles prêts à l\'emploi', 'Commandes, tarifs par wilaya, affectation d\'un livreur']],
      'en' => ['tag' => 'The till, stock and delivery of your shop', 'pts' => ['Touch sales: search, barcode scan, discounts, printable receipt', 'Kiosk, cosmetics, food or general retail, with ready-made templates', 'Orders, rates per wilaya, delivery driver assignment']],
      'ar' => ['tag' => 'الصندوق والمخزون والتوصيل لمتجرك', 'pts' => ['بيع باللمس: بحث ومسح الباركود وتخفيضات وتذكرة للطباعة', 'كشك أو مستحضرات تجميل أو مواد غذائية أو تجارة عامة، مع نماذج جاهزة', 'طلبيات وتعريفة حسب الولاية وتعيين موصّل']]],
    'pompa' => ['nom' => 'Pompa', 'color' => '#1E5AA8', 'logo' => 'logo-pompa.png', 'boite' => 'pompa', 'gratuit' => false,
      'essai' => ['url' => 'https://pompa.jawladev.com/', 'mode' => 'demande'],
      'docs' => ['fr' => ['Pompa-presentation-fr.pptx', 'Pompa-flyer-A5-recto-verso-fr.pdf'], 'en' => ['Pompa-presentation-en.pptx', 'Pompa-flyer-A5-recto-verso-en.pdf'], 'ar' => ['Pompa-presentation-ar.pptx', 'Pompa-flyer-A5-recto-verso-ar.pdf']],
      'fr' => ['tag' => 'La gestion d\'une station-service : litres, recettes et écarts par pompiste', 'pts' => ['Ouvre son poste en saisissant l\'index de chaque pistolet', 'Écart par pompiste et par poste, avec alerte si un index ne se suit pas', 'Français, anglais et arabe ; clair ou sombre ; s\'installe sur le téléphone']],
      'en' => ['tag' => 'Filling-station management: litres, takings and discrepancies per attendant', 'pts' => ['Opens the shift by entering each nozzle\'s index', 'Discrepancy per attendant and shift, with an alert when an index does not match', 'French, English and Arabic; light or dark; installs on the phone']],
      'ar' => ['tag' => 'تسيير محطة وقود: اللترات والإيرادات والفروقات لكل عامل', 'pts' => ['يفتح مناوبته بإدخال عدّاد كل مسدس', 'الفرق لكل عامل ولكل مناوبة مع تنبيه إذا لم يتطابق العدّاد', 'الفرنسية والإنجليزية والعربية؛ فاتح أو داكن؛ يُثبَّت على الهاتف']]],
    'horeca' => ['nom' => 'Horeca', 'color' => '#1F8A70', 'logo' => '', 'boite' => 'horeca', 'gratuit' => false,
      'essai' => ['url' => 'https://horeca.jawladev.com/', 'mode' => 'demande'],
      'docs' => ['fr' => [], 'en' => [], 'ar' => []],
      'fr' => ['tag' => 'La gestion complète d\'une restauration collective multi-sites', 'pts' => ['Commande en un clic depuis le stock : l\'application calcule ce qu\'il faut commander', 'Effectifs prévus, préparés et servis', 'Stock central, stock de chaque site et stock global réel']],
      'en' => ['tag' => 'Complete multi-site catering management', 'pts' => ['One-click ordering from stock: the app works out what to order', 'Planned, prepared and served headcounts', 'Central stock, each site\'s stock and real overall stock']],
      'ar' => ['tag' => 'إدارة متكاملة للإطعام الجماعي متعدد المواقع', 'pts' => ['طلب بنقرة من المخزون: يحسب التطبيق ما يلزم طلبه', 'الأعداد المتوقعة والمحضّرة والمقدَّمة', 'مخزون مركزي ومخزون كل موقع والمخزون الفعلي الإجمالي']]],
    'jana' => ['nom' => 'Jana', 'color' => '#1B3A5F', 'logo' => 'logo-jana.png', 'boite' => 'jana', 'gratuit' => false,
      'essai' => ['url' => 'https://jawladev.com/#jana', 'mode' => 'demande'],
      'docs' => ['fr' => [], 'en' => [], 'ar' => []],
      'fr' => ['tag' => 'Commerce de proximité. Gestion Commerciale Complète (Supérettes & GMS).', 'pts' => ['Commerce de proximité. Gestion Commerciale Complète (Supérettes & GMS).']],
      'en' => ['tag' => 'Neighbourhood retail. Complete commercial management (convenience stores & supermarkets).', 'pts' => ['Neighbourhood retail. Complete commercial management (convenience stores & supermarkets).']],
      'ar' => ['tag' => 'التجارة القريبة. التسيير التجاري الكامل (المتاجر الصغيرة والأسواق الكبرى).', 'pts' => ['التجارة القريبة. التسيير التجاري الكامل (المتاجر الصغيرة والأسواق الكبرى).']]],
  ];
}
function pk_ok(string $p): bool { return isset(pk_catalogue()[$p]); }
function pk_lang(string $l): string { return in_array($l, PACK_LANGS, true) ? $l : 'fr'; }

// ---- textes (français / anglais / arabe) ----
function pk_txt(string $l): array {
  return [
    'fr' => ['hello' => 'Bonjour {nom},', 'thanks' => 'Merci de votre intérêt pour {p}. Voici de quoi vous faire une idée en quelques minutes :', 'essai' => 'Essayer {p} gratuitement', 'video' => 'Voir la vidéo (30 s)', 'doc' => 'La présentation', 'doc_flyer' => 'Le dépliant', 'doc_manuel' => 'Le manuel',
      'merci' => 'Merci de votre intérêt pour {p}.', 'pour_vous' => 'Ce que {p} fait pour vous :', 'voir' => 'Vous préférez voir d\'abord ?',
      'cred' => 'Identifiant : <b>demo</b> · mot de passe : <b>demo</b> (données fictives, aucune inscription).', 'demande' => 'Envie de l\'essayer avec vos propres données ? Répondez à cet e-mail et je vous envoie un accès personnel rapidement.', 'gratuit' => 'Darsy+ est <b>100 % gratuit</b> pour toute la famille : créez votre compte en une minute.',
      'q' => 'Une question ? Répondez simplement à cet e-mail.', 'sig' => 'Cordialement,', 'stop' => 'Si vous ne souhaitez plus recevoir de messages de notre part, répondez simplement « STOP ».', 'dir' => 'ltr',
      'subj_pack' => '{p} : votre présentation et votre essai', 'subj_pack_g' => '{p} : l\'application gratuite pour suivre les cours',
      's1' => 'Avez-vous pu essayer {p} ?', 's2' => '{p} : un échange de 15 minutes ?', 's3' => 'Dernier message de ma part',
      'b1' => 'Je me permets de revenir vers vous : avez-vous eu le temps d\'essayer {p} ? Cela prend quelques minutes, sans engagement.', 'b2' => 'Si vous le souhaitez, je peux vous présenter l\'essentiel de {p} en 15 minutes et répondre à vos questions. Répondez-moi avec le moment qui vous convient.', 'b2g' => 'Une question sur l\'installation ou l\'utilisation de {p} ? Répondez-moi, je vous aide avec plaisir.',
      'b3' => 'Je ne veux pas vous importuner : si le sujet n\'est plus d\'actualité, ignorez simplement ce message. Je reste disponible si besoin.'],
    'en' => ['hello' => 'Hello {nom},', 'thanks' => 'Thank you for your interest in {p}. Here is what you need to get a quick overview:', 'essai' => 'Try {p}', 'video' => 'Watch the video (30 s)', 'doc' => 'The presentation', 'doc_flyer' => 'The flyer', 'doc_manuel' => 'The manual',
      'merci' => 'Thank you for your interest in {p}.', 'pour_vous' => 'What {p} does for you:', 'voir' => 'Prefer to look first?',
      'cred' => 'Username: <b>demo</b> · password: <b>demo</b> (sample data, no sign-up).', 'demande' => 'For a trial with your own access, just reply to this email: we will send it quickly.', 'gratuit' => 'Darsy+ is <b>100% free</b> for the whole family: create your account in a minute.',
      'q' => 'A question? Just reply to this email.', 'sig' => 'Best regards,', 'stop' => 'If you no longer wish to receive messages from us, simply reply “STOP”.', 'dir' => 'ltr',
      'subj_pack' => '{p}: your presentation and your trial', 'subj_pack_g' => '{p}: the free app to follow lessons',
      's1' => 'Have you had a chance to try {p}?', 's2' => '{p}: a 15-minute chat?', 's3' => 'My last message',
      'b1' => 'I am following up: have you had time to try {p}? It takes a few minutes, with no commitment.', 'b2' => 'If you like, I can walk you through the essentials of {p} in 15 minutes and answer your questions. Reply with a time that suits you.', 'b2g' => 'Any question about installing or using {p}? Reply and I will gladly help.',
      'b3' => 'I do not want to bother you: if this is no longer relevant, just ignore this message. I remain available if needed.'],
    'ar' => ['hello' => 'مرحبًا {nom}،', 'thanks' => 'شكرًا لاهتمامكم بـ {p}. إليكم ما يكفي لتكوين فكرة في دقائق:', 'essai' => 'جرّبوا {p}', 'video' => 'شاهدوا الفيديو (30 ثانية)', 'doc' => 'العرض التقديمي', 'doc_flyer' => 'المطوية', 'doc_manuel' => 'الدليل',
      'merci' => 'شكرًا لاهتمامكم بـ {p}.', 'pour_vous' => 'ما يقدّمه {p} لكم:', 'voir' => 'تفضّلون الاطلاع أولًا؟',
      'cred' => 'المعرّف: <b>demo</b> · كلمة المرور: <b>demo</b> (بيانات تجريبية، دون تسجيل).', 'demande' => 'لتجربة بحساباتكم الخاصة، يكفي أن تردّوا على هذه الرسالة وسنرسلها لكم بسرعة.', 'gratuit' => '‏Darsy+ <b>مجاني تمامًا</b> لكل العائلة: أنشئ حسابك في دقيقة.',
      'q' => 'لديكم سؤال؟ يكفي أن تردّوا على هذه الرسالة.', 'sig' => 'مع أطيب التحيات،', 'stop' => 'إذا لم ترغبوا في تلقي رسائل منّا، يكفي أن تردّوا بكلمة «STOP».', 'dir' => 'rtl',
      'subj_pack' => '{p}: العرض التقديمي وتجربتكم', 'subj_pack_g' => '{p}: التطبيق المجاني لمتابعة الدروس',
      's1' => 'هل تمكّنتم من تجربة {p}؟', 's2' => '{p}: لقاء من 15 دقيقة؟', 's3' => 'رسالتي الأخيرة',
      'b1' => 'أعود إليكم للاطمئنان: هل وجدتم الوقت لتجربة {p}؟ الأمر يستغرق دقائق ودون أي التزام.', 'b2' => 'إن رغبتم، يمكنني عرض أهم ما في {p} خلال 15 دقيقة والإجابة عن أسئلتكم. ردّوا عليّ بالوقت الذي يناسبكم.', 'b2g' => 'هل لديكم سؤال حول تثبيت {p} أو استعماله؟ ردّوا عليّ وسأساعدكم بكل سرور.',
      'b3' => 'لا أريد إزعاجكم: إذا لم يعد الموضوع مهمًا فتجاهلوا هذه الرسالة ببساطة. وأبقى رهن إشارتكم عند الحاجة.'],
  ][pk_lang($l)];
}
function pk_txt_eval(string $l): array {
  return ['fr' => ['eval' => 'Demander mon évaluation gratuite', 'b1e' => 'Je me permets de revenir vers vous : avez-vous eu le temps de découvrir {p} ? Si cela vous convient, je vous ouvre gratuitement un compte d\'évaluation avec vos propres données, sans engagement : demandez-le en un clic.'],
    'en' => ['eval' => 'Request my free trial', 'b1e' => 'I am following up: have you had time to look at {p}? If it suits you, I will open a free evaluation account with your own data, with no commitment: request it in one click.'],
    'ar' => ['eval' => 'اطلب تقييمي المجاني', 'b1e' => 'أعود إليكم: هل وجدتم الوقت لاكتشاف {p}؟ إن ناسبكم، أفتح لكم مجانًا حساب تقييم ببياناتكم الخاصة ودون أي التزام: اطلبوه بنقرة واحدة.']][pk_lang($l)];
}
function pk_remplace(string $s, array $v): string { foreach ($v as $k => $x) $s = str_replace('{' . $k . '}', $x, $s); return $s; }

// ---- liens suivis (signés) ----
function pk_sig(string $m): string { return substr(hash_hmac('sha256', 't|' . $m, cle_liens()), 0, 24); }
function pk_lien_clic(string $cle, string $pid): string { return SITE_URL . '/api/t.php?k=c&u=' . rawurlencode($cle) . '&p=' . rawurlencode($pid) . '&s=' . pk_sig("c|$cle|$pid"); }
function pk_lien_doc(string $f, string $pid): string { $e = time() + 60 * 86400; return SITE_URL . '/api/t.php?k=d&f=' . rawurlencode($f) . '&e=' . $e . '&p=' . rawurlencode($pid) . '&s=' . pk_sig("d|$f|$e|$pid"); }
function pk_pixel(string $pid, string $pack): string { return SITE_URL . '/api/t.php?k=o&p=' . rawurlencode($pid) . '&x=' . rawurlencode($pack) . '&s=' . pk_sig("o|$pid|$pack"); }
// Destinations autorisées pour les clics suivis (aucune adresse libre : pas de redirection ouverte).
function pk_destinations(): array {
  $d = [];
  foreach (pk_catalogue() as $id => $p) { $d["essai-$id"] = $p['essai']['url']; if (!$p['gratuit']) $d["eval-$id"] = SITE_URL . '/#contact/' . $id . '/evaluation'; foreach (PACK_LANGS as $l) $d["fiche-$id-$l"] = SITE_URL . '/#' . $id; }
  return $d;
}

// ---- construction de l'e-mail ----
function pk_bouton(string $href, string $txt, string $couleur, bool $plein = true): string {
  $h = htmlspecialchars($href, ENT_QUOTES); $t = htmlspecialchars($txt, ENT_QUOTES);
  return $plein ? "<a href=\"$h\" style=\"display:inline-block;background:$couleur;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:8px;margin:4px 6px 4px 0\">$t</a>"
                : "<a href=\"$h\" style=\"display:inline-block;color:$couleur;text-decoration:none;font-weight:bold;padding:10px 20px;border:2px solid $couleur;border-radius:8px;margin:4px 6px 4px 0\">$t</a>";
}
function pk_cadre(array $p, string $l, string $corps, string $pixel = ''): string {
  $T = pk_txt($l); $rtl = $T['dir'] === 'rtl'; $al = $rtl ? 'right' : 'left';
  $logo = $p['logo'] !== '' ? SITE_URL . '/assets/img/' . $p['logo'] : '';
  $sig = "Rayane Redha Madani<br>JawlaDev · <a href=\"" . SITE_URL . "/\" style=\"color:{$p['color']}\">jawladev.com</a>" . (SIG_TEL !== '' ? ' · ' . htmlspecialchars(SIG_TEL) : '');
  return "<!doctype html><html dir=\"{$T['dir']}\" lang=\"$l\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width\"></head>"
   . "<body style=\"margin:0;background:#f2f4f8;font-family:Segoe UI,Tahoma,Arial,sans-serif;color:#1f2230\"><table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\"><tr><td align=\"center\" style=\"padding:18px\">"
   . "<table role=\"presentation\" width=\"600\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden\">"
   . "<tr><td style=\"background:{$p['color']};padding:22px 26px;text-align:$al\">" . ($logo !== '' ? "<img src=\"$logo\" width=\"54\" height=\"54\" alt=\"\" style=\"vertical-align:middle;border-radius:12px;background:#fff;margin-" . ($rtl ? 'left' : 'right') . ":12px\">" : '') . "<span style=\"color:#fff;font-size:26px;font-weight:bold;vertical-align:middle\">" . htmlspecialchars($p['nom']) . "</span>"
   . "<div style=\"color:#ffffffdd;font-size:15px;margin-top:8px\">" . htmlspecialchars($p[$l]['tag']) . "</div></td></tr>"
   . "<tr><td style=\"padding:24px 26px;text-align:$al;font-size:16px;line-height:1.6\">$corps"
   . "<p style=\"margin:22px 0 0\">{$T['sig']}<br>$sig</p></td></tr>"
   . "<tr><td style=\"padding:14px 26px;background:#f7f8fb;color:#6b7280;font-size:12px;text-align:$al\">" . $T['stop'] . "</td></tr></table></td></tr></table>$pixel</body></html>";
}
// Version texte : un lien par ligne.
function pk_texte_brut(string $html): string { $t = preg_replace('#<br\s*/?>|</p>|</tr>|</li>#i', "\n", $html) ?? ''; $t = preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', "\$2 : \$1\n", $t) ?? ''; return trim(html_entity_decode(strip_tags($t))); }

// Type : 'pack' | 'r1' | 'r2' | 'r3'. Retourne [sujet, html, texte].
function pk_construit(string $prod, string $l, string $type, array $pro): array {
  $cat = pk_catalogue(); $p = $cat[$prod]; $l = pk_lang($l); $T = pk_txt($l); $pid = (string)($pro['id'] ?? '');
  $nom = trim((string)($pro['nom'] ?? '')) ?: ($l === 'ar' ? 'السيد/السيدة' : ($l === 'en' ? 'there' : '')); $v = ['nom' => $nom, 'p' => $p['nom']];
  $hello = '<p style="margin:0 0 14px">' . htmlspecialchars(trim(pk_remplace($T['hello'], $v), ' ,')) . ($nom === '' ? '' : '') . '</p>';
  $hello = $nom === '' ? '<p style="margin:0 0 14px">' . ($l === 'ar' ? 'مرحبًا،' : ($l === 'en' ? 'Hello,' : 'Bonjour,')) . '</p>' : '<p style="margin:0 0 14px">' . htmlspecialchars(pk_remplace($T['hello'], $v)) . '</p>';
  $essai = pk_bouton(pk_lien_clic("essai-$prod", $pid), pk_remplace($T['essai'], $v), $p['color']);
  $note = $p['essai']['mode'] === 'demo' ? $T['cred'] : ($p['essai']['mode'] === 'gratuit' ? $T['gratuit'] : $T['demande']);
  if ($type === 'pack') {
    $pts = ''; foreach ($p[$l]['pts'] as $x) $pts .= '<li style="margin:0 0 6px">' . htmlspecialchars($x) . '</li>';
    // Un seul bouton principal (essai) ; vidéo et documents en boutons secondaires, chacun avec son propre libellé.
    $sec = pk_bouton(pk_lien_clic("fiche-$prod-$l", $pid), $T['video'], $p['color'], false);
    foreach ($p['docs'][$l] as $f) $sec .= pk_bouton(pk_lien_doc($f, $pid), pk_doc_libelle($f, $T), $p['color'], false);
    $acc = $p[$l]['acc'] ?? '';
    $intro = $acc !== '' ? '<p style="margin:0 0 12px">' . htmlspecialchars(pk_remplace($T['merci'], $v) . ' ' . $acc) . '</p><p style="margin:0 0 6px;font-weight:bold">' . htmlspecialchars(pk_remplace($T['pour_vous'], $v)) . '</p>'
                         : '<p style="margin:0 0 12px">' . pk_remplace($T['thanks'], $v) . '</p>';
    $q = $p['essai']['mode'] === 'demande' ? '' : '<p style="margin:12px 0 0">' . $T['q'] . '</p>'; // « répondez à cet e-mail » une seule fois
    $corps = $hello . $intro . '<ul style="margin:0 0 16px;padding-' . ($T['dir'] === 'rtl' ? 'right' : 'left') . ':20px">' . $pts . '</ul><p style="margin:0 0 6px">' . $essai . '</p>'
      . '<p style="margin:14px 0 4px;color:#444">' . $T['voir'] . '</p><p style="margin:0 0 6px">' . $sec . '</p><p style="margin:12px 0 0;color:#444">' . $note . '</p>' . $q;
    $sujet = $p[$l]['subj'] ?? pk_remplace($p['gratuit'] ? $T['subj_pack_g'] : $T['subj_pack'], $v);
    $px = '<img src="' . pk_pixel($pid, $prod) . '" width="1" height="1" alt="" style="display:block;border:0">';
    $html = pk_cadre($p, $l, $corps, $px);
  } else {
    $n = (int)substr($type, 1);
    $b = $n === 1 ? $T['b1'] : ($n === 2 ? ($p['gratuit'] ? $T['b2g'] : $T['b2']) : $T['b3']);
    $TE = pk_txt_eval($l); $evalu = $n === 1 && !$p['gratuit'];
    if ($evalu) { $b = $TE['b1e']; $essai .= pk_bouton(pk_lien_clic("eval-$prod", $pid), $TE['eval'], $p['color'], false); }
    $corps = $hello . '<p style="margin:0 0 14px">' . pk_remplace($b, $v) . '</p><p style="margin:0">' . $essai . '</p><p style="margin:12px 0 0;color:#444">' . $note . '</p>';
    $sujet = pk_remplace($T['s' . $n], $v);
    $html = pk_cadre($p, $l, $corps, '<img src="' . pk_pixel($pid, $prod . '-' . $type) . '" width="1" height="1" alt="" style="display:block;border:0">');
  }
  return [$sujet, $html, pk_texte_brut($html)];
}

// ---- envoi (multipart texte + HTML) ----
function pk_mail_html(string $de, string $a, string $sujet, string $html, string $texte, string $reponse): bool {
  $b = 'jd' . bin2hex(random_bytes(8));
  $h = ['MIME-Version: 1.0', "Content-Type: multipart/alternative; boundary=\"$b\"", 'From: JawlaDev <' . $de . '>', 'Reply-To: ' . $reponse, 'X-Mailer: JawlaDev'];
  $corps = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($texte))
         . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$b--";
  return @mail($a, '=?UTF-8?B?' . base64_encode($sujet) . '?=', $corps, implode("\r\n", $h), '-f' . $de);
}

// ---- configuration des relances (panneau → onglet Commercial) ----
function pk_conf(): array {
  $c = store_read('commerce', []); $c = is_array($c) ? $c : []; $out = [];
  foreach (array_keys(pk_catalogue()) as $id) {
    $x = $c['seq'][$id] ?? [];
    $d = is_array($x['delais'] ?? null) ? array_map('intval', array_slice($x['delais'], 0, 3)) : [3, 7, 14];
    while (count($d) < 3) $d[] = [3, 7, 14][count($d)];
    $out[$id] = ['actif' => ($x['actif'] ?? true) !== false, 'pack_auto' => ($x['pack_auto'] ?? true) !== false, 'delais' => array_map(fn($n) => max(1, min(60, $n)), $d)];
  }
  return $out;
}

// ---- envoi d'un pack ou d'une relance à un prospect (historique + fiche mises à jour) ----
function pk_envoyer(array $pro, string $prod, string $l, string $type = 'pack'): array {
  if (!pk_ok($prod) || !email_ok((string)($pro['email'] ?? ''))) return [false, 'adresse'];
  $cat = pk_catalogue()[$prod];
  [$sj, $html, $txt] = pk_construit($prod, $l, $type, $pro);
  $from = in_array($cat['boite'], BOITES, true) ? $cat['boite'] . '@jawladev.com' : MAILBOX_DEFAUT;
  $ok = pk_mail_html($from, (string)$pro['email'], $sj, $html, $txt, $from);
  if ($ok) store_update('prospects', function ($lst) use ($pro, $prod, $l, $type, $sj) {
    foreach ($lst as &$x) if ($x['id'] === $pro['id']) {
      $x['historique'][] = ['d' => date('c'), 'type' => 'envoye', 'txt' => ($type === 'pack' ? 'Pack ' . ucfirst($prod) . ' envoyé (' . strtoupper($l) . ')' : 'Relance ' . substr($type, 1) . ' (' . ucfirst($prod) . ') envoyée') . ' : ' . $sj];
      if ($type === 'pack') { $x['packs'][] = ['pack' => $prod, 'lang' => $l, 'date' => date('c')]; if (($x['statut'] ?? '') === 'nouveau') $x['statut'] = 'contacte'; }
      $x['maj'] = date('c');
    }
    return $lst;
  }, []);
  return [$ok, $ok ? '' : 'envoi'];
}

// ---- suivi (ouvertures, clics, téléchargements) : une trace par type et par heure ----
function pk_evenement(string $pid, string $type, string $txt, ?string $statut = null): void {
  if (!preg_match('/^[a-f0-9]{12}$/', $pid)) return;
  store_update('prospects', function ($l) use ($pid, $type, $txt, $statut) {
    foreach ($l as &$x) if ($x['id'] === $pid) {
      $h = $x['historique'] ?? [];
      foreach (array_slice($h, -8) as $e) if (($e['txt'] ?? '') === $txt && strtotime($e['d'] ?? '') > time() - 3600) return $l;
      $x['historique'][] = ['d' => date('c'), 'type' => $type, 'txt' => $txt]; $x['maj'] = date('c');
      if ($statut && in_array($x['statut'] ?? '', ['nouveau', 'contacte'], true)) $x['statut'] = $statut;
    }
    return $l;
  }, []);
}

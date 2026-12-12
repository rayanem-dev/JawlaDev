<?php
// Boîte à outils commerciale : e-mails prêts à envoyer, documents, par application. Les fichiers sont dans assets/docs/ (fermé au public),
// importés des kits des applications par outils/kit-import.py ; le panneau seul les lit et les envoie.
const KIT_APPS = ['siraj' => 'Siraj', 'sijil' => 'Sijil', 'darsy' => 'Darsy+', 'horeca' => 'Horeca', 'boutika' => 'Boutika', 'pompa' => 'Pompa', 'insaat' => 'Insaat', 'mahd' => 'Mahd', 'domino' => 'Domino'];
function kit_emails(): array {
  $j = json_decode((string)@file_get_contents(__DIR__ . '/../assets/docs/emails/index.json'), true);
  return is_array($j) ? $j : [];
}
function kit_email(string $f): ?array { foreach (kit_emails() as $e) if (($e['f'] ?? '') === $f && is_file(__DIR__ . '/../assets/docs/emails/' . $f)) return $e; return null; }
function kit_docs(): array {
  $out = [];
  foreach (glob(__DIR__ . '/../assets/docs/*.{pdf,pptx,docx,xlsx}', GLOB_BRACE) ?: [] as $p) {
    $f = basename($p); $app = strtolower(explode('-', $f)[0]); if (!isset(KIT_APPS[$app])) continue;
    $t = strtolower($f); $type = str_contains($t, 'presentation') ? 'presentation' : (str_contains($t, 'manuel') ? 'manuel' : (str_contains($t, 'flyer') ? 'flyer' : (str_contains($t, 'depliant') ? 'depliant' : (str_contains($t, 'affiche') ? 'affiche' : 'autre'))));
    $lang = preg_match('/-(fr|en|ar)\b/', $t, $m) ? $m[1] : 'fr';
    $out[] = ['app' => $app, 'f' => $f, 'type' => $type, 'lang' => $lang];
  }
  return $out;
}
function kit_lien_doc(string $f, int $jours = 30): string {
  $e = time() + $jours * 86400; $h = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  return $h . '://' . preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'jawladev.com') . '/api/doc.php?f=' . rawurlencode($f) . '&e=' . $e . '&s=' . doc_signe($f, $e);
}
// Remplace les repères [Prénom] / [Nom du commerce] (ou leurs équivalents anglais) ; sans prénom, la formule d'appel reste correcte.
function kit_remplace(string $s, string $prenom, string $commerce, bool $html): string {
  $e = fn($v) => $html ? htmlspecialchars($v, ENT_QUOTES, 'UTF-8') : $v;
  $s = str_replace(['[Nom du commerce]', '[Shop name]', '[اسم المتجر]', '[اسم المدرسة]', "[Nom de l'école]", '[Nom de l&#x27;école]', '[School name]'], $e($commerce), $s);
  $s = str_replace(['[Prénom]', '[First name]', '[الاسم]'], $e($prenom), $s);
  if ($prenom === '') $s = preg_replace('/ +([,!،])/u', '$1', $s);
  if ($commerce === '') $s = preg_replace('/ +([,!،.])/u', '$1', $s);
  return $s;
}
function kit_construit(array $e, string $prenom, string $commerce, array $docs): array {
  $c = (string)file_get_contents(__DIR__ . '/../assets/docs/emails/' . $e['f']);
  $html = $e['format'] === 'html';
  $c = kit_remplace($c, $prenom, $commerce, $html);
  $liens = [];
  foreach ($docs as $f) if (doc_ok((string)$f)) $liens[] = [(string)$f, kit_lien_doc((string)$f)];
  if ($html) {
    if ($liens) {
      $rtl = $e['lang'] === 'ar'; $tit = ['fr' => 'Documents joints (liens valables 30 jours)', 'en' => 'Documents (links valid for 30 days)', 'ar' => 'المستندات (الروابط صالحة 30 يومًا)'][$e['lang']] ?? '';
      $b = '<div style="max-width:600px;margin:12px auto;padding:12px 18px;font-family:Segoe UI,Arial,sans-serif;font-size:14px;border:1px solid #ddd;border-radius:10px" dir="' . ($rtl ? 'rtl' : 'ltr') . '"><b>' . $tit . '</b><ul style="margin:8px 0 0;padding-' . ($rtl ? 'right' : 'left') . ':20px">';
      foreach ($liens as [$f, $u]) $b .= '<li><a href="' . htmlspecialchars($u, ENT_QUOTES) . '">' . htmlspecialchars($f, ENT_QUOTES) . '</a></li>';
      // Repère <!--docs--> (avant la ligne STOP) si le modèle en a un, sinon en fin de message.
      if (strpos($c, '<!--docs-->') !== false) { $c = str_replace('<!--docs-->', str_replace('max-width:600px;margin:12px auto', 'margin:16px 0', $b) . '</ul></div>', $c); $n = 1; }
      else { $c = preg_replace('~</body>~i', $b . '</ul></div></body>', $c, 1, $n); if (!$n) $c .= $b . '</ul></div>'; }
    }
    $txt = trim(html_entity_decode(strip_tags(preg_replace('~<(style|head)[^>]*>.*?</\1>~is', '', $c)), ENT_QUOTES, 'UTF-8'));
    $txt = preg_replace("/[ \t]+/", ' ', preg_replace("/\n\s*\n+/", "\n\n", $txt));
    foreach ($liens as [$f, $u]) $txt .= "\n$f : $u";
  } else { $txt = $c; foreach ($liens as [$f, $u]) $txt .= "\n$f : $u"; }
  return [$e['sujet'] !== '' ? kit_remplace($e['sujet'], $prenom, $commerce, false) : 'JawlaDev', $html ? $c : '', $txt];
}

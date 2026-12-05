#!/usr/bin/env python3
"""Importe les e-mails prêts à envoyer des kits commerciaux des applications dans assets/docs/emails/<app>/ (dossier fermé au public,
servi par le panneau) et régénère assets/docs/emails/index.json. À relancer quand une application met son kit à jour.
Usage : python3 outils/kit-import.py /home/user   (dossier qui contient les dépôts clonés)"""
import os, re, sys, json, shutil, html
base = sys.argv[1] if len(sys.argv) > 1 else '/home/user'
out = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'assets', 'docs', 'emails')
L = ['fr', 'en', 'ar']
def std(d, p, r, c, t): return {(ty, l): (d + '/' + n.format(l=l)) for ty, n in (('premier', p), ('direction', r), ('relance', c), ('court', t)) if n for l in L}
SRC = {
  'boutika': std('boutika/kit/emails', 'premier-contact-{l}.html', 'direction-{l}.html', 'relance-{l}.html', None),
  'siraj': std('da3m/kit/emails', 'premier-contact-{l}.html', 'direction-{l}.html', 'relance-{l}.html', None),
  'pompa': std('pompa/kit/emails', '{l}/1-premier-contact.html', '{l}/2-version-direction.html', '{l}/3-relance.html', '{l}/4-message-court-whatsapp-sms.txt'),
  'mahd': std('mahd/kit/emails', 'premier-{l}.html', 'direction-{l}.html', 'relance-{l}.html', 'court-{l}.txt'),
  'domino': std('domino/kit/emails', 'Domino-email-01-premier-contact-{l}.html', 'Domino-email-02-direction-{l}.html', 'Domino-email-03-relance-{l}.html', 'Domino-email-04-message-court-{l}.html'),
  'sijil': {('premier', 'fr'): 'pointage-app/mail/email-commercial.html', ('presentation', 'fr'): 'pointage-app/mail/email-presentation.html'},
}
shutil.rmtree(out, ignore_errors=True); idx = []
for app, m in SRC.items():
    for (ty, l), rel in sorted(m.items()):
        src = os.path.join(base, rel)
        if not os.path.isfile(src): continue
        ext = os.path.splitext(src)[1]; txt = open(src, encoding='utf-8').read()
        if re.search(r'github\.io|raw\.githubusercontent', txt): print('IGNORÉ (adresse GitHub)', rel); continue
        os.makedirs(os.path.join(out, app), exist_ok=True)
        name = f'{ty}-{l}{ext}'; open(os.path.join(out, app, name), 'w', encoding='utf-8').write(txt)
        if ext == '.html':
            t = re.search(r'<title>(.*?)</title>', txt, re.S); sujet = html.unescape(t.group(1).strip()) if t else ''
        else:
            o = re.match(r'\s*(?:Objet|Subject|الموضوع)\s*:\s*(.+)', txt); sujet = o.group(1).strip() if o else ''
        idx.append({'app': app, 'type': ty, 'lang': l, 'f': f'{app}/{name}', 'sujet': sujet[:150], 'format': ext[1:]})
json.dump(idx, open(os.path.join(out, 'index.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print(len(idx), 'e-mails importés')

# JawlaDev — la vitrine (jawladev.com)

Vitrine commerciale (FR / EN / AR) des applications JawlaDev : une page d'accueil en tuiles, une fiche par application (captures, fonctions par thèmes, versions), « Nos services », « Offre de service » et « Contact », plus les projets en cours avec jauge de progression.
Site statique (HTML / JS) avec une petite API PHP (`api/`) pour le contact et le panneau d'administration (`admin/`). **Aucun code d'application n'est publié ici** : seulement des descriptions et des notes de version.

Le dépôt est privé. Lire d'abord `docs/PASSATION.md` (état, consignes, reste à faire) et `CLAUDE.md`.

## Modifier le contenu
Tout est dans `assets/data.js` : applications, réalisations, services, notes de version (`releases`), projets en cours (`progress` de 0 à 100), textes des 3 langues.
À chaque livraison, incrémenter `version` (format `AAAA.MM.JJ.n`) ; `version.json` doit être identique.

## Mise en ligne (FTPS vers jawladev.com)
Plus aucun GitHub Pages : le site est publié sur l'hébergement jawladev.com par FTPS.
- Le workflow `.github/workflows/hebergement.yml` publie à chaque push sur la branche de publication. Il sauvegarde d'abord la vitrine, retire du paquet les fichiers qui ne doivent pas être publics (`docs/`, `.github/`, `README.md`, `assets/docs/` fermé au public), génère `version.json` et `api/_secret.php`, puis envoie le tout.
- Secrets GitHub (Settings → Secrets and variables → Actions) : `FTP_USERNAME`, `FTP_PASSWORD`, `ADMIN_PASSWORD` (mot de passe du panneau ; sans lui le panneau reste fermé). Variable : `FTP_DIR` (dossier distant).
- `.htaccess` force HTTPS et le domaine sans `www`. Les données du panneau vivent dans `_data/` (hors dépôt, accès interdit).
- Tâches planifiées (cron de l'hébergeur) : `api/posts-cron.php` (toutes les 15 min), `api/sequences-cron.php` (quotidienne), `api/backup-cron.php` ; le jeton `t` est affiché dans le panneau.

## Contrôle avant livraison
Serveur local (`python3 -m http.server`), puis Playwright (Chromium) sur les 13 pages × 3 langues × clair / sombre × ordinateur / téléphone : zéro erreur JavaScript, zéro image cassée, zéro défilement horizontal, `dir` et `lang` justes (voir `CLAUDE.md`).

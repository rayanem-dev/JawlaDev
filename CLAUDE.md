# JawlaDev : la vitrine (jawladev.com)

Répondre et écrire les commits en français. Interface en trois langues : français (source), anglais, arabe (de droite à gauche).

## Rôle et décisions du propriétaire (novembre 2026)
- Ce dépôt est **la vitrine commerciale** `https://jawladev.com/` : une page d'accueil en lanceur d'applications (tuiles), une fiche par application (présentation par thèmes, captures, présentations et manuels à télécharger, versions), « Nos services », « Offre de service », « Contact ». Site statique, sans base de données ni connexion. **Aucun code d'application n'est publié ici.**
- Tout le code reste sur GitHub en **dépôt privé** (le propriétaire passe lui-même les dépôts de public à privé à la fin de la migration). Plus aucun GitHub Pages : la vitrine est publiée par FTPS sur l'hébergement jawladev.com (`.github/workflows/hebergement.yml`, secrets `FTP_USERNAME` / `FTP_PASSWORD`, variable `FTP_DIR`). `pages.yml` (GitHub Pages) a été supprimé le 24/11.
- Chaque application est servie sur son sous-domaine `https://<nom>.jawladev.com/`. **Chaque application se règle dans sa propre session** (son dépôt, son `CLAUDE.md`) ; cette session ne fait que la vitrine : elle active une fiche quand l'application annonce « prête pour la vitrine », après avoir vérifié que l'adresse répond.

## Panneau d'administration et contact (novembre 2026)
- `admin/` (lien discret « · » en bas de page) : tableau des applications (en ligne ? version, normes : HTTPS, pied de page, signature → jawladev.com, aucune adresse GitHub, version.json, CORS, icône, manifest ; démo, kits, tâches), ventes et prospects (fiches, statuts, historique, e-mail depuis la boîte de l'appli, WhatsApp, archivage, export CSV), kits com / réseau, publications (liens de partage prêts ; la publication automatique demande des clés d'API), boîtes e-mail. Données dans `_data/` (hors dépôt, interdit d'accès par `.htaccess`).
- `api/contact.php` (formulaire de la vitrine → `contact@jawladev.com` + fiche prospect), `api/admin.php` (connexion par mot de passe, jeton CSRF, limites d'essais). Le mot de passe vient du **secret GitHub `ADMIN_PASSWORD`** : le workflow en tire `api/_secret.php` (hash bcrypt) ; sans ce secret le panneau reste fermé.
- Boîtes : `contact@`, `boutika@`, `darsy@`, `horeca@`, `insaat@`, `pompa@`, `sijil@`, `siraj@jawladev.com` (à créer chez l'hébergeur ; chaque fiche d'appli affiche la sienne).
- Les contrôles du panneau s'appuient sur les mêmes normes que le contrat ci-dessous.

## Contrat avec chaque application (à vérifier avant d'activer)
`https://<nom>.jawladev.com/` répond en HTTPS ; `version.json` et `icon-512.png` à la racine, lisibles par `https://jawladev.com` (en-tête CORS) ; aucune adresse `github.io` ni `raw.githubusercontent.com` ; démo en un clic `demo` / `demo`. La vitrine lit `https://<nom>.jawladev.com/version.json` et `icon-512.png` (champs `feed` et `liveLogo` de `assets/data.js`) ; s'ils ne répondent pas, elle garde les textes et la copie locale du logo.

## Mode d'emploi de `assets/data.js` (tout le contenu y est)
- `apps` (applications en ligne ou bientôt en ligne) et `upcoming` (projets en cours avec `progress` 0 à 100) ; `works` (réalisations) ; `services` ; `i18n` (FR / EN / AR de l'interface).
- Une application : `id`, `name` (« Latin / arabe »), `tagline`, `stage` (`alpha` / `beta`), `url` (bouton « Ouvrir ») ou `demo` (bouton « Demander une démo » ou lien d'essai), `enLigne: false` (tuile grisée « Bientôt en ligne », bouton inactif : **retirer ce drapeau pour activer**), `feed` et `liveLogo` (adresse du `version.json` et de l'icône sur son sous-domaine), `pitch` (`intro`, `groups` = thèmes avec leurs fonctionnalités, `outro` facultatif), `shots` (captures ; `srcAr` = version arabe), `links` (présentations, manuels), `releases` (une phrase simple par version, **sans détail technique**, en FR / EN / AR).
- Toute phrase visible existe en français, anglais et arabe (aucune traduction manquante : un contrôle automatique le vérifie, voir ci-dessous).
- À chaque livraison : incrémenter `version` dans `assets/data.js` (format `AAAA.MM.JJ.n`) ; `version.json` doit être identique (le pied de page affiche ✓ / ⚠ / ? par comparaison).
- Pied de page, langue et thème clair / sombre : brique `basdepage` de `rayanem-dev/lib` (copiée telle quelle) ; bouton « Installer » : brique `boutoninstaller` de `lib`. Ne pas les recoder ni changer leur design.
- Jamais de `innerHTML` avec des données (tout passe par `esc()` et `T()`). Les captures et les textes ne contiennent ni nom de client réel ni donnée personnelle ; ne pas publier de photo de personne tierce sans droit.

## Contrôle complet avant livraison
Serveur local (`python3 -m http.server`), puis, avec Playwright (Chromium) : les 13 pages (accueil, une par application, réalisations, services, contact) × 3 langues × clair / sombre × ordinateur / téléphone ; exiger zéro erreur JavaScript, zéro image cassée, zéro défilement horizontal, `dir` et `lang` justes, pied de page dans la langue choisie, titre de page propre à chaque page, fichiers référencés présents, aucune traduction manquante.

## À faire (suite de la migration)
1. **Darsy+** : quand `https://darsy.jawladev.com/` répond (session Darsy+), passer `url`, `feed` et `liveLogo` de `rayanem-dev.github.io/darsy/` à `https://darsy.jawladev.com/` (dernière référence GitHub de la vitrine).
2. **Siraj** : activée dans `apps` (bêta, `https://siraj.jawladev.com/`). Siraj Pro est retiré de la vitrine pour le moment (à recréer dans `upcoming` quand le projet démarre).
3. **Sijil** : le bouton « Demander une démo » ouvre `https://jawladev.com/sijil/` ; l'essai étant immédiat (`demo` / `demo`), le renommer « Essayer la démo » ; adresse à passer en `https://sijil.jawladev.com/` quand la session Sijil la bascule.
4. **Pompa, Boutika, Horeca, Insaat** : ajouter `feed` / `liveLogo` (Pompa, Insaat), retirer `enLigne: false` (Boutika ; Horeca activée le 24/11) et ouvrir leur fiche seulement après l'annonce de leur session ; remplacer le bouton WhatsApp de Pompa par la démo quand elle existe.
5. **Insaat** : la capture de l'accueil montre des photos de récitants (droit à l'image) : la remplacer par une capture sans portrait ou obtenir l'autorisation.
6. Passer le dépôt en privé (le propriétaire le fait ; `pages.yml` est déjà retiré).
7. **Affinage** : traductions relues par un locuteur arabe, kit commercial de chaque application (`assets/docs/`), kit réseaux sociaux (`kit-reseau/`, voir son `LISEZMOI.md`).

## Pages produit (design)
Chaque fiche : bandeau en dégradé aux couleurs de l'appli (logo, nom, accroche, **Ouvrir / Demander une démo / Contact**), diaporama animé des captures dans un cadre d'appareil (navigateur ou téléphone, défilement automatique, clic = agrandir), phrase d'accroche, fonctions par thèmes (onglets), versions, appel à l'action final. « Demander une démo » et « Contact » ouvrent le formulaire avec l'appli présélectionnée (`#contact/<id>/demo`). **Plus aucun document (PowerPoint, PDF) sur les pages publiques** : ils sont dans l'onglet « Documents » du panneau, à envoyer aux prospects. Idées d'évolution : courte vidéo d'animation (MP4/WebM) par appli à la place du diaporama.

## Contact (24/11)
Plus aucun numéro de téléphone ni WhatsApp sur le site : uniquement des formulaires (page Contact avec sélecteur d'application, et au bas de chaque fiche avec l'application fixée ; « Demander une démo » / « Contact » du bandeau descendent au formulaire). Réglages dans le panneau, onglet « Formulaires » (`_data/formconfig.json`) : actif ou non, destinataire, copie, début d'objet, réponse automatique au visiteur ; une application sans réglage suit le réglage général (par défaut `contact@jawladev.com`).

## Sauvegardes (25/11)
Onglet « Sauvegardes » du panneau : pour chaque site (vitrine, Siraj, Insaat, Darsy+, Horeca, Sijil, Boutika, Pompa), sauvegarde du **code (zip)** et de la **base MySQL (.sql.gz, dump en PHP pur)** en un clic ou par tâche cron (`api/backup-cron.php?t=JETON&site=all`, jeton affiché dans le panneau), téléchargement, suppression, **restauration du code** (avec sauvegarde de sécurité automatique), rétention réglable. Réglages dans `_data/backupconf.json` (mots de passe de base chiffrés AES-256-GCM, clé dérivée de `ADMIN_PASSWORD`) ; fichiers dans `~/_jawladev-backups/` (hors dossier web) ou, à défaut, `_data/backups/`. Le dossier de chaque site doit être renseigné (bouton « Détecter » : cherche `<nom>.jawladev.com`, lit le `.env` Laravel ou un `config.php`). La vitrine est sauvegardée automatiquement avant chaque publication (`hebergement.yml`). **Chaque application doit appeler le même point d'entrée avant son propre déploiement** : `curl "https://jawladev.com/api/backup-cron.php?t=JETON&site=<id>"` (voir `lib/hebergement/README.md`). La restauration de la base se fait par import du .sql.gz (phpMyAdmin) : volontairement pas en un clic.

## Page « Soutenir le projet » d'Insaat (25/11)
Route `#insaat/soutenir` (lien « Soutenir le projet » / « ادعم المشروع » du bandeau d'Insaat, même onglet) : reprend la page `/soutenir` de l'application dans le thème de la vitrine. Verset et douaa = texte du propriétaire **copié tel quel** depuis `resources/client/web-player/soutien/support-page.tsx` du dépôt Insaat (`window.PORTAL.soutien` dans `data.js`) : ne pas les modifier ; si l'application les change, recopier. Statistiques (récitants, sourates, espace) lues en direct sur `https://insaat.jawladev.com/api/v1/site-stats` ; capacité d'hébergement fixée à 10 Go dans `data.js` (`capaciteGo`, à aligner sur `public/soutien.json` d'Insaat). Le formulaire envoie « Soutien au projet » avec l'application `insaat` : régler son destinataire sur `insaat@jawladev.com` dans le panneau (Formulaires).

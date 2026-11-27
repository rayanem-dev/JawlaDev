# PASSATION — vitrine JawlaDev (jawladev.com)

Rédigée le 27/11/2026 pour qu'une autre session Claude (autre compte, ou après la réinitialisation de lundi) reprenne **sans reposer de questions**. Ne recopie pas ce qui est déjà bien écrit : le détail fonctionnel complet (panneau, API, réseaux, devis, sauvegardes…) est dans **`CLAUDE.md`** (à lire en entier). Le `README.md` est **périmé** (il parle encore de GitHub Pages et de « sans PHP ») : ne pas s'y fier, `CLAUDE.md` fait foi.

## 1. Le projet
Vitrine commerciale de JawlaDev : page d'accueil en tuiles d'applications (Siraj, Sijil, Darsy+, Horeca, Boutika, Pompa, Insaat), une fiche par application (FR / EN / AR, arabe de droite à gauche), services, contact, plus un **panneau d'administration** (`/admin/`) et une petite API PHP à fichiers JSON. Technologie : site statique en JavaScript sans framework (`assets/data.js` = tout le contenu, `assets/app.js`, `assets/style.css`) + PHP (`api/*.php`) sans base de données (données dans `_data/`, hors dépôt). En ligne : **https://jawladev.com/** (dépôt GitHub `rayanem-dev/RayaNet`, dossier local `/home/user/RayaNet`). Chaque application tourne sur son sous-domaine `https://<nom>.jawladev.com/` et se règle dans **sa propre session** : cette session ne fait que la vitrine.

## 2. Où on en est (27/11/2026)
Version publiée : **2026.11.27.3** (`assets/data.js` → `version`, identique à `version.json`). Dernier commit : fiche Darsy+ (démo en un clic, kit, étiquette alpha retirée), venu d'une autre session via la PR #4.

**Fait et vérifié (en direct le 26/11)**
- Déploiement FTPS réussi ; `_data/`, `assets/docs/`, `CLAUDE.md` renvoient 403 en ligne ; les sous-sites répondent 200 ; en-têtes de sécurité (`.htaccess`, limités à l'hôte de la vitrine) testés sur un vrai Apache local.
- Tuiles, fiches, vidéos (21 : 7 produits × 3 langues), formulaires de contact, page `#insaat/soutenir`, historique de versions et dernières récitations d'Insaat (lus côté serveur), compteurs Insaat.
- Panneau : Commercial, Applications (contrôle des normes), Ventes & prospects, Devis, Clients & licences, Formulaires, Sauvegardes, Réseaux, Documents, Kits, Boîtes e-mail ; connexion par mot de passe + CSRF + limites d'essais.
- Versions en ligne constatées le 26/11 : Siraj 2026.11.25.1 (CORS ok), Sijil 3.54.0, Horeca 23.7, Boutika 1.2.1, Insaat 1.5.2, Darsy+ 2026.11.23.2, Pompa 1.1.3 (**sans** en-tête CORS).
- Étiquettes alpha / bêta retirées pour Siraj, Sijil, Horeca, Boutika, Insaat (et Darsy+ par la PR #4 : revérifier `grep -n '"stage"' assets/data.js`, il ne doit rester que Pompa en `beta`).
- Kits commerciaux propres (contrôle par extraction de texte) : **Sijil** (présentation) et **Darsy+** (manuels et présentations FR / EN / AR, adresse `darsy.jawladev.com`, ni `github.io`, ni téléphone, ni gmail).

**Fait mais PAS testé en conditions réelles**
- **Publication Facebook, Instagram, LinkedIn** (`api/_social.php`) : essayée seulement contre des serveurs simulés (`JD_GRAPH_API`, `JD_LI_API`, `JD_TG_API`). Autorisations, versions d'API (Graph v21.0, LinkedIn 202405) et validations des plateformes à confirmer avec de vrais comptes. Telegram : idem, jamais essayé avec le vrai bot.
- **Envois d'e-mails réels** (formulaire de contact, packs, relances, devis, rappels de licence) : jamais reçus dans de vraies boîtes ; les 8 boîtes `@jawladev.com` ne sont peut-être pas encore créées.
- **Tâches cron** (publications toutes les 15 min, relances quotidiennes, sauvegarde nocturne) : écrites et testées en local, **pas encore programmées** chez l'hébergeur.
- **Sauvegardes** : testées en local ; chemins, dossiers et bases réels des sites non renseignés (bouton « Détecter » à lancer).
- **Musique des vidéos** : synthétisée, jamais écoutée par le propriétaire ; Arabe : traductions jamais relues par un arabophone.
- Contrôle complet 13 pages × 3 langues × clair/sombre × ordinateur/téléphone (voir `CLAUDE.md`) : fait en cours de route, **pas rejoué sur la version .13**.

**Cassé ou bloqué**
- **Kits (mis à jour le 27/11, version 2026.11.27.3)** : Siraj, Boutika, Sijil, Pompa et Darsy+ ont annoncé « kit prêt » ; fichiers contrôlés (texte des PDF et PPTX : zéro `github.io`, zéro téléphone / gmail, adresse `https://<nom>.jawladev.com/` présente ; codes QR des flyers et dépliants décodés = bonne adresse) puis copiés dans `assets/docs/` et listés dans les `links` de chaque fiche (onglet Documents). **Manuels Siraj, Boutika, Sijil, Pompa volontairement NON listés** : ils contiennent un chapitre « Console éditeur / compte éditeur / Pour l'éditeur » (contenu interne, jamais publié) — ceux de Siraj et Boutika sont dans le dépôt mais sans lien ; ceux de Sijil et Pompa n'ont pas été copiés. À décider avec le propriétaire : demander aux sessions des versions « clients » des manuels, ou accepter de les envoyer tels quels. La présentation Boutika contient une diapositive « Pour l'éditeur : vendre à plusieurs boutiques » (à valider). Les présentations n'ont pas de QR (Sijil n'affiche même aucune adresse). Restent **sans kit : Horeca et Insaat**.
- **Pompa** : `version.json` sans CORS `Access-Control-Allow-Origin: https://jawladev.com` (à corriger dans la session Pompa), donc `stage: "beta"` reste ; la fiche et le texte « Version Google ou PHP/MySQL » (Apps Script) sont périmés (Apps Script est gelé) ; le bouton de démo passe encore par WhatsApp (`demo: "whatsapp"`), à remplacer quand la démo en un clic existe.
- Les phrases de versions (`releases`) de Pompa, Boutika, Siraj, Horeca dans `data.js` sont anciennes (Insaat est automatique ; Darsy+ à jour).

## 3. Consignes du propriétaire (décisions prises : ne pas rediscuter)
- **Langue** : répondre en français, commits en français. Interface en 3 langues (FR source, EN, AR), toute phrase visible traduite (un contrôle automatique existe).
- **Ne toucher à AUCUN autre dépôt** (« pas touche aux autres repo, ils marchent, ils sont intacts ») : chaque application se règle dans sa session. Cette session lit les dépôts (via `add_repo`) mais n'y écrit pas. Ne pas passer un dépôt en privé (le propriétaire le fait lui-même).
- **Tout automatique, sans demander** : exécuter corrections, tests, commits, pushs ; ne s'arrêter que pour ce qui exige le propriétaire (secrets GitHub, DNS, hébergeur, jetons des réseaux) et le dire en peu de mots.
- **Branche et publication** : une seule branche de travail, `claude/portail-apps-releases-4yiztm`. **Chaque push sur cette branche déploie le site** par FTPS (`.github/workflows/hebergement.yml`) : pousser seulement un travail fini et vérifié ; pour un push de documentation seule, mettre `[skip ci]` dans le message. Pas de pull request sauf demande. Fin de message de commit : lignes `Co-Authored-By` / `Claude-Session` données par le système.
- **Version** : à chaque livraison, incrémenter `version` dans `assets/data.js` (`AAAA.MM.JJ.n`) **et** `version.json` (identiques).
- **Contact** : plus aucun numéro de téléphone ni WhatsApp sur le site ; uniquement des formulaires. Aucun document PowerPoint/PDF sur les pages publiques (ils sont dans l'onglet Documents du panneau).
- **Applications gratuites** (Darsy+, Insaat) : pas de bouton « Demander une démo » (drapeau `nodemo`) ; badge « Gratuit » pour Darsy+.
- **Contenu interne jamais publié** : compte suprême, console de l'éditeur, outil d'étiquetage, « pour les récitants et l'éditeur ». Pas de portrait de récitant (droit à l'image) dans les captures, vidéos ou visuels ; aucune photo de tiers.
- **Texte du propriétaire à ne pas modifier** : verset et douaa de la page « Soutenir » d'Insaat (copiés tels quels depuis le dépôt Insaat).
- **Honnêteté** : ne jamais écrire « fait » pour ce qui n'est pas vérifié ; ne jamais inventer de notes de version (reprendre celles de l'application) ni de prix (saisis par le propriétaire dans Devis).
- **Pied de page, langue, thème, bouton Installer** : briques `basdepage` / `boutoninstaller` de `rayanem-dev/lib`, copiées telles quelles ; design validé, ne pas le modifier.
- Jamais de `innerHTML` avec des données (tout passe par `esc()` et `T()`).
- Kits : seules les sessions des applications régénèrent leurs documents ; la vitrine ne fait que copier leurs fichiers après contrôle.

## 4. Reste à faire (par priorité)
0. **Avant tout nouveau déploiement** : empêcher la publication de `docs/` (voir §5, « Déployer »).
1. **Kits commerciaux** : le propriétaire colle le prompt commun dans chaque session d'application (règles : zéro téléphone / gmail / `github.io`, adresses `https://<nom>.jawladev.com/`, QR code, FR/EN/AR, noms de fichiers `<Produit>-presentation-<fr|en|ar>.pptx`, `<Produit>-manuel-<langue>.pdf`). À la réception de « kit à jour pour la vitrine » : récupérer les fichiers (`add_repo` en lecture), **refaire le contrôle** (`pdftotext` pour les PDF ; pour les PPTX `unzip -p f 'ppt/slides/*.xml' 'ppt/notesSlides/*.xml'` puis `sed 's/<[^>]*>/ /g'`, chercher `github.io`, téléphone, `gmail`, noms de clients ; présence de l'adresse `.jawladev.com`), copier dans `assets/docs/` (remplacer les noms existants), vérifier les `links` de la fiche dans `assets/data.js` et l'onglet Documents de l'admin (`admin/admin.js`), incrémenter la version. Reçus et contrôlés le 27/11 : Siraj, Boutika, Sijil, Pompa, Darsy+. Restent à produire : Horeca et Insaat (créer) ; manuels « clients » sans chapitre éditeur.
2. **Pompa** (après l'annonce de sa session) : ajouter le CORS ; retirer `stage: "beta"` ; remplacer `demo: "whatsapp"` par la démo ; réécrire `outro` (plus d'Apps Script) ; mettre à jour `releases`. **Darsy+** : vérifier que la démo en un clic fonctionne en ligne (`?demo=1`), mettre à jour la version.
3. **Rafraîchir les `releases` périmées** (Siraj, Boutika, Horeca, Pompa) à partir de leurs vraies notes de version (lues dans leurs dépôts ou leurs changelogs publics) ; une phrase simple, sans détail technique, FR/EN/AR.
4. **Rejouer le contrôle complet avant lancement** (voir `CLAUDE.md`, « Contrôle complet avant livraison ») sur la version courante ; corriger les défauts.
5. **Mémoire Insaat** (voir `CLAUDE.md`, « À faire (mémoire) ») : annonce automatique de chaque nouvelle récitation sur Telegram/Facebook/LinkedIn avec lien suivi (`posts-cron.php` compare la liste des albums au dernier identifiant vu, stocké dans `_data/`, créer les posts **en brouillon** d'abord) ; reprendre le principe `api/nouveautes.php` (`SOURCES`) pour Sijil/Siraj/Darsy+ dès qu'ils publient `nouveautes.json` ; un lien par sourate si Insaat expose une liste publique.
6. **Affinage** : relecture des traductions arabes par un arabophone ; kit réseaux : contrôler le contenu des images de `kit-reseau/` (seule la liste des fichiers a été vue) ; idée : courte vidéo par appli à la place du diaporama (déjà faite) ; QR codes dans les packs.
7. Mettre le `README.md` à jour (hébergement FTPS, plus de GitHub Pages) — petit, utile.

## 5. Comment travailler
- **Local** : `cd /home/user/RayaNet && python3 -m http.server 8000` (site statique) ; pour l'API et le panneau : `php -S 127.0.0.1:8080` (prévoir `PHP_CLI_SERVER_WORKERS=4`, le serveur intégré est mono-processus), mot de passe de test à créer en local dans `api/_secret.php` (fichier ignoré en ligne, généré par le workflow). Variables d'essai des réseaux : `JD_GRAPH_API`, `JD_LI_API`, `JD_TG_API` (adresses de faux serveurs).
- **Tests** : Playwright (Chromium déjà installé, `require('playwright')`) ; protocole de contrôle dans `CLAUDE.md`. Un vrai Apache 2.4 local a servi à tester `.htaccess`.
- **Déployer** : `git push -u origin claude/portail-apps-releases-4yiztm` → le workflow construit `_site`, retire `.github README.md CLAUDE.md .gitignore kit-reseau/LISEZMOI.md` ; **ATTENTION : `docs/` n'est PAS dans cette liste de retrait, donc `docs/PASSATION.md` serait publié sur https://jawladev.com/docs/PASSATION.md au prochain déploiement** (aucun secret dedans, mais des notes internes) : à faire en premier, ajouter `_site/docs` à la commande `rm -rf` de `hebergement.yml` (et le refuser dans `.htaccess` si besoin), écrit `api/_secret.php`, sauvegarde la vitrine (`backup-cron.php?site=vitrine`, non bloquant), envoie par FTPS (`_data/**` exclu). Suivi : `gh api repos/rayanem-dev/RayaNet/actions/runs` (la CLI `gh` ne passe que par `gh api` REST ; GraphQL refusé).
- **Accès, par leurs noms seulement** : secrets GitHub `FTP_USERNAME`, `FTP_PASSWORD`, `ADMIN_PASSWORD` ; variable `FTP_DIR` (obligatoire, sans valeur par défaut). Dans le panneau (chiffrés dans `_data/`, clé dérivée de `ADMIN_PASSWORD`) : jeton du bot Telegram, jetons Facebook / Instagram / LinkedIn, mots de passe de base des sites sauvegardés. Jetons des tâches cron : affichés dans le panneau.
- **Réseau du bac à sable** : les hôtes `*.jawladev.com` des applications ont été ajoutés à la liste autorisée ; en cas de blocage, `update_environment` (hôtes exacts, pas de joker). Dépôts : `add_repo` (jawladev avec push, autres en lecture).
- Éditer `assets/data.js` : voir « Mode d'emploi de `assets/data.js` » dans `CLAUDE.md`.

## 6. Pièges rencontrés
- **Faux serveur Telegram** planté : le module Python `cgi` n'existe plus en 3.13.
- **Serveur PHP intégré mono-processus + verrou de session** : requêtes admin bloquées → `session_write_close()` avant le traitement, vérifications de sites 2 par 2.
- **Redessin de l'admin pendant une vérification** efface les champs en cours de saisie → ne redessiner que les onglets tableau / commercial (`redessinSiUtile()`) ; appeler `serSync()` / `cmpLire()` avant tout redessin.
- **`.htaccess` hérité par les sous-domaines** (Insaat, Horeca, Pompa recevaient CSP et noindex) : règles limitées à l'hôte de la vitrine via `SetEnvIf Host … JD_VITRINE` et `env=JD_VITRINE`.
- **Statistiques Insaat** refusées depuis le navigateur (cookie Sanctum + CSRF, 401 inter-origines) : passage par un proxy serveur (`api/insaat-stats.php`, poignée de main XSRF, agent honnête `JawlaDev-Vitrine/1.0`). Ne **pas** usurper un agent de navigateur (refusé par le contrôle de sécurité de l'environnement).
- **Documents contenant téléphone / gmail** étaient téléchargeables publiquement → fermés par règle de réécriture, accès par liens signés de 30 jours.
- **Erreurs de rédaction à ne pas refaire** : une note de version Insaat inventée (corrigée avec les vraies), et une affirmation « pas de portrait » fausse dans la vidéo Insaat (capture retirée, vidéos refaites). Toujours vérifier une image avant de la déclarer propre.
- **Boucle de listage des images de séries** (`soc_get`) : l'instruction était sortie de la boucle principale ; garder l'accolade sur `SER_PRODUITS`.
- `rm -rf` avec joker refusé par l'environnement : créer de nouveaux dossiers plutôt que supprimer par motif.
- Le workflow déploie sur **tout** push de la branche : un push de documentation sans `[skip ci]` redéploie le site.

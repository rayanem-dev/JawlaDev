# Suivi des chantiers JawlaDev (tenu par la session vitrine)

Mis à jour le 24/12/2026. Une ligne par chantier : état, prochaine étape, blocage. Les noms des nouvelles applications sont ceux proposés par la vitrine, à confirmer par le propriétaire.

## Applications en ligne (neuf) : chantiers transversaux en cours
| Chantier | Siraj | Sijil | Mahd | Boutika | Pompa | Horeca | Darsy+ | Insaat | Domino |
|---|---|---|---|---|---|---|---|---|---|
| Naïm (bouton + kb) | ✔ 1.3.0 | ✔ 1.3.0 | ✔ 1.3.0 | ✔ 1.3.0 | ✔ 1.3.0 | kb publiée, bouton à faire | déployé, à annoncer | kb à corriger | à faire |
| Boutons flottants sans chevauchement | ✔ | ✔ | ✔ | ✔ | ✔ | à faire | à annoncer | à faire | à faire |
| Android (plan demandé le 24/12) | attendu | attendu | attendu | attendu | attendu | attendu | attendu | attendu | attendu |

## Nouvelles applications (écosystème « tout se complète »)
| Application | Nom proposé | Domaine | Vague | État |
|---|---|---|---|---|
| Inventaire et stock (format universel) | Jard / جرد | jard.jawladev.com | 1 | dépôt créé par le propriétaire, session `session_01FZ9gTLUrSe5Qyix8MovRvn`, brief poussé, cadrage en cours |
| Club et salle de sport | Nadi / نادي | nadi.jawladev.com | 1 | dépôt créé, session `session_01FZ9gTNcTPpZJE3Tn3RaPL3`, brief poussé, cadrage en cours |
| Gestion de dépôt (grossiste ↔ détaillant, suivi terrain) | Sila / صلة | sila.jawladev.com | 2 | dépôt créé, session `session_01FZ9gTKBPhBpHrTppJx4r1K`, brief poussé, cadrage en cours |
| Distribution et tournées | Madar / مدار | madar.jawladev.com | 2 | dépôt créé, session `session_01FZ9gTLw61figEaZyhikSfC`, brief poussé, cadrage en cours |
| Salon de beauté et coiffure | Lamsa / لمسة | lamsa.jawladev.com | 2 | dépôt créé par le propriétaire, session `session_01FZ9gTJyxbiUaQPcryKd8Au`, brief poussé, cadrage en cours |
| Auto-école | Masar / مسار | masar.jawladev.com | 3 | dépôt créé, session de référence `session_01FZ9gTM7LQgRkQEXNxSQoeV` (ouverte par le propriétaire) ; la session `session_01FZ9gTKCkHo8HXi7TLSTbB7` (créée par la vitrine) est en retrait ; cahier rédigé (8cb9981), maquette et plan Android à faire |
| Suite médicale | Afya (session existante) | — | à définir | session `session_01FZ9gTNTDGeV9gskKSGnX86`, étude et plan seulement (noyau + Cabinet, puis spécialités), question en attente : métier du premier client pilote |

Vitrine : six pastilles « En cours de développement » sans nom ni logo (une ligne sur la fonction) sont en ligne depuis 2026.12.24.2 (`teasers` dans `assets/data.js`) ; elles deviennent des fiches « Bientôt en ligne » quand le nom est confirmé.

## Principes de l'écosystème
1. **Un format d'échange par objet métier**, publié et versionné (JSON) : inventaire (articles, emplacements, comptages, écarts, historique), clients, commandes, tournées. Les applications s'échangent ces objets par leurs API signées (même mécanisme que la console), sans recoder : par exemple une commande validée dans Sila devient une tournée de Madar.
2. **Briques de `lib` d'abord** : pied de page, Installer, Naïm, thème des fêtes, sauvegardes multisites, et à créer (via la session Librairie) : inventaire (format + import / export), agenda et rappels, paiements et reçus, QR codes.
3. **Chaque application reste autonome** (son dépôt, sa session, son sous-domaine) et se vend seule ; les intégrations sont facultatives et activées par client.
4. **Tout passe par la fiche de départ** `docs/NOUVELLE-APPLICATION.md` (règles, briques, contrat avec la vitrine, boutons flottants, Android).
5. Prix, offres, identité de société : saisis par le propriétaire, jamais inventés.

## Porte « prête pour la vitrine » (vérifiée par la session vitrine)
Adresse en HTTPS, `version.json` / `nouveautes.json` / `naim-kb.json` / icône, CORS, aucune adresse GitHub, aucune démo publique (lien « Essayer gratuitement » vers la vitrine), parcours de test complet, aucun chevauchement de boutons flottants, bouton Installer, console d'administration signée, sauvegardes multisites, plan Android.

## Android (24/12)
Option retenue par Siraj, Mahd, Pompa : TWA (Bubblewrap), `com.jawladev.<nom>`, dossier `android/`, `assetlinks.json`, aucune clé dans les dépôts. Plans des six autres attendus. **Le propriétaire n'a pas encore de compte développeur Google Play** : à créer par lui (frais uniques, vérification d'identité) ; ensuite Play App Signing, et seule l'empreinte SHA-256 publique est transmise aux sessions. Aucune publication sans son accord.

## Briques par type d'application (24/12, décision du propriétaire : la vitrine tranche)
| Brique (`lib`) | Application de gestion (Siraj, Sijil, Mahd, Boutika, Pompa, Tamwin, Nadi, Lamsa, Sila, Madar, Masar, Jard) | Application publique gratuite (Insaat, Darsy+) | Jeu (Domino) | Logiciel Windows (Jana) |
|---|---|---|---|---|
| basdepage (pied, langue, thème) | oui | oui | oui, hors partie | oui |
| boutoninstaller | oui | oui | oui, hors partie | non (installeur) |
| themedynamique (fêtes) | oui | fêtes islamiques (Insaat) | léger, hors partie | non |
| naim (assistant d'aide) | oui, bulle flottante | oui, base d'aide | lien « Aide / Règles » seulement, jamais en partie | non |
| WhatsApp | selon l'application | non | non | non |
| console `/jawla-admin/v1` + licences | oui | non (pas de clients) | non | selon l'offre |
| sauvegardes multisites | oui | non | non | non |
| démo `demo` / `demo` | oui | non nécessaire | « jouer sans compte » | à définir |
| Android (TWA) | oui | oui | oui | non |
Règle commune : aucun chevauchement de boutons flottants ; chaque session vérifie sa propre application.

## Répartition front-office / back-office (24/12, décision du propriétaire)
- **Naïm** = front-office : aide aux clients et visiteurs (lecture seule, `naim-kb.json`, file des questions sans réponse). Pas de mode administrateur.
- **Back-office** = la session JawlaDev + la console du panneau (applications, clients, licences, paiements, publications, sauvegardes), toujours avec double authentification, journal, aucune suppression, confirmation avant chaque écriture.

## Règle permanente de fusion (25/12, propriétaire)
« Chaque fusion est dans `main` direct, pour tout le monde, d'ores et déjà. » Toute livraison d'une application est fusionnée directement sur `main` (puis déployée), sans redemander. Écrite dans le `CLAUDE.md` de Nibras ; à reprendre dans celui de chaque dépôt.

## DashBoard-Infra-v2 : hors écosystème (25/12, propriétaire)
« Dashboard n'est pas concerné par certaines requêtes, ne lui parle plus, ce n'est pas commercial. » Application interne d'une entreprise (portail Infra RNS), dépôt privé : **plus aucun message de la session JawlaDev** (ni relance, ni consigne générale : briques, Android, fusion, secrets…). Ne figure pas dans les listes de relance, ni dans la console. Seul le propriétaire lui parle.

## Nadi ouverte sur la vitrine (25/12)
Fiche `nadi` dans `apps` (bêta : jamais essayée sur appareil réel : caméra QR, APK, e-mail d'invitation et redirection http:// non testés ; retirer `stage` après). `https://nadi.jawladev.com/` vérifié (200, `version.json` 2026.12.25.1 avec CORS, icône, `nouveautes.json`, `naim-kb.json`, `assetlinks.json` = `[]`, code privé 403). 5 captures FR / AR de la démo (« Société Démo », données fictives). Tuile 4e (après Mahd), nouveautés branchées. **Manques** : pas de pack ni relances automatiques (`pk_catalogue()`), pas de documents (le kit est dans le dépôt de Nadi : « Actualiser » après l'ajout à `KS_SRC`), pas de boîte `nadi@` (écrit depuis `contact@`), pas de lien démo suivi.

### Nadi : pack et relances (25/12)
Nadi ajoutée à `pk_catalogue()` (pack e-mail FR / EN / AR, 3 relances, mode d'essai `demo-club` : le message et l'e-mail rappellent **code du club `demo` + demo / demo**), à `BOITES` (`nadi@`), au formulaire de la fiche (lien d'essai suivi) et aux listes du panneau. Pas encore de documents dans le pack (le kit de Nadi est dans son dépôt : à brancher dans `KS_SRC` de `api/_kitsync.php`, dont les noms de fichiers diffèrent : `kit/<langue>/manuel.pdf`…).

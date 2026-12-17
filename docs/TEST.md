<!-- COMMIT-DEBUT J4-EV6 · Recette : les 14 règles de gestion vérifiées côté serveur -->
# Recette d'insideOut

Rôle : noter ce qui a été testé, comment le refaire, et ce qui reste fragile. Propriétaire : Evan.

Environnement de recette : Windows 11, XAMPP (PHP 8.2, Apache 2.4), MariaDB 10.4, base `corps_humain` réimportée (`sql/creation.sql` puis `sql/donnees_test.sql`, aucune erreur : 9 tables, 58 structures, 4 parcours, 2 signalements, 3 comptes). Les tests d'API se font avec `curl` et un fichier de cookies, en lisant le jeton CSRF dans la balise `<meta name="csrf">` d'une page.

Comptes : `admin@exemple.fr` (admin), `ines.martin@exemple.fr` et `hugo@exemple.fr` (visiteurs). Leurs mots de passe sont dans le classeur du groupe (onglet « Comptes de test ») ; ils ne sont pas recopiés ici.

## Les 14 règles de gestion (rendu, section 2.4)

| # | Règle | Test fait | Résultat | État |
|---|---|---|---|---|
| 1 | Profil, niveau et thème par défaut : curieux, découverte, thème du système | Visiteur anonyme sans questionnaire : `Prefs.lire()` dans la console ; ouverture d'une fiche | `curieux` / `decouverte` / thème `null` (suit le système) ; la fiche affiche « Curieux · Découverte » | OK |
| 2 | Cocher une catégorie coche ses éléments ; décocher un élément la met en état partiel | Glossaire de la visite : cocher « Muscles », décocher « Biceps brachial » | La case du calque passe en `aria-checked="mixed"` (affichée en tiret) ; le biceps disparaît du corps | OK |
| 3 | Une structure a une catégorie et un calque parmi quatre | Requête SQL : structures sans catégorie, ou dont la catégorie n'a pas de calque ; `api/glossaire.php` | 0 structure orpheline ; l'API renvoie exactement 4 calques (pas de « vaisseaux ») | OK |
| 4 | Au plus une note par profil ; sans note, la description générale | Clé `UNIQUE (structure_id, profil)` ; `api/structure.php?id=…` d'une structure sans note pour le profil demandé | Doublon de note refusé par la base ; `note` vaut `null` et la fiche montre la description générale | OK |
| 5 | Un parcours a un profil cible et au moins deux étapes ; ordre unique ; officiel sans auteur | `POST api/parcours.php` avec une seule étape ; clé `UNIQUE (parcours_id, ordre)` ; parcours officiels en base | 400 « Un parcours doit compter au moins deux étapes. » ; les 3 parcours officiels ont `auteur_id` NULL, y compris celui créé depuis l'admin | OK |
| 6 | Parcours d'un visiteur privé par défaut, public après validation ; modifié après publication, il repasse en attente | Ines crée un parcours (statut `prive`, 404 pour un autre visiteur) → `PUT …&action=proposer` → `en_attente` → admin valide → `publie` → Ines le modifie | Statuts successifs : prive, en_attente, publie, en_attente | OK |
| 7 | Seul l'admin modifie une fiche ; accepter un signalement applique la correction | `PUT api/admin/structure.php` en visiteur ; validation d'un signalement depuis la modération | 403 pour le visiteur ; la description du Fémur puis celle du Deltoïde prennent la correction proposée | OK |
| 8 | Un favori est unique par utilisateur et structure | Deux `POST api/favori.php` sur la même structure | 201 puis 409 | OK |
| 9 | Un visiteur ne modifie ou ne supprime que ses parcours et favoris | Hugo supprime un favori puis un parcours d'Ines | 404 dans les deux cas ; rien n'est supprimé | OK |
| 10 | Seul le rôle admin accède à l'administration | Pages `admin/*.php` et API `api/admin/*` en anonyme et en visiteur | Anonyme : redirection vers la connexion (avec retour) ; visiteur : 403 page et API | OK |
| 11 | E-mail unique ; mot de passe haché | Inscription avec `INES.MARTIN@exemple.fr` ; lecture de la colonne `mot_de_passe` | 409 (la casse est ignorée) ; tous les mots de passe sont des hachages bcrypt (`$2y$`) | OK |
| 12 | Structure utilisée dans un parcours officiel ou publié : suppression refusée ; sinon ses notes, favoris et étapes partent avec elle | `DELETE api/admin/structure.php?id=13` (Fémur) ; suppression d'une structure libre qui a 3 notes | 409 avec le message de la règle ; la structure libre part avec ses notes (3 → 0) | OK |
| 13 | Libellés de statut de la charte | Mon carnet, modération, fiche signalée | « Validé », « À examiner », « Refusé », « Signalé » affichés avec leur couleur et leur icône | OK |
| 14 | Consultations enregistrées avec le profil et la date, sans donnée personnelle | Ouvrir une fiche, lancer un parcours, activer un calque, puis lire la table `consultation` | Lignes (type, cible, profil, date), dont `calque · organes · curieux` après un clic sur la bascule ; aucune colonne d'utilisateur, d'adresse IP ni de session | OK |

Pour refaire un test de règle : importer la base, se connecter dans le navigateur, puis appeler l'API depuis la console avec `appelApi('api/…', { methode: 'POST', donnees: {…} })` (le jeton CSRF est ajouté tout seul), ou avec `curl` en passant l'en-tête `X-CSRF-Token`.
<!-- COMMIT-FIN J4-EV6 -->

<!-- COMMIT-DEBUT J5-EV7 · Recette finale : états par commit, sécurité, parcours navigateur, captures -->
## États intermédiaires (un par commit)

Commande, depuis la racine du dépôt :

```
php outils/jusqua.php J2-SE4 C:\temp\etat-J2-SE4
```

Le dossier produit contient le projet tel qu'il était juste après ce commit (blocs des commits suivants retirés, fichiers pas encore créés absents). On y copie un `config.php` de test, puis on le sert avec `php -S`.

Vérifié pour **les 40 commits** du plan :

- `php -l` sur tous les fichiers PHP de chaque état : **0 erreur** ;
- `node --check` sur tous les fichiers JS de chaque état : **0 erreur** ;
- toutes les pages publiques, d'administration et toutes les API appelées en anonyme, en visiteur connecté et en admin : **aucune réponse 500, aucun avertissement PHP** dans les pages ;
- ouverture dans le navigateur de J1-MA1, J2-MA2 et J3-MA4 : pas d'erreur dans la console ; à J2-MA2 le glossaire liste les 58 structures, à J3-MA4 le lien `visite.php?structure=13` ouvre le Fémur.

## Sécurité

| Test | Résultat |
|---|---|
| `POST` sans jeton CSRF, puis avec un faux jeton (favori, parcours, signalement, admin) | 403 |
| API d'administration appelée par un visiteur connecté | 403 |
| Page d'administration ouverte par un visiteur ; par un anonyme | 403 ; redirection vers la connexion |
| Injection SQL : `api/structure.php?id=13 OR 1=1`, `api/calque.php?calque=muscles' OR '1'='1` | 400 (paramètres validés, requêtes préparées partout) |
| Injection SQL dans le formulaire de connexion (`' OR 1=1 -- `) | 401, aucune session ouverte |
| XSS : correction de signalement contenant `<script>`, lue dans la modération | Affichée échappée (`&lt;script&gt;`) ; aucune exécution |
| Source de signalement en `javascript:` | Affichée en texte, jamais transformée en lien |
| Hugo supprime le parcours d'Ines | 404, parcours intact |
| Cookie de session | `HttpOnly`, `SameSite=Lax` ; identifiant renouvelé à la connexion |
| Trop d'essais de connexion | Blocage temporaire avec le nombre d'essais restants |
| Apache : `config.php`, `config.exemple.php`, `.htaccess`, `.gitignore`, `README.md`, `src/`, `includes/`, `sql/`, `docs/`, `outils/` | 403 |
| `admin/gabarit.php` ouvert directement (fichier inclus, pas une page) | 404 (il affichait une erreur fatale avant la correction trouvée par le parcours des états) |
| Choix du corps d'un compte (colonne `utilisateur.corps`) | Inscription avec `corps: femme` → ligne `feminin` en base ; connexion depuis un autre navigateur → `corps: femme` renvoyé ; `PUT corps: homme` → `masculin` ; valeur invalide (`masculin`) ignorée ; compte sans corps choisi → pas de clé `corps` dans la réponse (le corps du navigateur reste) |
| En-têtes | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: same-origin` ; CSS et JS en `Cache-Control: no-cache` (réponse 304 s'ils n'ont pas changé), images et modèles 3D en cache long |

## Parcours complet dans le navigateur

Fait sur l'état final, servi par Apache, à **1440 px** et à **390 px**, en thème **clair** et **sombre** :

1. Accueil et questionnaire (profil sportif, 15 min, Muscles) → « Lancer ma visite ».
2. Visite : bascules de calques, glossaire (recherche, cases à cocher, clavier), fiche du Biceps brachial, niveau « Détaillé », bascule Homme/Femme (calques et sélection gardés).
3. Parcours guidé « Échauffement du haut du corps » : étape suivante au bouton et aux flèches du clavier, barre de progression, écran de fin.
4. Connexion d'Ines → ajout et retrait de favoris → Mon carnet.
5. Création d'un parcours (3 étapes, ordre changé aux flèches, brouillon enregistré dans le navigateur) → « Enregistrer et proposer » → visible « À examiner » dans Mon carnet.
6. Signalement d'une erreur sur le Deltoïde → « Signalé » sur la fiche et dans Mon carnet.
7. Connexion admin → modération : validation du signalement (la fiche est corrigée, la pastille du menu baisse de 1), refus d'un parcours.
8. Tableau de bord : changement de période (7 jours, 30 jours, Année) sans rechargement, export CSV (séparateur `;` et BOM, pour une ouverture directe dans Excel).

Défauts trouvés pendant ce parcours, et corrigés : cadre d'erreur vide visible (règle `[hidden]` globale), bordures par défaut des `fieldset`, boutons du guidage qui débordaient à 390 px, logo large affiché en sombre à 390 px, animation du panneau de fiche qui laissait voir le glossaire, flèches du clavier sans effet quand le focus était sur la page.

## Captures (`docs/captures/`, WebP)

| Fichier | Écran |
|---|---|
| `01-accueil-1440-clair.webp` | Accueil et questionnaire |
| `02-visite-parcours-propose-1440-clair.webp` | Visite avec le parcours proposé selon le questionnaire |
| `03-visite-fiche-1440-clair.webp` | Fiche du Biceps brachial |
| `04-connexion-1440-clair.webp` | Connexion |
| `05-signalement-1440-clair.webp` | Fenêtre « Signaler une erreur » |
| `06-creer-parcours-1440-clair.webp` | Créer mon parcours |
| `07-carnet-favoris-1440-clair.webp` | Mon carnet : favoris |
| `08-carnet-mes-parcours-1440-clair.webp` | Mon carnet : parcours et signalements avec leur statut |
| `09-parcours-guide-1440-sombre.webp` | Parcours guidé, étape 3 sur 6 |
| `10-parcours-fin-1440-sombre.webp` | Écran de fin de parcours |
| `11-admin-moderation-1440-sombre.webp` | Modération : signalement à décider |
| `12-admin-tableau-de-bord-1440-clair.webp` | Tableau de bord |
| `13-accueil-390-clair.webp` | Accueil sur mobile |
| `14-parcours-guide-390-clair.webp` | Parcours guidé sur mobile |
| `15-visite-fiche-390-sombre.webp` | Fiche en panneau du bas sur mobile |
| `16-admin-moderation-390-sombre.webp` | Modération sur mobile |

Les captures « 1440 » sont des vues de la fenêtre 1440 × 900 réduites à 800 px de large pour rester légères (16 fichiers, environ 530 Ko en tout).

## Ce qui n'a pas été testé

- **Lecteur d'écran réel** (NVDA, VoiceOver) : seuls l'arbre d'accessibilité, l'ordre du focus et les annonces `aria-live` ont été vérifiés.
- **Safari et Firefox** : tests faits avec un navigateur Chromium seulement.
- **Téléphone réel** : le mobile a été testé par émulation (390 × 844), pas sur un appareil ; le rendu 3D sur un petit GPU n'est pas mesuré.
- **InfinityFree** : la mise en ligne n'a pas été faite ; la checklist du README est à suivre le jour J.
- **Envoi d'e-mails** : le site n'en envoie aucun (pas de « mot de passe oublié »).

## Ce qui reste fragile

- **Repli sans WebGL** : vérifié en neutralisant WebGL dans la page (message « Votre navigateur ne peut pas afficher le corps en 3D… », glossaire complet, la fiche du Fémur s'ouvre depuis le glossaire) ; le corps 3D lui-même dépend du GPU du visiteur.
- **Taille des modèles 3D** : 24 Mo pour l'ensemble, chargés calque par calque ; la première ouverture d'un calque est lente sur une connexion faible.
- **Blocage des essais de connexion** : il est stocké dans des fichiers temporaires du serveur ; sur InfinityFree, vérifier que le dossier temporaire est bien accessible en écriture.
- **Statistiques** : « Parcours terminés » et « Taux de complétion » ne sont pas calculables avec le schéma actuel (voir `LISEZ-MOI-GENERATION.md`).
<!-- COMMIT-FIN J5-EV7 -->

<!-- COMMIT-DEBUT J5-EV8 · Corrections finales de l'audit : rapport d'audit -->
## Audit accessibilité et éco-conception (15 décembre)

Méthode : les 14 pages (visiteur, connecté, admin) passées dans un script de contrôle lancé dans le navigateur, puis vérifiées à la main au clavier et à 320, 390, 640, 768 et 1024 px de large.

**Accessibilité : ce qui est conforme**

| Point vérifié | Résultat |
|---|---|
| Langue, titre de page, un seul `main` et un seul `h1`, titres sans saut de niveau | OK sur les 14 pages |
| Images avec `alt` et dimensions, icônes SVG cachées aux lecteurs d'écran | OK |
| Boutons, liens et champs nommés (label ou `aria-label`), `autocomplete` sur e-mail et mot de passe | OK |
| Identifiants uniques, références `aria-*` et `for` valides, aucun `tabindex` positif | OK |
| Cibles cliquables d'au moins 24 px (critère WCAG 2.2) | OK |
| Lien d'évitement « Aller au contenu », focus visible partout (les `outline: none` ont tous un remplaçant) | OK |
| Glossaire au clavier (flèches, Entrée ouvre la fiche, Échap la ferme et rend le focus) ; ouverture annoncée par `aria-live` | OK |
| Canevas 3D décrit (`role="img"` et mode d'emploi au clavier) ; le glossaire sert d'équivalent texte | OK |
| Animations coupées avec `prefers-reduced-motion` | OK |
| Contrastes : voir `docs/contrastes.md` (43 paires, clair et sombre) | OK |
| Pas de défilement horizontal à 320 px (équivalent d'un zoom à 400 %) | **Corrigé** : « Créer mon parcours » débordait de 40 px (liste des structures trop large) |

**Éco-conception : mesures**

| Page | Requêtes | Poids transféré (sans gzip) |
|---|---|---|
| Accueil, parcours, connexion, mentions, carnet | 8 à 12 | 105 à 135 Ko |
| Créer mon parcours | 11 | 166 Ko |
| Visite (corps 3D, calque Muscles) | 28 | 4,4 Mo, dont 2,7 Mo pour le modèle des muscles |

Déjà en place : modèles 3D compressés (Draco), seuls les calques affichés sont chargés, rendu 3D à la demande (rien n'est redessiné si rien ne bouge, `powerPreference: low-power`, densité de pixels limitée à 2), images WebP, police du système tant qu'Inter manque, aucun service externe, cache navigateur des modèles et images, cache de 5 min et `ETag` sur l'API du glossaire.

Corrigé pendant l'audit :
- **Compression gzip** (`.htaccess`, `mod_deflate`) : elle manquait. Gain mesuré : Three.js de 675 à 170 Ko, CSS de base de 25 à 7 Ko, modèle des muscles de 2,7 à 2,4 Mo. À vérifier une fois en ligne (InfinityFree active `mod_deflate` en général).
- **Logos** : les quatre variantes (clair, sombre, ordinateur, mobile) étaient toutes téléchargées. Avec `loading="lazy"`, les variantes cachées ne le sont plus.

**Bug trouvé pendant l'audit**
- Le tableau de bord admin plantait (erreur 500) quand aucune structure n'avait été consultée sur la période : `max(1, ...[])` reçoit un seul nombre. Corrigé (`max([1, ...])`) et vérifié avec la table `consultation` vide, sur 7, 30 et 365 jours et pour l'export CSV.

**Pistes non faites (à décider)**
- Charger le modèle 3D seulement quand le visiteur arrive sur le corps, ou proposer d'abord le calque le plus léger (squelette : 0,9 Mo).
- Une `meta description` propre à chaque page (elle est la même partout).
- Une politique de sécurité du contenu (`Content-Security-Policy`), déjà proposée dans `LISEZ-MOI-GENERATION.md`.
<!-- COMMIT-FIN J5-EV8 -->

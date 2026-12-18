# Cahier de recette – insideOut, visite du corps humain

SAÉ 301 · BUT MMI 2 · IUT Clermont Auvergne
Groupe : Evan Pouteau (chef de projet), Serena, Dorian, Manon, Julian
Version du 18 décembre 2026

Ce cahier définit les tests réalisés pour vérifier que le site est conforme au cahier des charges, puis donne leurs résultats, le suivi des anomalies, le bilan et le procès-verbal final. Il complète `docs/TEST.md` (vérification des 14 règles de gestion, sécurité et parcours complet), `docs/contrastes.md` et `docs/audit-performance.md`.

---

## 1. Cadre et présentation du projet

### 1.1 Présentation

insideOut est un site de visite virtuelle du corps humain. Le visiteur choisit un profil (sportif, étudiant, curieux) et un niveau de lecture (découverte ou détaillé), explore un corps de référence en 3D (masculin ou féminin) par calques (squelette, muscles, organes, système nerveux), ouvre les fiches des 58 structures et suit des parcours guidés. Il peut créer un compte, garder des favoris, créer son propre parcours et signaler une erreur. Un administrateur gère les fiches et modère les parcours et les signalements.

### 1.2 Contexte

Projet pédagogique, sans but commercial. Le contenu ne remplace pas un avis médical (mention rappelée sur chaque page).

### 1.3 Périmètre

| Dans le périmètre | Hors périmètre |
|---|---|
| Pages publiques : accueil et questionnaire, visite 3D, parcours, connexion, inscription, carnet, création de parcours, mentions légales | Envoi d'e-mails (pas de « mot de passe oublié ») |
| Administration : tableau de bord, structures, catégories, parcours officiels, modération, export CSV | Application mobile native |
| API JSON appelées par le site | Paiement, réseaux sociaux |
| Responsive (téléphone, tablette, ordinateur) | Multilingue |
| Accessibilité, performance, sécurité | Test avec un lecteur d'écran réel (voir §4) |

### 1.4 Intervenants

| Rôle | Personne |
|---|---|
| Chef de projet, recette, base de données, mise en ligne | Evan |
| Visite 3D, fiches, glossaire | Serena |
| Parcours, questionnaire | Dorian |
| Administration, API admin, statistiques | Manon |
| Compte, carnet, mentions, accessibilité, charte | Julian |
| Validation finale (procès-verbal) | Le groupe |

### 1.5 Environnements de test

| Environnement | Détail |
|---|---|
| **Local** | Windows 11, XAMPP (PHP 8.2/8.3, Apache 2.4), MariaDB 10.4. Base `corps_humain` importée avec `sql/creation.sql` puis `sql/donnees_test.sql` (9 tables, 58 structures, 4 parcours, 3 comptes) |
| **Production** | https://insideout.infinityfreeapp.com (InfinityFree, PHP et MySQL, HTTPS). Version compactée sans commentaires |
| Navigateurs | Chromium (navigateur intégré), émulation mobile 375 × 812 |
| Outils | PageSpeed Insights (Lighthouse 13.8), `curl`, scripts d'audit dans la console, `php -l`, `node --check` |

Comptes de test : un administrateur et deux visiteurs (`admin@exemple.fr`, `ines.martin@exemple.fr`, `hugo@exemple.fr`). Leurs mots de passe ne sont pas écrits ici, ils sont dans le classeur du groupe.

**Légende des résultats** : **OK** = conforme · **OK (après correction)** = anomalie trouvée puis corrigée, test refait · **À revérifier** = correction faite, test final à refaire · **Non testé**.

---

## 2. Cas et scénarios de test

### 2.1 Tests fonctionnels – partie publique

| N° | Fonctionnalité | Étapes | Résultat attendu | Env. | Résultat |
|---|---|---|---|---|---|
| F01 | Questionnaire | Ouvrir l'accueil, répondre aux 4 questions, lancer la visite | Les choix sont gardés et le rappel « Profil · Niveau » apparaît dans la visite | Local | OK |
| F02 | Corps 3D | Ouvrir la visite | Le corps 3D se charge (homme par défaut), sans erreur dans la console | Local, prod | OK (après correction A1) |
| F03 | Calques | Activer et désactiver Squelette, Muscles, Organes, Système nerveux | Le calque apparaît ou disparaît ; l'état partiel du glossaire s'affiche (règle 2) | Local | OK |
| F04 | Corps femme / homme | Basculer Homme ↔ Femme | Le modèle change, les calques et la sélection sont gardés | Local, prod | OK |
| F05 | Glossaire | Chercher « fémur », ouvrir l'arbre, cliquer une structure | La structure est localisée sur le corps et sa fiche s'ouvre | Local | OK |
| F06 | Fiche | Ouvrir le Fémur, changer le niveau Découverte / Détaillé, changer de profil | Contenu adapté au profil et au niveau ; mention « Signalé » si un signalement est en attente | Local, prod | OK |
| F07 | Lien direct | Ouvrir `visite.php?structure=13` | La fiche du Fémur s'ouvre et la structure est sélectionnée sur le corps | Local | OK (après correction A4) |
| F08 | Parcours proposé | Après le questionnaire, ouvrir la visite sans fiche ouverte | L'encart « Parcours proposé pour vous » affiche titre, durée, étapes et le nombre d'autres parcours | Local, prod | OK (après correction A3) |
| F09 | Liste des parcours | Ouvrir Parcours | Les parcours officiels et publiés s'affichent avec profil, durée et nombre d'étapes | Local, prod | OK |
| F10 | Parcours guidé | Lancer un parcours, avancer avec le bouton puis avec les flèches du clavier jusqu'à la fin | Barre de progression, étape suivante et précédente, écran de fin | Local | OK |
| F11 | Inscription | Créer un compte avec un mot de passe de 5 caractères, puis avec un mot de passe valide | Refus avec message pour moins de 8 caractères ; création et connexion avec un mot de passe valide | Local | OK |
| F12 | Connexion | Se connecter, puis se déconnecter ; essayer plusieurs mauvais mots de passe | Session ouverte ; blocage temporaire après trop d'essais (règle de sécurité) | Local | OK |
| F13 | Favoris et carnet | Ajouter et retirer un favori, ouvrir Mon carnet | Le favori apparaît dans le carnet ; un doublon est refusé (règle 8) | Local | OK |
| F14 | Signalement | Signaler une erreur sur une fiche | « Signalé » sur la fiche et dans Mon carnet, statut « À examiner » | Local | OK |
| F15 | Création de parcours | Créer un parcours de 3 étapes, le proposer | Statut « Privé » puis « À examiner » dans Mon carnet (règle 6) | Local | OK |
| F16 | Mon compte | Ouvrir Mon carnet, descendre jusqu'à « Mon compte » ; enregistrer les préférences | Le bloc est dans la page, avant le pied de page ; les préférences sont enregistrées | Local | À revérifier (anomalie A8 corrigée) |
| F17 | Suppression du compte | Bouton « Supprimer mon compte » dans Mon compte | Bouton présent ; suppression définitive après confirmation (RGPD) | Local | OK (bouton présent) |
| F18 | Mentions légales | Ouvrir `mentions.php` depuis le pied de page | Éditeur, licences, données personnelles, accessibilité, éco-conception | Local, prod | OK |
| F19 | Pied de page | Ouvrir chaque page publique | Pied de page identique sur toutes les pages, avec l'avertissement médical | Local | OK |
| F20 | Statistiques de consultation | Ouvrir une fiche, puis lire le tableau de bord admin | Chaque fiche ouverte est comptée avec le profil, sans donnée personnelle (règle 14) | Local | OK (après correction A2) |

Les cas F03 (état partiel des cases) et F12 (blocage après trop d'essais) s'appuient sur la recette de l'équipe (`docs/TEST.md`) ; les autres ont été rejoués pour ce cahier, en local et en ligne.

### 2.2 Tests fonctionnels – administration

| N° | Fonctionnalité | Étapes | Résultat attendu | Env. | Résultat |
|---|---|---|---|---|---|
| A01 | Tableau de bord | Se connecter en admin | Indicateurs, profils, structures les plus vues ; « Fiches ouvertes » augmente après des consultations | Local | OK (après correction A2) |
| A02 | Périodes | Passer de 7 jours à 30 jours puis à l'année | Les chiffres changent sans recharger la page | Local | OK |
| A03 | Export CSV | Cliquer sur l'export | Fichier `text/csv` avec le bon nom, séparateur `;` | Local | OK |
| A04 | Structures | Créer, modifier, supprimer une structure | Réponses 201, 200, 200 ; la liste se met à jour | Local | OK |
| A05 | Règle 12 | Supprimer le Fémur (utilisé dans un parcours officiel) | Refus 409 avec le message de la règle | Local | OK |
| A06 | Catégories | Créer une catégorie | Réponse 201 | Local | OK |
| A07 | Parcours officiels | Créer, modifier, supprimer | Réponses attendues ; auteur vide pour un parcours officiel (règle 5) | Local | OK |
| A08 | Modération | Valider un parcours, refuser un signalement, accepter un signalement | Statuts mis à jour ; la correction acceptée s'applique à la fiche (règle 7) | Local | OK |
| A09 | Accès réservé | Ouvrir l'administration en anonyme, puis avec un compte visiteur | Anonyme : redirection vers la connexion ; visiteur : 403 (page et API) (règle 10) | Local, prod | OK |

### 2.3 Règles de gestion

Les 14 règles de gestion du rendu (profil par défaut, cases du glossaire, notes par profil, parcours et statuts, droits de l'administrateur, favoris uniques, hachage des mots de passe, suppression d'une structure, consultations anonymes…) ont été testées une par une et sont **toutes conformes**. Le détail (test fait et résultat) est dans `docs/TEST.md`.

### 2.4 Tests de responsive

| N° | Test | Résultat attendu | Résultat |
|---|---|---|---|
| R01 | Accueil et visite à 375 px (téléphone) | Aucun défilement horizontal ; navigation en barre du bas | OK (local et prod) |
| R02 | Fiche d'une structure sur téléphone | La fiche s'ouvre en panneau du bas et prend le focus | OK |
| R03 | Administration sur téléphone | Les tableaux passent en cartes | OK |
| R04 | Parcours guidé sur téléphone | Les boutons ne débordent pas | OK |
| R05 | Fenêtre de 1024 px | La page reste utilisable, sans commande qui en recouvre une autre | OK (après correction A12) |
| R06 | Thème clair et sombre | Lisibilité et contrastes conservés | OK |

### 2.5 Tests d'accessibilité

| N° | Test | Résultat attendu | Résultat |
|---|---|---|---|
| AC01 | Lighthouse accessibilité (accueil et visite, mobile) | Score ≥ 90 | **100** et **100** |
| AC02 | Audit par script sur 6 pages (langue, titre, un seul `h1`, un seul `<main>`, lien d'évitement, `alt`, étiquettes des champs, identifiants uniques) | Aucun défaut | OK |
| AC03 | Contrastes de texte (seuils WCAG AA 4,5 et 3), thèmes sombre et clair | Aucun texte sous le seuil | OK |
| AC04 | Navigation au clavier : lien d'évitement, ordre de tabulation, focus visible | Focus visible partout (contour de 3 px) ; toutes les actions possibles au clavier (glossaire, flèches du parcours, Échap ferme la fiche) | OK |
| AC05 | `prefers-reduced-motion` | Les animations sont réduites | OK |
| AC06 | Cibles tactiles minimales | ≥ 24 px (WCAG 2.2) | OK (après correction A13) |
| AC07 | Lecteur d'écran réel (NVDA, VoiceOver) | Lecture cohérente | Non testé (arbre d'accessibilité et annonces `aria-live` vérifiés seulement) |

### 2.6 Tests de performance

| N° | Test | Résultat attendu | Résultat |
|---|---|---|---|
| P01 | Lighthouse accueil (mobile, 4G lente) | Performance ≥ 90 | **100** (FCP 1,2 s, LCP 1,2 s, TBT 0 ms, CLS 0,001) |
| P02 | Lighthouse visite (mobile, 4G lente) | Performance ≥ 80 | **84** (TBT 590 ms à cause du décodage 3D) |
| P03 | Lighthouse bonnes pratiques et SEO (deux pages) | 100 | **100** et **100** |
| P04 | Temps de chargement réel | < 1 s sur bonne connexion | Accueil 0,58 s, visite 0,70 s |
| P05 | Compression et cache | HTML, CSS, JS compressés ; modèles 3D en cache long | OK (brotli ; 7 jours pour les modèles, 30 jours pour la police) |

Détail complet dans `docs/audit-performance.md`.

### 2.7 Tests de sécurité

| N° | Test | Résultat attendu | Résultat |
|---|---|---|---|
| S01 | Accès direct à `config.php`, `sql/`, `src/`, `includes/`, `docs/` | 403 | OK (prod) |
| S02 | Liste du dossier `assets/` | 403 | OK (prod) |
| S03 | API d'administration sans connexion, puis en visiteur | 401, puis 403 | OK |
| S04 | Écriture sans jeton CSRF, ou avec un faux jeton | 403 « Jeton de sécurité absent ou expiré » | OK |
| S05 | Injection SQL (paramètres d'URL, formulaire de connexion) | 400 ou 401, rien n'est exécuté | OK (`docs/TEST.md`) |
| S06 | XSS : texte `<script>` dans un signalement | Affiché échappé, non exécuté | OK (`docs/TEST.md`) |
| S07 | Cookie de session et mot de passe | `HttpOnly`, `SameSite=Lax` ; mots de passe hachés (bcrypt) | OK |
| S08 | En-têtes HTTP | `nosniff`, `X-Frame-Options`, `Referrer-Policy` ; HTTPS actif | OK (prod) |
| S09 | Configuration de production | `env` à `prod` (aucune erreur PHP affichée) ; mot de passe de la base changé | À vérifier avant le rendu final |

### 2.8 Tests de compatibilité et de mise en ligne

| N° | Test | Résultat |
|---|---|---|
| C01 | Syntaxe PHP (`php -l`) sur tous les fichiers, version de développement et version compactée | OK, aucune erreur |
| C02 | Syntaxe JavaScript (`node --check`) | OK |
| C03 | Import de `sql/creation.sql` et `sql/donnees_test.sql` sur une base vide, version compactée | OK (58 structures) |
| C04 | Mise en ligne InfinityFree (affichage, CSS, session) | OK après correction de `config.php` (A9) |
| C05 | Chromium | OK |
| C06 | Firefox, Safari, téléphone réel | Non testé |

---

## 3. Suivi des anomalies et corrections

| N° | Anomalie | Gravité | Détectée par | Correction | État |
|---|---|---|---|---|---|
| A1 | Les modèles 3D (`assets/3d/modeles/*.glb`) n'avaient jamais été ajoutés au dépôt : erreur 404 et corps 3D absent | Bloquante | C02, F02 | Ajout des 10 fichiers au dépôt (PR « corriger le corps 3D… ») | Corrigée |
| A2 | `api/structure.php` : le bloc J3-SE5 était placé après le `switch` et ne s'exécutait jamais ; les fiches ouvertes n'étaient pas comptées et `favori` manquait | Majeure | A01, F20 | Bloc déplacé avant le `switch` | Corrigée |
| A3 | L'encart « Parcours proposé » ne s'affichait jamais (test sur une préférence inexistante, format de réponse de l'API mal lu) | Majeure | F08 | `corps.js` adapté à la vraie réponse de l'API | Corrigée |
| A4 | `?structure=` : erreur JavaScript `find is not a function`, structure non sélectionnée | Moyenne | F07 | Utilisation de la liste `structures` au lieu du `Map` du catalogue | Corrigée |
| A5 | `src/Consultation.php` manquant : erreur PHP fatale à l'ouverture d'une fiche | Bloquante | Parcours de test | Ajout de la classe (PR de Manon, puis de Serena) | Corrigée |
| A6 | API d'administration manquantes (structures, catégories, parcours, modération, statistiques) | Bloquante | Parcours admin | Ajout (PR de Manon) | Corrigée |
| A7 | Conflits de fusion : PR de la branche `evan` vers `dev`, puis `dev` vers `main` (ancienne PR annulée sur `main`) | Moyenne | Revue GitHub | Résolution en gardant la version de `dev` (stratégie `ours`) | Corrigée |
| A8 | `public/carnet.php` : le bloc « Mon compte » était placé après le pied de page, qui s'affichait donc en haut de la section | Moyenne | Test en ligne (capture) | `require footer.php` déplacé à la fin du fichier | Corrigée dans le dépôt (à renvoyer en ligne et à revérifier : F16) |
| A9 | Mise en ligne : `base_url` contenant l'adresse complète du site et `env` à `dev` : CSS absent et erreur « Jeton de sécurité absent ou expiré » (cookie de session non renvoyé) | Majeure | Test en ligne | `config.php` du serveur : `base_url` vide, `env` à `prod` | Corrigée |
| A10 | Tableau de l'administration non mis à jour après une deuxième sauvegarde (l'adresse de redirection, avec un `#`, était identique à l'adresse actuelle : pas de rechargement) | Mineure | Test admin | `admin.js` : redirection sans `#` ; le focus sur le titre ramène la vue au formulaire. Testé : deux sauvegardes de suite, le tableau est à jour | Corrigée |
| A11 | Sur téléphone, les boutons de zoom se chevauchent légèrement avec la pastille des préférences | Mineure | R01 | `visite.css` : boutons de zoom remontés au-dessus de la pastille. Testé à 375 px : aucun chevauchement | Corrigée |
| A12 | À 1024 px, la colonne du corps 3D est étroite (232 px) et les commandes se recouvrent | Mineure | R05 | `visite.css` : colonnes latérales réduites (250 et 300 px) et commandes du corps disposées comme sur téléphone entre 861 et 1180 px. Testé à 1024 px : scène de 386 px, aucun chevauchement | Corrigée |
| A13 | Cible tactile : lien du logo sur mobile (20 × 32 px). Le « champ de recherche » de 26 px signalé en même temps était en fait l'étiquette du champ, pas le champ (52 px) : fausse alerte | Mineure | AC06 | `base.css` : lien du logo d'au moins 44 × 44 px. Testé à 375 px : 44 × 44 | Corrigée |
| A14 | Police `Inter-latin.woff2` de 344 Ko, et calque Muscles de 2,7 Mo chargé par défaut dans la visite | Mineure | P01, P02 | Police réduite à 30 Ko (latin, graisses 400 à 700). Calque Squelette (0,9 Mo) affiché par défaut. Testé : les deux fichiers de calque chargés sont la peau et le squelette, pas de muscles | Corrigée (à mesurer de nouveau avec PageSpeed après mise en ligne) |

Bilan : 14 anomalies, **toutes corrigées**. Restent à faire : renvoyer les fichiers corrigés en ligne, refaire le test F16 (A8) et mesurer de nouveau la page Visite avec PageSpeed (A14).

---

## 4. Bilan des tests

| Domaine | Cas | OK | OK après correction | À revérifier | Non testé |
|---|---|---|---|---|---|
| Fonctionnel public | 20 | 15 | 4 | 1 | 0 |
| Administration | 9 | 8 | 1 | 0 | 0 |
| Règles de gestion | 14 | 14 | 0 | 0 | 0 |
| Responsive | 6 | 6 | 0 | 0 | 0 |
| Accessibilité | 7 | 6 | 0 | 0 | 1 |
| Performance | 5 | 5 | 0 | 0 | 0 |
| Sécurité | 9 | 8 | 0 | 1 | 0 |
| Compatibilité et mise en ligne | 6 | 4 | 1 | 0 | 1 |

Points forts :
- Lighthouse : 100 en accessibilité, bonnes pratiques et SEO ; 100 en performance sur l'accueil, 84 sur la visite.
- Les 14 règles de gestion sont vérifiées côté serveur.
- Les protections de sécurité (CSRF, droits, fichiers internes, requêtes préparées) fonctionnent.

Limites :
- Pas de test avec un lecteur d'écran réel, ni sur Firefox, Safari ou un téléphone réel.
- Les pages à connexion n'ont pas été testées en ligne, seulement en local.
- Le rendu 3D sur un petit processeur graphique n'est pas mesuré.

---

## 5. Procès-verbal de recette

Date : 18 décembre 2026
Version testée : branche `main` (version de développement) et version de production en ligne

**Décision proposée :** le site est **accepté avec réserves**.

Réserves :
1. Renvoyer `public/carnet.php` corrigé en ligne et refaire le test F16 (anomalie A8).
2. Vérifier que `config.php` de production a bien `env` à `prod` et que le mot de passe de la base a été changé (S09).
3. Les corrections A10 à A14 (anomalies mineures) sont faites dans le dépôt : elles doivent aussi être renvoyées en ligne.

Une fois ces réserves levées, la décision devient **accepté**.

| Décision | Cocher |
|---|---|
| Accepté | ☐ |
| Accepté avec réserves | ☐ |
| Refusé | ☐ |

Signatures du groupe :

| Nom | Rôle | Date | Signature |
|---|---|---|---|
| Evan Pouteau | Chef de projet | | |
| Serena | | | |
| Dorian | | | |
| Manon | | | |
| Julian | | | |

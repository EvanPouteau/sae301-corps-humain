<!-- COMMIT-DEBUT J1-EV2 · README : présentation, installation XAMPP et règles Git -->
# insideOut – Visite du corps humain

SAÉ 301 (BUT MMI 2, IUT Clermont Auvergne). Site de visite virtuelle du corps humain : le visiteur choisit un profil (sportif, étudiant, curieux), explore un **corps de référence en 3D** (masculin ou féminin) par calques (squelette, muscles, organes, système nerveux), ouvre les fiches et suit des parcours guidés. Il peut créer son parcours et signaler une erreur ; l'administrateur modère.

Groupe : Evan, Serena, Dorian, Manon, Julian. Contenu pédagogique : le site ne remplace pas un avis médical.

## Technologies

PHP 8 orienté objet (PDO, requêtes préparées), MySQL 8 ou MariaDB, API JSON appelée en `fetch`, HTML, CSS et JavaScript écrits à la main, sans framework ni CDN. Corps 3D : Three.js r170 et décodeur Draco, copiés dans `assets/3d/lib/`. Hébergement : InfinityFree.

## Installation en local (XAMPP)

1. Installer XAMPP (PHP 8 et MySQL), démarrer **Apache** et **MySQL**.
2. Cloner le dépôt dans `C:\xampp\htdocs` : `git clone https://github.com/EvanPouteau/sae301-corps-humain.git`
3. Dans phpMyAdmin (http://localhost/phpmyadmin), créer une base `corps_humain` en `utf8mb4_unicode_ci`, puis **Importer** `sql/creation.sql`, puis `sql/donnees_test.sql`.
4. Copier `config.exemple.php` en `config.php` (même dossier) et vérifier les identifiants (XAMPP : `root`, mot de passe vide). Laisser `base_url` à `/sae301-corps-humain`.
5. Ouvrir http://localhost/sae301-corps-humain/

Comptes de test (mots de passe dans l'onglet « Comptes de test » du classeur `SAE301 Donnees textuelles.xlsx`, à changer avant la mise en ligne finale) : `admin@exemple.fr` (admin), `ines.martin@exemple.fr` et `hugo@exemple.fr` (visiteurs).

## Structure

| Dossier | Contenu |
|---|---|
| `public/` | Pages du site visiteur |
| `admin/` | Pages de l'administration |
| `includes/` | Initialisation, en-tête et pied de page communs |
| `src/` | Classes PHP (une classe par fichier, chargées automatiquement) |
| `api/` | Scripts PHP qui répondent en JSON (`api/admin/` pour l'administration) |
| `assets/` | `css/`, `js/`, `3d/` (Three.js et modèles), `fonts/`, `svg/` |
| `sql/` | Création des tables et jeu de test |
| `docs/` | Plan de commits, tests, contrastes |
| `outils/` | `jusqua.php` : état du projet à un commit donné |

## Travail en équipe avec Git

Branches :

- `main` : version stable, **mise en ligne par Evan seul**. Personne ne pousse directement sur `main`.
- `dev` : intégration. On y fusionne son travail par **pull request**.
- une branche par membre : `evan`, `serena`, `dorian`, `manon`, `julian`. Chacun commite **sur sa branche**, et **ne modifie que ses propres fichiers** (onglet « Fichiers » du tableur). Pour un changement dans le fichier d'un autre, on le lui demande.

Le quotidien :

```bash
# le matin : récupérer le travail des autres
git switch julian            # sa propre branche
git pull origin dev          # récupère dev dans sa branche

# après chaque bloc de travail testé
git add assets/css/base.css includes/header.php
git commit -m "J1-JU2: socle CSS, en-tête et pied de page"
git push origin julian

# puis, sur GitHub : pull request de sa branche vers dev
```

En fin de journée, Evan vérifie que le site s'ouvre sur `dev`, puis fusionne `dev` dans `main`. La mise en ligne FTP se fait depuis `main`. Le plan détaillé des commits est dans `docs/PLAN-COMMITS.md`.

## Crédits et licences

- Données anatomiques et modèles 3D du corps masculin : BodyParts3D, © The Database Center for Life Science, **CC BY-SA 2.1 JP** ; Z-Anatomy, **CC BY-SA 4.0**. Corps féminin : Human Reference Atlas (NIH, **CC BY 4.0**), complété par des pièces adaptées des modèles précédents. Les modèles modifiés restent sous la même licence.
- Three.js (MIT), décodeur Draco (Apache 2.0).
- Icônes dessinées d'après Material Symbols (Apache 2.0).
<!-- COMMIT-FIN J1-EV2 -->

<!-- COMMIT-DEBUT J3-EV5 · README : mise en ligne sur InfinityFree -->
## Mise en ligne sur InfinityFree (Evan)

Checklist, à suivre depuis la branche `main` à jour :

1. **Base** : dans le panneau InfinityFree, créer la base MySQL, ouvrir son phpMyAdmin, importer `sql/creation.sql` puis `sql/donnees_test.sql`.
2. **Configuration** : créer sur son poste un `config.php` « en ligne » (hôte, nom de base, utilisateur et mot de passe donnés par InfinityFree, `base_url` à `''`, `env` à `'prod'`). Ne jamais le commiter.
3. **Fichiers** : envoyer par FTP (FileZilla) le contenu du dépôt dans `htdocs/`, **sans** `.git/`, `docs/`, `outils/` ni `tests/` (ils sont de toute façon bloqués par `.htaccess`). Les modèles `.glb` font moins de 3,1 Mo chacun : sous la limite de 10 Mo par fichier.
4. **Vérifier** en HTTPS : l'accueil, la visite (le corps 3D se charge), la connexion avec un compte de test, l'administration ; `https://…/src/Database.php` et `https://…/config.php` doivent répondre 403.
5. **Mot de passe admin** : le changer avant la mise en ligne finale du 05/01 : générer un hachage avec `php -r "echo password_hash('NouveauMotDePasse', PASSWORD_DEFAULT);"` et le coller dans la colonne `mot_de_passe` du compte admin, dans phpMyAdmin.
6. **Sauvegarde** : exporter la base (phpMyAdmin > Exporter > SQL) après chaque séance de modération.

Limites de l'offre gratuite : pas de Composer, pas de tâche planifiée, pas de `exec`. Le site n'en utilise aucun.
<!-- COMMIT-FIN J3-EV5 -->

<!-- COMMIT-DEBUT J5-EV7 · README : état livré, fonctionnalités et documentation -->
## État livré (vendredi 18 décembre)

Site visiteur :

- questionnaire de l'accueil (profil, durée, ce qu'on veut voir, niveau) et parcours proposé selon les réponses ;
- visite du corps 3D, masculin ou féminin, par calques (squelette, muscles, organes, système nerveux), glossaire avec recherche et cases à cocher (utilisable entièrement au clavier, et seul moyen d'accès si le navigateur n'affiche pas la 3D), fiche de chaque structure avec niveau Découverte ou Détaillé ;
- parcours guidés avec barre de progression, flèches du clavier et écran de fin ;
- compte : inscription, connexion, Mon carnet (favoris, mes parcours, mes signalements, préférences, suppression du compte), création de son parcours, signalement d'une erreur ;
- thème clair et sombre, mise en page mobile (fiche en panneau du bas), mentions légales et crédits des modèles 3D.

Administration (rôle admin) : tableau de bord avec périodes et export CSV, structures, glossaire, parcours officiels, modération des parcours proposés et des signalements.

## Documentation

| Fichier | Contenu |
|---|---|
| `docs/equipe/` | **Un fichier par personne** (EVAN, SERENA, DORIAN, MANON, JULIAN) : ses commits jour par jour, fichiers, message à copier, ce qu'on doit voir |
| `docs/PLAN-COMMITS.md` | Les 39 commits : auteur, branche, fichiers, message, moment de fusion, ce qu'on voit fonctionner |
| `docs/TESTS.md` | Recette : 14 règles de gestion, états par commit, sécurité, parcours navigateur, limites |
| `docs/contrastes.md` | Contrastes WCAG des couleurs, thèmes clair et sombre |
| `docs/captures/` | Captures des écrans principaux à 1440 px et 390 px, clair et sombre |

Pour voir le projet tel qu'il était après un commit : `php outils/jusqua.php J3-SE6 C:\temp\etat-J3-SE6` (détails dans `docs/PLAN-COMMITS.md`).
<!-- COMMIT-FIN J5-EV7 -->

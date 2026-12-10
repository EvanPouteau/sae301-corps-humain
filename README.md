# insideOut – Visite du corps humain

SAÉ 301 (BUT MMI 2, IUT Clermont Auvergne). Site de visite virtuelle du corps humain : le visiteur choisit un profil (sportif, étudiant, curieux), explore le corps de référence par calques (squelette, muscles, organes, système nerveux) et suit des parcours guidés. Il peut créer son parcours et signaler une erreur ; l'administrateur modère.

Groupe : Evan, Serena, Dorian, Manon, Julian.

## Technologies

PHP 8 orienté objet, MySQL 8 (PDO), API en JSON appelée en AJAX (fetch), HTML, CSS et JavaScript sans framework. Hébergement prévu : InfinityFree.

## Installation en local

1. Installer XAMPP (PHP 8 et MySQL) et démarrer Apache et MySQL.
2. Cloner ce dépôt dans `C:\xampp\htdocs`.
3. Dans phpMyAdmin, créer une base `corps_humain` (encodage utf8mb4), puis importer `sql/creation.sql` et `sql/donnees_test.sql` (ces fichiers arrivent avec le travail d'Evan).
4. Copier `config.exemple.php` en `config.php` et y mettre ses identifiants MySQL.
5. Ouvrir http://localhost/sae301-corps-humain/public/

## Structure

| Dossier | Contenu |
|---|---|
| `public/` | Pages du site visiteur |
| `admin/` | Pages de l'administration |
| `includes/` | En-tête, pied de page et initialisation communs |
| `src/` | Classes PHP (une classe par fichier) |
| `api/` | Scripts PHP qui répondent en JSON (`api/admin/` pour l'administration) |
| `assets/` | `css/`, `js/`, `svg/` |
| `sql/` | Création des tables et jeu de test |
| `tests/` | Scénarios de test |
| `docs/prompts/` | Prompts de l'IA utilisés, avec leur justification |

## Travail en équipe

Une seule branche, `main`. Chacun ne modifie que ses propres fichiers (voir le tableau « Fichiers » du suivi de projet). `git pull` avant chaque `git push`.

## Crédits et licence des données

Données anatomiques : BodyParts3D, © The Database Center for Life Science, licensed under CC Attribution 4.0 International. Site pédagogique, il ne remplace pas un avis médical.

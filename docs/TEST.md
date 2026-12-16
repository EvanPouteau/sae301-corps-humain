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

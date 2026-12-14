-- creation.sql : tables de la base « corps_humain » (SAÉ 301 insideOut – Visite du corps humain)
-- Propriétaire : Evan · Rendu intermédiaire §5.4 (9 tables) · règles de gestion 3 à 13
-- À importer dans une base vide (phpMyAdmin > Importer), puis importer donnees_test.sql.
-- Moteur InnoDB (clés étrangères), encodage utf8mb4 (accents, « œ », apostrophes typographiques).

-- COMMIT-DEBUT J1-EV1 · Base de données : les 9 tables du rendu
SET NAMES utf8mb4;

-- On supprime dans l'ordre inverse des dépendances pour pouvoir réimporter le fichier.
DROP TABLE IF EXISTS consultation, signalement, favori, etape, parcours, utilisateur, note_profil, structure, categorie;

-- Arbre du glossaire : une catégorie peut avoir une catégorie parente (Muscles > Muscles du bras).
CREATE TABLE categorie (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL,
  parent_id INT NULL,
  calque ENUM('squelette','muscles','organes','systeme_nerveux') NOT NULL,
  FOREIGN KEY (parent_id) REFERENCES categorie(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une structure = une fiche. Son calque se lit dans sa catégorie (règle 3).
-- id_svg est l'identifiant commun avec le corps 3D (id du catalogue dans assets/js/catalogue.js).
CREATE TABLE structure (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  id_svg VARCHAR(60) NOT NULL UNIQUE,
  id_source VARCHAR(30) NULL,
  categorie_id INT NOT NULL,
  description_courte VARCHAR(300) NOT NULL,
  description_detaillee TEXT,
  role VARCHAR(300),
  position VARCHAR(300),
  FOREIGN KEY (categorie_id) REFERENCES categorie(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Au plus une note par profil (règle 4) : la clé unique l'impose.
CREATE TABLE note_profil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  structure_id INT NOT NULL,
  profil ENUM('sportif','etudiant','curieux') NOT NULL,
  texte VARCHAR(500) NOT NULL,
  UNIQUE (structure_id, profil),
  FOREIGN KEY (structure_id) REFERENCES structure(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- E-mail unique, mot de passe haché (règle 11). duree et theme vides = pas encore choisis.
CREATE TABLE utilisateur (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('visiteur','admin') NOT NULL DEFAULT 'visiteur',
  profil ENUM('sportif','etudiant','curieux') NOT NULL DEFAULT 'curieux',
  niveau ENUM('decouverte','detaille') NOT NULL DEFAULT 'decouverte',
  duree ENUM('courte','moyenne','longue') NULL,
  theme ENUM('clair','sombre') NULL,
  taille_texte ENUM('normale','grande') NOT NULL DEFAULT 'normale',
  corps ENUM('masculin','feminin') NULL,
  date_inscription DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un parcours officiel n'a pas d'auteur (règle 5). Statuts : règle 6.
-- Si le compte de l'auteur est supprimé, le parcours reste, sans auteur.
CREATE TABLE parcours (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(120) NOT NULL,
  profil_cible ENUM('sportif','etudiant','curieux') NOT NULL,
  duree ENUM('courte','moyenne','longue') NOT NULL,
  auteur_id INT NULL,
  statut ENUM('officiel','prive','en_attente','publie','refuse') NOT NULL DEFAULT 'prive',
  date_creation DATETIME NOT NULL,
  date_maj DATETIME NOT NULL,
  FOREIGN KEY (auteur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- L'ordre est unique dans un parcours (règle 5) ; les étapes disparaissent avec leur parcours.
CREATE TABLE etape (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parcours_id INT NOT NULL,
  structure_id INT NOT NULL,
  ordre SMALLINT NOT NULL,
  commentaire VARCHAR(300) NULL,
  UNIQUE (parcours_id, ordre),
  FOREIGN KEY (parcours_id) REFERENCES parcours(id) ON DELETE CASCADE,
  FOREIGN KEY (structure_id) REFERENCES structure(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un favori est unique par couple utilisateur / structure (règle 8) : clé primaire double.
CREATE TABLE favori (
  utilisateur_id INT NOT NULL,
  structure_id INT NOT NULL,
  date_ajout DATETIME NOT NULL,
  PRIMARY KEY (utilisateur_id, structure_id),
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
  FOREIGN KEY (structure_id) REFERENCES structure(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Statuts : règle 7. « position » est accepté (rendu §5.4 : la maquette le propose).
CREATE TABLE signalement (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NULL,
  structure_id INT NOT NULL,
  champ ENUM('description_courte','description_detaillee','role','position','note') NOT NULL,
  profil ENUM('sportif','etudiant','curieux') NULL,
  texte_actuel TEXT,
  correction TEXT NOT NULL,
  source VARCHAR(255) NULL,
  statut ENUM('en_attente','accepte','refuse') NOT NULL DEFAULT 'en_attente',
  date_creation DATETIME NOT NULL,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL,
  FOREIGN KEY (structure_id) REFERENCES structure(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Statistiques sans donnée personnelle (règle 14) : aucun lien vers utilisateur.
CREATE TABLE consultation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('structure','parcours','calque') NOT NULL,
  cible VARCHAR(60) NOT NULL,
  profil ENUM('sportif','etudiant','curieux') NOT NULL,
  date_consultation DATETIME NOT NULL,
  INDEX (type, cible),
  INDEX (date_consultation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- COMMIT-FIN J1-EV1

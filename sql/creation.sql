SET NAMES utf8mb4;
DROP TABLE IF EXISTS consultation, signalement, favori, etape, parcours, utilisateur, note_profil, structure, categorie;
CREATE TABLE categorie (
id INT AUTO_INCREMENT PRIMARY KEY,
nom VARCHAR(80) NOT NULL,
parent_id INT NULL,
calque ENUM('squelette','muscles','organes','systeme_nerveux') NOT NULL,
FOREIGN KEY (parent_id) REFERENCES categorie(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
CREATE TABLE note_profil (
id INT AUTO_INCREMENT PRIMARY KEY,
structure_id INT NOT NULL,
profil ENUM('sportif','etudiant','curieux') NOT NULL,
texte VARCHAR(500) NOT NULL,
UNIQUE (structure_id, profil),
FOREIGN KEY (structure_id) REFERENCES structure(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
CREATE TABLE favori (
utilisateur_id INT NOT NULL,
structure_id INT NOT NULL,
date_ajout DATETIME NOT NULL,
PRIMARY KEY (utilisateur_id, structure_id),
FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
FOREIGN KEY (structure_id) REFERENCES structure(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
CREATE TABLE consultation (
id INT AUTO_INCREMENT PRIMARY KEY,
type ENUM('structure','parcours','calque') NOT NULL,
cible VARCHAR(60) NOT NULL,
profil ENUM('sportif','etudiant','curieux') NOT NULL,
date_consultation DATETIME NOT NULL,
INDEX (type, cible),
INDEX (date_consultation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

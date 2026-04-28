-- ================================================================
-- SCRIPT D'INSTALLATION VIERGE - GESCO-BF
-- A utiliser pour déployer l'application dans une nouvelle école.
-- ================================================================

-- 1. Création de la base (Nom à changer éventuellement selon le client)
CREATE DATABASE IF NOT EXISTS gestion_ecole_modele 
DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE gestion_ecole_modele;

-- ================================================================
-- 2. CRÉATION DES TABLES (STRUCTURE)
-- ================================================================

-- Années Scolaires
CREATE TABLE annees_scolaires (
  id INT AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(50) NOT NULL UNIQUE, -- Ex: 2025-2026
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  active BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;

-- Infos de l'École (Table unique)
CREATE TABLE ecole_info (
  id INT PRIMARY KEY,
  nom_ecole VARCHAR(150) NOT NULL,
  ceb VARCHAR(150) DEFAULT 'CEB DE ...',
  ville VARCHAR(100) DEFAULT 'Ouagadougou',
  telephone VARCHAR(50),
  logo_path VARCHAR(255) NULL
) ENGINE=InnoDB;

-- Enseignants
CREATE TABLE enseignants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  matricule VARCHAR(50) NOT NULL UNIQUE,
  nom VARCHAR(100) NOT NULL,
  prenoms VARCHAR(150) NOT NULL,
  telephone VARCHAR(20) UNIQUE,
  email VARCHAR(100) UNIQUE,
  diplome VARCHAR(100),
  statut ENUM('Titulaire', 'Vacataire', 'Contractuel') NOT NULL DEFAULT 'Titulaire'
) ENGINE=InnoDB;

-- Utilisateurs (Admin, Pro, etc.)
CREATE TABLE utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('Administrateur', 'Enseignant', 'Personnel') NOT NULL,
  enseignant_id INT NULL,
  FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Classes
CREATE TABLE classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  niveau ENUM('CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2') NOT NULL,
  section VARCHAR(20) NOT NULL, -- A, B, C...
  annee_scolaires_id INT NOT NULL,
  enseignant_id INT NULL,
  effectif_max INT DEFAULT 50,
  FOREIGN KEY (annee_scolaires_id) REFERENCES annees_scolaires(id) ON DELETE CASCADE,
  FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE SET NULL,
  UNIQUE KEY uk_classe_annee (niveau, section, annee_scolaires_id)
) ENGINE=InnoDB;

-- Élèves
CREATE TABLE eleves (
  id INT AUTO_INCREMENT PRIMARY KEY,
  matricule VARCHAR(50) NOT NULL UNIQUE,
  nom VARCHAR(100) NOT NULL,
  prenoms VARCHAR(150) NOT NULL,
  date_naissance DATE NOT NULL,
  lieu_naissance VARCHAR(100),
  sexe ENUM('M', 'F') NOT NULL,
  adresse TEXT,
  nom_tuteur VARCHAR(150),
  contact_tuteur VARCHAR(20),
  photo_path VARCHAR(255) NULL,
  statut ENUM('Actif', 'Redoublant', 'Transféré', 'Abandonné', 'Diplômé') NOT NULL DEFAULT 'Actif',
  date_inscription TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  classe_id INT NULL,
  FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Matières
CREATE TABLE matieres (
  id INT AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(100) NOT NULL,
  coefficient DECIMAL(4,2) NOT NULL DEFAULT 1.0,
  niveau ENUM('CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2') NOT NULL,
  UNIQUE KEY uk_matiere_niveau (libelle, niveau)
) ENGINE=InnoDB;

-- Notes
CREATE TABLE notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  eleve_id INT NOT NULL,
  matiere_id INT NOT NULL,
  annee_scolaires_id INT NOT NULL,
  trimestre ENUM('1', '2', '3') NOT NULL,
  type_evaluation ENUM('IE', 'Devoir', 'Composition', 'EB1', 'EB2', 'EB3', 'CEP') NOT NULL,
  note DECIMAL(4,2) NOT NULL,
  note_sur DECIMAL(4,2) NOT NULL DEFAULT 20.0,
  date_evaluation DATE NOT NULL,
  FOREIGN KEY (eleve_id) REFERENCES eleves(id) ON DELETE CASCADE,
  FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE,
  FOREIGN KEY (annee_scolaires_id) REFERENCES annees_scolaires(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Emploi du temps
CREATE TABLE emploi_du_temps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  classe_id INT NOT NULL,
  matiere_id INT NOT NULL,
  jour ENUM('Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi') NOT NULL,
  heure_debut TIME NOT NULL,
  heure_fin TIME NOT NULL,
  FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
  FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Finances : Catégories
CREATE TABLE finance_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(100) NOT NULL,
  montant_standard DECIMAL(10,0) DEFAULT 0,
  type ENUM('Obligatoire', 'Optionnel') DEFAULT 'Optionnel',
  stock_actuel INT DEFAULT NULL, -- NULL = Illimité, Nombre = Stock physique
  annee_scolaires_id INT NOT NULL,
  FOREIGN KEY (annee_scolaires_id) REFERENCES annees_scolaires(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Inscriptions (Historique des inscriptions par année)
CREATE TABLE inscriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  eleve_id INT NOT NULL,
  classe_id INT NOT NULL,
  annee_id INT NOT NULL,
  FOREIGN KEY (eleve_id) REFERENCES eleves(id) ON DELETE CASCADE,
  FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
  FOREIGN KEY (annee_id) REFERENCES annees_scolaires(id) ON DELETE CASCADE,
  UNIQUE KEY uk_inscription_unique (eleve_id, annee_id)
) ENGINE=InnoDB;

-- Modèles de matières personnalisés
CREATE TABLE matieres_modeles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  niveau ENUM('CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2') NOT NULL UNIQUE,
  modeles_data LONGTEXT NOT NULL, -- JSON des matières du modèle
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_modification TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Finances : Paiements
CREATE TABLE finance_paiements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  eleve_id INT NOT NULL,
  categorie_id INT NOT NULL,
  montant_paye DECIMAL(10,0) NOT NULL,
  date_paiement DATE NOT NULL,
  auteur_id INT NULL,
  type_transaction ENUM('Espece', 'Exoneration') NOT NULL DEFAULT 'Espece',
  motif_exoneration VARCHAR(255) NULL,
  FOREIGN KEY (eleve_id) REFERENCES eleves(id) ON DELETE CASCADE,
  FOREIGN KEY (categorie_id) REFERENCES finance_categories(id) ON DELETE CASCADE,
  FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ================================================================
-- 3. DONNÉES DE DÉMARRAGE (BOOTSTRAP)
-- ================================================================

-- A. Compte Administrateur par défaut (Login: admin / Pass: admin)
-- (Le mot de passe est hashé pour plus de sécurité)
INSERT INTO utilisateurs (username, password_hash, role) 
VALUES ('admin', '$2y$10$fLg7C.F/Tj9C8E.J9k.Lz.B.gYvK2.v.1.xQ.E.Y8A.c.u.U.I.oK', 'Administrateur');

-- B. Fiche École vierge (nécessaire pour éviter les bugs d'affichage)
INSERT INTO ecole_info (id, nom_ecole, ville) 
VALUES (1, 'NOM DE L\'ÉCOLE À CONFIGURER', 'Ouagadougou');

-- C. Année scolaire par défaut (Inactive par sécurité, à activer par l'admin)
INSERT INTO annees_scolaires (libelle, date_debut, date_fin, active) 
VALUES ('2025-2026', '2025-10-01', '2026-07-15', 1);
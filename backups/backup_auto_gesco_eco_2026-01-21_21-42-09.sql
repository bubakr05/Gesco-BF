-- GESCO-BF Automatic Database Backup
-- Date: 2026-01-21 21:42:10
-- Database: gesco_eco
-- Type: Automatique

SET FOREIGN_KEY_CHECKS=0;

-- Structure for table `annees_scolaires`
DROP TABLE IF EXISTS `annees_scolaires`;
CREATE TABLE `annees_scolaires` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `annees_scolaires` (1 rows)
INSERT INTO `annees_scolaires` (`id`, `libelle`, `date_debut`, `date_fin`, `active`) VALUES ('1', '2025-2026', '2025-10-01', '2026-07-15', '1');

-- Structure for table `classes`
DROP TABLE IF EXISTS `classes`;
CREATE TABLE `classes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `annee_scolaires_id` int NOT NULL,
  `enseignant_id` int DEFAULT NULL,
  `effectif_max` int DEFAULT '50',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_classe_annee` (`niveau`,`section`,`annee_scolaires_id`),
  KEY `annee_scolaires_id` (`annee_scolaires_id`),
  KEY `enseignant_id` (`enseignant_id`),
  CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`annee_scolaires_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE,
  CONSTRAINT `classes_ibfk_2` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `classes` (1 rows)
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`) VALUES ('1', 'CP1', '', '1', '1', '50');

-- Structure for table `config_backup_auto`
DROP TABLE IF EXISTS `config_backup_auto`;
CREATE TABLE `config_backup_auto` (
  `id` int NOT NULL AUTO_INCREMENT,
  `actif` tinyint(1) DEFAULT '0',
  `jour_semaine` enum('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche') COLLATE utf8mb4_unicode_ci DEFAULT 'Lundi',
  `heure` time DEFAULT '08:00:00',
  `derniere_execution` datetime DEFAULT NULL,
  `prochaine_execution` datetime DEFAULT NULL,
  `email_notification` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `conserver_fichiers` int DEFAULT '10',
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  `date_modification` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `config_backup_auto` (1 rows)
INSERT INTO `config_backup_auto` (`id`, `actif`, `jour_semaine`, `heure`, `derniere_execution`, `prochaine_execution`, `email_notification`, `conserver_fichiers`, `date_creation`, `date_modification`) VALUES ('1', '1', 'Lundi', '08:00:00', NULL, '2026-01-26 08:00:00', NULL, '10', '2026-01-21 21:33:23', '2026-01-21 21:41:58');

-- Structure for table `config_droits`
DROP TABLE IF EXISTS `config_droits`;
CREATE TABLE `config_droits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_cible` varchar(50) NOT NULL,
  `module_code` varchar(50) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_module` (`role_cible`,`module_code`)
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Data for table `config_droits` (9 rows)
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('1', 'Administrateur', 'gestion_eleves', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('2', 'Administrateur', 'gestion_classes', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('3', 'Administrateur', 'gestion_finances', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('4', 'Administrateur', 'gestion_notes', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('5', 'Administrateur', 'gestion_enseignants', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('6', 'Administrateur', 'parametres_generaux', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('13', 'Administrateur', 'acces_analytique', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('14', 'Administrateur', 'passage_automatique', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('23', 'Administrateur', 'apercu_analytique_dashboard', '1');

-- Structure for table `ecole_info`
DROP TABLE IF EXISTS `ecole_info`;
CREATE TABLE `ecole_info` (
  `id` int NOT NULL,
  `nom_ecole` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ceb` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'CEB DE ...',
  `ville` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Ouagadougou',
  `telephone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `titre_directeur` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Le Directeur',
  `afficher_evenements` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `ecole_info` (1 rows)
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`) VALUES ('1', 'ÉCOLE PRIMAIRE WAOG TAABA', 'CEB DE ..', 'Ouagadougou', '', NULL, 'La Directrice', '1');

-- Structure for table `eleves`
DROP TABLE IF EXISTS `eleves`;
CREATE TABLE `eleves` (
  `id` int NOT NULL AUTO_INCREMENT,
  `matricule` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenoms` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_naissance` date NOT NULL,
  `lieu_naissance` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sexe` enum('M','F') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `adresse` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `nom_tuteur` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_tuteur` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photo_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('Actif','Transféré','Abandonné','Diplômé') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Actif',
  `date_inscription` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `classe_id` int DEFAULT NULL,
  `moyenne_cep` float DEFAULT NULL,
  `statut_fin_annee` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Statut en fin d''année: Passé, Redoublant, Diplômé CEP, Abandonné, Quitté',
  `classe_suivante` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Classe de destination si passé',
  `annee_scolaire_statut` int DEFAULT NULL COMMENT 'Année scolaire du statut',
  PRIMARY KEY (`id`),
  UNIQUE KEY `matricule` (`matricule`),
  KEY `classe_id` (`classe_id`),
  KEY `annee_scolaire_statut` (`annee_scolaire_statut`),
  CONSTRAINT `eleves_ibfk_1` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eleves_ibfk_2` FOREIGN KEY (`annee_scolaire_statut`) REFERENCES `annees_scolaires` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `eleves` (10 rows)
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('1', '240001', 'OUEDRAOGO', 'Abdoul Aziz', '2012-05-14', 'Ouagadougou', 'M', 'Secteur 25, Ouagadougou', 'Ouedraogo Issouf', '70 00 00 01', NULL, 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, NULL);
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('2', '240002', 'TRAORÉ', 'Awa', '2011-09-14', 'Bobo-Dioulasso', 'F', 'Sarfalao, Bobo-Dioulasso', 'Traoré Alima', '70 00 00 02', NULL, 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, NULL);
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('3', '240003', 'ZONGO', 'Judicaël Wend-Panga', '2013-01-28', 'Koudougou', 'M', 'Secteur 4, Koudougou', 'Zongo Martin', '70 00 00 03', NULL, 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, NULL);
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('4', '240004', 'NIKIEMA', 'Mariam', '2012-03-28', 'Ouahigouya', 'F', 'Kouritenga, Ouahigouya', 'Nikiema Rokiatou', '70 00 00 04', NULL, 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, NULL);
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('5', '240005', 'SAWADOGO', 'Emile Parfait', '2011-11-03', 'Kaya', 'M', 'Secteur 3, Kaya', 'Sawadogo Théodore', '70 00 00 05', NULL, 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, NULL);
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('6', '240006', 'KIEMDÉ', 'Nafissatou', '2013-07-03', 'Ouagadougou', 'F', 'Tampouy, Ouagadougou', 'Kiemdé Oumou', '70 00 00 06', NULL, 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, NULL);
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('7', '240007', 'COMPAORÉ', 'Roland', '2012-02-19', 'Fada N’Gourma', 'M', 'Quartier Est, Fada N’Gourma', 'Compaoré Adama', '70 00 00 07', 'uploads/69714108cf348-00tof.jpg', 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('8', '240008', 'KONATÉ', 'Bibata', '2011-10-19', 'Banfora', 'F', 'Sindou, Banfora', 'Konaté Salif', '70 00 00 08', NULL, 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, NULL);
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('9', '240009', 'ILBOUDO', 'Wend-Kuni Samuel', '2013-09-07', 'Ouagadougou', 'M', 'Zone 1, Ouagadougou', 'Ilboudo Dieudonné', '70 00 00 09', NULL, 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, NULL);
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`) VALUES ('10', '240010', 'COULIBALY', 'Assetou', '2012-01-07', 'Bobo-Dioulasso', 'F', 'Diaradougou, Bobo-Dioulasso', 'Coulibaly Aïcha', '70 00 00 10', NULL, 'Actif', '2026-01-21 18:57:11', '1', NULL, NULL, NULL, NULL);

-- Structure for table `emploi_du_temps`
DROP TABLE IF EXISTS `emploi_du_temps`;
CREATE TABLE `emploi_du_temps` (
  `id` int NOT NULL AUTO_INCREMENT,
  `classe_id` int NOT NULL,
  `matiere_id` int NOT NULL,
  `jour` enum('Lundi','Mardi','Mercredi','Jeudi','Vendredi') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `heure_debut` time NOT NULL,
  `heure_fin` time NOT NULL,
  PRIMARY KEY (`id`),
  KEY `classe_id` (`classe_id`),
  KEY `matiere_id` (`matiere_id`),
  CONSTRAINT `emploi_du_temps_ibfk_1` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `emploi_du_temps_ibfk_2` FOREIGN KEY (`matiere_id`) REFERENCES `matieres` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Structure for table `enseignants`
DROP TABLE IF EXISTS `enseignants`;
CREATE TABLE `enseignants` (
  `id` int NOT NULL AUTO_INCREMENT,
  `matricule` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenoms` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `diplome` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('Titulaire','Vacataire','Contractuel') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Titulaire',
  PRIMARY KEY (`id`),
  UNIQUE KEY `matricule` (`matricule`),
  UNIQUE KEY `telephone` (`telephone`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `enseignants` (1 rows)
INSERT INTO `enseignants` (`id`, `matricule`, `nom`, `prenoms`, `telephone`, `email`, `diplome`, `statut`) VALUES ('1', NULL, 'tiend', 'boub', '74581203', NULL, '', 'Titulaire');

-- Structure for table `evenements`
DROP TABLE IF EXISTS `evenements`;
CREATE TABLE `evenements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `type` enum('Réunion','Examen','Activité','Autre') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Autre',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Structure for table `finance_categories`
DROP TABLE IF EXISTS `finance_categories`;
CREATE TABLE `finance_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `montant_standard` decimal(10,0) DEFAULT '0',
  `type` enum('Obligatoire','Optionnel') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Optionnel',
  `stock_actuel` int DEFAULT NULL,
  `annee_scolaires_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `annee_scolaires_id` (`annee_scolaires_id`),
  CONSTRAINT `finance_categories_ibfk_1` FOREIGN KEY (`annee_scolaires_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Structure for table `finance_depenses`
DROP TABLE IF EXISTS `finance_depenses`;
CREATE TABLE `finance_depenses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `montant` decimal(10,0) NOT NULL,
  `date_depense` date NOT NULL,
  `categorie` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `auteur_id` int DEFAULT NULL,
  `annee_scolaires_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `annee_scolaires_id` (`annee_scolaires_id`),
  KEY `auteur_id` (`auteur_id`),
  CONSTRAINT `finance_depenses_ibfk_1` FOREIGN KEY (`annee_scolaires_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finance_depenses_ibfk_2` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Structure for table `finance_paiements`
DROP TABLE IF EXISTS `finance_paiements`;
CREATE TABLE `finance_paiements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `eleve_id` int DEFAULT NULL,
  `donateur` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `categorie_id` int DEFAULT NULL,
  `montant_paye` decimal(10,0) NOT NULL,
  `date_paiement` date NOT NULL,
  `auteur_id` int DEFAULT NULL,
  `type_transaction` enum('Espece','Exoneration','Don_Financier','Don_Nature','Autre_Revenu') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Espece',
  `motif_exoneration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `eleve_id` (`eleve_id`),
  KEY `categorie_id` (`categorie_id`),
  KEY `auteur_id` (`auteur_id`),
  CONSTRAINT `finance_paiements_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finance_paiements_ibfk_2` FOREIGN KEY (`categorie_id`) REFERENCES `finance_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finance_paiements_ibfk_3` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Structure for table `historique_backups`
DROP TABLE IF EXISTS `historique_backups`;
CREATE TABLE `historique_backups` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type_backup` enum('Manuel','Automatique') COLLATE utf8mb4_unicode_ci DEFAULT 'Manuel',
  `nom_fichier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taille_fichier` bigint DEFAULT NULL,
  `chemin_fichier` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('Succès','Erreur') COLLATE utf8mb4_unicode_ci DEFAULT 'Succès',
  `message_erreur` text COLLATE utf8mb4_unicode_ci,
  `utilisateur_id` int DEFAULT NULL,
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `utilisateur_id` (`utilisateur_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Structure for table `inscriptions`
DROP TABLE IF EXISTS `inscriptions`;
CREATE TABLE `inscriptions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `eleve_id` int NOT NULL,
  `classe_id` int NOT NULL,
  `annee_id` int NOT NULL,
  `date_inscription` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inscription` (`eleve_id`,`annee_id`),
  KEY `classe_id` (`classe_id`),
  KEY `annee_id` (`annee_id`),
  CONSTRAINT `inscriptions_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inscriptions_ibfk_2` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inscriptions_ibfk_3` FOREIGN KEY (`annee_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `inscriptions` (10 rows)
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('1', '1', '1', '1', '2026-01-21 18:57:11');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('2', '2', '1', '1', '2026-01-21 18:57:11');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('3', '3', '1', '1', '2026-01-21 18:57:11');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('4', '4', '1', '1', '2026-01-21 18:57:11');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('5', '5', '1', '1', '2026-01-21 18:57:11');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('6', '6', '1', '1', '2026-01-21 18:57:11');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('7', '7', '1', '1', '2026-01-21 18:57:11');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('8', '8', '1', '1', '2026-01-21 18:57:11');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('9', '9', '1', '1', '2026-01-21 18:57:11');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`) VALUES ('10', '10', '1', '1', '2026-01-21 18:57:11');

-- Structure for table `matieres`
DROP TABLE IF EXISTS `matieres`;
CREATE TABLE `matieres` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `coefficient` decimal(4,2) NOT NULL DEFAULT '1.00',
  `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sur_combien` decimal(4,2) NOT NULL DEFAULT '10.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_matiere_niveau` (`libelle`,`niveau`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `matieres` (5 rows)
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `sur_combien`) VALUES ('1', 'calcul', '1.00', 'CP1', '10.00');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `sur_combien`) VALUES ('2', 'recitation', '1.00', 'CP1', '10.00');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `sur_combien`) VALUES ('3', 'lecture', '1.00', 'CP1', '10.00');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `sur_combien`) VALUES ('4', 'dessin', '1.00', 'CP1', '10.00');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `sur_combien`) VALUES ('5', 'écriture', '1.00', 'CP1', '10.00');

-- Structure for table `migration_logs`
DROP TABLE IF EXISTS `migration_logs`;
CREATE TABLE `migration_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `annee_source_id` int DEFAULT NULL,
  `annee_cible_id` int DEFAULT NULL,
  `admin_id` int DEFAULT NULL,
  `date_migration` datetime DEFAULT CURRENT_TIMESTAMP,
  `statut` enum('Succès','Erreur','Annulée') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `promus` int DEFAULT '0',
  `redoublants` int DEFAULT '0',
  `diplomes` int DEFAULT '0',
  `messages` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  KEY `annee_source_id` (`annee_source_id`),
  KEY `annee_cible_id` (`annee_cible_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `migration_logs` (1 rows)
INSERT INTO `migration_logs` (`id`, `annee_source_id`, `annee_cible_id`, `admin_id`, `date_migration`, `statut`, `promus`, `redoublants`, `diplomes`, `messages`) VALUES ('1', '1', '2', '1', '2026-01-21 11:53:43', 'Succès', '1', '1', '0', 'Migration réussie : 1 promus, 1 redoublants, 0 diplômés');

-- Structure for table `notes`
DROP TABLE IF EXISTS `notes`;
CREATE TABLE `notes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `eleve_id` int NOT NULL,
  `matiere_id` int NOT NULL,
  `annee_scolaires_id` int NOT NULL,
  `trimestre` enum('1','2','3') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_evaluation` enum('IE','Devoir','Composition','EB1','EB2','EB3','CEP') COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` decimal(4,2) NOT NULL,
  `note_sur` decimal(4,2) NOT NULL DEFAULT '20.00',
  `date_evaluation` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `eleve_id` (`eleve_id`),
  KEY `matiere_id` (`matiere_id`),
  KEY `annee_scolaires_id` (`annee_scolaires_id`),
  CONSTRAINT `notes_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notes_ibfk_2` FOREIGN KEY (`matiere_id`) REFERENCES `matieres` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notes_ibfk_3` FOREIGN KEY (`annee_scolaires_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Structure for table `utilisateurs`
DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE `utilisateurs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('Administrateur','Enseignant','Personnel','Concepteur') COLLATE utf8mb4_unicode_ci NOT NULL,
  `enseignant_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `enseignant_id` (`enseignant_id`),
  CONSTRAINT `utilisateurs_ibfk_1` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `utilisateurs` (2 rows)
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `enseignant_id`) VALUES ('1', 'admin', '$2y$10$vsMq7PwJmp1ZHrHO05otTOFo4W0NS0f6tgufNpvurf/EvVKaR/BhC', 'Administrateur', NULL);
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `enseignant_id`) VALUES ('2', 'bob', '$2y$10$K4vFapjA3Fk0BnS89nv8q.hQ40oh5PzZmEFkTuxfwmUdgp0MDvZBq', 'Enseignant', '1');

SET FOREIGN_KEY_CHECKS=1;

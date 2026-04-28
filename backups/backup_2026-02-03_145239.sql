-- MySQL dump 10.13  Distrib 8.4.7, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: 2gesco_eco
-- ------------------------------------------------------
-- Server version	8.4.7

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `annees_scolaires`
--

DROP TABLE IF EXISTS `annees_scolaires`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `annees_scolaires` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `annees_scolaires`
--

LOCK TABLES `annees_scolaires` WRITE;
/*!40000 ALTER TABLE `annees_scolaires` DISABLE KEYS */;
INSERT INTO `annees_scolaires` VALUES (1,'2025-2026','2025-10-01','2026-07-15',1),(2,'2026-2027','2026-12-10','2027-07-15',0);
/*!40000 ALTER TABLE `annees_scolaires` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `app_modules`
--

DROP TABLE IF EXISTS `app_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `app_modules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `module_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `icon` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `route` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enabled_for_admin` tinyint(1) DEFAULT '1',
  `display_order` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `module_code` (`module_code`)
) ENGINE=MyISAM AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `app_modules`
--

LOCK TABLES `app_modules` WRITE;
/*!40000 ALTER TABLE `app_modules` DISABLE KEYS */;
INSERT INTO `app_modules` VALUES (1,'students','Gestion Élèves','Inscription et gestion des élèves','fa-user-graduate','eleves.php','core',1,1,'2026-01-30 14:45:23'),(2,'classes','Gestion Classes','Création et gestion des classes','fa-chalkboard','classes.php','core',1,2,'2026-01-30 14:45:23'),(3,'teachers','Gestion Enseignants','Gestion des enseignants','fa-chalkboard-teacher','enseignants.php','core',1,3,'2026-01-30 14:45:23'),(4,'subjects','Matières','Gestion des matières','fa-book','matieres.php','academic',1,4,'2026-01-30 14:45:23'),(5,'notes','Saisie Notes','Saisie et gestion des notes','fa-edit','saisie_notes.php','academic',1,5,'2026-01-30 14:45:23'),(6,'bulletins','Bulletins','Génération des bulletins','fa-file-alt','bulletins.php','academic',1,6,'2026-01-30 14:45:23'),(7,'finance','Finances','Gestion financière','fa-coins','finance.php','finance',1,7,'2026-01-30 14:45:23'),(8,'planning','Planning','Emploi du temps','fa-calendar-day','planning.php','tools',1,8,'2026-01-30 14:45:23'),(9,'analytics','Analytique','Statistiques et analyses','fa-chart-pie','analytique.php','reports',1,9,'2026-01-30 14:45:23'),(10,'cep','Examen CEP','Gestion examen CEP','fa-award','cep.php','academic',1,10,'2026-01-30 14:45:23'),(11,'promotion','Passage Année','Promotion automatique','fa-rocket','promotion.php','admin',1,11,'2026-01-30 14:45:23'),(12,'settings','Paramètres','Configuration école','fa-school','ecole.php','admin',1,12,'2026-01-30 14:45:23');
/*!40000 ALTER TABLE `app_modules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=121 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,8,'RUN_INTEGRITY_CHECK',NULL,NULL,'::1','2026-01-26 22:19:57'),(2,8,'RUN_INTEGRITY_CHECK',NULL,NULL,'::1','2026-01-26 22:22:57'),(3,8,'RUN_INTEGRITY_CHECK',NULL,NULL,'::1','2026-01-26 22:29:30'),(4,NULL,'LOGIN_FAILURE','Username: directrice',NULL,'::1','2026-01-26 22:31:28'),(5,8,'ADD_USER','directrice','Role: Administrateur','::1','2026-01-26 22:36:17'),(6,9,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-26 22:36:42'),(7,8,'RUN_INTEGRITY_CHECK',NULL,NULL,'::1','2026-01-26 22:37:13'),(8,8,'UPDATE_SYSTEM_CONFIG',NULL,NULL,'::1','2026-01-26 22:39:08'),(9,8,'UPDATE_SYSTEM_CONFIG',NULL,NULL,'::1','2026-01-26 22:39:31'),(10,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-26 22:39:54'),(11,8,'RUN_PYTHON_SCANNER','Analyse du poids des fichiers www/','Erreur code: 1 - ou externe, un programme ex','::1','2026-01-27 12:35:59'),(12,8,'RUN_PYTHON_SCANNER','Analyse du poids des fichiers www/','Erreur code: 1 - ou externe, un programme ex','::1','2026-01-27 12:36:23'),(13,8,'RUN_PYTHON_SCANNER','Analyse du poids des fichiers www/','Erreur code: 1 - ou externe, un programme ex','::1','2026-01-27 12:37:01'),(14,8,'RUN_PYTHON_SCANNER','Analyse du poids des fichiers www/','Erreur code: 1 - \'python\' n\'est pas reconnu en tant que commande interne | ou externe, un programme ex','::1','2026-01-27 12:46:22'),(15,8,'RUN_PYTHON_SCANNER','Analyse du poids des fichiers www/','Erreur code: 1 - \'python\' n\'est pas reconnu en tant que commande interne | ou externe, un programme ex','::1','2026-01-27 12:46:34'),(16,8,'RUN_PYTHON_SCANNER','Analyse du poids des fichiers www/','Erreur code: 1 - \'python\' n\'est pas reconnu en tant que commande interne | ou externe, un programme ex','::1','2026-01-27 12:46:52'),(17,8,'RUN_PYTHON_SCANNER','Analyse du poids des fichiers www/','Succès - Rapport PDF généré','::1','2026-01-27 12:51:08'),(18,8,'RUN_INTEGRITY_CHECK',NULL,NULL,'::1','2026-01-27 13:59:33'),(19,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-27 14:00:09'),(20,1,'QUICK_ADD_STUDENT','boukary SAM','Classe ID: 3','::1','2026-01-27 14:06:18'),(21,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-29 11:45:01'),(22,1,'UPDATE_STUDENT','Rahinatou Zongo','ID: 56','::1','2026-01-29 22:28:14'),(23,1,'UPDATE_STUDENT','Espérance Lompo','ID: 34','::1','2026-01-29 22:28:30'),(24,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 09:33:44'),(25,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 09:37:42'),(26,1,'ADD_STUDENT','oum fadil','ID: 61','::1','2026-01-30 12:39:06'),(27,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 13:51:58'),(28,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 13:53:58'),(29,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 14:00:12'),(30,NULL,'LOGIN_FAILURE','Username: admin',NULL,'::1','2026-01-30 14:05:19'),(31,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 14:05:36'),(32,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 14:18:53'),(33,1,'SUPER_ADMIN_CLEAR_CACHE',NULL,'[\"PHP OPcache\",\"Session files (3)\"]','::1','2026-01-30 14:19:20'),(34,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 14:19:31'),(35,1,'SUPER_ADMIN_OPTIMIZE_DB',NULL,'23 tables optimisées','::1','2026-01-30 14:30:58'),(36,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 14:50:04'),(37,1,'CREATE_USER','Created School Admin: directrice',NULL,'::1','2026-01-30 15:14:58'),(38,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 15:15:33'),(39,8,'UPDATE_TEACHER','go bah',NULL,'::1','2026-01-30 15:20:08'),(40,6,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 15:20:37'),(41,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 15:22:49'),(42,6,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 15:23:28'),(43,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 15:24:22'),(44,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 15:29:20'),(45,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 15:52:42'),(46,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 16:37:08'),(47,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:37:23'),(48,6,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:38:01'),(49,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:38:24'),(50,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 16:39:39'),(51,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:39:57'),(52,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:45:17'),(53,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 16:45:51'),(54,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:46:15'),(55,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:51:14'),(56,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 16:51:40'),(57,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:51:58'),(58,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:58:31'),(59,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 16:59:08'),(60,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 16:59:30'),(61,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 19:20:28'),(62,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 19:21:53'),(63,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 19:22:19'),(64,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 19:23:04'),(65,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 19:24:13'),(66,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 20:03:23'),(67,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 20:40:47'),(68,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 20:41:32'),(69,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 20:42:24'),(70,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 20:42:46'),(71,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 20:43:28'),(72,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 20:43:52'),(73,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 20:44:08'),(74,NULL,'LOGIN_FAILURE','Username: admin',NULL,'::1','2026-01-30 20:44:40'),(75,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 20:44:50'),(76,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 20:55:37'),(77,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 20:56:05'),(78,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 20:57:46'),(79,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 20:58:28'),(80,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 20:58:51'),(81,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 20:59:41'),(82,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 21:00:29'),(83,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 21:01:55'),(84,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 21:02:15'),(85,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 21:02:56'),(86,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 21:12:05'),(87,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 21:12:52'),(88,6,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 21:14:12'),(89,1,'UPDATE_TEACHER','zerbo mariam',NULL,'::1','2026-01-30 21:15:36'),(90,4,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 21:15:59'),(91,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 21:17:04'),(92,1,'UPDATE_MODULES_CONFIG','Admin Access Updated',NULL,'::1','2026-01-30 21:17:45'),(93,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 22:26:38'),(94,4,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-30 22:29:50'),(95,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-31 09:17:24'),(96,1,'ADD_PAYMENT','Pupil ID 51','Amount: 1000','::1','2026-01-31 09:53:24'),(97,1,'ADD_EXPENSE','achat de craie','Amount: 32000','::1','2026-01-31 13:24:37'),(98,1,'CREATE_FINANCE_CATEGORY','RECETTE',NULL,'::1','2026-01-31 13:26:12'),(99,1,'ADD_PAYMENT','Donor: BOUKARY T','Amount: 500000','::1','2026-01-31 13:27:03'),(100,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-31 14:01:55'),(101,4,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-31 14:03:04'),(102,4,'ADD_PAYMENT','Pupil ID 60','Amount: 1000','::1','2026-01-31 14:03:27'),(103,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-01-31 14:03:49'),(104,1,'CREATE_FINANCE_CATEGORY','DON FINANCIER',NULL,'::1','2026-01-31 14:04:58'),(105,1,'ADD_PAYMENT','Donor: BOUKARY T','Amount: 15000','::1','2026-01-31 14:05:57'),(106,1,'ADD_EXPENSE','renovation du beton classe de cm2','Amount: 26000','::1','2026-01-31 14:06:39'),(107,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-02-01 11:53:07'),(108,4,'LOGIN_SUCCESS',NULL,NULL,'192.168.11.107','2026-02-01 12:19:53'),(109,4,'ADD_PAYMENT','Pupil ID 59','Amount: 1000','192.168.11.107','2026-02-01 12:21:35'),(110,4,'ADD_PAYMENT','Pupil ID 61','Amount: 1000','192.168.11.107','2026-02-01 12:21:45'),(111,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-02-02 11:33:35'),(112,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-02-02 13:49:19'),(113,8,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-02-02 13:49:21'),(114,4,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-02-02 14:18:28'),(115,1,'ADD_PAYMENT','Pupil ID 54','Amount: 1000','::1','2026-02-02 22:25:20'),(116,1,'ADD_PAYMENT','Pupil ID 57','Amount: 1000','::1','2026-02-02 22:36:03'),(117,1,'UPDATE_STUDENT','Dieudonné KAFANDO','ID: 41','::1','2026-02-03 12:33:17'),(118,1,'LOGIN_SUCCESS',NULL,NULL,'::1','2026-02-03 13:56:49'),(119,1,'SUPER_ADMIN_ERROR','reset_app','Échec de la création du backup','::1','2026-02-03 14:17:21'),(120,1,'SUPER_ADMIN_ERROR','reset_app','Échec de la création du backup','::1','2026-02-03 14:24:56');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `classes`
--

DROP TABLE IF EXISTS `classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `classes`
--

LOCK TABLES `classes` WRITE;
/*!40000 ALTER TABLE `classes` DISABLE KEYS */;
INSERT INTO `classes` VALUES (1,'CP1','',1,6,50),(2,'CP2','',1,5,50),(3,'CE1','',1,4,50),(4,'CE2','',1,2,50),(5,'CM1','',1,1,50),(6,'CM2','',1,3,50),(8,'CP1','',2,NULL,50),(9,'CP2','',2,NULL,50),(10,'CE1','',2,NULL,50),(11,'CE2','',2,NULL,50),(12,'CM1','',2,NULL,50),(13,'CM2','',2,NULL,50);
/*!40000 ALTER TABLE `classes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `config_backup_auto`
--

DROP TABLE IF EXISTS `config_backup_auto`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `config_backup_auto` (
  `id` int NOT NULL AUTO_INCREMENT,
  `actif` tinyint(1) DEFAULT '0',
  `jour_semaine` enum('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Lundi',
  `heure` time DEFAULT '08:00:00',
  `derniere_execution` datetime DEFAULT NULL,
  `prochaine_execution` datetime DEFAULT NULL,
  `email_notification` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `conserver_fichiers` int DEFAULT '10',
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  `date_modification` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `config_backup_auto`
--

LOCK TABLES `config_backup_auto` WRITE;
/*!40000 ALTER TABLE `config_backup_auto` DISABLE KEYS */;
INSERT INTO `config_backup_auto` VALUES (1,1,'Jeudi','16:00:00','2026-01-21 21:42:10','2026-01-29 16:00:00',NULL,10,'2026-01-21 21:33:23','2026-01-22 15:26:45');
/*!40000 ALTER TABLE `config_backup_auto` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `config_droits`
--

DROP TABLE IF EXISTS `config_droits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `config_droits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_cible` varchar(50) NOT NULL,
  `module_code` varchar(50) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_module` (`role_cible`,`module_code`)
) ENGINE=InnoDB AUTO_INCREMENT=123 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `config_droits`
--

LOCK TABLES `config_droits` WRITE;
/*!40000 ALTER TABLE `config_droits` DISABLE KEYS */;
INSERT INTO `config_droits` VALUES (1,'Administrateur','gestion_eleves',1),(2,'Administrateur','gestion_classes',1),(3,'Administrateur','gestion_finances',1),(4,'Administrateur','gestion_notes',1),(5,'Administrateur','gestion_enseignants',1),(6,'Administrateur','parametres_generaux',1),(13,'Administrateur','acces_analytique',1),(14,'Administrateur','passage_automatique',1),(23,'Administrateur','apercu_analytique_dashboard',1);
/*!40000 ALTER TABLE `config_droits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `config_systeme`
--

DROP TABLE IF EXISTS `config_systeme`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `config_systeme` (
  `id` int NOT NULL AUTO_INCREMENT,
  `config_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `config_value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `config_key` (`config_key`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `config_systeme`
--

LOCK TABLES `config_systeme` WRITE;
/*!40000 ALTER TABLE `config_systeme` DISABLE KEYS */;
INSERT INTO `config_systeme` VALUES (1,'school_name','GESCO-BF','2026-01-26 22:39:08'),(2,'school_contact','','2026-01-26 22:39:08'),(3,'school_address','','2026-01-26 22:39:08'),(4,'maintenance_mode','1','2026-01-26 22:39:08');
/*!40000 ALTER TABLE `config_systeme` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ecole_info`
--

DROP TABLE IF EXISTS `ecole_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ecole_info`
--

LOCK TABLES `ecole_info` WRITE;
/*!40000 ALTER TABLE `ecole_info` DISABLE KEYS */;
INSERT INTO `ecole_info` VALUES (1,'ÉCOLE PRIMAIRE WAOG TAABA','CEB DE ..','Ouagadougou','',NULL,'La Directrice',1);
/*!40000 ALTER TABLE `ecole_info` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `eleves`
--

DROP TABLE IF EXISTS `eleves`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `eleves`
--

LOCK TABLES `eleves` WRITE;
/*!40000 ALTER TABLE `eleves` DISABLE KEYS */;
INSERT INTO `eleves` VALUES (1,'240001','OUEDRAOGO','Abdoul Aziz','2012-05-14','Ouagadougou','M','Secteur 25, Ouagadougou','Ouedraogo Issouf','70 00 00 01',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(2,'240002','TRAORÉ','Awa','2011-09-14','Bobo-Dioulasso','F','Sarfalao, Bobo-Dioulasso','Traoré Alima','70 00 00 02',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(3,'240003','ZONGO','Judicaël Wend-Panga','2013-01-28','Koudougou','M','Secteur 4, Koudougou','Zongo Martin','70 00 00 03',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(4,'240004','NIKIEMA','Mariam','2012-03-28','Ouahigouya','F','Kouritenga, Ouahigouya','Nikiema Rokiatou','70 00 00 04',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(5,'240005','SAWADOGO','Emile Parfait','2011-11-03','Kaya','M','Secteur 3, Kaya','Sawadogo Théodore','70 00 00 05',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(6,'240006','KIEMDÉ','Nafissatou','2013-07-03','Ouagadougou','F','Tampouy, Ouagadougou','Kiemdé Oumou','70 00 00 06',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(7,'240007','COMPAORÉ','Roland','2012-02-19','Fada N’Gourma','M','Quartier Est, Fada N’Gourma','Compaoré Adama','70 00 00 07',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(8,'240008','KONATÉ','Bibata','2011-10-19','Banfora','F','Sindou, Banfora','Konaté Salif','70 00 00 08',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(9,'240009','ILBOUDO','Wend-Kuni Samuel','2013-09-07','Ouagadougou','M','Zone 1, Ouagadougou','Ilboudo Dieudonné','70 00 00 09',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(10,'240010','COULIBALY','Assetou','2012-01-07','Bobo-Dioulasso','F','Diaradougou, Bobo-Dioulasso','Coulibaly Aïcha','70 00 00 10',NULL,'Actif','2026-01-29 22:25:10',8,NULL,NULL,NULL,NULL),(11,'240011','BARRY','Amadou','2011-06-25','Dori','M','Quartier Sud, Dori','Barry Mahamoudou','70 00 00 11',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(12,'240012','DIALLO','Fanta','2013-12-25','Ouagadougou','F','Zogona, Ouagadougou','Diallo Souleymane','70 00 00 12',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(13,'240013','ZERBO','Rodrigue Pamoussa','2012-08-30','Tenkodogo','M','Secteur 6, Tenkodogo','Zerbo François','70 00 00 13',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(14,'240014','SANOU','Clarisse Wend-Yam','2011-04-30','Bobo-Dioulasso','F','Colma, Bobo-Dioulasso','Sanou Clémentine','70 00 00 14',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(15,'240015','KABORÉ','Lionel','2013-03-09','Ouagadougou','M','Patte d’Oie, Ouagadougou','Kaboré Mathieu','70 00 00 15',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(16,'240016','TRAORÉ','Salimata','2012-01-09','Gaoua','F','Quartier central, Gaoua','Traoré Moussa','70 00 00 16',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(17,'240017','OUATTARA','Ismaël','2012-10-21','Bobo-Dioulasso','M','Lafiabougou, Bobo-Dioulasso','Ouattara Yacouba','70 00 00 17',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(18,'240018','SEREMÉ','Alimatou','2013-02-21','Koudougou','F','Secteur 10, Koudougou','Seremé Pauline','70 00 00 18',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(19,'240019','KOUASSI','Jean-Baptiste','2011-01-17','Banfora','M','Quartier Ressource, Banfora','Kouassi Nicolas','70 00 00 19',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(20,'240020','NANA','Justine','2012-09-17','Ouahigouya','F','Quartier Naba Yiri, Ouahigouya','Nana Philomène','70 00 00 20',NULL,'Actif','2026-01-29 22:25:31',9,NULL,NULL,NULL,NULL),(21,'240021','SOME','Rodrigue','2012-04-05','Bobo-Dioulasso','M','Accart-ville, Bobo-Dioulasso','Somé Lambert','70 00 00 21',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(22,'240022','KABORÉ','Wend-Yam Aminata','2013-08-05','Ouagadougou','F','Gounghin, Ouagadougou','Kaboré Justine','70 00 00 22',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(23,'240023','SAWADOGO','Idrissa','2011-09-29','Kaya','M','Secteur 7, Kaya','Sawadogo Moussa','70 00 00 23',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(24,'240024','ZONGO','Grâce Noëlla','2012-01-29','Koudougou','F','Secteur 1, Koudougou','Zongo Bernadette','70 00 00 24',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(25,'240025','COMPAORÉ','Abdoul Razak','2013-07-11','Ouagadougou','M','Pissy, Ouagadougou','Compaoré Souleymane','70 00 00 25',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(26,'240026','DICKO','Oumou','2012-11-11','Djibo','F','Quartier Est, Djibo','Dicko Hamidou','70 00 00 26',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(27,'240027','OUEDRAOGO','Wend-Kuni Brice','2011-03-13','Ouagadougou','M','Somgandé, Ouagadougou','Ouedraogo Christophe','70 00 00 27',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(28,'240028','TRAORÉ','Rokiatou','2013-06-13','Bobo-Dioulasso','F','Belleville, Bobo-Dioulasso','Traoré Alassane','70 00 00 28',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(29,'240029','NIKIEMA','Yacouba','2012-12-22','Ouahigouya','M','Quartier secteur 8, Ouahigouya','Nikiema Boureima','70 00 00 29',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(30,'240030','LOMPO','Grâce Mireille','2011-02-22','Fada N’Gourma','F','Quartier Kourma, Fada N’Gourma','Lompo Salif','70 00 00 30',NULL,'Actif','2026-01-29 22:25:51',10,NULL,NULL,NULL,NULL),(31,'001','Yaméogo','Ousmane','2014-03-08','Ouagadougou','M','Nagrin-Gras, Ouaga','Halima Yaméogo','70 45 12 34',NULL,'Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,NULL),(32,'002','Kaboré','Nafissatou','2013-06-19','Bobo-Dioulasso','F','Dassasgo, Bobo','Étienne Kaboré','76 78 90 12',NULL,'Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,NULL),(33,'003','Béré','Hamidou','2014-09-25','Koudougou','M','Baskouré, Koudougou','Salamatou Béré','72 34 56 78',NULL,'Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,NULL),(34,'004','Lompo','Espérance','2013-12-12','Ouahigouya','F','Dologou, Ouahigouya','Théophile Lompo','78 90 12 34','','Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,1),(35,'005','Dao','Kader','2014-07-04','Banfora','M','Sinendé, Banfora','Rose Dao','70 67 89 01',NULL,'Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,NULL),(36,'006','Millogo','Assiatou','2013-11-17','Dédougou','F','Toroghin, Dédougou','Sidi Millogo','76 23 45 67',NULL,'Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,NULL),(37,'007','Tarnagda','Ibrahim','2014-01-29','Fada N\'gourma','M','Kéré, Fada','Fanta Tarnagda','72 56 78 90',NULL,'Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,NULL),(38,'008','Guiro','Blandine','2014-04-21','Tenkodogo','F','Partiaga, Tenkodogo','Alassane Guiro','78 01 23 45',NULL,'Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,NULL),(39,'009','Somé','Youssouf','2013-08-13','Manga','M','Pabre, Manga','Grace Somé','70 89 01 23',NULL,'Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,NULL),(40,'010','Pabre','Solange','2014-10-06','Kombissiri','F','Béo, Kombissiri','Urbain Pabre','76 45 67 89',NULL,'Actif','2026-01-29 22:26:14',11,NULL,NULL,NULL,NULL),(41,'240031','KAFANDO','Dieudonné','2013-01-06','Ouagadougou','M','Cissin, Ouagadougou','Kafando Norbert','70 00 00 31','','','2026-01-29 22:26:42',12,NULL,'','',2),(42,'240032','ZIDA','Prisca Wend-Pouiré','2012-05-06','Koudougou','F','Secteur 9, Koudougou','Zida Albertine','70 00 00 32',NULL,'Actif','2026-01-29 22:26:42',12,NULL,NULL,NULL,NULL),(43,'240033','SAWADOGO','Yacouba','2011-08-18','Kaya','M','Secteur 5, Kaya','Sawadogo Hassane','70 00 00 33',NULL,'Actif','2026-01-29 22:26:42',12,NULL,NULL,NULL,NULL),(44,'240034','OUEDRAOGO','Alima','2013-10-18','Ouagadougou','F','Paglayiri, Ouagadougou','Ouedraogo Safiata','70 00 00 34',NULL,'Actif','2026-01-29 22:26:42',12,NULL,NULL,NULL,NULL),(45,'240035','SANOU','Moussa','2012-09-02','Bobo-Dioulasso','M','Tounouma, Bobo-Dioulasso','Sanou Ibrahim','70 00 00 35',NULL,'Actif','2026-01-29 22:26:42',12,NULL,NULL,NULL,NULL),(46,'240036','COULIBALY','Kadidia','2011-02-02','Banfora','F','Quartier Koko, Banfora','Coulibaly Fatoumata','70 00 00 36',NULL,'Actif','2026-01-29 22:26:42',13,NULL,NULL,NULL,NULL),(47,'240037','ZONGO','Abdallah','2013-04-27','Ouagadougou','M','Tanghin, Ouagadougou','Zongo Moussa','70 00 00 37',NULL,'Actif','2026-01-29 22:26:42',12,NULL,NULL,NULL,NULL),(48,'240038','NANA','Elise','2012-03-27','Ouahigouya','F','Quartier Yatenga, Ouahigouya','Nana Rosalie','70 00 00 38',NULL,'Actif','2026-01-29 22:26:42',12,NULL,NULL,NULL,NULL),(49,'240039','OUATTARA','Adama','2011-02-09','Bobo-Dioulasso','M','Secteur 21, Bobo-Dioulasso','Ouattara Fousséyni','70 00 00 39',NULL,'Actif','2026-01-29 22:26:42',12,NULL,NULL,NULL,NULL),(50,'240040','ILBOUDO','Clarisse','2013-09-09','Ouagadougou','F','Dassasgho, Ouagadougou','Ilboudo Blandine','70 00 00 40',NULL,'Actif','2026-01-29 22:26:42',13,NULL,NULL,NULL,NULL),(51,'CM2-001','Compaoré','Adama','2014-04-15','Ouagadougou','M','Secteur 4, rue 1.95, Ouaga','Fatimata Compaoré','70 12 34 56',NULL,'Diplômé','2026-01-29 22:27:07',6,12.35,NULL,NULL,NULL),(52,'CM2-002','Ouédraogo','Aïcha','2013-07-22','Bobo-Dioulasso','F','Quartier Dassasgho, Bobo','Moussa Ouédraogo','76 45 67 89',NULL,'','2026-01-29 22:27:07',6,NULL,NULL,NULL,NULL),(53,'CM2-003','Traoré','Issa','2014-11-09','Koudougou','M','Avenue de la Paix, Koudougou','Mariam Traoré','72 98 76 54',NULL,'','2026-01-29 22:27:07',6,NULL,NULL,NULL,NULL),(54,'CM2-004','Kabré','Fatou','2014-02-03','Ouahigouya','F','Quartier Centre, Ouahigouya','Yacouba Kabré','78 23 45 67',NULL,'','2026-01-29 22:27:07',6,NULL,NULL,NULL,NULL),(55,'CM2-005','Sanou','Blaise','2013-09-18','Banfora','M','Route de Bobo, Banfora','Elisabeth Sanou','70 56 78 90',NULL,'','2026-01-29 22:27:07',6,NULL,NULL,NULL,NULL),(56,'CM2-006','Zongo','Rahinatou','2014-12-27','Dédougou','F','Secteur 2, Dédougou','Abdoulaye Zongo','76 12 34 56','','','2026-01-29 22:27:07',6,NULL,NULL,NULL,1),(57,'CM2-007','Nébié','Souleymane','2014-05-11','Fada N\'gourma','M','Quartier Balongo, Fada','Awa Nébié','72 89 01 23',NULL,'','2026-01-29 22:27:07',6,NULL,NULL,NULL,NULL),(58,'CM2-008','Sawadogo','Mariam','2014-01-30','Tenkodogo','F','Avenue principale, Tenkodogo','Idrissa Sawadogo','78 45 67 89',NULL,'','2026-01-29 22:27:07',6,NULL,NULL,NULL,NULL),(59,'CM2-009','Congo','Mamadou','2013-08-14','Manga','M','Zone rurale, Manga','Nafissatou Congo','70 98 76 54',NULL,'','2026-01-29 22:27:07',6,NULL,NULL,NULL,NULL),(60,'CM2-010','Barro','Justine','2014-10-05','Kombissiri','F','Rue du Marché, Kombissiri','Pascal Barro','76 23 45 67',NULL,'Diplômé','2026-01-29 22:27:07',6,12.24,NULL,NULL,NULL),(61,'005cm','fadil','oum','2014-06-12','kaya','F','','boukary nongpanga','67453200',NULL,'','2026-01-30 12:39:06',6,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `eleves` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `emploi_du_temps`
--

DROP TABLE IF EXISTS `emploi_du_temps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `emploi_du_temps`
--

LOCK TABLES `emploi_du_temps` WRITE;
/*!40000 ALTER TABLE `emploi_du_temps` DISABLE KEYS */;
/*!40000 ALTER TABLE `emploi_du_temps` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `enseignants`
--

DROP TABLE IF EXISTS `enseignants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `enseignants`
--

LOCK TABLES `enseignants` WRITE;
/*!40000 ALTER TABLE `enseignants` DISABLE KEYS */;
INSERT INTO `enseignants` VALUES (1,'ENSBTIE112','tiendrebeogo','boukary','76055961',NULL,NULL,'Titulaire'),(2,'ENSMSAM844','sam','MADI','71460802',NULL,NULL,'Titulaire'),(3,'ENSMZER479','zerbo','mariam','70124578',NULL,'','Titulaire'),(4,'ENS7KAF167','kafando',' ali','72 10 00 32',NULL,'','Titulaire'),(5,'ENSBGO995','go','bah','60004578',NULL,'','Titulaire'),(6,'ENSRDIA843','Diallo','rabi','55550012',NULL,NULL,'Titulaire');
/*!40000 ALTER TABLE `enseignants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `evenements`
--

DROP TABLE IF EXISTS `evenements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `evenements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `type` enum('Réunion','Examen','Activité','Autre') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Autre',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evenements`
--

LOCK TABLES `evenements` WRITE;
/*!40000 ALTER TABLE `evenements` DISABLE KEYS */;
/*!40000 ALTER TABLE `evenements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finance_categories`
--

DROP TABLE IF EXISTS `finance_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `montant_standard` decimal(10,0) DEFAULT '0',
  `type` enum('Obligatoire','Optionnel') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Optionnel',
  `stock_actuel` int DEFAULT NULL,
  `annee_scolaires_id` int NOT NULL,
  `is_stockable` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `annee_scolaires_id` (`annee_scolaires_id`),
  CONSTRAINT `finance_categories_ibfk_1` FOREIGN KEY (`annee_scolaires_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finance_categories`
--

LOCK TABLES `finance_categories` WRITE;
/*!40000 ALTER TABLE `finance_categories` DISABLE KEYS */;
INSERT INTO `finance_categories` VALUES (1,'Cotisation CE',1000,'Optionnel',NULL,1,0),(2,'RECETTE',0,'Optionnel',NULL,1,0),(3,'DON FINANCIER',0,'Optionnel',NULL,1,0),(4,'Cotisation CE',1000,'Optionnel',NULL,2,0);
/*!40000 ALTER TABLE `finance_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finance_depenses`
--

DROP TABLE IF EXISTS `finance_depenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finance_depenses`
--

LOCK TABLES `finance_depenses` WRITE;
/*!40000 ALTER TABLE `finance_depenses` DISABLE KEYS */;
INSERT INTO `finance_depenses` VALUES (1,'achat de craie',32000,'2026-01-31','Fonctionnement',1,1,'2026-01-31 13:24:36'),(2,'renovation du beton classe de cm2',26000,'2026-01-31','Materiel',1,1,'2026-01-31 14:06:39');
/*!40000 ALTER TABLE `finance_depenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finance_paiements`
--

DROP TABLE IF EXISTS `finance_paiements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finance_paiements`
--

LOCK TABLES `finance_paiements` WRITE;
/*!40000 ALTER TABLE `finance_paiements` DISABLE KEYS */;
INSERT INTO `finance_paiements` VALUES (1,NULL,NULL,NULL,0,'2026-01-31',1,'Espece',NULL,NULL),(2,NULL,NULL,NULL,0,'2026-01-31',1,'Espece',NULL,NULL),(3,51,NULL,1,1000,'2026-01-31',1,'Espece',NULL,NULL),(4,NULL,'BOUKARY T',2,500000,'2026-01-31',1,'Autre_Revenu',NULL,'Vente Moutons'),(5,60,NULL,1,1000,'2026-01-31',4,'Espece',NULL,NULL),(6,NULL,'BOUKARY T',3,15000,'2026-01-31',1,'Don_Financier',NULL,'COURS PARTICULIER CEP'),(7,59,NULL,1,1000,'2026-02-01',4,'Espece',NULL,NULL),(8,61,NULL,1,1000,'2026-02-01',4,'Espece',NULL,NULL),(9,54,NULL,1,0,'2026-02-02',1,'Exoneration','',NULL),(10,57,NULL,1,0,'2026-02-02',1,'Exoneration','',NULL);
/*!40000 ALTER TABLE `finance_paiements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historique_backups`
--

DROP TABLE IF EXISTS `historique_backups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historique_backups` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type_backup` enum('Manuel','Automatique') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Manuel',
  `nom_fichier` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taille_fichier` bigint DEFAULT NULL,
  `chemin_fichier` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('Succès','Erreur') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Succès',
  `message_erreur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `utilisateur_id` int DEFAULT NULL,
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `utilisateur_id` (`utilisateur_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historique_backups`
--

LOCK TABLES `historique_backups` WRITE;
/*!40000 ALTER TABLE `historique_backups` DISABLE KEYS */;
INSERT INTO `historique_backups` VALUES (1,'Automatique','backup_auto_gesco_eco_2026-01-21_21-42-09.sql',26296,'C:\\wamp64\\www\\1gesco/backups/backup_auto_gesco_eco_2026-01-21_21-42-09.sql','Succès',NULL,NULL,'2026-01-21 21:42:10');
/*!40000 ALTER TABLE `historique_backups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inscriptions`
--

DROP TABLE IF EXISTS `inscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=112 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inscriptions`
--

LOCK TABLES `inscriptions` WRITE;
/*!40000 ALTER TABLE `inscriptions` DISABLE KEYS */;
INSERT INTO `inscriptions` VALUES (1,1,1,1,'2026-01-29 22:25:10'),(2,2,1,1,'2026-01-29 22:25:10'),(3,3,1,1,'2026-01-29 22:25:10'),(4,4,1,1,'2026-01-29 22:25:10'),(5,5,1,1,'2026-01-29 22:25:10'),(6,6,1,1,'2026-01-29 22:25:10'),(7,7,1,1,'2026-01-29 22:25:10'),(8,8,1,1,'2026-01-29 22:25:10'),(9,9,1,1,'2026-01-29 22:25:10'),(10,10,1,1,'2026-01-29 22:25:10'),(11,11,2,1,'2026-01-29 22:25:31'),(12,12,2,1,'2026-01-29 22:25:31'),(13,13,2,1,'2026-01-29 22:25:31'),(14,14,2,1,'2026-01-29 22:25:31'),(15,15,2,1,'2026-01-29 22:25:31'),(16,16,2,1,'2026-01-29 22:25:31'),(17,17,2,1,'2026-01-29 22:25:31'),(18,18,2,1,'2026-01-29 22:25:31'),(19,19,2,1,'2026-01-29 22:25:31'),(20,20,2,1,'2026-01-29 22:25:31'),(21,21,3,1,'2026-01-29 22:25:51'),(22,22,3,1,'2026-01-29 22:25:51'),(23,23,3,1,'2026-01-29 22:25:51'),(24,24,3,1,'2026-01-29 22:25:51'),(25,25,3,1,'2026-01-29 22:25:51'),(26,26,3,1,'2026-01-29 22:25:51'),(27,27,3,1,'2026-01-29 22:25:51'),(28,28,3,1,'2026-01-29 22:25:51'),(29,29,3,1,'2026-01-29 22:25:51'),(30,30,3,1,'2026-01-29 22:25:51'),(31,31,4,1,'2026-01-29 22:26:14'),(32,32,4,1,'2026-01-29 22:26:14'),(33,33,4,1,'2026-01-29 22:26:14'),(34,34,4,1,'2026-01-29 22:26:14'),(35,35,4,1,'2026-01-29 22:26:14'),(36,36,4,1,'2026-01-29 22:26:14'),(37,37,4,1,'2026-01-29 22:26:14'),(38,38,4,1,'2026-01-29 22:26:14'),(39,39,4,1,'2026-01-29 22:26:14'),(40,40,4,1,'2026-01-29 22:26:14'),(41,41,5,1,'2026-01-29 22:26:42'),(42,42,5,1,'2026-01-29 22:26:42'),(43,43,5,1,'2026-01-29 22:26:42'),(44,44,5,1,'2026-01-29 22:26:42'),(45,45,5,1,'2026-01-29 22:26:42'),(46,46,5,1,'2026-01-29 22:26:42'),(47,47,5,1,'2026-01-29 22:26:42'),(48,48,5,1,'2026-01-29 22:26:42'),(49,49,5,1,'2026-01-29 22:26:42'),(50,50,5,1,'2026-01-29 22:26:42'),(51,51,6,1,'2026-01-29 22:27:07'),(52,52,6,1,'2026-01-29 22:27:07'),(53,53,6,1,'2026-01-29 22:27:07'),(54,54,6,1,'2026-01-29 22:27:07'),(55,55,6,1,'2026-01-29 22:27:07'),(56,56,6,1,'2026-01-29 22:27:07'),(57,57,6,1,'2026-01-29 22:27:07'),(58,58,6,1,'2026-01-29 22:27:07'),(59,59,6,1,'2026-01-29 22:27:07'),(60,60,6,1,'2026-01-29 22:27:07'),(61,61,6,1,'2026-01-30 12:39:06'),(62,49,12,2,'2026-02-03 12:25:41'),(63,48,12,2,'2026-02-03 12:25:41'),(64,47,12,2,'2026-02-03 12:25:41'),(65,46,13,2,'2026-02-03 12:25:41'),(66,45,12,2,'2026-02-03 12:25:41'),(67,50,13,2,'2026-02-03 12:25:41'),(68,43,12,2,'2026-02-03 12:25:41'),(69,42,12,2,'2026-02-03 12:25:41'),(70,41,12,2,'2026-02-03 12:25:41'),(71,44,12,2,'2026-02-03 12:25:41'),(72,38,11,2,'2026-02-03 12:25:41'),(73,40,11,2,'2026-02-03 12:25:41'),(74,39,11,2,'2026-02-03 12:25:41'),(75,37,11,2,'2026-02-03 12:25:41'),(76,36,11,2,'2026-02-03 12:25:41'),(77,35,11,2,'2026-02-03 12:25:41'),(78,34,11,2,'2026-02-03 12:25:41'),(79,33,11,2,'2026-02-03 12:25:41'),(80,31,11,2,'2026-02-03 12:25:41'),(81,32,11,2,'2026-02-03 12:25:41'),(82,21,10,2,'2026-02-03 12:25:41'),(83,22,10,2,'2026-02-03 12:25:41'),(84,23,10,2,'2026-02-03 12:25:41'),(85,24,10,2,'2026-02-03 12:25:41'),(86,25,10,2,'2026-02-03 12:25:41'),(87,26,10,2,'2026-02-03 12:25:41'),(88,27,10,2,'2026-02-03 12:25:41'),(89,28,10,2,'2026-02-03 12:25:41'),(90,29,10,2,'2026-02-03 12:25:41'),(91,30,10,2,'2026-02-03 12:25:41'),(92,19,9,2,'2026-02-03 12:25:41'),(93,20,9,2,'2026-02-03 12:25:41'),(94,18,9,2,'2026-02-03 12:25:41'),(95,17,9,2,'2026-02-03 12:25:41'),(96,16,9,2,'2026-02-03 12:25:41'),(97,15,9,2,'2026-02-03 12:25:41'),(98,14,9,2,'2026-02-03 12:25:41'),(99,12,9,2,'2026-02-03 12:25:41'),(100,11,9,2,'2026-02-03 12:25:41'),(101,13,9,2,'2026-02-03 12:25:41'),(102,7,8,2,'2026-02-03 12:25:41'),(103,10,8,2,'2026-02-03 12:25:41'),(104,9,8,2,'2026-02-03 12:25:41'),(105,8,8,2,'2026-02-03 12:25:41'),(106,1,8,2,'2026-02-03 12:25:41'),(107,6,8,2,'2026-02-03 12:25:41'),(108,5,8,2,'2026-02-03 12:25:41'),(109,4,8,2,'2026-02-03 12:25:41'),(110,3,8,2,'2026-02-03 12:25:41'),(111,2,8,2,'2026-02-03 12:25:41');
/*!40000 ALTER TABLE `inscriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `maintenance_backups`
--

DROP TABLE IF EXISTS `maintenance_backups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `maintenance_backups` (
  `id` int NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `file_size` bigint DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `backup_type` enum('manual','automatic','pre_reset') DEFAULT 'manual',
  `description` text,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `maintenance_backups_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `maintenance_backups`
--

LOCK TABLES `maintenance_backups` WRITE;
/*!40000 ALTER TABLE `maintenance_backups` DISABLE KEYS */;
/*!40000 ALTER TABLE `maintenance_backups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `matieres`
--

DROP TABLE IF EXISTS `matieres`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `matieres` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `coefficient` decimal(4,2) NOT NULL DEFAULT '1.00',
  `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sur_combien` decimal(4,2) NOT NULL DEFAULT '10.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_matiere_niveau` (`libelle`,`niveau`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `matieres`
--

LOCK TABLES `matieres` WRITE;
/*!40000 ALTER TABLE `matieres` DISABLE KEYS */;
INSERT INTO `matieres` VALUES (1,'Rédaction',1.00,'CM2',10.00),(2,'Dictée',1.00,'CM2',10.00),(3,'Étude de Texte',1.00,'CM2',20.00),(4,'Présentation',1.00,'CM2',10.00),(5,'Opérations',1.00,'CM2',20.00),(6,'Problème',1.00,'CM2',20.00),(7,'Histoire-Géographie',1.00,'CM2',20.00),(8,'Sciences',1.00,'CM2',20.00),(9,'Dessin',1.00,'CM2',10.00),(10,'Récitation/Chant',1.00,'CM2',10.00),(11,'Lecture',1.00,'CM2',10.00),(12,'Épreuve Physique',1.00,'CM2',10.00),(13,'dessin',1.00,'CM1',10.00),(14,'operations',1.00,'CM1',20.00),(15,'probleme',1.00,'CM1',20.00),(16,'etude de texte',1.00,'CM1',20.00),(17,'sciences',1.00,'CM1',20.00),(18,'lecture',1.00,'CM1',10.00),(19,'redaction',1.00,'CM1',10.00),(20,'dictee',1.00,'CM1',10.00),(21,'histoire-geo',1.00,'CM1',20.00),(22,'recitation',1.00,'CM1',10.00);
/*!40000 ALTER TABLE `matieres` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `matieres_modeles`
--

DROP TABLE IF EXISTS `matieres_modeles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `matieres_modeles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `modeles_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Données JSON des matières du modèle',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `date_creation` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_modification` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `niveau` (`niveau`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Modèles personnalisés de matières par niveau';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `matieres_modeles`
--

LOCK TABLES `matieres_modeles` WRITE;
/*!40000 ALTER TABLE `matieres_modeles` DISABLE KEYS */;
INSERT INTO `matieres_modeles` VALUES (1,'CM1','[{\"libelle\":\"Opérations\",\"sur_combien\":20},{\"libelle\":\"étude de texte\",\"sur_combien\":20},{\"libelle\":\"Histoire-Géographie\",\"sur_combien\":20},{\"libelle\":\"Sciences de la Vie et de la Terre\",\"sur_combien\":20},{\"libelle\":\"Sciences Physiques\",\"sur_combien\":20},{\"libelle\":\"Anglais\",\"sur_combien\":20},{\"libelle\":\"Éducation Physique\",\"sur_combien\":10},{\"libelle\":\"Éducation Civique\",\"sur_combien\":10},{\"libelle\":\"Arts Plastiques\",\"sur_combien\":10},{\"libelle\":\"Musique\",\"sur_combien\":10}]',1,'2026-01-29 22:33:00','2026-01-29 22:33:00');
/*!40000 ALTER TABLE `matieres_modeles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migration_logs`
--

DROP TABLE IF EXISTS `migration_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migration_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `annee_source_id` int DEFAULT NULL,
  `annee_cible_id` int DEFAULT NULL,
  `admin_id` int DEFAULT NULL,
  `date_migration` datetime DEFAULT CURRENT_TIMESTAMP,
  `statut` enum('Succès','Erreur','Annulée') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `promus` int DEFAULT '0',
  `redoublants` int DEFAULT '0',
  `diplomes` int DEFAULT '0',
  `messages` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  KEY `annee_source_id` (`annee_source_id`),
  KEY `annee_cible_id` (`annee_cible_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migration_logs`
--

LOCK TABLES `migration_logs` WRITE;
/*!40000 ALTER TABLE `migration_logs` DISABLE KEYS */;
INSERT INTO `migration_logs` VALUES (1,1,2,1,'2026-01-21 11:53:43','Succès',1,1,0,'Migration réussie : 1 promus, 1 redoublants, 0 diplômés'),(2,1,2,1,'2026-01-29 19:03:25','Succès',1,50,0,'Migration réussie : 1 promus, 50 redoublants, 0 diplômés'),(3,1,2,1,'2026-02-03 12:25:41','Succès',2,48,0,'Migration réussie : 2 promus, 48 redoublants, 0 diplômés');
/*!40000 ALTER TABLE `migration_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notes`
--

DROP TABLE IF EXISTS `notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `eleve_id` int NOT NULL,
  `matiere_id` int NOT NULL,
  `annee_scolaires_id` int NOT NULL,
  `trimestre` enum('1','2','3') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_evaluation` enum('IE','Devoir','Composition','EB1','EB2','EB3','CEP') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notes`
--

LOCK TABLES `notes` WRITE;
/*!40000 ALTER TABLE `notes` DISABLE KEYS */;
INSERT INTO `notes` VALUES (1,60,9,1,'1','Composition',5.00,10.00,'2026-02-02'),(2,60,2,1,'1','Composition',3.00,10.00,'2026-02-02'),(3,60,12,1,'1','Composition',7.00,10.00,'2026-02-02'),(4,60,3,1,'1','Composition',9.00,20.00,'2026-02-02'),(5,60,7,1,'1','Composition',10.00,20.00,'2026-02-02'),(6,60,11,1,'1','Composition',5.00,10.00,'2026-02-02'),(7,60,5,1,'1','Composition',9.00,20.00,'2026-02-02'),(8,60,4,1,'1','Composition',8.00,10.00,'2026-02-02'),(9,60,6,1,'1','Composition',10.00,20.00,'2026-02-02'),(10,60,10,1,'1','Composition',8.00,10.00,'2026-02-02'),(11,60,1,1,'1','Composition',6.00,10.00,'2026-02-02'),(12,60,8,1,'1','Composition',10.00,20.00,'2026-02-02'),(13,51,9,1,'1','Composition',8.00,10.00,'2026-02-02'),(14,51,2,1,'1','Composition',2.00,10.00,'2026-02-02'),(15,51,12,1,'1','Composition',7.00,10.00,'2026-02-02'),(16,51,3,1,'1','Composition',10.00,20.00,'2026-02-02'),(17,51,7,1,'1','Composition',9.00,20.00,'2026-02-02'),(18,51,11,1,'1','Composition',6.00,10.00,'2026-02-02'),(19,51,5,1,'1','Composition',9.00,20.00,'2026-02-02'),(20,51,4,1,'1','Composition',8.00,10.00,'2026-02-02'),(21,51,6,1,'1','Composition',10.00,20.00,'2026-02-02'),(22,51,10,1,'1','Composition',8.00,10.00,'2026-02-02'),(23,51,1,1,'1','Composition',7.00,10.00,'2026-02-02'),(24,51,8,1,'1','Composition',11.00,20.00,'2026-02-02'),(25,46,13,1,'1','Composition',8.00,10.00,'2026-02-03'),(26,46,20,1,'1','Composition',3.00,10.00,'2026-02-03'),(27,46,16,1,'1','Composition',10.00,20.00,'2026-02-03'),(28,46,21,1,'1','Composition',12.00,20.00,'2026-02-03'),(29,46,18,1,'1','Composition',6.00,10.00,'2026-02-03'),(30,46,14,1,'1','Composition',10.00,20.00,'2026-02-03'),(31,46,15,1,'1','Composition',11.00,20.00,'2026-02-03'),(32,46,22,1,'1','Composition',8.00,10.00,'2026-02-03'),(33,46,19,1,'1','Composition',7.00,10.00,'2026-02-03'),(34,46,17,1,'1','Composition',11.00,20.00,'2026-02-03'),(35,50,13,1,'1','Composition',8.00,10.00,'2026-02-03'),(36,50,20,1,'1','Composition',0.00,10.00,'2026-02-03'),(37,50,16,1,'1','Composition',10.00,20.00,'2026-02-03'),(38,50,21,1,'1','Composition',9.00,20.00,'2026-02-03'),(39,50,18,1,'1','Composition',7.00,10.00,'2026-02-03'),(40,50,14,1,'1','Composition',11.00,20.00,'2026-02-03'),(41,50,15,1,'1','Composition',10.00,20.00,'2026-02-03'),(42,50,22,1,'1','Composition',8.00,10.00,'2026-02-03'),(43,50,19,1,'1','Composition',6.00,10.00,'2026-02-03'),(44,50,17,1,'1','Composition',11.00,20.00,'2026-02-03'),(45,41,13,1,'1','Composition',8.00,10.00,'2026-02-03'),(46,41,20,1,'1','Composition',1.00,10.00,'2026-02-03'),(47,41,16,1,'1','Composition',8.00,20.00,'2026-02-03'),(48,41,21,1,'1','Composition',9.00,20.00,'2026-02-03'),(49,41,18,1,'1','Composition',4.00,10.00,'2026-02-03'),(50,41,14,1,'1','Composition',10.00,20.00,'2026-02-03'),(51,41,15,1,'1','Composition',8.00,20.00,'2026-02-03'),(52,41,22,1,'1','Composition',8.00,10.00,'2026-02-03'),(53,41,19,1,'1','Composition',6.00,10.00,'2026-02-03'),(54,41,17,1,'1','Composition',9.00,20.00,'2026-02-03'),(55,60,9,1,'3','CEP',8.00,10.00,'2026-02-03'),(56,60,2,1,'3','CEP',4.00,10.00,'2026-02-03'),(57,60,12,1,'3','CEP',8.00,10.00,'2026-02-03'),(58,60,3,1,'3','CEP',10.00,20.00,'2026-02-03'),(59,60,7,1,'3','CEP',12.00,20.00,'2026-02-03'),(60,60,11,1,'3','CEP',7.00,10.00,'2026-02-03'),(61,60,5,1,'3','CEP',10.00,20.00,'2026-02-03'),(62,60,4,1,'3','CEP',10.00,10.00,'2026-02-03'),(63,60,6,1,'3','CEP',9.00,20.00,'2026-02-03'),(64,60,10,1,'3','CEP',8.00,10.00,'2026-02-03'),(65,60,1,1,'3','CEP',7.00,10.00,'2026-02-03'),(66,60,8,1,'3','CEP',11.00,20.00,'2026-02-03'),(67,51,9,1,'3','CEP',7.00,10.00,'2026-02-03'),(68,51,2,1,'3','CEP',0.00,10.00,'2026-02-03'),(69,51,12,1,'3','CEP',8.00,10.00,'2026-02-03'),(70,51,3,1,'3','CEP',12.00,20.00,'2026-02-03'),(71,51,7,1,'3','CEP',12.00,20.00,'2026-02-03'),(72,51,11,1,'3','CEP',8.00,10.00,'2026-02-03'),(73,51,5,1,'3','CEP',11.00,20.00,'2026-02-03'),(74,51,4,1,'3','CEP',8.00,10.00,'2026-02-03'),(75,51,6,1,'3','CEP',10.00,20.00,'2026-02-03'),(76,51,10,1,'3','CEP',8.00,10.00,'2026-02-03'),(77,51,1,1,'3','CEP',9.00,10.00,'2026-02-03'),(78,51,8,1,'3','CEP',12.00,20.00,'2026-02-03');
/*!40000 ALTER TABLE `notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_health_logs`
--

DROP TABLE IF EXISTS `system_health_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `system_health_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `check_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `db_size_mb` decimal(10,2) DEFAULT NULL,
  `total_users` int DEFAULT NULL,
  `total_students` int DEFAULT NULL,
  `total_classes` int DEFAULT NULL,
  `disk_usage_percent` decimal(5,2) DEFAULT NULL,
  `php_memory_mb` int DEFAULT NULL,
  `status` enum('healthy','warning','critical') DEFAULT 'healthy',
  `notes` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_health_logs`
--

LOCK TABLES `system_health_logs` WRITE;
/*!40000 ALTER TABLE `system_health_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `system_health_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `utilisateurs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('Administrateur','Enseignant','Personnel','Concepteur') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_super_admin` tinyint(1) DEFAULT '0',
  `enseignant_id` int DEFAULT NULL,
  `is_blocked` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `enseignant_id` (`enseignant_id`),
  KEY `idx_super_admin` (`is_super_admin`),
  CONSTRAINT `utilisateurs_ibfk_1` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `utilisateurs`
--

LOCK TABLES `utilisateurs` WRITE;
/*!40000 ALTER TABLE `utilisateurs` DISABLE KEYS */;
INSERT INTO `utilisateurs` VALUES (1,'admin','$2y$10$N1vM1TDQzBrpKN2f5rEyOuoC/WbXWvpkOKiYNMmw31d996XgMQc8.','Administrateur',1,NULL,0),(2,'tiendrebeogo.boukary','$2y$10$5qMRp7a9ThhZpQM3GnIjm.zckRRp.uJShtsWJdG7sNURKnd9DKeqS','Enseignant',0,1,0),(3,'sam.madi','$2y$10$NFSKrwbWNcnVb6hPlYStceHVd671Klbmk1SW9wl7cNpG6XMMeKn.O','Enseignant',0,2,0),(4,'zerbo','$2y$10$XPn2hvegNV8UYtCh2OJk6..hXbV66q63dQkXx11IC83koyqrjASIS','Enseignant',0,3,0),(5,'kafando ali.72100032','$2y$10$9.0yWB.mGP2mmy7sgqAPlObsS0MQw7HSL2ZUXPFS9JkqTGO5bIZJm','Enseignant',0,4,0),(6,'go','$2y$10$o2.rlTZFXDUELPR4ZhH.PuH/ncVDVr9r.IAtu2dn88sB6vyW8PbGK','Enseignant',0,5,0),(7,'diallo.rabi','$2y$10$/FfpeJ.BbFT7UWYh3nsKzOovHZTN6Lx4rv6PDs92ksSQBT3GPq9HG','Enseignant',0,6,0),(8,'directrice','$2y$10$Yf6aJO6baTeVmDMqVsH3hOxvX4TmIzr6ErpkAocrNkd96oH3QB2aW','Administrateur',0,NULL,0);
/*!40000 ALTER TABLE `utilisateurs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-02-03 14:53:06

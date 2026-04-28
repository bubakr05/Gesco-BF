-- GESCO-BF Database Backup
-- Date: 2026-02-19 13:40:08
-- Database: 3gesco_eco

SET FOREIGN_KEY_CHECKS=0;

-- Structure for table `annees_scolaires`
DROP TABLE IF EXISTS `annees_scolaires`;
CREATE TABLE `annees_scolaires` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '0',
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_annees_ecole_libelle` (`ecole_id`,`libelle`),
  KEY `idx_annees_ecole` (`ecole_id`),
  CONSTRAINT `fk_annees_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `annees_scolaires`
INSERT INTO `annees_scolaires` (`id`, `libelle`, `date_debut`, `date_fin`, `active`, `ecole_id`) VALUES ('1', '2025-2026', '2025-10-01', '2026-07-15', '1', '1');
INSERT INTO `annees_scolaires` (`id`, `libelle`, `date_debut`, `date_fin`, `active`, `ecole_id`) VALUES ('5', '2025-2026', '2025-10-20', '2026-07-20', '1', '5');
INSERT INTO `annees_scolaires` (`id`, `libelle`, `date_debut`, `date_fin`, `active`, `ecole_id`) VALUES ('6', '2025-2026', '2025-10-10', '2026-07-14', '1', '7');
INSERT INTO `annees_scolaires` (`id`, `libelle`, `date_debut`, `date_fin`, `active`, `ecole_id`) VALUES ('7', '2025-2026', '2025-10-12', '2026-07-17', '1', '8');
INSERT INTO `annees_scolaires` (`id`, `libelle`, `date_debut`, `date_fin`, `active`, `ecole_id`) VALUES ('8', '2025-2026', '2026-10-12', '2026-07-14', '1', '9');
INSERT INTO `annees_scolaires` (`id`, `libelle`, `date_debut`, `date_fin`, `active`, `ecole_id`) VALUES ('9', '2025-2026', '2025-10-01', '2026-07-15', '1', '10');
INSERT INTO `annees_scolaires` (`id`, `libelle`, `date_debut`, `date_fin`, `active`, `ecole_id`) VALUES ('10', '2025-2026', '2025-10-01', '2026-07-15', '1', '11');

-- Structure for table `app_modules`
DROP TABLE IF EXISTS `app_modules`;
CREATE TABLE `app_modules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `module_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `module_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `icon` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `route` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enabled_for_admin` tinyint(1) DEFAULT '1',
  `display_order` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `module_code` (`module_code`)
) ENGINE=MyISAM AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `app_modules`
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('1', 'students', 'Gestion Élèves', 'Inscription et gestion des élèves', 'fa-user-graduate', 'eleves.php', 'core', '1', '1', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('2', 'classes', 'Gestion Classes', 'Création et gestion des classes', 'fa-chalkboard', 'classes.php', 'core', '1', '2', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('3', 'teachers', 'Gestion Enseignants', 'Gestion des enseignants', 'fa-chalkboard-teacher', 'enseignants.php', 'core', '1', '3', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('4', 'subjects', 'Matières', 'Gestion des matières', 'fa-book', 'matieres.php', 'academic', '1', '4', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('5', 'notes', 'Saisie Notes', 'Saisie et gestion des notes', 'fa-edit', 'saisie_notes.php', 'academic', '1', '5', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('6', 'bulletins', 'Bulletins', 'Génération des bulletins', 'fa-file-alt', 'bulletins.php', 'academic', '1', '6', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('7', 'finance', 'Finances', 'Gestion financière', 'fa-coins', 'finance.php', 'finance', '1', '7', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('8', 'planning', 'Planning', 'Emploi du temps', 'fa-calendar-day', 'planning.php', 'tools', '1', '8', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('9', 'analytics', 'Analytique', 'Statistiques et analyses', 'fa-chart-pie', 'analytique.php', 'reports', '1', '9', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('10', 'cep', 'Examen CEP', 'Gestion examen CEP', 'fa-award', 'cep.php', 'academic', '1', '10', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('11', 'promotion', 'Passage Année', 'Promotion automatique', 'fa-rocket', 'promotion.php', 'admin', '1', '11', '2026-01-30 14:45:23');
INSERT INTO `app_modules` (`id`, `module_code`, `module_name`, `description`, `icon`, `route`, `category`, `enabled_for_admin`, `display_order`, `created_at`) VALUES ('12', 'settings', 'Paramètres', 'Configuration école', 'fa-school', 'ecole.php', 'admin', '1', '12', '2026-01-30 14:45:23');

-- Structure for table `audit_logs`
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=367 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `audit_logs`
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('1', '8', 'RUN_INTEGRITY_CHECK', NULL, NULL, '::1', '2026-01-26 22:19:57');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('2', '8', 'RUN_INTEGRITY_CHECK', NULL, NULL, '::1', '2026-01-26 22:22:57');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('3', '8', 'RUN_INTEGRITY_CHECK', NULL, NULL, '::1', '2026-01-26 22:29:30');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('4', NULL, 'LOGIN_FAILURE', 'Username: directrice', NULL, '::1', '2026-01-26 22:31:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('5', '8', 'ADD_USER', 'directrice', 'Role: Administrateur', '::1', '2026-01-26 22:36:17');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('6', '9', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-26 22:36:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('7', '8', 'RUN_INTEGRITY_CHECK', NULL, NULL, '::1', '2026-01-26 22:37:13');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('8', '8', 'UPDATE_SYSTEM_CONFIG', NULL, NULL, '::1', '2026-01-26 22:39:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('9', '8', 'UPDATE_SYSTEM_CONFIG', NULL, NULL, '::1', '2026-01-26 22:39:31');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('10', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-26 22:39:54');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('11', '8', 'RUN_PYTHON_SCANNER', 'Analyse du poids des fichiers www/', 'Erreur code: 1 - ou externe, un programme ex', '::1', '2026-01-27 12:35:59');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('12', '8', 'RUN_PYTHON_SCANNER', 'Analyse du poids des fichiers www/', 'Erreur code: 1 - ou externe, un programme ex', '::1', '2026-01-27 12:36:23');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('13', '8', 'RUN_PYTHON_SCANNER', 'Analyse du poids des fichiers www/', 'Erreur code: 1 - ou externe, un programme ex', '::1', '2026-01-27 12:37:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('14', '8', 'RUN_PYTHON_SCANNER', 'Analyse du poids des fichiers www/', 'Erreur code: 1 - \'python\' n\'est pas reconnu en tant que commande interne | ou externe, un programme ex', '::1', '2026-01-27 12:46:22');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('15', '8', 'RUN_PYTHON_SCANNER', 'Analyse du poids des fichiers www/', 'Erreur code: 1 - \'python\' n\'est pas reconnu en tant que commande interne | ou externe, un programme ex', '::1', '2026-01-27 12:46:34');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('16', '8', 'RUN_PYTHON_SCANNER', 'Analyse du poids des fichiers www/', 'Erreur code: 1 - \'python\' n\'est pas reconnu en tant que commande interne | ou externe, un programme ex', '::1', '2026-01-27 12:46:52');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('17', '8', 'RUN_PYTHON_SCANNER', 'Analyse du poids des fichiers www/', 'Succès - Rapport PDF généré', '::1', '2026-01-27 12:51:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('18', '8', 'RUN_INTEGRITY_CHECK', NULL, NULL, '::1', '2026-01-27 13:59:33');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('19', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-27 14:00:09');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('20', '1', 'QUICK_ADD_STUDENT', 'boukary SAM', 'Classe ID: 3', '::1', '2026-01-27 14:06:18');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('21', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-29 11:45:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('22', '1', 'UPDATE_STUDENT', 'Rahinatou Zongo', 'ID: 56', '::1', '2026-01-29 22:28:14');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('23', '1', 'UPDATE_STUDENT', 'Espérance Lompo', 'ID: 34', '::1', '2026-01-29 22:28:30');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('24', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 09:33:44');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('25', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 09:37:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('26', '1', 'ADD_STUDENT', 'oum fadil', 'ID: 61', '::1', '2026-01-30 12:39:06');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('27', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 13:51:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('28', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 13:53:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('29', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 14:00:12');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('30', NULL, 'LOGIN_FAILURE', 'Username: admin', NULL, '::1', '2026-01-30 14:05:19');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('31', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 14:05:36');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('32', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 14:18:53');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('33', '1', 'SUPER_ADMIN_CLEAR_CACHE', NULL, '[\"PHP OPcache\",\"Session files (3)\"]', '::1', '2026-01-30 14:19:20');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('34', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 14:19:31');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('35', '1', 'SUPER_ADMIN_OPTIMIZE_DB', NULL, '23 tables optimisées', '::1', '2026-01-30 14:30:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('36', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 14:50:04');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('37', '1', 'CREATE_USER', 'Created School Admin: directrice', NULL, '::1', '2026-01-30 15:14:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('38', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 15:15:33');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('39', '8', 'UPDATE_TEACHER', 'go bah', NULL, '::1', '2026-01-30 15:20:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('40', '6', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 15:20:37');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('41', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 15:22:49');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('42', '6', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 15:23:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('43', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 15:24:22');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('44', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 15:29:20');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('45', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 15:52:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('46', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 16:37:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('47', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:37:23');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('48', '6', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:38:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('49', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:38:24');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('50', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 16:39:39');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('51', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:39:57');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('52', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:45:17');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('53', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 16:45:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('54', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:46:15');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('55', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:51:14');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('56', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 16:51:40');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('57', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:51:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('58', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:58:31');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('59', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 16:59:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('60', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 16:59:30');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('61', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 19:20:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('62', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 19:21:53');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('63', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 19:22:19');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('64', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 19:23:04');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('65', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 19:24:13');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('66', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 20:03:23');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('67', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 20:40:47');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('68', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 20:41:32');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('69', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 20:42:24');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('70', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 20:42:46');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('71', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 20:43:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('72', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 20:43:52');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('73', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 20:44:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('74', NULL, 'LOGIN_FAILURE', 'Username: admin', NULL, '::1', '2026-01-30 20:44:40');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('75', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 20:44:50');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('76', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 20:55:37');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('77', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 20:56:05');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('78', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 20:57:46');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('79', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 20:58:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('80', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 20:58:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('81', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 20:59:41');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('82', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 21:00:29');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('83', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 21:01:55');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('84', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 21:02:15');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('85', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 21:02:56');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('86', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 21:12:05');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('87', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 21:12:52');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('88', '6', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 21:14:12');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('89', '1', 'UPDATE_TEACHER', 'zerbo mariam', NULL, '::1', '2026-01-30 21:15:36');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('90', '4', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 21:15:59');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('91', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 21:17:04');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('92', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-01-30 21:17:45');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('93', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 22:26:38');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('94', '4', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-30 22:29:50');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('95', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-31 09:17:24');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('96', '1', 'ADD_PAYMENT', 'Pupil ID 51', 'Amount: 1000', '::1', '2026-01-31 09:53:24');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('97', '1', 'ADD_EXPENSE', 'achat de craie', 'Amount: 32000', '::1', '2026-01-31 13:24:37');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('98', '1', 'CREATE_FINANCE_CATEGORY', 'RECETTE', NULL, '::1', '2026-01-31 13:26:12');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('99', '1', 'ADD_PAYMENT', 'Donor: BOUKARY T', 'Amount: 500000', '::1', '2026-01-31 13:27:03');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('100', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-31 14:01:55');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('101', '4', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-31 14:03:04');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('102', '4', 'ADD_PAYMENT', 'Pupil ID 60', 'Amount: 1000', '::1', '2026-01-31 14:03:27');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('103', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-01-31 14:03:49');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('104', '1', 'CREATE_FINANCE_CATEGORY', 'DON FINANCIER', NULL, '::1', '2026-01-31 14:04:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('105', '1', 'ADD_PAYMENT', 'Donor: BOUKARY T', 'Amount: 15000', '::1', '2026-01-31 14:05:57');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('106', '1', 'ADD_EXPENSE', 'renovation du beton classe de cm2', 'Amount: 26000', '::1', '2026-01-31 14:06:39');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('107', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-01 11:53:07');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('108', '4', 'LOGIN_SUCCESS', NULL, NULL, '192.168.11.107', '2026-02-01 12:19:53');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('109', '4', 'ADD_PAYMENT', 'Pupil ID 59', 'Amount: 1000', '192.168.11.107', '2026-02-01 12:21:35');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('110', '4', 'ADD_PAYMENT', 'Pupil ID 61', 'Amount: 1000', '192.168.11.107', '2026-02-01 12:21:45');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('111', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-02 11:33:35');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('112', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-02 13:49:19');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('113', '8', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-02 13:49:21');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('114', '4', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-02 14:18:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('115', '1', 'ADD_PAYMENT', 'Pupil ID 54', 'Amount: 1000', '::1', '2026-02-02 22:25:20');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('116', '1', 'ADD_PAYMENT', 'Pupil ID 57', 'Amount: 1000', '::1', '2026-02-02 22:36:03');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('117', '1', 'UPDATE_STUDENT', 'Dieudonné KAFANDO', 'ID: 41', '::1', '2026-02-03 12:33:17');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('118', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-03 13:56:49');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('119', '1', 'SUPER_ADMIN_ERROR', 'reset_app', 'Échec de la création du backup', '::1', '2026-02-03 14:17:21');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('120', '1', 'SUPER_ADMIN_ERROR', 'reset_app', 'Échec de la création du backup', '::1', '2026-02-03 14:24:56');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('121', '1', 'SUPER_ADMIN_RESET_APP', NULL, 'Backup: backup_2026-02-03_145239.sql', '::1', '2026-02-03 14:53:38');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('122', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-03 21:19:43');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('123', '1', 'ADD_TEACHER', 'nongpanga boukary', NULL, '::1', '2026-02-03 21:47:52');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('124', '1', 'ADD_TEACHER', 'SAM basile', NULL, '::1', '2026-02-03 21:48:13');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('125', '1', 'ADD_TEACHER', 'sanfo raoul', NULL, '::1', '2026-02-03 21:48:34');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('126', '1', 'ADD_TEACHER', 'KAFANDO awa', NULL, '::1', '2026-02-03 21:49:03');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('127', '1', 'ADD_TEACHER', 'kere rachel', NULL, '::1', '2026-02-03 21:49:29');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('128', '1', 'ADD_TEACHER', 'Go azi', NULL, '::1', '2026-02-03 21:49:53');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('129', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-03 22:35:18');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('130', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-04 12:15:37');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('131', '1', 'ADD_USER', 'directrice', 'Role: Administrateur', '::1', '2026-02-04 12:43:14');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('132', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-04 12:43:44');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('133', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-05 12:01:05');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('134', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-05 21:10:24');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('135', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-05 21:10:54');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('136', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-05 21:12:32');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('137', '2', 'UPDATE_TEACHER', 'Go azi', NULL, '::1', '2026-02-05 21:13:06');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('138', '3', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-05 21:13:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('139', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-05 21:17:31');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('140', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-05 21:22:31');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('141', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-05 22:12:55');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('142', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-05 22:18:50');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('143', '2', 'ADD_PAYMENT', 'Pupil ID 59', 'Amount: 1000', '::1', '2026-02-05 22:34:03');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('144', '2', 'ADD_PAYMENT', 'Pupil ID 7', 'Amount: 1000', '::1', '2026-02-05 22:34:22');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('145', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 10:05:05');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('146', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:25:38');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('147', '1', 'PARTIAL_RESET_APP', 'Sections: finances', NULL, '::1', '2026-02-06 11:27:06');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('148', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:27:29');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('149', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:28:15');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('150', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:30:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('151', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:32:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('152', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:38:39');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('153', '1', 'PARTIAL_RESET_APP', 'Sections: classes_matieres', NULL, '::1', '2026-02-06 11:39:44');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('154', '1', 'PARTIAL_RESET_APP', 'Sections: classes_matieres', NULL, '::1', '2026-02-06 11:39:55');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('155', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:40:19');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('156', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:41:53');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('157', '2', 'ADD_PAYMENT', 'Pupil ID 10', 'Amount: 1000', '::1', '2026-02-06 11:44:29');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('158', '2', 'ADD_PAYMENT', 'Pupil ID 1', 'Amount: 1000', '::1', '2026-02-06 11:44:46');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('159', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:46:16');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('160', '1', 'PARTIAL_RESET_APP', 'Sections: finances', NULL, '::1', '2026-02-06 11:47:11');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('161', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:47:31');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('162', '2', 'ADD_PAYMENT', 'Pupil ID 10', 'Amount: 1000', '::1', '2026-02-06 11:56:23');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('163', '2', 'ADD_PAYMENT', 'Pupil ID 1', 'Amount: 1000', '::1', '2026-02-06 11:56:37');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('164', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:57:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('165', '1', 'PARTIAL_RESET_APP', 'Sections: finances', NULL, '::1', '2026-02-06 11:58:18');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('166', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 11:59:07');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('167', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 12:28:13');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('168', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-02-06 12:28:45');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('169', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 12:29:05');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('170', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 12:30:57');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('171', '1', 'UPDATE_PERMISSIONS', 'Administrateur', NULL, '::1', '2026-02-06 12:31:22');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('172', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 12:31:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('173', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 12:32:25');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('174', '1', 'UPDATE_PERMISSIONS', 'Administrateur', NULL, '::1', '2026-02-06 12:32:44');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('175', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-02-06 12:35:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('176', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 12:35:25');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('177', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 12:36:18');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('178', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-02-06 12:36:54');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('179', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 12:39:43');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('180', '2', 'ADD_TEACHER', 'Bam radi', NULL, '::1', '2026-02-06 14:59:17');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('181', '2', 'ADD_TEACHER', 'Sam awa', NULL, '::1', '2026-02-06 14:59:43');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('182', '2', 'ADD_TEACHER', 'nongpanga boukary', NULL, '::1', '2026-02-06 15:00:03');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('183', '2', 'ADD_TEACHER', 'Ly fati', NULL, '::1', '2026-02-06 15:00:36');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('184', '2', 'ADD_TEACHER', 'zida ane', NULL, '::1', '2026-02-06 15:01:21');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('185', '2', 'ADD_TEACHER', 'ky mariam', NULL, '::1', '2026-02-06 15:01:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('186', '2', 'UPDATE_TEACHER', 'zida ane', NULL, '::1', '2026-02-06 15:05:16');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('187', '2', 'UPDATE_TEACHER', 'Bam radi', NULL, '::1', '2026-02-06 15:05:47');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('188', '2', 'UPDATE_TEACHER', 'Ly fati', NULL, '::1', '2026-02-06 15:06:16');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('189', '6', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 15:06:41');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('190', '6', 'BATCH_SAVE_NOTES', 'Matière ID: 21', 'Type: Composition', '::1', '2026-02-06 15:14:37');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('191', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-06 22:35:38');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('192', '2', 'ADD_PAYMENT', 'Pupil ID 21', 'Amount: 1000', '::1', '2026-02-06 22:40:53');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('193', '2', 'ADD_PAYMENT', 'Pupil ID 20', 'Amount: 1000', '::1', '2026-02-06 22:41:05');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('194', '2', 'ADD_PAYMENT', 'Pupil ID 35', 'Amount: 1000', '::1', '2026-02-06 22:41:17');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('195', '2', 'ADD_PAYMENT', 'Pupil ID 36', 'Amount: 1000', '::1', '2026-02-06 22:41:59');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('196', '2', 'ADD_PAYMENT', 'Pupil ID 37', 'Amount: 1000', '::1', '2026-02-06 22:42:17');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('197', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-07 11:27:32');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('198', '2', 'ADD_PAYMENT', 'Pupil ID 32', 'Amount: 1000', '::1', '2026-02-07 12:01:07');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('199', '2', 'CREATE_FINANCE_CATEGORY', 'CANTINE', NULL, '::1', '2026-02-07 12:05:38');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('200', '2', 'STOCK_REFILL', 'Category ID: 2', 'Quantity: 10', '::1', '2026-02-07 12:06:39');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('201', '2', 'ADD_PAYMENT', 'Pupil ID 43', 'Amount: 1000', '::1', '2026-02-07 13:43:40');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('202', '2', 'UPDATE_TEACHER', 'nongpanga boukary', NULL, '::1', '2026-02-07 13:45:21');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('203', '7', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-07 13:46:05');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('204', '7', 'ADD_PAYMENT', 'Pupil ID 48', 'Amount: 1000', '::1', '2026-02-07 13:46:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('205', '7', 'ADD_PAYMENT', 'Pupil ID 45', 'Amount: 1000', '::1', '2026-02-07 13:47:04');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('206', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.11.108', '2026-02-07 14:13:11');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('207', '2', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 14:46:34');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('208', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 14:49:46');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('209', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 14:50:30');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('210', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 14:52:15');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('211', NULL, 'LOGIN_FAILURE', 'Username: Directrice ', NULL, '192.168.137.122', '2026-02-07 14:52:46');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('212', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 14:55:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('213', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 14:55:59');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('214', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 14:56:07');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('215', '2', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 14:57:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('216', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 14:58:21');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('217', '1', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 15:34:47');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('218', '1', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.95', '2026-02-07 15:37:24');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('219', NULL, 'LOGIN_FAILURE', 'Username: Admin admin', NULL, '192.168.137.122', '2026-02-07 15:38:52');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('220', '1', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 15:40:13');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('221', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 15:40:50');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('222', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 15:43:46');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('223', '7', 'LOGIN_SUCCESS', NULL, NULL, '192.168.137.122', '2026-02-07 15:46:47');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('224', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-07 21:24:02');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('225', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-07 21:25:13');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('226', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-09 10:05:33');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('227', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-09 10:09:19');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('228', '1', 'FULL_RESET_APP', NULL, NULL, '::1', '2026-02-09 10:10:24');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('229', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-09 10:10:59');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('230', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-11 12:21:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('231', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-11 12:21:40');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('232', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-11 12:24:12');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('233', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-02-11 12:24:49');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('234', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-11 12:25:29');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('235', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-12 10:53:26');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('236', '2', 'ADD_TEACHER', 'tiendrebeogo ali', NULL, '::1', '2026-02-12 10:54:13');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('237', '2', 'UPDATE_STUDENT', 'Adama Compaoré', 'ID: 1', '::1', '2026-02-12 17:27:06');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('238', '2', 'UPDATE_STUDENT', 'Adama Compaoré', 'ID: 1', '::1', '2026-02-12 17:27:28');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('239', '2', 'UPDATE_STUDENT', 'Mamadou Congo', 'ID: 9', '::1', '2026-02-12 17:28:32');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('240', '2', 'UPDATE_STUDENT', 'Fatou Kabré', 'ID: 4', '::1', '2026-02-12 17:28:43');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('241', '2', 'UPDATE_STUDENT', 'Souleymane Nébié', 'ID: 7', '::1', '2026-02-12 17:28:53');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('242', '2', 'UPDATE_STUDENT', 'Aïcha Ouédraogo', 'ID: 2', '::1', '2026-02-12 17:29:11');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('243', '2', 'UPDATE_STUDENT', 'Blaise Sanou', 'ID: 5', '::1', '2026-02-12 17:29:22');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('244', '2', 'UPDATE_STUDENT', 'Mariam Sawadogo', 'ID: 8', '::1', '2026-02-12 17:29:33');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('245', '2', 'UPDATE_STUDENT', 'Issa Traoré', 'ID: 3', '::1', '2026-02-12 17:29:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('246', '2', 'UPDATE_STUDENT', 'Rahinatou Zongo', 'ID: 6', '::1', '2026-02-12 17:30:10');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('247', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-12 17:55:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('248', '1', 'UPDATE_MODULES_CONFIG', 'Admin Access Updated', NULL, '::1', '2026-02-12 17:56:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('249', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-12 17:57:26');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('250', '2', 'UPDATE_STUDENT', 'Adama Compaoré', 'ID: 1', '::1', '2026-02-12 18:04:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('251', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-12 21:35:15');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('252', '1', 'FULL_RESET_APP', NULL, NULL, '::1', '2026-02-12 21:36:37');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('253', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-12 21:37:27');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('254', '2', 'ADD_TEACHER', 'tiendrebeogo awa', NULL, '::1', '2026-02-12 21:41:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('255', '2', 'UPDATE_STUDENT', 'Aïcha Ouédraogo', 'ID: 2', '::1', '2026-02-12 21:50:11');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('256', '2', 'UPDATE_STUDENT', 'Blaise Sanou', 'ID: 5', '::1', '2026-02-12 21:50:31');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('257', '2', 'UPDATE_STUDENT', 'Mariam Sawadogo', 'ID: 8', '::1', '2026-02-12 21:50:45');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('258', '2', 'UPDATE_STUDENT', 'Issa Traoré', 'ID: 3', '::1', '2026-02-12 21:51:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('259', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-12 22:16:17');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('260', '1', 'FULL_RESET_APP', NULL, NULL, '::1', '2026-02-12 22:16:41');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('261', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-12 22:17:02');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('262', '2', 'ADD_TEACHER', 'tiendrebeogo ali', NULL, '::1', '2026-02-12 22:17:40');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('263', '2', 'ADD_TEACHER', 'SAM awa', NULL, '::1', '2026-02-12 22:17:55');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('264', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-13 09:33:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('265', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-13 11:18:56');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('266', '1', 'FULL_RESET_APP', NULL, NULL, '::1', '2026-02-13 11:19:22');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('267', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-13 11:19:45');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('268', '2', 'ADD_TEACHER', 'SAM ali', NULL, '::1', '2026-02-13 11:36:49');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('269', '2', 'ADD_TEACHER', 'Zongo awa', NULL, '::1', '2026-02-13 11:37:07');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('270', NULL, 'LOGIN_FAILURE', 'Username: admin', NULL, '::1', '2026-02-13 20:55:44');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('271', NULL, 'LOGIN_FAILURE', 'Username: admin', NULL, '::1', '2026-02-13 20:55:52');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('272', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-13 20:56:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('273', '1', 'FULL_RESET_APP', NULL, NULL, '::1', '2026-02-13 20:56:35');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('274', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 11:44:52');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('275', '9', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 12:15:11');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('276', '10', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 12:45:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('277', '9', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 14:51:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('278', '9', 'ADD_TEACHER', 'SAM ali', NULL, '::1', '2026-02-16 14:56:33');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('279', '9', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 16:39:09');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('280', '9', 'UPDATE_TEACHER', 'SAM ali', NULL, '::1', '2026-02-16 16:41:43');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('281', '11', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 16:42:06');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('282', '9', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 16:44:09');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('283', '11', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 17:20:07');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('284', '11', 'ADD_STUDENT', 'awa Zongo', 'ID: 21', '::1', '2026-02-16 17:21:48');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('285', '12', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 21:45:22');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('286', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 21:47:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('287', '2', 'ADD_TEACHER', 'ky Rahinatou', NULL, '::1', '2026-02-16 21:47:49');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('288', '2', 'UPDATE_TEACHER', 'ky Rahinatou', NULL, '::1', '2026-02-16 22:11:43');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('289', '13', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-16 22:12:18');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('290', '13', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 11:40:21');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('291', '13', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 17:32:20');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('292', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 17:33:36');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('293', '13', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 17:41:35');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('294', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 17:42:57');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('295', '9', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 17:45:13');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('296', '9', 'UPDATE_TEACHER', 'SAM ali', NULL, '::1', '2026-02-17 17:48:05');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('297', '11', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 17:48:35');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('298', '14', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 22:18:40');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('299', '14', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 22:19:32');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('300', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-17 22:20:45');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('301', '15', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 09:46:27');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('302', '14', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 09:48:26');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('303', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 09:48:48');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('304', '1', 'SAAS_TOGGLE_SCHOOL_STATUS', 'ÉCOLE PRIMAIRE BASSI', 'Statut=desactivee', '::1', '2026-02-18 10:41:04');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('305', '14', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 10:41:42');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('306', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 10:42:14');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('307', NULL, 'LOGIN_BLOCKED_SCHOOL_INACTIVE', 'User: BASSI', 'ecole_id=8', '::1', '2026-02-18 10:53:04');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('308', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 11:09:06');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('309', '1', 'SAAS_CREATE_SCHOOL', 'ÉCOLE PRIMAIRE EZAKA', 'code=ECOLE-C67E0236; admin=ezaka', '::1', '2026-02-18 11:11:47');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('310', '16', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 11:12:15');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('311', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 12:30:32');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('312', '1', 'SAAS_TOGGLE_SCHOOL_STATUS', 'ÉCOLE PRIMAIRE BASSI', 'Statut=activee', '::1', '2026-02-18 12:31:54');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('313', '1', 'SAAS_SAVE_SCHOOL_SETTINGS', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'Plan=Starter; status=trial', '::1', '2026-02-18 12:32:50');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('314', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 12:34:32');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('315', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 12:35:11');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('316', '1', 'SAAS_SAVE_SCHOOL_SETTINGS', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'Plan=Starter; status=trial', '::1', '2026-02-18 12:36:36');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('317', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 12:37:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('318', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 12:37:40');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('319', '1', 'SAAS_SAVE_SCHOOL_SETTINGS', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'Plan=Starter; status=trial', '::1', '2026-02-18 12:38:23');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('320', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 12:38:44');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('321', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 12:39:10');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('322', '1', 'SAAS_SCHOOL_MANAGEMENT_ERROR', 'create_school_admin', 'L\'identifiant \'Sam\' existe deja', '::1', '2026-02-18 12:41:40');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('323', NULL, 'LOGIN_FAILURE', 'Username: Sam', NULL, '::1', '2026-02-18 12:48:13');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('324', NULL, 'LOGIN_FAILURE', 'Username: Sam', NULL, '::1', '2026-02-18 12:48:22');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('325', NULL, 'LOGIN_FAILURE', 'Username: Sam', NULL, '::1', '2026-02-18 12:48:34');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('326', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 12:48:55');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('327', '1', 'SAAS_CREATE_SCHOOL_ADMIN', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'username=ras', '::1', '2026-02-18 12:50:22');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('328', '17', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 12:50:37');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('329', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:08:52');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('330', '1', 'SAAS_SAVE_SCHOOL_SETTINGS', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'Plan=Starter; status=trial', '::1', '2026-02-18 14:09:29');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('331', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:10:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('332', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:12:36');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('333', '1', 'SAAS_SAVE_SCHOOL_SETTINGS', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'Plan=Starter; status=trial', '::1', '2026-02-18 14:13:18');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('334', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:19:58');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('335', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:20:18');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('336', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:20:41');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('337', NULL, 'LOGIN_BLOCKED_SUBSCRIPTION', 'User: responsable', 'status=suspended', '::1', '2026-02-18 14:29:27');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('338', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:30:00');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('339', '1', 'SAAS_SAVE_SCHOOL_SETTINGS', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'Plan=Starter; status=suspended', '::1', '2026-02-18 14:31:03');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('340', NULL, 'LOGIN_BLOCKED_SUBSCRIPTION', 'User: responsable', 'status=suspended', '::1', '2026-02-18 14:31:17');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('341', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:31:43');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('342', '1', 'SAAS_SAVE_SCHOOL_SETTINGS', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'Plan=Starter; status=suspended', '::1', '2026-02-18 14:32:09');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('343', '1', 'SAAS_SAVE_SCHOOL_SETTINGS', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'Plan=Starter; status=trial', '::1', '2026-02-18 14:36:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('344', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:37:12');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('345', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 14:37:29');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('346', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 15:44:01');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('347', '1', 'SAAS_SAVE_SCHOOL_SETTINGS', 'ECOLE PATTE D OIE', 'Plan=Starter; status=trial', '::1', '2026-02-18 15:46:06');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('348', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 19:46:39');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('349', '18', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 21:01:06');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('350', '18', 'ADD_TEACHER', 'Lompo oumou', NULL, '::1', '2026-02-18 21:01:54');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('351', '18', 'UPDATE_TEACHER', 'Lompo oumou', NULL, '::1', '2026-02-18 21:03:26');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('352', '19', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 21:03:41');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('353', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 21:04:15');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('354', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 21:10:07');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('355', '2', 'ADD_TEACHER', 'SAM ali', NULL, '::1', '2026-02-18 21:11:14');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('356', '2', 'UPDATE_TEACHER', 'SAM ali', NULL, '::1', '2026-02-18 21:11:38');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('357', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 21:11:54');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('358', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-18 21:25:47');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('359', '2', 'ADD_PAYMENT', 'Pupil ID 60', 'Amount: 1000', '::1', '2026-02-18 21:58:24');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('360', '2', 'ADD_PAYMENT', 'Pupil ID 61', 'Amount: 1000', '::1', '2026-02-18 22:22:51');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('361', '2', 'ADD_EXPENSE', 'Achat Carton de Craie', 'Amount: 32000', '::1', '2026-02-18 22:26:05');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('362', '2', 'ADD_EXPENSE', 'Reparation Batiment', 'Amount: 26000', '::1', '2026-02-18 22:27:08');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('363', '2', 'ADD_EXPENSE', 'Reparation Table Banc', 'Amount: 8000', '::1', '2026-02-18 22:27:46');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('364', '2', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-19 08:52:17');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('365', '2', 'ADD_PAYMENT', 'Pupil ID 37', 'Amount: 1000', '::1', '2026-02-19 08:53:56');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `target`, `details`, `ip_address`, `created_at`) VALUES ('366', '1', 'LOGIN_SUCCESS', NULL, NULL, '::1', '2026-02-19 13:37:40');

-- Structure for table `classes`
DROP TABLE IF EXISTS `classes`;
CREATE TABLE `classes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `annee_scolaires_id` int NOT NULL,
  `enseignant_id` int DEFAULT NULL,
  `effectif_max` int DEFAULT '50',
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_classe_annee` (`niveau`,`section`,`annee_scolaires_id`),
  KEY `annee_scolaires_id` (`annee_scolaires_id`),
  KEY `enseignant_id` (`enseignant_id`),
  KEY `idx_classes_ecole_annee` (`ecole_id`,`annee_scolaires_id`),
  CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`annee_scolaires_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE,
  CONSTRAINT `classes_ibfk_2` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_classes_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `classes`
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('1', 'CP1', '', '5', '2', '50', '5');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('2', 'CP2', '', '5', NULL, '50', '5');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('3', 'CE1', '', '5', NULL, '50', '5');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('4', 'CE2', '', '5', NULL, '50', '5');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('5', 'CM1', '', '5', NULL, '50', '5');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('6', 'CM2', '', '5', NULL, '50', '5');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('7', 'CP1', '', '1', NULL, '50', '1');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('8', 'CP2', '', '1', NULL, '50', '1');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('9', 'CE1', '', '1', NULL, '50', '1');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('10', 'CE2', '', '1', NULL, '50', '1');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('11', 'CM1', '', '1', NULL, '50', '1');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('12', 'CM2', '', '1', '4', '50', '1');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('13', 'CP1', '', '10', '5', '50', '11');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('14', 'CP2', '', '10', NULL, '50', '11');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('15', 'CE1', '', '10', NULL, '50', '11');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('16', 'CE2', '', '10', NULL, '50', '11');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('17', 'CM1', '', '10', NULL, '50', '11');
INSERT INTO `classes` (`id`, `niveau`, `section`, `annee_scolaires_id`, `enseignant_id`, `effectif_max`, `ecole_id`) VALUES ('18', 'CM2', '', '10', NULL, '50', '11');

-- Structure for table `config_backup_auto`
DROP TABLE IF EXISTS `config_backup_auto`;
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

-- Data for table `config_backup_auto`
INSERT INTO `config_backup_auto` (`id`, `actif`, `jour_semaine`, `heure`, `derniere_execution`, `prochaine_execution`, `email_notification`, `conserver_fichiers`, `date_creation`, `date_modification`) VALUES ('1', '1', 'Jeudi', '16:00:00', '2026-01-21 21:42:10', '2026-01-29 16:00:00', NULL, '10', '2026-01-21 21:33:23', '2026-01-22 15:26:45');

-- Structure for table `config_droits`
DROP TABLE IF EXISTS `config_droits`;
CREATE TABLE `config_droits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_cible` varchar(50) NOT NULL,
  `module_code` varchar(50) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_module` (`role_cible`,`module_code`)
) ENGINE=InnoDB AUTO_INCREMENT=139 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Data for table `config_droits`
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('1', 'Administrateur', 'gestion_eleves', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('2', 'Administrateur', 'gestion_classes', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('3', 'Administrateur', 'gestion_finances', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('4', 'Administrateur', 'gestion_notes', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('5', 'Administrateur', 'gestion_enseignants', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('6', 'Administrateur', 'parametres_generaux', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('13', 'Administrateur', 'acces_analytique', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('14', 'Administrateur', 'passage_automatique', '1');
INSERT INTO `config_droits` (`id`, `role_cible`, `module_code`, `actif`) VALUES ('23', 'Administrateur', 'apercu_analytique_dashboard', '1');

-- Structure for table `config_systeme`
DROP TABLE IF EXISTS `config_systeme`;
CREATE TABLE `config_systeme` (
  `id` int NOT NULL AUTO_INCREMENT,
  `config_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `config_value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `config_key` (`config_key`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `config_systeme`
INSERT INTO `config_systeme` (`id`, `config_key`, `config_value`, `updated_at`) VALUES ('1', 'school_name', 'GESCO-BF', '2026-01-26 22:39:08');
INSERT INTO `config_systeme` (`id`, `config_key`, `config_value`, `updated_at`) VALUES ('2', 'school_contact', '', '2026-01-26 22:39:08');
INSERT INTO `config_systeme` (`id`, `config_key`, `config_value`, `updated_at`) VALUES ('3', 'school_address', '', '2026-01-26 22:39:08');
INSERT INTO `config_systeme` (`id`, `config_key`, `config_value`, `updated_at`) VALUES ('4', 'maintenance_mode', '1', '2026-01-26 22:39:08');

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
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ecole_info_ecole` (`ecole_id`),
  CONSTRAINT `fk_ecole_info_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `ecole_info`
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`, `ecole_id`) VALUES ('0', 'ÉCOLE PRIMAIRE LAGEM', 'CEB DE ...', 'Ouagadougou', NULL, NULL, 'Le Directeur', '0', '2');
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`, `ecole_id`) VALUES ('1', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'CEB DE OUAGA IV', 'OUAGADOUGOU', '71460802', NULL, 'La Directrice', '1', '1');
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`, `ecole_id`) VALUES ('2', 'ÉCOLE PRIMAIRE NAABA EMBGA', 'CEB DE ...', 'Ouagadougou', NULL, NULL, 'Le Directeur', '0', '5');
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`, `ecole_id`) VALUES ('3', 'ÉCOLE PRIMAIRE', 'CEB DE ...', 'Ouagadougou', '71460802', NULL, 'Le Directeur', '0', '6');
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`, `ecole_id`) VALUES ('4', 'ECOLE PATTE D OIE', 'CEB DE ...', 'Ouagadougou', '71460800', NULL, 'Le Directeur', '0', '7');
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`, `ecole_id`) VALUES ('5', 'ÉCOLE PRIMAIRE BASSI', 'CEB DE ...', 'Ouagadougou', '71460802', NULL, 'Le Directeur', '0', '8');
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`, `ecole_id`) VALUES ('6', 'ÉCOLE PRIMAIRE EL HADJ', 'CEB DE ...', 'Ouagadougou', '79460802', NULL, 'Le Directeur', '0', '9');
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`, `ecole_id`) VALUES ('7', 'ÉCOLE PRIMAIRE EZAKA', 'CEB DE ...', 'OUAGADOUGOU', '73460802', NULL, 'Le Directeur', '0', '10');
INSERT INTO `ecole_info` (`id`, `nom_ecole`, `ceb`, `ville`, `telephone`, `logo_path`, `titre_directeur`, `afficher_evenements`, `ecole_id`) VALUES ('8', 'ECOLE PRIMAIRE SG', 'CEB DE ...', 'Ouagadougou', '56001245', NULL, 'Le Directeur', '0', '11');

-- Structure for table `ecoles`
DROP TABLE IF EXISTS `ecoles`;
CREATE TABLE `ecoles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `nom` varchar(150) NOT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Data for table `ecoles`
INSERT INTO `ecoles` (`id`, `code`, `nom`, `ville`, `actif`, `created_at`) VALUES ('1', 'ECOLE-001', 'ÉCOLE PRIMAIRE PUBLIQUE WAOG TAABA', 'OUAGADOUGOU', '1', '2026-02-16 11:48:21');
INSERT INTO `ecoles` (`id`, `code`, `nom`, `ville`, `actif`, `created_at`) VALUES ('2', 'ECOLE-79F0BFFD', 'ÉCOLE PRIMAIRE LAGEM', 'Ouagadougou', '1', '2026-02-16 12:00:45');
INSERT INTO `ecoles` (`id`, `code`, `nom`, `ville`, `actif`, `created_at`) VALUES ('5', 'ECOLE-D1178D83', 'ÉCOLE PRIMAIRE NAABA EMBGA', 'Ouagadougou', '1', '2026-02-16 12:14:45');
INSERT INTO `ecoles` (`id`, `code`, `nom`, `ville`, `actif`, `created_at`) VALUES ('6', 'ECOLE-BAB6E49F', 'ÉCOLE PRIMAIRE', 'Ouagadougou', '1', '2026-02-16 12:44:41');
INSERT INTO `ecoles` (`id`, `code`, `nom`, `ville`, `actif`, `created_at`) VALUES ('7', 'ECOLE-42D49902', 'ECOLE PATTE D OIE', 'Ouagadougou', '1', '2026-02-16 21:44:54');
INSERT INTO `ecoles` (`id`, `code`, `nom`, `ville`, `actif`, `created_at`) VALUES ('8', 'ECOLE-3D7441A9', 'ÉCOLE PRIMAIRE BASSI', 'Ouagadougou', '1', '2026-02-17 22:18:01');
INSERT INTO `ecoles` (`id`, `code`, `nom`, `ville`, `actif`, `created_at`) VALUES ('9', 'ECOLE-FA4D75EE', 'ÉCOLE PRIMAIRE EL HADJ', 'Ouagadougou', '1', '2026-02-18 09:45:45');
INSERT INTO `ecoles` (`id`, `code`, `nom`, `ville`, `actif`, `created_at`) VALUES ('10', 'ECOLE-C67E0236', 'ÉCOLE PRIMAIRE EZAKA', 'OUAGADOUGOU', '1', '2026-02-18 11:11:47');
INSERT INTO `ecoles` (`id`, `code`, `nom`, `ville`, `actif`, `created_at`) VALUES ('11', 'ECOLE-19805247', 'ECOLE PRIMAIRE SG', 'Ouagadougou', '1', '2026-02-18 21:00:27');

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
  `statut` enum('Actif','Redoublant','Transféré','Abandonné','Diplômé') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Actif',
  `date_inscription` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `classe_id` int DEFAULT NULL,
  `moyenne_cep` float DEFAULT NULL,
  `statut_fin_annee` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Statut en fin d''année: Passé, Redoublant, Diplômé CEP, Abandonné, Quitté',
  `classe_suivante` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Classe de destination si passé',
  `annee_scolaire_statut` int DEFAULT NULL COMMENT 'Année scolaire du statut',
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `matricule` (`matricule`),
  KEY `classe_id` (`classe_id`),
  KEY `annee_scolaire_statut` (`annee_scolaire_statut`),
  KEY `idx_eleves_ecole_classe` (`ecole_id`,`classe_id`),
  CONSTRAINT `eleves_ibfk_1` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `eleves_ibfk_2` FOREIGN KEY (`annee_scolaire_statut`) REFERENCES `annees_scolaires` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_eleves_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=72 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `eleves`
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('21', 'ELEVEA2026090', 'Zongo', 'awa', '2017-10-12', NULL, 'M', NULL, NULL, NULL, NULL, 'Actif', '2026-02-16 17:21:48', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('32', '240001', 'OUEDRAOGO', 'Abdoul Aziz', '2012-05-14', 'Ouagadougou', 'M', 'Secteur 25, Ouagadougou', 'Ouedraogo Issouf', '70 00 00 01', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('33', '240002', 'TRAORÉ', 'Awa', '2011-09-14', 'Bobo-Dioulasso', 'F', 'Sarfalao, Bobo-Dioulasso', 'Traoré Alima', '70 00 00 02', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('34', '240003', 'ZONGO', 'Judicaël Wend-Panga', '2013-01-28', 'Koudougou', 'M', 'Secteur 4, Koudougou', 'Zongo Martin', '70 00 00 03', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('35', '240004', 'NIKIEMA', 'Mariam', '2012-03-28', 'Ouahigouya', 'F', 'Kouritenga, Ouahigouya', 'Nikiema Rokiatou', '70 00 00 04', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('36', '240005', 'SAWADOGO', 'Emile Parfait', '2011-11-03', 'Kaya', 'M', 'Secteur 3, Kaya', 'Sawadogo Théodore', '70 00 00 05', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('37', '240006', 'KIEMDÉ', 'Nafissatou', '2013-07-03', 'Ouagadougou', 'F', 'Tampouy, Ouagadougou', 'Kiemdé Oumou', '70 00 00 06', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('38', '240007', 'COMPAORÉ', 'Roland', '2012-02-19', 'Fada N’Gourma', 'M', 'Quartier Est, Fada N’Gourma', 'Compaoré Adama', '70 00 00 07', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('39', '240008', 'KONATÉ', 'Bibata', '2011-10-19', 'Banfora', 'F', 'Sindou, Banfora', 'Konaté Salif', '70 00 00 08', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('40', '240009', 'ILBOUDO', 'Wend-Kuni Samuel', '2013-09-07', 'Ouagadougou', 'M', 'Zone 1, Ouagadougou', 'Ilboudo Dieudonné', '70 00 00 09', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('41', '240010', 'COULIBALY', 'Assetou', '2012-01-07', 'Bobo-Dioulasso', 'F', 'Diaradougou, Bobo-Dioulasso', 'Coulibaly Aïcha', '70 00 00 10', NULL, 'Actif', '2026-02-16 20:16:39', '1', NULL, NULL, NULL, NULL, '5');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('52', 'CM2-001', 'Compaoré', 'Adama', '2014-04-15', 'Ouagadougou', 'M', 'Secteur 4, rue 1.95, Ouaga', 'Fatimata Compaoré', '70 12 34 56', NULL, 'Actif', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('53', 'CM2-002', 'Ouédraogo', 'Aïcha', '2013-07-22', 'Bobo-Dioulasso', 'F', 'Quartier Dassasgho, Bobo', 'Moussa Ouédraogo', '76 45 67 89', NULL, 'Actif', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('54', 'CM2-003', 'Traoré', 'Issa', '2014-11-09', 'Koudougou', 'M', 'Avenue de la Paix, Koudougou', 'Mariam Traoré', '72 98 76 54', NULL, 'Actif', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('55', 'CM2-004', 'Kabré', 'Fatou', '2014-02-03', 'Ouahigouya', 'F', 'Quartier Centre, Ouahigouya', 'Yacouba Kabré', '78 23 45 67', NULL, 'Actif', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('56', 'CM2-005', 'Sanou', 'Blaise', '2013-09-18', 'Banfora', 'M', 'Route de Bobo, Banfora', 'Elisabeth Sanou', '70 56 78 90', NULL, 'Actif', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('57', 'CM2-006', 'Zongo', 'Rahinatou', '2014-12-27', 'Dédougou', 'F', 'Secteur 2, Dédougou', 'Abdoulaye Zongo', '76 12 34 56', NULL, '', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('58', 'CM2-007', 'Nébié', 'Souleymane', '2014-05-11', 'Fada N\'gourma', 'M', 'Quartier Balongo, Fada', 'Awa Nébié', '72 89 01 23', NULL, 'Actif', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('59', 'CM2-008', 'Sawadogo', 'Mariam', '2014-01-30', 'Tenkodogo', 'F', 'Avenue principale, Tenkodogo', 'Idrissa Sawadogo', '78 45 67 89', NULL, 'Actif', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('60', 'CM2-009', 'Congo', 'Mamadou', '2013-08-14', 'Manga', 'M', 'Zone rurale, Manga', 'Nafissatou Congo', '70 98 76 54', NULL, 'Actif', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('61', 'CM2-010', 'Barro', 'Justine', '2014-10-05', 'Kombissiri', 'F', 'Rue du Marché, Kombissiri', 'Pascal Barro', '76 23 45 67', NULL, 'Actif', '2026-02-16 22:10:10', '12', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('62', '001', 'Yaméogo', 'Ousmane', '2014-03-08', 'Ouagadougou', 'M', 'Nagrin-Gras, Ouaga', 'Halima Yaméogo', '70 45 12 34', NULL, 'Actif', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('63', '002', 'Kaboré', 'Nafissatou', '2013-06-19', 'Bobo-Dioulasso', 'F', 'Dassasgo, Bobo', 'Étienne Kaboré', '76 78 90 12', NULL, 'Actif', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('64', '003', 'Béré', 'Hamidou', '2014-09-25', 'Koudougou', 'M', 'Baskouré, Koudougou', 'Salamatou Béré', '72 34 56 78', NULL, 'Actif', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('65', '004', 'Lompo', 'Espérance', '2013-12-12', 'Ouahigouya', 'F', 'Dologou, Ouahigouya', 'Théophile Lompo', '78 90 12 34', NULL, '', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('66', '005', 'Dao', 'Kader', '2014-07-04', 'Banfora', 'M', 'Sinendé, Banfora', 'Rose Dao', '70 67 89 01', NULL, 'Actif', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('67', '006', 'Millogo', 'Assiatou', '2013-11-17', 'Dédougou', 'F', 'Toroghin, Dédougou', 'Sidi Millogo', '76 23 45 67', NULL, 'Actif', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('68', '007', 'Tarnagda', 'Ibrahim', '2014-01-29', 'Fada N\'gourma', 'M', 'Kéré, Fada', 'Fanta Tarnagda', '72 56 78 90', NULL, 'Actif', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('69', '008', 'Guiro', 'Blandine', '2014-04-21', 'Tenkodogo', 'F', 'Partiaga, Tenkodogo', 'Alassane Guiro', '78 01 23 45', NULL, 'Actif', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('70', '009', 'Somé', 'Youssouf', '2013-08-13', 'Manga', 'M', 'Pabre, Manga', 'Grace Somé', '70 89 01 23', NULL, 'Actif', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');
INSERT INTO `eleves` (`id`, `matricule`, `nom`, `prenoms`, `date_naissance`, `lieu_naissance`, `sexe`, `adresse`, `nom_tuteur`, `contact_tuteur`, `photo_path`, `statut`, `date_inscription`, `classe_id`, `moyenne_cep`, `statut_fin_annee`, `classe_suivante`, `annee_scolaire_statut`, `ecole_id`) VALUES ('71', '010', 'Pabre', 'Solange', '2014-10-06', 'Kombissiri', 'F', 'Béo, Kombissiri', 'Urbain Pabre', '76 45 67 89', NULL, 'Actif', '2026-02-17 17:35:39', '10', NULL, NULL, NULL, NULL, '1');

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
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `matricule` (`matricule`),
  UNIQUE KEY `telephone` (`telephone`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_enseignants_ecole` (`ecole_id`),
  CONSTRAINT `fk_enseignants_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `enseignants`
INSERT INTO `enseignants` (`id`, `matricule`, `nom`, `prenoms`, `telephone`, `email`, `diplome`, `statut`, `ecole_id`) VALUES ('2', 'ENSASAM914', 'SAM', 'ali', '71460802', NULL, '', 'Titulaire', '5');
INSERT INTO `enseignants` (`id`, `matricule`, `nom`, `prenoms`, `telephone`, `email`, `diplome`, `statut`, `ecole_id`) VALUES ('4', 'ENSRKY912', 'ky', 'Rahinatou', '71460845', NULL, '', 'Titulaire', '1');
INSERT INTO `enseignants` (`id`, `matricule`, `nom`, `prenoms`, `telephone`, `email`, `diplome`, `statut`, `ecole_id`) VALUES ('5', 'ENSOLOM698', 'Lompo', 'oumou', '71401478', NULL, '', 'Titulaire', '11');
INSERT INTO `enseignants` (`id`, `matricule`, `nom`, `prenoms`, `telephone`, `email`, `diplome`, `statut`, `ecole_id`) VALUES ('6', 'ENSASAM029', 'SAM', 'ali', '78521046', NULL, '', 'Titulaire', '1');

-- Structure for table `evenements`
DROP TABLE IF EXISTS `evenements`;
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

-- Structure for table `finance_categories`
DROP TABLE IF EXISTS `finance_categories`;
CREATE TABLE `finance_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `montant_standard` decimal(10,0) DEFAULT '0',
  `type` enum('Obligatoire','Optionnel') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Optionnel',
  `stock_actuel` int DEFAULT NULL,
  `annee_scolaires_id` int NOT NULL,
  `is_stockable` tinyint(1) DEFAULT '0',
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `annee_scolaires_id` (`annee_scolaires_id`),
  KEY `idx_fin_cat_ecole_annee` (`ecole_id`,`annee_scolaires_id`),
  CONSTRAINT `finance_categories_ibfk_1` FOREIGN KEY (`annee_scolaires_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fin_cat_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `finance_categories`
INSERT INTO `finance_categories` (`id`, `libelle`, `montant_standard`, `type`, `stock_actuel`, `annee_scolaires_id`, `is_stockable`, `ecole_id`) VALUES ('1', 'Cotisation CE', '1000', 'Optionnel', NULL, '1', '0', '1');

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
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `annee_scolaires_id` (`annee_scolaires_id`),
  KEY `auteur_id` (`auteur_id`),
  KEY `idx_fin_dep_ecole_annee` (`ecole_id`,`annee_scolaires_id`),
  CONSTRAINT `finance_depenses_ibfk_1` FOREIGN KEY (`annee_scolaires_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finance_depenses_ibfk_2` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fin_dep_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `finance_depenses`
INSERT INTO `finance_depenses` (`id`, `description`, `montant`, `date_depense`, `categorie`, `auteur_id`, `annee_scolaires_id`, `created_at`, `ecole_id`) VALUES ('1', 'Achat Carton de Craie', '32000', '2026-02-18', 'Fonctionnement', '2', '1', '2026-02-18 22:26:05', '1');
INSERT INTO `finance_depenses` (`id`, `description`, `montant`, `date_depense`, `categorie`, `auteur_id`, `annee_scolaires_id`, `created_at`, `ecole_id`) VALUES ('2', 'Reparation Batiment', '26000', '2026-02-18', 'Fonctionnement', '2', '1', '2026-02-18 22:27:08', '1');
INSERT INTO `finance_depenses` (`id`, `description`, `montant`, `date_depense`, `categorie`, `auteur_id`, `annee_scolaires_id`, `created_at`, `ecole_id`) VALUES ('3', 'Reparation Table Banc', '8000', '2026-02-18', 'Fonctionnement', '2', '1', '2026-02-18 22:27:46', '1');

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
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `eleve_id` (`eleve_id`),
  KEY `categorie_id` (`categorie_id`),
  KEY `auteur_id` (`auteur_id`),
  KEY `idx_fin_pay_ecole_date` (`ecole_id`,`date_paiement`),
  CONSTRAINT `finance_paiements_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finance_paiements_ibfk_2` FOREIGN KEY (`categorie_id`) REFERENCES `finance_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `finance_paiements_ibfk_3` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fin_pay_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `finance_paiements`
INSERT INTO `finance_paiements` (`id`, `eleve_id`, `donateur`, `categorie_id`, `montant_paye`, `date_paiement`, `auteur_id`, `type_transaction`, `motif_exoneration`, `description`, `ecole_id`) VALUES ('1', '60', NULL, '1', '1000', '2026-02-18', '2', 'Espece', NULL, NULL, '1');
INSERT INTO `finance_paiements` (`id`, `eleve_id`, `donateur`, `categorie_id`, `montant_paye`, `date_paiement`, `auteur_id`, `type_transaction`, `motif_exoneration`, `description`, `ecole_id`) VALUES ('2', '61', NULL, '1', '0', '2026-02-18', '2', 'Exoneration', '', NULL, '1');
INSERT INTO `finance_paiements` (`id`, `eleve_id`, `donateur`, `categorie_id`, `montant_paye`, `date_paiement`, `auteur_id`, `type_transaction`, `motif_exoneration`, `description`, `ecole_id`) VALUES ('3', '37', NULL, '1', '1000', '2026-02-19', '2', 'Espece', NULL, NULL, '1');

-- Structure for table `historique_backups`
DROP TABLE IF EXISTS `historique_backups`;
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

-- Data for table `historique_backups`
INSERT INTO `historique_backups` (`id`, `type_backup`, `nom_fichier`, `taille_fichier`, `chemin_fichier`, `statut`, `message_erreur`, `utilisateur_id`, `date_creation`) VALUES ('1', 'Automatique', 'backup_auto_gesco_eco_2026-01-21_21-42-09.sql', '26296', 'C:\\wamp64\\www\\1gesco/backups/backup_auto_gesco_eco_2026-01-21_21-42-09.sql', 'Succès', NULL, NULL, '2026-01-21 21:42:10');

-- Structure for table `inscriptions`
DROP TABLE IF EXISTS `inscriptions`;
CREATE TABLE `inscriptions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `eleve_id` int NOT NULL,
  `classe_id` int NOT NULL,
  `annee_id` int NOT NULL,
  `date_inscription` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inscription` (`eleve_id`,`annee_id`),
  KEY `classe_id` (`classe_id`),
  KEY `annee_id` (`annee_id`),
  KEY `idx_inscriptions_ecole_annee` (`ecole_id`,`annee_id`),
  CONSTRAINT `fk_inscriptions_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`),
  CONSTRAINT `inscriptions_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inscriptions_ibfk_2` FOREIGN KEY (`classe_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inscriptions_ibfk_3` FOREIGN KEY (`annee_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `inscriptions`
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('1', '21', '1', '5', '2026-02-16 17:21:48', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('2', '32', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('3', '33', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('4', '34', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('5', '35', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('6', '36', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('7', '37', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('8', '38', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('9', '39', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('10', '40', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('11', '41', '1', '5', '2026-02-16 20:16:39', '5');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('12', '52', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('13', '53', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('14', '54', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('15', '55', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('16', '56', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('17', '57', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('18', '58', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('19', '59', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('20', '60', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('21', '61', '12', '1', '2026-02-16 22:10:10', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('22', '62', '10', '1', '2026-02-17 17:35:39', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('23', '63', '10', '1', '2026-02-17 17:35:39', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('24', '64', '10', '1', '2026-02-17 17:35:39', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('25', '65', '10', '1', '2026-02-17 17:35:39', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('26', '66', '10', '1', '2026-02-17 17:35:39', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('27', '67', '10', '1', '2026-02-17 17:35:39', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('28', '68', '10', '1', '2026-02-17 17:35:39', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('29', '69', '10', '1', '2026-02-17 17:35:39', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('30', '70', '10', '1', '2026-02-17 17:35:39', '1');
INSERT INTO `inscriptions` (`id`, `eleve_id`, `classe_id`, `annee_id`, `date_inscription`, `ecole_id`) VALUES ('31', '71', '10', '1', '2026-02-17 17:35:39', '1');

-- Structure for table `maintenance_backups`
DROP TABLE IF EXISTS `maintenance_backups`;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Data for table `maintenance_backups`
INSERT INTO `maintenance_backups` (`id`, `filename`, `file_size`, `created_by`, `created_at`, `backup_type`, `description`) VALUES ('1', 'backup_2026-02-03_145239.sql', '67096', '1', '2026-02-03 14:53:07', 'pre_reset', 'Pre-reset automatic backup');

-- Structure for table `matieres`
DROP TABLE IF EXISTS `matieres`;
CREATE TABLE `matieres` (
  `id` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `coefficient` decimal(4,2) NOT NULL DEFAULT '1.00',
  `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `support_doc_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sur_combien` decimal(4,2) NOT NULL DEFAULT '10.00',
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_matiere_niveau` (`libelle`,`niveau`),
  KEY `idx_matieres_ecole_niveau` (`ecole_id`,`niveau`),
  CONSTRAINT `fk_matieres_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `matieres`
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('16', 'Sciences', '1.00', 'CM2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('17', 'Dessin', '1.00', 'CM2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('19', 'Lecture', '1.00', 'CM2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('21', 'Mathématiques', '1.00', 'CE2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('22', 'Français', '1.00', 'CE2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('23', 'Histoire-Géographie', '1.00', 'CE2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('24', 'Sciences de la Vie et de la Terre', '1.00', 'CE2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('25', 'Sciences Physiques', '1.00', 'CE2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('26', 'Éducation Physique', '1.00', 'CE2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('27', 'Éducation Civique', '1.00', 'CE2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('28', 'Arts Plastiques', '1.00', 'CE2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('29', 'Musique', '1.00', 'CE2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('30', 'Rédaction', '1.00', 'CM2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('32', 'Étude de Texte', '1.00', 'CM2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('33', 'Présentation', '1.00', 'CM2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('34', 'Opérations', '1.00', 'CM2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('35', 'Problème', '1.00', 'CM2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('36', 'Histoire-Géographie', '1.00', 'CM2', NULL, '20.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('37', 'Récitation/Chant', '1.00', 'CM2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('38', 'Épreuve Physique', '1.00', 'CM2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('39', 'Dictée', '1.00', 'CM2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('40', 'ECM', '1.00', 'CM2', NULL, '10.00', '1');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('41', 'Calcul', '1.00', 'CP1', NULL, '20.00', '5');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('42', 'Récitation', '1.00', 'CP1', NULL, '10.00', '5');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('43', 'Lecture', '1.00', 'CP1', NULL, '20.00', '5');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('44', 'Écriture', '1.00', 'CP1', NULL, '20.00', '5');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('45', 'Dessin', '1.00', 'CP1', NULL, '10.00', '5');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('46', 'Éducation Physique', '1.00', 'CP1', NULL, '10.00', '5');
INSERT INTO `matieres` (`id`, `libelle`, `coefficient`, `niveau`, `support_doc_path`, `sur_combien`, `ecole_id`) VALUES ('47', 'Éducation Civique', '1.00', 'CP1', NULL, '10.00', '5');

-- Structure for table `matieres_modeles`
DROP TABLE IF EXISTS `matieres_modeles`;
CREATE TABLE `matieres_modeles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `modeles_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Données JSON des matières du modèle',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `date_creation` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_modification` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `niveau` (`niveau`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Modèles personnalisés de matières par niveau';

-- Structure for table `migration_logs`
DROP TABLE IF EXISTS `migration_logs`;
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
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `migration_logs`
INSERT INTO `migration_logs` (`id`, `annee_source_id`, `annee_cible_id`, `admin_id`, `date_migration`, `statut`, `promus`, `redoublants`, `diplomes`, `messages`) VALUES ('1', '1', '2', '1', '2026-01-21 11:53:43', 'Succès', '1', '1', '0', 'Migration réussie : 1 promus, 1 redoublants, 0 diplômés');
INSERT INTO `migration_logs` (`id`, `annee_source_id`, `annee_cible_id`, `admin_id`, `date_migration`, `statut`, `promus`, `redoublants`, `diplomes`, `messages`) VALUES ('2', '1', '2', '1', '2026-01-29 19:03:25', 'Succès', '1', '50', '0', 'Migration réussie : 1 promus, 50 redoublants, 0 diplômés');
INSERT INTO `migration_logs` (`id`, `annee_source_id`, `annee_cible_id`, `admin_id`, `date_migration`, `statut`, `promus`, `redoublants`, `diplomes`, `messages`) VALUES ('3', '1', '2', '1', '2026-02-03 12:25:41', 'Succès', '2', '48', '0', 'Migration réussie : 2 promus, 48 redoublants, 0 diplômés');
INSERT INTO `migration_logs` (`id`, `annee_source_id`, `annee_cible_id`, `admin_id`, `date_migration`, `statut`, `promus`, `redoublants`, `diplomes`, `messages`) VALUES ('4', '1', '2', '2', '2026-02-12 18:02:03', 'Succès', '0', '0', '1', 'Migration réussie : 0 promus, 0 redoublants, 1 diplômés');
INSERT INTO `migration_logs` (`id`, `annee_source_id`, `annee_cible_id`, `admin_id`, `date_migration`, `statut`, `promus`, `redoublants`, `diplomes`, `messages`) VALUES ('5', '1', '2', '2', '2026-02-12 21:49:03', 'Succès', '0', '4', '5', 'Migration réussie : 0 promus, 4 redoublants, 5 diplômés');
INSERT INTO `migration_logs` (`id`, `annee_source_id`, `annee_cible_id`, `admin_id`, `date_migration`, `statut`, `promus`, `redoublants`, `diplomes`, `messages`) VALUES ('6', '1', '2', '2', '2026-02-12 22:25:43', 'Succès', '1', '16', '2', 'Migration réussie : 1 promus, 16 redoublants, 2 diplômés');
INSERT INTO `migration_logs` (`id`, `annee_source_id`, `annee_cible_id`, `admin_id`, `date_migration`, `statut`, `promus`, `redoublants`, `diplomes`, `messages`) VALUES ('7', '1', '2', '2', '2026-02-13 11:49:39', 'Succès', '2', '15', '2', 'Migration réussie : 2 promus, 15 redoublants, 2 diplômés');

-- Structure for table `notes`
DROP TABLE IF EXISTS `notes`;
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
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `eleve_id` (`eleve_id`),
  KEY `matiere_id` (`matiere_id`),
  KEY `annee_scolaires_id` (`annee_scolaires_id`),
  KEY `idx_notes_ecole_annee` (`ecole_id`,`annee_scolaires_id`),
  CONSTRAINT `fk_notes_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`),
  CONSTRAINT `notes_ibfk_1` FOREIGN KEY (`eleve_id`) REFERENCES `eleves` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notes_ibfk_2` FOREIGN KEY (`matiere_id`) REFERENCES `matieres` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notes_ibfk_3` FOREIGN KEY (`annee_scolaires_id`) REFERENCES `annees_scolaires` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `notes`
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('4', '61', '17', '1', '1', 'Composition', '8.00', '10.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('5', '61', '39', '1', '1', 'Composition', '2.00', '10.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('6', '61', '40', '1', '1', 'Composition', '6.00', '10.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('7', '61', '38', '1', '1', 'Composition', '8.00', '10.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('8', '61', '32', '1', '1', 'Composition', '10.00', '20.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('9', '61', '36', '1', '1', 'Composition', '11.00', '20.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('10', '61', '19', '1', '1', 'Composition', '6.00', '10.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('11', '61', '34', '1', '1', 'Composition', '10.00', '20.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('12', '61', '33', '1', '1', 'Composition', '8.00', '10.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('13', '61', '35', '1', '1', 'Composition', '11.00', '20.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('14', '61', '37', '1', '1', 'Composition', '6.00', '10.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('15', '61', '30', '1', '1', 'Composition', '6.00', '10.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('16', '61', '16', '1', '1', 'Composition', '11.00', '20.00', '2026-02-17', '1');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('17', '38', '41', '5', '1', 'Composition', '9.00', '20.00', '2026-02-17', '5');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('18', '38', '45', '5', '1', 'Composition', '8.00', '10.00', '2026-02-17', '5');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('19', '38', '44', '5', '1', 'Composition', '6.00', '20.00', '2026-02-17', '5');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('20', '38', '47', '5', '1', 'Composition', '8.00', '10.00', '2026-02-17', '5');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('21', '38', '46', '5', '1', 'Composition', '7.00', '10.00', '2026-02-17', '5');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('22', '38', '43', '5', '1', 'Composition', '8.00', '20.00', '2026-02-17', '5');
INSERT INTO `notes` (`id`, `eleve_id`, `matiere_id`, `annee_scolaires_id`, `trimestre`, `type_evaluation`, `note`, `note_sur`, `date_evaluation`, `ecole_id`) VALUES ('23', '38', '42', '5', '1', 'Composition', '6.00', '10.00', '2026-02-17', '5');

-- Structure for table `saas_school_settings`
DROP TABLE IF EXISTS `saas_school_settings`;
CREATE TABLE `saas_school_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ecole_id` int NOT NULL,
  `plan_name` varchar(50) NOT NULL DEFAULT 'Starter',
  `max_eleves` int NOT NULL DEFAULT '500',
  `max_admins` int NOT NULL DEFAULT '3',
  `max_enseignants` int NOT NULL DEFAULT '50',
  `storage_quota_mb` int NOT NULL DEFAULT '1024',
  `subscription_status` varchar(30) NOT NULL DEFAULT 'active',
  `trial_ends_at` date DEFAULT NULL,
  `subscription_ends_at` date DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_saas_school_settings_ecole` (`ecole_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Data for table `saas_school_settings`
INSERT INTO `saas_school_settings` (`id`, `ecole_id`, `plan_name`, `max_eleves`, `max_admins`, `max_enseignants`, `storage_quota_mb`, `subscription_status`, `trial_ends_at`, `subscription_ends_at`, `notes`, `created_at`, `updated_at`) VALUES ('1', '10', 'Starter', '500', '3', '50', '1024', 'trial', NULL, NULL, NULL, '2026-02-18 11:11:47', '2026-02-18 11:11:47');
INSERT INTO `saas_school_settings` (`id`, `ecole_id`, `plan_name`, `max_eleves`, `max_admins`, `max_enseignants`, `storage_quota_mb`, `subscription_status`, `trial_ends_at`, `subscription_ends_at`, `notes`, `created_at`, `updated_at`) VALUES ('2', '1', 'Starter', '500', '3', '50', '1024', 'trial', '2026-02-20', NULL, NULL, '2026-02-18 12:32:50', '2026-02-18 14:36:51');
INSERT INTO `saas_school_settings` (`id`, `ecole_id`, `plan_name`, `max_eleves`, `max_admins`, `max_enseignants`, `storage_quota_mb`, `subscription_status`, `trial_ends_at`, `subscription_ends_at`, `notes`, `created_at`, `updated_at`) VALUES ('10', '7', 'Starter', '500', '3', '50', '1024', 'trial', '2026-02-18', NULL, NULL, '2026-02-18 15:46:06', '2026-02-18 15:46:06');

-- Structure for table `system_health_logs`
DROP TABLE IF EXISTS `system_health_logs`;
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

-- Structure for table `utilisateurs`
DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE `utilisateurs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('Administrateur','Enseignant','Personnel','Concepteur') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_super_admin` tinyint(1) DEFAULT '0',
  `enseignant_id` int DEFAULT NULL,
  `is_blocked` tinyint(1) DEFAULT '0',
  `ecole_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `enseignant_id` (`enseignant_id`),
  KEY `idx_super_admin` (`is_super_admin`),
  KEY `idx_utilisateurs_ecole` (`ecole_id`),
  CONSTRAINT `fk_utilisateurs_ecole` FOREIGN KEY (`ecole_id`) REFERENCES `ecoles` (`id`),
  CONSTRAINT `utilisateurs_ibfk_1` FOREIGN KEY (`enseignant_id`) REFERENCES `enseignants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data for table `utilisateurs`
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('1', 'admin', '$2y$10$W8x2Gk53LjUOy.3CycR7PeTSJ9T1OM2pl94RWwCXinbA2Hv5dSZvi', 'Concepteur', '1', NULL, '0', '1');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('2', 'Responsable', '$2y$10$l6ywFkhSLOiddtCj57JWZ.9K5L90.MBz9NDpoiA3UvZNy8zA1Ecwi', 'Administrateur', '0', NULL, '0', '1');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('8', 'Sam', '$2y$10$Zk352mVSMazOUrLbT/6iJOuPJvTx61SroGSUS1Bid4Rc3QL5N636C', 'Administrateur', '0', NULL, '0', '2');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('9', 'go', '$2y$10$kS6iCfS8KAAXV0AFPPldSuTzK5LEdM4v543ccIcZjQQ7ePA7FzICy', 'Administrateur', '0', NULL, '0', '5');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('10', 'admin_cole_primaire_872', '$2y$10$ksjgaGO3q72SBiyhYi7EE.pPSwBW4qsAuks7GcIuSnZ8nioq.GbCS', 'Administrateur', '0', NULL, '0', '6');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('11', 'ali', '$2y$10$l9422d9YElUJKc5Orc0fSe2l2boSHXsSgsZheCKqbRhHyRfnZME5.', 'Enseignant', '0', '2', '0', '5');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('12', 'admin_ecole_patte_d_oie_956', '$2y$10$22L9UgNvZUa4Alp45UJOMOotpo6fxOTnIjNnXCPh7JE901iqwvfoS', 'Administrateur', '0', NULL, '0', '7');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('13', 'ky', '$2y$10$CMJmjr33R.rOGX2EpKJGr.OoIt8tFzw5sPIGGBAzZ1Qbdw3AruEr2', 'Enseignant', '0', '4', '0', '1');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('14', 'BASSI', '$2y$10$cWpJnSpUMBAYPmCWtJT.2eygGijkCrcv.kucDFuL0BZnHqysFrG9m', 'Administrateur', '0', NULL, '0', '8');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('15', 'EL HADJ', '$2y$10$6P6xCjkaoQUrYQls4sBhAuBe04F0SaewbvmD..jWWTw.j80QbT1tS', 'Administrateur', '0', NULL, '0', '9');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('16', 'ezaka', '$2y$10$NwH4ELehhSlg7Cf8sxps1e/pW8SQGOsx8x6U6jmjaY.4Hy1Eukqd2', 'Administrateur', '0', NULL, '0', '10');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('17', 'ras', '$2y$10$1H/MPuZpb2kaXFmi8xx8JeSZcOAMQKyc0C07ki3C1RHBguKKskwEe', 'Administrateur', '0', NULL, '0', '1');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('18', 'admin_ecole_primaire_sg_235', '$2y$10$ecX3HRvKkSHRtRGVmXKAvu4sqgDrNYJfHAej5KUgmFA1DDzBtiUve', 'Administrateur', '0', NULL, '0', '11');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('19', 'LO', '$2y$10$KHIMHeGXeZEMCn7T8p9BluheUt/lz6FmXgvO.reFpnxILeXbemqq.', 'Enseignant', '0', '5', '0', '11');
INSERT INTO `utilisateurs` (`id`, `username`, `password_hash`, `role`, `is_super_admin`, `enseignant_id`, `is_blocked`, `ecole_id`) VALUES ('20', 'al', '$2y$10$tt949NZfvJ/iXiJoRxMBsO7eRzvrV7/A7huMV.4P1LZ7k2CTsXbkm', 'Enseignant', '0', '6', '0', '1');

SET FOREIGN_KEY_CHECKS=1;

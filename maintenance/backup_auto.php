<?php
/**
 * Script de sauvegarde automatique de la base de données
 *
 * Ce script peut être exécuté de 3 façons :
 * 1. Via CRON (Linux/Unix) : 0 8 * * 1 php /path/to/backup_auto.php
 * 2. Via Tâche planifiée Windows
 * 3. Via appel HTTP sécurisé : backup_auto.php?key=VOTRE_CLE
 *
 * Configuration : Table config_backup_auto
 */

// Configuration
define('BACKUP_SECRET_KEY', 'GESCO-BF-2025-BACKUP-SECRET'); // Changez cette clé !
define('LOG_FILE', __DIR__ . '/logs/backup_auto.log');

// Fonction de log
function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] $message\n";

    // Log dans fichier
    @file_put_contents(LOG_FILE, $log_entry, FILE_APPEND);

    // Log en sortie si CLI
    if (php_sapi_name() === 'cli') {
        echo $log_entry;
    }
}

// Vérification de sécurité pour accès web
$is_cli = (php_sapi_name() === 'cli');
if (!$is_cli) {
    $provided_key = $_GET['key'] ?? '';
    if ($provided_key !== BACKUP_SECRET_KEY) {
        http_response_code(403);
        die('❌ Accès refusé : Clé invalide');
    }
}

logMessage("=== DÉBUT SAUVEGARDE AUTOMATIQUE ===");

try {
    require __DIR__ . '/config/db.php';

    // 1. Récupérer la configuration
    $stmt = $pdo->query("SELECT * FROM config_backup_auto ORDER BY id DESC LIMIT 1");
    $config = $stmt->fetch();

    if (!$config) {
        throw new Exception("Configuration non trouvée. Exécutez setup_backup_auto.php d'abord.");
    }

    // 2. Vérifier si la sauvegarde est activée
    if (!$config['actif']) {
        logMessage("ℹ️ Sauvegarde automatique désactivée. Fin du script.");
        exit(0);
    }

    // 3. Vérifier si on doit exécuter maintenant
    $now = new DateTime();
    $jour_actuel = $now->format('l'); // Nom du jour en anglais
    $heure_actuelle = $now->format('H:i');

    // Traduction des jours
    $jours_fr_en = [
        'Lundi' => 'Monday',
        'Mardi' => 'Tuesday',
        'Mercredi' => 'Wednesday',
        'Jeudi' => 'Thursday',
        'Vendredi' => 'Friday',
        'Samedi' => 'Saturday',
        'Dimanche' => 'Sunday'
    ];

    $jour_config_en = $jours_fr_en[$config['jour_semaine']] ?? 'Monday';
    $heure_config = substr($config['heure'], 0, 5);

    // Si appelé manuellement via web avec force=1, on force l'exécution
    $force_execution = isset($_GET['force']) && $_GET['force'] == '1';

    if (!$force_execution) {
        // Vérifier si c'est le bon jour
        if ($jour_actuel !== $jour_config_en) {
            logMessage("ℹ️ Pas le bon jour. Config: {$config['jour_semaine']}, Actuel: $jour_actuel. Fin du script.");
            exit(0);
        }

        // Vérifier si on a déjà exécuté aujourd'hui
        if ($config['derniere_execution']) {
            $derniere_exec = new DateTime($config['derniere_execution']);
            $diff_jours = $now->diff($derniere_exec)->days;

            if ($diff_jours < 1) {
                logMessage("ℹ️ Sauvegarde déjà effectuée aujourd'hui. Dernière: {$config['derniere_execution']}. Fin du script.");
                exit(0);
            }
        }
    }

    logMessage("✅ Conditions validées. Début de la sauvegarde...");

    // 4. Créer la sauvegarde
    $db_name = $pdo->query("SELECT DATABASE()")->fetchColumn();
    $backup_file = 'backup_auto_' . $db_name . '_' . date('Y-m-d_H-i-s') . '.sql';
    $backup_path = __DIR__ . '/backups';

    // Créer le dossier backups s'il n'existe pas
    if (!is_dir($backup_path)) {
        mkdir($backup_path, 0755, true);
        logMessage("📁 Dossier backups créé.");
    }

    $full_path = $backup_path . '/' . $backup_file;

    // Ouvrir le fichier en écriture
    $handle = fopen($full_path, 'w');
    if (!$handle) {
        throw new Exception("Impossible de créer le fichier de sauvegarde");
    }

    logMessage("📝 Création du fichier: $backup_file");

    // En-tête du fichier SQL
    fwrite($handle, "-- GESCO-BF Automatic Database Backup\n");
    fwrite($handle, "-- Date: " . date('Y-m-d H:i:s') . "\n");
    fwrite($handle, "-- Database: $db_name\n");
    fwrite($handle, "-- Type: Automatique\n\n");
    fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

    // Récupérer toutes les tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $total_tables = count($tables);
    logMessage("📊 Nombre de tables à sauvegarder: $total_tables");

    foreach ($tables as $index => $table) {
        // Structure de la table
        fwrite($handle, "-- Structure for table `$table`\n");
        fwrite($handle, "DROP TABLE IF EXISTS `$table`;\n");

        $create_table = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        fwrite($handle, $create_table['Create Table'] . ";\n\n");

        // Données de la table
        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        $row_count = count($rows);

        if (!empty($rows)) {
            fwrite($handle, "-- Data for table `$table` ($row_count rows)\n");

            foreach ($rows as $row) {
                $values = array_map(function($value) use ($pdo) {
                    if ($value === null) return 'NULL';
                    return $pdo->quote($value);
                }, array_values($row));

                $columns = '`' . implode('`, `', array_keys($row)) . '`';
                $values_str = implode(', ', $values);

                fwrite($handle, "INSERT INTO `$table` ($columns) VALUES ($values_str);\n");
            }
            fwrite($handle, "\n");
        }

        logMessage("  ✓ Table `$table` sauvegardée ($row_count lignes)");
    }

    fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($handle);

    $file_size = filesize($full_path);
    $file_size_mb = round($file_size / 1024 / 1024, 2);
    logMessage("✅ Sauvegarde terminée. Taille: {$file_size_mb} MB");

    // 5. Enregistrer dans l'historique
    $stmt_insert = $pdo->prepare("
        INSERT INTO historique_backups (type_backup, nom_fichier, taille_fichier, chemin_fichier, statut)
        VALUES ('Automatique', ?, ?, ?, 'Succès')
    ");
    $stmt_insert->execute([$backup_file, $file_size, $full_path]);
    logMessage("📝 Enregistré dans l'historique.");

    // 6. Mettre à jour la configuration
    $prochaine_exec = new DateTime();
    $prochaine_exec->modify('next ' . $jour_config_en);
    $prochaine_exec->setTime(
        (int)substr($config['heure'], 0, 2),
        (int)substr($config['heure'], 3, 2)
    );

    $stmt_update = $pdo->prepare("
        UPDATE config_backup_auto
        SET derniere_execution = NOW(),
            prochaine_execution = ?
        WHERE id = ?
    ");
    $stmt_update->execute([$prochaine_exec->format('Y-m-d H:i:s'), $config['id']]);
    logMessage("📅 Prochaine exécution: " . $prochaine_exec->format('Y-m-d H:i:s'));

    // 7. Nettoyer les anciennes sauvegardes
    $conserver = $config['conserver_fichiers'] ?? 10;

    $stmt_old = $pdo->prepare("
        SELECT id, nom_fichier, chemin_fichier
        FROM historique_backups
        WHERE type_backup = 'Automatique'
        ORDER BY date_creation DESC
        LIMIT 1000 OFFSET ?
    ");
    $stmt_old->execute([$conserver]);
    $old_backups = $stmt_old->fetchAll();

    $deleted_count = 0;
    foreach ($old_backups as $old) {
        // Supprimer le fichier
        if (file_exists($old['chemin_fichier'])) {
            @unlink($old['chemin_fichier']);
            $deleted_count++;
        }

        // Supprimer de l'historique
        $stmt_delete = $pdo->prepare("DELETE FROM historique_backups WHERE id = ?");
        $stmt_delete->execute([$old['id']]);
    }

    if ($deleted_count > 0) {
        logMessage("🗑️ $deleted_count ancienne(s) sauvegarde(s) supprimée(s).");
    }

    // 8. Envoyer notification email si configuré
    if (!empty($config['email_notification'])) {
        $to = $config['email_notification'];
        $subject = "✅ Sauvegarde automatique GESCO-BF - " . date('d/m/Y H:i');
        $message = "Sauvegarde automatique effectuée avec succès.\n\n";
        $message .= "Date: " . date('d/m/Y H:i:s') . "\n";
        $message .= "Fichier: $backup_file\n";
        $message .= "Taille: {$file_size_mb} MB\n";
        $message .= "Tables: $total_tables\n\n";
        $message .= "Base de données: $db_name\n";
        $message .= "Prochaine sauvegarde: " . $prochaine_exec->format('d/m/Y H:i') . "\n\n";
        $message .= "---\nGESCO-BF - Système de gestion scolaire";

        $headers = "From: noreply@gesco-bf.com\r\n";
        $headers .= "Content-Type: text/plain; charset=utf-8\r\n";

        if (@mail($to, $subject, $message, $headers)) {
            logMessage("📧 Email de notification envoyé à $to");
        } else {
            logMessage("⚠️ Échec de l'envoi de l'email à $to");
        }
    }

    logMessage("=== FIN SAUVEGARDE AUTOMATIQUE ===\n");

    // Message de succès pour appel web
    if (!$is_cli) {
        echo json_encode([
            'success' => true,
            'message' => 'Sauvegarde automatique effectuée avec succès',
            'fichier' => $backup_file,
            'taille' => $file_size_mb . ' MB',
            'date' => date('Y-m-d H:i:s')
        ]);
    }

    exit(0);

} catch (Exception $e) {
    $error_msg = "❌ ERREUR: " . $e->getMessage();
    logMessage($error_msg);
    logMessage("Fichier: " . $e->getFile());
    logMessage("Ligne: " . $e->getLine());
    logMessage("=== FIN SAUVEGARDE AUTOMATIQUE (ERREUR) ===\n");

    // Enregistrer l'erreur dans l'historique si possible
    try {
        if (isset($pdo) && isset($backup_file)) {
            $stmt_error = $pdo->prepare("
                INSERT INTO historique_backups (type_backup, nom_fichier, statut, message_erreur)
                VALUES ('Automatique', ?, 'Erreur', ?)
            ");
            $stmt_error->execute([$backup_file ?? 'backup_auto_error', $e->getMessage()]);
        }
    } catch (Exception $e2) {
        // Ignorer les erreurs lors de l'enregistrement de l'erreur
    }

    // Message d'erreur pour appel web
    if (!$is_cli) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }

    exit(1);
}
?>

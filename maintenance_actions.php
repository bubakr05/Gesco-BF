<?php
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';

// Sécurité : Seul le Concepteur peut accéder
if ($role != 'Concepteur') {
    header('Location: dashboard.php?error=Accès refusé');
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {

// ==================== ACTION 1 : NETTOYAGE DU CACHE ====================
if ($action === 'clear_cache') {
    try {
        $cleared_items = [];

        // 1. Nettoyer les sessions inactives (plus de 24h)
        $session_path = session_save_path();
        if ($session_path && is_dir($session_path)) {
            $files = glob($session_path . '/sess_*');
            $count_sessions = 0;
            foreach ($files as $file) {
                if (is_file($file) && (time() - filemtime($file)) > 86400) {
                    @unlink($file);
                    $count_sessions++;
                }
            }
            if ($count_sessions > 0) {
                $cleared_items[] = "$count_sessions sessions expirées";
            }
        }

        // 2. Nettoyer le dossier tmp/ s'il existe
        $tmp_dir = __DIR__ . '/tmp';
        if (is_dir($tmp_dir)) {
            $files = scandir($tmp_dir);
            $count_tmp = 0;
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                $path = $tmp_dir . '/' . $file;
                if (is_file($path) && (time() - filemtime($path)) > 86400) {
                    @unlink($path);
                    $count_tmp++;
                }
            }
            if ($count_tmp > 0) {
                $cleared_items[] = "$count_tmp fichiers temporaires";
            }
        }

        // 3. Nettoyer les logs anciens (plus de 30 jours) si dossier logs existe
        $logs_dir = __DIR__ . '/logs';
        if (is_dir($logs_dir)) {
            $files = glob($logs_dir . '/*.log');
            $count_logs = 0;
            foreach ($files as $file) {
                if (is_file($file) && (time() - filemtime($file)) > 2592000) { // 30 jours
                    @unlink($file);
                    $count_logs++;
                }
            }
            if ($count_logs > 0) {
                $cleared_items[] = "$count_logs anciens logs";
            }
        }

        // 4. Optimiser les tables de la base de données
        try {
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $optimized = 0;
            foreach ($tables as $table) {
                $pdo->exec("OPTIMIZE TABLE `$table`");
                $optimized++;
            }
            if ($optimized > 0) {
                $cleared_items[] = "$optimized tables optimisées";
            }
        } catch (Exception $e) {
            // Ignorer les erreurs d'optimisation
        }

        if (empty($cleared_items)) {
            $response['message'] = 'Aucun élément à nettoyer. Le cache est déjà propre.';
        } else {
            $response['message'] = 'Cache nettoyé avec succès : ' . implode(', ', $cleared_items);
        }
        $response['success'] = true;
        log_action('CLEAR_CACHE', $response['message']); // Log the cache clearing action

    } catch (Exception $e) {
        $response['message'] = 'Erreur lors du nettoyage : ' . $e->getMessage();
        log_action('CLEAR_CACHE_ERROR', $response['message']); // Log error
    }

    header('Location: maintenance.php?success=' . urlencode($response['message']));
    exit;
}

// ==================== ACTION 2 : SAUVEGARDE BDD ====================
if ($action === 'backup_database') {
    try {
        // Récupérer le nom de la base de données
        $db_name = $pdo->query("SELECT DATABASE()")->fetchColumn();

        // Nom du fichier de sauvegarde
        $backup_file = 'backup_' . $db_name . '_' . date('Y-m-d_H-i-s') . '.sql';
        $backup_path = __DIR__ . '/backups';

        // Créer le dossier backups s'il n'existe pas
        if (!is_dir($backup_path)) {
            mkdir($backup_path, 0755, true);
        }

        $full_path = $backup_path . '/' . $backup_file;

        // Ouvrir le fichier en écriture
        $handle = fopen($full_path, 'w');
        if (!$handle) {
            throw new Exception("Impossible de créer le fichier de sauvegarde");
        }

        // En-tête du fichier SQL
        fwrite($handle, "-- GESCO-BF Database Backup\n");
        fwrite($handle, "-- Date: " . date('Y-m-d H:i:s') . "\n");
        fwrite($handle, "-- Database: $db_name\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        // Récupérer toutes les tables
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            // Structure de la table
            fwrite($handle, "-- Structure for table `$table`\n");
            fwrite($handle, "DROP TABLE IF EXISTS `$table`;\n");

            $create_table = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
            fwrite($handle, $create_table['Create Table'] . ";\n\n");

            // Données de la table
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($rows)) {
                fwrite($handle, "-- Data for table `$table`\n");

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
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        // Télécharger le fichier
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $backup_file . '"');
        header('Content-Length: ' . filesize($full_path));
        readfile($full_path);

        // Optionnel : supprimer le fichier après téléchargement
        // unlink($full_path);

        exit;

    } catch (Exception $e) {
        header('Location: maintenance.php?error=' . urlencode('Erreur lors de la sauvegarde : ' . $e->getMessage()));
        exit;
    }
}

// ==================== ACTION 3 : EXPORT DONNÉES ====================
if ($action === 'export_data') {
    $type = $_POST['export_type'] ?? 'eleves';

    try {
        // Nom du fichier
        $filename = 'export_' . $type . '_' . date('Y-m-d_H-i-s') . '.csv';

        // En-têtes pour le téléchargement CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        // BOM UTF-8 pour Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        if ($type === 'eleves') {
            // Export des élèves
            fputcsv($output, [
                'Matricule', 'Nom', 'Prénoms', 'Date Naissance', 'Lieu Naissance',
                'Sexe', 'Classe', 'Niveau', 'Section', 'Statut', 'Nom Tuteur',
                'Contact Tuteur', 'Adresse'
            ], ';');

            $stmt = $pdo->query("
                SELECT e.matricule, e.nom, e.prenoms, e.date_naissance, e.lieu_naissance,
                       e.sexe, CONCAT(c.niveau, ' ', COALESCE(c.section, '')) as classe,
                       c.niveau, c.section, e.statut, e.nom_tuteur, e.contact_tuteur, e.adresse
                FROM eleves e
                LEFT JOIN classes c ON e.classe_id = c.id
                ORDER BY c.niveau, e.nom
            ");

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row, ';');
            }

        } elseif ($type === 'notes') {
            // Export des notes
            $annee_active = $pdo->query('SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1')->fetch();

            if (!$annee_active) {
                throw new Exception("Aucune année scolaire active");
            }

            fputcsv($output, [
                'Matricule', 'Nom', 'Prénoms', 'Classe', 'Matière',
                'Trimestre', 'Type Évaluation', 'Note', 'Note Sur', 'Coefficient'
            ], ';');

            $stmt = $pdo->prepare("
                SELECT e.matricule, e.nom, e.prenoms,
                       CONCAT(c.niveau, ' ', COALESCE(c.section, '')) as classe,
                       m.libelle as matiere, n.trimestre, n.type_evaluation,
                       n.note, n.note_sur, m.coefficient
                FROM notes n
                JOIN eleves e ON n.eleve_id = e.id
                JOIN classes c ON e.classe_id = c.id
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.annee_scolaires_id = ?
                ORDER BY c.niveau, e.nom, n.trimestre, m.libelle
            ");
            $stmt->execute([$annee_active['id']]);

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row, ';');
            }

        } elseif ($type === 'finances') {
            // Export des finances
            $annee_active = $pdo->query('SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1')->fetch();

            if (!$annee_active) {
                throw new Exception("Aucune année scolaire active");
            }

            fputcsv($output, [
                'Date Paiement', 'Élève', 'Matricule', 'Classe', 'Catégorie',
                'Montant Payé', 'Mode Paiement', 'Donateur', 'Remarque'
            ], ';');

            $stmt = $pdo->prepare("
                SELECT p.date_paiement,
                       CONCAT(COALESCE(e.nom, ''), ' ', COALESCE(e.prenoms, '')) as eleve,
                       e.matricule,
                       CONCAT(COALESCE(c.niveau, ''), ' ', COALESCE(c.section, '')) as classe,
                       fc.libelle as categorie,
                       p.montant_paye,
                       p.mode_paiement,
                       p.donateur,
                       p.remarque
                FROM finance_paiements p
                LEFT JOIN eleves e ON p.eleve_id = e.id
                LEFT JOIN classes c ON e.classe_id = c.id
                LEFT JOIN finance_categories fc ON p.categorie_id = fc.id
                WHERE p.annee_scolaires_id = ?
                ORDER BY p.date_paiement DESC
            ");
            $stmt->execute([$annee_active['id']]);

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($output, $row, ';');
            }

        } elseif ($type === 'complet') {
            // Export complet (zip de plusieurs fichiers)
            // Pour simplifier, on fait un CSV combiné
            fputcsv($output, ['Type', 'Données'], ';');
            fputcsv($output, ['Info', 'Export complet généré le ' . date('Y-m-d H:i:s')], ';');

            // Note : Pour un vrai export complet, il faudrait créer un ZIP
            // avec plusieurs fichiers CSV, ce qui nécessite l'extension ZipArchive
        }

        fclose($output);
        exit;

    } catch (Exception $e) {
        header('Location: maintenance.php?error=' . urlencode('Erreur lors de l\'export : ' . $e->getMessage()));
        exit;
    }
}

// ==================== ACTION 4 : CONFIGURATION SAUVEGARDE AUTO ====================
if ($action === 'config_backup_auto') {
    try {
        $actif = isset($_POST['actif']) ? 1 : 0;
        $jour_semaine = $_POST['jour_semaine'] ?? 'Lundi';
        $heure = $_POST['heure'] ?? '08:00';
        $conserver_fichiers = (int)($_POST['conserver_fichiers'] ?? 10);
        $email_notification = $_POST['email_notification'] ?? null;

        // Ajouter les secondes à l'heure
        if (strlen($heure) == 5) {
            $heure .= ':00';
        }

        // Calculer la prochaine exécution
        $jours_fr_en = [
            'Lundi' => 'Monday',
            'Mardi' => 'Tuesday',
            'Mercredi' => 'Wednesday',
            'Jeudi' => 'Thursday',
            'Vendredi' => 'Friday',
            'Samedi' => 'Saturday',
            'Dimanche' => 'Sunday'
        ];

        $jour_en = $jours_fr_en[$jour_semaine] ?? 'Monday';
        $prochaine_exec = new DateTime();
        $prochaine_exec->modify('next ' . $jour_en);
        $prochaine_exec->setTime(
            (int)substr($heure, 0, 2),
            (int)substr($heure, 3, 2)
        );

        // Mettre à jour la configuration
        $stmt_update = $pdo->prepare("
            UPDATE config_backup_auto
            SET actif = ?,
                jour_semaine = ?,
                heure = ?,
                conserver_fichiers = ?,
                email_notification = ?,
                prochaine_execution = ?
            WHERE id = (SELECT id FROM (SELECT id FROM config_backup_auto ORDER BY id DESC LIMIT 1) as tmp)
        ");

        $stmt_update->execute([
            $actif,
            $jour_semaine,
            $heure,
            $conserver_fichiers,
            $email_notification ?: null,
            $prochaine_exec->format('Y-m-d H:i:s')
        ]);

        $message = "Configuration de la sauvegarde automatique mise à jour avec succès.";
        if ($actif) {
            $message .= " Prochaine exécution : " . $prochaine_exec->format('d/m/Y à H:i');
        }

        header('Location: maintenance.php?success=' . urlencode($message));
        exit;

    } catch (Exception $e) {
        header('Location: maintenance.php?error=' . urlencode('Erreur lors de la configuration : ' . $e->getMessage()));
        exit;
    }
}

// ==================== ACTION 5 : GESTION DES UTILISATEURS ====================
if ($action === 'toggle_block_user') {
    $uid = (int)$_POST['user_id'];
    $stmt = $pdo->prepare("SELECT username, is_blocked FROM utilisateurs WHERE id = ?");
    $stmt->execute([$uid]);
    $u = $stmt->fetch();
    
    if ($u) {
        $new_status = $u['is_blocked'] ? 0 : 1;
        $stmt_upd = $pdo->prepare("UPDATE utilisateurs SET is_blocked = ? WHERE id = ?");
        $stmt_upd->execute([$new_status, $uid]);
        
        $msg = $new_status ? "Utilisateur '{$u['username']}' bloqué." : "Utilisateur '{$u['username']}' débloqué.";
        log_action(($new_status ? 'BLOCK_USER' : 'UNBLOCK_USER'), $u['username']);
        header('Location: maintenance.php?success=' . urlencode($msg));
    } else {
        header('Location: maintenance.php?error=Utilisateur introuvable');
    }
    exit;
}

if ($action === 'toggle_school_status') {
    $school_id = (int)($_POST['school_id'] ?? 0);
    if ($school_id <= 0) {
        header('Location: maintenance.php?error=Ecole invalide');
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, nom, actif FROM ecoles WHERE id = ?");
        $stmt->execute([$school_id]);
        $school = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$school) {
            header('Location: maintenance.php?error=Ecole introuvable');
            exit;
        }

        $new_status = ((int)$school['actif'] === 1) ? 0 : 1;
        $stmt_upd = $pdo->prepare("UPDATE ecoles SET actif = ? WHERE id = ?");
        $stmt_upd->execute([$new_status, $school_id]);

        $status_label = $new_status ? 'activee' : 'desactivee';
        log_action('TOGGLE_SCHOOL_STATUS', $school['nom'], 'Statut=' . $status_label);

        header('Location: maintenance.php?success=' . urlencode("Ecole '{$school['nom']}' $status_label."));
        exit;
    } catch (Exception $e) {
        header('Location: maintenance.php?error=' . urlencode('Erreur lors de la mise a jour de l ecole : ' . $e->getMessage()));
        exit;
    }
}

if ($action === 'reset_password') {
    $uid = (int)$_POST['user_id'];
    $new_pass = $_POST['new_password'];
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT username FROM utilisateurs WHERE id = ?");
    $stmt->execute([$uid]);
    $u = $stmt->fetch();
    
    if ($u) {
        $stmt_upd = $pdo->prepare("UPDATE utilisateurs SET password_hash = ? WHERE id = ?");
        $stmt_upd->execute([$hash, $uid]);
        
        log_action('RESET_PASSWORD', $u['username']);
        header('Location: maintenance.php?success=Mot de passe de ' . $u['username'] . ' réinitialisé.');
    } else {
        header('Location: maintenance.php?error=Utilisateur introuvable');
    }
    exit;
}

// ==================== ACTION 6 : SANTÉ & INTÉGRITÉ ====================
if ($action === 'run_integrity_check') {
    try {
        $issues = [];
        
        // 1. Notes orphelines (élève n'existe plus)
        $stmt1 = $pdo->query("SELECT COUNT(*) FROM notes n LEFT JOIN eleves e ON n.eleve_id = e.id WHERE e.id IS NULL");
        if ($count = $stmt1->fetchColumn()) $issues[] = "$count notes orphelines détectées.";
        
        // 2. Classes sans enseignant
        $stmt2 = $pdo->query("SELECT COUNT(*) FROM classes WHERE enseignant_id IS NULL OR enseignant_id = 0");
        if ($count = $stmt2->fetchColumn()) $issues[] = "$count classes n'ont pas d'enseignant affecté.";
        
        // 3. Paiements orphelins (élève n'existe plus)
        $stmt3 = $pdo->query("SELECT COUNT(*) FROM finance_paiements p LEFT JOIN eleves e ON p.eleve_id = e.id WHERE p.eleve_id IS NOT NULL AND e.id IS NULL");
        if ($count = $stmt3->fetchColumn()) $issues[] = "$count paiements liés à des élèves supprimés.";

        if (empty($issues)) {
            header('Location: maintenance.php?success=Aucune anomalie d\'intégrité détectée.');
        } else {
            header('Location: maintenance.php?error=' . urlencode('Anomalies détectées : ' . implode(' ', $issues)));
        }
    } catch (Exception $e) {
        header('Location: maintenance.php?error=' . urlencode('Erreur lors du check : ' . $e->getMessage()));
    }
    log_action('RUN_INTEGRITY_CHECK');
    exit;
}

// ==================== action : ANALYSE DES FICHIERS LOURDS (PYTHON) ====================
if ($action === 'run_scanner') {
    // Vérification de sécurité renforcée (Le orchestrateur de qualité demande une vérification Admin)
    if ($role !== 'Concepteur') {
        header('Location: maintenance.php?error=Accès refusé : Droits insuffisants.');
        exit;
    }

    $script_path = __DIR__ . '/maintenance/scan_heavy_files.py';
    if (!file_exists($script_path)) {
        header('Location: maintenance.php?error=Script Python introuvable.');
        exit;
    }

    // Exécution du script Python
    // On spécifie le chemin complet de l'exécutable Python (nécessaire pour l'environnement Apache/WAMP)
    $python_path = 'python';
    $command = escapeshellarg($python_path) . " " . escapeshellarg($script_path) . " 2>&1";
    exec($command, $output, $return_var);

    if ($return_var === 0) {
        log_action('RUN_PYTHON_SCANNER', 'Analyse du poids des fichiers www/', 'Succès - Rapport PDF généré');
        header('Location: maintenance.php?success=Analyse terminée. Rapport PDF généré avec succès.');
    } else {
        // Capturer les dernières lignes de l'output pour le message d'erreur
        $error_detail = !empty($output) ? implode(' | ', array_slice($output, -3)) : 'Aucune sortie du script.';
        log_action('RUN_PYTHON_SCANNER', 'Analyse du poids des fichiers www/', 'Erreur code: ' . $return_var . ' - ' . $error_detail);
        
        // Encoder l'erreur pour l'URL
        $url_error = urlencode("Erreur Python (Code $return_var) : " . $error_detail);
        header('Location: maintenance.php?error=' . $url_error);
    }
    exit;
}

// ==================== ACTION 7 : CONFIGURATION SYSTÈME ====================
if ($action === 'save_system_config') {
    $configs = [
        'school_name' => $_POST['school_name'] ?? 'GESCO-BF',
        'school_contact' => $_POST['school_contact'] ?? '',
        'school_address' => $_POST['school_address'] ?? '',
        'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0'
    ];
    
    try {
        $pdo->beginTransaction();
        foreach ($configs as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO config_systeme (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = ?");
            $stmt->execute([$key, $val, $val]);
        }
        $pdo->commit();
        log_action('UPDATE_SYSTEM_CONFIG');
        header('Location: maintenance.php?success=Configuration mise à jour.');
    } catch (Exception $e) {
        $pdo->rollBack();
        header('Location: maintenance.php?error=' . urlencode($e->getMessage()));
    }
    exit;
}

if ($action === 'update_permissions') {
    $droits = $_POST['droits'] ?? [];
    $modules = [
        'gestion_eleves', 'gestion_classes', 'gestion_finances',
        'gestion_notes', 'gestion_enseignants', 'parametres_generaux',
        'acces_analytique', 'passage_automatique'
    ];

    try {
        $pdo->beginTransaction();
        foreach ($modules as $mod) {
            $actif = isset($droits[$mod]) ? 1 : 0;
            $stmt = $pdo->prepare("INSERT INTO config_droits (role_cible, module_code, actif)
                                   VALUES ('Administrateur', ?, ?)
                                   ON DUPLICATE KEY UPDATE actif = ?");
            $stmt->execute([$mod, $actif, $actif]);
        }
        $pdo->commit();
        log_action('UPDATE_PERMISSIONS', 'Administrateur');
        header('Location: maintenance.php?success=Permissions mises à jour.');
    } catch (Exception $e) {
        $pdo->rollBack();
        header('Location: maintenance.php?error=' . urlencode($e->getMessage()));
    }
    exit;
}

if ($action === 'add_user') {
    $username = trim($_POST['username']);
    $role_p = $_POST['role'];
    $pass = $_POST['password'];
    
    // Vérifier si l'utilisateur existe déjà
    $stmt_check = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ?");
    $stmt_check->execute([$username]);
    if ($stmt_check->fetch()) {
        header('Location: maintenance.php?error=Cet identifiant existe déjà.');
        exit;
    }
    
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role) VALUES (?, ?, ?)");
    if ($stmt->execute([$username, $hash, $role_p])) {
        log_action('ADD_USER', $username, 'Role: ' . $role_p);
        header('Location: maintenance.php?success=Utilisateur créé avec succès.');
    } else {
        header('Location: maintenance.php?error=Erreur lors de la création.');
    }
    exit;
}

// Si aucune action valide
header('Location: maintenance.php?error=Action non reconnue');
exit;

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    log_action('MAINTENANCE_ERROR', $action ?? 'unknown', $e->getMessage());
    header('Location: maintenance.php?error=' . urlencode('Erreur fatale : ' . $e->getMessage()));
    exit;
}
?>

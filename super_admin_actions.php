<?php
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';
require 'src/services/MaintenanceService.php';

// Security: Only Super Admins can access
if (!isset($_SESSION['is_super_admin']) || $_SESSION['is_super_admin'] != 1) {
    header('Location: dashboard.php?error=Accès refusé');
    exit;
}

$maintenanceService = new MaintenanceService($pdo);
$action = $_POST['action'] ?? '';

try {
    if ($action == 'backup_db') {
        $description = $_POST['description'] ?? null;
        $result = $maintenanceService->backupDatabase($description, 'manual', $_SESSION['user_id']);
        
        log_action('SUPER_ADMIN_BACKUP_DB', $result['filename'], json_encode($result));
        
        header('Location: super_admin_maintenance.php?success=' . urlencode(
            'Backup créé: ' . $result['filename'] . ' (' . $result['size_mb'] . ' MB)'
        ));

    } elseif ($action == 'optimize_db') {
        $tables = $maintenanceService->optimizeDatabase();
        
        log_action('SUPER_ADMIN_OPTIMIZE_DB', null, count($tables) . ' tables optimisées');
        
        header('Location: super_admin_maintenance.php?success=' . urlencode(
            count($tables) . ' tables optimisées avec succès'
        ));

    } elseif ($action == 'clear_cache') {
        $cleared = $maintenanceService->clearCache();
        
        log_action('SUPER_ADMIN_CLEAR_CACHE', null, json_encode($cleared));
        
        header('Location: super_admin_maintenance.php?success=' . urlencode(
            'Cache vidé: ' . implode(', ', $cleared)
        ));

    } elseif ($action == 'reset_app') {
        $confirm = $_POST['confirm'] ?? '';
        
        if ($confirm !== 'CONFIRMER') {
            header('Location: super_admin_maintenance.php?error=' . urlencode(
                'Veuillez taper CONFIRMER pour valider la réinitialisation'
            ));
            exit;
        }

        $result = $maintenanceService->resetApplication($_SESSION['user_id']);
        
        log_action('SUPER_ADMIN_RESET_APP', null, 'Backup: ' . $result['backup']['filename']);
        
        header('Location: super_admin_maintenance.php?success=' . urlencode(
            'Application réinitialisée. Backup créé: ' . $result['backup']['filename']
        ));

    } elseif ($action == 'cleanup_old_data') {
        $days = (int)($_POST['days'] ?? 90);
        $deleted = $maintenanceService->cleanupOldData($days);
        
        log_action('SUPER_ADMIN_CLEANUP_DATA', null, json_encode($deleted));
        
        $total = array_sum($deleted);
        header('Location: super_admin_maintenance.php?success=' . urlencode(
            $total . ' enregistrements supprimés (>' . $days . ' jours)'
        ));

    } elseif ($action == 'toggle_school_status') {
        $school_id = (int)($_POST['school_id'] ?? 0);
        if ($school_id <= 0) {
            throw new Exception('Ecole invalide');
        }

        $stmt = $pdo->prepare("SELECT id, nom, actif FROM ecoles WHERE id = ?");
        $stmt->execute([$school_id]);
        $school = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$school) {
            throw new Exception('Ecole introuvable');
        }

        $new_status = ((int)$school['actif'] === 1) ? 0 : 1;
        $stmt_update = $pdo->prepare("UPDATE ecoles SET actif = ? WHERE id = ?");
        $stmt_update->execute([$new_status, $school_id]);

        $status_label = $new_status ? 'activee' : 'desactivee';
        log_action('SUPER_ADMIN_TOGGLE_SCHOOL_STATUS', $school['nom'], 'Statut=' . $status_label);

        header('Location: super_admin_maintenance.php?success=' . urlencode(
            "Ecole '{$school['nom']}' $status_label."
        ));

    } else {
        throw new Exception('Action non reconnue');
    }

} catch (Exception $e) {
    log_action('SUPER_ADMIN_ERROR', $action, $e->getMessage());
    
    header('Location: super_admin_maintenance.php?error=' . urlencode(
        'Erreur: ' . $e->getMessage()
    ));
}

exit;

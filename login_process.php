<?php
session_start(); 
require 'config/db.php';
require 'includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM utilisateurs WHERE username = ?');
    $stmt->execute([$_POST['username']]);
    $user = $stmt->fetch();
    if ($user && password_verify($_POST['password'], $user['password_hash'])) {
        // Fix: Regenerate session ID upon login to prevent session fixation
        session_regenerate_id(true);
        
        if ($user['is_blocked']) {
            log_action('LOGIN_ATTEMPT_BLOCKED', 'User: ' . $_POST['username']);
            header('Location: auth.php?error=Votre compte est bloquÃ©. Contactez le concepteur.');
            exit;
        }
        
        $is_super_admin = (int)($user['is_super_admin'] ?? 0);

        // SaaS guard: refuse login for inactive schools (except Concepteur / Super Admin)
        if ($user['role'] !== 'Concepteur' && $is_super_admin !== 1 && isset($user['ecole_id']) && (int)$user['ecole_id'] > 0) {
            try {
                $stmt_school = $pdo->prepare("SELECT actif FROM ecoles WHERE id = ? LIMIT 1");
                $stmt_school->execute([(int)$user['ecole_id']]);
                $school_active = $stmt_school->fetchColumn();
                if ($school_active !== false && (int)$school_active !== 1) {
                    log_action('LOGIN_BLOCKED_SCHOOL_INACTIVE', 'User: ' . $_POST['username'], 'ecole_id=' . (int)$user['ecole_id']);
                    header('Location: auth.php?error=Votre ecole est desactivee. Contactez le support.');
                    exit;
                }

                $stmt_sub = $pdo->prepare("
                    SELECT COALESCE(subscription_status, 'active') AS subscription_status,
                           trial_ends_at,
                           subscription_ends_at
                    FROM saas_school_settings
                    WHERE ecole_id = ?
                    LIMIT 1
                ");
                $stmt_sub->execute([(int)$user['ecole_id']]);
                $sub = $stmt_sub->fetch(PDO::FETCH_ASSOC);
                $sub_status = (string)($sub['subscription_status'] ?? 'active');
                $today = date('Y-m-d');
                $trial_valid = (!empty($sub['trial_ends_at']) && (string)$sub['trial_ends_at'] >= $today);
                $subscription_valid = (!empty($sub['subscription_ends_at']) && (string)$sub['subscription_ends_at'] >= $today);

                // Auto-reactivate if status is suspended but dates are now valid
                if ($sub_status === 'suspended' && ($trial_valid || $subscription_valid)) {
                    $new_status = $trial_valid ? 'trial' : 'active';
                    $stmt_reactivate = $pdo->prepare("
                        UPDATE saas_school_settings
                        SET subscription_status = ?
                        WHERE ecole_id = ?
                    ");
                    $stmt_reactivate->execute([$new_status, (int)$user['ecole_id']]);
                    $sub_status = $new_status;
                }

                $trial_ended = ($sub_status === 'trial' && !empty($sub['trial_ends_at']) && (string)$sub['trial_ends_at'] < $today);
                $subscription_ended = (!empty($sub['subscription_ends_at']) && (string)$sub['subscription_ends_at'] < $today);
                if (in_array($sub_status, ['suspended', 'expired'], true) || $trial_ended || $subscription_ended) {
                    if (($trial_ended || $subscription_ended) && $sub_status !== 'suspended') {
                        $stmt_suspend = $pdo->prepare("
                            UPDATE saas_school_settings
                            SET subscription_status = 'suspended'
                            WHERE ecole_id = ?
                        ");
                        $stmt_suspend->execute([(int)$user['ecole_id']]);
                        $sub_status = 'suspended';
                    }
                    log_action('LOGIN_BLOCKED_SUBSCRIPTION', 'User: ' . $_POST['username'], 'status=' . $sub_status);
                    header('Location: auth.php?error=' . urlencode("Periode d'essai terminee ou abonnement expire. Contactez le support."));
                    exit;
                }
            } catch (Exception $e) {
                // Do not block login on schema mismatch
            }
        }

        $_SESSION['user_id'] = $user['id']; 
        $_SESSION['username'] = $user['username']; 
        $_SESSION['role'] = $user['role'];
        $_SESSION['is_super_admin'] = $is_super_admin;
        $_SESSION['ecole_id'] = isset($user['ecole_id']) ? (int)$user['ecole_id'] : 1;
        if ($user['enseignant_id']) $_SESSION['enseignant_id'] = $user['enseignant_id'];
        
        log_action('LOGIN_SUCCESS');

        // Redirection selon le rÃ´le
        if ($user['role'] === 'Concepteur') {
            header('Location: maintenance.php');
        } else {
            header('Location: dashboard.php');
        }
    } else { 
        log_action('LOGIN_FAILURE', 'Username: ' . $_POST['username']);
        header('Location: auth.php?error=Identifiants incorrects.'); 
    }
}
?>

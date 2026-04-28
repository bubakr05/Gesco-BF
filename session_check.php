<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: auth.php?error=Veuillez vous connecter.'); exit; }
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];
$is_super_admin = $_SESSION['is_super_admin'] ?? 0;

require_once 'config/db.php';
require_once 'includes/functions.php';

// Security Headers
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: https://errors.infinityfree.net;");

// Initialize CSRF Token for authenticated session
get_csrf_token();

function table_has_column(PDO $pdo, $table, $column) {
    static $cache = [];
    $key = $table . '.' . $column;
    if (isset($cache[$key])) {
        return $cache[$key];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT 1
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
            LIMIT 1
        ");
        $stmt->execute([$table, $column]);
        $cache[$key] = (bool)$stmt->fetchColumn();
    } catch (Exception $e) {
        $cache[$key] = false;
    }

    return $cache[$key];
}

function tenant_scope_sql($alias, $table, &$params, $ecole_id) {
    global $pdo;
    if (!$ecole_id || !table_has_column($pdo, $table, 'ecole_id')) {
        return '';
    }
    $params[] = (int)$ecole_id;
    return " AND {$alias}.ecole_id = ?";
}

function build_default_school_year() {
    $year_now = (int)date('Y');
    $month_now = (int)date('n');
    // Convention: annee scolaire d'octobre a juillet
    $start_year = ($month_now >= 10) ? $year_now : ($year_now - 1);
    $end_year = $start_year + 1;
    return [
        'libelle' => $start_year . '-' . $end_year,
        'date_debut' => $start_year . '-10-01',
        'date_fin' => $end_year . '-07-15'
    ];
}

if (!isset($_SESSION['ecole_id'])) {
    $_SESSION['ecole_id'] = 1;
    if (table_has_column($pdo, 'utilisateurs', 'ecole_id')) {
        $stmt_user = $pdo->prepare('SELECT ecole_id FROM utilisateurs WHERE id = ? LIMIT 1');
        $stmt_user->execute([$user_id]);
        $db_ecole_id = (int)($stmt_user->fetchColumn() ?: 1);
        $_SESSION['ecole_id'] = $db_ecole_id > 0 ? $db_ecole_id : 1;
    }
}
$ecole_id = (int)$_SESSION['ecole_id'];

// SaaS guard: block active session if school is inactive (except Concepteur / Super Admin)
if ($role !== 'Concepteur' && (int)$is_super_admin !== 1 && $ecole_id > 0 && table_has_column($pdo, 'ecoles', 'actif')) {
    try {
        $stmt_school_active = $pdo->prepare('SELECT actif FROM ecoles WHERE id = ? LIMIT 1');
        $stmt_school_active->execute([$ecole_id]);
        $school_active = $stmt_school_active->fetchColumn();
        if ($school_active !== false && (int)$school_active !== 1) {
            session_unset();
            session_destroy();
            header('Location: auth.php?error=Votre ecole est desactivee. Connexion suspendue.');
            exit;
        }

        if (table_has_column($pdo, 'saas_school_settings', 'ecole_id')) {
            $stmt_sub = $pdo->prepare("
                SELECT COALESCE(subscription_status, 'active') AS subscription_status,
                       trial_ends_at,
                       subscription_ends_at
                FROM saas_school_settings
                WHERE ecole_id = ?
                LIMIT 1
            ");
            $stmt_sub->execute([$ecole_id]);
            $sub = $stmt_sub->fetch(PDO::FETCH_ASSOC);
            $sub_status = (string)($sub['subscription_status'] ?? 'active');
            $today = date('Y-m-d');
            $trial_valid = (!empty($sub['trial_ends_at']) && (string)$sub['trial_ends_at'] >= $today);
            $subscription_valid = (!empty($sub['subscription_ends_at']) && (string)$sub['subscription_ends_at'] >= $today);

            // Auto-reactivate if status is suspended but dates are valid again
            if ($sub_status === 'suspended' && ($trial_valid || $subscription_valid)) {
                $new_status = $trial_valid ? 'trial' : 'active';
                $stmt_reactivate = $pdo->prepare("
                    UPDATE saas_school_settings
                    SET subscription_status = ?
                    WHERE ecole_id = ?
                ");
                $stmt_reactivate->execute([$new_status, $ecole_id]);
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
                    $stmt_suspend->execute([$ecole_id]);
                    $sub_status = 'suspended';
                }
                session_unset();
                session_destroy();
                header('Location: auth.php?error=' . urlencode("Periode d'essai terminee ou abonnement expire. Acces suspendu."));
                exit;
            }
        }
    } catch (Exception $e) {
        // Ignore if schema is not fully migrated
    }
}

// Re-synchronise l'enseignant courant avec l'ecole active.
// Evite les listes de classes vides apres changement d'ecole.
if ($role === 'Enseignant') {
    $sql_teacher = 'SELECT enseignant_id FROM utilisateurs WHERE id = ?';
    $params_teacher = [$user_id];
    if (table_has_column($pdo, 'utilisateurs', 'ecole_id')) {
        $sql_teacher .= ' AND ecole_id = ?';
        $params_teacher[] = $ecole_id;
    }
    $sql_teacher .= ' LIMIT 1';
    $stmt_teacher = $pdo->prepare($sql_teacher);
    $stmt_teacher->execute($params_teacher);
    $teacher_id = (int)($stmt_teacher->fetchColumn() ?: 0);

    if ($teacher_id > 0) {
        $_SESSION['enseignant_id'] = $teacher_id;
    } else {
        unset($_SESSION['enseignant_id']);
    }
}

// Garantit qu'une annee est active pour l'ecole courante.
// Si aucune n'est active, on active automatiquement la plus recente.
$sql_act = 'SELECT id FROM annees_scolaires WHERE active = 1';
$params_act = [];
$sql_act .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_act, $ecole_id);
$sql_act .= ' LIMIT 1';
$stmt_act = $pdo->prepare($sql_act);
$stmt_act->execute($params_act);
$active_annee_id = (int)($stmt_act->fetchColumn() ?: 0);

if ($active_annee_id <= 0) {
    $sql_last = 'SELECT id FROM annees_scolaires WHERE 1=1';
    $params_last = [];
    $sql_last .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_last, $ecole_id);
    $sql_last .= ' ORDER BY date_debut DESC, id DESC LIMIT 1';
    $stmt_last = $pdo->prepare($sql_last);
    $stmt_last->execute($params_last);
    $latest_annee_id = (int)($stmt_last->fetchColumn() ?: 0);

    if ($latest_annee_id > 0) {
        try {
            $pdo->beginTransaction();
            if (table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
                $pdo->prepare('UPDATE annees_scolaires SET active = 0 WHERE ecole_id = ?')->execute([$ecole_id]);
                $pdo->prepare('UPDATE annees_scolaires SET active = 1 WHERE id = ? AND ecole_id = ?')->execute([$latest_annee_id, $ecole_id]);
            } else {
                $pdo->exec('UPDATE annees_scolaires SET active = 0');
                $pdo->prepare('UPDATE annees_scolaires SET active = 1 WHERE id = ?')->execute([$latest_annee_id]);
            }
            $pdo->commit();
            $active_annee_id = $latest_annee_id;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    } else {
        // Nouvelle ecole sans annee: creation automatique de l'annee en cours
        $defaults = build_default_school_year();
        try {
            $pdo->beginTransaction();

            if (table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
                $stmt_insert = $pdo->prepare("
                    INSERT INTO annees_scolaires (libelle, date_debut, date_fin, active, ecole_id)
                    VALUES (?, ?, ?, 1, ?)
                ");
                try {
                    $stmt_insert->execute([$defaults['libelle'], $defaults['date_debut'], $defaults['date_fin'], $ecole_id]);
                } catch (Exception $e) {
                    // Fallback si contrainte UNIQUE globale sur libelle
                    $label_alt = $defaults['libelle'] . '-E' . $ecole_id;
                    $stmt_insert->execute([$label_alt, $defaults['date_debut'], $defaults['date_fin'], $ecole_id]);
                }
            } else {
                $stmt_insert = $pdo->prepare("
                    INSERT INTO annees_scolaires (libelle, date_debut, date_fin, active)
                    VALUES (?, ?, ?, 1)
                ");
                $stmt_insert->execute([$defaults['libelle'], $defaults['date_debut'], $defaults['date_fin']]);
            }

            $active_annee_id = (int)$pdo->lastInsertId();
            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }
}

// --- LOGIQUE DE SELECTION DE L'ANNEE SCOLAIRE ---
if (!isset($_SESSION['selected_annee_id']) || !(int)$_SESSION['selected_annee_id']) {
    $_SESSION['selected_annee_id'] = $active_annee_id > 0 ? $active_annee_id : null;
}

if (isset($_GET['set_annee'])) {
    $new_annee = (int)$_GET['set_annee'];
    $sql_check = 'SELECT id FROM annees_scolaires WHERE id = ?';
    $params_check = [$new_annee];
    $sql_check .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_check, $ecole_id);
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute($params_check);
    if ($stmt_check->fetch()) {
        $_SESSION['selected_annee_id'] = $new_annee;
    }

    $keep_params = $_GET;
    unset($keep_params['set_annee']);
    $base_url = strtok($_SERVER["REQUEST_URI"], '?');
    $clean_url = $base_url;
    if (!empty($keep_params)) {
        $clean_url .= '?' . http_build_query($keep_params);
    }
    header("Location: $clean_url");
    exit;
}

$selected_annee_id = $_SESSION['selected_annee_id'];

if ($selected_annee_id) {
    $sql_sel = 'SELECT id FROM annees_scolaires WHERE id = ?';
    $params_sel = [$selected_annee_id];
    $sql_sel .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_sel, $ecole_id);
    $stmt_sel = $pdo->prepare($sql_sel);
    $stmt_sel->execute($params_sel);
    if (!$stmt_sel->fetchColumn()) {
        $_SESSION['selected_annee_id'] = $active_annee_id > 0 ? $active_annee_id : null;
        $selected_annee_id = $_SESSION['selected_annee_id'];
    }
}

$sql_info = 'SELECT * FROM annees_scolaires WHERE id = ?';
$params_info = [$selected_annee_id];
$sql_info .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_info, $ecole_id);
$stmt_info = $pdo->prepare($sql_info);
$stmt_info->execute($params_info);
$annee_scolaire_info = $stmt_info->fetch();
$is_archive = ($annee_scolaire_info && !$annee_scolaire_info['active']);

global $pdo;
$admin_modules_access = [];
if ($role == 'Administrateur') {
    try {
        $stmt_perm = $pdo->query("SELECT module_code, enabled_for_admin FROM app_modules");
        $all_mods = $stmt_perm->fetchAll();
        foreach ($all_mods as $row) {
            $admin_modules_access[$row['module_code']] = (bool)$row['enabled_for_admin'];
        }
    } catch (Exception $e) {
    }
}

function can_access($module_code) {
    global $role, $admin_modules_access, $is_super_admin;
    if ($is_super_admin == 1) {
        return true;
    }
    if ($role === 'Concepteur') {
        return true;
    }
    if ($role === 'Administrateur') {
        return $admin_modules_access[$module_code] ?? true;
    }
    return true;
}
?>

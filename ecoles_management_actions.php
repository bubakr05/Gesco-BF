<?php
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';

// Access: Super Admin or Concepteur only
if (!(isset($_SESSION['is_super_admin']) && (int)$_SESSION['is_super_admin'] === 1) && $role !== 'Concepteur') {
    header('Location: dashboard.php?error=Acces refuse');
    exit;
}

function mgmt_table_exists(PDO $pdo, $table_name) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table_name]);
    return (bool)$stmt->fetchColumn();
}

function mgmt_column_exists(PDO $pdo, $table_name, $column_name) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table_name, $column_name]);
    return (bool)$stmt->fetchColumn();
}

function mgmt_is_auto_increment(PDO $pdo, $table_name, $column_name) {
    $stmt = $pdo->prepare("
        SELECT EXTRA
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table_name, $column_name]);
    $extra = (string)($stmt->fetchColumn() ?: '');
    return stripos($extra, 'auto_increment') !== false;
}

function mgmt_next_table_id(PDO $pdo, $table_name, $id_column = 'id') {
    $allowed_tables = ['ecole_info', 'utilisateurs', 'ecoles', 'classes', 'eleves', 'enseignants'];
    if (!in_array($table_name, $allowed_tables, true)) {
        throw new Exception("Table non autorisee pour auto-incrémentation manuelle.");
    }
    $stmt = $pdo->query("SELECT COALESCE(MAX($id_column), 0) + 1 FROM $table_name");
    return (int)$stmt->fetchColumn();
}

function ensure_saas_school_settings_table(PDO $pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS saas_school_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ecole_id INT NOT NULL,
            plan_name VARCHAR(50) NOT NULL DEFAULT 'Starter',
            max_eleves INT NOT NULL DEFAULT 500,
            max_admins INT NOT NULL DEFAULT 3,
            max_enseignants INT NOT NULL DEFAULT 50,
            storage_quota_mb INT NOT NULL DEFAULT 1024,
            subscription_status VARCHAR(30) NOT NULL DEFAULT 'active',
            trial_ends_at DATE NULL,
            subscription_ends_at DATE NULL,
            notes TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_saas_school_settings_ecole (ecole_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function mgmt_count_for_school(PDO $pdo, $table_name, $school_id) {
    if (!mgmt_column_exists($pdo, $table_name, 'ecole_id')) {
        return 0;
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table_name} WHERE ecole_id = ?");
    $stmt->execute([(int)$school_id]);
    return (int)$stmt->fetchColumn();
}

$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token('ecoles_management.php');
}

try {
    if (!mgmt_table_exists($pdo, 'ecoles')) {
        throw new Exception("Le mode multi-ecole n'est pas actif.");
    }

    if ($action === 'toggle_school_status') {
        $school_id = (int)($_POST['school_id'] ?? 0);
        if ($school_id <= 0) {
            throw new Exception('Ecole invalide');
        }

        $stmt_school = $pdo->prepare("SELECT id, nom, actif FROM ecoles WHERE id = ?");
        $stmt_school->execute([$school_id]);
        $school = $stmt_school->fetch(PDO::FETCH_ASSOC);
        if (!$school) {
            throw new Exception('Ecole introuvable');
        }

        $new_status = ((int)$school['actif'] === 1) ? 0 : 1;
        $stmt_upd = $pdo->prepare("UPDATE ecoles SET actif = ? WHERE id = ?");
        $stmt_upd->execute([$new_status, $school_id]);

        $status_label = $new_status ? 'activee' : 'desactivee';
        log_action('SAAS_TOGGLE_SCHOOL_STATUS', $school['nom'], 'Statut=' . $status_label);
        header('Location: ecoles_management.php?success=' . urlencode("Ecole '{$school['nom']}' $status_label."));
        exit;
    }

    if ($action === 'save_saas_settings') {
        ensure_saas_school_settings_table($pdo);

        $school_id = (int)($_POST['school_id'] ?? 0);
        $plan_name = trim($_POST['plan_name'] ?? 'Starter');
        $subscription_status = trim($_POST['subscription_status'] ?? 'active');
        $max_eleves = max(0, (int)($_POST['max_eleves'] ?? 500));
        $max_admins = max(0, (int)($_POST['max_admins'] ?? 3));
        $max_enseignants = max(0, (int)($_POST['max_enseignants'] ?? 50));
        $storage_quota_mb = max(0, (int)($_POST['storage_quota_mb'] ?? 1024));
        $trial_ends_at = trim($_POST['trial_ends_at'] ?? '');
        $subscription_ends_at = trim($_POST['subscription_ends_at'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($school_id <= 0) {
            throw new Exception('Ecole invalide');
        }

        $allowed_plans = ['Starter', 'Pro', 'Enterprise'];
        if (!in_array($plan_name, $allowed_plans, true)) {
            throw new Exception('Plan invalide');
        }

        $allowed_status = ['active', 'trial', 'suspended', 'expired'];
        if (!in_array($subscription_status, $allowed_status, true)) {
            throw new Exception('Statut abonnement invalide');
        }

        $stmt_school = $pdo->prepare("SELECT nom FROM ecoles WHERE id = ?");
        $stmt_school->execute([$school_id]);
        $school_name = (string)$stmt_school->fetchColumn();
        if ($school_name === '') {
            throw new Exception('Ecole introuvable');
        }

        $current_admins = 0;
        $current_students = 0;
        $current_teachers = 0;
        if (mgmt_column_exists($pdo, 'utilisateurs', 'ecole_id')) {
            $stmt_admins = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE role = 'Administrateur' AND ecole_id = ?");
            $stmt_admins->execute([$school_id]);
            $current_admins = (int)$stmt_admins->fetchColumn();
        }
        $current_students = mgmt_count_for_school($pdo, 'eleves', $school_id);
        $current_teachers = mgmt_count_for_school($pdo, 'enseignants', $school_id);

        if ($max_admins < $current_admins) {
            throw new Exception("Quota admins trop bas: $current_admins admin(s) existent deja.");
        }
        if ($max_eleves < $current_students) {
            throw new Exception("Quota eleves trop bas: $current_students eleve(s) existent deja.");
        }
        if ($max_enseignants < $current_teachers) {
            throw new Exception("Quota enseignants trop bas: $current_teachers enseignant(s) existent deja.");
        }

        $trial_date = $trial_ends_at !== '' ? $trial_ends_at : null;
        $sub_date = $subscription_ends_at !== '' ? $subscription_ends_at : null;
        $notes_value = $notes !== '' ? $notes : null;
        $today = date('Y-m-d');

        // Auto-reactivation: if dates are valid in the future, do not keep suspended by mistake.
        if ($subscription_status === 'suspended') {
            $trial_valid = ($trial_date !== null && $trial_date >= $today);
            $subscription_valid = ($sub_date !== null && $sub_date >= $today);
            if ($trial_valid || $subscription_valid) {
                $subscription_status = $trial_valid ? 'trial' : 'active';
            }
        }

        $stmt_save = $pdo->prepare("
            INSERT INTO saas_school_settings (
                ecole_id, plan_name, max_eleves, max_admins, max_enseignants, storage_quota_mb,
                subscription_status, trial_ends_at, subscription_ends_at, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                plan_name = VALUES(plan_name),
                max_eleves = VALUES(max_eleves),
                max_admins = VALUES(max_admins),
                max_enseignants = VALUES(max_enseignants),
                storage_quota_mb = VALUES(storage_quota_mb),
                subscription_status = VALUES(subscription_status),
                trial_ends_at = VALUES(trial_ends_at),
                subscription_ends_at = VALUES(subscription_ends_at),
                notes = VALUES(notes)
        ");
        $stmt_save->execute([
            $school_id, $plan_name, $max_eleves, $max_admins, $max_enseignants, $storage_quota_mb,
            $subscription_status, $trial_date, $sub_date, $notes_value
        ]);

        log_action('SAAS_SAVE_SCHOOL_SETTINGS', $school_name, "Plan=$plan_name; status=$subscription_status");
        header('Location: ecoles_management.php?success=' . urlencode("Configuration SaaS mise a jour pour '$school_name'."));
        exit;
    }

    if ($action === 'create_school_admin') {
        $school_id = (int)($_POST['school_id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $confirm_password = (string)($_POST['confirm_password'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($school_id <= 0) {
            throw new Exception('Ecole invalide');
        }
        if ($username === '' || $password === '') {
            throw new Exception('Identifiant et mot de passe obligatoires');
        }
        if ($password !== $confirm_password) {
            throw new Exception('Les mots de passe ne correspondent pas');
        }
        if (strlen($password) < 8) {
            throw new Exception('Mot de passe trop court (min 8 caracteres)');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email invalide');
        }

        $stmt_school = $pdo->prepare("
            SELECT e.nom, e.actif,
                   COALESCE(ss.subscription_status, 'active') AS subscription_status,
                   COALESCE(ss.max_admins, 3) AS max_admins
            FROM ecoles e
            LEFT JOIN saas_school_settings ss ON ss.ecole_id = e.id
            WHERE e.id = ?
            LIMIT 1
        ");
        $stmt_school->execute([$school_id]);
        $school = $stmt_school->fetch(PDO::FETCH_ASSOC);
        if (!$school) {
            throw new Exception('Ecole introuvable');
        }
        $school_name = (string)$school['nom'];
        if ((int)$school['actif'] !== 1) {
            throw new Exception("Impossible de creer un admin: l'ecole est inactive.");
        }
        if (in_array((string)$school['subscription_status'], ['suspended', 'expired'], true)) {
            throw new Exception("Impossible de creer un admin: abonnement {$school['subscription_status']}.");
        }

        if (!mgmt_column_exists($pdo, 'utilisateurs', 'ecole_id')) {
            throw new Exception("Schema multi-ecole incomplet (colonne utilisateurs.ecole_id absente).");
        }

        $stmt_admin_count = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE role = 'Administrateur' AND ecole_id = ?");
        $stmt_admin_count->execute([$school_id]);
        $current_admin_count = (int)$stmt_admin_count->fetchColumn();
        $max_admins = max(0, (int)$school['max_admins']);
        if ($current_admin_count >= $max_admins) {
            throw new Exception("Quota admins atteint ($current_admin_count/$max_admins). Augmentez le quota ou le plan.");
        }

        $stmt_exists = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ? LIMIT 1");
        $stmt_exists->execute([$username]);
        if ($stmt_exists->fetch()) {
            throw new Exception("L'identifiant '$username' existe deja");
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $fields = ['username', 'password_hash', 'role'];
        $placeholders = ['?', '?', "'Administrateur'"];
        $params = [$username, $password_hash];

        if (mgmt_column_exists($pdo, 'utilisateurs', 'is_super_admin')) {
            $fields[] = 'is_super_admin';
            $placeholders[] = '0';
        }
        $fields[] = 'ecole_id';
        $placeholders[] = '?';
        $params[] = $school_id;
        if ($email !== '' && mgmt_column_exists($pdo, 'utilisateurs', 'email')) {
            $fields[] = 'email';
            $placeholders[] = '?';
            $params[] = $email;
        }

        $sql = "INSERT INTO utilisateurs (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt_ins = $pdo->prepare($sql);
        $stmt_ins->execute($params);

        log_action('SAAS_CREATE_SCHOOL_ADMIN', $school_name, "username=$username");
        header('Location: ecoles_management.php?success=' . urlencode("Admin '$username' cree pour l'ecole '$school_name'."));
        exit;
    }

    if ($action === 'create_school') {
        ensure_saas_school_settings_table($pdo);

        $nom_ecole = trim($_POST['nom_ecole'] ?? '');
        $ville = trim($_POST['ville'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $contact_email = trim($_POST['contact_email'] ?? '');

        $admin_username = trim($_POST['admin_username'] ?? '');
        $admin_email = trim($_POST['admin_email'] ?? '');
        $admin_password = (string)($_POST['admin_password'] ?? '');
        $admin_password_confirm = (string)($_POST['admin_password_confirm'] ?? '');

        if ($nom_ecole === '') {
            throw new Exception("Nom de l'ecole obligatoire");
        }

        if ($contact_email !== '' && !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email contact invalide');
        }

        if ($admin_username !== '' || $admin_email !== '' || $admin_password !== '' || $admin_password_confirm !== '') {
            if ($admin_username === '' || $admin_password === '') {
                throw new Exception("Pour creer un admin, identifiant et mot de passe sont obligatoires");
            }
            if ($admin_password !== $admin_password_confirm) {
                throw new Exception('Les mots de passe admin ne correspondent pas');
            }
            if (strlen($admin_password) < 8) {
                throw new Exception('Mot de passe admin trop court (min 8 caracteres)');
            }
            if ($admin_email !== '' && !filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Email admin invalide');
            }
        }

        do {
            $code = 'ECOLE-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            $stmt_code = $pdo->prepare("SELECT id FROM ecoles WHERE code = ? LIMIT 1");
            $stmt_code->execute([$code]);
        } while ($stmt_code->fetch());

        $pdo->beginTransaction();

        $stmt_school = $pdo->prepare("INSERT INTO ecoles (code, nom, ville, actif) VALUES (?, ?, ?, 1)");
        $stmt_school->execute([$code, $nom_ecole, ($ville !== '' ? $ville : null)]);
        $school_id = (int)$pdo->lastInsertId();

        if (mgmt_table_exists($pdo, 'ecole_info') && mgmt_column_exists($pdo, 'ecole_info', 'ecole_id')) {
            $fields = ['ecole_id', 'nom_ecole'];
            $values = [$school_id, $nom_ecole];
            if (mgmt_column_exists($pdo, 'ecole_info', 'id') && !mgmt_is_auto_increment($pdo, 'ecole_info', 'id')) {
                array_unshift($fields, 'id');
                array_unshift($values, mgmt_next_table_id($pdo, 'ecole_info', 'id'));
            }
            if (mgmt_column_exists($pdo, 'ecole_info', 'ville')) { $fields[] = 'ville'; $values[] = ($ville !== '' ? $ville : null); }
            if ($telephone !== '' && mgmt_column_exists($pdo, 'ecole_info', 'telephone')) { $fields[] = 'telephone'; $values[] = $telephone; }
            if ($contact_email !== '') {
                if (mgmt_column_exists($pdo, 'ecole_info', 'contact_email')) { $fields[] = 'contact_email'; $values[] = $contact_email; }
                elseif (mgmt_column_exists($pdo, 'ecole_info', 'email')) { $fields[] = 'email'; $values[] = $contact_email; }
            }
            $ph = implode(',', array_fill(0, count($fields), '?'));
            $stmt_info = $pdo->prepare("INSERT INTO ecole_info (" . implode(',', $fields) . ") VALUES ($ph)");
            $stmt_info->execute($values);
        }

        $stmt_set = $pdo->prepare("
            INSERT INTO saas_school_settings (ecole_id, plan_name, max_eleves, max_admins, max_enseignants, storage_quota_mb, subscription_status)
            VALUES (?, 'Starter', 500, 3, 50, 1024, 'trial')
        ");
        $stmt_set->execute([$school_id]);

        $admin_created = '';
        if ($admin_username !== '' && $admin_password !== '') {
            $stmt_exists = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ? LIMIT 1");
            $stmt_exists->execute([$admin_username]);
            if ($stmt_exists->fetch()) {
                throw new Exception("L'identifiant admin '$admin_username' existe deja");
            }

            $password_hash = password_hash($admin_password, PASSWORD_DEFAULT);
            $fields = ['username', 'password_hash', 'role'];
            $placeholders = ['?', '?', "'Administrateur'"];
            $params = [$admin_username, $password_hash];

            if (mgmt_column_exists($pdo, 'utilisateurs', 'is_super_admin')) { $fields[] = 'is_super_admin'; $placeholders[] = '0'; }
            if (mgmt_column_exists($pdo, 'utilisateurs', 'ecole_id')) { $fields[] = 'ecole_id'; $placeholders[] = '?'; $params[] = $school_id; }
            if ($admin_email !== '' && mgmt_column_exists($pdo, 'utilisateurs', 'email')) { $fields[] = 'email'; $placeholders[] = '?'; $params[] = $admin_email; }

            $stmt_admin = $pdo->prepare("INSERT INTO utilisateurs (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")");
            $stmt_admin->execute($params);
            $admin_created = $admin_username;
        }

        $pdo->commit();

        log_action('SAAS_CREATE_SCHOOL', $nom_ecole, "code=$code" . ($admin_created !== '' ? "; admin=$admin_created" : ''));
        header('Location: ecoles_management.php?success=' . urlencode("Ecole '$nom_ecole' creee avec succes."));
        exit;
    }

    throw new Exception('Action non reconnue');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    log_action('SAAS_SCHOOL_MANAGEMENT_ERROR', $action, $e->getMessage());
    header('Location: ecoles_management.php?error=' . urlencode($e->getMessage()));
    exit;
}

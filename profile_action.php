<?php
require 'session_check.php';
require 'config/db.php';

function profile_is_auto_increment(PDO $pdo, $table, $column) {
    $stmt = $pdo->prepare("
        SELECT EXTRA
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table, $column]);
    $extra = (string)($stmt->fetchColumn() ?: '');
    return stripos($extra, 'auto_increment') !== false;
}

function profile_next_id(PDO $pdo, $table, $idColumn = 'id') {
    $stmt = $pdo->query("SELECT COALESCE(MAX({$idColumn}), 0) + 1 FROM {$table}");
    return (int)$stmt->fetchColumn();
}

if (($_POST['action'] ?? '') != 'update_profile') {
    header('Location: profil.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) {
        throw new Exception("Utilisateur introuvable.");
    }

    if (!password_verify($_POST['current_password'] ?? '', $user['password_hash'])) {
        throw new Exception("Mot de passe actuel incorrect.");
    }

    $sql = 'UPDATE utilisateurs SET username = ?';
    $params = [trim($_POST['username'] ?? '')];

    if ($params[0] === '') {
        throw new Exception("Nom d'utilisateur obligatoire.");
    }

    if (table_has_column($pdo, 'utilisateurs', 'email')) {
        $user_email = trim($_POST['user_email'] ?? '');
        if ($user_email !== '' && !filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Email du compte invalide.");
        }
        $sql .= ', email = ?';
        $params[] = ($user_email !== '' ? $user_email : null);
    }

    if (!empty($_POST['new_password'])) {
        if (($_POST['new_password'] ?? '') != ($_POST['confirm_password'] ?? '')) {
            throw new Exception("Mots de passe differents.");
        }
        $sql .= ', password_hash = ?';
        $params[] = password_hash($_POST['new_password'], PASSWORD_BCRYPT);
    }

    $sql .= ' WHERE id = ?';
    $params[] = $user_id;
    $pdo->prepare($sql)->execute($params);
    $_SESSION['username'] = trim($_POST['username']);

    if (($role === 'Administrateur' || $role === 'Concepteur') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
        $contact_phone = trim($_POST['contact_phone'] ?? '');
        $contact_email = trim($_POST['contact_email'] ?? '');

        // Pre-emptive check for duplicate school phone
        if ($contact_phone !== '') {
            $check_tel = $pdo->prepare("SELECT nom_ecole FROM ecole_info WHERE telephone = ? AND ecole_id != ? LIMIT 1");
            $check_tel->execute([$contact_phone, $ecole_id]);
            $existing_school = $check_tel->fetchColumn();
            if ($existing_school) {
                throw new Exception("Le numéro de téléphone '$contact_phone' est déjà utilisé par l'école '$existing_school'.");
            }
        }

        if ($contact_email !== '' && !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Email ecole invalide.");
        }

        $email_col = null;
        if (table_has_column($pdo, 'ecole_info', 'contact_email')) {
            $email_col = 'contact_email';
        } elseif (table_has_column($pdo, 'ecole_info', 'email')) {
            $email_col = 'email';
        }

        $stmt_ck = $pdo->prepare('SELECT id FROM ecole_info WHERE ecole_id = ? LIMIT 1');
        $stmt_ck->execute([$ecole_id]);
        $has_row = $stmt_ck->fetchColumn();

        if ($has_row) {
            $sql_ec = 'UPDATE ecole_info SET telephone = ?';
            $params_ec = [($contact_phone !== '' ? $contact_phone : null)];
            if ($email_col) {
                $sql_ec .= ', ' . $email_col . ' = ?';
                $params_ec[] = ($contact_email !== '' ? $contact_email : null);
            }
            $sql_ec .= ' WHERE ecole_id = ?';
            $params_ec[] = $ecole_id;
            $pdo->prepare($sql_ec)->execute($params_ec);
        } else {
            $fields = ['ecole_id', 'nom_ecole', 'telephone'];
            $values = [$ecole_id, 'ECOLE', ($contact_phone !== '' ? $contact_phone : null)];
            if ($email_col) {
                $fields[] = $email_col;
                $values[] = ($contact_email !== '' ? $contact_email : null);
            }
            if (table_has_column($pdo, 'ecole_info', 'id') && !profile_is_auto_increment($pdo, 'ecole_info', 'id')) {
                array_unshift($fields, 'id');
                array_unshift($values, profile_next_id($pdo, 'ecole_info', 'id'));
            }
            $sql_ins = 'INSERT INTO ecole_info (' . implode(',', $fields) . ') VALUES (' . implode(',', array_fill(0, count($fields), '?')) . ')';
            $pdo->prepare($sql_ins)->execute($values);
        }
    }

    header('Location: profil.php?success=Mis a jour.');
} catch (Exception $e) {
    header('Location: profil.php?error=' . urlencode($e->getMessage()));
}
exit;
?>

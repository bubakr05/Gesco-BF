<?php
session_start();
require 'config/db.php';

function table_exists(PDO $pdo, $table) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
}

function column_exists(PDO $pdo, $table, $column) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table, $column]);
    return (bool)$stmt->fetchColumn();
}

function is_auto_increment(PDO $pdo, $table, $column) {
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

function next_table_id(PDO $pdo, $table, $idColumn = 'id') {
    $stmt = $pdo->query("SELECT COALESCE(MAX({$idColumn}), 0) + 1 FROM {$table}");
    return (int)$stmt->fetchColumn();
}

function redirect_error($msg) {
    header('Location: auth.php?signup_error=' . urlencode($msg));
    exit;
}

function generate_username(PDO $pdo, $nom_ecole) {
    $base = strtolower(trim($nom_ecole));
    $base = preg_replace('/[^a-z0-9]+/i', '_', $base);
    $base = trim($base, '_');
    if ($base === '') {
        $base = 'ecole';
    }
    $base = substr($base, 0, 20);

    do {
        $candidate = 'admin_' . $base . '_' . random_int(100, 999);
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ? LIMIT 1");
        $stmt->execute([$candidate]);
    } while ($stmt->fetch());

    return $candidate;
}

function generate_password($length = 12) {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
    $max = strlen($alphabet) - 1;
    $pwd = '';
    for ($i = 0; $i < $length; $i++) {
        $pwd .= $alphabet[random_int(0, $max)];
    }
    return $pwd;
}

function send_access_email($toEmail, $nomEcole, $username, $plainPassword) {
    $subject = 'Vos acces GESCO-BF';
    $message = "Bonjour,\n\nVotre ecole \"$nomEcole\" a ete creee.\n\n";
    $message .= "Identifiant: $username\n";
    $message .= "Mot de passe temporaire: $plainPassword\n\n";
    $message .= "Connexion: http://localhost/gesco-multi/auth.php\n";
    $message .= "Veuillez changer vos acces dans votre profil apres connexion.\n\n";
    $message .= "Equipe GESCO-BF";

    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    $headers[] = 'From: no-reply@gesco-bf.local';

    return @mail($toEmail, $subject, $message, implode("\r\n", $headers));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_error('Requete invalide.');
}

$nom_ecole = trim($_POST['nom_ecole'] ?? '');
$ville = trim($_POST['ville'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($nom_ecole === '' || $telephone === '' || $email === '') {
    redirect_error('Veuillez remplir tous les champs obligatoires.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_error('Adresse email invalide.');
}
if (!preg_match('/^[0-9+\s().-]{6,50}$/', $telephone)) {
    redirect_error('Numero de telephone invalide.');
}

if (!table_exists($pdo, 'ecoles') || !column_exists($pdo, 'utilisateurs', 'ecole_id')) {
    redirect_error('Le mode multi-ecole n est pas actif. Lancez run_multi_ecole_migration.php puis reessayez.');
}

$email_exists_sql = "SELECT id FROM ecole_info WHERE ";
$email_exists_params = [];
if (column_exists($pdo, 'ecole_info', 'contact_email')) {
    $email_exists_sql .= "contact_email = ?";
    $email_exists_params[] = $email;
} else {
    $email_exists_sql .= "1 = 0";
}

try {
    if (column_exists($pdo, 'ecole_info', 'contact_email')) {
        $stmt_mail = $pdo->prepare($email_exists_sql . " LIMIT 1");
        $stmt_mail->execute($email_exists_params);
        if ($stmt_mail->fetch()) {
            redirect_error('Cet email est deja utilise pour une ecole.');
        }
    }

    // Pre-emptive check for duplicate school phone
    $stmt_tel = $pdo->prepare("SELECT nom_ecole FROM ecole_info WHERE telephone = ? LIMIT 1");
    $stmt_tel->execute([$telephone]);
    $existing_school = $stmt_tel->fetchColumn();
    if ($existing_school) {
        redirect_error("Le numéro de téléphone '$telephone' est déjà utilisé par l'école '$existing_school'.");
    }

    $username = generate_username($pdo, $nom_ecole);
    $plain_password = generate_password(12);
    $password_hash = password_hash($plain_password, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    do {
        $code = 'ECOLE-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $stmt_code = $pdo->prepare("SELECT id FROM ecoles WHERE code = ? LIMIT 1");
        $stmt_code->execute([$code]);
    } while ($stmt_code->fetch());

    $stmt_school = $pdo->prepare("INSERT INTO ecoles (code, nom, ville, actif) VALUES (?, ?, ?, 1)");
    $stmt_school->execute([$code, $nom_ecole, ($ville !== '' ? $ville : null)]);
    $ecole_id = (int)$pdo->lastInsertId();

    if (table_exists($pdo, 'ecole_info') && column_exists($pdo, 'ecole_info', 'ecole_id')) {
        $use_manual_id = column_exists($pdo, 'ecole_info', 'id') && !is_auto_increment($pdo, 'ecole_info', 'id');

        $fields = ['ecole_id', 'nom_ecole', 'ville', 'telephone'];
        $values = [$ecole_id, $nom_ecole, ($ville !== '' ? $ville : 'Ouagadougou'), $telephone];
        if (column_exists($pdo, 'ecole_info', 'contact_email')) {
            $fields[] = 'contact_email';
            $values[] = $email;
        } elseif (column_exists($pdo, 'ecole_info', 'email')) {
            $fields[] = 'email';
            $values[] = $email;
        }

        if ($use_manual_id) {
            $new_info_id = next_table_id($pdo, 'ecole_info', 'id');
            array_unshift($fields, 'id');
            array_unshift($values, $new_info_id);
        }

        $placeholders = implode(',', array_fill(0, count($fields), '?'));
        $sql = "INSERT INTO ecole_info (" . implode(',', $fields) . ") VALUES ($placeholders)";
        $stmt_info = $pdo->prepare($sql);
        $stmt_info->execute($values);
    }

    if (column_exists($pdo, 'utilisateurs', 'is_super_admin')) {
        if (column_exists($pdo, 'utilisateurs', 'email')) {
            $stmt_admin = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role, is_super_admin, ecole_id, email) VALUES (?, ?, 'Administrateur', 0, ?, ?)");
            $stmt_admin->execute([$username, $password_hash, $ecole_id, $email]);
        } else {
            $stmt_admin = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role, is_super_admin, ecole_id) VALUES (?, ?, 'Administrateur', 0, ?)");
            $stmt_admin->execute([$username, $password_hash, $ecole_id]);
        }
    } else {
        if (column_exists($pdo, 'utilisateurs', 'email')) {
            $stmt_admin = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role, ecole_id, email) VALUES (?, ?, 'Administrateur', ?, ?)");
            $stmt_admin->execute([$username, $password_hash, $ecole_id, $email]);
        } else {
            $stmt_admin = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role, ecole_id) VALUES (?, ?, 'Administrateur', ?)");
            $stmt_admin->execute([$username, $password_hash, $ecole_id]);
        }
    }
    $user_id = (int)$pdo->lastInsertId();

    $pdo->commit();

    $mail_sent = send_access_email($email, $nom_ecole, $username, $plain_password);

    if (!$mail_sent) {
        $_SESSION['signup_credentials_fallback'] = [
            'username' => $username,
            'password' => $plain_password,
            'email' => $email
        ];
        header('Location: auth.php?error=' . urlencode("Compte cree, mais l'email n'a pas pu etre envoye. Voir les acces affiches."));
        exit;
    }

    header('Location: auth.php?success=' . urlencode("Compte cree. Les acces ont ete envoyes a $email."));
    exit;
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    redirect_error('Creation impossible: ' . $e->getMessage());
}

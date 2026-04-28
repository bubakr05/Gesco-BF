<?php
require 'session_check.php';
require 'config/db.php';

// Sécurité : Seul l'Admin peut toucher à ça
if ($role != 'Administrateur') {
    header('Location: dashboard.php?error=Accès interdit.');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = $_POST['nom_ecole'];
    $ceb = $_POST['ceb'];
    $ville = $_POST['ville'];
    $tel = $_POST['telephone'];
    $titre_directeur = $_POST['titre_directeur'];
    $ecole_type = $_POST['ecole_type'] ?? 'publique';
    $current_ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

    // Pre-emptive check for duplicate school phone
    if (!empty($tel)) {
        $check_tel = $pdo->prepare("SELECT nom_ecole FROM ecole_info WHERE telephone = ? AND ecole_id != ? LIMIT 1");
        $check_tel->execute([$tel, $current_ecole_id]);
        $existing_school = $check_tel->fetchColumn();
        if ($existing_school) {
            header('Location: ecole.php?error=' . urlencode("Le numéro de téléphone '$tel' est déjà utilisé par l'école '$existing_school'."));
            exit;
        }
    }
    
    // Gestion du Logo
    $logo_sql = ""; // Par défaut, on ne change pas le chemin
    $params = [$nom, $ceb, $ville, $tel, $titre_directeur];
    $set_ecole_type = '';
    $insert_ecole_type_cols = '';
    $insert_ecole_type_vals = '';
    if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_type')) {
        $set_ecole_type = ', ecole_type = ?';
        $insert_ecole_type_cols = ', ecole_type';
        $insert_ecole_type_vals = ', ?';
        $params[] = $ecole_type;
    }

    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $allowed = ['image/png', 'image/jpeg', 'image/jpg'];
        if (in_array($_FILES['logo']['type'], $allowed)) {
            $path = 'uploads/logo_ecole.png'; // On écrase toujours le même fichier pour simplifier
            move_uploaded_file($_FILES['logo']['tmp_name'], $path);
            $logo_sql = ", logo_path = ?";
            $params[] = $path;
        }
    }

    try {
        // Mise à jour de la ligne ID = 1
        if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
            $check = $pdo->prepare('SELECT id FROM ecole_info WHERE ecole_id = ? LIMIT 1');
            $check->execute([(int)($_SESSION['ecole_id'] ?? 1)]);
            $existing = $check->fetchColumn();

            if ($existing) {
                $sql = "UPDATE ecole_info SET nom_ecole=?, ceb=?, ville=?, telephone=?, titre_directeur=?$set_ecole_type $logo_sql WHERE ecole_id = ?";
                $params[] = (int)($_SESSION['ecole_id'] ?? 1);
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            } else {
                $sql = "INSERT INTO ecole_info (nom_ecole, ceb, ville, telephone, titre_directeur" . $insert_ecole_type_cols . ($logo_sql ? ", logo_path" : "") . ", ecole_id) VALUES (?, ?, ?, ?, ?" . $insert_ecole_type_vals . ($logo_sql ? ", ?" : "") . ", ?)";
                $params[] = (int)($_SESSION['ecole_id'] ?? 1);
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }
        } else {
            $sql = "UPDATE ecole_info SET nom_ecole=?, ceb=?, ville=?, telephone=?, titre_directeur=?$set_ecole_type $logo_sql WHERE id = 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        }

        header('Location: ecole.php?success=Informations de l\'école mises à jour.');
        exit;
    } catch (PDOException $e) {
        header('Location: ecole.php?error=Erreur lors de la mise à jour : ' . urlencode($e->getMessage()));
        exit;
    }
}
?>

<?php
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';
require 'src/services/StudentService.php';

if ($role != 'Administrateur' && $role != 'Enseignant') exit;

// Validation CSRF globale pour toutes les actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        header('Location: eleves.php?error=' . urlencode("Erreur de sécurité : Session expirée ou invalide (CSRF)."));
        exit;
    }
}

$studentService = new StudentService($pdo, $_SESSION['ecole_id'] ?? null);

function saas_limits_for_school(PDO $pdo, $ecole_id) {
    if (!function_exists('table_has_column') || !table_has_column($pdo, 'saas_school_settings', 'ecole_id')) {
        return null;
    }
    $stmt = $pdo->prepare("
        SELECT COALESCE(max_eleves, 500) AS max_eleves,
               COALESCE(subscription_status, 'active') AS subscription_status
        FROM saas_school_settings
        WHERE ecole_id = ?
        LIMIT 1
    ");
    $stmt->execute([(int)$ecole_id]);
    $row = $stmt->fetch();
    if (!$row) return null;
    return [
        'max_eleves' => (int)$row['max_eleves'],
        'subscription_status' => (string)$row['subscription_status']
    ];
}

function assert_saas_student_quota(PDO $pdo, $ecole_id, $to_add = 1) {
    $limits = saas_limits_for_school($pdo, $ecole_id);
    if (!$limits) return;
    if (in_array($limits['subscription_status'], ['suspended', 'expired'], true)) {
        throw new Exception("Ajout eleve bloque: abonnement {$limits['subscription_status']}.");
    }
    if (!function_exists('table_has_column') || !table_has_column($pdo, 'eleves', 'ecole_id')) return;
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM eleves WHERE ecole_id = ?");
    $stmt_count->execute([(int)$ecole_id]);
    $current = (int)$stmt_count->fetchColumn();
    if (($current + (int)$to_add) > (int)$limits['max_eleves']) {
        throw new Exception("Quota eleves atteint ($current/{$limits['max_eleves']}).");
    }
}

// --- Sécurité Enseignant ---
function check_teacher_access($pdo, $classe_id) {
    if ($_SESSION['role'] == 'Enseignant') {
        if (empty($classe_id)) return false;
        $sql = 'SELECT id FROM classes WHERE id = ? AND enseignant_id = ?';
        $params = [$classe_id, $_SESSION['enseignant_id']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }
    return true;
}

function check_class_scope($pdo, $classe_id, $annee_id) {
    if (empty($classe_id) || empty($annee_id)) return false;
    $sql = 'SELECT id FROM classes WHERE id = ? AND annee_scolaires_id = ?';
    $params = [$classe_id, $annee_id];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql .= ' AND ecole_id = ?';
        $params[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() !== false;
}

$photo_path = $_POST['photo_actuelle'] ?? null;
if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
    $photo_path = 'uploads/' . uniqid() . '-' . basename($_FILES['photo']['name']);
    move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);
}
$_POST['photo_path'] = $photo_path;

$action = $_POST['action'] ?? '';
$annee_active = $studentService->determineActiveAnnee($_SESSION['selected_annee_id'] ?? null);
$annee_id = $annee_active ? $annee_active['id'] : null;

try {
    if ($action == 'quick_add_student' || $action == 'add') {
        assert_saas_student_quota($pdo, (int)($_SESSION['ecole_id'] ?? 1), 1);
        if (!check_teacher_access($pdo, $_POST['classe_id'])) {
            header('Location: eleves.php?error=Action non autorisée.'); exit;
        }
        if (!check_class_scope($pdo, $_POST['classe_id'], $annee_id)) {
            header('Location: eleves.php?error=Classe invalide pour cette annee/ecole.'); exit;
        }
        $new_id = $studentService->registerStudent($_POST, $annee_id);
        log_action('ADD_STUDENT', $_POST['prenoms'] . ' ' . $_POST['nom'], 'ID: ' . $new_id);

    } elseif ($action == 'bulk_add_students') {
        $students = $_POST['students'] ?? [];
        $added = 0;
        foreach ($students as $student) {
            assert_saas_student_quota($pdo, (int)($_SESSION['ecole_id'] ?? 1), 1);
            if (!check_class_scope($pdo, $student['classe_id'] ?? null, $annee_id)) {
                continue;
            }
            if ($role == 'Enseignant' && !check_teacher_access($pdo, $student['classe_id'] ?? null)) {
                continue;
            }
            $studentService->registerStudent($student, $annee_id);
            $added++;
        }
        log_action('BULK_ADD_STUDENTS', $added . ' élèves');

    } elseif ($action == 'update') {
        if (!check_teacher_access($pdo, $_POST['classe_id'])) {
            header('Location: eleves.php?error=Action non autorisée.'); exit;
        }
        if (!check_class_scope($pdo, $_POST['classe_id'], $annee_id)) {
            header('Location: eleves.php?error=Classe invalide pour cette annee/ecole.'); exit;
        }
        $studentService->updateStudent($_POST['eleve_id'], $_POST, $annee_id);
        log_action('UPDATE_STUDENT', $_POST['prenoms'] . ' ' . $_POST['nom'], 'ID: ' . $_POST['eleve_id']);

    } elseif ($action == 'delete') {
        // Teacher security check for delete
        if ($role == 'Enseignant') {
            $sql = 'SELECT classe_id FROM eleves WHERE id = ?';
            $params = [$_POST['eleve_id']];
            if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
                $sql .= ' AND ecole_id = ?';
                $params[] = (int)($_SESSION['ecole_id'] ?? 1);
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $el = $stmt->fetch();
            if (!$el || !check_teacher_access($pdo, $el['classe_id'])) {
                header('Location: eleves.php?error=Suppression non autorisée.'); exit;
            }
        }
        $studentService->deleteStudent($_POST['eleve_id']);
        log_action('DELETE_STUDENT', 'ID: ' . $_POST['eleve_id']);
    }
} catch (Exception $e) {
    $error = "Erreur: " . $e->getMessage();
    header('Location: eleves.php?error=' . urlencode($error));
    exit;
}

header('Location: eleves.php?success=Opération effectuée');
exit;
?>


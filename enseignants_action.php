<?php
require 'session_check.php'; 
require 'config/db.php'; 
require 'includes/functions.php';
require 'src/services/TeacherService.php';

if ($role != 'Administrateur') exit;

$teacherService = new TeacherService($pdo, $_SESSION['ecole_id'] ?? null);
$action = $_POST['action'] ?? $_GET['action'] ?? '';

function saas_teacher_limits(PDO $pdo, $ecole_id) {
    if (!function_exists('table_has_column') || !table_has_column($pdo, 'saas_school_settings', 'ecole_id')) {
        return null;
    }
    $stmt = $pdo->prepare("
        SELECT COALESCE(max_enseignants, 50) AS max_enseignants,
               COALESCE(subscription_status, 'active') AS subscription_status
        FROM saas_school_settings
        WHERE ecole_id = ?
        LIMIT 1
    ");
    $stmt->execute([(int)$ecole_id]);
    $row = $stmt->fetch();
    if (!$row) return null;
    return [
        'max_enseignants' => (int)$row['max_enseignants'],
        'subscription_status' => (string)$row['subscription_status']
    ];
}

function assert_saas_teacher_quota(PDO $pdo, $ecole_id, $to_add = 1) {
    $limits = saas_teacher_limits($pdo, $ecole_id);
    if (!$limits) return;
    if (in_array($limits['subscription_status'], ['suspended', 'expired'], true)) {
        throw new Exception("Ajout enseignant bloque: abonnement {$limits['subscription_status']}.");
    }
    if (!function_exists('table_has_column') || !table_has_column($pdo, 'enseignants', 'ecole_id')) return;
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM enseignants WHERE ecole_id = ?");
    $stmt_count->execute([(int)$ecole_id]);
    $current = (int)$stmt_count->fetchColumn();
    if (($current + (int)$to_add) > (int)$limits['max_enseignants']) {
        throw new Exception("Quota enseignants atteint ($current/{$limits['max_enseignants']}).");
    }
}

if ($action === 'check_username') {
    header('Content-Type: application/json; charset=utf-8');
    $username = trim((string)($_GET['username'] ?? ''));
    if ($username === '') {
        echo json_encode(['available' => false, 'message' => 'Nom vide']);
        exit;
    }

    $sql = 'SELECT COUNT(*) FROM utilisateurs WHERE username = ?';
    $params = [$username];
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $count = (int)$stmt->fetchColumn();

    echo json_encode(['available' => $count === 0]);
    exit;
}

// Validation CSRF pour toutes les actions modifiant les données (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token('enseignants.php');
}

try {
    if ($action == 'quick_add' || $action == 'add') {
        assert_saas_teacher_quota($pdo, (int)($_SESSION['ecole_id'] ?? 1), 1);
        $teacherService->addTeacher($_POST);
        log_action('ADD_TEACHER', $_POST['nom'] . ' ' . $_POST['prenoms']);
    } elseif ($action == 'update') {
        $teacherService->updateTeacher($_POST['enseignant_id'], $_POST);
        log_action('UPDATE_TEACHER', $_POST['nom'] . ' ' . $_POST['prenoms']);

    } elseif ($action == 'delete') {
        $teacherService->deleteTeacher($_POST['enseignant_id']);
        log_action('DELETE_TEACHER', 'ID: ' . $_POST['enseignant_id']);

    } elseif ($action == 'bulk_add') {
        $teachers = $_POST['teachers'] ?? [];
        $created = 0;
        foreach ($teachers as $teacher) {
            assert_saas_teacher_quota($pdo, (int)($_SESSION['ecole_id'] ?? 1), 1);
            $teacherService->addTeacher($teacher);
            $created++;
        }
        log_action('BULK_ADD_TEACHERS', (string)$created);
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    $error = "Une erreur est survenue: " . $e->getMessage();
    header('Location: enseignants.php?error=' . urlencode($error));
    exit;
}

header('Location: enseignants.php?success=Opération effectuée avec succès');
exit;
?>

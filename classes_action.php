<?php
require 'session_check.php'; 
require 'config/db.php'; 
require 'src/services/ClassService.php';

if ($role != 'Administrateur') exit;

$classService = new ClassService($pdo, $_SESSION['ecole_id'] ?? null);
$action = $_POST['action'] ?? '';

function ensure_annee_scope($pdo, $annee_id, $ecole_id) {
    if (empty($annee_id)) {
        throw new Exception('Annee scolaire manquante.');
    }
    $sql = 'SELECT id FROM annees_scolaires WHERE id = ?';
    $params = [(int)$annee_id];
    if (function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
        $sql .= ' AND ecole_id = ?';
        $params[] = (int)$ecole_id;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    if (!$stmt->fetchColumn()) {
        throw new Exception('Annee scolaire invalide pour cette ecole.');
    }
}

try {
    if ($action == 'quick_add_class') {
        $_POST['auto_section'] = true;
        ensure_annee_scope($pdo, $_POST['annee_scolaires_id'] ?? null, $_SESSION['ecole_id'] ?? 1);
        $classService->addClass($_POST);
        header('Location: classes.php?success=Classe créée.');

    } elseif ($action == 'bulk_add_classes') {
        ensure_annee_scope($pdo, $_POST['annee_scolaires_id'] ?? null, $_SESSION['ecole_id'] ?? 1);
        $classService->bulkCreate($_POST['bulk_niveaux'], $_POST['annee_scolaires_id'], (int)$_POST['sections_count'], (int)$_POST['bulk_effectif_max']);
        header('Location: classes.php?success=Classes créées.');

    } elseif ($action == 'auto_create_classes') {
        ensure_annee_scope($pdo, $_POST['annee_scolaires_id'] ?? null, $_SESSION['ecole_id'] ?? 1);
        $template = $_POST['template'] ?? 'standard';
        $sections = ['minimal' => 1, 'standard' => 3, 'extended' => 4][$template] ?? 3;
        $niveaux = ['CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2'];
        
        if (isset($_POST['overwrite_existing'])) {
            $sql_del = 'DELETE FROM classes WHERE annee_scolaires_id = ?';
            $params_del = [$_POST['annee_scolaires_id']];
            if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
                $sql_del .= ' AND ecole_id = ?';
                $params_del[] = (int)($_SESSION['ecole_id'] ?? 1);
            }
            $pdo->prepare($sql_del)->execute($params_del);
        }
        
        $classService->bulkCreate($niveaux, $_POST['annee_scolaires_id'], $sections, (int)$_POST['auto_effectif_max']);
        header('Location: classes.php?success=Classes générées.');

    } elseif ($action == 'add') {
        ensure_annee_scope($pdo, $_POST['annee_scolaires_id'] ?? null, $_SESSION['ecole_id'] ?? 1);
        $classService->addClass($_POST);
        header('Location: classes.php?success=Classe ajoutée.');
        
    } elseif ($action == 'update') {
        $classService->updateClass($_POST['classe_id'], $_POST);
        header('Location: classes.php?success=Classe mise à jour.');

    } elseif ($action == 'delete') {
        $classService->deleteClass($_POST['classe_id']);
        header('Location: classes.php?success=Classe supprimée.');
    }
} catch (Exception $e) {
    header('Location: classes.php?error=' . urlencode($e->getMessage()));
}
exit;
?>

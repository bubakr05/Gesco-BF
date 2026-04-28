<?php
require 'session_check.php'; 
require 'config/db.php';
require 'includes/functions.php';
require 'src/services/GradeService.php';

$redirect = 'saisie_notes.php?classe_id='.$_POST['classe_id'].'&matiere_id='.$_POST['matiere_id'].'&trimestre='.$_POST['trimestre'].'&type_eval='.$_POST['type_eval'].'&date_eval='.$_POST['date_eval'];

validate_csrf_token($redirect);

try {
    $gradeService = new GradeService($pdo, $_SESSION['ecole_id'] ?? null);
    $gradeService->saveGrades($_POST);
    
    log_action('BATCH_SAVE_NOTES', 'Matière ID: '.$_POST['matiere_id'], 'Type: '.$_POST['type_eval']);
    header('Location: ' . $redirect . '&success=Enregistré');
} catch (Exception $e) {
    header('Location: ' . $redirect . '&error=' . urlencode($e->getMessage()));
}
exit;
?>

<?php
require 'session_check.php';
require 'config/db.php';

if ($_POST['action'] !== 'save_notes') {
    header('Location: gestion_notes_classe.php');
    exit;
}

$classe_id = $_POST['classe_id'];
$trimestre = $_POST['trimestre'];
$type_eval = $_POST['type_eval'];
$annee_scolaires_id = $_POST['annee_scolaires_id'];
$date_eval = date('Y-m-d'); // Date du jour
$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

// URL de redirection
$redirect = "gestion_notes_classe.php?classe_id={$classe_id}&trimestre={$trimestre}&type_eval={$type_eval}";

try {
    $pdo->beginTransaction();
    
    // Récupérer les matières pour obtenir le "sur_combien"
    $stmt_classe = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
    $stmt_classe->execute([$classe_id]);
    $classe_info = $stmt_classe->fetch();
    
    if (!$classe_info) {
        throw new Exception("Classe introuvable");
    }
    
    $stmt_matieres = $pdo->prepare('SELECT id, sur_combien FROM matieres WHERE niveau = ?');
    $stmt_matieres->execute([$classe_info['niveau']]);
    $matieres_info = $stmt_matieres->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Parcourir toutes les notes soumises
    if (isset($_POST['notes']) && is_array($_POST['notes'])) {
        foreach ($_POST['notes'] as $eleve_id => $notes_matieres) {
            foreach ($notes_matieres as $matiere_id => $note) {
                $note = trim($note);
                $note_id = (int)$_POST['note_ids'][$eleve_id][$matiere_id];
                $sur_combien = $matieres_info[$matiere_id] ?? 20;
                
                // VALIDATION: vérifier que la note ne dépasse pas le maximum
                if ($note !== '') {
                    $note_num = floatval($note);
                    if ($note_num < 0 || $note_num > $sur_combien) {
                        throw new Exception("La note pour un élève ne peut pas dépasser $sur_combien. Valeur rejetée: $note");
                    }
                }
                
                // Si la note est vide et qu'un enregistrement existe, le supprimer
                if ($note === '' && $note_id > 0) {
                    $stmt_del = $pdo->prepare('DELETE FROM notes WHERE id = ? AND ecole_id = ?');
                    $stmt_del->execute([$note_id, $ecole_id]);
                }
                // Si la note existe et qu'un enregistrement existe, le mettre à jour
                elseif ($note !== '' && $note_id > 0) {
                    $stmt_upd = $pdo->prepare('UPDATE notes SET note = ?, note_sur = ? WHERE id = ? AND ecole_id = ?');
                    $stmt_upd->execute([$note, $sur_combien, $note_id, $ecole_id]);
                }
                // Si la note existe et qu'aucun enregistrement n'existe, l'insérer
                elseif ($note !== '' && $note_id == 0) {
                    $stmt_ins = $pdo->prepare(
                        'INSERT INTO notes (eleve_id, matiere_id, annee_scolaires_id, trimestre, type_evaluation, note, note_sur, date_evaluation, ecole_id) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt_ins->execute([
                        $eleve_id,
                        $matiere_id,
                        $annee_scolaires_id,
                        $trimestre,
                        $type_eval,
                        $note,
                        $sur_combien,
                        $date_eval,
                        $ecole_id
                    ]);
                }
            }
        }
    }
    
    $pdo->commit();
    header("Location: {$redirect}&success=" . urlencode("Notes enregistrées avec succès"));
    exit;
    
} catch (Exception $e) {
    $pdo->rollBack();
    header("Location: {$redirect}&error=" . urlencode("Erreur : " . $e->getMessage()));
    exit;
}
?>

<?php
require 'session_check.php'; require 'config/db.php';

$eleve_id = $_POST['eleve_id'];
$annee_id = $_POST['annee_id'];
$trimestre = $_POST['trimestre'];
$classe_id = $_POST['classe_id']; // Pour redirection
$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

// Données reçues : $_POST['notes'][matiere_id][type] = valeur
// Données IDs   : $_POST['ids'][matiere_id][type] = id_note_existante

try {
    $pdo->beginTransaction();

    $stmt_ins = $pdo->prepare('INSERT INTO notes (eleve_id, matiere_id, annee_scolaires_id, trimestre, type_evaluation, note, note_sur, date_evaluation, ecole_id) VALUES (?,?,?,?,?,?,?,CURDATE(),?)');
    $stmt_upd = $pdo->prepare('UPDATE notes SET note = ? WHERE id = ? AND ecole_id = ?');
    $stmt_del = $pdo->prepare('DELETE FROM notes WHERE id = ? AND ecole_id = ?');

    foreach ($_POST['notes'] as $matiere_id => $types) {
        
        // On récupère la note max de la matière pour info
        $stmt_m = $pdo->prepare('SELECT sur_combien FROM matieres WHERE id = ?');
        $stmt_m->execute([$matiere_id]);
        $sur_combien = $stmt_m->fetchColumn();

        foreach ($types as $type_eval => $valeur) {
            $note_id = (int)$_POST['ids'][$matiere_id][$type_eval];
            $valeur = trim($valeur);

            if ($valeur === '') {
                // Champ vidé -> Si une note existait, on la supprime
                if ($note_id > 0) $stmt_del->execute([$note_id, $ecole_id]);
            } else {
                // Valeur saisie - VALIDATION: vérifier que la note ne dépasse pas le maximum
                $valeur_num = floatval($valeur);
                if ($valeur_num < 0 || $valeur_num > $sur_combien) {
                    throw new Exception("La note pour la matière ne peut pas dépasser $sur_combien. Valeur rejetée: $valeur");
                }
                
                if ($note_id > 0) {
                    // Mise à jour
                    $stmt_upd->execute([$valeur, $note_id, $ecole_id]);
                } else {
                    // Insertion
                    $stmt_ins->execute([$eleve_id, $matiere_id, $annee_id, $trimestre, $type_eval, $valeur, $sur_combien, $ecole_id]);
                }
            }
        }
    }

    $pdo->commit();
    // Redirection vers la liste pour passer au suivant
    header("Location: saisie_indiv.php?classe_id=$classe_id&trimestre=$trimestre&success=Notes enregistrées pour l'élève.");

} catch (Exception $e) {
    $pdo->rollBack();
    header("Location: saisie_indiv.php?classe_id=$classe_id&trimestre=$trimestre&error=" . urlencode("Erreur lors de l'enregistrement : " . $e->getMessage()));
    exit;
}
?>

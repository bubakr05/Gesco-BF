<?php
require 'config/db.php';

echo "<h2>Nettoyage des Matières</h2>";

$pdo->beginTransaction();

try {
    // 1. On récupère toutes les matières
    $stmt = $pdo->query('SELECT id, libelle, niveau FROM matieres');
    $matieres = $stmt->fetchAll();
    
    foreach ($matieres as $m) {
        $trimmed = trim($m['libelle']);
        
        if ($m['libelle'] !== $trimmed) {
            echo "Matière ID {$m['id']} : '{$m['libelle']}' -> '{$trimmed}' ... ";
            
            // On vérifie si la version 'trimmed' existe déjà pour ce niveau
            $stmt_check = $pdo->prepare('SELECT id FROM matieres WHERE libelle = ? AND niveau = ? AND id != ?');
            $stmt_check->execute([$trimmed, $m['niveau'], $m['id']]);
            $existing_id = $stmt_check->fetchColumn();
            
            if ($existing_id) {
                echo "<span style='color:orange;'>Doublon trouvé ! Fusion des notes...</span>";
                
                // Mettre à jour les notes pour pointer vers l'ID existant
                $pdo->prepare('UPDATE notes SET matiere_id = ? WHERE matiere_id = ?')->execute([$existing_id, $m['id']]);
                
                // Supprimer la matière redondante
                $pdo->prepare('DELETE FROM matieres WHERE id = ?')->execute([$m['id']]);
                
                echo " <span style='color:red;'>Supprimé.</span><br>";
            } else {
                // Juste un renommage pour enlever les espaces
                $pdo->prepare('UPDATE matieres SET libelle = ? WHERE id = ?')->execute([$trimmed, $m['id']]);
                echo " <span style='color:green;'>Nettoyé (Espaces supprimés).</span><br>";
            }
        }
    }
    
    $pdo->commit();
    echo "<h3>Nettoyage terminé avec succès.</h3>";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<h3 style='color:red;'>Erreur : " . $e->getMessage() . "</h3>";
}
?>

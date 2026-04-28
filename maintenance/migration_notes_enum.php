<?php
require 'config/db.php';

try {
    // 1. Mise à jour de l'ENUM pour type_evaluation
    $sql = "ALTER TABLE notes MODIFY COLUMN type_evaluation ENUM('IE', 'Devoir', 'Composition', 'EB1', 'EB2', 'EB3', 'CEP') NOT NULL";
    $pdo->exec($sql);
    echo "Table 'notes' mise à jour : ENUM type_evaluation inclut désormais EB1, EB2, EB3 et CEP.<br>";

    // 2. Par sécurité, vérifier ou augmenter note_sur (déjà DECIMAL(4,2) donc ok pour 20.00)
    
} catch (PDOException $e) {
    echo "Erreur lors de la mise à jour : " . $e->getMessage();
}
?>

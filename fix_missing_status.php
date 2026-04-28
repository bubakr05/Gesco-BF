<?php
require 'config/db.php';

try {
    $stmt = $pdo->prepare("UPDATE eleves SET statut = 'Actif' WHERE statut IS NULL OR statut = ''");
    $stmt->execute();
    $count = $stmt->rowCount();
    echo "Succès : $count élèves mis à jour avec le statut 'Actif'.";
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
?>

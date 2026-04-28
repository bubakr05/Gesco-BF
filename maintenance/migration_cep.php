<?php
require 'config/db.php';

try {
    $pdo->exec("ALTER TABLE eleves ADD COLUMN moyenne_cep FLOAT DEFAULT NULL");
    echo "Colonne 'moyenne_cep' ajoutée avec succès.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "La colonne 'moyenne_cep' existe déjà.";
    } else {
        echo "Erreur : " . $e->getMessage();
    }
}
?>

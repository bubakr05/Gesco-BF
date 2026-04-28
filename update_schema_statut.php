<?php
require 'config/db.php';
try {
    echo "Updating schema...\n";
    $pdo->exec("ALTER TABLE eleves MODIFY COLUMN statut ENUM('Actif', 'Redoublant', 'Transféré', 'Abandonné', 'Diplômé') NOT NULL DEFAULT 'Actif'");
    echo "Success: Statut ENUM updated efficiently.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

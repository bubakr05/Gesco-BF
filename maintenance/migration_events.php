<?php
require 'config/db.php';

try {
    // 1. Create table evenements
    $sql_create = "CREATE TABLE IF NOT EXISTS evenements (
      id INT AUTO_INCREMENT PRIMARY KEY,
      titre VARCHAR(255) NOT NULL,
      description TEXT,
      date_debut DATE NOT NULL,
      date_fin DATE NOT NULL,
      type ENUM('Réunion', 'Examen', 'Activité', 'Autre') NOT NULL DEFAULT 'Autre',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $pdo->exec($sql_create);
    echo "Table 'evenements' created or already exists.<br>";
    
    // 2. Add column active_events to ecole_info
    // Check if column exists first
    $stmt = $pdo->query("SHOW COLUMNS FROM ecole_info LIKE 'afficher_evenements'");
    if ($stmt->fetch()) {
        echo "Column 'afficher_evenements' already exists in 'ecole_info'.<br>";
    } else {
        $pdo->exec("ALTER TABLE ecole_info ADD COLUMN afficher_evenements BOOLEAN NOT NULL DEFAULT 0");
        echo "Column 'afficher_evenements' added to 'ecole_info'.<br>";
    }
    
    echo "Migration completed successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

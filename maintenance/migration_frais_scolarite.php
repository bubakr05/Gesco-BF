<?php
require_once __DIR__ . '/../config/db.php';

function column_exists_local(PDO $pdo, $table, $column) {
    $stmt = $pdo->prepare("
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table, $column]);
    return (bool)$stmt->fetchColumn();
}

function table_exists_local(PDO $pdo, $table) {
    $stmt = $pdo->prepare("
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
}

echo "<h3>Migration: Frais de scolarite (privee)</h3>";

if (!column_exists_local($pdo, 'ecole_info', 'ecole_type')) {
    $pdo->exec("ALTER TABLE ecole_info ADD COLUMN ecole_type ENUM('publique','privee') NOT NULL DEFAULT 'publique'");
    echo "<p>Ajout colonne ecole_info.ecole_type : OK</p>";
} else {
    echo "<p>Colonne ecole_info.ecole_type existe deja.</p>";
}

if (!table_exists_local($pdo, 'finance_tarifs_classe')) {
    $sql = "
        CREATE TABLE finance_tarifs_classe (
            id INT AUTO_INCREMENT PRIMARY KEY,
            categorie_id INT NOT NULL,
            classe_id INT NOT NULL,
            annee_scolaires_id INT NOT NULL,
            montant_annuel DECIMAL(10,0) NOT NULL DEFAULT 0,
            ecole_id INT NULL,
            UNIQUE KEY uk_tarif_classe_annee (categorie_id, classe_id, annee_scolaires_id, ecole_id),
            INDEX idx_tarifs_ecole_annee (ecole_id, annee_scolaires_id),
            FOREIGN KEY (categorie_id) REFERENCES finance_categories(id) ON DELETE CASCADE,
            FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE,
            FOREIGN KEY (annee_scolaires_id) REFERENCES annees_scolaires(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ";
    $pdo->exec($sql);
    echo "<p>Creation table finance_tarifs_classe : OK</p>";
} else {
    echo "<p>Table finance_tarifs_classe existe deja.</p>";
}

echo "<p>Migration terminee.</p>";

<?php
require 'config/db.php';

echo "=== Migration: Ajout du statut de fin d'année ===\n\n";

try {
    // Vérifier si les colonnes existent déjà
    $check = $pdo->query("SHOW COLUMNS FROM eleves LIKE 'statut_fin_annee'");
    if ($check->rowCount() > 0) {
        echo "✓ Les colonnes existent déjà. Migration ignorée.\n";
        exit;
    }

    echo "Ajout des colonnes pour le statut de fin d'année...\n";
    
    // Ajouter les nouvelles colonnes
    $pdo->exec("
        ALTER TABLE eleves 
        ADD COLUMN statut_fin_annee VARCHAR(50) NULL COMMENT 'Statut en fin d''année: Passé, Redoublant, Diplômé CEP, Abandonné, Quitté',
        ADD COLUMN classe_suivante VARCHAR(50) NULL COMMENT 'Classe de destination si passé',
        ADD COLUMN annee_scolaire_statut INT NULL COMMENT 'Année scolaire du statut',
        ADD FOREIGN KEY (annee_scolaire_statut) REFERENCES annees_scolaires(id) ON DELETE SET NULL
    ");
    
    echo "✓ Colonnes ajoutées avec succès!\n\n";
    echo "Colonnes créées:\n";
    echo "  - statut_fin_annee: VARCHAR(50) NULL\n";
    echo "  - classe_suivante: VARCHAR(50) NULL\n";
    echo "  - annee_scolaire_statut: INT NULL (FK vers annees_scolaires)\n\n";
    echo "Migration terminée avec succès!\n";
    
} catch (PDOException $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    exit(1);
}
?>

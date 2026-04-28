<?php
require 'config/db.php';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS finance_depenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        description VARCHAR(255) NOT NULL,
        montant DECIMAL(10,0) NOT NULL,
        date_depense DATE NOT NULL,
        categorie VARCHAR(100) NULL,
        auteur_id INT NULL,
        annee_scolaires_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (annee_scolaires_id) REFERENCES annees_scolaires(id) ON DELETE CASCADE,
        FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;");
    
    echo "Table 'finance_depenses' créée ou déjà existante avec succès.<br>";
    
} catch (PDOException $e) {
    die("Erreur lors de la migration : " . $e->getMessage());
}
?>

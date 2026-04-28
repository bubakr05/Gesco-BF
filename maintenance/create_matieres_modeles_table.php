<?php
/**
 * Script pour créer la table matieres_modeles manuellement
 */

require 'config/db.php';

echo "<h2>Création de la table matieres_modeles</h2>";

try {
    // Vérifier si la table existe déjà
    $stmt = $pdo->query("SHOW TABLES LIKE 'matieres_modeles'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color:blue'>ℹ️ La table matieres_modeles existe déjà.</p>";

        // Vérifier la structure
        $stmt = $pdo->query("DESCRIBE matieres_modeles");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Structure actuelle :</p><ul>";
        foreach ($columns as $col) {
            echo "<li><strong>{$col['Field']}</strong> - {$col['Type']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>Création de la table matieres_modeles...</p>";

        // Créer la table
        $sql = "
            CREATE TABLE matieres_modeles (
              id INT AUTO_INCREMENT PRIMARY KEY,
              niveau ENUM('CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2') NOT NULL UNIQUE,
              modeles_data LONGTEXT NOT NULL,
              actif BOOLEAN NOT NULL DEFAULT TRUE,
              date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              date_modification TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB;
        ";

        $pdo->exec($sql);
        echo "<p style='color:green'>✅ Table matieres_modeles créée avec succès !</p>";

        // Vérifier la création
        $stmt = $pdo->query("DESCRIBE matieres_modeles");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Structure créée :</p><ul>";
        foreach ($columns as $col) {
            echo "<li><strong>{$col['Field']}</strong> - {$col['Type']}</li>";
        }
        echo "</ul>";
    }

    // Tester une insertion
    echo "<h3>Test d'insertion</h3>";
    try {
        $test_data = json_encode([
            ['libelle' => 'Test Maths', 'sur_combien' => 20],
            ['libelle' => 'Test Français', 'sur_combien' => 20]
        ]);

        $stmt = $pdo->prepare("INSERT INTO matieres_modeles (niveau, modeles_data, actif) VALUES (?, ?, 1)");
        $result = $stmt->execute(['TEST_CREATION', $test_data]);

        if ($result) {
            echo "<p style='color:green'>✅ Test d'insertion réussi</p>";

            // Supprimer le test
            $pdo->prepare("DELETE FROM matieres_modeles WHERE niveau = ?")->execute(['TEST_CREATION']);
            echo "<p>✅ Nettoyage du test effectué</p>";
        } else {
            echo "<p style='color:red'>❌ Échec du test d'insertion</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color:red'>❌ Erreur lors du test : " . $e->getMessage() . "</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur : " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='matieres.php?mode=models'>Aller à la gestion des modèles</a></p>";
echo "<p><a href='matieres.php'>Retour à la gestion des matières</a></p>";
?>
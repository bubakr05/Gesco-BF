<?php
/**
 * Script pour créer manuellement la table matieres_modeles
 */

require 'config/db.php';

echo "<h2>🔧 Création manuelle de la table matieres_modeles</h2>";

try {
    // Vérifier si la table existe déjà
    $stmt = $pdo->query("SHOW TABLES LIKE 'matieres_modeles'");
    $tableExists = $stmt->rowCount() > 0;

    if ($tableExists) {
        echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
        echo "✅ La table matieres_modeles existe déjà !";
        echo "</div>";

        // Vérifier la structure
        $stmt = $pdo->query("DESCRIBE matieres_modeles");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<h3>Structure actuelle :</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";

    } else {
        echo "<div style='color: orange; background: #fff3cd; padding: 10px; margin: 10px 0;'>";
        echo "⚠️ La table matieres_modeles n'existe pas. Création en cours...";
        echo "</div>";

        // Créer la table
        $sql = "
            CREATE TABLE matieres_modeles (
              id INT AUTO_INCREMENT PRIMARY KEY,
              niveau ENUM('CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2') NOT NULL UNIQUE,
              modeles_data LONGTEXT NOT NULL COMMENT 'Données JSON des matières du modèle',
              actif BOOLEAN NOT NULL DEFAULT TRUE,
              date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              date_modification TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB COMMENT='Modèles personnalisés de matières par niveau';
        ";

        $pdo->exec($sql);

        echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
        echo "✅ Table matieres_modeles créée avec succès !";
        echo "</div>";

        // Vérifier la création
        $stmt = $pdo->query("DESCRIBE matieres_modeles");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<h3>Structure créée :</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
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
            echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
            echo "✅ Test d'insertion réussi";
            echo "</div>";

            // Vérifier que l'insertion a bien eu lieu
            $stmt_check = $pdo->prepare("SELECT * FROM matieres_modeles WHERE niveau = ?");
            $stmt_check->execute(['TEST_CREATION']);
            $row = $stmt_check->fetch(PDO::FETCH_ASSOC);

            if ($row && isset($row['modeles_data'])) {
                echo "<h4>Données insérées :</h4>";
                $decoded_data = json_decode($row['modeles_data'], true);
                if ($decoded_data !== null) {
                    echo "<pre>" . print_r($decoded_data, true) . "</pre>";
                } else {
                    echo "<div style='color: orange; background: #fff3cd; padding: 10px; margin: 10px 0;'>";
                    echo "⚠️ Données JSON invalides : " . $row['modeles_data'];
                    echo "</div>";
                }
            } else {
                echo "<div style='color: orange; background: #fff3cd; padding: 10px; margin: 10px 0;'>";
                echo "⚠️ Impossible de récupérer les données de test (mais l'insertion semble avoir fonctionné)";
                echo "</div>";
            }

            // Supprimer le test
            $delete_stmt = $pdo->prepare("DELETE FROM matieres_modeles WHERE niveau = ?");
            $delete_result = $delete_stmt->execute(['TEST_CREATION']);

            if ($delete_result) {
                echo "<div style='color: blue; background: #e6f3ff; padding: 10px; margin: 10px 0;'>";
                echo "ℹ️ Données de test supprimées";
                echo "</div>";
            } else {
                echo "<div style='color: orange; background: #fff3cd; padding: 10px; margin: 10px 0;'>";
                echo "⚠️ Impossible de supprimer les données de test (mais ce n'est pas grave)";
                echo "</div>";
            }
        } else {
            echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
            echo "❌ Échec du test d'insertion";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
        echo "❌ Erreur lors du test : " . $e->getMessage();
        echo "</div>";
    }

    // Vérifier le nombre total d'enregistrements
    try {
        $stmt_count = $pdo->query("SELECT COUNT(*) FROM matieres_modeles");
        $total = $stmt_count->fetchColumn();
    } catch (Exception $e) {
        echo "<div style='color: orange; background: #fff3cd; padding: 10px; margin: 10px 0;'>";
        echo "⚠️ Impossible de compter les enregistrements : " . $e->getMessage();
        echo "</div>";
        $total = "?";
    }

    echo "<h3>État final</h3>";
    echo "<div style='background: #f8f9fa; padding: 10px; margin: 10px 0;'>";
    echo "📊 Nombre total de modèles : <strong>$total</strong><br>";
    echo "✅ Table prête pour l'utilisation";
    echo "</div>";

} catch (PDOException $e) {
    echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
    echo "<strong>❌ Erreur MySQL :</strong> " . $e->getMessage() . "<br>";
    echo "<strong>Code d'erreur :</strong> " . $e->getCode();
    echo "</div>";

    echo "<h3>Solutions possibles :</h3>";
    echo "<ul>";
    echo "<li>Vérifiez que vous avez les permissions CREATE sur la base de données</li>";
    echo "<li>Vérifiez que MySQL est démarré</li>";
    echo "<li>Essayez de créer la table manuellement dans phpMyAdmin</li>";
    echo "</ul>";
} catch (Exception $e) {
    echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
    echo "<strong>❌ Erreur générale :</strong> " . $e->getMessage();
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='debug_reset.php'>Retour au diagnostic</a> | <a href='reset_safe.php'>Procéder au reset</a> | <a href='dashboard.php'>Tableau de bord</a></p>";
?>
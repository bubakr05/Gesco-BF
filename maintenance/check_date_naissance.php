<?php
require 'config/db.php';

echo "<h2>Vérification de la colonne date_naissance</h2>";

try {
    $stmt = $pdo->query('DESCRIBE eleves');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach($columns as $col) {
        if($col['Field'] == 'date_naissance') {
            echo "<h3>Structure de la colonne date_naissance:</h3>";
            echo "<ul>";
            echo "<li><strong>Champ:</strong> {$col['Field']}</li>";
            echo "<li><strong>Type:</strong> {$col['Type']}</li>";
            echo "<li><strong>Null:</strong> {$col['Null']}</li>";
            echo "<li><strong>Default:</strong> " . ($col['Default'] ?? 'NULL') . "</li>";
            echo "</ul>";

            if ($col['Null'] === 'YES') {
                echo "<p style='color:green'>✅ La colonne accepte les valeurs NULL</p>";
            } else {
                echo "<p style='color:red'>❌ La colonne n'accepte pas les valeurs NULL</p>";
            }
        }
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur: " . $e->getMessage() . "</p>";
}
?>
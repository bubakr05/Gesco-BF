<?php
/**
 * Vérification rapide de la structure des tables liées aux élèves
 */

require 'config/db.php';

echo "<h2>🔍 Vérification de la Structure des Tables</h2>";

$tables_to_check = ['eleves', 'inscriptions', 'classes', 'annees_scolaires'];

foreach ($tables_to_check as $table) {
    echo "<h3>Table: $table</h3>";

    try {
        // Vérifier si la table existe
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() == 0) {
            echo "<p style='color:red'>❌ Table '$table' n'existe pas !</p>";
            continue;
        }

        // Afficher la structure
        $stmt_desc = $pdo->query("DESCRIBE $table");
        $columns = $stmt_desc->fetchAll(PDO::FETCH_ASSOC);

        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";

        // Compter les enregistrements
        $stmt_count = $pdo->query("SELECT COUNT(*) as total FROM $table");
        $count = $stmt_count->fetch()['total'];
        echo "<p>Nombre d'enregistrements: <strong>$count</strong></p>";

    } catch (Exception $e) {
        echo "<p style='color:red'>Erreur: " . $e->getMessage() . "</p>";
    }
}

// Vérification des contraintes de clés étrangères
echo "<h3>Vérification des clés étrangères</h3>";

try {
    $stmt_fk = $pdo->query("
        SELECT
            TABLE_NAME,
            COLUMN_NAME,
            CONSTRAINT_NAME,
            REFERENCED_TABLE_NAME,
            REFERENCED_COLUMN_NAME
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
        WHERE REFERENCED_TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME IN ('eleves', 'inscriptions', 'classes')
        ORDER BY TABLE_NAME, COLUMN_NAME
    ");
    $fks = $stmt_fk->fetchAll(PDO::FETCH_ASSOC);

    if (empty($fks)) {
        echo "<p style='color:orange'>⚠️ Aucune clé étrangère trouvée</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Table</th><th>Colonne</th><th>Référence</th><th>Contrainte</th></tr>";
        foreach ($fks as $fk) {
            echo "<tr>";
            echo "<td>{$fk['TABLE_NAME']}</td>";
            echo "<td>{$fk['COLUMN_NAME']}</td>";
            echo "<td>{$fk['REFERENCED_TABLE_NAME']}.{$fk['REFERENCED_COLUMN_NAME']}</td>";
            echo "<td>{$fk['CONSTRAINT_NAME']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

} catch (Exception $e) {
    echo "<p style='color:orange'>Impossible de vérifier les clés étrangères: " . $e->getMessage() . "</p>";
}

echo "<h3>Test de requête de liste d'élèves</h3>";

try {
    // Simuler la requête utilisée dans eleves.php
    $annee_id = 1; // ID d'exemple
    $stmt_test = $pdo->prepare("
        SELECT e.*, c.niveau, c.section
        FROM eleves e
        JOIN inscriptions i ON e.id = i.eleve_id
        JOIN classes c ON i.classe_id = c.id
        WHERE i.annee_id = ?
        LIMIT 5
    ");
    $stmt_test->execute([$annee_id]);
    $resultats = $stmt_test->fetchAll(PDO::FETCH_ASSOC);

    echo "<p>Requête test exécutée avec succès. Résultats trouvés: <strong>" . count($resultats) . "</strong></p>";

    if (!empty($resultats)) {
        echo "<p>Exemples d'élèves trouvés:</p>";
        echo "<ul>";
        foreach ($resultats as $eleve) {
            echo "<li><strong>{$eleve['matricule']}</strong> - {$eleve['nom']} {$eleve['prenoms']} ({$eleve['niveau']} - {$eleve['section']})</li>";
        }
        echo "</ul>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur dans la requête de test: " . $e->getMessage() . "</p>";
}
?>
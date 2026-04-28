<?php
/**
 * Quick test to verify PDO configuration
 */
require 'config/db.php';

echo "<!DOCTYPE html><html><head><title>Test PDO Config</title></head><body>";
echo "<h1>Test Configuration PDO</h1>";

// Check PDO attributes
$attrs = [
    'ERRMODE' => $pdo->getAttribute(PDO::ATTR_ERRMODE),
    'DEFAULT_FETCH_MODE' => $pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE),
    'MYSQL_USE_BUFFERED_QUERY' => $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY)
];

echo "<pre>";
print_r($attrs);
echo "</pre>";

// Test the problematic query
try {
    echo "<h2>Test SHOW TABLES</h2>";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>✓ Nombre de tables: " . count($tables) . "</p>";
    
    echo "<h2>Test OPTIMIZE</h2>";
    foreach ($tables as $table) {
        $pdo->exec("OPTIMIZE TABLE `$table`");
        echo "<p>✓ Table optimisée: $table</p>";
    }
    
    echo "<h2 style='color:green;'>✓ TOUT FONCTIONNE!</h2>";
} catch (Exception $e) {
    echo "<h2 style='color:red;'>✗ ERREUR</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}

echo "</body></html>";

<?php
require 'config/db.php';
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables: " . implode(", ", $tables);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

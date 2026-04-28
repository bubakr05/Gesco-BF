<?php
require 'config/db.php';
$log = [];

// 1. Check Year
$stmt = $pdo->query("SELECT * FROM annees_scolaires WHERE active=1");
$year = $stmt->fetch();
$log[] = "Active Year: " . ($year ? "YES (ID: {$year['id']}, Lib: {$year['libelle']})" : "NO - PLEASE ACTIVATE A SCHOOL YEAR");

// 2. Check Table Existence and Structure
try {
    $stmt = $pdo->query("DESCRIBE finance_categories");
    $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $log[] = "Table finance_categories: EXISTS";
    $log[] = "Columns: " . implode(', ', $cols);
} catch (Exception $e) {
    $log[] = "Table finance_categories: CRITICAL ERROR - " . $e->getMessage();
}

file_put_contents('debug_log.txt', implode("\n", $log));
echo "Log written to debug_log.txt\n";
?>

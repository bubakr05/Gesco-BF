<?php
require_once 'config/db.php';
require_once 'session_check.php';

echo "<h1>DB Stats</h1>";
echo "Selected Annee ID: " . ($_SESSION['selected_annee_id'] ?? 'NULL') . "<br>";

$tables = ['annees_scolaires', 'classes', 'eleves', 'inscriptions', 'matieres', 'notes'];
foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        echo "Table <b>$table</b>: " . $stmt->fetchColumn() . " rows<br>";
    } catch (Exception $e) {
        echo "Table <b>$table</b>: ERROR - " . $e->getMessage() . "<br>";
    }
}

// Check labels
if (isset($_SESSION['selected_annee_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE annee_scolaires_id = ?");
    $stmt->execute([$_SESSION['selected_annee_id']]);
    echo "Classes for selected year: " . $stmt->fetchColumn() . "<br>";
}
?>

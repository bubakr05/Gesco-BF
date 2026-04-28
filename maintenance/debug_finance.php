<?php
require 'config/db.php';

echo "<h1>Diagnostic Finance</h1>";

// 1. Active Year
$stmt = $pdo->query("SELECT * FROM annees_scolaires WHERE active=1");
$activeYear = $stmt->fetch();

if ($activeYear) {
    echo "<h2 style='color:green'>Année Active: " . htmlspecialchars($activeYear['libelle']) . " (ID: " . $activeYear['id'] . ")</h2>";
} else {
    echo "<h2 style='color:red'>AUCUNE ANNÉE ACTIVE</h2>";
}

// 2. All Categories
echo "<h3>Toutes les Catégories en base :</h3>";
echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Libellé</th><th>ID Année Liée</th></tr>";

$cats = $pdo->query("SELECT * FROM finance_categories")->fetchAll();
foreach ($cats as $c) {
    $match = ($activeYear && $c['annee_scolaires_id'] == $activeYear['id']) ? "✅ OUI" : "❌ NON";
    echo "<tr>";
    echo "<td>{$c['id']}</td>";
    echo "<td>{$c['libelle']}</td>";
    echo "<td>{$c['annee_scolaires_id']} (Visible dans l'année active ? $match)</td>";
    echo "</tr>";
}
echo "</table>";

if (empty($cats)) {
    echo "<p>Aucune catégorie trouvée dans la base de données.</p>";
}
?>

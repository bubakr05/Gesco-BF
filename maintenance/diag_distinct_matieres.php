<?php
require 'config/db.php';
$stmt = $pdo->query('SELECT DISTINCT libelle FROM matieres ORDER BY libelle');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "DISTINCT LIBELLES (" . count($rows) . "):\n";
foreach($rows as $row) {
    echo "- " . $row['libelle'] . "\n";
}
?>

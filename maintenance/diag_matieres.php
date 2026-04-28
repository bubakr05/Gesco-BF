<?php
require 'config/db.php';
$stmt = $pdo->query('SELECT * FROM matieres');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "TOTAL ROWS: " . count($rows) . "\n";
foreach($rows as $row) {
    echo $row['id'] . ' | ' . $row['libelle'] . ' | ' . $row['niveau'] . "\n";
}
$stmt2 = $pdo->query('SELECT COUNT(DISTINCT libelle) as nb FROM matieres');
echo "DISTINCT LIBELLE: " . $stmt2->fetch()['nb'] . "\n";
?>

<?php
require 'config/db.php';
$stmt = $pdo->query('SELECT * FROM matieres');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('diag_full_subjects.log', "TOTAL ROWS: " . count($rows) . "\n");
foreach($rows as $row) {
    file_put_contents('diag_full_subjects.log', $row['id'] . ' | ' . $row['libelle'] . ' | ' . $row['niveau'] . "\n", FILE_APPEND);
}
?>

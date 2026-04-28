<?php
require 'config/db.php';
$stmt = $pdo->query('SELECT DISTINCT libelle FROM matieres ORDER BY libelle');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('diag_subjects.log', "DISTINCT LIBELLES (" . count($rows) . "):\n");
foreach($rows as $row) {
    file_put_contents('diag_subjects.log', "- " . $row['libelle'] . "\n", FILE_APPEND);
}
?>

<?php
require 'config/db.php';
try {
    $sql = file_get_contents('sql/migration_finance_stock.sql');
    $pdo->exec($sql);
    echo "Migration réussie !";
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}

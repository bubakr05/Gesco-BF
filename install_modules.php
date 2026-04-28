<?php
require 'config/db.php';

try {
    $sql = file_get_contents('sql/create_module_management.sql');
    $pdo->exec($sql);
    echo "✅ Table app_modules créée et peuplée avec succès.";
} catch (PDOException $e) {
    die("❌ Erreur : " . $e->getMessage());
}
?>

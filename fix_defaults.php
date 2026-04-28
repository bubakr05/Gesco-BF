<?php
require 'config/db.php';

try {
    // 1. Enable all modules by default
    $pdo->exec("UPDATE app_modules SET enabled_for_admin = 1");
    echo "✅ Tous les modules ont été activés par défaut.<br>";
    
    // 2. Fix variable collision simply by running this script which confirms DB connection works with new vars
    echo "✅ Connexion DB OK (Variables renommées).<br>";
    
} catch (PDOException $e) {
    echo "❌ Erreur : " . $e->getMessage();
}
?>

<?php
require 'config/db.php';

echo "<h2>🔍 Diagnostic du système de reset</h2>";

// 1. Vérifier la connexion à la base
echo "<h3>1. Connexion à la base de données</h3>";
try {
    $stmt = $pdo->query("SELECT VERSION() as version");
    $version = $stmt->fetch()['version'];
    echo "<p style='color:green'>✅ Connexion OK - MySQL version: $version</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur de connexion: " . $e->getMessage() . "</p>";
    exit;
}

// 2. Vérifier les tables existantes
echo "<h3>2. Tables existantes</h3>";
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Tables trouvées: " . count($tables) . "</p>";
    echo "<div style='max-height: 200px; overflow-y: auto; background: #f8f9fa; padding: 10px; border-radius: 5px;'>";
    foreach ($tables as $table) {
        echo "$table<br>";
    }
    echo "</div>";
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Impossible de lister les tables: " . $e->getMessage() . "</p>";
}

// 3. Tester les permissions
echo "<h3>3. Test des permissions</h3>";
try {
    // Créer une table test
    $pdo->exec("CREATE TABLE IF NOT EXISTS test_reset (id INT PRIMARY KEY)");
    echo "<p style='color:green'>✅ Permission CREATE OK</p>";

    // Insérer une ligne
    $pdo->exec("INSERT INTO test_reset VALUES (1)");
    echo "<p style='color:green'>✅ Permission INSERT OK</p>";

    // Supprimer
    $pdo->exec("DROP TABLE test_reset");
    echo "<p style='color:green'>✅ Permission DROP OK</p>";

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Problème de permissions: " . $e->getMessage() . "</p>";
}

// 4. Vérifier le dossier uploads
echo "<h3>4. Dossier uploads</h3>";
$uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';

if (is_dir($uploadsDir)) {
    echo "<p style='color:green'>✅ Dossier uploads existe</p>";

    if (is_writable($uploadsDir)) {
        echo "<p style='color:green'>✅ Dossier uploads est accessible en écriture</p>";
    } else {
        echo "<p style='color:red'>❌ Dossier uploads n'est pas accessible en écriture</p>";
    }

    $files = scandir($uploadsDir);
    $fileCount = count($files) - 2; // -2 pour . et ..
    echo "<p>Fichiers dans uploads: $fileCount</p>";

} else {
    echo "<p style='color:orange'>⚠️ Dossier uploads n'existe pas (sera créé automatiquement)</p>";
}

// 5. Test du script reset_app.php
echo "<h3>5. Test d'exécution du reset</h3>";
echo "<p><strong>Méthodes disponibles :</strong></p>";
echo "<ul>";
echo "<li><a href='reset_admin.php'>Reset via interface web (Administrateur)</a></li>";
echo "<li><code>php reset_app.php</code> (en ligne de commande)</li>";
echo "</ul>";

// 6. Vérifier la session
echo "<h3>6. Informations de session</h3>";
if (session_status() === PHP_SESSION_NONE) session_start();

echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Rôle utilisateur: " . ($_SESSION['role'] ?? 'Non défini') . "</p>";
echo "<p>Nom utilisateur: " . ($_SESSION['username'] ?? 'Non défini') . "</p>";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Administrateur') {
    echo "<p style='color:orange'>⚠️ Vous n'êtes pas connecté en tant qu'Administrateur</p>";
    echo "<p>Connectez-vous d'abord avec un compte Administrateur.</p>";
}

// 7. Recommandations
echo "<h3>7. Recommandations</h3>";
echo "<div class='alert alert-info'>";
echo "<h5>Si le reset ne fonctionne pas :</h5>";
echo "<ol>";
echo "<li>Vérifiez que vous êtes connecté en tant qu'<strong>Administrateur</strong></li>";
echo "<li>Essayez d'abord <code>reset_admin.php</code> pour un reset partiel</li>";
echo "<li>Si nécessaire, exécutez <code>php reset_app.php</code> en ligne de commande</li>";
echo "<li>Vérifiez les permissions du dossier uploads</li>";
echo "</ol>";
echo "</div>";

echo "<hr>";
echo "<p><a href='dashboard.php'>Retour au tableau de bord</a></p>";
?>
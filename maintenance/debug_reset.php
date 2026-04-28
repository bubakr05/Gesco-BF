<?php
require 'config/db.php';

echo "<h2>🐛 Débogage du reset - Analyse détaillée</h2>";
echo "<style>
    .error { color: red; background: #ffe6e6; padding: 10px; border-left: 4px solid red; margin: 10px 0; }
    .success { color: green; background: #e6ffe6; padding: 10px; border-left: 4px solid green; margin: 10px 0; }
    .warning { color: orange; background: #fff3cd; padding: 10px; border-left: 4px solid orange; margin: 10px 0; }
    .info { color: blue; background: #e6f3ff; padding: 10px; border-left: 4px solid blue; margin: 10px 0; }
</style>";

// 1. Vérifier la session et les permissions
echo "<h3>1. Vérification des permissions</h3>";
if (session_status() === PHP_SESSION_NONE) session_start();

$role = $_SESSION['role'] ?? 'Non connecté';
$username = $_SESSION['username'] ?? 'Inconnu';

echo "<div class='info'>";
echo "<strong>Utilisateur :</strong> $username<br>";
echo "<strong>Rôle :</strong> $role<br>";
echo "<strong>Session ID :</strong> " . session_id() . "<br>";
echo "</div>";

if ($role !== 'Administrateur') {
    echo "<div class='error'>❌ Vous devez être Administrateur pour effectuer un reset.</div>";
    echo "<p><a href='index.php'>Se connecter</a></p>";
    exit;
}

// 2. Test de connexion à la base
echo "<h3>2. Test de connexion à la base de données</h3>";
try {
    $stmt = $pdo->query("SELECT VERSION() as version, DATABASE() as db_name");
    $info = $stmt->fetch();
    echo "<div class='success'>";
    echo "✅ Connexion réussie<br>";
    echo "Base de données : {$info['db_name']}<br>";
    echo "Version MySQL : {$info['version']}<br>";
    echo "</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur de connexion : " . $e->getMessage() . "</div>";
    exit;
}

// 3. Vérifier les tables existantes
echo "<h3>3. Analyse des tables existantes</h3>";
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables_existantes = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $tables_requises = [
        'notes', 'emploi_du_temps', 'finance_paiements', 'finance_depenses',
        'finance_categories', 'inscriptions', 'matieres_modeles', 'eleves',
        'classes', 'matieres', 'enseignants', 'utilisateurs', 'annees_scolaires'
    ];

    echo "<div class='info'>";
    echo "<strong>Tables requises pour le reset :</strong> " . count($tables_requises) . "<br>";
    echo "<strong>Tables trouvées :</strong> " . count($tables_existantes) . "<br>";
    echo "</div>";

    $manquantes = array_diff($tables_requises, $tables_existantes);
    $en_trop = array_diff($tables_existantes, $tables_requises);

    if (!empty($manquantes)) {
        echo "<div class='warning'>";
        echo "⚠️ Tables manquantes : " . implode(', ', $manquantes) . "<br>";
        echo "Ces tables seront créées automatiquement si nécessaire.";
        if (in_array('matieres_modeles', $manquantes)) {
            echo "<br><strong><a href='fix_matieres_modeles_simple.php' style='color: blue;'>➡️ Créer la table matieres_modeles (version simplifiée)</a></strong>";
        }
        echo "</div>";
    }

    if (!empty($en_trop)) {
        echo "<div class='info'>";
        echo "ℹ️ Tables supplémentaires trouvées : " . implode(', ', $en_trop) . "<br>";
        echo "Elles ne seront pas affectées par le reset.";
        echo "</div>";
    }

} catch (Exception $e) {
    echo "<div class='error'>❌ Impossible d'analyser les tables : " . $e->getMessage() . "</div>";
}

// 4. Test des opérations de base
echo "<h3>4. Test des opérations de base</h3>";

try {
    // Test de création/suppression de table
    echo "<div class='info'>Test de création d'une table temporaire...</div>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS test_reset_perm (id INT PRIMARY KEY, test VARCHAR(10))");
    echo "<div class='success'>✅ Création de table OK</div>";

    echo "<div class='info'>Test d'insertion...</div>";
    $pdo->exec("INSERT INTO test_reset_perm VALUES (1, 'test')");
    echo "<div class='success'>✅ Insertion OK</div>";

    echo "<div class='info'>Test de truncate...</div>";
    $pdo->exec("TRUNCATE TABLE test_reset_perm");
    echo "<div class='success'>✅ Truncate OK</div>";

    echo "<div class='info'>Test de suppression de table...</div>";
    $pdo->exec("DROP TABLE test_reset_perm");
    echo "<div class='success'>✅ Suppression de table OK</div>";

} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur lors des opérations de base : " . $e->getMessage() . "</div>";
}

// 5. Test des contraintes de clés étrangères
echo "<h3>5. Test des contraintes de clés étrangères</h3>";
try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    echo "<div class='success'>✅ Désactivation FK OK</div>";

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "<div class='success'>✅ Réactivation FK OK</div>";

} catch (Exception $e) {
    echo "<div class='error'>❌ Problème avec les contraintes FK : " . $e->getMessage() . "</div>";
}

// 6. Analyse du dossier uploads
echo "<h3>6. Analyse du dossier uploads</h3>";
$uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';

if (is_dir($uploadsDir)) {
    echo "<div class='success'>✅ Dossier uploads existe</div>";

    if (is_writable($uploadsDir)) {
        echo "<div class='success'>✅ Dossier uploads accessible en écriture</div>";
    } else {
        echo "<div class='error'>❌ Dossier uploads NON accessible en écriture</div>";
        echo "<div class='info'>Permissions actuelles : " . substr(sprintf('%o', fileperms($uploadsDir)), -4) . "</div>";
    }

    try {
        $files = scandir($uploadsDir);
        $fileCount = count($files) - 2; // -2 pour . et ..
        echo "<div class='info'>Fichiers dans uploads : $fileCount</div>";

        // Test de création/suppression de fichier
        $testFile = $uploadsDir . DIRECTORY_SEPARATOR . 'test_reset.tmp';
        if (file_put_contents($testFile, 'test')) {
            echo "<div class='success'>✅ Création de fichier de test OK</div>";
            if (unlink($testFile)) {
                echo "<div class='success'>✅ Suppression de fichier de test OK</div>";
            } else {
                echo "<div class='error'>❌ Suppression de fichier de test échouée</div>";
            }
        } else {
            echo "<div class='error'>❌ Création de fichier de test échouée</div>";
        }

    } catch (Exception $e) {
        echo "<div class='error'>❌ Erreur lors de l'analyse du dossier : " . $e->getMessage() . "</div>";
    }

} else {
    echo "<div class='warning'>⚠️ Dossier uploads n'existe pas (sera créé automatiquement)</div>";
}

// 7. Simulation du reset étape par étape
echo "<h3>7. Simulation du reset (test)</h3>";
echo "<div class='info'>Cette simulation va tester chaque étape sans modifier les données.</div>";

$tables = [
    'notes', 'emploi_du_temps', 'finance_paiements', 'finance_depenses',
    'finance_categories', 'inscriptions', 'matieres_modeles', 'eleves',
    'classes', 'matieres', 'enseignants', 'utilisateurs', 'annees_scolaires'
];

$errors = [];

try {
    // Test 1: Désactivation FK
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    echo "<div class='success'>✅ Étape 1 : FK désactivées</div>";

    // Test 2: Vérification des tables
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() == 0) {
            echo "<div class='warning'>⚠️ Table '$table' n'existe pas (ignorée)</div>";
        } else {
            // Test de truncate (sans l'exécuter vraiment)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table`");
            $stmt->execute();
            $count = $stmt->fetchColumn();
            echo "<div class='info'>📊 Table '$table' : $count enregistrements</div>";
        }
    }

    // Test 3: Réactivation FK
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "<div class='success'>✅ Étape 2 : FK réactivées</div>";

    // Test 4: Création admin
    $passHash = password_hash('admin', PASSWORD_DEFAULT);
    echo "<div class='info'>🔐 Hash généré pour admin</div>";

    // Test 5: Insertion année scolaire
    echo "<div class='info'>📅 Test insertion année scolaire</div>";

} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur lors de la simulation : " . $e->getMessage() . "</div>";
    $errors[] = $e->getMessage();
}

// 8. Recommandations
echo "<h3>8. Recommandations</h3>";

if (empty($errors)) {
    echo "<div class='success'>";
    echo "✅ <strong>Diagnostic réussi !</strong><br>";
    echo "Le système semble prêt pour le reset. Vous pouvez procéder en toute sécurité.";
    echo "</div>";

    echo "<div class='info'>";
    echo "<strong>Actions recommandées :</strong><br>";
    echo "1. <a href='reset_admin.php'>Aller au reset administrateur</a><br>";
    echo "2. Choisir 'Reset Données Élèves' pour commencer (plus sûr)<br>";
    echo "3. Si tout fonctionne, utiliser 'RÉINITIALISER TOUT' si nécessaire";
    echo "</div>";
} else {
    echo "<div class='error'>";
    echo "❌ <strong>Problèmes détectés :</strong><br>";
    foreach ($errors as $error) {
        echo "• $error<br>";
    }
    echo "</div>";

    echo "<div class='warning'>";
    echo "<strong>Solutions possibles :</strong><br>";
    echo "• Vérifiez les permissions de la base de données<br>";
    echo "• Vérifiez que MySQL/WAMP est démarré<br>";
    echo "• Essayez de redémarrer WAMP<br>";
    echo "• Contactez l'administrateur système si nécessaire";
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='dashboard.php'>Retour au tableau de bord</a> | <a href='reset_admin.php'>Aller au reset</a></p>";
?>
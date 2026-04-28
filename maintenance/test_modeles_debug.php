<?php
/**
 * Script de débogage pour la sauvegarde des modèles
 */

require 'config/db.php';

echo "<h2>Débogage de la sauvegarde des modèles</h2>";

// 1. Vérifier que la table existe
echo "<h3>1. Vérification de la table matieres_modeles</h3>";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'matieres_modeles'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color:green'>✅ Table matieres_modeles existe</p>";

        // Vérifier la structure
        $stmt = $pdo->query("DESCRIBE matieres_modeles");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Colonnes de la table :</p><ul>";
        foreach ($columns as $col) {
            echo "<li>{$col['Field']} - {$col['Type']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color:red'>❌ Table matieres_modeles n'existe pas</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur: " . $e->getMessage() . "</p>";
}

// 2. Tester l'insertion manuelle
echo "<h3>2. Test d'insertion manuelle</h3>";
try {
    $test_data = [
        ['libelle' => 'Test Math', 'sur_combien' => 20],
        ['libelle' => 'Test Français', 'sur_combien' => 20]
    ];
    $json_data = json_encode($test_data);

    echo "<p>Données de test: $json_data</p>";

    // Supprimer l'ancien
    $pdo->prepare('DELETE FROM matieres_modeles WHERE niveau = ?')->execute(['TEST']);

    // Insérer le nouveau
    $stmt = $pdo->prepare('INSERT INTO matieres_modeles (niveau, modeles_data, actif, date_creation, date_modification) VALUES (?, ?, 1, NOW(), NOW())');
    $result = $stmt->execute(['TEST', $json_data]);

    if ($result) {
        echo "<p style='color:green'>✅ Insertion réussie</p>";

        // Vérifier la récupération
        $stmt_check = $pdo->prepare('SELECT * FROM matieres_modeles WHERE niveau = ?');
        $stmt_check->execute(['TEST']);
        $row = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            echo "<p>Récupération réussie:</p>";
            echo "<pre>" . print_r($row, true) . "</pre>";

            $decoded = json_decode($row['modeles_data'], true);
            echo "<p>Données décodées:</p>";
            echo "<pre>" . print_r($decoded, true) . "</pre>";
        }
    } else {
        echo "<p style='color:red'>❌ Échec de l'insertion</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur: " . $e->getMessage() . "</p>";
}

// 3. Simuler un appel AJAX
echo "<h3>3. Simulation d'appel AJAX</h3>";
try {
    // Simuler les données POST
    $_POST['action'] = 'save_modele';
    $_POST['niveau'] = 'TEST2';
    $_POST['modeles'] = json_encode([
        ['libelle' => 'Ajax Math', 'sur_combien' => 20],
        ['libelle' => 'Ajax Français', 'sur_combien' => 20]
    ]);

    // Simuler l'en-tête AJAX
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

    // Inclure le fichier d'action (attention, cela peut causer des conflits)
    echo "<p>Simulation de l'appel AJAX avec les données POST...</p>";
    echo "<p>Action: {$_POST['action']}</p>";
    echo "<p>Niveau: {$_POST['niveau']}</p>";
    echo "<p>Modèles: {$_POST['modeles']}</p>";
    echo "<p>AJAX: {$_SERVER['HTTP_X_REQUESTED_WITH']}</p>";

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur: " . $e->getMessage() . "</p>";
}

// 4. Vérifier les logs
echo "<h3>4. Vérification des logs</h3>";
echo "<p>Vérifiez le fichier de logs PHP (généralement dans /var/log/php/error.log ou le répertoire des logs de votre serveur)</p>";
echo "<p>Ou vérifiez la console du navigateur (F12 > Console) pour les logs JavaScript</p>";

echo "<hr>";
echo "<p><a href='matieres.php?mode=models'>Retour à la gestion des modèles</a></p>";
?>
<?php
/**
 * Script de test pour vérifier la sauvegarde des modèles
 */

require 'config/db.php';

echo "<h2>Test de sauvegarde des modèles</h2>";

// Simuler un appel AJAX
if (isset($_GET['test_ajax'])) {
    // Simuler les données POST
    $_POST['action'] = 'save_modele';
    $_POST['niveau'] = 'TEST_AJAX';
    $_POST['modeles'] = json_encode([
        ['libelle' => 'Test AJAX Maths', 'sur_combien' => 20],
        ['libelle' => 'Test AJAX Français', 'sur_combien' => 20]
    ]);

    // Simuler l'en-tête AJAX
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

    echo "<h3>Simulation d'appel AJAX</h3>";
    echo "<p>Action: {$_POST['action']}</p>";
    echo "<p>Niveau: {$_POST['niveau']}</p>";
    echo "<p>AJAX Header: {$_SERVER['HTTP_X_REQUESTED_WITH']}</p>";

    // Inclure le fichier d'action
    require 'matieres_action.php';
    exit;
}

// Test normal
echo "<h3>Test de sauvegarde normale</h3>";
try {
    $test_data = [
        ['libelle' => 'Test Normal Maths', 'sur_combien' => 20],
        ['libelle' => 'Test Normal Français', 'sur_combien' => 20]
    ];

    // Supprimer l'ancien
    $pdo->prepare('DELETE FROM matieres_modeles WHERE niveau = ?')->execute(['TEST_NORMAL']);

    // Insérer le nouveau
    $stmt = $pdo->prepare('INSERT INTO matieres_modeles (niveau, modeles_data, actif, date_creation, date_modification) VALUES (?, ?, 1, NOW(), NOW())');
    $result = $stmt->execute(['TEST_NORMAL', json_encode($test_data)]);

    if ($result) {
        echo "<p style='color:green'>✅ Sauvegarde normale réussie</p>";

        // Vérifier
        $stmt_check = $pdo->prepare('SELECT modeles_data FROM matieres_modeles WHERE niveau = ?');
        $stmt_check->execute(['TEST_NORMAL']);
        $saved = $stmt_check->fetchColumn();

        if ($saved) {
            $decoded = json_decode($saved, true);
            echo "<p>Données sauvegardées: " . count($decoded) . " matières</p>";
        }
    } else {
        echo "<p style='color:red'>❌ Échec de la sauvegarde normale</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='?test_ajax=1'>Tester l'appel AJAX</a></p>";
echo "<p><a href='matieres.php?mode=models'>Retour à la gestion des modèles</a></p>";
?>
<?php
/**
 * Migration : Ajouter la table matieres_modeles
 * À exécuter pour ajouter la fonctionnalité de modèles personnalisés aux installations existantes
 */

require 'config/db.php';

echo "<h2>Migration : Ajout de la table matieres_modeles</h2>";

try {
    // Vérifier si la table existe déjà
    $stmt = $pdo->query("SHOW TABLES LIKE 'matieres_modeles'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color:blue'>ℹ️ La table matieres_modeles existe déjà. Migration ignorée.</p>";
        exit;
    }

    echo "<p>Création de la table matieres_modeles...</p>";

    // Créer la table
    $sql = "
        CREATE TABLE matieres_modeles (
          id INT AUTO_INCREMENT PRIMARY KEY,
          niveau ENUM('CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2') NOT NULL UNIQUE,
          modeles_data LONGTEXT NOT NULL COMMENT 'Données JSON des matières du modèle',
          actif BOOLEAN NOT NULL DEFAULT TRUE,
          date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          date_modification TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB COMMENT='Modèles personnalisés de matières par niveau';
    ";

    $pdo->exec($sql);
    echo "<p style='color:green'>✅ Table matieres_modeles créée avec succès !</p>";

    // Vérifier la création
    $stmt = $pdo->query("DESCRIBE matieres_modeles");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Colonnes créées :</p><ul>";
    foreach ($columns as $col) {
        echo "<li><strong>{$col['Field']}</strong> - {$col['Type']} ({$col['Key']})</li>";
    }
    echo "</ul>";

    echo "<h3>Test de fonctionnalité</h3>";

    // Tester une insertion
    $test_modele = [
        ['libelle' => 'Mathématiques', 'sur_combien' => 20],
        ['libelle' => 'Français', 'sur_combien' => 20],
        ['libelle' => 'Histoire-Géographie', 'sur_combien' => 20]
    ];

    $stmt = $pdo->prepare("INSERT INTO matieres_modeles (niveau, modeles_data, actif) VALUES (?, ?, 1)");
    $result = $stmt->execute(['TEST_MIGRATION', json_encode($test_modele)]);

    if ($result) {
        echo "<p style='color:green'>✅ Test d'insertion réussi</p>";

        // Vérifier la récupération
        $stmt_check = $pdo->prepare("SELECT * FROM matieres_modeles WHERE niveau = ?");
        $stmt_check->execute(['TEST_MIGRATION']);
        $row = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            echo "<p>Données récupérées :</p>";
            echo "<pre>" . print_r(json_decode($row['modeles_data'], true), true) . "</pre>";
        }

        // Supprimer le test
        $pdo->prepare("DELETE FROM matieres_modeles WHERE niveau = ?")->execute(['TEST_MIGRATION']);
        echo "<p>✅ Nettoyage du test effectué</p>";
    } else {
        echo "<p style='color:red'>❌ Échec du test d'insertion</p>";
    }

    echo "<h3>Migration terminée avec succès !</h3>";
    echo "<p style='color:green'>🎉 La fonctionnalité de modèles personnalisés est maintenant disponible.</p>";

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Erreur lors de la migration : " . $e->getMessage() . "</p>";
    echo "<p>Vérifiez les permissions de la base de données et réessayez.</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur inattendue : " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='matieres.php?mode=models'>Tester la fonctionnalité de modèles</a></p>";
echo "<p><a href='matieres.php'>Retour à la gestion des matières</a></p>";
?>
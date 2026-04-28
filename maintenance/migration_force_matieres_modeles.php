<?php
/**
 * Migration forcée pour créer la table matieres_modeles
 * À exécuter si le reset échoue
 */

require 'config/db.php';

echo "<h2>🚀 Migration forcée - Table matieres_modeles</h2>";

try {
    // Vérifier l'existence
    $stmt = $pdo->query("SHOW TABLES LIKE 'matieres_modeles'");
    $exists = $stmt->rowCount() > 0;

    if ($exists) {
        echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
        echo "✅ La table matieres_modeles existe déjà. Migration ignorée.";
        echo "</div>";
    } else {
        echo "<div style='color: blue; background: #e6f3ff; padding: 10px; margin: 10px 0;'>";
        echo "🔧 Création de la table matieres_modeles...";
        echo "</div>";

        $sql = "
            CREATE TABLE `matieres_modeles` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') NOT NULL,
              `modeles_data` longtext NOT NULL COMMENT 'Données JSON des matières du modèle',
              `actif` tinyint(1) NOT NULL DEFAULT 1,
              `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
              `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
              PRIMARY KEY (`id`),
              UNIQUE KEY `niveau` (`niveau`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Modèles personnalisés de matières par niveau';
        ";

        $pdo->exec($sql);

        echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
        echo "✅ Table matieres_modeles créée avec succès !";
        echo "</div>";

        // Insérer des données de test pour vérifier
        $test_data = json_encode([
            [
                'libelle' => 'Mathématiques',
                'sur_combien' => 20,
                'coefficient' => 1,
                'obligatoire' => true
            ],
            [
                'libelle' => 'Français',
                'sur_combien' => 20,
                'coefficient' => 1,
                'obligatoire' => true
            ],
            [
                'libelle' => 'Éducation Civique',
                'sur_combien' => 20,
                'coefficient' => 1,
                'obligatoire' => true
            ]
        ]);

        $stmt = $pdo->prepare("INSERT INTO matieres_modeles (niveau, modeles_data) VALUES (?, ?)");
        $stmt->execute(['CP1', $test_data]);

        echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
        echo "✅ Données de test insérées pour CP1";
        echo "</div>";
    }

    // Vérification finale
    $stmt = $pdo->query("SELECT COUNT(*) FROM matieres_modeles");
    $count = $stmt->fetchColumn();

    echo "<div style='background: #f8f9fa; padding: 10px; margin: 10px 0;'>";
    echo "📊 État final : <strong>$count</strong> modèles dans la table<br>";
    echo "✅ Migration terminée avec succès";
    echo "</div>";

} catch (PDOException $e) {
    echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
    echo "<strong>❌ Erreur MySQL :</strong> " . $e->getMessage() . "<br>";
    echo "<strong>Code :</strong> " . $e->getCode() . "<br>";
    echo "<strong>Ligne :</strong> " . $e->getLine();
    echo "</div>";

    // Suggestions de dépannage
    echo "<h3>Solutions de dépannage :</h3>";
    echo "<ol>";
    echo "<li>Vérifiez vos permissions MySQL (besoin de CREATE TABLE)</li>";
    echo "<li>Vérifiez que la base de données n'est pas en lecture seule</li>";
    echo "<li>Essayez de créer la table manuellement dans phpMyAdmin avec le SQL ci-dessous :</li>";
    echo "</ol>";

    echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>SQL à exécuter manuellement :</strong><br><br>";
    echo "<code style='font-family: monospace;'>";
    echo "CREATE TABLE `matieres_modeles` (<br>";
    echo "  `id` int(11) NOT NULL AUTO_INCREMENT,<br>";
    echo "  `niveau` enum('CP1','CP2','CE1','CE2','CM1','CM2') NOT NULL,<br>";
    echo "  `modeles_data` longtext NOT NULL COMMENT 'Données JSON des matières du modèle',<br>";
    echo "  `actif` tinyint(1) NOT NULL DEFAULT 1,<br>";
    echo "  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),<br>";
    echo "  `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),<br>";
    echo "  PRIMARY KEY (`id`),<br>";
    echo "  UNIQUE KEY `niveau` (`niveau`)<br>";
    echo ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Modèles personnalisés de matières par niveau';";
    echo "</code>";
    echo "</div>";
} catch (Exception $e) {
    echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
    echo "<strong>❌ Erreur générale :</strong> " . $e->getMessage();
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='debug_reset.php'>Retour au diagnostic</a> | <a href='reset_safe.php'>Procéder au reset</a> | <a href='dashboard.php'>Tableau de bord</a></p>";
?>
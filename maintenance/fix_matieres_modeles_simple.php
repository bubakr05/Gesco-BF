<?php
/**
 * Script simplifié pour créer la table matieres_modeles
 * Version ultra-robuste avec gestion d'erreurs minimale
 */

require 'config/db.php';

echo "<h2>🔧 Création simplifiée de matieres_modeles</h2>";

try {
    // Essayer de créer la table (ignore si elle existe déjà)
    $sql = "
        CREATE TABLE IF NOT EXISTS `matieres_modeles` (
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

    // Vérifier si la table existe maintenant
    $stmt = $pdo->query("SHOW TABLES LIKE 'matieres_modeles'");
    $exists = $stmt->rowCount() > 0;

    if ($exists) {
        echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
        echo "✅ Table matieres_modeles créée avec succès !";
        echo "</div>";

        echo "<div style='background: #e6f3ff; padding: 15px; border: 1px solid #007bff; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>✅ Prochaine étape :</h4>";
        echo "<p>La table est maintenant créée. Vous pouvez procéder au reset :</p>";
        echo "<a href='reset_safe.php' class='btn btn-success'>Procéder au reset sécurisé →</a>";
        echo "</div>";
    } else {
        echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
        echo "❌ Échec de création de la table malgré l'exécution SQL";
        echo "</div>";
    }

} catch (PDOException $e) {
    echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
    echo "<strong>❌ Erreur SQL :</strong> " . $e->getMessage() . "<br>";
    echo "<strong>Solution :</strong> Créez manuellement la table dans phpMyAdmin avec le SQL affiché ci-dessous.";
    echo "</div>";

    echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>SQL à copier-coller dans phpMyAdmin :</strong><br><br>";
    echo "<code style='font-family: monospace; font-size: 12px;'>";
    echo "CREATE TABLE IF NOT EXISTS `matieres_modeles` (<br>";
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
}

echo "<hr>";
echo "<p><a href='debug_reset.php'>Retour au diagnostic</a> | <a href='dashboard.php'>Tableau de bord</a></p>";
?>
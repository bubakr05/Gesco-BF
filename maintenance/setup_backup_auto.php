<?php
/**
 * Script de configuration des sauvegardes automatiques
 * Crée la table et la configuration par défaut
 */

require 'config/db.php';

echo "<h1>Configuration des Sauvegardes Automatiques</h1>";
echo "<hr>";

try {
    // 1. Créer la table de configuration des sauvegardes auto
    $sql_table = "CREATE TABLE IF NOT EXISTS config_backup_auto (
        id INT PRIMARY KEY AUTO_INCREMENT,
        actif TINYINT(1) DEFAULT 0,
        jour_semaine ENUM('Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche') DEFAULT 'Lundi',
        heure TIME DEFAULT '08:00:00',
        derniere_execution DATETIME NULL,
        prochaine_execution DATETIME NULL,
        email_notification VARCHAR(255) NULL,
        conserver_fichiers INT DEFAULT 10,
        date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
        date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";

    $pdo->exec($sql_table);
    echo "✅ Table 'config_backup_auto' créée avec succès.<br>";

    // 2. Vérifier si une configuration existe déjà
    $stmt_check = $pdo->query("SELECT COUNT(*) FROM config_backup_auto");
    $count = $stmt_check->fetchColumn();

    if ($count == 0) {
        // Insérer la configuration par défaut
        $sql_insert = "INSERT INTO config_backup_auto (actif, jour_semaine, heure, email_notification, conserver_fichiers)
                       VALUES (0, 'Lundi', '08:00:00', NULL, 10)";
        $pdo->exec($sql_insert);
        echo "✅ Configuration par défaut créée : <strong>Lundi à 08:00</strong> (désactivée).<br>";
    } else {
        echo "ℹ️ Configuration existante trouvée, pas de modification.<br>";
    }

    // 3. Créer la table d'historique des sauvegardes
    $sql_historique = "CREATE TABLE IF NOT EXISTS historique_backups (
        id INT PRIMARY KEY AUTO_INCREMENT,
        type_backup ENUM('Manuel', 'Automatique') DEFAULT 'Manuel',
        nom_fichier VARCHAR(255),
        taille_fichier BIGINT,
        chemin_fichier VARCHAR(500),
        statut ENUM('Succès', 'Erreur') DEFAULT 'Succès',
        message_erreur TEXT NULL,
        utilisateur_id INT NULL,
        date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
    )";

    $pdo->exec($sql_historique);
    echo "✅ Table 'historique_backups' créée avec succès.<br>";

    // 4. Afficher la configuration actuelle
    $config = $pdo->query("SELECT * FROM config_backup_auto ORDER BY id DESC LIMIT 1")->fetch();

    echo "<hr>";
    echo "<h3>📋 Configuration Actuelle</h3>";
    echo "<div style='background: #f0f8ff; padding: 15px; border-left: 4px solid #0066cc;'>";
    echo "<table style='width: 100%;'>";
    echo "<tr><td><strong>Statut :</strong></td><td>" . ($config['actif'] ? '<span style="color: green;">✅ Activé</span>' : '<span style="color: red;">❌ Désactivé</span>') . "</td></tr>";
    echo "<tr><td><strong>Jour :</strong></td><td>" . htmlspecialchars($config['jour_semaine']) . "</td></tr>";
    echo "<tr><td><strong>Heure :</strong></td><td>" . htmlspecialchars(substr($config['heure'], 0, 5)) . "</td></tr>";
    echo "<tr><td><strong>Conservation :</strong></td><td>" . $config['conserver_fichiers'] . " sauvegardes</td></tr>";
    echo "<tr><td><strong>Email notification :</strong></td><td>" . ($config['email_notification'] ?: '<em>Non configuré</em>') . "</td></tr>";
    echo "<tr><td><strong>Dernière exécution :</strong></td><td>" . ($config['derniere_execution'] ?: '<em>Jamais</em>') . "</td></tr>";
    echo "<tr><td><strong>Prochaine exécution :</strong></td><td>" . ($config['prochaine_execution'] ?: '<em>À calculer</em>') . "</td></tr>";
    echo "</table>";
    echo "</div>";

    echo "<hr>";
    echo "<h3>⚙️ Configuration du CRON</h3>";
    echo "<div style='background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107;'>";
    echo "<p><strong>Pour activer la sauvegarde automatique, vous devez configurer un CRON :</strong></p>";

    echo "<h4>Option 1 : CRON (Linux/Unix/Mac)</h4>";
    echo "<p>Ajoutez cette ligne dans votre crontab :</p>";
    echo "<pre style='background: #000; color: #0f0; padding: 10px;'>0 8 * * 1 php " . __DIR__ . "/backup_auto.php</pre>";
    echo "<p><small>Exécute chaque lundi à 8h00</small></p>";

    echo "<h4>Option 2 : Tâche planifiée Windows</h4>";
    echo "<p>Créez une tâche planifiée qui exécute :</p>";
    echo "<pre style='background: #000; color: #0f0; padding: 10px;'>php.exe \"" . __DIR__ . "\\backup_auto.php\"</pre>";
    echo "<p><small>Planifiez-la pour chaque lundi à 8h00</small></p>";

    echo "<h4>Option 3 : Service CRON externe (cPanel, Plesk, etc.)</h4>";
    echo "<p>Configurez un CRON job qui appelle :</p>";
    echo "<pre style='background: #000; color: #0f0; padding: 10px;'>curl " . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/backup_auto.php?key=VOTRE_CLE_SECRETE</pre>";
    echo "<p><small>⚠️ Pensez à configurer une clé secrète dans backup_auto.php pour sécuriser l'accès web</small></p>";

    echo "</div>";

    echo "<hr>";
    echo "<div style='background: #d4edda; padding: 15px; border-left: 4px solid #28a745; margin-top: 20px;'>";
    echo "<h3 style='color: #155724;'>✅ Installation Terminée</h3>";
    echo "<p>La configuration des sauvegardes automatiques est prête.</p>";
    echo "<p><strong>Prochaines étapes :</strong></p>";
    echo "<ul>";
    echo "<li>Configurez le CRON sur votre serveur</li>";
    echo "<li>Allez dans <strong>Maintenance → Système</strong> pour activer/configurer</li>";
    echo "<li>Testez la sauvegarde automatique</li>";
    echo "</ul>";
    echo "</div>";

    echo "<div style='margin-top: 30px; text-align: center;'>";
    echo "<a href='maintenance.php' style='padding: 10px 20px; background: #0066cc; color: white; text-decoration: none; border-radius: 5px;'>🛠️ Aller à Maintenance</a> ";
    echo "<a href='dashboard.php' style='padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>🏠 Retour au Dashboard</a>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545; margin-top: 20px;'>";
    echo "<h3 style='color: #721c24;'>❌ Erreur lors de l'installation</h3>";
    echo "<p><strong>Message :</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Fichier :</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Ligne :</strong> " . htmlspecialchars($e->getLine()) . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p style='text-align: center; color: #666; font-size: 0.9em;'>";
echo "&copy; " . date('Y') . " GESCO-BF | Configuration des sauvegardes automatiques";
echo "</p>";
?>

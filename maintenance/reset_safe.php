<?php
/**
 * Reset sécurisé avec gestion d'erreurs détaillée
 */
require 'session_check.php';
require 'config/db.php';

if ($role != 'Administrateur') {
    die("❌ Accès refusé");
}

$step = $_GET['step'] ?? 'confirm';
$error = $_GET['error'] ?? '';

echo "<h2>🔄 Reset Sécurisé - Étape par étape</h2>";

if ($error) {
    echo "<div style='color: red; background: #ffe6e6; padding: 10px; border-left: 4px solid red; margin: 10px 0;'>";
    echo "<strong>Erreur à l'étape précédente :</strong><br>$error";
    echo "</div>";
}

// Étape 1: Confirmation
if ($step === 'confirm') {
    ?>
    <div style="background: #fff3cd; padding: 20px; border: 2px solid #ffc107; border-radius: 5px; margin: 20px 0;">
        <h4>⚠️ Confirmation du reset</h4>
        <p>Cette action va supprimer :</p>
        <ul>
            <li>Toutes les notes</li>
            <li>Tous les élèves</li>
            <li>Tous les paiements</li>
            <li>Tous les fichiers uploadés</li>
        </ul>
        <p><strong>Données conservées :</strong> Classes, Matières, Enseignants, Utilisateurs</p>

        <a href="?step=backup" class="btn btn-warning" style="margin-right: 10px;">Continuer →</a>
        <a href="dashboard.php" class="btn btn-secondary">Annuler</a>
    </div>
    <?php
    exit;
}

// Étape 2: Sauvegarde (simulation)
if ($step === 'backup') {
    echo "<h3>Étape 1/4 : Vérification du système</h3>";

    $issues = [];

    // Vérifier les tables
    $tables_needed = ['eleves', 'notes', 'classes', 'matieres'];
    foreach ($tables_needed as $table) {
        try {
            $stmt = $pdo->query("SELECT 1 FROM `$table` LIMIT 1");
            echo "✅ Table $table : OK<br>";
        } catch (Exception $e) {
            $issues[] = "Table $table manquante";
            echo "❌ Table $table : PROBLÈME<br>";
        }
    }

    // Vérifier les permissions
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS test_perm (id INT)");
        $pdo->exec("DROP TABLE test_perm");
        echo "✅ Permissions base de données : OK<br>";
    } catch (Exception $e) {
        $issues[] = "Permissions insuffisantes";
        echo "❌ Permissions base de données : PROBLÈME<br>";
    }

    if (empty($issues)) {
        echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
        echo "✅ Toutes les vérifications sont passées !";
        echo "</div>";
        echo "<a href='?step=execute' class='btn btn-success'>Procéder au reset →</a>";
    } else {
        echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
        echo "❌ Problèmes détectés :<br>" . implode('<br>', $issues);
        echo "</div>";
        echo "<a href='?step=confirm' class='btn btn-warning'>← Recommencer</a>";
    }

    exit;
}

// Étape 3: Exécution
if ($step === 'execute') {
    echo "<h3>Étape 2/4 : Exécution du reset</h3>";

    try {
        // Désactiver les FK
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        echo "✅ Contraintes désactivées<br>";

        // Tables à vider
        $tables = [
            'notes',
            'finance_paiements',
            'finance_depenses',
            'inscriptions',
            'eleves'
        ];

        foreach ($tables as $table) {
            try {
                $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
                if ($stmt->rowCount() > 0) {
                    $pdo->exec("TRUNCATE TABLE `$table`");
                    echo "✅ Table $table vidée<br>";
                } else {
                    echo "⚠️ Table $table n'existe pas (ignorée)<br>";
                }
            } catch (Exception $e) {
                echo "❌ Erreur sur table $table : " . $e->getMessage() . "<br>";
            }
        }

        // Réactiver les FK
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        echo "✅ Contraintes réactivées<br>";

        echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
        echo "✅ Reset des données terminé !";
        echo "</div>";

        echo "<a href='?step=recreate' class='btn btn-success'>Continuer →</a>";

    } catch (Exception $e) {
        $error_msg = urlencode($e->getMessage());
        echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
        echo "❌ Erreur lors du reset : " . $e->getMessage();
        echo "</div>";
        echo "<a href='?step=execute&error=$error_msg' class='btn btn-danger'>Réessayer</a>";
    }

    exit;
}

// Étape 4: Recréation des données de base
if ($step === 'recreate') {
    echo "<h3>Étape 3/4 : Recréation des données de base</h3>";

    try {
        // Recréer l'admin
        $passHash = password_hash('admin', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)");
        $stmt->execute(['admin', $passHash, 'Administrateur']);
        echo "✅ Compte admin recréé<br>";

        // Recréer l'année scolaire
        $pdo->exec("INSERT INTO annees_scolaires (libelle, date_debut, date_fin, active) VALUES ('2025-2026', '2025-10-01', '2026-07-15', 1) ON DUPLICATE KEY UPDATE active = 1");
        echo "✅ Année scolaire recréée<br>";

        // Créer la table matieres_modeles si nécessaire
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'matieres_modeles'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec("
                    CREATE TABLE matieres_modeles (
                      id INT AUTO_INCREMENT PRIMARY KEY,
                      niveau ENUM('CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2') NOT NULL UNIQUE,
                      modeles_data LONGTEXT NOT NULL COMMENT 'Données JSON des matières du modèle',
                      actif BOOLEAN NOT NULL DEFAULT TRUE,
                      date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                      date_modification TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB COMMENT='Modèles personnalisés de matières par niveau';
                ");
                echo "✅ Table matieres_modeles créée<br>";
            } else {
                echo "✅ Table matieres_modeles déjà présente<br>";
            }
        } catch (Exception $e) {
            echo "❌ Erreur création matieres_modeles : " . $e->getMessage() . "<br>";
            echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
            echo "<a href='fix_matieres_modeles.php' style='color: blue; text-decoration: underline;'>Cliquez ici pour corriger manuellement</a>";
            echo "</div>";
        }

        echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
        echo "✅ Données de base recréées !";
        echo "</div>";

        echo "<a href='?step=cleanup' class='btn btn-success'>Continuer →</a>";

    } catch (Exception $e) {
        $error_msg = urlencode($e->getMessage());
        echo "<div style='color: red; background: #ffe6e6; padding: 10px; margin: 10px 0;'>";
        echo "❌ Erreur lors de la recréation : " . $e->getMessage();
        echo "</div>";
        echo "<a href='?step=recreate&error=$error_msg' class='btn btn-danger'>Réessayer</a>";
    }

    exit;
}

// Étape 5: Nettoyage final
if ($step === 'cleanup') {
    echo "<h3>Étape 4/4 : Nettoyage final</h3>";

    // Nettoyer le dossier uploads
    $uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
    if (is_dir($uploadsDir)) {
        $files = scandir($uploadsDir);
        $cleaned = 0;
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $path = $uploadsDir . DIRECTORY_SEPARATOR . $file;
            if (is_file($path) && unlink($path)) {
                $cleaned++;
            }
        }
        echo "✅ Dossier uploads nettoyé : $cleaned fichiers supprimés<br>";
    }

    echo "<div style='color: green; background: #e6ffe6; padding: 10px; margin: 10px 0;'>";
    echo "🎉 RESET TERMINÉ AVEC SUCCÈS !";
    echo "</div>";

    echo "<div style='background: #e6f3ff; padding: 15px; border: 1px solid #007bff; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4>Prochaines étapes :</h4>";
    echo "<ol>";
    echo "<li><a href='index.php'>Se connecter</a> avec <strong>admin / admin</strong></li>";
    echo "<li>Aller dans <strong>Configuration > École</strong> pour saisir les informations de base</li>";
    echo "<li>Créer les classes dans <strong>Configuration > Classes</strong></li>";
    echo "<li>Définir les matières dans <strong>Gestion > Matières</strong></li>";
    echo "<li>Importer les élèves via <strong>Gestion > Élèves > Import CSV</strong></li>";
    echo "</ol>";
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='dashboard.php'>Retour au tableau de bord</a></p>";
?>
<?php
require 'session_check.php';
require 'config/db.php';

// Sécurité : Seul l'Administrateur peut exécuter
if ($role != 'Administrateur') {
    die("❌ Accès refusé : Seul un Administrateur peut exécuter cette action.");
}

$action = $_GET['action'] ?? '';

if ($action === 'reset_confirm') {
    // Exécuter le reset
    echo "<h2>🔄 Réinitialisation de l'application en cours...</h2>";

    try {
        // Désactiver les contraintes de clés étrangères
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

        $tables = [
            'notes',
            'emploi_du_temps',
            'finance_paiements',
            'finance_depenses',
            'finance_categories',
            'inscriptions',
            'matieres_modeles',
            'eleves',
            'classes',
            'matieres',
            'enseignants',
            'utilisateurs',
            'annees_scolaires',
        ];

        foreach ($tables as $table) {
            $pdo->exec("TRUNCATE TABLE `$table`");
            echo "<p>✅ Table '$table' vidée.</p>";
        }

        // Réactiver les contraintes
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

        // Recréer l'admin
        $passHash = password_hash('admin', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role) VALUES (?, ?, ?)");
        $stmt->execute(['admin', $passHash, 'Administrateur']);
        echo "<p>✅ Compte Admin recréé (admin/admin).</p>";

        // Recréer l'année scolaire
        $pdo->exec("INSERT INTO annees_scolaires (libelle, date_debut, date_fin, active) VALUES ('2025-2026', '2025-10-01', '2026-07-15', 1)");
        echo "<p>✅ Année 2025-2026 recréée et activée.</p>";

        // Créer la table matieres_modeles si nécessaire
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'matieres_modeles'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec("
                    CREATE TABLE matieres_modeles (
                      id INT AUTO_INCREMENT PRIMARY KEY,
                      niveau ENUM('CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2') NOT NULL UNIQUE,
                      modeles_data LONGTEXT NOT NULL,
                      actif BOOLEAN NOT NULL DEFAULT TRUE,
                      date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                      date_modification TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB;
                ");
                echo "<p>✅ Table 'matieres_modeles' créée.</p>";
            }
        } catch (Exception $e) {
            echo "<p>⚠️ Note : Table matieres_modeles (ignoré si problème).</p>";
        }

        // Nettoyer uploads
        $uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
        if (is_dir($uploadsDir)) {
            $files = scandir($uploadsDir);
            $cleaned = 0;
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                $path = $uploadsDir . DIRECTORY_SEPARATOR . $file;
                if (is_file($path) && unlink($path)) $cleaned++;
            }
            echo "<p>✅ Dossier uploads nettoyé ($cleaned fichiers supprimés).</p>";
        }

        echo "<h3 style='color:green'>🎉 RÉINITIALISATION TERMINÉE AVEC SUCCÈS !</h3>";
        echo "<p><a href='index.php' class='btn btn-success'>Se connecter avec admin/admin</a></p>";

    } catch (Exception $e) {
        echo "<h3 style='color:red'>❌ ERREUR LORS DU RESET</h3>";
        echo "<p>" . $e->getMessage() . "</p>";
        echo "<p><a href='reset_admin.php'>Réessayer</a></p>";
    }

} elseif ($action === 'reset_tables') {
    // Reset seulement des tables spécifiques (plus sûr)
    echo "<h2>🔄 Reset des tables principales</h2>";

    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

        $tables_to_reset = [
            'notes',
            'finance_paiements',
            'finance_depenses',
            'inscriptions',
            'eleves',
        ];

        foreach ($tables_to_reset as $table) {
            $pdo->exec("TRUNCATE TABLE `$table`");
            echo "<p>✅ Table '$table' vidée.</p>";
        }

        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

        echo "<h3 style='color:green'>✅ Tables réinitialisées avec succès !</h3>";
        echo "<p>Les structures (classes, matières, enseignants) ont été conservées.</p>";
        echo "<p><a href='dashboard.php'>Retour au tableau de bord</a></p>";

    } catch (Exception $e) {
        echo "<h3 style='color:red'>❌ ERREUR</h3>";
        echo "<p>" . $e->getMessage() . "</p>";
    }

} else {
    // Page de confirmation
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Réinitialisation Admin - GESCO-BF</title>
        <link href="public/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body { background-color: #f8f9fa; }
            .warning-card { border-left: 4px solid #ffc107; }
            .danger-card { border-left: 4px solid #dc3545; }
        </style>
    </head>
    <body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow warning-card">
                    <div class="card-header bg-warning">
                        <h4 class="mb-0">⚠️ Réinitialisation de l'Application</h4>
                    </div>
                    <div class="card-body">
                        <h5>Action Irréversible</h5>
                        <p class="text-muted">Cette action va supprimer TOUTES les données de l'application.</p>

                        <div class="alert alert-danger">
                            <strong>Données qui seront supprimées :</strong>
                            <ul class="mb-0">
                                <li>Élèves et leurs informations</li>
                                <li>Notes et bulletins</li>
                                <li>Paiements et finances</li>
                                <li>Inscriptions</li>
                                <li>Emploi du temps</li>
                                <li>Fichiers uploadés</li>
                            </ul>
                        </div>

                        <div class="alert alert-info">
                            <strong>Données conservées :</strong>
                            <ul class="mb-0">
                                <li>Structure des classes</li>
                                <li>Matières définies</li>
                                <li>Comptes enseignants</li>
                            </ul>
                        </div>

                        <div class="d-flex gap-3 mt-4 flex-wrap">
                            <a href="reset_safe.php" class="btn btn-success btn-lg">
                                🔄 RESET SÉCURISÉ (Recommandé)
                            </a>

                            <a href="?action=reset_confirm" class="btn btn-danger btn-lg"
                               onclick="return confirm('ÊTES-VOUS SÛR ? Cette action est IRRÉVERSIBLE !')">
                                🚨 RÉINITIALISER TOUT
                            </a>

                            <a href="?action=reset_tables" class="btn btn-warning btn-lg"
                               onclick="return confirm('Supprimer seulement les élèves et notes ?')">
                                🧹 Reset Données Élèves
                            </a>

                            <a href="debug_reset.php" class="btn btn-info btn-lg">
                                🔍 Diagnostic
                            </a>

                            <a href="dashboard.php" class="btn btn-secondary btn-lg">Annuler</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </body>
    </html>
    <?php
}
?>
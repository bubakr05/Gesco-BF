<?php
/**
 * Script de réparation automatique des années scolaires
 * Appelé depuis check_db.php ou debug_annees.php
 */

require 'session_check.php';
require 'config/db.php';

$action = $_GET['action'] ?? '';

echo "<h2>🔧 Réparation automatique des années scolaires</h2>";
echo "<style>
    .success { color: green; background: #e6ffe6; padding: 10px; border-left: 4px solid green; margin: 10px 0; }
    .error { color: red; background: #ffe6e6; padding: 10px; border-left: 4px solid red; margin: 10px 0; }
    .warning { color: orange; background: #fff3cd; padding: 10px; border-left: 4px solid orange; margin: 10px 0; }
    .info { color: blue; background: #e6f3ff; padding: 10px; border-left: 4px solid blue; margin: 10px 0; }
</style>";

try {
    if ($action === 'fix_multiple_active') {
        echo "<h3>Réparation : Plusieurs années actives</h3>";
        echo "<div class='info'>Désactivation de toutes les années actives...</div>";

        // Compter avant
        $stmt_count_before = $pdo->query("SELECT COUNT(*) as total FROM annees_scolaires WHERE active = 1");
        $count_before = $stmt_count_before->fetch()['total'];

        // Désactiver toutes les années
        $pdo->exec("UPDATE annees_scolaires SET active = 0");
        echo "<div class='success'>✅ Toutes les années désactivées</div>";

        // Activer la plus récente
        $stmt_recent = $pdo->query("SELECT id, libelle FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
        $recent = $stmt_recent->fetch();

        if ($recent) {
            $pdo->prepare("UPDATE annees_scolaires SET active = 1 WHERE id = ?")->execute([$recent['id']]);
            echo "<div class='success'>✅ Année activée : {$recent['libelle']} (ID: {$recent['id']})</div>";

            // Mettre à jour la session
            $_SESSION['selected_annee_id'] = $recent['id'];
            echo "<div class='success'>✅ Session mise à jour</div>";
        }

        // Compter après
        $stmt_count_after = $pdo->query("SELECT COUNT(*) as total FROM annees_scolaires WHERE active = 1");
        $count_after = $stmt_count_after->fetch()['total'];

        echo "<div class='info'>📊 Résultat : {$count_before} → {$count_after} année(s) active(s)</div>";

    } elseif ($action === 'activate_latest') {
        echo "<h3>Réparation : Activer la plus récente</h3>";

        $stmt_latest = $pdo->query("SELECT id, libelle FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
        $latest = $stmt_latest->fetch();

        if ($latest) {
            // Désactiver d'abord
            $pdo->exec("UPDATE annees_scolaires SET active = 0");

            // Activer la plus récente
            $pdo->prepare("UPDATE annees_scolaires SET active = 1 WHERE id = ?")->execute([$latest['id']]);
            $_SESSION['selected_annee_id'] = $latest['id'];

            echo "<div class='success'>✅ Année activée : {$latest['libelle']}</div>";
        } else {
            echo "<div class='error'>❌ Aucune année trouvée</div>";
        }

    } elseif ($action === 'activate_specific') {
        $annee_id = $_GET['id'] ?? null;
        echo "<h3>Réparation : Activer année spécifique (ID: $annee_id)</h3>";

        if ($annee_id) {
            // Vérifier que l'année existe
            $stmt_check = $pdo->prepare("SELECT id, libelle FROM annees_scolaires WHERE id = ?");
            $stmt_check->execute([$annee_id]);
            $annee = $stmt_check->fetch();

            if ($annee) {
                // Désactiver toutes les autres
                $pdo->exec("UPDATE annees_scolaires SET active = 0");

                // Activer celle-ci
                $pdo->prepare("UPDATE annees_scolaires SET active = 1 WHERE id = ?")->execute([$annee_id]);
                $_SESSION['selected_annee_id'] = $annee_id;

                echo "<div class='success'>✅ Année activée : {$annee['libelle']}</div>";
            } else {
                echo "<div class='error'>❌ Année ID $annee_id introuvable</div>";
            }
        } else {
            echo "<div class='error'>❌ ID d'année non spécifié</div>";
        }

    } else {
        echo "<div class='error'>❌ Action non reconnue</div>";
    }

    // Redirection après réparation
    echo "<div class='info'>🔄 Redirection dans 3 secondes...</div>";
    echo "<script>
        setTimeout(function() {
            window.location.href = 'eleves.php';
        }, 3000);
    </script>";

} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur lors de la réparation : " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "<hr>";
echo "<p><a href='check_db.php'>← Retour au diagnostic DB</a> | <a href='eleves.php'>Aller aux élèves</a></p>";
?>
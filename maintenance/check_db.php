<?php
// Script simple pour vérifier l'état de la base de données
require 'config/db.php';

echo "<h1>🔍 Vérification de la Base de Données</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; background: #e6ffe6; padding: 10px; border-left: 4px solid green; margin: 10px 0; }
    .error { color: red; background: #ffe6e6; padding: 10px; border-left: 4px solid red; margin: 10px 0; }
    .info { color: blue; background: #e6f3ff; padding: 10px; border-left: 4px solid blue; margin: 10px 0; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>";

// Test de connexion
try {
    $pdo->query("SELECT 1");
    echo "<div class='success'>✅ Connexion à la base de données réussie</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur de connexion : " . $e->getMessage() . "</div>";
    exit;
}

// Vérifier la table annees_scolaires
echo "<h2>📅 Table annees_scolaires</h2>";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'annees_scolaires'");
    if ($stmt->rowCount() > 0) {
        echo "<div class='success'>✅ Table annees_scolaires existe</div>";

        // Compter les années
        $stmt_count = $pdo->query("SELECT COUNT(*) as total FROM annees_scolaires");
        $total = $stmt_count->fetch()['total'];
        echo "<div class='info'>📊 Nombre total d'années : $total</div>";

        // Lister toutes les années
        $stmt_all = $pdo->query("SELECT id, libelle, active, date_debut, date_fin FROM annees_scolaires ORDER BY date_debut DESC");
        $annees = $stmt_all->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($annees)) {
            echo "<table>";
            echo "<tr><th>ID</th><th>Libellé</th><th>Active</th><th>Date début</th><th>Date fin</th></tr>";
            foreach ($annees as $annee) {
                $active_text = $annee['active'] ? 'OUI' : 'NON';
                $active_class = $annee['active'] ? 'success' : 'error';
                echo "<tr>";
                echo "<td>{$annee['id']}</td>";
                echo "<td>{$annee['libelle']}</td>";
                echo "<td><span class='$active_class'>$active_text</span></td>";
                echo "<td>{$annee['date_debut']}</td>";
                echo "<td>{$annee['date_fin']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }

        // Vérifier les années actives
        $stmt_active = $pdo->query("SELECT COUNT(*) as total FROM annees_scolaires WHERE active = 1");
        $total_active = $stmt_active->fetch()['total'];
        echo "<div class='info'>🎯 Nombre d'années actives : $total_active</div>";

        if ($total_active > 1) {
            echo "<div class='error'>⚠️ ATTENTION : $total_active années sont marquées comme actives ! Il ne devrait y en avoir qu'une seule.</div>";

            // Proposition de correction
            echo "<div class='info'>🔧 <strong>Corrections possibles :</strong></div>";
            echo "<div style='margin: 10px 0;'>";
            echo "<a href='repair_annees.php?action=fix_multiple_active' class='btn btn-warning btn-sm' onclick='return confirm(\"Désactiver toutes les années sauf la plus récente ?\")'>🔧 Corriger automatiquement</a>";
            echo " <small>Active seulement la plus récente</small>";
            echo "</div>";
        } elseif ($total_active == 0) {
            echo "<div class='error'>❌ Aucune année active trouvée !</div>";

            // Proposition d'activation
            if ($total > 0) {
                echo "<div class='info'>🔧 <strong>Activations possibles :</strong></div>";
                echo "<div style='margin: 10px 0;'>";
                echo "<a href='repair_annees.php?action=activate_latest' class='btn btn-success btn-sm' onclick='return confirm(\"Activer la plus récente année ?\")'>📅 Activer la plus récente</a>";
                echo "</div>";

                // Lister les années disponibles pour activation manuelle
                echo "<div style='margin: 10px 0;'>";
                echo "<strong>Ou activer manuellement :</strong><br>";
                foreach ($annees as $annee) {
                    echo "<a href='repair_annees.php?action=activate_specific&id={$annee['id']}' class='btn btn-outline-primary btn-sm me-1 mb-1' onclick='return confirm(\"Activer {$annee['libelle']} ?\")'>{$annee['libelle']}</a>";
                }
                echo "</div>";
            }
        } else {
            echo "<div class='success'>✅ Configuration correcte : exactement 1 année active</div>";

            // Afficher quelle année est active
            $stmt_active_info = $pdo->query("SELECT libelle FROM annees_scolaires WHERE active = 1 LIMIT 1");
            $active_info = $stmt_active_info->fetch();
            if ($active_info) {
                echo "<div class='info'>📚 Année active : <strong>{$active_info['libelle']}</strong></div>";
            }
        }

    } else {
        echo "<div class='error'>❌ Table annees_scolaires n'existe pas</div>";
    }

} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur lors de l'accès à la table : " . $e->getMessage() . "</div>";
}

// Traiter les actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'fix_multiple_active') {
        try {
            // Désactiver toutes les années
            $pdo->exec("UPDATE annees_scolaires SET active = 0");

            // Activer la plus récente (date_debut la plus récente)
            $stmt_recent = $pdo->query("SELECT id FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
            $recent = $stmt_recent->fetch();

            if ($recent) {
                $pdo->prepare("UPDATE annees_scolaires SET active = 1 WHERE id = ?")->execute([$recent['id']]);
                echo "<div class='success'>✅ Correction effectuée : seule l'année la plus récente est maintenant active</div>";
            }

            // Recharger la page
            echo "<script>setTimeout(() => window.location.reload(), 2000);</script>";

        } catch (Exception $e) {
            echo "<div class='error'>❌ Erreur lors de la correction : " . $e->getMessage() . "</div>";
        }

    } elseif ($action === 'activate_first') {
        try {
            // Activer la première année trouvée
            $stmt_first = $pdo->query("SELECT id FROM annees_scolaires ORDER BY date_debut ASC LIMIT 1");
            $first = $stmt_first->fetch();

            if ($first) {
                $pdo->prepare("UPDATE annees_scolaires SET active = 1 WHERE id = ?")->execute([$first['id']]);
                echo "<div class='success'>✅ Première année activée avec succès</div>";
            }

            // Recharger la page
            echo "<script>setTimeout(() => window.location.reload(), 2000);</script>";

        } catch (Exception $e) {
            echo "<div class='error'>❌ Erreur lors de l'activation : " . $e->getMessage() . "</div>";
        }
    }
}

echo "<hr>";
echo "<p><a href='eleves.php'>← Retour à la gestion des élèves</a> | <a href='debug_annees.php'>Diagnostiquer les années</a></p>";
?>
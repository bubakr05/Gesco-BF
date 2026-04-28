<?php
/**
 * Script pour corriger automatiquement les dates de naissance problématiques
 */

require 'config/db.php';

echo "<h2>🔧 Correction automatique des dates de naissance problématiques</h2>";

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';

try {
    // 1. Analyser les problèmes avant correction
    echo "<h3>1. Analyse avant correction</h3>";

    $stmt_problematiques = $pdo->query("
        SELECT id, nom, prenoms, matricule, date_naissance
        FROM eleves
        WHERE date_naissance IS NOT NULL
        AND date_naissance != ''
        AND (
            YEAR(date_naissance) = 0
            OR YEAR(date_naissance) > YEAR(CURDATE())
            OR YEAR(date_naissance) < 1950
            OR date_naissance = '0000-00-00'
            OR date_naissance LIKE '0000%'
        )
    ");
    $eleves_problematiques = $stmt_problematiques->fetchAll(PDO::FETCH_ASSOC);

    echo "<p><strong>Élèves avec dates problématiques:</strong> " . count($eleves_problematiques) . "</p>";

    if (!empty($eleves_problematiques)) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Élève</th><th>Date actuelle</th><th>Âge calculé</th></tr>";

        foreach ($eleves_problematiques as $eleve) {
            $age = 'N/A';
            try {
                if (!empty($eleve['date_naissance']) && $eleve['date_naissance'] !== '0000-00-00') {
                    $aujourd_hui = new DateTime();
                    $date_naissance = new DateTime($eleve['date_naissance']);
                    $age = $aujourd_hui->diff($date_naissance)->y . ' ans';
                }
            } catch (Exception $e) {
                $age = 'ERREUR';
            }

            echo "<tr>";
            echo "<td>{$eleve['nom']} {$eleve['prenoms']}<br><small>{$eleve['matricule']}</small></td>";
            echo "<td>{$eleve['date_naissance']}</td>";
            echo "<td><strong>$age</strong></td>";
            echo "</tr>";
        }
        echo "</table>";

        // 2. Appliquer la correction
        echo "<h3>2. Application de la correction</h3>";

        if (isset($_POST['confirmer_correction'])) {
            $pdo->beginTransaction();

            try {
                // Supprimer les dates problématiques
                $stmt_correction = $pdo->prepare("
                    UPDATE eleves
                    SET date_naissance = NULL
                    WHERE date_naissance IS NOT NULL
                    AND date_naissance != ''
                    AND (
                        YEAR(date_naissance) = 0
                        OR YEAR(date_naissance) > YEAR(CURDATE())
                        OR YEAR(date_naissance) < 1950
                        OR date_naissance = '0000-00-00'
                        OR date_naissance LIKE '0000%'
                    )
                ");
                $result = $stmt_correction->execute();

                $pdo->commit();

                echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
                echo "<h4 style='color: #155724; margin-top: 0;'>✅ Correction appliquée avec succès !</h4>";
                echo "<p>Les dates de naissance problématiques ont été supprimées.</p>";
                echo "<p>Ces élèves afficheront maintenant 'non assigné' pour l'âge.</p>";
                echo "</div>";

                // Recharger la page pour voir le résultat
                echo "<script>setTimeout(function(){ window.location.reload(); }, 3000);</script>";

            } catch (Exception $e) {
                $pdo->rollBack();
                echo "<p style='color:red'>❌ Erreur lors de la correction: " . $e->getMessage() . "</p>";
            }

        } else {
            // Afficher le formulaire de confirmation
            echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
            echo "<h4 style='color: #856404; margin-top: 0;'>⚠️ Confirmation requise</h4>";
            echo "<p>Cette action va supprimer définitivement les dates de naissance problématiques.</p>";
            echo "<p><strong>Action:</strong> " . count($eleves_problematiques) . " dates de naissance seront supprimées.</p>";
            echo "<p><strong>Résultat:</strong> Ces élèves afficheront 'non assigné' pour l'âge.</p>";
            echo "<form method='POST'>";
            echo "<button type='submit' name='confirmer_correction' class='btn btn-warning'>";
            echo "<i class='fas fa-exclamation-triangle'></i> Confirmer la correction";
            echo "</button>";
            echo "</form>";
            echo "</div>";
        }

    } else {
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
        echo "<h4 style='color: #155724; margin-top: 0;'>✅ Aucun problème détecté !</h4>";
        echo "<p>Toutes les dates de naissance sont valides.</p>";
        echo "</div>";
    }

    // 3. Statistiques finales
    echo "<h3>3. Statistiques finales</h3>";

    $stmt_stats = $pdo->query("
        SELECT
            COUNT(*) as total_eleves,
            SUM(CASE WHEN date_naissance IS NOT NULL AND date_naissance != '' THEN 1 ELSE 0 END) as avec_date,
            SUM(CASE WHEN date_naissance IS NULL OR date_naissance = '' THEN 1 ELSE 0 END) as sans_date
        FROM eleves
    ");
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Statut</th><th>Nombre</th><th>Pourcentage</th></tr>";
    echo "<tr><td>Avec date de naissance</td><td>{$stats['avec_date']}</td><td>" . round(($stats['avec_date'] / $stats['total_eleves']) * 100, 1) . "%</td></tr>";
    echo "<tr><td>Sans date de naissance</td><td>{$stats['sans_date']}</td><td>" . round(($stats['sans_date'] / $stats['total_eleves']) * 100, 1) . "%</td></tr>";
    echo "<tr><td><strong>Total</strong></td><td><strong>{$stats['total_eleves']}</strong></td><td><strong>100%</strong></td></tr>";
    echo "</table>";

    echo "<div style='background: #e7f3ff; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<p><strong>📊 Résumé:</strong></p>";
    echo "<ul>";
    echo "<li>Élèves avec âge affiché: {$stats['avec_date']}</li>";
    echo "<li>Élèves affichant 'non assigné': {$stats['sans_date']}</li>";
    echo "</ul>";
    echo "</div>";

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur générale: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='eleves.php'>Voir la liste des élèves</a> | <a href='diagnostic_age_2026.php'>Relancer le diagnostic</a></p>";
?>
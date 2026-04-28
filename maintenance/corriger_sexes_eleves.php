<?php
/**
 * Script pour vérifier et corriger les sexes des élèves
 */

require 'config/db.php';

echo "<h2>🔧 Vérification et correction des sexes des élèves</h2>";

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';

try {
    // 1. Analyser les élèves sans sexe défini
    echo "<h3>1. Analyse des élèves sans sexe défini</h3>";

    $stmt_sans_sexe = $pdo->query("
        SELECT id, nom, prenoms, matricule, sexe
        FROM eleves
        WHERE sexe IS NULL OR sexe = '' OR sexe NOT IN ('M', 'F')
        ORDER BY nom, prenoms
    ");
    $eleves_problematiques = $stmt_sans_sexe->fetchAll(PDO::FETCH_ASSOC);

    echo "<p><strong>Élèves avec sexe problématique :</strong> " . count($eleves_problematiques) . "</p>";

    if (!empty($eleves_problematiques)) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Matricule</th><th>Sexe actuel</th><th>Action proposée</th></tr>";

        foreach ($eleves_problematiques as $eleve) {
            $sexe_actuel = $eleve['sexe'] ?? 'NULL';
            $action = '';

            if ($sexe_actuel === null || $sexe_actuel === '') {
                $action = 'À définir manuellement';
            } elseif ($sexe_actuel !== 'M' && $sexe_actuel !== 'F') {
                $action = 'Valeur invalide - à corriger';
            }

            echo "<tr>";
            echo "<td>{$eleve['id']}</td>";
            echo "<td>{$eleve['nom']} {$eleve['prenoms']}</td>";
            echo "<td>{$eleve['matricule']}</td>";
            echo "<td><code>'" . htmlspecialchars($sexe_actuel) . "'</code></td>";
            echo "<td>$action</td>";
            echo "</tr>";
        }
        echo "</table>";

        // Proposition de correction automatique pour les valeurs invalides
        echo "<h4>Correction proposée</h4>";
        echo "<p>Les valeurs de sexe invalides (autres que 'M' ou 'F') peuvent être supprimées automatiquement.</p>";

        if (isset($_POST['corriger_valeurs_invalides'])) {
            $pdo->beginTransaction();

            try {
                $stmt_correction = $pdo->prepare("
                    UPDATE eleves
                    SET sexe = NULL
                    WHERE sexe IS NOT NULL
                    AND sexe != ''
                    AND sexe NOT IN ('M', 'F')
                ");
                $result = $stmt_correction->execute();

                $pdo->commit();

                echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
                echo "<h4 style='color: #155724; margin-top: 0;'>✅ Correction appliquée</h4>";
                echo "<p>Les valeurs de sexe invalides ont été supprimées.</p>";
                echo "</div>";

                // Recharger pour voir les résultats
                echo "<script>setTimeout(function(){ window.location.reload(); }, 2000);</script>";

            } catch (Exception $e) {
                $pdo->rollBack();
                echo "<p style='color:red'>❌ Erreur lors de la correction: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<form method='POST'>";
            echo "<button type='submit' name='corriger_valeurs_invalides' class='btn btn-warning'>";
            echo "<i class='fas fa-wrench'></i> Corriger les valeurs invalides";
            echo "</button>";
            echo "</form>";
        }

    } else {
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
        echo "<h4 style='color: #155724; margin-top: 0;'>✅ Aucun problème détecté</h4>";
        echo "<p>Tous les élèves ont un sexe correctement défini ('M' ou 'F').</p>";
        echo "</div>";
    }

    // 2. Statistiques générales
    echo "<h3>2. Statistiques générales des sexes</h3>";

    $stmt_stats = $pdo->query("
        SELECT
            COUNT(*) as total,
            SUM(CASE WHEN sexe = 'M' THEN 1 ELSE 0 END) as garcons,
            SUM(CASE WHEN sexe = 'F' THEN 1 ELSE 0 END) as filles,
            SUM(CASE WHEN sexe IS NULL OR sexe = '' OR sexe NOT IN ('M', 'F') THEN 1 ELSE 0 END) as problematiques
        FROM eleves
    ");
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Catégorie</th><th>Nombre</th><th>Pourcentage</th></tr>";
    echo "<tr><td>Total élèves</td><td>{$stats['total']}</td><td>100%</td></tr>";
    echo "<tr><td>Garçons (M)</td><td>{$stats['garcons']}</td><td>" . round($stats['total'] > 0 ? ($stats['garcons'] / $stats['total'] * 100) : 0, 1) . "%</td></tr>";
    echo "<tr><td>Filles (F)</td><td>{$stats['filles']}</td><td>" . round($stats['total'] > 0 ? ($stats['filles'] / $stats['total'] * 100) : 0, 1) . "%</td></tr>";
    echo "<tr><td><span style='color: red;'>Problématiques</span></td><td>{$stats['problematiques']}</td><td>" . round($stats['total'] > 0 ? ($stats['problematiques'] / $stats['total'] * 100) : 0, 1) . "%</td></tr>";
    echo "</table>";

    // 3. Simulation de l'affichage des stats comme dans eleves.php
    echo "<h3>3. Simulation de l'affichage des statistiques</h3>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";

    if ($stats['problematiques'] > 0) {
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<strong>⚠️ ATTENTION :</strong> {$stats['problematiques']} élève(s) ont un sexe problématique.<br>";
        echo "Cela peut fausser l'affichage des statistiques Garçons/Filles.";
        echo "</div>";
    }

    echo "<strong>Affichage simulé :</strong><br>";
    echo "<div style='display: inline-block; background: #e7f3ff; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>Garçons/Filles:</strong> {$stats['garcons']} / {$stats['filles']}";
    echo "</div>";

    if ($stats['filles'] == 0 && $stats['problematiques'] > 0) {
        echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<strong>❌ PROBLÈME EXPLIQUÉ :</strong><br>";
        echo "Si filles = 0 et problématiques > 0, l'affichage montrera seulement '{$stats['garcons']}' au lieu de '{$stats['garcons']} / 0'.";
        echo "</div>";
    }

    echo "</div>";

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur générale: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='eleves.php'>Voir la page des élèves</a> | <a href='diagnostic_stats.php'>Relancer le diagnostic</a></p>";
?>
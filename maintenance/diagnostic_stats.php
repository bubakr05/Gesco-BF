<?php
/**
 * Diagnostic du problème d'affichage des statistiques garçons/filles
 */

require 'config/db.php';

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';

echo "<h2>🔍 Diagnostic - Statistiques Garçons/Filles</h2>";

try {
    // 1. Récupérer l'année active
    $stmt_annee = $pdo->query("SELECT id FROM annees_scolaires WHERE active = 1 LIMIT 1");
    $annee_active = $stmt_annee->fetch(PDO::FETCH_ASSOC);

    if (!$annee_active) {
        echo "<p style='color:orange'>⚠️ Aucune année active trouvée</p>";
        $stmt_any = $pdo->query("SELECT id FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
        $annee_active = $stmt_any->fetch(PDO::FETCH_ASSOC);
    }

    if (!$annee_active) {
        echo "<p style='color:red'>❌ Aucune année trouvée</p>";
        exit;
    }

    $annee_id = $annee_active['id'];

    // 2. Récupérer les élèves comme dans eleves.php
    $query = "SELECT e.*, i.classe_id, c.niveau, c.section
              FROM eleves e
              JOIN inscriptions i ON e.id = i.eleve_id
              JOIN classes c ON i.classe_id = c.id
              WHERE i.annee_id = ?";
    $params = [$annee_id];

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $eleves = $stmt->fetchAll();

    echo "<h3>Analyse des élèves récupérés</h3>";
    echo "<p><strong>Nombre total d'élèves :</strong> " . count($eleves) . "</p>";

    if (empty($eleves)) {
        echo "<p style='color:blue'>ℹ️ Aucun élève trouvé pour cette année</p>";
        exit;
    }

    // 3. Analyser la distribution par sexe
    $stats_debug = [
        'total' => count($eleves),
        'garcons' => 0,
        'filles' => 0,
        'non_defini' => 0,
        'actifs' => 0
    ];

    $sexes_detail = [];

    echo "<h4>Détail des élèves par sexe :</h4>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Matricule</th><th>Sexe (valeur)</th><th>Sexe (affiché)</th></tr>";

    foreach ($eleves as $eleve) {
        $sexe_valeur = $eleve['sexe'] ?? '';
        $sexe_affiche = '';

        if ($sexe_valeur == 'M') {
            $stats_debug['garcons']++;
            $sexe_affiche = 'Masculin (M)';
        } elseif ($sexe_valeur == 'F') {
            $stats_debug['filles']++;
            $sexe_affiche = 'Féminin (F)';
        } else {
            $stats_debug['non_defini']++;
            $sexe_affiche = 'Non défini (' . htmlspecialchars($sexe_valeur) . ')';
        }

        if ($eleve['statut'] == 'Actif') {
            $stats_debug['actifs']++;
        }

        echo "<tr>";
        echo "<td>{$eleve['id']}</td>";
        echo "<td>{$eleve['nom']} {$eleve['prenoms']}</td>";
        echo "<td>{$eleve['matricule']}</td>";
        echo "<td><code>'{$sexe_valeur}'</code></td>";
        echo "<td>$sexe_affiche</td>";
        echo "</tr>";

        // Compter les occurrences de chaque valeur de sexe
        if (!isset($sexes_detail[$sexe_valeur])) {
            $sexes_detail[$sexe_valeur] = 0;
        }
        $sexes_detail[$sexe_valeur]++;
    }
    echo "</table>";

    // 4. Afficher les statistiques calculées
    echo "<h3>Statistiques calculées</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Statistique</th><th>Valeur</th><th>Pourcentage</th></tr>";
    echo "<tr><td>Total</td><td>{$stats_debug['total']}</td><td>100%</td></tr>";
    echo "<tr><td>Garçons</td><td>{$stats_debug['garcons']}</td><td>" . round($stats_debug['total'] > 0 ? ($stats_debug['garcons'] / $stats_debug['total'] * 100) : 0, 1) . "%</td></tr>";
    echo "<tr><td>Filles</td><td>{$stats_debug['filles']}</td><td>" . round($stats_debug['total'] > 0 ? ($stats_debug['filles'] / $stats_debug['total'] * 100) : 0, 1) . "%</td></tr>";
    echo "<tr><td>Non défini</td><td>{$stats_debug['non_defini']}</td><td>" . round($stats_debug['total'] > 0 ? ($stats_debug['non_defini'] / $stats_debug['total'] * 100) : 0, 1) . "%</td></tr>";
    echo "<tr><td>Actifs</td><td>{$stats_debug['actifs']}</td><td>" . round($stats_debug['total'] > 0 ? ($stats_debug['actifs'] / $stats_debug['total'] * 100) : 0, 1) . "%</td></tr>";
    echo "</table>";

    // 5. Analyser les valeurs de sexe uniques
    echo "<h3>Répartition des valeurs de sexe</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Valeur trouvée</th><th>Nombre</th><th>Commentaire</th></tr>";
    foreach ($sexes_detail as $valeur => $count) {
        $commentaire = '';
        if ($valeur === 'M') $commentaire = 'Correct - Masculin';
        elseif ($valeur === 'F') $commentaire = 'Correct - Féminin';
        elseif ($valeur === '') $commentaire = 'VIDE - Problème détecté !';
        else $commentaire = 'Valeur inattendue';

        $color = ($valeur === '') ? 'style="background: #f8d7da;"' : '';

        echo "<tr $color>";
        echo "<td><code>'" . htmlspecialchars($valeur) . "'</code></td>";
        echo "<td>$count</td>";
        echo "<td>$commentaire</td>";
        echo "</tr>";
    }
    echo "</table>";

    // 6. Simulation de l'affichage comme dans eleves.php
    echo "<h3>Simulation de l'affichage dans eleves.php</h3>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>Affichage actuel :</strong><br>";
    echo "<code>{$stats_debug['garcons']} / {$stats_debug['filles']}</code> Garçons/Filles<br><br>";

    if ($stats_debug['filles'] == 0 && $stats_debug['non_defini'] > 0) {
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<strong>❌ PROBLÈME IDENTIFIÉ :</strong><br>";
        echo "Les élèves sans sexe défini sont comptés comme filles dans la logique actuelle.<br>";
        echo "Mais si tous les élèves ont un sexe vide (''), alors filles = 0 et l'affichage montre seulement '{$stats_debug['garcons']}'.";
        echo "</div>";
    }

    if ($stats_debug['non_defini'] > 0) {
        echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<strong>🔧 SOLUTION PROPOSÉE :</strong><br>";
        echo "Corriger la logique de comptage pour gérer les valeurs vides correctement.";
        echo "</div>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur générale: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='eleves.php'>Voir la page des élèves</a> | <a href='eleve_form.php'>Ajouter un élève</a></p>";
?>
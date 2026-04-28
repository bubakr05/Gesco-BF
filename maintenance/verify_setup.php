<?php
/**
 * Script de vérification finale de la configuration
 * À exécuter pour confirmer que tout fonctionne
 */

require 'session_check.php';
require 'config/db.php';

echo "<h2>✅ Vérification finale de la configuration</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f8f9fa; }
    .success { color: green; background: #e6ffe6; padding: 15px; border-left: 4px solid green; margin: 10px 0; border-radius: 5px; }
    .error { color: red; background: #ffe6e6; padding: 15px; border-left: 4px solid red; margin: 10px 0; border-radius: 5px; }
    .warning { color: orange; background: #fff3cd; padding: 15px; border-left: 4px solid orange; margin: 10px 0; border-radius: 5px; }
    .info { color: blue; background: #e6f3ff; padding: 15px; border-left: 4px solid blue; margin: 10px 0; border-radius: 5px; }
    .card { background: white; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
</style>";

$all_good = true;
$issues = [];

// 1. Vérifier la connexion à la base
echo "<div class='card'><h3>🔗 1. Connexion à la base de données</h3>";
try {
    $pdo->query("SELECT 1");
    echo "<div class='success'>✅ Connexion réussie à la base de données</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur de connexion : " . $e->getMessage() . "</div>";
    $all_good = false;
    $issues[] = "Connexion DB";
}
echo "</div>";

// 2. Vérifier les années scolaires
echo "<div class='card'><h3>📅 2. Années scolaires</h3>";
try {
    $stmt_years = $pdo->query("SELECT COUNT(*) as total FROM annees_scolaires");
    $total_years = $stmt_years->fetch()['total'];

    $stmt_active = $pdo->query("SELECT COUNT(*) as total FROM annees_scolaires WHERE active = 1");
    $total_active = $stmt_active->fetch()['total'];

    echo "<div class='info'>📊 {$total_years} année(s) scolaire(s) trouvée(s)</div>";
    echo "<div class='info'>🎯 {$total_active} année(s) active(s)</div>";

    if ($total_years > 0) {
        if ($total_active == 1) {
            echo "<div class='success'>✅ Configuration parfaite : 1 année active sur {$total_years} disponibles</div>";

            // Afficher l'année active
            $stmt_active_info = $pdo->query("SELECT id, libelle FROM annees_scolaires WHERE active = 1 LIMIT 1");
            $active_year = $stmt_active_info->fetch();
            echo "<div class='info'>📚 Année active : <strong>{$active_year['libelle']}</strong> (ID: {$active_year['id']})</div>";
        } elseif ($total_active == 0) {
            echo "<div class='warning'>⚠️ Aucune année active, mais {$total_years} année(s) disponible(s)</div>";
            $issues[] = "Aucune année active";
        } else {
            echo "<div class='error'>❌ {$total_active} années actives (devrait être 1)</div>";
            $issues[] = "Plusieurs années actives";
            $all_good = false;
        }
    } else {
        echo "<div class='error'>❌ Aucune année scolaire trouvée</div>";
        $issues[] = "Aucune année";
        $all_good = false;
    }

} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur de vérification des années : " . $e->getMessage() . "</div>";
    $all_good = false;
    $issues[] = "Erreur années";
}
echo "</div>";

// 3. Vérifier la session utilisateur
echo "<div class='card'><h3>👤 3. Session utilisateur</h3>";
echo "<div class='info'>👤 Utilisateur : " . ($_SESSION['username'] ?? 'Non défini') . "</div>";
echo "<div class='info'>🎭 Rôle : " . ($_SESSION['role'] ?? 'Non défini') . "</div>";
echo "<div class='info'>🆔 ID Enseignant : " . ($_SESSION['enseignant_id'] ?? 'Non défini') . "</div>";
echo "<div class='info'>📅 Année sélectionnée : " . ($_SESSION['selected_annee_id'] ?? 'Non défini') . "</div>";

if (isset($_SESSION['username']) && isset($_SESSION['role'])) {
    echo "<div class='success'>✅ Session utilisateur valide</div>";
} else {
    echo "<div class='error'>❌ Session utilisateur incomplète</div>";
    $issues[] = "Session incomplète";
    $all_good = false;
}
echo "</div>";

// 4. Test de la logique eleves.php
echo "<div class='card'><h3>🎯 4. Test de la logique élèves</h3>";

// Simuler la logique de eleves.php
try {
    $stmt_annee_test = $pdo->query("SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1");
    $annee_active_test = $stmt_annee_test->fetch(PDO::FETCH_ASSOC);

    // Si pas d'année active mais selected_annee_id existe, l'utiliser
    if (!$annee_active_test && isset($_SESSION['selected_annee_id'])) {
        $stmt_selected_test = $pdo->prepare("SELECT * FROM annees_scolaires WHERE id = ?");
        $stmt_selected_test->execute([$_SESSION['selected_annee_id']]);
        $annee_active_test = $stmt_selected_test->fetch(PDO::FETCH_ASSOC);
    }

    // Essayer de trouver une année si toujours rien
    if (!$annee_active_test) {
        $stmt_any_test = $pdo->query("SELECT id FROM annees_scolaires ORDER BY active DESC, date_debut DESC LIMIT 1");
        $any_year_test = $stmt_any_test->fetch();
        if ($any_year_test) {
            $annee_active_test = ['id' => $any_year_test['id']];
        }
    }

    if ($annee_active_test) {
        echo "<div class='success'>✅ Logique élèves : année déterminée (ID: {$annee_active_test['id']})</div>";

        // Tester les classes
        $annee_id_test = $annee_active_test['id'];
        $stmt_classes_test = $pdo->prepare("SELECT COUNT(*) as total FROM classes WHERE annee_scolaires_id = ?");
        $stmt_classes_test->execute([$annee_id_test]);
        $total_classes_test = $stmt_classes_test->fetch()['total'];

        echo "<div class='info'>🏫 {$total_classes_test} classe(s) trouvée(s) pour cette année</div>";

        // Tester les élèves
        $stmt_eleves_test = $pdo->prepare("SELECT COUNT(*) as total FROM inscriptions WHERE annee_id = ?");
        $stmt_eleves_test->execute([$annee_id_test]);
        $total_eleves_test = $stmt_eleves_test->fetch()['total'];

        echo "<div class='info'>👨‍🎓 {$total_eleves_test} élève(s) inscrit(s) pour cette année</div>";

    } else {
        echo "<div class='error'>❌ Logique élèves : aucune année déterminée</div>";
        $issues[] = "Logique élèves";
        $all_good = false;
    }

} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur de test logique : " . $e->getMessage() . "</div>";
    $all_good = false;
    $issues[] = "Erreur logique";
}
echo "</div>";

// 5. Résumé final
echo "<div class='card'><h3>📋 5. Résumé final</h3>";

if ($all_good) {
    echo "<div class='success'>";
    echo "<h4>🎉 CONFIGURATION CORRECTE !</h4>";
    echo "<p>La page élèves ne devrait plus afficher le message d'erreur.</p>";
    echo "<p><strong>Actions recommandées :</strong></p>";
    echo "<ul>";
    echo "<li>✅ <a href='eleves.php'>Accéder à la gestion des élèves</a></li>";
    echo "<li>✅ <a href='eleve_form.php'>Inscrire un nouvel élève</a></li>";
    echo "<li>✅ <a href='eleves_import.php'>Importer des élèves</a></li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div class='error'>";
    echo "<h4>⚠️ PROBLÈMES DÉTECTÉS</h4>";
    echo "<p>Issues trouvées : " . implode(", ", $issues) . "</p>";
    echo "<p><strong>Solutions :</strong></p>";
    echo "<ul>";
    if (in_array("Aucune année", $issues)) {
        echo "<li>❌ <a href='annees_scolaires.php'>Créer une année scolaire</a></li>";
    }
    if (in_array("Aucune année active", $issues)) {
        echo "<li>⚠️ <a href='check_db.php'>Activer une année scolaire</a></li>";
    }
    if (in_array("Plusieurs années actives", $issues)) {
        echo "<li>🔧 <a href='repair_annees.php?action=fix_multiple_active'>Corriger plusieurs années actives</a></li>";
    }
    if (in_array("Session incomplète", $issues)) {
        echo "<li>🔑 <a href='login.php'>Se reconnecter</a></li>";
    }
    if (in_array("Erreur logique", $issues)) {
        echo "<li>🐛 <a href='debug_annees.php'>Diagnostiquer les erreurs</a></li>";
    }
    echo "</ul>";
    echo "</div>";
}

echo "</div>";

echo "<hr>";
echo "<p><a href='eleves.php'>← Aller à la gestion des élèves</a> | <a href='dashboard.php'>Tableau de bord</a></p>";
?>
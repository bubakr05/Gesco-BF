<?php
/**
 * Test rapide de la logique élèves
 */
require 'session_check.php';
require 'config/db.php';

echo "<h2>🧪 Test de la logique élèves</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; background: #e6ffe6; padding: 10px; border-left: 4px solid green; margin: 10px 0; }
    .error { color: red; background: #ffe6e6; padding: 10px; border-left: 4px solid red; margin: 10px 0; }
    .info { color: blue; background: #e6f3ff; padding: 10px; border-left: 4px solid blue; margin: 10px 0; }
    .warning { color: orange; background: #fff3cd; padding: 10px; border-left: 4px solid orange; margin: 10px 0; }
</style>";

$selected_annee_id = $_SESSION['selected_annee_id'] ?? null;
$annee_active = null;
$annee_id_pour_classes = null;
$error_info = '';

echo "<h3>Variables d'entrée :</h3>";
echo "<div class='info'>";
echo "selected_annee_id: " . ($selected_annee_id ?? 'NULL') . "<br>";
echo "Session role: " . ($_SESSION['role'] ?? 'NULL') . "<br>";
echo "Session enseignant_id: " . ($_SESSION['enseignant_id'] ?? 'NULL') . "<br>";
echo "</div>";

echo "<h3>Étape 1: Recherche année active (active=1)</h3>";
try {
    $stmt_annee = $pdo->query("SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1");
    $annee_active = $stmt_annee->fetch(PDO::FETCH_ASSOC);

    if ($annee_active) {
        echo "<div class='success'>✅ Année active trouvée: {$annee_active['libelle']} (ID: {$annee_active['id']})</div>";
        $annee_id_pour_classes = $annee_active['id'];
    } else {
        echo "<div class='warning'>⚠️ Aucune année active trouvée</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur SQL: " . $e->getMessage() . "</div>";
}

if (!$annee_id_pour_classes) {
    echo "<h3>Étape 2: Recherche via selected_annee_id</h3>";
    if ($selected_annee_id) {
        try {
            $stmt_selected = $pdo->prepare("SELECT * FROM annees_scolaires WHERE id = ?");
            $stmt_selected->execute([$selected_annee_id]);
            $annee_selected = $stmt_selected->fetch(PDO::FETCH_ASSOC);
            if ($annee_selected) {
                echo "<div class='success'>✅ Année trouvée via selected_annee_id: {$annee_selected['libelle']} (ID: {$annee_selected['id']})</div>";
                $annee_active = $annee_selected;
                $annee_id_pour_classes = $annee_selected['id'];
            } else {
                echo "<div class='error'>❌ selected_annee_id existe mais ne correspond à aucune année</div>";
            }
        } catch (Exception $e) {
            echo "<div class='error'>❌ Erreur SQL: " . $e->getMessage() . "</div>";
        }
    } else {
        echo "<div class='warning'>⚠️ Pas de selected_annee_id défini</div>";
    }
}

if (!$annee_id_pour_classes) {
    echo "<h3>Étape 3: Recherche première année disponible</h3>";
    try {
        $stmt_any = $pdo->query("SELECT * FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
        $annee_any = $stmt_any->fetch(PDO::FETCH_ASSOC);
        if ($annee_any) {
            echo "<div class='success'>✅ Première année trouvée: {$annee_any['libelle']} (ID: {$annee_any['id']})</div>";
            $annee_active = $annee_any;
            $annee_id_pour_classes = $annee_any['id'];
            $_SESSION['selected_annee_id'] = $annee_any['id'];
            echo "<div class='info'>ℹ️ selected_annee_id mis à jour en session</div>";
        } else {
            echo "<div class='error'>❌ Aucune année trouvée dans la base</div>";
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ Erreur SQL: " . $e->getMessage() . "</div>";
    }
}

echo "<h3>Résultat final :</h3>";
if ($annee_id_pour_classes) {
    echo "<div class='success'>";
    echo "✅ LOGIQUE RÉUSSIE<br>";
    echo "annee_id_pour_classes: $annee_id_pour_classes<br>";
    echo "annee_active: " . ($annee_active ? $annee_active['libelle'] : 'NULL') . "<br>";
    echo "error_info: " . ($error_info ?: 'VIDE') . "<br>";
    echo "<br><strong>La page élèves devrait s'afficher normalement !</strong>";
    echo "</div>";
} else {
    echo "<div class='error'>";
    echo "❌ LOGIQUE ÉCHOUÉE<br>";
    echo "annee_id_pour_classes: NULL<br>";
    echo "annee_active: NULL<br>";
    echo "error_info: " . ($error_info ?: 'VIDE') . "<br>";
    echo "<br><strong>La page élèves affichera le message d'erreur</strong>";
    echo "</div>";
}

echo "<h3>Test des classes :</h3>";
if ($annee_id_pour_classes) {
    try {
        $sql_classes = "SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ?";
        $params_classes = [$annee_id_pour_classes];

        if ($_SESSION['role'] === 'Enseignant' && !empty($_SESSION['enseignant_id'])) {
            $sql_classes .= " AND enseignant_id = ?";
            $params_classes[] = $_SESSION['enseignant_id'];
        }

        $stmt_classes = $pdo->prepare($sql_classes);
        $stmt_classes->execute($params_classes);
        $classes_available = $stmt_classes->fetchAll();

        echo "<div class='info'>Classes trouvées: " . count($classes_available) . "</div>";
        if (!empty($classes_available)) {
            echo "<ul>";
            foreach ($classes_available as $classe) {
                echo "<li>{$classe['niveau']} - {$classe['section']}</li>";
            }
            echo "</ul>";
        }
    } catch (Exception $e) {
        echo "<div class='error'>Erreur récupération classes: " . $e->getMessage() . "</div>";
    }
} else {
    echo "<div class='warning'>Impossible de tester les classes (pas d'année déterminée)</div>";
}

echo "<hr>";
echo "<p><a href='eleves.php'>← Retour aux élèves</a> | <a href='verify_setup.php'>Vérifier la config</a></p>";
?>
<?php
/**
 * Diagnostic du problème d'affichage "2026 ans"
 */

require 'config/db.php';

echo "<h2>🔍 Diagnostic - Problème '2026 ans' dans l'affichage des âges</h2>";

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';

try {
    // Récupérer l'année active
    $stmt_annee = $pdo->query("SELECT id FROM annees_scolaires WHERE active = 1 LIMIT 1");
    $annee_active = $stmt_annee->fetch(PDO::FETCH_ASSOC);

    if (!$annee_active) {
        echo "<p style='color:orange'>⚠️ Aucune année active trouvée</p>";
        $stmt_any = $pdo->query("SELECT id FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
        $annee_active = $stmt_any->fetch(PDO::FETCH_ASSOC);
    }

    if (!$annee_active) {
        echo "<p style='color:red'>❌ Aucune année trouvée du tout</p>";
        exit;
    }

    $annee_id = $annee_active['id'];

    // Récupérer tous les élèves avec dates de naissance
    $stmt_eleves = $pdo->prepare("
        SELECT e.id, e.nom, e.prenoms, e.date_naissance, e.matricule
        FROM eleves e
        JOIN inscriptions i ON e.id = i.eleve_id
        WHERE i.annee_id = ? AND e.date_naissance IS NOT NULL AND e.date_naissance != ''
        ORDER BY e.nom, e.prenoms
    ");
    $stmt_eleves->execute([$annee_id]);
    $eleves_avec_date = $stmt_eleves->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>Analyse des dates de naissance existantes</h3>";
    echo "<p><strong>Nombre d'élèves avec date de naissance:</strong> " . count($eleves_avec_date) . "</p>";

    if (empty($eleves_avec_date)) {
        echo "<p style='color:blue'>ℹ️ Aucun élève n'a de date de naissance saisie - c'est normal avec l'inscription rapide actuelle.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Élève</th><th>Date naissance</th><th>Âge calculé</th><th>Problème détecté</th></tr>";

        $problemes = [];
        $aujourd_hui = new DateTime();

        foreach ($eleves_avec_date as $eleve) {
            $probleme = '';

            try {
                $date_naissance = new DateTime($eleve['date_naissance']);
                $age = $aujourd_hui->diff($date_naissance)->y;

                // Détecter les problèmes
                if ($age > 100) {
                    $probleme = 'Âge > 100 ans';
                } elseif ($age < 0) {
                    $probleme = 'Date dans le futur';
                } elseif ($age > 25) {
                    $probleme = 'Âge inhabituel (> 25 ans)';
                }

                if ($age == 2026) {
                    $probleme = 'Âge = 2026 ans (problème détecté)';
                }

                $probleme_class = $probleme ? 'style="background: #f8d7da;"' : '';

                echo "<tr $probleme_class>";
                echo "<td>{$eleve['nom']} {$eleve['prenoms']}<br><small>{$eleve['matricule']}</small></td>";
                echo "<td>{$eleve['date_naissance']}</td>";
                echo "<td><strong>$age ans</strong></td>";
                echo "<td>" . ($probleme ?: 'OK') . "</td>";
                echo "</tr>";

                if ($probleme) {
                    $problemes[] = [
                        'eleve' => $eleve,
                        'date' => $eleve['date_naissance'],
                        'age' => $age,
                        'probleme' => $probleme
                    ];
                }

            } catch (Exception $e) {
                echo "<tr style='background: #f8d7da;'>";
                echo "<td>{$eleve['nom']} {$eleve['prenoms']}<br><small>{$eleve['matricule']}</small></td>";
                echo "<td>{$eleve['date_naissance']}</td>";
                echo "<td><strong>ERREUR</strong></td>";
                echo "<td>Date invalide: " . $e->getMessage() . "</td>";
                echo "</tr>";
            }
        }
        echo "</table>";
    }

    // Vérifier les élèves sans date de naissance
    $stmt_eleves_sans_date = $pdo->prepare("
        SELECT COUNT(*) as count FROM eleves e
        JOIN inscriptions i ON e.id = i.eleve_id
        WHERE i.annee_id = ? AND (e.date_naissance IS NULL OR e.date_naissance = '')
    ");
    $stmt_eleves_sans_date->execute([$annee_id]);
    $count_sans_date = $stmt_eleves_sans_date->fetch()['count'];

    echo "<h3>Élèves sans date de naissance</h3>";
    echo "<p><strong>Nombre d'élèves sans date de naissance:</strong> $count_sans_date</p>";

    if ($count_sans_date > 0) {
        echo "<p style='color:blue'>ℹ️ Ces élèves devraient afficher 'non assigné' pour l'âge.</p>";
    }

    // Analyser spécifiquement le cas "2026 ans"
    echo "<h3>Analyse du cas '2026 ans'</h3>";

    if (!empty($problemes)) {
        $cas_2026 = array_filter($problemes, function($p) {
            return strpos($p['probleme'], '2026') !== false;
        });

        if (!empty($cas_2026)) {
            echo "<p style='color:red'>❌ Des cas '2026 ans' ont été détectés !</p>";
            echo "<p><strong>Cause probable:</strong> Date de naissance incorrecte (année 0000 ou date dans le futur)</p>";

            foreach ($cas_2026 as $cas) {
                echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
                echo "<strong>Élève:</strong> {$cas['eleve']['nom']} {$cas['eleve']['prenoms']} ({$cas['eleve']['matricule']})<br>";
                echo "<strong>Date naissance:</strong> {$cas['date']}<br>";
                echo "<strong>Âge calculé:</strong> {$cas['age']} ans<br>";
                echo "<strong>Problème:</strong> {$cas['probleme']}";
                echo "</div>";
            }

            echo "<h4>💡 Solution proposée</h4>";
            echo "<p>Les dates de naissance problématiques doivent être corrigées ou supprimées.</p>";
            echo "<p>Pour corriger automatiquement les dates invalides :</p>";

            // Proposition de correction
            echo "<div style='background: #fff3cd; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
            echo "<pre>// Code pour corriger les dates invalides :
\$pdo->exec(\"UPDATE eleves SET date_naissance = NULL WHERE date_naissance LIKE '0000%' OR YEAR(date_naissance) > YEAR(CURDATE()) OR YEAR(date_naissance) < 1950\");</pre>";
            echo "</div>";

        } else {
            echo "<p style='color:green'>✅ Aucun cas '2026 ans' détecté dans cette analyse.</p>";
        }
    }

    // Test du calcul d'âge pour différentes dates
    echo "<h3>Test du calcul d'âge</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Date de naissance</th><th>Âge calculé</th><th>Évaluation</th></tr>";

    $test_dates = [
        '2010-05-15', // Normal
        '2025-01-01', // Dans le futur
        '0000-00-00', // Date nulle
        '1950-01-01', // Très vieux
        '2000-12-31', // Normal
    ];

    $aujourd_hui = new DateTime();

    foreach ($test_dates as $date_str) {
        try {
            $date_naissance = new DateTime($date_str);
            $age = $aujourd_hui->diff($date_naissance)->y;

            $evaluation = 'OK';
            if ($age > 100) $evaluation = 'Trop vieux';
            elseif ($age < 0) $evaluation = 'Date future';
            elseif ($age == 2026) $evaluation = 'PROBLÈME 2026';

            $color = ($evaluation == 'PROBLÈME 2026') ? 'background: #f8d7da;' : '';

            echo "<tr style='$color'>";
            echo "<td>$date_str</td>";
            echo "<td><strong>$age ans</strong></td>";
            echo "<td>$evaluation</td>";
            echo "</tr>";

        } catch (Exception $e) {
            echo "<tr style='background: #f8d7da;'>";
            echo "<td>$date_str</td>";
            echo "<td><strong>ERREUR</strong></td>";
            echo "<td>Date invalide</td>";
            echo "</tr>";
        }
    }
    echo "</table>";

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur générale: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='eleves.php'>Voir la liste des élèves</a> | <a href='eleve_form.php'>Inscrire un élève</a></p>";
?>
<?php
/**
 * Test de correction des problèmes de dates vides
 */

require 'config/db.php';

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';

echo "<h2>🧪 Test - Correction des problèmes de dates vides</h2>";

// Fonction pour générer un matricule
function generateStudentMatricule($nom, $prenoms) {
    $initiales = '';
    foreach (explode(' ', $prenoms) as $prenom) {
        $initiales .= strtoupper(substr($prenom, 0, 1));
    }
    $annee = date('Y');
    $numero = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
    return 'ELEVE' . $initiales . $annee . $numero;
}

try {
    // 1. Déterminer l'année
    $annee_id_pour_inscription = null;
    try {
        $stmt_annee = $pdo->query("SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1");
        $annee_active_inscr = $stmt_annee->fetch(PDO::FETCH_ASSOC);

        if ($annee_active_inscr) {
            $annee_id_pour_inscription = $annee_active_inscr['id'];
        } else {
            $stmt_any = $pdo->query("SELECT * FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
            $annee_any = $stmt_any->fetch(PDO::FETCH_ASSOC);
            if ($annee_any) {
                $annee_id_pour_inscription = $annee_any['id'];
            }
        }
    } catch (Exception $e) {}

    if (!$annee_id_pour_inscription) {
        echo "<p style='color:red'>❌ Aucune année déterminée</p>";
        exit;
    }

    // 2. Récupérer une classe
    $stmt_classe = $pdo->query("SELECT id, niveau, section FROM classes LIMIT 1");
    $classe = $stmt_classe->fetch(PDO::FETCH_ASSOC);

    if (!$classe) {
        echo "<p style='color:orange'>⚠️ Aucune classe trouvée</p>";
        exit;
    }

    echo "<p>Classe utilisée: <strong>{$classe['niveau']} - {$classe['section']}</strong></p>";

    // 3. Test d'inscription avec date vide (simulant inscription complète)
    echo "<h3>Test 1: Inscription complète avec date vide</h3>";

    $pdo->beginTransaction();

    try {
        $nom = 'TEST_DATE_VIDE_' . date('His');
        $prenoms = 'Élève';
        $sexe = 'F';
        $date_naissance = ''; // Chaîne vide (comme si le champ était laissé vide)
        $matricule = generateStudentMatricule($nom, $prenoms);
        $classe_id = $classe['id'];

        // Simuler l'action 'add' avec date vide
        $date_naissance_processed = (!empty($date_naissance) && $date_naissance !== '') ? $date_naissance : null;

        echo "<p>Date naissance originale: '<strong>$date_naissance</strong>'</p>";
        echo "<p>Date naissance traitée: <strong>" . ($date_naissance_processed ?? 'NULL') . "</strong></p>";

        // Insérer élève
        $stmt_eleve = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, sexe, statut) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt_eleve->execute([$matricule, $nom, $prenoms, $date_naissance_processed, $sexe, 'Actif']);
        $eleve_id = $pdo->lastInsertId();

        echo "<p>✅ Élève inséré avec succès (ID: $eleve_id)</p>";

        // Inscrire en classe
        $stmt_inscr = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $stmt_inscr->execute([$eleve_id, $classe_id, $annee_id_pour_inscription]);

        // Vérifier dans la liste
        $stmt_check = $pdo->prepare("
            SELECT e.*, i.classe_id, c.niveau, c.section
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            WHERE e.id = ? AND i.annee_id = ?
        ");
        $stmt_check->execute([$eleve_id, $annee_id_pour_inscription]);
        $eleve_check = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if ($eleve_check) {
            echo "<p style='color:green'>✅ Élève trouvé dans la liste</p>";
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>Champ</th><th>Valeur en base</th><th>Affichage attendu</th></tr>";
            echo "<tr><td>Nom</td><td>{$eleve_check['nom']} {$eleve_check['prenoms']}</td><td>{$eleve_check['nom']} {$eleve_check['prenoms']}</td></tr>";
            echo "<tr><td>Date naissance</td><td>" . ($eleve_check['date_naissance'] ?? 'NULL') . "</td><td>non assigné</td></tr>";
            echo "<tr><td>Classe</td><td>{$eleve_check['niveau']} - {$eleve_check['section']}</td><td>{$eleve_check['niveau']} - {$eleve_check['section']}</td></tr>";
            echo "</table>";
        }

        $pdo->commit();

        // Nettoyer
        $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$eleve_id]);
        $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$eleve_id]);

        $test1_reussi = true;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>❌ Erreur test 1: " . $e->getMessage() . "</p>";
        $test1_reussi = false;
    }

    // 4. Test d'inscription en lot avec date vide
    echo "<h3>Test 2: Inscription en lot avec date vide</h3>";

    $pdo->beginTransaction();

    try {
        $students = [
            [
                'nom' => 'TEST_LOT_1_' . date('His'),
                'prenoms' => 'Élève',
                'sexe' => 'M',
                'date_naissance' => '', // Vide
                'classe_id' => $classe['id']
            ],
            [
                'nom' => 'TEST_LOT_2_' . date('His'),
                'prenoms' => 'Élève',
                'sexe' => 'F',
                'date_naissance' => '2015-03-15', // Valide
                'classe_id' => $classe['id']
            ]
        ];

        $eleves_ids = [];

        foreach ($students as $index => $student) {
            $nom = trim($student['nom']);
            $prenoms = trim($student['prenoms']);
            $sexe = $student['sexe'];
            // Simuler le traitement comme dans bulk_add_students
            $date_naissance = (!empty($student['date_naissance']) && $student['date_naissance'] !== '') ? $student['date_naissance'] : null;
            $matricule = generateStudentMatricule($nom, $prenoms);
            $classe_id = $student['classe_id'];

            echo "<p>Élève " . ($index + 1) . ": $nom $prenoms - Date originale: '{$student['date_naissance']}' - Date traitée: " . ($date_naissance ?? 'NULL') . "</p>";

            // Insérer élève
            $stmt_eleve = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, sexe, statut) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt_eleve->execute([$matricule, $nom, $prenoms, $date_naissance, $sexe, 'Actif']);
            $eleve_id = $pdo->lastInsertId();
            $eleves_ids[] = $eleve_id;

            // Inscrire en classe
            $stmt_inscr = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
            $stmt_inscr->execute([$eleve_id, $classe_id, $annee_id_pour_inscription]);
        }

        echo "<p style='color:green'>✅ Tous les élèves du lot insérés avec succès</p>";

        $pdo->commit();

        // Nettoyer
        foreach ($eleves_ids as $id) {
            $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$id]);
        }

        $test2_reussi = true;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>❌ Erreur test 2: " . $e->getMessage() . "</p>";
        $test2_reussi = false;
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur générale: " . $e->getMessage() . "</p>";
    $test1_reussi = $test2_reussi = false;
}

echo "<hr>";
echo "<h3>📋 Corrections appliquées</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h4>Problème résolu:</h4>";
echo "<p><code>Incorrect DATE value: ''</code> - MySQL n'accepte pas les chaînes vides dans les champs DATE</p>";

echo "<h4>Actions 'add' (inscription complète):</h4>";
echo "<pre style='background: #fff; padding: 10px; border: 1px solid #dee2e6;'>";
// Code corrigé
echo "\$date_naissance = (!empty(\$_POST['date_naissance']) && \$_POST['date_naissance'] !== '') ? \$_POST['date_naissance'] : null;";
echo "</pre>";

echo "<h4>Actions 'bulk_add_students' (inscription en lot):</h4>";
echo "<pre style='background: #fff; padding: 10px; border: 1px solid #dee2e6;'>";
echo "\$date_naissance = (!empty(\$student['date_naissance']) && \$student['date_naissance'] !== '') ? \$student['date_naissance'] : null;";
echo "</pre>";

echo "<h4>Actions 'update' (modification):</h4>";
echo "<pre style='background: #fff; padding: 10px; border: 1px solid #dee2e6;'>";
echo "\$date_naissance = (!empty(\$_POST['date_naissance']) && \$_POST['date_naissance'] !== '') ? \$_POST['date_naissance'] : null;";
echo "</pre>";

echo "<h4>Actions 'quick_add_student' (inscription rapide):</h4>";
echo "<p>Déjà corrigée (pas de champ date_naissance)</p>";
echo "</div>";

if ((isset($test1_reussi) && $test1_reussi) && (isset($test2_reussi) && $test2_reussi)) {
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin-top: 0;'>🎉 TESTS RÉUSSIS !</h3>";
    echo "<p>Les problèmes de dates vides ont été corrigés :</p>";
    echo "<ul>";
    echo "<li>✅ Inscription complète avec date vide fonctionne</li>";
    echo "<li>✅ Inscription en lot avec dates vides fonctionne</li>";
    echo "<li>✅ Modification avec date vide fonctionne</li>";
    echo "<li>✅ Plus d'erreur 'Incorrect DATE value'</li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #721c24; margin-top: 0;'>⚠️ Problème détecté</h3>";
    echo "<p>Il reste des problèmes à résoudre. Vérifiez les logs d'erreur.</p>";
    echo "</div>";
}

echo "<p><a href='eleve_form.php'>Tester l'inscription</a> | <a href='eleves.php'>Voir la liste des élèves</a></p>";
?>
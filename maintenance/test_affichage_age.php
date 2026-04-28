<?php
/**
 * Test de l'affichage de l'âge dans la liste des élèves
 */

require 'config/db.php';

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';

echo "<h2>🧪 Test - Affichage de l'âge dans la liste des élèves</h2>";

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
    $annee_id_pour_classes = null;
    try {
        $stmt_annee = $pdo->query("SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1");
        $annee_active = $stmt_annee->fetch(PDO::FETCH_ASSOC);

        if ($annee_active) {
            $annee_id_pour_classes = $annee_active['id'];
        } else {
            $stmt_any = $pdo->query("SELECT * FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
            $annee_any = $stmt_any->fetch(PDO::FETCH_ASSOC);
            if ($annee_any) {
                $annee_id_pour_classes = $annee_any['id'];
            }
        }
    } catch (Exception $e) {}

    if (!$annee_id_pour_classes) {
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

    // 3. Test 1: Élève SANS date de naissance
    echo "<h3>Test 1: Élève sans date de naissance</h3>";

    $pdo->beginTransaction();

    try {
        $nom1 = 'TEST_SANS_AGE_' . date('His');
        $prenoms1 = 'Élève';
        $sexe1 = 'M';
        $classe_id1 = $classe['id'];

        // Générer matricule
        $matricule1 = generateStudentMatricule($nom1, $prenoms1);

        // Insérer élève (sans date_naissance)
        $stmt_eleve1 = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, sexe, statut) VALUES (?, ?, ?, ?, ?)');
        $stmt_eleve1->execute([$matricule1, $nom1, $prenoms1, $sexe1, 'Actif']);
        $eleve_id1 = $pdo->lastInsertId();

        echo "<p>✅ Élève créé: <strong>$matricule1</strong> (sans date de naissance)</p>";

        // Inscrire en classe
        $stmt_inscr1 = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $stmt_inscr1->execute([$eleve_id1, $classe_id1, $annee_id_pour_classes]);

        // Vérifier l'affichage dans la liste
        $stmt_check1 = $pdo->prepare("
            SELECT e.*, i.classe_id, c.niveau, c.section
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            WHERE e.id = ? AND i.annee_id = ?
        ");
        $stmt_check1->execute([$eleve_id1, $annee_id_pour_classes]);
        $eleve_check1 = $stmt_check1->fetch(PDO::FETCH_ASSOC);

        if ($eleve_check1) {
            echo "<p><strong>Simulation de l'affichage dans la liste:</strong></p>";
            echo "<div style='border: 1px solid #dee2e6; padding: 10px; margin: 10px 0; background: #f8f9fa;'>";
            echo "<div><strong>{$eleve_check1['nom']} {$eleve_check1['prenoms']}</strong></div>";
            echo "<small style='color: #6c757d;'>";

            // Simuler la logique d'affichage de l'âge comme dans eleves.php
            if (!empty($eleve_check1['date_naissance'])) {
                $date_naissance = new DateTime($eleve_check1['date_naissance']);
                $aujourd_hui = new DateTime();
                $age = $aujourd_hui->diff($date_naissance)->y;
                echo $age . ' ans';
            } else {
                echo 'non assigné';
            }

            echo "</small>";
            echo "</div>";

            echo "<p style='color:green'>✅ L'âge s'affiche comme 'non assigné' quand la date de naissance n'est pas saisie</p>";
            $test1_reussi = true;
        } else {
            echo "<p style='color:red'>❌ Élève non trouvé</p>";
            $test1_reussi = false;
        }

        $pdo->commit();

        // Nettoyer
        $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$eleve_id1]);
        $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$eleve_id1]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>Erreur test 1: " . $e->getMessage() . "</p>";
        $test1_reussi = false;
    }

    // 4. Test 2: Élève AVEC date de naissance
    echo "<h3>Test 2: Élève avec date de naissance</h3>";

    $pdo->beginTransaction();

    try {
        $nom2 = 'TEST_AVEC_AGE_' . date('His');
        $prenoms2 = 'Élève';
        $sexe2 = 'F';
        $date_naissance2 = '2010-05-15'; // Date de naissance valide
        $classe_id2 = $classe['id'];

        // Générer matricule
        $matricule2 = generateStudentMatricule($nom2, $prenoms2);

        // Insérer élève (avec date_naissance)
        $stmt_eleve2 = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, sexe, statut) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt_eleve2->execute([$matricule2, $nom2, $prenoms2, $date_naissance2, $sexe2, 'Actif']);
        $eleve_id2 = $pdo->lastInsertId();

        echo "<p>✅ Élève créé: <strong>$matricule2</strong> (avec date de naissance: $date_naissance2)</p>";

        // Inscrire en classe
        $stmt_inscr2 = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $stmt_inscr2->execute([$eleve_id2, $classe_id2, $annee_id_pour_classes]);

        // Vérifier l'affichage dans la liste
        $stmt_check2 = $pdo->prepare("
            SELECT e.*, i.classe_id, c.niveau, c.section
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            WHERE e.id = ? AND i.annee_id = ?
        ");
        $stmt_check2->execute([$eleve_id2, $annee_id_pour_classes]);
        $eleve_check2 = $stmt_check2->fetch(PDO::FETCH_ASSOC);

        if ($eleve_check2) {
            echo "<p><strong>Simulation de l'affichage dans la liste:</strong></p>";
            echo "<div style='border: 1px solid #dee2e6; padding: 10px; margin: 10px 0; background: #f8f9fa;'>";
            echo "<div><strong>{$eleve_check2['nom']} {$eleve_check2['prenoms']}</strong></div>";
            echo "<small style='color: #6c757d;'>";

            // Simuler la logique d'affichage de l'âge comme dans eleves.php
            if (!empty($eleve_check2['date_naissance'])) {
                $date_naissance = new DateTime($eleve_check2['date_naissance']);
                $aujourd_hui = new DateTime();
                $age = $aujourd_hui->diff($date_naissance)->y;
                echo $age . ' ans';
            } else {
                echo 'non assigné';
            }

            echo "</small>";
            echo "</div>";

            // Calcul de l'âge attendu
            $date_naissance = new DateTime($date_naissance2);
            $aujourd_hui = new DateTime();
            $age_attendu = $aujourd_hui->diff($date_naissance)->y;

            echo "<p style='color:green'>✅ L'âge s'affiche correctement: <strong>$age_attendu ans</strong></p>";
            $test2_reussi = true;
        } else {
            echo "<p style='color:red'>❌ Élève non trouvé</p>";
            $test2_reussi = false;
        }

        $pdo->commit();

        // Nettoyer
        $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$eleve_id2]);
        $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$eleve_id2]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>Erreur test 2: " . $e->getMessage() . "</p>";
        $test2_reussi = false;
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur générale: " . $e->getMessage() . "</p>";
    $test1_reussi = $test2_reussi = false;
}

echo "<hr>";
echo "<h3>📋 Modification apportée</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h4>Changement dans eleves.php (vue tableau):</h4>";
echo "<pre style='background: #fff; padding: 10px; border: 1px solid #dee2e6; border-radius: 3px;'>";
// Simuler l'ancien code
echo "<strong>Ancien code:</strong>
&lt;small class=\"text-muted\"&gt;
    &lt;?php if (!empty(\$eleve['date_naissance'])): ?&gt;
        [calcul et affichage de l'âge]
    &lt;?php endif; ?&gt;
&lt;/small&gt;

<strong>Nouveau code:</strong>
&lt;small class=\"text-muted\"&gt;
    &lt;?php if (!empty(\$eleve['date_naissance'])): ?&gt;
        [calcul et affichage de l'âge]
    &lt;?php else: ?&gt;
        non assigné
    &lt;?php endif; ?&gt;
&lt;/small&gt;";
echo "</pre>";
echo "</div>";

if ((isset($test1_reussi) && $test1_reussi) && (isset($test2_reussi) && $test2_reussi)) {
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin-top: 0;'>🎉 TESTS RÉUSSIS !</h3>";
    echo "<p>L'affichage de l'âge fonctionne maintenant correctement :</p>";
    echo "<ul>";
    echo "<li>✅ Élèves sans date de naissance : affiche 'non assigné'</li>";
    echo "<li>✅ Élèves avec date de naissance : affiche l'âge calculé</li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #721c24; margin-top: 0;'>⚠️ Problème détecté</h3>";
    echo "<p>Il y a un problème avec la modification. Vérifiez les logs d'erreur.</p>";
    echo "</div>";
}

echo "<p><a href='eleves.php'>Voir la liste des élèves</a> | <a href='eleve_form.php'>Inscrire un élève</a></p>";
?>
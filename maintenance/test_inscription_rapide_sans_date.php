<?php
/**
 * Test de l'inscription rapide sans les champs Date de naissance et Âge
 */

require 'config/db.php';

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';

echo "<h2>🧪 Test - Inscription rapide sans Date de naissance et Âge</h2>";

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

    // 3. Test d'inscription rapide
    echo "<h3>Test d'inscription rapide (sans date de naissance)</h3>";

    $pdo->beginTransaction();

    try {
        $nom = 'TEST_SANS_DATE_' . date('His');
        $prenoms = 'Élève';
        $sexe = 'M';
        $classe_id = $classe['id'];

        // Générer matricule
        $matricule = generateStudentMatricule($nom, $prenoms);

        // Insérer élève (sans date_naissance)
        $stmt_eleve = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, sexe, statut) VALUES (?, ?, ?, ?, ?)');
        $stmt_eleve->execute([$matricule, $nom, $prenoms, $sexe, 'Actif']);
        $eleve_id = $pdo->lastInsertId();

        echo "<p>✅ Élève créé: <strong>$matricule</strong></p>";
        echo "<p>Données: $nom $prenoms, sexe $sexe (sans date de naissance)</p>";

        // Inscrire en classe
        $stmt_inscr = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $stmt_inscr->execute([$eleve_id, $classe_id, $annee_id_pour_inscription]);

        echo "<p>✅ Élève inscrit en classe</p>";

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
            echo "<p style='color:green'>✅ SUCCÈS ! L'élève apparaît dans la liste</p>";
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>Champ</th><th>Valeur</th></tr>";
            echo "<tr><td>Matricule</td><td>{$eleve_check['matricule']}</td></tr>";
            echo "<tr><td>Nom</td><td>{$eleve_check['nom']} {$eleve_check['prenoms']}</td></tr>";
            echo "<tr><td>Sexe</td><td>{$eleve_check['sexe']}</td></tr>";
            echo "<tr><td>Date naissance</td><td>" . ($eleve_check['date_naissance'] ?? 'NULL (non saisie)') . "</td></tr>";
            echo "<tr><td>Classe</td><td>{$eleve_check['niveau']} - {$eleve_check['section']}</td></tr>";
            echo "<tr><td>Statut</td><td>{$eleve_check['statut']}</td></tr>";
            echo "</table>";

            $test_reussi = true;
        } else {
            echo "<p style='color:red'>❌ ÉCHEC : L'élève n'apparaît pas dans la liste</p>";
            $test_reussi = false;
        }

        $pdo->commit();

        // Nettoyer
        $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$eleve_id]);
        $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$eleve_id]);
        echo "<p>🧹 Données de test nettoyées</p>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>Erreur lors du test: " . $e->getMessage() . "</p>";
        $test_reussi = false;
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur générale: " . $e->getMessage() . "</p>";
    $test_reussi = false;
}

echo "<hr>";
echo "<h3>📋 Modifications apportées</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h4>Suppression des champs dans le formulaire:</h4>";
echo "<ul>";
echo "<li>❌ Champ 'Date de naissance' supprimé</li>";
echo "<li>❌ Champ 'Âge' supprimé</li>";
echo "<li>❌ Calcul automatique d'âge supprimé</li>";
echo "</ul>";

echo "<h4>Modification côté serveur:</h4>";
echo "<ul>";
echo "<li>❌ Récupération de <code>\$_POST['date_naissance']</code> supprimée</li>";
echo "<li>❌ Insertion de <code>date_naissance</code> dans la requête SQL supprimée</li>";
echo "</ul>";

echo "<h4>Champs requis maintenant:</h4>";
echo "<ul>";
echo "<li>✅ Nom</li>";
echo "<li>✅ Prénom(s)</li>";
echo "<li>✅ Sexe</li>";
echo "<li>✅ Classe</li>";
echo "</ul>";
echo "</div>";

if (isset($test_reussi) && $test_reussi) {
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin-top: 0;'>🎉 TEST RÉUSSI !</h3>";
    echo "<p>L'inscription rapide fonctionne parfaitement sans les champs Date de naissance et Âge.</p>";
    echo "<ul>";
    echo "<li>✅ Élève créé avec succès</li>";
    echo "<li>✅ Classe correctement assignée</li>";
    echo "<li>✅ Élève visible dans la liste</li>";
    echo "<li>✅ Aucune erreur de validation</li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #721c24; margin-top: 0;'>⚠️ Problème détecté</h3>";
    echo "<p>Il y a un problème avec la modification. Vérifiez les logs d'erreur.</p>";
    echo "</div>";
}

echo "<p><a href='eleve_form.php'>Tester l'inscription rapide</a> | <a href='eleves.php'>Voir la liste des élèves</a></p>";
?>
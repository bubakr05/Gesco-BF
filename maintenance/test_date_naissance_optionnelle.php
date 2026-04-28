<?php
/**
 * Test de l'inscription rapide avec date de naissance optionnelle
 */

require 'config/db.php';

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';

echo "<h2>🧪 Test - Date de naissance optionnelle dans l'inscription rapide</h2>";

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

    // 3. Test 1: Inscription SANS date de naissance
    echo "<h3>Test 1: Inscription rapide SANS date de naissance</h3>";

    $pdo->beginTransaction();

    try {
        $nom1 = 'TEST_SANS_DATE_' . date('His');
        $prenoms1 = 'Élève';
        $sexe1 = 'F';
        $date_naissance1 = ''; // Vide
        $classe_id1 = $classe['id'];

        // Générer matricule
        $matricule1 = generateStudentMatricule($nom1, $prenoms1);

        // Insérer élève
        $stmt_eleve1 = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, sexe, statut) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt_eleve1->execute([$matricule1, $nom1, $prenoms1, $date_naissance1 ?: null, $sexe1, 'Actif']);
        $eleve_id1 = $pdo->lastInsertId();

        echo "<p>✅ Élève créé: <strong>$matricule1</strong> (sans date de naissance)</p>";

        // Inscrire en classe
        $stmt_inscr1 = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $stmt_inscr1->execute([$eleve_id1, $classe_id1, $annee_id_pour_inscription]);

        echo "<p>✅ Élève inscrit en classe</p>";

        // Vérifier dans la liste
        $stmt_check1 = $pdo->prepare("
            SELECT e.*, i.classe_id, c.niveau, c.section
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            WHERE e.id = ? AND i.annee_id = ?
        ");
        $stmt_check1->execute([$eleve_id1, $annee_id_pour_inscription]);
        $eleve_check1 = $stmt_check1->fetch(PDO::FETCH_ASSOC);

        if ($eleve_check1) {
            echo "<p style='color:green'>✅ Élève trouvé dans la liste</p>";
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><td><strong>Date naissance:</strong></td><td>" . ($eleve_check1['date_naissance'] ?? 'NULL') . "</td></tr>";
            echo "<tr><td><strong>Classe:</strong></td><td>{$eleve_check1['niveau']} - {$eleve_check1['section']}</td></tr>";
            echo "</table>";
        }

        $pdo->commit();

        // Nettoyer
        $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$eleve_id1]);
        $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$eleve_id1]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>Erreur test 1: " . $e->getMessage() . "</p>";
    }

    // 4. Test 2: Inscription AVEC date de naissance
    echo "<h3>Test 2: Inscription rapide AVEC date de naissance</h3>";

    $pdo->beginTransaction();

    try {
        $nom2 = 'TEST_AVEC_DATE_' . date('His');
        $prenoms2 = 'Élève';
        $sexe2 = 'M';
        $date_naissance2 = '2010-05-15'; // Avec date
        $classe_id2 = $classe['id'];

        // Générer matricule
        $matricule2 = generateStudentMatricule($nom2, $prenoms2);

        // Insérer élève
        $stmt_eleve2 = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, sexe, statut) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt_eleve2->execute([$matricule2, $nom2, $prenoms2, $date_naissance2, $sexe2, 'Actif']);
        $eleve_id2 = $pdo->lastInsertId();

        echo "<p>✅ Élève créé: <strong>$matricule2</strong> (avec date de naissance: $date_naissance2)</p>";

        // Inscrire en classe
        $stmt_inscr2 = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $stmt_inscr2->execute([$eleve_id2, $classe_id2, $annee_id_pour_inscription]);

        // Vérifier dans la liste
        $stmt_check2 = $pdo->prepare("
            SELECT e.*, i.classe_id, c.niveau, c.section
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            WHERE e.id = ? AND i.annee_id = ?
        ");
        $stmt_check2->execute([$eleve_id2, $annee_id_pour_inscription]);
        $eleve_check2 = $stmt_check2->fetch(PDO::FETCH_ASSOC);

        if ($eleve_check2) {
            echo "<p style='color:green'>✅ Élève trouvé dans la liste</p>";
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><td><strong>Date naissance:</strong></td><td>{$eleve_check2['date_naissance']}</td></tr>";
            echo "<tr><td><strong>Classe:</strong></td><td>{$eleve_check2['niveau']} - {$eleve_check2['section']}</td></tr>";
            echo "</table>";

            // Calculer l'âge affiché
            if (!empty($eleve_check2['date_naissance'])) {
                $date_naissance = new DateTime($eleve_check2['date_naissance']);
                $aujourd_hui = new DateTime();
                $age = $aujourd_hui->diff($date_naissance)->y;
                echo "<p><strong>Âge affiché:</strong> $age ans</p>";
            }
        }

        $pdo->commit();

        // Nettoyer
        $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$eleve_id2]);
        $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$eleve_id2]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>Erreur test 2: " . $e->getMessage() . "</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur générale: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>📋 Résumé des modifications</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h4>Modifications apportées:</h4>";
echo "<ol>";
echo "<li><strong>Description mise à jour:</strong> La date de naissance n'est plus mentionnée comme requise</li>";
echo "<li><strong>Champ rendu optionnel:</strong> Attribut <code>required</code> retiré du champ date de naissance</li>";
echo "<li><strong>Validation JavaScript:</strong> Vérification de la date de naissance supprimée</li>";
echo "<li><strong>Indication visuelle:</strong> Texte 'Peut être complétée plus tard' ajouté</li>";
echo "</ol>";

echo "<h4>Résultats attendus:</h4>";
echo "<ul>";
echo "<li>✅ Inscription rapide possible sans date de naissance</li>";
echo "<li>✅ Élève apparaît dans la liste même sans date de naissance</li>";
echo "<li>✅ Classe correctement affichée</li>";
echo "<li>✅ Âge non affiché quand date de naissance manquante</li>";
echo "</ul>";
echo "</div>";

echo "<p><a href='eleve_form.php'>Tester l'inscription rapide</a> | <a href='eleves.php'>Voir la liste des élèves</a></p>";
?>
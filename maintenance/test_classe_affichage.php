<?php
/**
 * Test de l'affichage correct de la classe après inscription rapide
 */

require 'config/db.php';

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';
$_SESSION['selected_annee_id'] = null;

echo "<h2>🧪 Test de l'Affichage de la Classe après Correction</h2>";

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
    // 1. Déterminer l'année (même logique que dans eleves.php)
    $annee_id_pour_classes = null;
    try {
        $stmt_annee = $pdo->query("SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1");
        $annee_active = $stmt_annee->fetch(PDO::FETCH_ASSOC);

        if ($annee_active) {
            $annee_id_pour_classes = $annee_active['id'];
        } else {
            $selected_annee_id = $_SESSION['selected_annee_id'] ?? null;
            if ($selected_annee_id) {
                $stmt_selected = $pdo->prepare("SELECT * FROM annees_scolaires WHERE id = ?");
                $stmt_selected->execute([$selected_annee_id]);
                $annee_selected = $stmt_selected->fetch(PDO::FETCH_ASSOC);
                if ($annee_selected) {
                    $annee_id_pour_classes = $annee_selected['id'];
                }
            }

            if (!$annee_id_pour_classes) {
                $stmt_any = $pdo->query("SELECT * FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
                $annee_any = $stmt_any->fetch(PDO::FETCH_ASSOC);
                if ($annee_any) {
                    $annee_id_pour_classes = $annee_any['id'];
                }
            }
        }
    } catch (Exception $e) {
        $annee_id_pour_classes = null;
    }

    if (!$annee_id_pour_classes) {
        echo "<p style='color:red'>❌ Aucune année déterminée pour les tests</p>";
        exit;
    }

    echo "<p>Année utilisée pour les tests: <strong>$annee_id_pour_classes</strong></p>";

    // 2. Récupérer une classe
    $stmt_classe = $pdo->query("SELECT id, niveau, section FROM classes LIMIT 1");
    $classe = $stmt_classe->fetch(PDO::FETCH_ASSOC);

    if (!$classe) {
        echo "<p style='color:orange'>⚠️ Aucune classe trouvée pour le test</p>";
        exit;
    }

    echo "<p>Classe utilisée: <strong>{$classe['niveau']} - {$classe['section']}</strong> (ID: {$classe['id']})</p>";

    // 3. Inscription rapide (même logique que eleves_action.php)
    $nom = 'TEST_CLASSE_' . date('His');
    $prenoms = 'Élève';
    $sexe = 'F';
    $date_naissance = '2011-09-15';

    $pdo->beginTransaction();

    try {
        // Générer matricule
        $matricule = generateStudentMatricule($nom, $prenoms);
        echo "<p>Matricule généré: <strong>$matricule</strong></p>";

        // Insérer l'élève
        $stmt_ins_eleve = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, sexe, statut) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt_ins_eleve->execute([$matricule, $nom, $prenoms, $date_naissance, $sexe, 'Actif']);
        $new_eleve_id = $pdo->lastInsertId();

        echo "<p>✅ Élève inséré avec ID: <strong>$new_eleve_id</strong></p>";

        // Insérer dans inscriptions
        $stmt_inscr = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $result = $stmt_inscr->execute([$new_eleve_id, $classe['id'], $annee_id_pour_classes]);

        echo "<p>✅ Inscription créée pour l'année: <strong>$annee_id_pour_classes</strong></p>";

        $pdo->commit();

        // 4. Tester la requête de récupération (comme dans eleves.php)
        echo "<h3>Test de récupération (comme dans eleves.php)</h3>";

        $query = "SELECT e.*, i.classe_id, c.niveau, c.section
                  FROM eleves e
                  JOIN inscriptions i ON e.id = i.eleve_id
                  JOIN classes c ON i.classe_id = c.id
                  WHERE i.annee_id = ? AND e.id = ?";
        $params = [$annee_id_pour_classes, $new_eleve_id];

        $stmt_test = $pdo->prepare($query);
        $stmt_test->execute($params);
        $eleve_recupere = $stmt_test->fetch(PDO::FETCH_ASSOC);

        if ($eleve_recupere) {
            echo "<p style='color:green'>✅ Élève trouvé dans la requête !</p>";
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>Champ</th><th>Valeur</th></tr>";
            echo "<tr><td>ID</td><td>{$eleve_recupere['id']}</td></tr>";
            echo "<tr><td>Matricule</td><td>{$eleve_recupere['matricule']}</td></tr>";
            echo "<tr><td>Nom</td><td>{$eleve_recupere['nom']} {$eleve_recupere['prenoms']}</td></tr>";
            echo "<tr><td>classe_id</td><td>" . ($eleve_recupere['classe_id'] ?? 'NULL') . "</td></tr>";
            echo "<tr><td>niveau</td><td>" . ($eleve_recupere['niveau'] ?? 'NULL') . "</td></tr>";
            echo "<tr><td>section</td><td>" . ($eleve_recupere['section'] ?? 'NULL') . "</td></tr>";
            echo "</table>";

            // Test de l'affichage comme dans eleves.php
            echo "<h4>Simulation de l'affichage dans la liste:</h4>";
            echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0; background: #f8f9fa;'>";
            echo "<strong>Classe affichée:</strong> ";

            if ($eleve_recupere['classe_id']) {
                $classe_affichee = htmlspecialchars(($eleve_recupere['niveau'] ?? '') . ' - ' . ($eleve_recupere['section'] ?? ''));
                echo "<span style='background: #007bff; color: white; padding: 2px 6px; border-radius: 3px;'>$classe_affichee</span>";
                echo "<p style='color: green; margin: 5px 0;'>✅ La classe s'affiche correctement !</p>";
            } else {
                echo "<span style='background: #6c757d; color: white; padding: 2px 6px; border-radius: 3px;'>Non assigné</span>";
                echo "<p style='color: red; margin: 5px 0;'>❌ Problème : La classe n'est pas assignée</p>";
            }
            echo "</div>";

        } else {
            echo "<p style='color:red'>❌ Élève NON trouvé dans la requête !</p>";
        }

        // Nettoyer
        $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$new_eleve_id]);
        $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$new_eleve_id]);
        echo "<p>🧹 Données de test nettoyées</p>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>Erreur lors du test: " . $e->getMessage() . "</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur générale: " . $e->getMessage() . "</p>";
}

echo "<h3>📋 Résumé de la correction:</h3>";
echo "<ol>";
echo "<li><strong>Problème identifié:</strong> La requête SQL ne récupérait pas <code>i.classe_id</code></li>";
echo "<li><strong>Correction:</strong> Ajout de <code>i.classe_id</code> dans la requête SELECT</li>";
echo "<li><strong>Résultat:</strong> La classe s'affiche maintenant correctement au lieu de 'Non assigné'</li>";
echo "</ol>";
?>
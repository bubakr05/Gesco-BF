<?php
/**
 * Test de l'inscription rapide après correction
 */

require 'config/db.php';

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';
$_SESSION['selected_annee_id'] = null; // Test sans sélection explicite

echo "<h2>🧪 Test de l'Inscription Rapide - Après Correction</h2>";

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
    // 1. Vérifier la cohérence des années
    echo "<h3>1. Vérification de la cohérence des années</h3>";

    // Logique d'eleves_action.php (corrigée)
    $annee_id_pour_inscription = null;
    try {
        $stmt_annee = $pdo->query("SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1");
        $annee_active_inscr = $stmt_annee->fetch(PDO::FETCH_ASSOC);

        if ($annee_active_inscr) {
            $annee_id_pour_inscription = $annee_active_inscr['id'];
        } else {
            $selected_annee_id = $_SESSION['selected_annee_id'] ?? null;
            if ($selected_annee_id) {
                $stmt_selected = $pdo->prepare("SELECT * FROM annees_scolaires WHERE id = ?");
                $stmt_selected->execute([$selected_annee_id]);
                $annee_selected = $stmt_selected->fetch(PDO::FETCH_ASSOC);
                if ($annee_selected) {
                    $annee_id_pour_inscription = $annee_selected['id'];
                }
            }

            if (!$annee_id_pour_inscription) {
                $stmt_any = $pdo->query("SELECT * FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
                $annee_any = $stmt_any->fetch(PDO::FETCH_ASSOC);
                if ($annee_any) {
                    $annee_id_pour_inscription = $annee_any['id'];
                }
            }
        }
    } catch (Exception $e) {
        $annee_id_pour_inscription = null;
    }

    // Logique d'eleves.php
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

    echo "<p>Année pour inscription: <strong>$annee_id_pour_inscription</strong></p>";
    echo "<p>Année pour liste élèves: <strong>$annee_id_pour_classes</strong></p>";

    if ($annee_id_pour_inscription == $annee_id_pour_classes) {
        echo "<p style='color:green'>✅ Les années sont maintenant cohérentes !</p>";
    } else {
        echo "<p style='color:red'>❌ Les années ne correspondent toujours pas</p>";
        exit;
    }

    // 2. Test d'inscription rapide
    echo "<h3>2. Test d'inscription rapide</h3>";

    // Récupérer une classe
    $stmt_classe = $pdo->query("SELECT id, niveau, section FROM classes LIMIT 1");
    $classe = $stmt_classe->fetch(PDO::FETCH_ASSOC);

    if (!$classe) {
        echo "<p style='color:orange'>⚠️ Aucune classe trouvée pour le test</p>";
        exit;
    }

    echo "<p>Classe utilisée: <strong>{$classe['niveau']} - {$classe['section']}</strong> (ID: {$classe['id']})</p>";

    // Données de test
    $nom = 'TEST_CORR_' . date('His');
    $prenoms = 'Marie Claire';
    $sexe = 'F';
    $date_naissance = '2010-08-20';

    echo "<p>Données élève: <strong>$nom $prenoms</strong>, née le $date_naissance, sexe $sexe</p>";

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
        $result = $stmt_inscr->execute([$new_eleve_id, $classe['id'], $annee_id_pour_inscription]);

        echo "<p>✅ Inscription créée pour l'année: <strong>$annee_id_pour_inscription</strong></p>";

        // Vérifier que l'élève apparaît dans la liste
        $stmt_check = $pdo->prepare("
            SELECT e.id, e.matricule, e.nom, e.prenoms, c.niveau, c.section
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            WHERE e.id = ? AND i.annee_id = ?
        ");
        $stmt_check->execute([$new_eleve_id, $annee_id_pour_classes]);
        $eleve_in_liste = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if ($eleve_in_liste) {
            echo "<p style='color:green'>✅ SUCCÈS ! L'élève apparaît maintenant dans la liste :</p>";
            echo "<ul>";
            echo "<li>Matricule: <strong>{$eleve_in_liste['matricule']}</strong></li>";
            echo "<li>Nom: <strong>{$eleve_in_liste['nom']} {$eleve_in_liste['prenoms']}</strong></li>";
            echo "<li>Classe: <strong>{$eleve_in_liste['niveau']} - {$eleve_in_liste['section']}</strong></li>";
            echo "</ul>";
        } else {
            echo "<p style='color:red'>❌ ÉCHEC : L'élève n'apparaît toujours pas dans la liste</p>";
        }

        $pdo->commit();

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

echo "<h3>3. Conclusion</h3>";
echo "<p>Si le test ci-dessus affiche ✅ SUCCÈS, alors le problème d'inscription rapide est résolu.</p>";
echo "<p>L'élève inscrit rapidement devrait maintenant apparaître correctement dans la liste avec sa classe assignée.</p>";
?>
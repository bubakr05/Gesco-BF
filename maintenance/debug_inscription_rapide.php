<?php
/**
 * Script de diagnostic pour l'inscription rapide
 * Vérifie la cohérence entre les années utilisées pour l'inscription et l'affichage
 */

require 'config/db.php';

echo "<h2>🔍 Diagnostic - Inscription Rapide</h2>";

// Simuler la session d'un utilisateur connecté
if (!isset($_SESSION)) {
    session_start();
}

// Simuler des valeurs de session pour le test
$_SESSION['role'] = 'Administrateur';
$_SESSION['selected_annee_id'] = null; // Simuler pas de sélection explicite

echo "<h3>1. État de la session (simulé)</h3>";
echo "<ul>";
echo "<li>Role: <strong>{$_SESSION['role']}</strong></li>";
echo "<li>selected_annee_id: <strong>" . ($_SESSION['selected_annee_id'] ?? 'NULL') . "</strong></li>";
echo "</ul>";

echo "<h3>2. Années scolaires disponibles</h3>";

try {
    $stmt_annees = $pdo->query("SELECT id, libelle, active, date_debut, date_fin FROM annees_scolaires ORDER BY date_debut DESC");
    $annees = $stmt_annees->fetchAll(PDO::FETCH_ASSOC);

    if (empty($annees)) {
        echo "<p style='color:red'>❌ Aucune année scolaire trouvée !</p>";
        exit;
    }

    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Libellé</th><th>Active</th><th>Date début</th><th>Date fin</th></tr>";
    foreach ($annees as $annee) {
        $active = $annee['active'] ? '✅' : '❌';
        echo "<tr>";
        echo "<td>{$annee['id']}</td>";
        echo "<td>{$annee['libelle']}</td>";
        echo "<td>$active</td>";
        echo "<td>{$annee['date_debut']}</td>";
        echo "<td>{$annee['date_fin']}</td>";
        echo "</tr>";
    }
    echo "</table>";

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur lors de la récupération des années: " . $e->getMessage() . "</p>";
}

echo "<h3>3. Détermination des années (comme dans eleves_action.php)</h3>";

// Code identique à eleves_action.php
$annee_id_pour_inscription = $_SESSION['selected_annee_id'] ?? null;
if (!$annee_id_pour_inscription) {
    $stmt_annee_active = $pdo->query('SELECT id FROM annees_scolaires WHERE active = 1 LIMIT 1');
    $annee_id_pour_inscription = $stmt_annee_active->fetchColumn();
}

echo "<p>annee_id_pour_inscription: <strong>$annee_id_pour_inscription</strong></p>";

echo "<h3>4. Détermination des années (comme dans eleves.php)</h3>";

// Code identique à eleves.php
$annee_active = null;
$annee_id_pour_classes = null;

try {
    // 1. Essayer de trouver l'année active (active = 1)
    $stmt_annee = $pdo->query("SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1");
    $annee_active = $stmt_annee->fetch(PDO::FETCH_ASSOC);

    if ($annee_active) {
        $annee_id_pour_classes = $annee_active['id'];
    } else {
        // 2. Si pas d'année active, utiliser selected_annee_id si valide
        $selected_annee_id = $_SESSION['selected_annee_id'] ?? null;
        if ($selected_annee_id) {
            $stmt_selected = $pdo->prepare("SELECT * FROM annees_scolaires WHERE id = ?");
            $stmt_selected->execute([$selected_annee_id]);
            $annee_selected = $stmt_selected->fetch(PDO::FETCH_ASSOC);
            if ($annee_selected) {
                $annee_active = $annee_selected;
                $annee_id_pour_classes = $annee_selected['id'];
            }
        }

        // 3. Si toujours rien, prendre la première année disponible
        if (!$annee_id_pour_classes) {
            $stmt_any = $pdo->query("SELECT * FROM annees_scolaires ORDER BY date_debut DESC LIMIT 1");
            $annee_any = $stmt_any->fetch(PDO::FETCH_ASSOC);
            if ($annee_any) {
                $annee_active = $annee_any;
                $annee_id_pour_classes = $annee_any['id'];
            }
        }
    }
} catch (Exception $e) {
    $annee_active = null;
    $annee_id_pour_classes = null;
}

echo "<p>annee_id_pour_classes: <strong>$annee_id_pour_classes</strong></p>";
echo "<p>annee_active: <strong>" . ($annee_active ? $annee_active['libelle'] : 'NULL') . "</strong></p>";

echo "<h3>5. Comparaison des années utilisées</h3>";
if ($annee_id_pour_inscription == $annee_id_pour_classes) {
    echo "<p style='color:green'>✅ Les années correspondent - pas de problème de cohérence</p>";
} else {
    echo "<p style='color:red'>❌ PROBLÈME : Les années ne correspondent pas !</p>";
    echo "<ul>";
    echo "<li>Inscription utilise l'année ID: <strong>$annee_id_pour_inscription</strong></li>";
    echo "<li>Liste élèves utilise l'année ID: <strong>$annee_id_pour_classes</strong></li>";
    echo "</ul>";
    echo "<p><strong>Cause du problème :</strong> L'élève est inscrit dans une année différente de celle affichée dans la liste.</p>";
}

echo "<h3>6. Test d'inscription rapide simulée</h3>";

try {
    // Récupérer une classe existante pour le test
    $stmt_classe = $pdo->query("SELECT id, niveau, section FROM classes LIMIT 1");
    $classe_test = $stmt_classe->fetch(PDO::FETCH_ASSOC);

    if (!$classe_test) {
        echo "<p style='color:orange'>⚠️ Aucune classe trouvée pour le test</p>";
    } else {
        echo "<p>Classe de test: <strong>{$classe_test['niveau']} - {$classe_test['section']}</strong> (ID: {$classe_test['id']})</p>";

        // Simuler les données POST
        $test_nom = 'TEST_DIAG_' . date('His');
        $test_prenoms = 'Élève';
        $test_date_naissance = '2012-05-15';
        $test_sexe = 'M';

        echo "<p>Données de test: $test_nom $test_prenoms, né le $test_date_naissance, sexe $test_sexe</p>";

        $pdo->beginTransaction();

        try {
            // Générer matricule
            $initiales = '';
            foreach (explode(' ', $test_prenoms) as $prenom) {
                $initiales .= strtoupper(substr($prenom, 0, 1));
            }
            $annee = date('Y');
            $numero = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
            $matricule = 'ELEVE' . $initiales . $annee . $numero;

            // Inscription de l'élève
            $stmt_ins_eleve = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, sexe, statut) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt_ins_eleve->execute([$matricule, $test_nom, $test_prenoms, $test_date_naissance, $test_sexe, 'Actif']);
            $new_eleve_id = $pdo->lastInsertId();

            echo "<p>✅ Élève créé avec ID: <strong>$new_eleve_id</strong>, matricule: <strong>$matricule</strong></p>";

            // Inscription en classe (avec l'année de inscription)
            $stmt_inscr = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
            $result_inscr = $stmt_inscr->execute([$new_eleve_id, $classe_test['id'], $annee_id_pour_inscription]);

            echo "<p>✅ Inscription créée avec année ID: <strong>$annee_id_pour_inscription</strong></p>";

            // Vérifier si l'élève apparaît dans la liste (avec l'année de classes)
            $stmt_check = $pdo->prepare("
                SELECT COUNT(*) as count FROM eleves e
                JOIN inscriptions i ON e.id = i.eleve_id
                WHERE e.id = ? AND i.annee_id = ?
            ");
            $stmt_check->execute([$new_eleve_id, $annee_id_pour_classes]);
            $count_in_list = $stmt_check->fetch()['count'];

            if ($count_in_list > 0) {
                echo "<p style='color:green'>✅ L'élève apparaît dans la liste des élèves</p>";
            } else {
                echo "<p style='color:red'>❌ L'élève N'APPARAÎT PAS dans la liste des élèves (année différente)</p>";
                echo "<p>Il faut utiliser la même année pour l'inscription et l'affichage !</p>";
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
    }

} catch (Exception $e) {
    echo "<p style='color:red'>Erreur lors du test d'inscription: " . $e->getMessage() . "</p>";
}

echo "<h3>7. Solution proposée</h3>";
if ($annee_id_pour_inscription != $annee_id_pour_classes) {
    echo "<p style='color:orange'>🔧 Il faut uniformiser la détermination de l'année entre <code>eleves_action.php</code> et <code>eleves.php</code></p>";
    echo "<p>Utiliser la même logique dans les deux fichiers pour garantir la cohérence.</p>";
} else {
    echo "<p>Si le problème persiste, il peut y avoir un autre problème technique.</p>";
}
?>
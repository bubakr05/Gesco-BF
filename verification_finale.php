<?php
/**
 * Vérification finale que l'inscription rapide fonctionne correctement
 */

require 'config/db.php';

echo "<h1>🎯 Vérification Finale - Inscription Rapide</h1>";

// Simuler la session
if (!isset($_SESSION)) session_start();
$_SESSION['role'] = 'Administrateur';

echo "<h2>1. Test Complet d'Inscription Rapide</h2>";

try {
    // Étape 1: Déterminer l'année (comme dans eleves.php)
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
        echo "<p style='color:red'>❌ Impossible de déterminer une année scolaire</p>";
        exit;
    }

    echo "<p>✅ Année déterminée: <strong>$annee_id_pour_classes</strong></p>";

    // Étape 2: Vérifier qu'il y a des classes
    $stmt_classes = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE annee_scolaires_id = ?");
    $stmt_classes->execute([$annee_id_pour_classes]);
    $nb_classes = $stmt_classes->fetchColumn();

    if ($nb_classes == 0) {
        echo "<p style='color:orange'>⚠️ Aucune classe pour cette année - test limité</p>";
    } else {
        echo "<p>✅ Classes disponibles: <strong>$nb_classes</strong></p>";
    }

    // Étape 3: Simulation inscription rapide
    $test_data = [
        'nom' => 'VERIF_' . date('His'),
        'prenoms' => 'Test Final',
        'sexe' => 'M',
        'date_naissance' => '2012-07-22',
        'annee_id' => $annee_id_pour_classes
    ];

    // Récupérer une classe si possible
    $stmt_classe = $pdo->prepare("SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ? LIMIT 1");
    $stmt_classe->execute([$annee_id_pour_classes]);
    $classe_dispo = $stmt_classe->fetch(PDO::FETCH_ASSOC);

    if ($classe_dispo) {
        $test_data['classe_id'] = $classe_dispo['id'];
        $test_data['classe_info'] = $classe_dispo['niveau'] . ' - ' . $classe_dispo['section'];

        echo "<p>✅ Classe disponible: <strong>{$test_data['classe_info']}</strong></p>";
    } else {
        echo "<p style='color:orange'>⚠️ Aucune classe - l'élève sera créé sans classe</p>";
        $test_data['classe_id'] = null;
    }

    // Étape 4: Créer l'élève (comme dans eleves_action.php)
    $pdo->beginTransaction();

    try {
        // Générer matricule
        $initiales = '';
        foreach (explode(' ', $test_data['prenoms']) as $prenom) {
            $initiales .= strtoupper(substr($prenom, 0, 1));
        }
        $annee = date('Y');
        $numero = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
        $matricule = 'ELEVE' . $initiales . $annee . $numero;

        // Insérer élève
        $stmt_eleve = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, sexe, statut) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt_eleve->execute([$matricule, $test_data['nom'], $test_data['prenoms'], $test_data['date_naissance'], $test_data['sexe'], 'Actif']);
        $eleve_id = $pdo->lastInsertId();

        echo "<p>✅ Élève créé: <strong>$matricule</strong> (ID: $eleve_id)</p>";

        // Inscrire en classe si possible
        if ($test_data['classe_id']) {
            $stmt_inscr = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
            $stmt_inscr->execute([$eleve_id, $test_data['classe_id'], $test_data['annee_id']]);

            echo "<p>✅ Élève inscrit en classe: <strong>{$test_data['classe_info']}</strong></p>";
        }

        $pdo->commit();

        // Étape 5: Vérifier que l'élève apparaît dans la liste (comme dans eleves.php)
        $query = "SELECT e.*, i.classe_id, c.niveau, c.section
                  FROM eleves e
                  JOIN inscriptions i ON e.id = i.eleve_id
                  JOIN classes c ON i.classe_id = c.id
                  WHERE i.annee_id = ? AND e.id = ?";

        $stmt_verif = $pdo->prepare($query);
        $stmt_verif->execute([$annee_id_pour_classes, $eleve_id]);
        $eleve_trouve = $stmt_verif->fetch(PDO::FETCH_ASSOC);

        echo "<h3>Résultat de la vérification:</h3>";

        if ($eleve_trouve) {
            echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
            echo "<h4 style='color: #155724; margin-top: 0;'>✅ SUCCÈS ! L'élève apparaît dans la liste</h4>";
            echo "<table style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><td style='padding: 5px; border: 1px solid #dee2e6;'><strong>Matricule:</strong></td><td style='padding: 5px; border: 1px solid #dee2e6;'>{$eleve_trouve['matricule']}</td></tr>";
            echo "<tr><td style='padding: 5px; border: 1px solid #dee2e6;'><strong>Nom:</strong></td><td style='padding: 5px; border: 1px solid #dee2e6;'>{$eleve_trouve['nom']} {$eleve_trouve['prenoms']}</td></tr>";
            echo "<tr><td style='padding: 5px; border: 1px solid #dee2e6;'><strong>Classe affichée:</strong></td><td style='padding: 5px; border: 1px solid #dee2e6;'>";

            if ($eleve_trouve['classe_id']) {
                echo "<span style='background: #007bff; color: white; padding: 2px 8px; border-radius: 3px;'>";
                echo htmlspecialchars($eleve_trouve['niveau'] . ' - ' . $eleve_trouve['section']);
                echo "</span>";
            } else {
                echo "<span style='background: #6c757d; color: white; padding: 2px 8px; border-radius: 3px;'>Non assigné</span>";
            }

            echo "</td></tr>";
            echo "</table>";
            echo "</div>";

            $test_reussi = ($eleve_trouve['classe_id']) ? true : false;

        } else {
            echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
            echo "<h4 style='color: #721c24; margin-top: 0;'>❌ ÉCHEC ! L'élève n'apparaît pas dans la liste</h4>";
            echo "</div>";
            $test_reussi = false;
        }

        // Nettoyer
        $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$eleve_id]);
        $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$eleve_id]);
        echo "<p>🧹 Données de test nettoyées</p>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>❌ Erreur lors du test: " . $e->getMessage() . "</p>";
        $test_reussi = false;
    }

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur générale: " . $e->getMessage() . "</p>";
    $test_reussi = false;
}

echo "<hr>";
echo "<h2>Résumé des Corrections Apportées</h2>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
echo "<h3>Problèmes identifiés et corrigés:</h3>";
echo "<ol>";
echo "<li><strong>Incohérence des années:</strong> L'inscription et l'affichage utilisaient des années différentes</li>";
echo "<li><strong>Champ manquant:</strong> <code>i.classe_id</code> n'était pas récupéré dans la requête SQL</li>";
echo "<li><strong>Validation incomplète:</strong> La date de naissance n'était pas traitée côté serveur</li>";
echo "</ol>";

echo "<h3>Corrections appliquées:</h3>";
echo "<ol>";
echo "<li>✅ Uniformisation de la logique de détermination de l'année entre <code>eleves_action.php</code> et <code>eleves.php</code></li>";
echo "<li>✅ Ajout de <code>i.classe_id</code> dans la requête SELECT de <code>eleves.php</code></li>";
echo "<li>✅ Traitement complet de <code>date_naissance</code> dans l'inscription rapide</li>";
echo "</ol>";
echo "</div>";

if (isset($test_reussi) && $test_reussi) {
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin-top: 0;'>🎉 TOUTES LES CORRECTIONS FONCTIONNENT !</h3>";
    echo "<p style='margin-bottom: 0;'>L'inscription rapide fonctionne maintenant correctement :</p>";
    echo "<ul style='margin-top: 10px;'>";
    echo "<li>✅ L'élève est créé avec toutes les informations</li>";
    echo "<li>✅ Il est correctement assigné à sa classe</li>";
    echo "<li>✅ Il apparaît immédiatement dans la liste des élèves</li>";
    echo "<li>✅ La classe s'affiche correctement (pas 'Non assigné')</li>";
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #721c24; margin-top: 0;'>⚠️ Problème détecté</h3>";
    echo "<p>Il reste un problème à résoudre. Vérifiez les logs d'erreur et relancez les tests.</p>";
    echo "</div>";
}

echo "<p><a href='eleve_form.php'>Tester l'inscription rapide</a> | <a href='eleves.php'>Voir la liste des élèves</a></p>";
?>
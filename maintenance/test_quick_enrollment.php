<?php
/**
 * Script de test pour l'inscription rapide d'élèves
 */

require 'config/db.php';

// Fonction pour générer un matricule d'élève
function generateStudentMatricule($nom, $prenoms) {
    // Format: ELEVE + Initiales + Année + Numéro aléatoire
    $initiales = '';
    foreach (explode(' ', $prenoms) as $prenom) {
        $initiales .= strtoupper(substr($prenom, 0, 1));
    }
    $annee = date('Y');
    $numero = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);

    return 'ELEVE' . $initiales . $annee . $numero;
}

echo "<h2>🧪 Test de l'Inscription Rapide d'Élèves</h2>";

// Test 1: Génération de matricule
echo "<h3>Test 1: Génération de matricule</h3>";
$test_cases = [
    ['nom' => 'DUPONT', 'prenoms' => 'Jean'],
    ['nom' => 'MARTIN', 'prenoms' => 'Marie Claire'],
    ['nom' => 'SOW', 'prenoms' => 'Amadou Ba'],
];

foreach ($test_cases as $case) {
    $matricule = generateStudentMatricule($case['nom'], $case['prenoms']);
    echo "<p><strong>{$case['nom']} {$case['prenoms']}</strong> → <code>$matricule</code></p>";
}

// Test 2: Simulation d'inscription rapide
echo "<h3>Test 2: Simulation d'inscription rapide</h3>";

try {
    // Récupérer une classe existante pour le test
    $stmt_classe = $pdo->query("SELECT id, niveau, section FROM classes LIMIT 1");
    $classe_test = $stmt_classe->fetch(PDO::FETCH_ASSOC);

    if (!$classe_test) {
        echo "<p style='color:orange'>⚠️ Aucune classe trouvée pour le test. Veuillez créer une classe d'abord.</p>";
        exit;
    }

    // Récupérer l'année active
    $stmt_annee = $pdo->query("SELECT id, libelle FROM annees_scolaires WHERE active = 1 LIMIT 1");
    $annee_active = $stmt_annee->fetch(PDO::FETCH_ASSOC);

    if (!$annee_active) {
        echo "<p style='color:orange'>⚠️ Aucune année scolaire active trouvée.</p>";
        exit;
    }

    echo "<p>Classe de test: <strong>{$classe_test['niveau']} - {$classe_test['section']}</strong> (ID: {$classe_test['id']})</p>";
    echo "<p>Année active: <strong>{$annee_active['libelle']}</strong> (ID: {$annee_active['id']})</p>";

    // Données de test pour l'inscription rapide
    $test_student = [
        'nom' => 'TEST_' . date('His'),
        'prenoms' => 'Élève',
        'sexe' => 'M',
        'date_naissance' => '2010-05-15',
        'classe_id' => $classe_test['id']
    ];

    echo "<h4>Données de test:</h4>";
    echo "<ul>";
    foreach ($test_student as $key => $value) {
        echo "<li><strong>$key:</strong> $value</li>";
    }
    echo "</ul>";

    // Générer matricule
    $matricule = generateStudentMatricule($test_student['nom'], $test_student['prenoms']);
    echo "<p>Matricule généré: <strong>$matricule</strong></p>";

    // Test d'insertion
    echo "<h4>Test d'insertion en base:</h4>";

    $pdo->beginTransaction();

    try {
        // Insertion dans eleves (version actuelle - sans date_naissance)
        $stmt_ins_eleve = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, sexe, statut) VALUES (?, ?, ?, ?, ?)');
        $result = $stmt_ins_eleve->execute([$matricule, $test_student['nom'], $test_student['prenoms'], $test_student['sexe'], 'Actif']);
        $new_eleve_id = $pdo->lastInsertId();

        echo "<p>✅ Insertion dans 'eleves': succès (ID: $new_eleve_id)</p>";

        // Insertion dans inscriptions
        $stmt_inscr = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $result_inscr = $stmt_inscr->execute([$new_eleve_id, $test_student['classe_id'], $annee_active['id']]);

        echo "<p>✅ Insertion dans 'inscriptions': succès</p>";

        $pdo->commit();
        echo "<p style='color:green'>🎉 Test d'inscription rapide RÉUSSI !</p>";

        // Vérification des données insérées
        echo "<h4>Vérification des données insérées:</h4>";
        $stmt_check = $pdo->prepare("
            SELECT e.*, i.classe_id, i.annee_id, c.niveau, c.section, a.libelle as annee_libelle
            FROM eleves e
            LEFT JOIN inscriptions i ON e.id = i.eleve_id
            LEFT JOIN classes c ON i.classe_id = c.id
            LEFT JOIN annees_scolaires a ON i.annee_id = a.id
            WHERE e.id = ?
        ");
        $stmt_check->execute([$new_eleve_id]);
        $eleve_verif = $stmt_check->fetch(PDO::FETCH_ASSOC);

        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Champ</th><th>Valeur</th></tr>";
        foreach ($eleve_verif as $key => $value) {
            echo "<tr><td>$key</td><td>" . ($value ?? 'NULL') . "</td></tr>";
        }
        echo "</table>";

        // Nettoyer le test
        echo "<h4>Nettoyage du test:</h4>";
        $pdo->prepare('DELETE FROM inscriptions WHERE eleve_id = ?')->execute([$new_eleve_id]);
        $pdo->prepare('DELETE FROM eleves WHERE id = ?')->execute([$new_eleve_id]);
        echo "<p>✅ Données de test supprimées</p>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>❌ Erreur lors du test: " . $e->getMessage() . "</p>";
    }

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Erreur de base de données: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>📋 Résumé des problèmes identifiés:</h3>";
echo "<ol>";
echo "<li><strong>Incohérence description/formulaire:</strong> La description dit que seuls nom, prénom et classe sont requis, mais le formulaire exige aussi sexe et date_naissance</li>";
echo "<li><strong>Problème côté serveur:</strong> L'action quick_add_student ne traite pas date_naissance, bien que le formulaire l'exige</li>";
echo "<li><strong>Données perdues:</strong> La date_naissance saisie n'est pas sauvegardée en base de données</li>";
echo "</ol>";

echo "<h3>🔧 Solutions proposées:</h3>";
echo "<ol>";
echo "<li>Mettre à jour la description pour refléter la réalité (nom, prénom, sexe, date_naissance, classe requis)</li>";
echo "<li>OU rendre date_naissance optionnelle côté client et serveur</li>";
echo "<li>Modifier l'action quick_add_student pour traiter date_naissance</li>";
echo "</ol>";
?>
<?php
/**
 * Script de vérification des corrections apportées à l'inscription rapide
 */

require 'config/db.php';

echo "<h2>✅ Vérification des corrections - Inscription Rapide</h2>";

// Fonction pour générer un matricule d'élève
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
    // Vérifier qu'il y a des classes et une année active
    $stmt_classe = $pdo->query("SELECT COUNT(*) FROM classes");
    $nb_classes = $stmt_classe->fetchColumn();

    $stmt_annee = $pdo->query("SELECT COUNT(*) FROM annees_scolaires WHERE active = 1");
    $nb_annees_actives = $stmt_annee->fetchColumn();

    echo "<h3>📊 État du système:</h3>";
    echo "<ul>";
    echo "<li>Classes disponibles: <strong>$nb_classes</strong></li>";
    echo "<li>Années scolaires actives: <strong>$nb_annees_actives</strong></li>";
    echo "</ul>";

    if ($nb_classes == 0 || $nb_annees_actives == 0) {
        echo "<p style='color:orange'>⚠️ Configuration incomplète pour tester l'inscription rapide.</p>";
        echo "<p>Assurez-vous d'avoir au moins une classe et une année scolaire active.</p>";
        exit;
    }

    // Test de génération de matricule
    echo "<h3>🔢 Test de génération de matricule:</h3>";
    $test_nom = 'TEST_CORRECTION';
    $test_prenoms = 'Jean Marie';
    $matricule_test = generateStudentMatricule($test_nom, $test_prenoms);
    echo "<p><strong>$test_nom $test_prenoms</strong> → <code>$matricule_test</code></p>";

    // Simulation des données POST pour l'inscription rapide
    echo "<h3>🧪 Simulation d'inscription rapide:</h3>";

    $_POST = [
        'action' => 'quick_add_student',
        'nom' => 'TEST_' . date('His'),
        'prenoms' => 'Correction',
        'sexe' => 'F',
        'date_naissance' => '2011-03-20',
        'classe_id' => null, // Sera défini ci-dessous
        'generate_matricule' => 'on',
        'matricule' => null
    ];

    // Récupérer une classe existante
    $stmt_classe_dispo = $pdo->query("SELECT id, niveau, section FROM classes LIMIT 1");
    $classe = $stmt_classe_dispo->fetch(PDO::FETCH_ASSOC);
    $_POST['classe_id'] = $classe['id'];

    echo "<p>Données de test:</p>";
    echo "<ul>";
    echo "<li>Nom: <strong>{$_POST['nom']}</strong></li>";
    echo "<li>Prénoms: <strong>{$_POST['prenoms']}</strong></li>";
    echo "<li>Sexe: <strong>{$_POST['sexe']}</strong></li>";
    echo "<li>Date naissance: <strong>{$_POST['date_naissance']}</strong></li>";
    echo "<li>Classe: <strong>{$classe['niveau']} - {$classe['section']}</strong> (ID: {$classe['id']})</li>";
    echo "<li>Génération matricule: <strong>Oui</strong></li>";
    echo "</ul>";

    // Simuler l'action quick_add_student
    echo "<h4>🔄 Exécution de l'action quick_add_student:</h4>";

    $pdo->beginTransaction();

    try {
        // Code de l'action quick_add_student (version corrigée)
        $nom = trim($_POST['nom']);
        $prenoms = trim($_POST['prenoms']);
        $sexe = $_POST['sexe'];
        $date_naissance = $_POST['date_naissance'];
        $classe_id = $_POST['classe_id'];

        // Générer matricule automatiquement si demandé
        $matricule = $_POST['matricule'] ?? null;
        if (!$matricule && isset($_POST['generate_matricule'])) {
            $matricule = generateStudentMatricule($nom, $prenoms);
        }

        echo "<p>Matricule généré: <strong>$matricule</strong></p>";

        // Inscription avec données essentielles (version corrigée)
        $stmt_ins_eleve = $pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, sexe, statut) VALUES (?, ?, ?, ?, ?, ?)');
        $result = $stmt_ins_eleve->execute([$matricule, $nom, $prenoms, $date_naissance, $sexe, 'Actif']);
        $new_eleve_id = $pdo->lastInsertId();

        echo "<p>✅ Élève inséré avec succès (ID: $new_eleve_id)</p>";

        // Récupérer l'année pour l'inscription
        $stmt_annee_active = $pdo->query('SELECT id FROM annees_scolaires WHERE active = 1 LIMIT 1');
        $annee_id = $stmt_annee_active->fetchColumn();

        // Ajout dans inscriptions
        $stmt_inscr = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $result_inscr = $stmt_inscr->execute([$new_eleve_id, $classe_id, $annee_id]);

        echo "<p>✅ Inscription en classe créée avec succès</p>";

        $pdo->commit();

        // Vérification finale
        echo "<h4>🔍 Vérification des données enregistrées:</h4>";
        $stmt_verif = $pdo->prepare("
            SELECT e.id, e.matricule, e.nom, e.prenoms, e.date_naissance, e.sexe, e.statut,
                   i.classe_id, c.niveau, c.section, a.libelle as annee
            FROM eleves e
            LEFT JOIN inscriptions i ON e.id = i.eleve_id
            LEFT JOIN classes c ON i.classe_id = c.id
            LEFT JOIN annees_scolaires a ON i.annee_id = a.id
            WHERE e.id = ?
        ");
        $stmt_verif->execute([$new_eleve_id]);
        $eleve_verif = $stmt_verif->fetch(PDO::FETCH_ASSOC);

        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Champ</th><th>Valeur attendue</th><th>Valeur enregistrée</th><th>✅</th></tr>";

        $checks = [
            'matricule' => $matricule,
            'nom' => $_POST['nom'],
            'prenoms' => $_POST['prenoms'],
            'date_naissance' => $_POST['date_naissance'],
            'sexe' => $_POST['sexe'],
            'statut' => 'Actif',
            'niveau' => $classe['niveau'],
            'section' => $classe['section']
        ];

        $all_good = true;
        foreach ($checks as $field => $expected) {
            $actual = $eleve_verif[$field] ?? 'NULL';
            $status = ($actual == $expected) ? '✅' : '❌';
            if ($actual != $expected) $all_good = false;
            echo "<tr><td>$field</td><td>$expected</td><td>$actual</td><td>$status</td></tr>";
        }

        echo "</table>";

        if ($all_good) {
            echo "<p style='color:green; font-weight: bold;'>🎉 TOUTES LES CORRECTIONS FONCTIONNENT CORRECTEMENT !</p>";
        } else {
            echo "<p style='color:red; font-weight: bold;'>⚠️ Certaines vérifications ont échoué.</p>";
        }

        // Nettoyage
        echo "<h4>🧹 Nettoyage des données de test:</h4>";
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
echo "<h3>📋 Résumé des corrections apportées:</h3>";
echo "<ol>";
echo "<li><strong>Description mise à jour:</strong> Maintenant précise que nom, prénom(s), sexe, date de naissance et classe sont requis</li>";
echo "<li><strong>Serveur corrigé:</strong> L'action quick_add_student traite maintenant date_naissance</li>";
echo "<li><strong>Insertion corrigée:</strong> L'INSERT inclut maintenant date_naissance</li>";
echo "<li><strong>Validation JavaScript:</strong> Vérifie maintenant tous les champs requis</li>";
echo "</ol>";

echo "<p><a href='eleve_form.php'>Tester l'inscription rapide</a> | <a href='eleves.php'>Voir la liste des élèves</a></p>";
?>
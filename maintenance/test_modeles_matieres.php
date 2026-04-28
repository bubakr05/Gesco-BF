<?php
/**
 * Script de test pour vérifier la fonctionnalité de gestion des modèles de matières
 * À exécuter manuellement pour valider le fonctionnement
 */

require 'config/db.php';

echo "<h2>Test des Modèles de Matières</h2>";

// 1. Test de chargement des modèles
echo "<h3>1. Test de chargement des modèles</h3>";
try {
    $stmt = $pdo->query('SELECT niveau, modeles_data, actif FROM matieres_modeles ORDER BY niveau');
    $modeles_db = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<p>Modèles trouvés en base : " . count($modeles_db) . "</p>";

    if (!empty($modeles_db)) {
        echo "<ul>";
        foreach ($modeles_db as $modele) {
            $matieres = json_decode($modele['modeles_data'], true);
            echo "<li><strong>{$modele['niveau']}</strong> : " . count($matieres) . " matières (" . ($modele['actif'] ? 'actif' : 'inactif') . ")</li>";
        }
        echo "</ul>";
    }

    echo "<p style='color:green'>✅ Test de chargement réussi</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur chargement : " . $e->getMessage() . "</p>";
}

// 2. Test de sauvegarde d'un modèle
echo "<h3>2. Test de sauvegarde d'un modèle</h3>";
try {
    // Créer un modèle test pour CP1
    $modele_test = [
        ['libelle' => 'Test Mathématiques', 'sur_combien' => 20],
        ['libelle' => 'Test Français', 'sur_combien' => 20],
        ['libelle' => 'Test Calcul', 'sur_combien' => 10]
    ];

    $modele_json = json_encode($modele_test);

    // Supprimer l'ancien si existe
    $pdo->prepare('DELETE FROM matieres_modeles WHERE niveau = ?')->execute(['CP1']);

    // Insérer le nouveau
    $stmt = $pdo->prepare('INSERT INTO matieres_modeles (niveau, modeles_data, actif, date_creation, date_modification) VALUES (?, ?, 1, NOW(), NOW())');
    $stmt->execute(['CP1', $modele_json]);

    echo "<p style='color:green'>✅ Modèle test sauvegardé pour CP1</p>";

    // Vérifier qu'il est bien sauvegardé
    $stmt_check = $pdo->prepare('SELECT modeles_data FROM matieres_modeles WHERE niveau = ?');
    $stmt_check->execute(['CP1']);
    $saved = $stmt_check->fetchColumn();

    if ($saved) {
        $decoded = json_decode($saved, true);
        if (count($decoded) === 3) {
            echo "<p style='color:green'>✅ Modèle correctement récupéré : " . count($decoded) . " matières</p>";
        } else {
            echo "<p style='color:red'>❌ Nombre de matières incorrect</p>";
        }
    }

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur sauvegarde : " . $e->getMessage() . "</p>";
}

// 3. Test de la fonction chargerModelesPersonnalises
echo "<h3>3. Test de la fonction chargerModelesPersonnalises</h3>";

function chargerModelesPersonnalises($pdo) {
    try {
        $stmt = $pdo->query('SELECT niveau, modeles_data FROM matieres_modeles WHERE actif = 1');
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($result)) {
            return null;
        }

        $modeles = [];
        foreach ($result as $row) {
            $modeles[$row['niveau']] = json_decode($row['modeles_data'], true);
        }

        return $modeles;
    } catch (Exception $e) {
        return null;
    }
}

try {
    $modeles_charges = chargerModelesPersonnalises($pdo);

    if ($modeles_charges && isset($modeles_charges['CP1'])) {
        echo "<p style='color:green'>✅ Fonction chargerModelesPersonnalises fonctionne : CP1 a " . count($modeles_charges['CP1']) . " matières</p>";
    } else {
        echo "<p style='color:orange'>⚠️ Aucun modèle personnalisé trouvé ou fonction retourne null</p>";
    }

} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur fonction : " . $e->getMessage() . "</p>";
}

// 4. Test de suppression du modèle test
echo "<h3>4. Nettoyage du test</h3>";
try {
    $pdo->prepare('DELETE FROM matieres_modeles WHERE niveau = ?')->execute(['CP1']);
    echo "<p style='color:green'>✅ Modèle test supprimé</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Erreur nettoyage : " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Résumé du test</h3>";
echo "<p><a href='matieres.php'>Retour à la gestion des matières</a></p>";
echo "<p><a href='matieres.php?mode=models'>Aller à la gestion des modèles</a></p>";
?>
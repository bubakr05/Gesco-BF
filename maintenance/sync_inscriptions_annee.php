<?php
require 'config/db.php';

echo "<h2>Synchronisation des Inscriptions pour l'Année Source</h2>";

// Demander l'ID de l'année source
$annee_source_id = $_GET['annee_id'] ?? null;

if (!$annee_source_id) {
    echo "<p>Veuillez spécifier l'année source dans l'URL : <code>?annee_id=X</code></p>";
    
    // Afficher les années disponibles
    $annees = $pdo->query('SELECT id, libelle FROM annees_scolaires ORDER BY id DESC')->fetchAll();
    echo "<h3>Années disponibles :</h3><ul>";
    foreach ($annees as $a) {
        echo "<li><a href='?annee_id={$a['id']}'>[{$a['id']}] {$a['libelle']}</a></li>";
    }
    echo "</ul>";
    exit;
}

// Récupérer les infos de l'année
$stmt_annee = $pdo->prepare('SELECT libelle FROM annees_scolaires WHERE id = ?');
$stmt_annee->execute([$annee_source_id]);
$annee_info = $stmt_annee->fetch();

if (!$annee_info) {
    echo "<p style='color:red;'>Année introuvable !</p>";
    exit;
}

echo "<p>Année sélectionnée : <strong>{$annee_info['libelle']}</strong> (ID: $annee_source_id)</p>";

$pdo->beginTransaction();

try {
    // Récupérer tous les élèves actifs avec une classe
    $stmt_eleves = $pdo->query("SELECT id, nom, prenoms, classe_id FROM eleves WHERE classe_id IS NOT NULL AND statut IN ('Actif', 'Redoublant', 'Diplômé')");
    $eleves = $stmt_eleves->fetchAll();
    
    $added = 0;
    $already_exists = 0;
    
    foreach ($eleves as $e) {
        // Vérifier si l'inscription existe déjà
        $stmt_check = $pdo->prepare('SELECT id FROM inscriptions WHERE eleve_id = ? AND annee_id = ?');
        $stmt_check->execute([$e['id'], $annee_source_id]);
        
        if ($stmt_check->fetch()) {
            $already_exists++;
        } else {
            // Créer l'inscription
            $stmt_ins = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
            $stmt_ins->execute([$e['id'], $e['classe_id'], $annee_source_id]);
            $added++;
            echo "<p style='color:green;'>✓ Inscription créée pour : {$e['nom']} {$e['prenoms']} (Classe ID: {$e['classe_id']})</p>";
        }
    }
    
    $pdo->commit();
    
    echo "<hr>";
    echo "<h3>Résumé :</h3>";
    echo "<p>✅ <strong>$added</strong> inscriptions créées</p>";
    echo "<p>ℹ️ <strong>$already_exists</strong> inscriptions déjà existantes</p>";
    echo "<p><a href='promotion.php'>Retour au Passage d'Année</a></p>";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<p style='color:red;'>Erreur : " . $e->getMessage() . "</p>";
}
?>

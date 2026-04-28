<?php
require 'config/db.php';

echo "<h2>DIAGNOSTIC : CORRESPONDANCE MATIÈRES ↔ NOTES</h2>";

// Récupérer les matières de CM1
$stmt_mat = $pdo->query("SELECT id, libelle, niveau FROM matieres WHERE niveau = 'CM1' ORDER BY id");
$matieres_cm1 = $stmt_mat->fetchAll();

echo "<h3>Matières définies pour CM1 dans la table 'matieres' :</h3>";
echo "<table border='1'><tr><th>ID</th><th>Libellé</th></tr>";
$ids_matieres_cm1 = [];
foreach ($matieres_cm1 as $m) {
    echo "<tr><td>{$m['id']}</td><td>{$m['libelle']}</td></tr>";
    $ids_matieres_cm1[] = $m['id'];
}
echo "</table>";

// Récupérer les IDs de matières utilisés dans les notes pour l'année 1
$stmt_notes = $pdo->query("
    SELECT DISTINCT n.matiere_id, m.libelle, m.niveau
    FROM notes n
    LEFT JOIN matieres m ON n.matiere_id = m.id
    WHERE n.annee_scolaires_id = 1
    ORDER BY n.matiere_id
");
$matieres_dans_notes = $stmt_notes->fetchAll();

echo "<h3>IDs de matières utilisés dans les notes (année 2025-2026) :</h3>";
echo "<table border='1'><tr><th>ID Matière</th><th>Libellé</th><th>Niveau</th><th>Statut</th></tr>";
foreach ($matieres_dans_notes as $mn) {
    $in_cm1 = in_array($mn['matiere_id'], $ids_matieres_cm1);
    $status = $in_cm1 ? "<span style='color:green;'>✅ OK</span>" : "<span style='color:red;'>❌ PROBLÈME</span>";
    $niveau = $mn['niveau'] ?: "<span style='color:red;'>NULL</span>";
    $libelle = $mn['libelle'] ?: "<span style='color:red;'>Matière supprimée</span>";
    
    echo "<tr>";
    echo "<td>{$mn['matiere_id']}</td>";
    echo "<td>$libelle</td>";
    echo "<td>$niveau</td>";
    echo "<td>$status</td>";
    echo "</tr>";
}
echo "</table>";

// Identifier les problèmes
echo "<h3>Analyse :</h3>";
$ids_notes = array_column($matieres_dans_notes, 'matiere_id');
$ids_manquants = array_diff($ids_notes, $ids_matieres_cm1);
$ids_inutilises = array_diff($ids_matieres_cm1, $ids_notes);

if (!empty($ids_manquants)) {
    echo "<p style='color:red;'><strong>❌ PROBLÈME IDENTIFIÉ !</strong></p>";
    echo "<p>Les notes utilisent des IDs de matières qui ne correspondent PAS aux matières CM1 actuelles :</p>";
    echo "<ul>";
    foreach ($ids_manquants as $id) {
        echo "<li>ID $id</li>";
    }
    echo "</ul>";
    echo "<p><strong>Solution :</strong> Les matières ont probablement été supprimées et recréées. Il faut soit :</p>";
    echo "<ol>";
    echo "<li>Supprimer les anciennes matières CM1 et recréer celles qui correspondent aux IDs des notes</li>";
    echo "<li>OU mettre à jour les notes pour utiliser les nouveaux IDs de matières</li>";
    echo "</ol>";
} else {
    echo "<p style='color:green;'>✅ Tous les IDs correspondent !</p>";
}

if (!empty($ids_inutilises)) {
    echo "<p style='color:orange;'>⚠️ Ces matières CM1 existent mais n'ont aucune note :</p>";
    echo "<ul>";
    foreach ($ids_inutilises as $id) {
        $mat = array_filter($matieres_cm1, fn($m) => $m['id'] == $id);
        $mat = reset($mat);
        echo "<li>ID $id : {$mat['libelle']}</li>";
    }
    echo "</ul>";
}
?>

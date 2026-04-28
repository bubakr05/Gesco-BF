<?php
require 'config/db.php';

echo "<h2>CORRECTION DES IDs DE MATIÈRES DANS LES NOTES</h2>";

// Mapping : CM2 ID -> CM1 ID (basé sur le libellé)
$mapping = [
    // On va créer le mapping automatiquement en comparant les libellés
];

// Récupérer les matières CM2 utilisées dans les notes
$stmt_cm2 = $pdo->query("SELECT id, libelle FROM matieres WHERE niveau = 'CM2' AND id BETWEEN 2 AND 12 ORDER BY id");
$matieres_cm2 = $stmt_cm2->fetchAll();

// Récupérer les matières CM1
$stmt_cm1 = $pdo->query("SELECT id, libelle FROM matieres WHERE niveau = 'CM1' ORDER BY id");
$matieres_cm1 = $stmt_cm1->fetchAll();

// Créer le mapping automatique basé sur les libellés
foreach ($matieres_cm2 as $m2) {
    foreach ($matieres_cm1 as $m1) {
        if (strtolower(trim($m2['libelle'])) == strtolower(trim($m1['libelle']))) {
            $mapping[$m2['id']] = $m1['id'];
            break;
        }
    }
}

echo "<h3>Mapping détecté :</h3>";
echo "<table border='1'><tr><th>ID CM2 (ancien)</th><th>Libellé</th><th>ID CM1 (nouveau)</th></tr>";
foreach ($mapping as $old_id => $new_id) {
    $old_mat = array_filter($matieres_cm2, fn($m) => $m['id'] == $old_id);
    $old_mat = reset($old_mat);
    echo "<tr><td>$old_id</td><td>{$old_mat['libelle']}</td><td>$new_id</td></tr>";
}
echo "</table>";

if (empty($mapping)) {
    echo "<p style='color:red;'>❌ Aucun mapping trouvé ! Les libellés ne correspondent pas.</p>";
    exit;
}

// Demander confirmation
if (!isset($_GET['confirm'])) {
    echo "<h3>⚠️ Attention !</h3>";
    echo "<p>Ce script va mettre à jour les notes pour remplacer les IDs de matières CM2 par les IDs CM1 correspondants.</p>";
    echo "<p><strong>Nombre de notes à mettre à jour :</strong></p>";
    
    $total = 0;
    foreach ($mapping as $old_id => $new_id) {
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE matiere_id = ? AND annee_scolaires_id = 1");
        $stmt_count->execute([$old_id]);
        $count = $stmt_count->fetchColumn();
        $total += $count;
        echo "<p>Matière ID $old_id → $new_id : <strong>$count notes</strong></p>";
    }
    
    echo "<p><strong>Total : $total notes</strong></p>";
    echo "<p><a href='?confirm=1' style='background:green; color:white; padding:10px 20px; text-decoration:none; border-radius:5px;'>✅ CONFIRMER LA CORRECTION</a></p>";
    exit;
}

// Appliquer la correction
echo "<h3>Application de la correction...</h3>";
$pdo->beginTransaction();

try {
    $total_updated = 0;
    foreach ($mapping as $old_id => $new_id) {
        $stmt_update = $pdo->prepare("UPDATE notes SET matiere_id = ? WHERE matiere_id = ? AND annee_scolaires_id = 1");
        $stmt_update->execute([$new_id, $old_id]);
        $count = $stmt_update->rowCount();
        $total_updated += $count;
        echo "<p style='color:green;'>✅ Matière ID $old_id → $new_id : $count notes mises à jour</p>";
    }
    
    $pdo->commit();
    echo "<h3 style='color:green;'>✅ CORRECTION TERMINÉE !</h3>";
    echo "<p><strong>$total_updated notes ont été mises à jour.</strong></p>";
    echo "<p>Vous pouvez maintenant relancer le passage d'année : <a href='promotion.php'>Passage d'Année</a></p>";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<p style='color:red;'>❌ Erreur : {$e->getMessage()}</p>";
}
?>

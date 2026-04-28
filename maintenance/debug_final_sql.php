<?php
require 'config/db.php';

echo "<h2>DEBUG FINAL : POURQUOI LES NOTES NE SONT PAS TROUVÉES ?</h2>";

// Prendre un élève spécifique
$eleve_id = 1; // ID du premier élève
$classe_id = 1; // ID de la classe CM1
$annee_id = 1; // ID de l'année 2025-2026

echo "<h3>Test avec :</h3>";
echo "<p>Élève ID : $eleve_id</p>";
echo "<p>Classe ID : $classe_id</p>";
echo "<p>Année ID : $annee_id</p>";

// Récupérer le niveau
$stmt_niv = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
$stmt_niv->execute([$classe_id]);
$niveau = $stmt_niv->fetchColumn();
echo "<p>Niveau trouvé : <strong>$niveau</strong></p>";

// Récupérer les matières
$stmt_mat = $pdo->prepare('SELECT id, libelle, sur_combien FROM matieres WHERE niveau = ?');
$stmt_mat->execute([$niveau]);
$matieres = $stmt_mat->fetchAll();

echo "<h3>Matières trouvées pour $niveau : " . count($matieres) . "</h3>";
echo "<table border='1'><tr><th>ID</th><th>Libellé</th><th>Sur combien</th></tr>";
foreach ($matieres as $m) {
    echo "<tr><td>{$m['id']}</td><td>{$m['libelle']}</td><td>{$m['sur_combien']}</td></tr>";
}
echo "</table>";

// Tester la requête pour le trimestre 1
echo "<h3>Test de la requête pour Trimestre 1 :</h3>";
echo "<table border='1'><tr><th>Matière</th><th>Requête SQL</th><th>Résultat</th></tr>";

foreach ($matieres as $m) {
    $sql = "SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition' LIMIT 1";
    $stmt_n = $pdo->prepare($sql);
    $stmt_n->execute([$eleve_id, $m['id'], 1, $annee_id]);
    $n = $stmt_n->fetch();
    
    $sql_display = "SELECT note FROM notes WHERE eleve_id=$eleve_id AND matiere_id={$m['id']} AND trimestre=1 AND annee_scolaires_id=$annee_id AND type_evaluation='Composition'";
    
    if ($n === false) {
        $result = "<span style='color:red;'>❌ Aucune note trouvée</span>";
    } else {
        $result = "<span style='color:green;'>✅ Note trouvée : {$n['note']}</span>";
    }
    
    echo "<tr>";
    echo "<td>{$m['libelle']}</td>";
    echo "<td style='font-size:0.8em;'>$sql_display</td>";
    echo "<td>$result</td>";
    echo "</tr>";
}
echo "</table>";

// Vérifier si les notes existent vraiment
echo "<h3>Vérification : Notes existantes pour cet élève :</h3>";
$stmt_all = $pdo->prepare("SELECT * FROM notes WHERE eleve_id = ? AND annee_scolaires_id = ? LIMIT 10");
$stmt_all->execute([$eleve_id, $annee_id]);
$all_notes = $stmt_all->fetchAll();

if (empty($all_notes)) {
    echo "<p style='color:red;'>❌ AUCUNE NOTE TROUVÉE POUR CET ÉLÈVE DANS CETTE ANNÉE !</p>";
} else {
    echo "<table border='1'><tr><th>Matière ID</th><th>Trimestre</th><th>Type</th><th>Note</th></tr>";
    foreach ($all_notes as $note) {
        echo "<tr><td>{$note['matiere_id']}</td><td>{$note['trimestre']}</td><td>{$note['type_evaluation']}</td><td>{$note['note']}</td></tr>";
    }
    echo "</table>";
}
?>

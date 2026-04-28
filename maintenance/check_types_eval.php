<?php
require 'config/db.php';

echo "<h2>TYPES D'ÉVALUATION DANS LES NOTES</h2>";

$annee_id = $_GET['annee_id'] ?? null;

if (!$annee_id) {
    $stmt_annees = $pdo->query('SELECT id, libelle FROM annees_scolaires ORDER BY id DESC');
    $annees = $stmt_annees->fetchAll();
    echo "<h3>Sélectionnez l'année :</h3><ul>";
    foreach ($annees as $a) {
        echo "<li><a href='?annee_id={$a['id']}'>{$a['libelle']}</a></li>";
    }
    echo "</ul>";
    exit;
}

$stmt_annee = $pdo->prepare('SELECT libelle FROM annees_scolaires WHERE id = ?');
$stmt_annee->execute([$annee_id]);
$annee_info = $stmt_annee->fetch();

echo "<h3>Année : {$annee_info['libelle']}</h3>";

// Compter les notes par type d'évaluation
$stmt = $pdo->prepare("
    SELECT type_evaluation, trimestre, COUNT(*) as nb
    FROM notes
    WHERE annee_scolaires_id = ?
    GROUP BY type_evaluation, trimestre
    ORDER BY trimestre, type_evaluation
");
$stmt->execute([$annee_id]);
$types = $stmt->fetchAll();

echo "<table border='1' style='border-collapse:collapse;'>";
echo "<tr><th>Type d'évaluation</th><th>Trimestre</th><th>Nombre de notes</th></tr>";

if (empty($types)) {
    echo "<tr><td colspan='3' style='color:red;'>❌ AUCUNE NOTE TROUVÉE pour cette année !</td></tr>";
} else {
    foreach ($types as $t) {
        echo "<tr>";
        echo "<td><strong>{$t['type_evaluation']}</strong></td>";
        echo "<td>Trimestre {$t['trimestre']}</td>";
        echo "<td>{$t['nb']} notes</td>";
        echo "</tr>";
    }
}

echo "</table>";

// Exemple de quelques notes
echo "<h3>Exemples de notes (10 premières) :</h3>";
$stmt_ex = $pdo->prepare("
    SELECT e.nom, e.prenoms, m.libelle as matiere, n.note, n.trimestre, n.type_evaluation
    FROM notes n
    JOIN eleves e ON n.eleve_id = e.id
    JOIN matieres m ON n.matiere_id = m.id
    WHERE n.annee_scolaires_id = ?
    LIMIT 10
");
$stmt_ex->execute([$annee_id]);
$exemples = $stmt_ex->fetchAll();

echo "<table border='1'>";
echo "<tr><th>Élève</th><th>Matière</th><th>Note</th><th>Trimestre</th><th>Type</th></tr>";
foreach ($exemples as $ex) {
    echo "<tr>";
    echo "<td>{$ex['nom']} {$ex['prenoms']}</td>";
    echo "<td>{$ex['matiere']}</td>";
    echo "<td>{$ex['note']}</td>";
    echo "<td>T{$ex['trimestre']}</td>";
    echo "<td><strong>{$ex['type_evaluation']}</strong></td>";
    echo "</tr>";
}
echo "</table>";
?>

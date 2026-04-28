<?php
require 'config/db.php';

echo "<h2>DEBUG ULTRA-DÉTAILLÉ</h2>";

// Prendre le premier élève de CM1
$stmt_eleve = $pdo->query("
    SELECT e.*, i.classe_id, c.niveau 
    FROM eleves e 
    JOIN inscriptions i ON e.id = i.eleve_id 
    JOIN classes c ON i.classe_id = c.id
    WHERE c.niveau = 'CM1' AND i.annee_id = 1
    LIMIT 1
");
$eleve = $stmt_eleve->fetch();

if (!$eleve) {
    echo "<p style='color:red;'>Aucun élève de CM1 trouvé !</p>";
    exit;
}

echo "<h3>Élève testé : {$eleve['nom']} {$eleve['prenoms']}</h3>";
echo "<p>ID Élève : {$eleve['id']}</p>";
echo "<p>Classe ID : {$eleve['classe_id']}</p>";
echo "<p>Niveau : {$eleve['niveau']}</p>";

// Récupérer les matières
$stmt_mat = $pdo->prepare('SELECT id, libelle, sur_combien FROM matieres WHERE niveau = ?');
$stmt_mat->execute([$eleve['niveau']]);
$matieres = $stmt_mat->fetchAll();

echo "<h3>Matières trouvées pour CM1 : " . count($matieres) . "</h3>";
echo "<ul>";
foreach ($matieres as $m) {
    echo "<li>ID {$m['id']} : {$m['libelle']} (/{$m['sur_combien']})</li>";
}
echo "</ul>";

// Tester la requête pour chaque trimestre et chaque matière
echo "<h3>Recherche des notes :</h3>";
echo "<table border='1' style='border-collapse:collapse;'>";
echo "<tr><th>Trimestre</th><th>Matière</th><th>Requête</th><th>Résultat</th></tr>";

for ($t = 1; $t <= 3; $t++) {
    foreach ($matieres as $m) {
        // Tester avec annee_id = 1
        $stmt_n = $pdo->prepare("SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition' LIMIT 1");
        $stmt_n->execute([$eleve['id'], $m['id'], $t, 1]);
        $n = $stmt_n->fetch();
        
        $params = "eleve_id={$eleve['id']}, matiere_id={$m['id']}, trimestre=$t, annee_id=1";
        $result = $n ? "<span style='color:green;'>✅ Note trouvée : {$n['note']}</span>" : "<span style='color:red;'>❌ Aucune note</span>";
        
        echo "<tr>";
        echo "<td>T$t</td>";
        echo "<td>{$m['libelle']}</td>";
        echo "<td style='font-size:0.8em;'>$params</td>";
        echo "<td>$result</td>";
        echo "</tr>";
    }
}
echo "</table>";

// Vérifier si des notes existent pour cet élève
echo "<h3>Toutes les notes de cet élève (tous types) :</h3>";
$stmt_all = $pdo->prepare("SELECT * FROM notes WHERE eleve_id = ?");
$stmt_all->execute([$eleve['id']]);
$all_notes = $stmt_all->fetchAll();

if (empty($all_notes)) {
    echo "<p style='color:red;'>❌ CET ÉLÈVE N'A AUCUNE NOTE DANS LA BASE DE DONNÉES !</p>";
} else {
    echo "<p style='color:green;'>✅ {count($all_notes)} notes trouvées</p>";
    echo "<table border='1'>";
    echo "<tr><th>Matière ID</th><th>Trimestre</th><th>Type</th><th>Note</th><th>Année ID</th></tr>";
    foreach ($all_notes as $note) {
        echo "<tr>";
        echo "<td>{$note['matiere_id']}</td>";
        echo "<td>{$note['trimestre']}</td>";
        echo "<td>{$note['type_evaluation']}</td>";
        echo "<td>{$note['note']}</td>";
        echo "<td>{$note['annee_scolaires_id']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>

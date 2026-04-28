<?php
require 'config/db.php';

echo "<h3>Test de détection d'en-tête pour l'importation</h3>";

// Tester différents cas d'en-tête
$test_rows = [
    // Cas 1: En-tête avec "matricule"
    ['matricule', 'nom', 'prenoms', 'Date naissance (AAAA-MM-JJ)', 'lieu', 'sexe'],
    // Cas 2: En-tête avec "Date naissance"
    ['Date naissance (AAAA-MM-JJ)', 'nom', 'prenoms', 'lieu', 'sexe'],
    // Cas 3: En-tête classique
    ['Matricule', 'Nom', 'Prénoms', 'Date de naissance', 'Lieu', 'Sexe'],
    // Cas 4: Données valides (matricule numérique)
    ['IMP001', 'OUEDRAOGO', 'Souleymane', '2017-05-12', 'Ouaga', 'M'],
    // Cas 5: Données valides (matricule alpha-numérique)
    ['24A1', 'TRAORE', 'Amadou', '2016-02-15', 'Ouaga', 'M'],
    // Cas 6: Données avec format français
    ['IMP002', 'SAWADOGO', 'Fatoumata', '12/05/2017', 'Bobo', 'F'],
];

echo "<h4>Test de détection :</h4>";
echo "<table class='table table-bordered'>";
echo "<tr><th>Ligne</th><th>Première cellule</th><th>Deuxième cellule</th><th>Troisième cellule</th><th>Résultat</th></tr>";

foreach ($test_rows as $index => $row) {
    $first_cell = trim($row[0]);
    $second_cell = trim($row[1] ?? '');
    $third_cell = trim($row[2] ?? '');
    
    // Simuler la détection d'en-tête
    $is_header = false;
    
    if (stripos($first_cell, 'matricule') !== false || 
        stripos($first_cell, 'date') !== false || 
        stripos($first_cell, 'nom') !== false ||
        stripos($second_cell, 'nom') !== false ||
        stripos($second_cell, 'prénom') !== false ||
        stripos($second_cell, 'prenom') !== false ||
        stripos($third_cell, 'prénom') !== false ||
        stripos($third_cell, 'prenom') !== false) {
        $is_header = true;
    }
    
    // Vérifier si le matricule n'est pas numérique (indique probablement un en-tête)
    if (!preg_match('/^[A-Z0-9]/i', $first_cell)) {
        $is_header = true;
    }
    
    $result_class = $is_header ? 'text-warning' : 'text-success';
    $result_text = $is_header ? 'EN-TÊTE (ignorée)' : 'DONNÉES (traitée)';
    
    echo "<tr>";
    echo "<td>" . ($index + 1) . "</td>";
    echo "<td><code>" . htmlspecialchars($first_cell) . "</code></td>";
    echo "<td><code>" . htmlspecialchars($second_cell) . "</code></td>";
    echo "<td><code>" . htmlspecialchars($third_cell) . "</code></td>";
    echo "<td class='$result_class'><strong>$result_text</strong></td>";
    echo "</tr>";
}

echo "</table>";

echo "<div class='alert alert-info'>";
echo "<h5>Instructions pour votre fichier CSV :</h5>";
echo "<ol>";
echo "<li>Si votre fichier contient une ligne d'en-tête avec les noms des colonnes, elle sera automatiquement ignorée</li>";
echo "<li>Assurez-vous que la première ligne de données contient un matricule valide (commençant par une lettre ou un chiffre)</li>";
echo "<li>Les formats de date suivants sont acceptés : YYYY-MM-DD ou DD/MM/YYYY</li>";
echo "</ol>";
echo "</div>";

echo "<hr>";
echo "<p><a href='eleves_import.php' class='btn btn-primary'>Retour à l'importation</a></p>";
echo "<p><a href='test_import_debug.php' class='btn btn-secondary'>Test des formats de date</a></p>";
?>

<link href="public/css/bootstrap.min.css" rel="stylesheet">
<div class="container mt-4">
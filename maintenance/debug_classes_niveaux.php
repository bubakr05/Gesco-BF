<?php
require 'session_check.php';
require 'config/db.php';

// Récupérer toutes les classes de l'année active
$stmt_annee = $pdo->query('SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1');
$annee_active = $stmt_annee->fetch();

$stmt_classes = $pdo->prepare('
    SELECT c.*, e.nom, e.prenoms, 
           (SELECT COUNT(*) FROM eleves WHERE classe_id = c.id AND statut = "Actif") as effectif
    FROM classes c 
    LEFT JOIN enseignants e ON c.enseignant_id = e.id 
    WHERE c.annee_scolaires_id = ?
    ORDER BY c.niveau, c.section
');
$stmt_classes->execute([$annee_active['id']]);
$classes = $stmt_classes->fetchAll();

echo "<h3>Classes disponibles pour l'année scolaire " . $annee_active['libelle'] . "</h3>";

echo "<table class='table table-bordered table-striped'>";
echo "<thead class='table-light'><tr><th>Niveau</th><th>Section</th><th>Enseignant</th><th>Effectif</th><th>Actions</th></tr></thead>";
echo "<tbody>";

foreach ($classes as $classe) {
    echo "<tr>";
    echo "<td><strong>" . htmlspecialchars($classe['niveau']) . "</strong></td>";
    echo "<td>" . htmlspecialchars($classe['section']) . "</td>";
    echo "<td>" . ($classe['nom'] ? htmlspecialchars($classe['prenoms'] . ' ' . $classe['nom']) : 'Non assigné') . "</td>";
    echo "<td>" . $classe['effectif'] . " élèves</td>";
    echo "<td>";
    echo "<a href='classe_details.php?id=" . $classe['id'] . "' class='btn btn-sm btn-primary me-1'>Voir</a>";
    echo "<a href='liste_eleves_pdf.php?classe_id=" . $classe['id'] . "' target='_blank' class='btn btn-sm btn-outline-danger'>🖨️ PDF</a>";
    
    // Lien CEP uniquement pour CM2
    if ($classe['niveau'] == 'CM2') {
        echo "<a href='cep_liste_candidats_pdf.php?classe_id=" . $classe['id'] . "' target='_blank' class='btn btn-sm btn-outline-warning ms-1'>🏅 CEP</a>";
    }
    
    echo "</td>";
    echo "</tr>";
}

echo "</tbody>";
echo "</table>";

echo "<div class='alert alert-info mt-4'>";
echo "<h5>Explication des niveaux :</h5>";
echo "<ul>";
echo "<li><strong>CP1, CP2</strong> : Cours Préparatoire</li>";
echo "<li><strong>CE1, CE2</strong> : Cours Élémentaire</li>";
echo "<li><strong>CM1, CM2</strong> : Cours Moyen</li>";
echo "</ul>";
echo "<p><strong>Remarque :</strong> Le bouton '🏅 CEP' n'apparaît que pour les classes CM2 car c'est le seul niveau éligible à l'examen du CEP.</p>";
echo "</div>";

echo "<p><a href='classes.php' class='btn btn-secondary'>Retour à la gestion des classes</a></p>";
?>

<link href="public/css/bootstrap.min.css" rel="stylesheet">
<div class="container mt-4">
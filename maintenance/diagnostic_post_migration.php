<?php
require 'config/db.php';

echo "<h2>DIAGNOSTIC POST-MIGRATION</h2>";

// Vérifier les inscriptions par année
echo "<h3>Inscriptions par année :</h3>";
$stmt = $pdo->query("
    SELECT a.libelle, COUNT(i.id) as nb_inscriptions
    FROM annees_scolaires a
    LEFT JOIN inscriptions i ON a.id = i.annee_id
    GROUP BY a.id, a.libelle
    ORDER BY a.id
");
$inscriptions_par_annee = $stmt->fetchAll();

echo "<table border='1'><tr><th>Année</th><th>Nombre d'inscriptions</th></tr>";
foreach ($inscriptions_par_annee as $row) {
    echo "<tr><td>{$row['libelle']}</td><td>{$row['nb_inscriptions']}</td></tr>";
}
echo "</table>";

// Vérifier les élèves par statut
echo "<h3>Élèves par statut :</h3>";
$stmt = $pdo->query("SELECT statut, COUNT(*) as nb FROM eleves GROUP BY statut");
$eleves_par_statut = $stmt->fetchAll();

echo "<table border='1'><tr><th>Statut</th><th>Nombre</th></tr>";
foreach ($eleves_par_statut as $row) {
    echo "<tr><td>{$row['statut']}</td><td>{$row['nb']}</td></tr>";
}
echo "</table>";

// Vérifier les élèves par classe_id
echo "<h3>Élèves par classe (table eleves.classe_id) :</h3>";
$stmt = $pdo->query("
    SELECT c.niveau, c.section, a.libelle as annee, COUNT(e.id) as nb
    FROM eleves e
    JOIN classes c ON e.classe_id = c.id
    JOIN annees_scolaires a ON c.annee_scolaires_id = a.id
    GROUP BY c.id, c.niveau, c.section, a.libelle
    ORDER BY a.id, c.niveau
");
$eleves_par_classe = $stmt->fetchAll();

echo "<table border='1'><tr><th>Classe</th><th>Année</th><th>Nombre d'élèves</th></tr>";
foreach ($eleves_par_classe as $row) {
    echo "<tr><td>{$row['niveau']} {$row['section']}</td><td>{$row['annee']}</td><td>{$row['nb']}</td></tr>";
}
echo "</table>";

// Vérifier les inscriptions détaillées pour 2026-2027
echo "<h3>Inscriptions détaillées pour 2026-2027 :</h3>";
$stmt = $pdo->query("
    SELECT c.niveau, c.section, COUNT(i.id) as nb
    FROM inscriptions i
    JOIN classes c ON i.classe_id = c.id
    WHERE i.annee_id = (SELECT id FROM annees_scolaires WHERE libelle LIKE '%2026-2027%')
    GROUP BY c.id, c.niveau, c.section
    ORDER BY c.niveau
");
$inscriptions_2026 = $stmt->fetchAll();

if (empty($inscriptions_2026)) {
    echo "<p style='color:red;'>❌ AUCUNE INSCRIPTION TROUVÉE POUR 2026-2027 !</p>";
    echo "<p>C'est ça le problème ! Le passage d'année n'a pas créé les inscriptions dans la table 'inscriptions' pour la nouvelle année.</p>";
} else {
    echo "<table border='1'><tr><th>Classe</th><th>Nombre d'inscrits</th></tr>";
    foreach ($inscriptions_2026 as $row) {
        echo "<tr><td>{$row['niveau']} {$row['section']}</td><td>{$row['nb']}</td></tr>";
    }
    echo "</table>";
}
?>

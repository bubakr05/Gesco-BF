<?php
require 'config/db.php';

echo "<h2>Liste des Matières Enregistrées</h2>";
echo "<table border='1'>
        <tr>
            <th>Libellé (Brut)</th>
            <th>Libellé (Nettoyé)</th>
            <th>Niveau</th>
            <th>Sur Combien</th>
        </tr>";

$stmt = $pdo->query('SELECT libelle, niveau, sur_combien FROM matieres ORDER BY libelle');
while ($row = $stmt->fetch()) {
    $raw = $row['libelle'];
    $clean = trim($raw);
    $warning = ($raw !== $clean) ? " <span style='color:red;'>(Espaces détectés!)</span>" : "";
    
    echo "<tr>
            <td>'" . htmlspecialchars($raw) . "'$warning</td>
            <td>" . htmlspecialchars($clean) . "</td>
            <td>" . htmlspecialchars($row['niveau']) . "</td>
            <td>" . htmlspecialchars($row['sur_combien']) . "</td>
          </tr>";
}
echo "</table>";

$stmt_count = $pdo->query('SELECT COUNT(DISTINCT libelle) FROM matieres');
$count_distinct = $stmt_count->fetchColumn();

echo "<h3>Statistiques :</h3>";
echo "Nombre total de lignes : " . $pdo->query('SELECT COUNT(*) FROM matieres')->fetchColumn() . "<br>";
echo "Nombre de libellés distincts (SQL DISTINCT) : " . $count_distinct . "<br>";
?>

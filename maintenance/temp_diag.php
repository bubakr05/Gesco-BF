<?php
require 'config/db.php';
$annee = $pdo->query('SELECT id FROM annees_scolaires WHERE active = 1 LIMIT 1')->fetchColumn();
echo "Active Year ID: $annee\n";

echo "CE2 Subjects:\n";
$stmt = $pdo->prepare("SELECT id, libelle, coefficient, sur_combien FROM matieres WHERE niveau = 'CE2'");
$stmt->execute();
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}

echo "\nCE2 Notes Sample (Top 5):\n";
$stmt = $pdo->prepare("
    SELECT n.note, n.note_sur, m.libelle, m.sur_combien 
    FROM notes n 
    JOIN matieres m ON n.matiere_id = m.id 
    JOIN eleves e ON n.eleve_id = e.id
    JOIN classes c ON e.classe_id = c.id
    WHERE c.niveau = 'CE2' AND c.annee_scolaires_id = ?
    LIMIT 5
");
$stmt->execute([$annee]);
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
?>

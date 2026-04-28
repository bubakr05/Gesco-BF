<?php
// api/debug_search_cli.php
// Run this from the "api" directory!

require '../config/db.php';

$term = "a"; // Test term
$classe_id = "";

echo "Testing Search with term: '$term'\n";

try {
    $annee_active = $pdo->query('SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1')->fetch();
    if (!$annee_active) {
        die("ERROR: No active year found.\n");
    }
    echo "Active Year ID: " . $annee_active['id'] . " (" . $annee_active['libelle'] . ")\n";

    $sql = "SELECT e.id, e.nom, e.prenoms, c.niveau, c.section
            FROM eleves e
            JOIN classes c ON e.classe_id = c.id
            WHERE c.annee_scolaires_id = :annee_id
            AND (e.nom LIKE :term1 OR e.prenoms LIKE :term2 OR e.matricule LIKE :term3)";

    $params = [
        ':annee_id' => $annee_active['id'],
        ':term1' => "%$term%",
        ':term2' => "%$term%",
        ':term3' => "%$term%"
    ];

    if (!empty($classe_id)) {
        $sql .= " AND e.classe_id = :classe_id";
        $params[':classe_id'] = $classe_id;
    }

    echo "SQL: $sql\n";
    print_r($params);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Found " . count($eleves) . " students.\n";
    foreach ($eleves as $e) {
        echo "- " . $e['nom'] . " " . $e['prenoms'] . " (" . $e['niveau'] . ")\n";
    }

} catch (Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
}
?>

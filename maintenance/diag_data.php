<?php
require 'config/db.php';

echo "=== DIAGNOSTIC DES DONNÉES ===\n";

// 1. Années scolaires
echo "\nANNÉES SCOLAIRES :\n";
$annees = $pdo->query('SELECT id, libelle, active FROM annees_scolaires')->fetchAll();
foreach ($annees as $a) {
    echo "- ID {$a['id']} : {$a['libelle']} " . ($a['active'] ? '[ACTIVE]' : '') . "\n";
}

// 2. Comptage des notes par année
echo "\nNOTES PAR ANNÉE :\n";
$stmt = $pdo->query('SELECT annee_scolaires_id, COUNT(*) as nb FROM notes GROUP BY annee_scolaires_id');
while ($row = $stmt->fetch()) {
    echo "- Année ID {$row['annee_scolaires_id']} : {$row['nb']} notes\n";
}

// 3. Exemple d'élèves et leurs notes
echo "\nÉLÈVES TESTS (3 derniers) :\n";
$eleves = $pdo->query('SELECT id, nom, prenoms, classe_id FROM eleves ORDER BY id DESC LIMIT 3')->fetchAll();
foreach ($eleves as $e) {
    echo "- ID {$e['id']} : {$e['nom']} {$e['prenoms']} (Classe ID: {$e['classe_id']})\n";
    $stmt_n = $pdo->prepare('SELECT trimestre, type_evaluation, COUNT(*) as nb FROM notes WHERE eleve_id = ? GROUP BY trimestre, type_evaluation');
    $stmt_n->execute([$e['id']]);
    while ($n = $stmt_n->fetch()) {
        echo "  -> T{$n['trimestre']} [{$n['type_evaluation']}] : {$n['nb']} notes\n";
    }
}
?>

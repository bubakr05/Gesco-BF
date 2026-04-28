<?php
require 'config/db.php';

echo "=== DIAGNOSTIC DES DONNÉES DE PROMOTION ===\n";

// 1. Années
$annees = $pdo->query('SELECT id, libelle, active FROM annees_scolaires')->fetchAll();
echo "\nANNÉES :\n";
foreach ($annees as $a) {
    echo "- [{$a['id']}] {$a['libelle']} " . ($a['active'] ? '[ACTIVE]' : '') . "\n";
}

// 2. Classes par année
echo "\nCLASSES :\n";
foreach ($annees as $a) {
    $stmt = $pdo->prepare('SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ?');
    $stmt->execute([$a['id']]);
    $classes = $stmt->fetchAll();
    echo "  Année {$a['libelle']} :\n";
    foreach ($classes as $c) {
        echo "    - [{$c['id']}] {$c['niveau']} {$c['section']}\n";
    }
}

// 3. Élèves et Inscriptions
echo "\nÉLÈVES ET LEURS INSCRIPTIONS :\n";
$eleves = $pdo->query('SELECT id, nom, prenoms, statut, classe_id FROM eleves')->fetchAll();
foreach ($eleves as $e) {
    echo "- Élève [{$e['id']}] {$e['nom']} {$e['prenoms']} (Statut: {$e['statut']}, Classe_ID: {$e['classe_id']})\n";
    $stmt_ins = $pdo->prepare('SELECT i.*, a.libelle FROM inscriptions i JOIN annees_scolaires a ON i.annee_id = a.id WHERE i.eleve_id = ?');
    $stmt_ins->execute([$e['id']]);
    while ($ins = $stmt_ins->fetch()) {
        echo "    -> Inscrit en [{$ins['annee_id']}] {$ins['libelle']} dans Classe [{$ins['classe_id']}]\n";
    }
    
    // Check CEP notes
    $stmt_cep = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE eleve_id = ? AND type_evaluation = 'CEP'");
    $stmt_cep->execute([$e['id']]);
    $nb_cep = $stmt_cep->fetchColumn();
    if ($nb_cep > 0) echo "    -> A $nb_cep notes de type CEP\n";

    // Check Composition notes
    $stmt_comp = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE eleve_id = ? AND type_evaluation = 'Composition'");
    $stmt_comp->execute([$e['id']]);
    $nb_comp = $stmt_comp->fetchColumn();
    if ($nb_comp > 0) echo "    -> A $nb_comp notes de type Composition\n";
}
?>

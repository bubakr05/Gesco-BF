<?php
// test_debug_search.php
require 'config/db.php';

// Simulate context
$term = 'a'; // Search for "a" to find many students
$trimestre = 1;

try {
    $annee_active = $pdo->query('SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1')->fetch();
    if (!$annee_active) {
        die("Aucune année active.\n");
    }
    echo "Année Active: " . $annee_active['libelle'] . " (ID: " . $annee_active['id'] . ")\n";

    // 1. Search Students
    $sql = "SELECT e.id, e.nom, e.prenoms, e.matricule, e.statut, c.niveau, c.section, c.id as classe_id
            FROM eleves e
            JOIN classes c ON e.classe_id = c.id
            WHERE c.annee_scolaires_id = :annee_id
            AND (e.nom LIKE :term OR e.prenoms LIKE :term)
            LIMIT 5";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':annee_id' => $annee_active['id'], ':term' => "%$term%"]);
    $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Found " . count($eleves) . " students.\n\n";

    // Check Finance Category
    echo "--- Finance Categories for Year " . $annee_active['id'] . " ---\n";
    $stmt_cats = $pdo->prepare("SELECT id, libelle, montant_standard FROM finance_categories WHERE annee_scolaires_id = ?");
    $stmt_cats->execute([$annee_active['id']]);
    $cats = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cats as $c) {
        echo "ID: " . $c['id'] . " | Libelle: [" . $c['libelle'] . "] | Montant: " . $c['montant_standard'] . "\n";
    }
    
    // Check "Cotisation CE" specifically
    $stmt_ce = $pdo->prepare("SELECT id, montant_standard FROM finance_categories WHERE libelle = 'Cotisation CE' AND annee_scolaires_id = ?");
    $stmt_ce->execute([$annee_active['id']]);
    $cat_ce = $stmt_ce->fetch();
    
    echo "Target 'Cotisation CE': ";
    if ($cat_ce) {
        echo "Found (ID: " . $cat_ce['id'] . ")\n";
    } else {
        echo "NOT FOUND!\n";
    }
    echo "--------------------------------------------------\n";

    foreach ($eleves as $eleve) {
        echo "Student: " . $eleve['nom'] . " " . $eleve['prenoms'] . " (" . $eleve['matricule'] . ")\n";
        echo "  Class Level: [" . $eleve['niveau'] . "] (Length: " . strlen($eleve['niveau']) . ")\n";

        // --- MEAN CALC ---
        // Debug Matieres
        $stmt_mat_all = $pdo->query('SELECT DISTINCT niveau FROM matieres');
        echo "  Available Subject Levels: " . implode(', ', $stmt_mat_all->fetchAll(PDO::FETCH_COLUMN)) . "\n";

        $stmt_mat = $pdo->prepare('SELECT id, sur_combien FROM matieres WHERE niveau = ?');
        $stmt_mat->execute([$eleve['niveau']]);
        $matieres = $stmt_mat->fetchAll();
        echo "  Matières found for level [" . $eleve['niveau'] . "]: " . count($matieres) . "\n";

        $total_points = 0;
        $total_max = 0;
        $notes_count = 0;

        foreach ($matieres as $m) {
            $sql_note = "SELECT note FROM notes 
                        WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? 
                        AND type_evaluation='Composition'";
            $stmt_note = $pdo->prepare($sql_note);
            $stmt_note->execute([$eleve['id'], $m['id'], $trimestre, $annee_active['id']]);
            $note = $stmt_note->fetchColumn();

            if ($note !== false) {
                $total_points += $note;
                $notes_count++;
            }
            $total_max += $m['sur_combien'];
        }
        
        $moyenne = ($total_max > 0 && $notes_count > 0) ? ($total_points / $total_max) * 10 : '-';
        echo "  Notes found: $notes_count. Total Max: $total_max. Est. Average: $moyenne\n";

        // --- FINANCE CALC ---
        $statut_finance = 'N/A';
        if ($cat_ce) {
            $stmt_pay = $pdo->prepare("SELECT SUM(montant_paye) FROM finance_paiements WHERE eleve_id = ? AND categorie_id = ?");
            $stmt_pay->execute([$eleve['id'], $cat_ce['id']]);
            $paye = $stmt_pay->fetchColumn() ?: 0;
            
            if ($paye >= $cat_ce['montant_standard']) $statut_finance = 'ok';
            elseif ($paye > 0) $statut_finance = 'partiel';
            else $statut_finance = 'non_paye';
            
            echo "  Payment: $paye / " . $cat_ce['montant_standard'] . " -> Status: $statut_finance\n";
        } else {
            echo "  Payment: No category 'Cotisation CE' found -> Status: N/A\n";
        }
        echo "\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

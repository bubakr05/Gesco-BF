<?php
require 'config/db.php';
// require 'session_check.php'; // Disabled for debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($pdo)) {
    die("PDO variable is not set!");
}

echo "<h1>Diagnostic du calcul de moyenne de migration</h1>";

// 1. Get an active year (source)
$id_source = 1; // $_GET['annee'] ?? $_SESSION['selected_annee_id'] ?? null;

if (!$id_source) {
    echo "Aucune année sélectionnée. Utilisez ?annee=ID";
    // List available years
    $stmt = $pdo->query("SELECT * FROM annees_scolaires");
    echo "<ul>";
    while ($row = $stmt->fetch()) {
        echo "<li>ID: {$row['id']} - {$row['nom_annee']} (Active: {$row['active']})</li>";
    }
    echo "</ul>";
    exit;
}

echo "<h2>Année Source ID: $id_source</h2>";
echo "Step 1: Preparing query...<br>";

// 2. Get a student (Actif)
try {
    $sql = "SELECT e.*, c.id as classe_id, c.niveau, CONCAT(c.niveau, ' ', c.section) as nom_classe 
    FROM eleves e 
    JOIN inscriptions i ON e.id = i.eleve_id 
    JOIN classes c ON i.classe_id = c.id
    WHERE i.annee_id = ? AND e.statut = 'Actif' 
    LIMIT 1";
    
    $stmt = $pdo->prepare($sql);
    echo "Step 2: Executing query...<br>";
    $stmt->execute([$id_source]);
    echo "Step 3: Fetching result...<br>";
    $eleve = $stmt->fetch();
    echo "Step 4: Result fetched.<br>";
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

if (!$eleve) {
    echo "Aucun élève actif trouvé pour cette année.";
    exit;
}

echo "<h3>Élève test: {$eleve['nom']} {$eleve['prenoms']} (ID: {$eleve['id']})</h3>";
echo "Classe: {$eleve['niveau']} (ID: {$eleve['classe_id']})<br>";

// 3. Replicate Logic
function debugCalcul($pdo, $eleve_id, $classe_id, $annee_id) {
    echo "<table border='1' cellspacing='0' cellpadding='5'>";
    echo "<tr><th>Matière</th><th>Sur Combien</th><th>T1 Note</th><th>T2 Note</th><th>T3 Note</th><th>Moy Mat T1</th><th>Moy Mat T2</th><th>Moy Mat T3</th></tr>";
    
    $infos = ['moyenne' => -1];
    
    $stmt_niv = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
    $stmt_niv->execute([$classe_id]);
    $niveau = $stmt_niv->fetchColumn();
    
    // Correct Query
    $stmt_mat = $pdo->prepare('SELECT id, libelle as nom, sur_combien FROM matieres WHERE niveau = ?');
    $stmt_mat->execute([$niveau]);
    $matieres = $stmt_mat->fetchAll();
    
    // Debug output
    echo "Found " . count($matieres) . " matieres for niveau $niveau.<br>";


    
    $somme_trimestres = 0;
    $trimestres_avec_notes = 0;

    for ($t=1; $t<=3; $t++) {
        $pts = 0; $max = 0;
        $has_notes_in_t = false;
        
        echo "<tr><td colspan='8' style='background:#eee'><strong>Trimestre $t</strong></td></tr>";

        foreach ($matieres as $m) {
            $note_display = "-";
            $calc_display = "";
            
            // Composition
            $stmt_n = $pdo->prepare("SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition' LIMIT 1");
            $stmt_n->execute([$eleve_id, $m['id'], $t, $annee_id]);
            $n = $stmt_n->fetch();
            
            if ($n === false) {
                // Average of others
                $stmt_alt = $pdo->prepare("SELECT AVG(note) FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation != 'Composition'");
                $stmt_alt->execute([$eleve_id, $m['id'], $t, $annee_id]);
                $n_alt = $stmt_alt->fetchColumn();
                
                if ($n_alt !== null) {
                    $val = (float)$n_alt;
                    $pts += $val;
                    $max += (float)$m['sur_combien'];
                    $has_notes_in_t = true;
                    $note_display = "Moy Autre: " . number_format($val, 2);
                    $calc_display = "$val / {$m['sur_combien']}";
                }
            } else {
                $val = (float)$n['note'];
                $pts += $val;
                $max += (float)$m['sur_combien'];
                $has_notes_in_t = true;
                $note_display = "Compo: " . number_format($val, 2);
                $calc_display = "$val / {$m['sur_combien']}";
            }
            
            echo "<tr>";
            echo "<td>{$m['nom']}</td>";
            echo "<td>{$m['sur_combien']}</td>";
            echo "<td colspan='3'>$note_display</td>";
            echo "<td colspan='3'>$calc_display</td>";
            echo "</tr>";
        }
        
        if ($has_notes_in_t && $max > 0) {
            $moy_t = ($pts / $max) * 10;
            $somme_trimestres += $moy_t;
            $trimestres_avec_notes++;
            echo "<tr><td colspan='5' align='right'><strong>Total T$t: $pts / $max</strong></td><td colspan='3'><strong>Moyenne / 10: " . number_format($moy_t, 2) . "</strong></td></tr>";
        } else {
             echo "<tr><td colspan='8'><em>Aucune note pour ce trimestre</em></td></tr>";
        }
    }
    echo "</table>";
    
    if ($trimestres_avec_notes > 0) {
        $infos['moyenne'] = $somme_trimestres / $trimestres_avec_notes;
        echo "<h3>Moyenne Annuelle Calculée: " . number_format($infos['moyenne'], 2) . " / 10</h3>";
    } else {
        echo "<h3>Moyenne Annuelle: N/A (-1)</h3>";
    }
}

debugCalcul($pdo, $eleve['id'], $eleve['classe_id'], $id_source);
?>

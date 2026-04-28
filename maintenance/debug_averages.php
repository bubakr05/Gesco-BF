<?php
require 'session_check.php';
require 'config/db.php';

if ($role != 'Administrateur') exit;

$id_source = $_GET['annee_source'] ?? 0;
if (!$id_source) {
    echo "Spécifiez ?annee_source=ID";
    exit;
}

echo "<h2>Diagnostic des Moyennes pour l'Année $id_source</h2>";

// On récupère les élèves inscrits dans cette année
$stmt_eleves = $pdo->prepare('SELECT e.*, i.classe_id, c.niveau, c.section FROM eleves e 
                                JOIN inscriptions i ON e.id = i.eleve_id 
                                JOIN classes c ON i.classe_id = c.id
                                WHERE i.annee_id = ? AND e.statut IN ("Actif", "Redoublant")');
$stmt_eleves->execute([$id_source]);
$eleves = $stmt_eleves->fetchAll();

if (empty($eleves)) {
    echo "Aucun élève trouvé pour cette année.";
    exit;
}

foreach ($eleves as $eleve) {
    echo "<h3>Élève : {$eleve['nom']} {$eleve['prenoms']} (Matricule: {$eleve['matricule']})</h3>";
    echo "Classe Source: {$eleve['niveau']} {$eleve['section']} (ID: {$eleve['classe_id']})<br>";

    $niveau = $eleve['niveau'];
    $stmt_mat = $pdo->prepare('SELECT id, nom, sur_combien FROM matieres WHERE niveau = ?');
    $stmt_mat->execute([$niveau]);
    $matieres = $stmt_mat->fetchAll();

    if (empty($matieres)) {
        echo "<span style='color:red;'>ERREUR : Aucune matière trouvée pour le niveau $niveau</span><br>";
        continue;
    }

    echo "Nombre de matières trouvées : " . count($matieres) . "<br>";

    $somme_trimestres = 0;
    $trimestres_avec_notes = 0;

    for ($t=1; $t<=3; $t++) {
        echo "<strong>Trimestre $t :</strong> ";
        $pts = 0; $max = 0;
        $has_notes_in_t = false;
        
        foreach ($matieres as $m) {
            $stmt_n = $pdo->prepare("SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition' LIMIT 1");
            $stmt_n->execute([$eleve['id'], $m['id'], $t, $id_source]);
            $n = $stmt_n->fetch();
            
            if ($n === false) {
                // Essayer AVG des autres notes
                $stmt_alt = $pdo->prepare("SELECT AVG(note) FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation != 'Composition'");
                $stmt_alt->execute([$eleve['id'], $m['id'], $t, $id_source]);
                $n_alt = $stmt_alt->fetchColumn();
                if ($n_alt !== null) {
                    $pts += (float)$n_alt;
                    $has_notes_in_t = true;
                    echo " [{$m['nom']}: " . round($n_alt, 2) . "/{$m['sur_combien']} (Moyenne)]";
                } else {
                    echo " [{$m['nom']}: MANQUANT]";
                }
            } else {
                $pts += (float)$n['note'];
                $has_notes_in_t = true;
                echo " [{$m['nom']}: {$n['note']}/{$m['sur_combien']}]";
            }
            $max += (float)$m['sur_combien'];
        }
        
        if ($has_notes_in_t && $max > 0) {
            $moy_t = ($pts / $max) * 10;
            echo " => <strong>Moyenne T$t : " . round($moy_t, 2) . "/10</strong><br>";
            $somme_trimestres += $moy_t;
            $trimestres_avec_notes++;
        } else {
            echo " => <span style='color:orange;'>Aucune note pour ce trimestre</span><br>";
        }
    }

    if ($trimestres_avec_notes > 0) {
        $moy_annuelle = $somme_trimestres / $trimestres_avec_notes;
        echo "<h4>Moyenne Annuelle Finale : " . round($moy_annuelle, 2) . "/10</h4>";
    } else {
        echo "<h4><span style='color:red;'>Moyenne Annuelle Finale : N/A (Aucun note sur l'année)</span></h4>";
    }
    echo "<hr>";
}
?>

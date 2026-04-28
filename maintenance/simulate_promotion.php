<?php
require 'config/db.php';

// Copier la fonction exacte du code de promotion
function calculerMoyenneAnnuelleSur10(PDO $pdo, $eleve_id, $classe_id, $annee_id) {
    $infos = ['moyenne' => -1, 'trimestres_manquants' => [], 'notes_manquantes' => false];
    
    try {
        $stmt_niv = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
        $stmt_niv->execute([$classe_id]);
        $niveau = $stmt_niv->fetchColumn();
        if (!$niveau) return $infos;

        $stmt_mat = $pdo->prepare('SELECT id, nom, sur_combien FROM matieres WHERE niveau = ?');
        $stmt_mat->execute([$niveau]);
        $matieres = $stmt_mat->fetchAll();
        if (empty($matieres)) return $infos;

        $somme_trimestres = 0;
        $trimestres_avec_notes = 0;

        for ($t=1; $t<=3; $t++) {
            $pts = 0; $max = 0;
            $has_notes_in_t = false;

            foreach ($matieres as $m) {
                $stmt_n = $pdo->prepare("SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition' LIMIT 1");
                $stmt_n->execute([$eleve_id, $m['id'], $t, $annee_id]);
                $n = $stmt_n->fetch();
                
                if ($n === false) {
                    $stmt_alt = $pdo->prepare("SELECT AVG(note) FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation != 'Composition'");
                    $stmt_alt->execute([$eleve_id, $m['id'], $t, $annee_id]);
                    $n_alt = $stmt_alt->fetchColumn();
                    if ($n_alt !== null) {
                        $pts += (float)$n_alt;
                        $max += (float)$m['sur_combien'];
                        $has_notes_in_t = true;
                    } 
                } else {
                    $pts += (float)$n['note'];
                    $max += (float)$m['sur_combien'];
                    $has_notes_in_t = true;
                }
            }
            
            if ($has_notes_in_t && $max > 0) {
                $moy_t = ($pts / $max) * 10;
                $somme_trimestres += $moy_t;
                $trimestres_avec_notes++;
            } else {
                $infos['trimestres_manquants'][] = $t;
            }
        }
        
        if ($trimestres_avec_notes > 0) {
            $infos['moyenne'] = $somme_trimestres / $trimestres_avec_notes;
        }
        
        return $infos;
    } catch (Exception $e) {
        return $infos;
    }
}

echo "<h2>SIMULATION DU CALCUL DE PROMOTION</h2>";

$annee_source = $_GET['annee_source'] ?? null;

if (!$annee_source) {
    $stmt = $pdo->query('SELECT id, libelle FROM annees_scolaires ORDER BY id DESC');
    $annees = $stmt->fetchAll();
    echo "<h3>Sélectionnez l'année SOURCE :</h3><ul>";
    foreach ($annees as $a) {
        echo "<li><a href='?annee_source={$a['id']}'>{$a['libelle']}</a></li>";
    }
    echo "</ul>";
    exit;
}

$stmt_annee = $pdo->prepare('SELECT libelle FROM annees_scolaires WHERE id = ?');
$stmt_annee->execute([$annee_source]);
$annee_info = $stmt_annee->fetch();

echo "<h3>Année source : {$annee_info['libelle']}</h3>";
echo "<p><strong>Seuil de passage : 5/10</strong></p>";

// Récupérer les élèves EXACTEMENT comme le fait promotion_action.php
$stmt_eleves = $pdo->prepare('SELECT e.*, i.classe_id FROM eleves e 
                              JOIN inscriptions i ON e.id = i.eleve_id 
                              WHERE i.annee_id = ? AND e.statut IN ("Actif", "Redoublant")');
$stmt_eleves->execute([$annee_source]);
$eleves = $stmt_eleves->fetchAll();

echo "<p><strong>Nombre d'élèves trouvés : " . count($eleves) . "</strong></p>";

if (empty($eleves)) {
    echo "<p style='color:red;'>❌ AUCUN ÉLÈVE TROUVÉ dans la table inscriptions pour cette année !</p>";
    echo "<p>Exécutez d'abord : <a href='sync_inscriptions_annee.php?annee_id=$annee_source'>Synchroniser les inscriptions</a></p>";
    exit;
}

echo "<table border='1' style='border-collapse:collapse; width:100%;'>";
echo "<tr style='background:#f0f0f0;'>
        <th>Élève</th>
        <th>Classe ID</th>
        <th>Niveau</th>
        <th>Moyenne</th>
        <th>Décision</th>
        <th>Détails</th>
      </tr>";

foreach ($eleves as $e) {
    // Récupérer le niveau de la classe
    $stmt_classe = $pdo->prepare('SELECT niveau, section FROM classes WHERE id = ?');
    $stmt_classe->execute([$e['classe_id']]);
    $classe = $stmt_classe->fetch();
    
    // Calculer la moyenne EXACTEMENT comme le fait le code
    $res = calculerMoyenneAnnuelleSur10($pdo, $e['id'], $e['classe_id'], $annee_source);
    
    $moyenne = $res['moyenne'];
    $admis = ($moyenne >= 5);
    
    $decision = $admis ? "<span style='color:green;'>✅ PROMU</span>" : "<span style='color:red;'>❌ REDOUBLE</span>";
    if ($moyenne == -1) {
        $decision = "<span style='color:orange;'>⚠️ PAS DE NOTES</span>";
    }
    
    $details = "Trimestres avec notes: " . (3 - count($res['trimestres_manquants'])) . "/3";
    if (!empty($res['trimestres_manquants'])) {
        $details .= " (Manquants: " . implode(", ", $res['trimestres_manquants']) . ")";
    }
    
    echo "<tr>";
    echo "<td>{$e['nom']} {$e['prenoms']}</td>";
    echo "<td>{$e['classe_id']}</td>";
    echo "<td>{$classe['niveau']} {$classe['section']}</td>";
    echo "<td><strong>" . ($moyenne >= 0 ? number_format($moyenne, 2) . "/10" : "N/A") . "</strong></td>";
    echo "<td>$decision</td>";
    echo "<td style='font-size:0.9em;'>$details</td>";
    echo "</tr>";
}

echo "</table>";
?>

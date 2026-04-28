<?php
require 'config/db.php';

echo "<h2>DIAGNOSTIC DÉTAILLÉ DES MOYENNES</h2>";

// Récupérer l'année source (la plus récente non active)
$stmt_annees = $pdo->query('SELECT id, libelle, active FROM annees_scolaires ORDER BY id DESC');
$annees = $stmt_annees->fetchAll();

echo "<h3>Sélectionnez l'année à diagnostiquer :</h3>";
echo "<ul>";
foreach ($annees as $a) {
    $label = $a['libelle'] . ($a['active'] ? ' [ACTIVE]' : '');
    echo "<li><a href='?annee_id={$a['id']}'>$label</a></li>";
}
echo "</ul>";

$annee_id = $_GET['annee_id'] ?? null;
if (!$annee_id) exit;

$stmt_annee = $pdo->prepare('SELECT libelle FROM annees_scolaires WHERE id = ?');
$stmt_annee->execute([$annee_id]);
$annee_info = $stmt_annee->fetch();

echo "<h3>Année : {$annee_info['libelle']}</h3>";

// Récupérer les élèves via inscriptions
$stmt_eleves = $pdo->prepare('
    SELECT e.*, i.classe_id, c.niveau, c.section 
    FROM eleves e 
    JOIN inscriptions i ON e.id = i.eleve_id 
    JOIN classes c ON i.classe_id = c.id
    WHERE i.annee_id = ? AND e.statut IN ("Actif", "Redoublant")
    ORDER BY c.niveau, e.nom
');
$stmt_eleves->execute([$annee_id]);
$eleves = $stmt_eleves->fetchAll();

echo "<p><strong>Nombre d'élèves trouvés : " . count($eleves) . "</strong></p>";

if (empty($eleves)) {
    echo "<p style='color:red;'>❌ AUCUN ÉLÈVE TROUVÉ ! Vérifiez que les élèves ont bien des enregistrements dans la table 'inscriptions' pour cette année.</p>";
    exit;
}

echo "<table border='1' style='border-collapse:collapse; width:100%;'>";
echo "<tr style='background:#f0f0f0;'>
        <th>Élève</th>
        <th>Classe</th>
        <th>T1</th>
        <th>T2</th>
        <th>T3</th>
        <th>Moyenne Annuelle</th>
        <th>Résultat</th>
      </tr>";

foreach ($eleves as $e) {
    // Récupérer les matières du niveau
    $stmt_mat = $pdo->prepare('SELECT id, libelle, sur_combien FROM matieres WHERE niveau = ?');
    $stmt_mat->execute([$e['niveau']]);
    $matieres = $stmt_mat->fetchAll();
    
    $moyennes_trimestres = [];
    $details_trimestres = [];
    
    for ($t = 1; $t <= 3; $t++) {
        $pts = 0; $max = 0; $has_notes = false;
        
        foreach ($matieres as $m) {
            // EXCLUSION CM2
            if ($e['niveau'] == 'CM2' && (stripos($m['libelle'], 'Physique') !== false || stripos($m['libelle'], 'Sport') !== false)) {
                continue;
            }

            $stmt_n = $pdo->prepare("SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition' LIMIT 1");
            $stmt_n->execute([$e['id'], $m['id'], $t, $annee_id]);
            $n = $stmt_n->fetch();
            
            if ($n !== false) {
                $pts += (float)$n['note'];
                $max += (float)$m['sur_combien'];
                $has_notes = true;
            }
        }
        
        if ($has_notes && $max > 0) {
            $moy_t = ($pts / $max) * 10;
            $moyennes_trimestres[] = $moy_t;
            $details_trimestres[] = number_format($moy_t, 2);
        } else {
            $details_trimestres[] = "<span style='color:red;'>Aucune note</span>";
        }
    }
    
    $moyenne_annuelle = -1;
    if (!empty($moyennes_trimestres)) {
        $moyenne_annuelle = array_sum($moyennes_trimestres) / count($moyennes_trimestres);
    }
    
    $resultat = $moyenne_annuelle >= 5 ? "<span style='color:green;'>✅ ADMIS</span>" : "<span style='color:red;'>❌ REDOUBLE</span>";
    if ($moyenne_annuelle == -1) {
        $resultat = "<span style='color:orange;'>⚠️ PAS DE NOTES</span>";
    }
    
    echo "<tr>";
    echo "<td>{$e['nom']} {$e['prenoms']}</td>";
    echo "<td>{$e['niveau']} {$e['section']}</td>";
    echo "<td>{$details_trimestres[0]}</td>";
    echo "<td>{$details_trimestres[1]}</td>";
    echo "<td>{$details_trimestres[2]}</td>";
    echo "<td><strong>" . ($moyenne_annuelle >= 0 ? number_format($moyenne_annuelle, 2) . "/10" : "N/A") . "</strong></td>";
    echo "<td>$resultat</td>";
    echo "</tr>";
}

echo "</table>";

// Vérifier les notes CEP pour CM2
echo "<h3>Notes CEP (CM2 uniquement) :</h3>";
$stmt_cep = $pdo->prepare("
    SELECT e.nom, e.prenoms, m.libelle, n.note
    FROM notes n
    JOIN eleves e ON n.eleve_id = e.id
    JOIN matieres m ON n.matiere_id = m.id
    WHERE n.annee_scolaires_id = ? AND n.type_evaluation = 'CEP'
    ORDER BY e.nom, m.libelle
");
$stmt_cep->execute([$annee_id]);
$notes_cep = $stmt_cep->fetchAll();

if (empty($notes_cep)) {
    echo "<p>Aucune note CEP trouvée.</p>";
} else {
    echo "<table border='1'>";
    echo "<tr><th>Élève</th><th>Matière</th><th>Note</th></tr>";
    foreach ($notes_cep as $nc) {
        echo "<tr><td>{$nc['nom']} {$nc['prenoms']}</td><td>{$nc['libelle']}</td><td>{$nc['note']}/20</td></tr>";
    }
    echo "</table>";
}
?>

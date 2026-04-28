<?php
require 'session_check.php';
require 'config/db.php';
require 'fpdf186/fpdf.php';

// --- 1. RÉCUPÉRATION DES PARAMÈTRES ---
$classe_id = (int)($_GET['classe_id'] ?? 0);
$trimestre = (int)($_GET['trimestre'] ?? 0);
$type_eval = $_GET['type_eval'] ?? 'Composition';
$filter = $_GET['filter'] ?? 'all'; // all, success, failure
$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

if (!$classe_id || !$trimestre) {
    die("Erreur: Données manquantes.");
}

$trimestres_lib = ['1' => '1er Trimestre', '2' => '2ème Trimestre', '3' => '3ème Trimestre'];
$types_eval_lib = [
    'IE' => 'Interrogation Écrite', 
    'Devoir' => 'Devoir', 
    'Composition' => 'Composition',
    'EB1' => 'Examen Blanc 1',
    'EB2' => 'Examen Blanc 2',
    'EB3' => 'Examen Blanc 3',
    'CEP' => 'Examen Final (CEP)'
];

try {
    // 1a. Année scolaire active
    // 1a. Année scolaire (priorité à la sélection de session)
    $annee_active = null;
    if (!empty($selected_annee_id)) {
        $sql_sel = 'SELECT * FROM annees_scolaires WHERE id = ?';
        $params_sel = [(int)$selected_annee_id];
        $sql_sel .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_sel, $ecole_id);
        $sql_sel .= ' LIMIT 1';
        $stmt_sel = $pdo->prepare($sql_sel);
        $stmt_sel->execute($params_sel);
        $annee_active = $stmt_sel->fetch();
    }
    if (!$annee_active) {
        $sql_act = 'SELECT * FROM annees_scolaires WHERE active = 1';
        $params_act = [];
        $sql_act .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_act, $ecole_id);
        $sql_act .= ' LIMIT 1';
        $stmt_annee = $pdo->prepare($sql_act);
        $stmt_annee->execute($params_act);
        $annee_active = $stmt_annee->fetch();
    }
    if (!$annee_active) die("Aucune année scolaire active.");

    // 1b. Infos Ecole
    $ecole = null;
    if (table_has_column($pdo, 'ecole_info', 'ecole_id')) {
        $stmt_ecole = $pdo->prepare('SELECT * FROM ecole_info WHERE ecole_id = ? LIMIT 1');
        $stmt_ecole->execute([$ecole_id]);
        $ecole = $stmt_ecole->fetch();
    } else {
        $ecole = $pdo->query('SELECT * FROM ecole_info WHERE id = 1')->fetch();
    }
    if (!$ecole) $ecole = ['nom_ecole' => 'ÉCOLE PRIMAIRE', 'ceb' => '', 'ville' => 'Ouagadougou', 'logo_path' => ''];

    // 1c. Infos Classe
    $sql_classe = 'SELECT * FROM classes WHERE id = ?';
    $params_classe = [$classe_id];
    if (table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_classe .= ' AND ecole_id = ?';
        $params_classe[] = $ecole_id;
    }
    $stmt_classe = $pdo->prepare($sql_classe);
    $stmt_classe->execute($params_classe);
    $classe = $stmt_classe->fetch();
    if (!$classe) die("Classe non trouvée.");

    // 1d. Matières de la classe
    $sql_matieres = 'SELECT id, libelle, coefficient, sur_combien FROM matieres WHERE niveau = ?';
    $params_matieres = [$classe['niveau']];
    if (table_has_column($pdo, 'matieres', 'ecole_id')) {
        $sql_matieres .= ' AND ecole_id = ?';
        $params_matieres[] = $ecole_id;
    }
    $sql_matieres .= ' ORDER BY libelle';
    $stmt_matieres = $pdo->prepare($sql_matieres);
    $stmt_matieres->execute($params_matieres);
    $matieres_list = $stmt_matieres->fetchAll();

    // 1e. Élèves de la classe
    $sql_eleves = 'SELECT id, nom, prenoms, matricule FROM eleves WHERE classe_id = ? AND statut IN ("Actif", "Diplômé", "Redoublant")';
    $params_eleves = [$classe_id];
    if (table_has_column($pdo, 'eleves', 'ecole_id')) {
        $sql_eleves .= ' AND ecole_id = ?';
        $params_eleves[] = $ecole_id;
    }
    $sql_eleves .= ' ORDER BY nom, prenoms';
    $stmt_eleves = $pdo->prepare($sql_eleves);
    $stmt_eleves->execute($params_eleves);
    $eleves_list = $stmt_eleves->fetchAll();

    // 1f. Notes
    $sql_notes = 'SELECT n.eleve_id, n.matiere_id, n.note
         FROM notes n
         WHERE n.annee_scolaires_id = ? AND n.trimestre = ? AND n.type_evaluation = ?
         AND n.eleve_id IN (SELECT id FROM eleves WHERE classe_id = ?';
    $params_notes = [$annee_active['id'], $trimestre, $type_eval, $classe_id];
    if (table_has_column($pdo, 'eleves', 'ecole_id')) {
        $sql_notes .= ' AND ecole_id = ?';
        $params_notes[] = $ecole_id;
    }
    $sql_notes .= ')';
    if (table_has_column($pdo, 'notes', 'ecole_id')) {
        $sql_notes .= ' AND n.ecole_id = ?';
        $params_notes[] = $ecole_id;
    }
    $stmt_notes = $pdo->prepare($sql_notes);
    $stmt_notes->execute($params_notes);
    $notes_brutes = $stmt_notes->fetchAll();
    
    $notes_data = [];
    foreach ($notes_brutes as $note) {
        $notes_data[$note['eleve_id']][$note['matiere_id']] = $note['note'];
    }

} catch (Exception $e) {
    die("Erreur BDD: " . $e->getMessage());
}

// --- 2. LOGIQUE DE CALCUL ET FILTRAGE ---
$is_cep_context = in_array($type_eval, ['EB1', 'EB2', 'EB3', 'CEP']);
$seuil = 5; // Toujours 5/10


$final_list = [];
foreach ($eleves_list as $eleve) {
    $eleve_id = $eleve['id'];
    $total_points = 0;
    $total_max = 0;
    $has_notes = false;
    
    foreach ($matieres_list as $matiere) {
        // Exclusion CM2 : Sport / Épreuve Physique
        if ($classe['niveau'] == 'CM2' && (stripos($matiere['libelle'], 'Physique') !== false || stripos($matiere['libelle'], 'Sport') !== false)) {
            continue;
        }

        $note = $notes_data[$eleve_id][$matiere['id']] ?? null;
        if ($note !== null) {
            $total_points += ($note * $matiere['coefficient']);
            $has_notes = true;
        }
        $total_max += ($matiere['sur_combien'] * $matiere['coefficient']);
    }
    
    $moyenne = null;
    if ($has_notes && $total_max > 0) {
        $total_pts_pond = 0;
        $t_coef = 0;
        foreach ($matieres_list as $matiere) {
            // Exclusion CM2 : Sport / Épreuve Physique
            if ($classe['niveau'] == 'CM2' && (stripos($matiere['libelle'], 'Physique') !== false || stripos($matiere['libelle'], 'Sport') !== false)) {
                continue;
            }

            $note = $notes_data[$eleve_id][$matiere['id']] ?? null;
            if ($note !== null) {
                $b = (float)$matiere['sur_combien'];
                $c = (in_array($classe['niveau'], ['CM1', 'CM2']) && $b > 10) ? 2.0 : 1.0;
                $total_pts_pond += ($note / $b) * 10 * $c;
                $t_coef += $c;
            }
        }
        $moyenne = ($t_coef > 0) ? $total_pts_pond / $t_coef : null;
    }

    
    // Application du filtre
    if ($filter == 'success' && ($moyenne === null || $moyenne < $seuil)) continue;
    if ($filter == 'failure' && ($moyenne === null || $moyenne >= $seuil)) continue;
    
    $eleve['moyenne'] = $moyenne;
    $eleve['total_points'] = $total_points;
    $final_list[] = $eleve;
}

// --- 3. GÉNÉRATION PDF ---
function u($str) { return mb_convert_encoding($str, 'ISO-8859-1', 'UTF-8'); }

class PDF extends FPDF {
    function Header() {
        global $ecole, $annee_active, $classe, $trimestre, $trimestres_lib, $type_eval, $types_eval_lib, $filter;
        
        if ($this->PageNo() == 1) {
            // --- EN-TÊTE STYLE BULLETIN (PAGE 1 UNIQUEMENT) ---
            if (!empty($ecole['logo_path']) && file_exists($ecole['logo_path'])) {
                $this->Image($ecole['logo_path'], 12, 12, 25); 
            }

            // Embleme BF (Centré)
            $this->Image('public/img/embleme_bf.png', ($this->GetPageWidth()/2) - 11, 8, 22); 

            $this->SetFont('Times', 'B', 11);
            $this->SetY(32); 
            $this->Cell(0, 5, u("MINISTÈRE DE L'ÉDUCATION NATIONALE"), 0, 1, 'C');
            $this->SetFont('Times', '', 10);
            $this->Cell(0, 5, u("BURKINA FASO"), 0, 1, 'C');
            $this->Cell(0, 5, u("La Patrie ou La Mort, Nous Vaincrons"), 0, 1, 'C');
            $this->Ln(3);

            $this->SetFont('Times', 'B', 13);
            $this->Cell(0, 7, u(strtoupper($ecole['nom_ecole'])), 0, 1, 'C');
            $this->SetFont('Times', '', 10);
            $this->Cell(0, 5, u($ecole['ceb'] . " - " . $ecole['ville']), 0, 1, 'C');
            $this->Ln(2);
            $this->SetFont('Times', 'I', 10);
            $this->Cell(0, 5, u("Année Scolaire : " . $annee_active['libelle']), 0, 1, 'C');

            $this->Line(10, $this->GetY() + 2, $this->GetPageWidth() - 10, $this->GetY() + 2);
            $this->Ln(10);
            
            $this->SetFont('Arial', 'B', 14);
            $title = "RÉCAPITULATIF DES NOTES : " . ($types_eval_lib[$type_eval] ?? $type_eval);
            $this->Cell(0, 10, u($title), 1, 1, 'C');
            
            $this->SetFont('Arial', 'B', 11);
            $this->Cell(0, 8, u("Classe : " . $classe['niveau'] . ' ' . $classe['section'] . " | " . $trimestres_lib[$trimestre]), 0, 1, 'L');
            
            $filter_text = "Filtre : ";
            if ($filter == 'success') $filter_text .= "Élèves ayant la moyenne";
            elseif ($filter == 'failure') $filter_text .= "Élèves n'ayant pas la moyenne";
            else $filter_text .= "Tous les élèves";
            
            $this->SetFont('Arial', 'I', 10);
            $this->Cell(0, 6, u($filter_text), 0, 1, 'L');
            $this->Ln(5);
        } else {
            $this->SetY(10); // Resserrer la marge sur les pages suivantes
        }
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

// Orientation Paysage si beaucoup de matières
$orientation = (count($matieres_list) > 6) ? 'L' : 'P';
$pdf = new PDF($orientation, 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();

// En-tête du tableau
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetFillColor(230, 230, 230);

$w_nom = ($orientation == 'L') ? 60 : 45;
$w_total = 15;
$w_moy = 15;
$w_notes = ($orientation == 'L') ? (277 - $w_nom - $w_total - $w_moy) / count($matieres_list) : (190 - $w_nom - $w_total - $w_moy) / count($matieres_list);

$pdf->Cell($w_nom, 10, u("NOM ET PRÉNOMS"), 1, 0, 'L', true);
foreach ($matieres_list as $m) {
    // Tronquer le nom de la matière si trop long
    $lib = $m['libelle'];
    if (strlen($lib) > 10) $lib = substr($lib, 0, 8) . '.';
    $pdf->Cell($w_notes, 10, u($lib), 1, 0, 'C', true);
}
$pdf->Cell($w_total, 10, u("TOT."), 1, 0, 'C', true);
$pdf->Cell($w_moy, 10, u("MOY."), 1, 1, 'C', true);

// Données
$pdf->SetFont('Arial', '', 8);
foreach ($final_list as $eleve) {
    $pdf->Cell($w_nom, 7, u(strtoupper($eleve['nom']) . ' ' . $eleve['prenoms']), 1);
    
    foreach ($matieres_list as $m) {
        $note = $notes_data[$eleve['id']][$m['id']] ?? null;
        $txt = ($note !== null) ? number_format($note, 2) : '-';
        
        // Couleur rouge si en dessous de la moyenne de la matière
        if ($note !== null && $note < ($m['sur_combien'] / 2)) {
            $pdf->SetTextColor(200, 0, 0);
        } else {
            $pdf->SetTextColor(0, 0, 0);
        }
        
        $pdf->Cell($w_notes, 7, $txt, 1, 0, 'C');
    }
    
    // Moyenne et Total en GRAS
    $pdf->SetFont('Arial', 'B', 8); 
    
    // Total column
    $moy = $eleve['moyenne'];
    $tot = $eleve['total_points'];
    if ($moy !== null) {
        $pdf->Cell($w_total, 7, number_format($tot, 2), 1, 0, 'C');
        
        if ($moy < $seuil) $pdf->SetTextColor(200, 0, 0);
        $pdf->Cell($w_moy, 7, number_format($moy, 2), 1, 1, 'C');
    } else {
        $pdf->Cell($w_total, 7, '-', 1, 0, 'C');
        $pdf->Cell($w_moy, 7, '-', 1, 1, 'C');
    }
    $pdf->SetFont('Arial', '', 8); 
    $pdf->SetTextColor(0, 0, 0);
}

$pdf->Output('I', 'Notes_' . $classe['niveau'] . '_' . $classe['section'] . '.pdf');

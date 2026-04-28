<?php
require 'session_check.php';
require 'config/db.php';
require 'fpdf186/fpdf.php';

if (!isset($_GET['eleve_id']) || !isset($_GET['trimestre'])) {
    die("Erreur: Données manquantes.");
}
$eleve_id = (int)$_GET['eleve_id'];
$trimestre = (int)$_GET['trimestre'];
$trimestres_lib = ['1' => 'PREMIER TRIMESTRE', '2' => 'DEUXIEME TRIMESTRE', '3' => 'TROISIEME TRIMESTRE'];

// --- 1. RÉCUPÉRATION DES DONNÉES (AJUSTÉE POUR ARCHIVES) ---
try {
    $annee_active = $annee_scolaire_info; 
    if(!$annee_active) die("Pas d'année active ou sélectionnée");

    if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
        $stmt_ecole = $pdo->prepare('SELECT * FROM ecole_info WHERE ecole_id = ? LIMIT 1');
        $stmt_ecole->execute([(int)($_SESSION['ecole_id'] ?? 1)]);
        $ecole = $stmt_ecole->fetch();
    } else {
        $ecole = $pdo->query('SELECT * FROM ecole_info WHERE id = 1')->fetch();
    }
    if(!$ecole) $ecole = ['nom_ecole' => 'ÉCOLE PRIMAIRE', 'ceb' => '', 'ville' => 'Ouagadougou', 'logo_path' => ''];

    $stmt_eleve = $pdo->prepare('SELECT * FROM eleves WHERE id = ?');
    $stmt_eleve->execute([$eleve_id]);
    $eleve = $stmt_eleve->fetch();

    // Récupérer la classe de l'élève POUR L'ANNÉE SÉLECTIONNÉE (via Inscriptions)
    $stmt_cl_hist = $pdo->prepare('
        SELECT c.*, e.nom as ens_nom, e.prenoms as ens_prenoms 
        FROM inscriptions i 
        JOIN classes c ON i.classe_id = c.id 
        LEFT JOIN enseignants e ON c.enseignant_id = e.id 
        WHERE i.eleve_id = ? AND i.annee_id = ?
    ');
    $stmt_cl_hist->execute([$eleve_id, $selected_annee_id]);
    $classe = $stmt_cl_hist->fetch();

    if (!$classe) die("L'élève n'était pas inscrit pour cette année scolaire.");

    // Effectif de la classe cette année-là
    $stmt_eff = $pdo->prepare('SELECT COUNT(*) FROM inscriptions WHERE classe_id = ? AND annee_id = ?');
    $stmt_eff->execute([$classe['id'], $selected_annee_id]);
    $effectif_classe = $stmt_eff->fetchColumn();

} catch (Exception $e) { die("Erreur BDD: " . $e->getMessage()); }

// --- 2. FONCTION DE CALCUL (UNIQUE POUR TOUS) ---
function getNoteComposition($pdo, $eid, $mid, $tri, $aid) {
    // On ne cherche QUE la note de COMPOSITION
    $sql = "SELECT note FROM notes 
            WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? 
            AND type_evaluation='Composition'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$eid, $mid, $tri, $aid]);
    return $stmt->fetchColumn(); // Retourne la note ou false
}

// --- 3. CALCUL DES RÉSULTATS DE L'ÉLÈVE ---
$stmt_mat = $pdo->prepare('SELECT * FROM matieres WHERE niveau = ? ORDER BY libelle');
$stmt_mat->execute([$classe['niveau']]);
$matieres = $stmt_mat->fetchAll();

$bulletin_lignes = [];
$total_pts_pond = 0;
$total_coef = 0;
$total_points_brut = 0;
$total_max_brut = 0;

$is_cm = in_array($classe['niveau'], ['CM1', 'CM2']);

foreach($matieres as $m) {
    // EXCLUSION CM2 : Epreuve Physique / Sport sauf pour CEP
    if ($classe['niveau'] == 'CM2' && (stripos($m['libelle'], 'Physique') !== false || stripos($m['libelle'], 'Sport') !== false)) {
        continue;
    }
    $note = getNoteComposition($pdo, $eleve_id, $m['id'], $trimestre, $annee_active['id']);
    $base = (float)$m['sur_combien']; // 10 ou 20
    
    // Règle Coef
    $coef = 1.0;
    if ($is_cm && $base > 10) {
        $coef = 2.0;
    }

    if ($note !== false) {
        $appreciation = '';
        // Appréciation ramenée sur 10
        $note_10 = ($note / $base) * 10; 
        if ($note_10 >= 10) $appreciation = 'Très bien';
        elseif ($note_10 >= 7) $appreciation = 'Bien';
        elseif ($note_10 >= 6) $appreciation = 'Assez bien';
        elseif ($note_10 >= 5) $appreciation = 'Passable';
        else $appreciation = 'Insuffisant';

        $bulletin_lignes[] = [
            'matiere' => $m['libelle'],
            'base' => $base,
            'note' => $note,
            'appr' => $appreciation
        ];
        $total_pts_pond += ($note_10 * $coef);
        $total_coef += $coef;
        $total_points_brut += $note;
    } else {
        // Pas de note saisie en compo
        $bulletin_lignes[] = ['matiere' => $m['libelle'], 'base' => $base, 'note' => '-', 'appr' => '-'];
    }
    $total_max_brut += $base;
}

// CALCUL DE LA MOYENNE SUR 10
$moyenne_10 = ($total_coef > 0) ? $total_pts_pond / $total_coef : 0;



// --- 4. CALCUL DU RANG (Sur toute la classe POUR L'ANNÉE SÉLECTIONNÉE) ---
$moyennes_classe = [];
$stmt_camarades = $pdo->prepare('
    SELECT e.id 
    FROM eleves e 
    JOIN inscriptions i ON e.id = i.eleve_id 
    WHERE i.classe_id = ? AND i.annee_id = ? AND e.statut IN ("Actif", "Diplômé", "Redoublant")
');
$stmt_camarades->execute([$classe['id'], $selected_annee_id]);
$camarades = $stmt_camarades->fetchAll(PDO::FETCH_COLUMN);

foreach($camarades as $cid) {
    $pts_p = 0; $coef_p = 0;
    foreach($matieres as $m) {
        // EXCLUSION CM2
        if ($classe['niveau'] == 'CM2' && (stripos($m['libelle'], 'Physique') !== false || stripos($m['libelle'], 'Sport') !== false)) {
            continue;
        }
        $n = getNoteComposition($pdo, $cid, $m['id'], $trimestre, $annee_active['id']);
        $b = (float)$m['sur_combien'];
        $c = ($is_cm && $b > 10) ? 2.0 : 1.0;
        if($n !== false) { 
            $n_10 = ($n / $b) * 10;
            $pts_p += ($n_10 * $c);
            $coef_p += $c;
        }
    }
    $moyennes_classe[$cid] = ($coef_p > 0) ? $pts_p / $coef_p : 0;
}


arsort($moyennes_classe); // Tri décroissant
$rang_eleve = array_search($eleve_id, array_keys($moyennes_classe)) + 1;
$moyenne_premier = !empty($moyennes_classe) ? max($moyennes_classe) : 0;
$moyenne_dernier = !empty($moyennes_classe) ? min($moyennes_classe) : 0;
$moyenne_general_classe = !empty($moyennes_classe) ? array_sum($moyennes_classe) / count($moyennes_classe) : 0;


// -------------------------------------------------------------------
// --- 5. GÉNÉRATION DU PDF ---
// -------------------------------------------------------------------
function u($str) { return mb_convert_encoding($str, 'ISO-8859-1', 'UTF-8'); }

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 10);

// --- EN-TÊTE ---
if (!empty($ecole['logo_path']) && file_exists($ecole['logo_path'])) {
    $pdf->Image($ecole['logo_path'], 12, 12, 25); 
}

// Embleme BF (Centré)
$pdf->Image('public/img/embleme_bf.png', 95, 8, 22); // X=95, Y=8, W=22

$pdf->SetFont('Times', 'B', 11);
$pdf->SetY(32); 
$pdf->Cell(0, 5, u("MINISTÈRE DE L'ÉDUCATION NATIONALE"), 0, 1, 'C');
$pdf->SetFont('Times', '', 10);
$pdf->Cell(0, 5, u("BURKINA FASO"), 0, 1, 'C');
$pdf->Cell(0, 5, u("La Patrie ou La Mort, Nous Vaincrons"), 0, 1, 'C');
$pdf->Ln(3);

$pdf->SetFont('Times', 'B', 13);
$pdf->Cell(0, 7, u(strtoupper($ecole['nom_ecole'])), 0, 1, 'C');
$pdf->SetFont('Times', '', 10);
$pdf->Cell(0, 5, u($ecole['ceb'] . " - " . $ecole['ville']), 0, 1, 'C');
$pdf->Ln(2);
$pdf->SetFont('Times', 'I', 10);
$pdf->Cell(0, 5, u("Année Scolaire : " . $annee_active['libelle']), 0, 1, 'C');

$pdf->Line(10, 50, 200, 50);
$pdf->Ln(5);

// --- TITRE ---
$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell(0, 7, u("BULLETIN DE NOTES DU " . $trimestres_lib[$trimestre]), 1, 1, 'C');
$pdf->Ln(3);

// --- INFO ÉLÈVE ---
$y_info = $pdf->GetY();
$pdf->SetFillColor(245, 245, 245);
$pdf->Rect(10, $y_info, 190, 22, 'F');
$pdf->Rect(10, $y_info, 190, 22);

$pdf->SetXY(15, $y_info + 5);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(25, 6, u("Nom :"), 0, 0); 
$pdf->SetFont('Arial', '', 11); $pdf->Cell(70, 6, u(strtoupper($eleve['nom'])), 0, 0);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(25, 6, u("Classe :"), 0, 0);
$pdf->SetFont('Arial', '', 11); $pdf->Cell(50, 6, u($classe['niveau'] . ' ' . $classe['section']), 0, 1);

$pdf->SetX(15);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(25, 6, u("Prénoms :"), 0, 0);
$pdf->SetFont('Arial', '', 11); $pdf->Cell(70, 6, u($eleve['prenoms']), 0, 0);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(25, 6, u("Effectif :"), 0, 0);
$pdf->SetFont('Arial', '', 11); $pdf->Cell(50, 6, $effectif_classe . u(" Élèves"), 0, 1);

$pdf->SetX(15);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(25, 6, u("Matricule :"), 0, 0);
$pdf->SetFont('Arial', '', 11); $pdf->Cell(70, 6, u($eleve['matricule']), 0, 1);

$pdf->Ln(3);

// --- TABLEAU NOTES ---
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(220, 220, 220);

$w_mat = 90; $w_note = 30; $w_sur = 20; $w_appr = 50;
$pdf->Cell($w_mat, 8, u("DISCIPLINES"), 1, 0, 'L', true);
$pdf->Cell($w_note, 8, u("NOTE COMPO"), 1, 0, 'C', true);
$pdf->Cell($w_sur, 8, u("SUR"), 1, 0, 'C', true);
$pdf->Cell($w_appr, 8, u("APPRÉCIATION"), 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 9);

foreach($bulletin_lignes as $l) {
    $pdf->Cell($w_mat, 6, u($l['matiere']), 1);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell($w_note, 6, ($l['note'] === '-') ? '-' : number_format($l['note'], 2), 1, 0, 'C');
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell($w_sur, 6, $l['base'], 1, 0, 'C');
    $pdf->Cell($w_appr, 6, u($l['appr']), 1, 1, 'C');
}

$pdf->Ln(1);
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(240, 240, 240);
$pdf->Cell($w_mat, 7, u("TOTAL DES POINTS"), 1, 0, 'L', true);
$pdf->Cell($w_note, 7, number_format($total_points_brut, 2), 1, 0, 'C', true);
$pdf->Cell($w_sur, 7, "/ " . number_format($total_max_brut, 0), 1, 0, 'C', true);
$pdf->Cell($w_appr, 7, "", 1, 1, 'C', true);

$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(230, 230, 230);
$pdf->Cell($w_mat, 7, "MOYENNE", 1, 0, 'L', true);
$pdf->Cell($w_note, 7, number_format($moyenne_10, 2), 1, 0, 'C', true);
$pdf->Cell($w_sur, 7, "/ 10", 1, 0, 'C', true);
$pdf->Cell($w_appr, 7, "", 1, 1, 'C', true);


$pdf->Ln(4);

// --- RÉSULTATS ---
$pdf->SetFont('Arial', '', 9);
$pdf->SetFillColor(255, 255, 255);
$y_res = $pdf->GetY();

// Cadre gauche
$pdf->Rect(10, $y_res, 90, 28);
$pdf->SetXY(12, $y_res + 2);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(86, 7, u("MOYENNE TRIMESTRIELLE"), 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 14);
$pdf->SetX(12);
$pdf->Cell(86, 8, number_format($moyenne_10, 2) . " / 10", 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetX(12);
$pdf->Cell(86, 7, u("RANG : " . $rang_eleve . ($rang_eleve==1?'er':'e') . " / " . $effectif_classe), 0, 1, 'C');

// Cadre droite
$pdf->Rect(110, $y_res, 90, 28);
$pdf->SetXY(112, $y_res + 3);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(86, 5, u("Moyenne de la classe : " . number_format($moyenne_general_classe, 2)), 0, 1);
$pdf->SetX(112);
$pdf->Cell(86, 5, u("Plus forte moyenne : " . number_format($moyenne_premier, 2)), 0, 1);
$pdf->SetX(112);
$pdf->Cell(86, 5, u("Plus faible moyenne : " . number_format($moyenne_dernier, 2)), 0, 1);

$mention = "";
if ($moyenne_10 >= 10) $mention = "Très bien";
elseif ($moyenne_10 >= 7) $mention = "Bien";
elseif ($moyenne_10 >= 6) $mention = "Assez bien";
elseif ($moyenne_10 >= 5) $mention = "Passable";
else $mention = "Insuffisant";

$pdf->SetX(112);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(86, 6, u("Appréciation Générale : " . $mention), 0, 1);

// --- BLOC TRIMESTRE 3 : MOYENNE ANNUELLE ET DÉCISION (hors CM2) ---
$niveau_actuel_pdf = $classe['niveau'] ?? '';
$is_cm2_pdf = (stripos($niveau_actuel_pdf, 'CM2') !== false);
if ($trimestre == 3 && !$is_cm2_pdf) {
    // Calcul de la moyenne annuelle
    $moy_t = [];
    for ($tt = 1; $tt <= 3; $tt++) {
        $stmt_moy = $pdo->prepare("
            SELECT AVG(n.note / n.note_sur * 10) as moy
            FROM notes n
            WHERE n.eleve_id = ? AND n.trimestre = ? AND n.annee_scolaires_id = ? AND n.type_evaluation = 'Composition'
        ");
        $stmt_moy->execute([$eleve_id, $tt, $selected_annee_id]);
        $r = $stmt_moy->fetch();
        if ($r && $r['moy'] !== null) $moy_t[$tt] = (float)$r['moy'];
    }
    $moyenne_annuelle = (count($moy_t) == 3) ? array_sum($moy_t) / 3 : null;

    // Décision de passage
    $cycles = ['CP1'=>'CP2', 'CP2'=>'CE1', 'CE1'=>'CE2', 'CE2'=>'CM1', 'CM1'=>'CM2'];
    $classe_suivante = $cycles[$niveau_actuel_pdf] ?? null;

    $pdf->Ln(5);
    $y_ann = $pdf->GetY();
    
    // Cadre Moyenne Annuelle
    $pdf->Rect(10, $y_ann, 90, 25);
    $pdf->SetXY(12, $y_ann + 3);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(86, 8, u("MOYENNE ANNUELLE"), 0, 1, 'C');
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetX(12);
    if ($moyenne_annuelle !== null) {
        $pdf->Cell(86, 10, number_format($moyenne_annuelle, 2) . " / 10", 0, 1, 'C');
    } else {
        $pdf->SetFont('Arial', 'I', 12);
        $pdf->Cell(86, 10, u("En attente"), 0, 1, 'C');
    }

    // Cadre Décision
    $pdf->Rect(110, $y_ann, 90, 25);
    $pdf->SetXY(112, $y_ann + 3);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(86, 8, u("DÉCISION"), 0, 1, 'C');
    $pdf->SetX(112);
    $pdf->SetFont('Arial', 'B', 14);
    if ($moyenne_annuelle !== null && $moyenne_annuelle >= 5 && $classe_suivante) {
        $pdf->Cell(86, 10, u("Passe en Classe de " . $classe_suivante), 0, 1, 'C');
    } elseif ($moyenne_annuelle !== null && $moyenne_annuelle < 5) {
        $pdf->Cell(86, 10, u("Redouble"), 0, 1, 'C');
    } else {
        $pdf->SetFont('Arial', 'I', 12);
        $pdf->Cell(86, 10, u("—"), 0, 1, 'C');
    }

    $pdf->SetY($y_ann + 27);
}

$pdf->SetFont('Arial', 'U', 10);
$pdf->Cell(65, 5, u("L'Enseignant(e)"), 0, 0, 'C');
$pdf->Cell(65, 5, u("Le Parent"), 0, 0, 'C');
$pdf->Cell(60, 5, u($ecole['titre_directeur'] ?? 'Le Directeur'), 0, 1, 'C');

$pdf->SetFont('Arial', '', 9);
$pdf->Ln(5);
$pdf->Cell(65, 5, u($classe['ens_prenoms'] . ' ' . $classe['ens_nom']), 0, 0, 'C');
$pdf->Cell(65, 5, "", 0, 0, 'C');
$pdf->Cell(60, 5, u("Ouagadougou, le " . date('d/m/Y')), 0, 1, 'C');

$pdf->Output('I', 'Bulletin_' . $eleve['matricule'] . '.pdf');
?>

<?php
ob_start();
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require 'session_check.php';
require 'config/db.php';
require 'fpdf186/fpdf.php';

if (!isset($_GET['classe_id'])) {
    die("Erreur: Aucune classe selectionnee.");
}
$classe_id_sel = (int)$_GET['classe_id'];

$eb_sel = $_GET['eb'] ?? 'EB1';
$eb_allowed = ['EB1', 'EB2', 'EB3'];
if (!in_array($eb_sel, $eb_allowed, true)) {
    $eb_sel = 'EB1';
}

// Annee active
$annee_id = (int)($selected_annee_id ?? 0);
$sql_annee = 'SELECT * FROM annees_scolaires WHERE id = ?';
$params_annee = [$annee_id];
$sql_annee .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_annee, $ecole_id);
$stmt_annee = $pdo->prepare($sql_annee);
$stmt_annee->execute($params_annee);
$annee_active = $stmt_annee->fetch();
if (!$annee_active) die("Erreur: Aucune annee active.");

// Infos ecole
$ecole = [];
if (table_has_column($pdo, 'ecole_info', 'ecole_id')) {
    $stmt_ecole = $pdo->prepare('SELECT * FROM ecole_info WHERE ecole_id = ? LIMIT 1');
    $stmt_ecole->execute([$ecole_id]);
    $ecole = $stmt_ecole->fetch();
} else {
    $stmt_ecole = $pdo->query('SELECT * FROM ecole_info WHERE id = 1');
    $ecole = $stmt_ecole->fetch();
}
if (!$ecole) $ecole = ['nom_ecole' => 'ECOLE PRIMAIRE', 'ceb' => 'CEB', 'ville' => 'Ouagadougou', 'logo_path' => ''];

// Infos classe
$sql_classe = 'SELECT c.*, e.nom, e.prenoms
     FROM classes c LEFT JOIN enseignants e ON c.enseignant_id = e.id
     WHERE c.id = ? AND c.annee_scolaires_id = ?';
$params_classe = [$classe_id_sel, $annee_active['id']];
$sql_classe .= tenant_scope_sql('c', 'classes', $params_classe, $ecole_id);
$stmt_classe = $pdo->prepare($sql_classe);
$stmt_classe->execute($params_classe);
$classe_info = $stmt_classe->fetch();
if (!$classe_info || $classe_info['niveau'] != 'CM2') die("Erreur: Classe introuvable ou non-CM2.");

// Eleves
$stmt_eleves = $pdo->prepare(
    'SELECT id, matricule, nom, prenoms
     FROM eleves
     WHERE classe_id = ? AND statut IN ("Actif", "Diplômé", "Redoublant")
     ORDER BY nom, prenoms'
);
$stmt_eleves->execute([$classe_id_sel]);
$eleves_list = $stmt_eleves->fetchAll();

function u($text) {
    if ($text === null) return '';
    return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
}

function getMoyenneEvaluation($pdo, $eleve_id, $type_eval, $annee_id) {
    $sql = "SELECT n.note, n.note_sur, m.sur_combien as matiere_sur
            FROM notes n
            JOIN matieres m ON n.matiere_id = m.id
            WHERE n.eleve_id = ? AND n.type_evaluation = ? AND n.annee_scolaires_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$eleve_id, $type_eval, $annee_id]);
    $notes = $stmt->fetchAll();

    if (empty($notes)) return null;

    $total_pts_pond = 0;
    $total_coef = 0;
    foreach ($notes as $n) {
        $note = (float)$n['note'];
        $sur_pour_coef = (float)$n['matiere_sur'];
        $coef = ($sur_pour_coef > 10) ? 2.0 : 1.0;
        if ((float)$n['note_sur'] <= 0) continue;
        $note_10 = ($note / (float)$n['note_sur']) * 10;
        $total_pts_pond += ($note_10 * $coef);
        $total_coef += $coef;
    }

    return ($total_coef > 0) ? $total_pts_pond / $total_coef : null;
}

$reussites = [];
foreach ($eleves_list as $el) {
    $moy = getMoyenneEvaluation($pdo, $el['id'], $eb_sel, $annee_active['id']);
    if ($moy !== null && $moy >= 5) {
        $reussites[] = [
            'matricule' => $el['matricule'],
            'nom' => $el['nom'],
            'prenoms' => $el['prenoms'],
            'moyenne' => $moy
        ];
    }
}

// PDF
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetMargins(10, 10, 10);

// En-tete
$pdf->Image('public/img/embleme_bf.png', 95, 8, 22);
$pdf->SetFont('Times', 'B', 10);
$pdf->SetY(32);
$pdf->Cell(0, 5, u("Ministere de l'Education Nationale"), 0, 1, 'C');
$pdf->SetFont('Times', '', 9);
$pdf->Cell(0, 5, u("BURKINA FASO - La Patrie ou La Mort, Nous Vaincrons"), 0, 1, 'C');
$pdf->Ln(2);

$pdf->SetFont('Times', 'B', 14);
$pdf->Cell(0, 7, u(strtoupper($ecole['nom_ecole'])), 0, 1, 'C');
$pdf->SetFont('Times', '', 11);
$pdf->Cell(0, 5, u($ecole['ceb'] . " - " . $ecole['ville']), 0, 1, 'C');
$pdf->Ln(4);

$pdf->SetFont('Times', 'I', 10);
$pdf->Cell(0, 5, u("Annee Scolaire : " . $annee_active['libelle']), 0, 1, 'C');
$pdf->Line(10, 45, 200, 45);

// Titre
$pdf->Ln(8);
$pdf->SetFont('Times', 'B', 14);
$pdf->Cell(0, 8, u("LISTE DES CANDIDATS AYANT REUSSI " . $eb_sel), 0, 1, 'C');
$pdf->SetFont('Times', 'B', 11);
$pdf->Cell(0, 6, u("Classe : " . $classe_info['niveau'] . ' - ' . $classe_info['section']), 0, 1, 'C');
$pdf->Ln(4);

// Tableau
$pdf->SetFont('Times', 'B', 10);
$pdf->SetFillColor(230, 230, 230);
$w_num = 10; $w_mat = 30; $w_nom = 70; $w_pren = 60; $w_moy = 20;
$pdf->Cell($w_num, 8, u("N°"), 1, 0, 'C', true);
$pdf->Cell($w_mat, 8, u("Matricule"), 1, 0, 'C', true);
$pdf->Cell($w_nom, 8, u("Nom"), 1, 0, 'C', true);
$pdf->Cell($w_pren, 8, u("Prenoms"), 1, 0, 'C', true);
$pdf->Cell($w_moy, 8, u("Moy."), 1, 1, 'C', true);

$pdf->SetFont('Times', '', 10);
$i = 1;
foreach ($reussites as $el) {
    $pdf->Cell($w_num, 7, $i++, 1, 0, 'C');
    $pdf->Cell($w_mat, 7, u($el['matricule']), 1, 0, 'C');
    $pdf->Cell($w_nom, 7, u($el['nom']), 1, 0, 'L');
    $pdf->Cell($w_pren, 7, u($el['prenoms']), 1, 0, 'L');
    $pdf->Cell($w_moy, 7, number_format($el['moyenne'], 2), 1, 1, 'C');
}

$pdf->Ln(10);
$pdf->SetFont('Times', 'B', 11);
$pdf->Cell(95, 7, u("L'Enseignant(e)"), 0, 0, 'C');
$pdf->Cell(95, 7, u("Le Directeur"), 0, 1, 'C');
$pdf->Ln(12);
$pdf->SetFont('Times', '', 11);
$pdf->Cell(95, 7, u($classe_info['prenoms'].' '.$classe_info['nom']), 0, 0, 'C');
$pdf->Cell(95, 7, u("Fait a ".$ecole['ville'].", le ".date('d/m/Y')), 0, 1, 'C');

if (ob_get_length()) {
    ob_clean();
}
$pdf->Output('I', 'Liste_Reussite_' . $eb_sel . '.pdf');

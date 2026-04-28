<?php
require 'session_check.php';
require 'config/db.php';
require 'fpdf186/fpdf.php';

// --- 1. VÉRIFICATION ---
if (!isset($_GET['eleve_id'])) die("Erreur: Aucun élève.");
$eleve_id = (int)$_GET['eleve_id'];

// 1a. Année
$annee_id = (int)($selected_annee_id ?? 0);
$sql_annee = 'SELECT * FROM annees_scolaires WHERE id = ?';
$params_annee = [$annee_id];
$sql_annee .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_annee, $ecole_id);
$stmt_annee = $pdo->prepare($sql_annee);
$stmt_annee->execute($params_annee);
$annee_active = $stmt_annee->fetch();

// 1b. Infos École (DYNAMIQUE)
$ecole = [];
if (table_has_column($pdo, 'ecole_info', 'ecole_id')) {
    $stmt_ecole = $pdo->prepare('SELECT * FROM ecole_info WHERE ecole_id = ? LIMIT 1');
    $stmt_ecole->execute([$ecole_id]);
    $ecole = $stmt_ecole->fetch();
} else {
    $stmt_ecole = $pdo->query('SELECT * FROM ecole_info WHERE id = 1');
    $ecole = $stmt_ecole->fetch();
}
if(!$ecole) $ecole = ['nom_ecole' => 'ÉCOLE PRIMAIRE', 'ceb' => 'CEB', 'ville' => 'Ouagadougou', 'logo_path' => ''];

// 1c. Infos Élève
$sql_eleve = 'SELECT * FROM eleves WHERE id = ?';
$params_eleve = [$eleve_id];
if (table_has_column($pdo, 'eleves', 'ecole_id')) {
    $sql_eleve .= ' AND ecole_id = ?';
    $params_eleve[] = $ecole_id;
}
$stmt_eleve = $pdo->prepare($sql_eleve);
$stmt_eleve->execute($params_eleve);
$eleve = $stmt_eleve->fetch();
if (!$eleve) {
    die("Erreur: Ã‰lÃ¨ve introuvable.");
}

// 1d. Infos Classe
$sql_classe = 'SELECT niveau, section FROM classes WHERE id = ?';
$params_classe = [$eleve['classe_id']];
$sql_classe .= tenant_scope_sql('classes', 'classes', $params_classe, $ecole_id);
$stmt_classe = $pdo->prepare($sql_classe);
$stmt_classe->execute($params_classe);
$classe = $stmt_classe->fetch();
if (!$classe) {
    die("Erreur: Classe introuvable.");
}

function u($text) { return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8'); }

// --- 2. GÉNÉRATION PDF ---
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetMargins(20, 15, 20);

// --- EN-TÊTE ---
// Embleme BF (Centré)
$pdf->Image('public/img/embleme_bf.png', 95, 10, 22);

$pdf->SetFont('Times', 'B', 11);
$pdf->SetY(32);
$pdf->Cell(0, 5, u("Ministère de l'Éducation Nationale"), 0, 1, 'C');
$pdf->SetFont('Times', '', 10);
$pdf->Cell(0, 5, u("BURKINA FASO - La Patrie ou La Mort, Nous Vaincrons"), 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('Times', 'B', 14);
$pdf->Cell(0, 7, u(strtoupper($ecole['nom_ecole'])), 0, 1, 'C');
$pdf->SetFont('Times', '', 11);
$pdf->Cell(0, 5, u($ecole['ceb'] . " - " . $ecole['ville']), 0, 1, 'C');
$pdf->Ln(5);
$pdf->Line(20, 50, 190, 50);

// --- TITRE ---
$pdf->Ln(15);
$pdf->SetFont('Times', 'B', 16);
$pdf->Cell(0, 10, u("FICHE D'INSCRIPTION AU CEP"), 0, 1, 'C');
$pdf->SetFont('Times', 'I', 12);
$pdf->Cell(0, 8, u("Session " . date('Y')), 0, 1, 'C');
$pdf->Ln(10);

// --- PHOTO & INFOS ---
$y_start = $pdf->GetY();
$x_photo = 150; 

// Cadre photo
if (!empty($eleve['photo_path']) && file_exists($eleve['photo_path'])) {
    $pdf->Image($eleve['photo_path'], $x_photo, $y_start, 35, 45);
} else {
    $pdf->Rect($x_photo, $y_start, 35, 45);
    $pdf->SetXY($x_photo, $y_start + 20);
    $pdf->SetFont('Times', '', 9);
    $pdf->Cell(35, 5, "PHOTO", 0, 0, 'C');
}

// Liste des infos
$pdf->SetXY(20, $y_start);
$pdf->SetFont('Times', '', 13);
$h = 9; // Hauteur ligne

$pdf->SetFont('Times', 'B', 13); $pdf->Cell(50, $h, u("MATRICULE :"), 0, 0);
$pdf->SetFont('Times', '', 13);  $pdf->Cell(0, $h, u($eleve['matricule']), 0, 1);

$pdf->SetFont('Times', 'B', 13); $pdf->Cell(50, $h, u("CLASSE :"), 0, 0);
$pdf->SetFont('Times', '', 13);  $pdf->Cell(0, $h, u($classe['niveau'] . ' ' . $classe['section']), 0, 1);
$pdf->Ln(2);

$pdf->SetFont('Times', 'B', 13); $pdf->Cell(50, $h, u("NOM :"), 0, 0);
$pdf->SetFont('Times', '', 13);  $pdf->Cell(0, $h, u($eleve['nom']), 0, 1);

$pdf->SetFont('Times', 'B', 13); $pdf->Cell(50, $h, u("PRÉNOM(S) :"), 0, 0);
$pdf->SetFont('Times', '', 13);  $pdf->Cell(0, $h, u($eleve['prenoms']), 0, 1);

$pdf->SetFont('Times', 'B', 13); $pdf->Cell(50, $h, u("SEXE :"), 0, 0);
$pdf->SetFont('Times', '', 13);  $pdf->Cell(0, $h, u($eleve['sexe']=='M'?'Masculin':'Féminin'), 0, 1);

$pdf->SetFont('Times', 'B', 13); $pdf->Cell(50, $h, u("NÉ(E) LE :"), 0, 0);
$pdf->SetFont('Times', '', 13);  $pdf->Cell(0, $h, date('d/m/Y', strtotime($eleve['date_naissance'])), 0, 1);

$pdf->SetFont('Times', 'B', 13); $pdf->Cell(50, $h, u("À (LIEU) :"), 0, 0);
$pdf->SetFont('Times', '', 13);  $pdf->Cell(0, $h, u($eleve['lieu_naissance']), 0, 1);

$pdf->Ln(5);
$pdf->SetFont('Times', 'B', 13); $pdf->Cell(50, $h, u("TUTEUR :"), 0, 0);
$pdf->SetFont('Times', '', 13);  $pdf->Cell(0, $h, u($eleve['nom_tuteur']), 0, 1);

// --- PIED DE PAGE ---
$pdf->Ln(25);
$pdf->SetFont('Times', '', 12);
$pdf->Cell(0, 7, u("Fait à ".$ecole['ville'].", le " . date('d/m/Y')), 0, 1, 'R');
$pdf->Ln(10);

$pdf->Cell(90, 7, u("Signature du Tuteur"), 0, 0, 'C');
$pdf->Cell(90, 7, u("Signature du Directeur"), 0, 1, 'C');

$pdf->Output('I', 'Fiche_Individuelle.pdf');
?>

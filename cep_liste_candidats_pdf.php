<?php
require 'session_check.php';
require 'config/db.php';
require 'fpdf186/fpdf.php';

// --- 1. VÉRIFICATION DES PARAMÈTRES ---
if (!isset($_GET['classe_id'])) {
    die("Erreur: Aucune classe sélectionnée.");
}
$classe_id_sel = (int)$_GET['classe_id'];

// 1a. Récupérer l'année active
$annee_id = (int)($selected_annee_id ?? 0);
$sql_annee = 'SELECT * FROM annees_scolaires WHERE id = ?';
$params_annee = [$annee_id];
$sql_annee .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_annee, $ecole_id);
$stmt_annee = $pdo->prepare($sql_annee);
$stmt_annee->execute($params_annee);
$annee_active = $stmt_annee->fetch();
if (!$annee_active) die("Erreur: Aucune année active.");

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

// 1c. Récupérer les infos de la classe
$sql_classe = 'SELECT c.*, e.nom, e.prenoms 
     FROM classes c LEFT JOIN enseignants e ON c.enseignant_id = e.id 
     WHERE c.id = ? AND c.annee_scolaires_id = ?';
$params_classe = [$classe_id_sel, $annee_active['id']];
$sql_classe .= tenant_scope_sql('c', 'classes', $params_classe, $ecole_id);
$stmt_classe = $pdo->prepare($sql_classe);
$stmt_classe->execute($params_classe);
$classe_info = $stmt_classe->fetch();

if (!$classe_info || $classe_info['niveau'] != 'CM2') die("Erreur: Classe introuvable ou non-CM2.");

// 2. Récupérer les élèves
$stmt_eleves = $pdo->prepare(
    'SELECT matricule, nom, prenoms, sexe, date_naissance, lieu_naissance 
     FROM eleves WHERE classe_id = ? AND statut IN ("Actif", "Diplômé", "Redoublant") ORDER BY nom, prenoms'
);
$stmt_eleves->execute([$classe_id_sel]);
$eleves_list = $stmt_eleves->fetchAll();

// Helper pour accents
function u($text) { return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8'); }

// --- 3. GÉNÉRATION PDF (PAYSAGE) ---
$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetMargins(10, 10, 10);

// --- EN-TÊTE ---
// Embleme BF (Centré)
$pdf->Image('public/img/embleme_bf.png', 137, 8, 22); // Center for Landscape approx

$pdf->SetFont('Times', 'B', 10);
$pdf->SetY(32);
$pdf->Cell(0, 5, u("Ministère de l'Éducation Nationale"), 0, 1, 'C');
$pdf->SetFont('Times', '', 9);
$pdf->Cell(0, 5, u("BURKINA FASO - La Patrie ou La Mort, Nous Vaincrons"), 0, 1, 'C');
$pdf->Ln(2);

// Infos École Dynamiques
$pdf->SetFont('Times', 'B', 14);
$pdf->Cell(0, 7, u(strtoupper($ecole['nom_ecole'])), 0, 1, 'C');
$pdf->SetFont('Times', '', 11);
$pdf->Cell(0, 5, u($ecole['ceb'] . " - " . $ecole['ville']), 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('Times', 'I', 10);
$pdf->Cell(0, 5, u("Année Scolaire : " . $annee_active['libelle']), 0, 1, 'C');
$pdf->Line(10, 45, 287, 45); // Ligne séparatrice

// --- TITRE ---
$pdf->Ln(10);
$pdf->SetFont('Times', 'B', 16);
$pdf->Cell(0, 10, u("LISTE DES CANDIDATS AU CEP - SESSION " . date('Y')), 0, 1, 'C');
$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(0, 8, u("Classe : " . $classe_info['niveau'] . ' - ' . $classe_info['section']), 0, 1, 'C');
$pdf->Ln(5);

// --- TABLEAU ---
$pdf->SetFont('Times', 'B', 10);
$pdf->SetFillColor(230, 230, 230);

$w_num = 10; $w_mat = 30; $w_nom = 60; $w_pren = 75; $w_sexe = 15; $w_date = 35; $w_lieu = 52;

$pdf->Cell($w_num, 8, u("N°"), 1, 0, 'C', true);
$pdf->Cell($w_mat, 8, u("Matricule"), 1, 0, 'C', true);
$pdf->Cell($w_nom, 8, u("NOM"), 1, 0, 'C', true);
$pdf->Cell($w_pren, 8, u("Prénoms"), 1, 0, 'C', true);
$pdf->Cell($w_sexe, 8, u("Sexe"), 1, 0, 'C', true);
$pdf->Cell($w_date, 8, u("Date Naiss."), 1, 0, 'C', true);
$pdf->Cell($w_lieu, 8, u("Lieu Naiss."), 1, 1, 'C', true);

$pdf->SetFont('Times', '', 10);
$i = 1;
foreach ($eleves_list as $el) {
    $pdf->Cell($w_num, 7, $i++, 1, 0, 'C');
    $pdf->Cell($w_mat, 7, u($el['matricule']), 1, 0, 'C');
    $pdf->Cell($w_nom, 7, u($el['nom']), 1, 0, 'L');
    $pdf->Cell($w_pren, 7, u($el['prenoms']), 1, 0, 'L');
    $pdf->Cell($w_sexe, 7, u($el['sexe']), 1, 0, 'C');
    $pdf->Cell($w_date, 7, date('d/m/Y', strtotime($el['date_naissance'])), 1, 0, 'C');
    $pdf->Cell($w_lieu, 7, u($el['lieu_naissance']), 1, 1, 'L');
}

// --- SIGNATURES ---
$pdf->Ln(10);
$pdf->SetFont('Times', 'B', 12);
$pdf->Cell(140, 7, u("L'Enseignant(e)"), 0, 0, 'C');
$pdf->Cell(140, 7, u("Le Directeur"), 0, 1, 'C');
$pdf->Ln(15);
$pdf->SetFont('Times', '', 11);
$pdf->Cell(140, 7, u($classe_info['prenoms'].' '.$classe_info['nom']), 0, 0, 'C');
$pdf->Cell(140, 7, u("Fait à ".$ecole['ville'].", le ".date('d/m/Y')), 0, 1, 'C');

$pdf->Output('I', 'Liste_Candidats.pdf');
?>

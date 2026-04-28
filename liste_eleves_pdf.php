<?php
ob_start();
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require 'session_check.php';
require 'config/db.php';
require 'fpdf186/fpdf.php';

// --- 1. V�f�'â�,�°RIFICATION DES PARAM�f�'�<�?�TRES ---
if (!isset($_GET['classe_id'])) {
    die("Erreur: Aucune classe sélectionnée.");
}
$classe_id_sel = (int)$_GET['classe_id'];

// 1a. Récupérer l'année active
$stmt_annee = $pdo->query('SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1');
$annee_active = $stmt_annee->fetch();
if (!$annee_active) die("Erreur: Aucune année active.");

// 1b. Infos �f�'â�,�°cole (DYNAMIQUE)
$stmt_ecole = $pdo->query('SELECT * FROM ecole_info WHERE id = 1');
$ecole = $stmt_ecole->fetch();
if(!$ecole) $ecole = ['nom_ecole' => '�f�'â�,�°COLE PRIMAIRE', 'ceb' => 'CEB', 'ville' => 'Ouagadougou', 'logo_path' => ''];

// 1c. Récupérer les infos de la classe
$stmt_classe = $pdo->prepare(
    'SELECT c.*, e.nom, e.prenoms 
     FROM classes c LEFT JOIN enseignants e ON c.enseignant_id = e.id 
     WHERE c.id = ?'
);
$stmt_classe->execute([$classe_id_sel]);
$classe_info = $stmt_classe->fetch();

if (!$classe_info) die("Erreur: Classe introuvable.");

// 1d. Sécurité Enseignant : Ne voir que sa classe
if ($role == 'Enseignant' && $_SESSION['enseignant_id'] != $classe_info['enseignant_id']) {
    die("Accès non autorisé à cette classe.");
}

// 2. Récupérer les élèves
$stmt_eleves = $pdo->prepare('
    SELECT e.matricule, e.nom, e.prenoms, e.sexe, e.date_naissance, e.lieu_naissance, e.nom_tuteur, e.contact_tuteur 
    FROM eleves e
    JOIN inscriptions i ON e.id = i.eleve_id
    WHERE i.classe_id = ? AND e.statut IN ("Actif", "Redoublant") 
    ORDER BY e.nom, e.prenoms
');
$stmt_eleves->execute([$classe_id_sel]);
$eleves_list = $stmt_eleves->fetchAll();

// Helper pour accents (tolère null)
function u($text) {
    if ($text === null) return '';
    return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
}

// --- 3. G�f�'â�,�°N�f�'â�,�°RATION PDF (PORTRAIT) ---
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetMargins(10, 10, 10);

// --- EN-T�f�'�. TE ---
// Embleme BF (Centré)
$pdf->Image('public/img/embleme_bf.png', 95, 8, 22); // X=95, Y=8, W=22

$pdf->SetFont('Times', 'B', 10);
$pdf->SetY(32);
$pdf->Cell(0, 5, u("Ministère de l'�f�'â�,�°ducation Nationale"), 0, 1, 'C');
$pdf->SetFont('Times', '', 9);
$pdf->Cell(0, 5, u("BURKINA FASO - La Patrie ou La Mort, Nous Vaincrons"), 0, 1, 'C');
$pdf->Ln(2);

// Infos �f�'â�,�°cole Dynamiques
$pdf->SetFont('Times', 'B', 14);
$pdf->Cell(0, 7, u(strtoupper($ecole['nom_ecole'])), 0, 1, 'C');
$pdf->SetFont('Times', '', 11);
$pdf->Cell(0, 5, u($ecole['ceb'] . " - " . $ecole['ville']), 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('Times', 'I', 10);
$pdf->Cell(0, 5, u("Année Scolaire : " . $annee_active['libelle']), 0, 1, 'C');
$pdf->Line(10, 45, 200, 45); // Ligne séparatrice

// --- TITRE ---
$pdf->Ln(10);
$pdf->SetFont('Times', 'B', 16);
$pdf->Cell(0, 10, u("LISTE DES �f�'â�,�°L�f�'�<�?�VES"), 0, 1, 'C');
$pdf->SetFont('Times', 'B', 12);
$classe_titre = $classe_info['niveau'];
if (!empty($classe_info['section'])) {
    $classe_titre .= ' - ' . $classe_info['section'];
}
$pdf->Cell(0, 8, u("Classe : " . $classe_titre), 0, 1, 'C');
$pdf->SetFont('Times', '', 10);
$pdf->Cell(0, 6, u("Effectif : " . count($eleves_list) . " élèves"), 0, 1, 'C');
if ($classe_info['nom']) {
    $pdf->Cell(0, 6, u("Maître(sse) : " . $classe_info['prenoms'] . ' ' . $classe_info['nom']), 0, 1, 'C');
}
$pdf->Ln(5);

// --- TABLEAU ---
$pdf->SetFont('Times', 'B', 10);
$pdf->SetFillColor(230, 230, 230);

// Largeurs des colonnes
$w_num = 10;   // Numéro
$w_mat = 25;   // Matricule
$w_nom = 45;   // Nom
$w_pren = 45;  // Prénoms
$w_sexe = 15;  // Sexe
$w_date = 25;  // Date Naissance
$w_lieu = 35;  // Lieu Naissance
$w_tuteur = 35; // Tuteur

$pdf->Cell($w_num, 8, u("N�f�?s�,°"), 1, 0, 'C', true);
$pdf->Cell($w_mat, 8, u("Matricule"), 1, 0, 'C', true);
$pdf->Cell($w_nom, 8, u("NOM"), 1, 0, 'C', true);
$pdf->Cell($w_pren, 8, u("Prénoms"), 1, 0, 'C', true);
$pdf->Cell($w_sexe, 8, u("Sexe"), 1, 0, 'C', true);
$pdf->Cell($w_date, 8, u("Date Naiss."), 1, 0, 'C', true);
$pdf->Cell($w_lieu, 8, u("Lieu Naiss."), 1, 0, 'C', true);
$pdf->Cell($w_tuteur, 8, u("Tuteur"), 1, 1, 'C', true);

$pdf->SetFont('Times', '', 9);
$i = 1;
foreach ($eleves_list as $el) {
    $pdf->Cell($w_num, 7, $i++, 1, 0, 'C');
    $pdf->Cell($w_mat, 7, u($el['matricule']), 1, 0, 'C');
    $pdf->Cell($w_nom, 7, u($el['nom']), 1, 0, 'L');
    $pdf->Cell($w_pren, 7, u($el['prenoms']), 1, 0, 'L');
    $pdf->Cell($w_sexe, 7, u($el['sexe']), 1, 0, 'C');
    $pdf->Cell($w_date, 7, date('d/m/Y', strtotime($el['date_naissance'])), 1, 0, 'C');
    $pdf->Cell($w_lieu, 7, u($el['lieu_naissance']), 1, 0, 'L');
    
    // Tuteur avec contact si disponible
    $tuteur_text = u($el['nom_tuteur']);
    if (!empty($el['contact_tuteur'])) {
        $tuteur_text .= ' (' . $el['contact_tuteur'] . ')';
    }
    $pdf->Cell($w_tuteur, 7, $tuteur_text, 1, 1, 'L');
}

// --- SIGNATURES ---
$pdf->Ln(10);
$pdf->SetFont('Times', 'B', 11);
$pdf->Cell(95, 7, u("L'Enseignant(e)"), 0, 0, 'C');
$pdf->Cell(95, 7, u("Le Directeur"), 0, 1, 'C');
$pdf->Ln(15);
$pdf->SetFont('Times', '', 10);
if ($classe_info['nom']) {
    $pdf->Cell(95, 7, u($classe_info['prenoms'].' '.$classe_info['nom']), 0, 0, 'C');
}
$pdf->Cell(95, 7, u("Fait à ".$ecole['ville'].", le ".date('d/m/Y')), 0, 1, 'C');

if (ob_get_length()) {
    ob_clean();
}
$pdf->Output('I', 'Liste_Eleves_' . str_replace(' ', '_', $classe_info['niveau']) . '.pdf');

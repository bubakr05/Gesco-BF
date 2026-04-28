<?php
require 'session_check.php';
require 'config/db.php';
require 'fpdf186/fpdf.php';

// 1. Annee active
$annee_active = $annee_scolaire_info ?: null;
if (!$annee_active) {
    die("Aucune annee scolaire active.");
}

function table_exists_local(PDO $pdo, $table) {
    try {
        $stmt = $pdo->prepare("
            SELECT 1 FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
            LIMIT 1
        ");
        $stmt->execute([$table]);
        return (bool)$stmt->fetchColumn();
    } catch (Exception $e) {
        return false;
    }
}

$ecole_type = 'publique';
if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_type')) {
    $sql_ecole_type = "SELECT ecole_type FROM ecole_info WHERE 1=1";
    $params_ecole_type = [];
    if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
        $sql_ecole_type .= " AND ecole_id = ?";
        $params_ecole_type[] = (int)($_SESSION['ecole_id'] ?? 1);
    } else {
        $sql_ecole_type .= " AND id = 1";
    }
    $sql_ecole_type .= " LIMIT 1";
    $stmt_ecole_type = $pdo->prepare($sql_ecole_type);
    $stmt_ecole_type->execute($params_ecole_type);
    $ecole_type = $stmt_ecole_type->fetchColumn() ?: 'publique';
}
$is_privee = ($ecole_type === 'privee');
$fee_label = $is_privee ? 'Frais de scolarité' : 'Cotisation CE';

// 2. Recuperer la categorie principale
$sql_ce = "SELECT * FROM finance_categories WHERE libelle = ? AND annee_scolaires_id = ?";
$params_ce = [$fee_label, $annee_active['id']];
if (function_exists('table_has_column') && table_has_column($pdo, 'finance_categories', 'ecole_id')) {
    $sql_ce .= " AND ecole_id = ?";
    $params_ce[] = $ecole_id;
}
$stmt_ce = $pdo->prepare($sql_ce);
$stmt_ce->execute($params_ce);
$cotisation_ce = $stmt_ce->fetch();

if (!$cotisation_ce) {
    die("La categorie principale n'est pas configuree pour cette annee.");
}

$montant_attendu = $cotisation_ce['montant_standard'];

// Tarifs par classe (uniquement pour privee)
$tarifs_by_classe = [];
if ($is_privee && table_exists_local($pdo, 'finance_tarifs_classe')) {
    $sql_tarifs = "SELECT classe_id, montant_annuel FROM finance_tarifs_classe WHERE categorie_id = ? AND annee_scolaires_id = ?";
    $params_tarifs = [$cotisation_ce['id'], $annee_active['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_tarifs_classe', 'ecole_id')) {
        $sql_tarifs .= " AND ecole_id = ?";
        $params_tarifs[] = $ecole_id;
    }
    $stmt_tarifs = $pdo->prepare($sql_tarifs);
    $stmt_tarifs->execute($params_tarifs);
    foreach ($stmt_tarifs->fetchAll() as $row) {
        $tarifs_by_classe[(int)$row['classe_id']] = (float)$row['montant_annuel'];
    }
}
// 3. Filtrage & Requête
$classe_id_sel = $_GET['classe_id'] ?? '';
$statut_sel = $_GET['statut'] ?? '';

$sql = "SELECT e.id, e.nom, e.prenoms, e.matricule, c.niveau, c.section, c.id as classe_id,
        (SELECT SUM(montant_paye) FROM finance_paiements p WHERE p.eleve_id = e.id AND p.categorie_id = ?) as total_paye,
        (SELECT COUNT(*) FROM finance_paiements p2 WHERE p2.eleve_id = e.id AND p2.categorie_id = ? AND p2.type_transaction = 'Exoneration') AS nb_exonerations
        FROM eleves e
        JOIN classes c ON e.classe_id = c.id
        WHERE c.annee_scolaires_id = ? AND e.statut IN ('Actif', 'Redoublant')";
$params = [$cotisation_ce['id'], $cotisation_ce['id'], $annee_active['id']];
if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
    $sql .= " AND e.ecole_id = ?";
    $params[] = $ecole_id;
}
if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
    $sql .= " AND c.ecole_id = ?";
    $params[] = $ecole_id;
}
if (function_exists('table_has_column') && table_has_column($pdo, 'finance_paiements', 'ecole_id')) {
    $sql = str_replace('FROM finance_paiements p WHERE p.eleve_id = e.id AND p.categorie_id = ?',
                       'FROM finance_paiements p WHERE p.eleve_id = e.id AND p.categorie_id = ? AND p.ecole_id = ' . (int)$ecole_id,
                       $sql);
    $sql = str_replace('FROM finance_paiements p2 WHERE p2.eleve_id = e.id AND p2.categorie_id = ? AND p2.type_transaction = \'Exoneration\'',
                       'FROM finance_paiements p2 WHERE p2.eleve_id = e.id AND p2.categorie_id = ? AND p2.type_transaction = \'Exoneration\' AND p2.ecole_id = ' . (int)$ecole_id,
                       $sql);
}

if ($role == 'Enseignant') {
    $sql .= " AND c.enseignant_id = ?";
    $params[] = $_SESSION['enseignant_id'];
}

if ($classe_id_sel) {
    $sql .= " AND e.classe_id = ?";
    $params[] = $classe_id_sel;
}

$sql .= " ORDER BY c.niveau, c.section, e.nom";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$eleves_raw = $stmt->fetchAll();

// 4. Traitement des données
$liste_eleves = [];
$stats = ['total_attendu' => 0, 'total_recouvre' => 0, 'nb_a_jour' => 0, 'nb_dettes' => 0, 'nb_exoneres' => 0];

foreach ($eleves_raw as $el) {
    $paye = $el['total_paye'] ?? 0;
    $montant_attendu_classe = $is_privee ? (float)($tarifs_by_classe[(int)$el['classe_id']] ?? 0) : (float)$montant_attendu;
    $reste = $montant_attendu_classe - $paye;
    $est_exonere = !empty($el['nb_exonerations']) && $el['nb_exonerations'] > 0;

    // Détermination statut
    if ($est_exonere) {
        $statut = 'Exonéré';
        $paye = 0;
        $reste = 0;
        $stats['nb_exoneres']++;
        $stats['nb_a_jour']++;
    } elseif ($is_privee && $montant_attendu_classe <= 0) {
        $statut = 'Tarif non défini';
        $reste = 0;
    } else {
        if ($reste <= 0) {
            $statut = 'A jour';
            $stats['nb_a_jour']++;
        } elseif ($paye > 0) {
            $statut = 'Partiel';
            $stats['nb_dettes']++;
        } else {
            $statut = 'Non payé';
            $stats['nb_dettes']++;
        }
    }

    // Filtre statut PHP
    if ($statut_sel) {
        if ($statut_sel == 'ok' && $statut != 'A jour') continue;
        if ($statut_sel == 'dette' && ($statut == 'A jour' || $statut == 'Exonéré')) continue;
        if ($statut_sel == 'exonere' && $statut != 'Exonéré') continue;
    }

    if (!$est_exonere && $montant_attendu_classe > 0) {
        $stats['total_attendu'] += $montant_attendu_classe;
        $stats['total_recouvre'] += $paye;
    }

    $el['paye'] = $paye;
    $el['reste'] = max(0, $reste);
    $el['statut'] = $statut;
    $liste_eleves[] = $el;
}

// 5. Génération PDF
function u($text) { return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8'); }

// Récup infos école
$sql_ecole = "SELECT * FROM ecole_info WHERE 1=1";
$params_ecole = [];
if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
    $sql_ecole .= " AND ecole_id = ?";
    $params_ecole[] = $ecole_id;
}
$sql_ecole .= " LIMIT 1";
$stmt_ecole = $pdo->prepare($sql_ecole);
$stmt_ecole->execute($params_ecole);
$ecole = $stmt_ecole->fetch();
if(!$ecole) $ecole = ['nom_ecole' => 'Ã‰COLE PRIMAIRE', 'ceb' => 'CEB', 'ville' => 'Ouagadougou', 'logo_path' => ''];

$pdf = new FPDF('P', 'mm', 'A4'); // Portrait suffisant ? Essayons Portrait.
$pdf->AddPage();
$pdf->SetMargins(10, 10, 10);

// --- EN-TÃŠTE ---
if (!empty($ecole['logo_path']) && file_exists($ecole['logo_path'])) {
    $pdf->Image($ecole['logo_path'], 10, 10, 20); 
}

$pdf->SetFont('Times', 'B', 14);
$pdf->Cell(0, 7, u(strtoupper($ecole['nom_ecole'])), 0, 1, 'C');
$pdf->SetFont('Times', '', 10);
$pdf->Cell(0, 5, u("Année : " . $annee_active['libelle']), 0, 1, 'C');
$pdf->Ln(5);

// Titre
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 8, u("SUIVI RECOUVREMENT - " . strtoupper($fee_label)), 0, 1, 'C');
// Sous-titre filtres
$sous_titre = [];
if ($classe_id_sel) {
    // Récup nom classe pour affichage propre
    $stmt_c = $pdo->prepare("SELECT niveau, section FROM classes WHERE id = ?");
    $stmt_c->execute([$classe_id_sel]);
    $c_info = $stmt_c->fetch();
    if($c_info) $sous_titre[] = "Classe : " . $c_info['niveau'] . " " . $c_info['section'];
} else {
    $sous_titre[] = "Toutes les classes";
}

if ($statut_sel == 'ok') $sous_titre[] = "Statut : A jour";
elseif ($statut_sel == 'exonere') $sous_titre[] = "Statut : Exonérée";
elseif ($statut_sel == 'dette') $sous_titre[] = "Statut : En dette";

$pdf->SetFont('Arial', 'I', 10);
$pdf->Cell(0, 6, u(implode(' - ', $sous_titre)), 0, 1, 'C');
$pdf->Ln(4);

// Résumé Stats
$pdf->SetFont('Arial', '', 9);
$pdf->SetFillColor(240, 240, 240);
$cell_w = 190 / 5;
$pdf->Cell($cell_w, 7, u("Total élèves : " . count($liste_eleves)), 1, 0, 'C', true);
$pdf->Cell($cell_w, 7, u("Exonérés : " . $stats['nb_exoneres']), 1, 0, 'C', true);
$pdf->Cell($cell_w, 7, u("Attendu : " . number_format($stats['total_attendu'], 0, ',', ' ')), 1, 0, 'C', true);
$pdf->Cell($cell_w, 7, u("Recouvré : " . number_format($stats['total_recouvre'], 0, ',', ' ')), 1, 0, 'C', true);
$reste_global = $stats['total_attendu'] - $stats['total_recouvre'];
$pdf->Cell($cell_w, 7, u("Reste : " . number_format($reste_global, 0, ',', ' ')), 1, 1, 'C', true);
$pdf->Ln(5);

// Tableau
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(220, 220, 220);

// Coloenns: NÂ°(10), Matricule(25), Nom & Prénoms(70), Classe(25), Payé(20), Reste(20), Statut(20) = 190
$w = [10, 25, 70, 25, 20, 20, 20];
$h = 7;

$pdf->Cell($w[0], $h, u("NÂ°"), 1, 0, 'C', true);
$pdf->Cell($w[1], $h, u("Matricule"), 1, 0, 'C', true);
$pdf->Cell($w[2], $h, u("Nom & Prénoms"), 1, 0, 'L', true);
$pdf->Cell($w[3], $h, u("Classe"), 1, 0, 'C', true);
$pdf->Cell($w[4], $h, u("Payé"), 1, 0, 'R', true);
$pdf->Cell($w[5], $h, u("Reste"), 1, 0, 'R', true);
$pdf->Cell($w[6], $h, u("Statut"), 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 9);
$i = 1;

foreach ($liste_eleves as $el) {
    $pdf->Cell($w[0], $h, $i++, 1, 0, 'C');
    $pdf->Cell($w[1], $h, u($el['matricule']), 1, 0, 'C');
    $pdf->Cell($w[2], $h, u($el['nom'] . ' ' . $el['prenoms']), 1, 0, 'L');
    $pdf->Cell($w[3], $h, u($el['niveau'] . ' ' . $el['section']), 1, 0, 'C');
    $pdf->Cell($w[4], $h, number_format($el['paye'], 0, ',', ' '), 1, 0, 'R');
    
    // Reste en rouge si > 0 ? Pas de couleur texte simple en FPDF standard sans SetTextColor répété. 
    // On garde simple pour l'instant.
    $pdf->Cell($w[5], $h, ($el['reste'] > 0 ? number_format($el['reste'], 0, ',', ' ') : '-'), 1, 0, 'R');
    
    $statut_pdf = $el['statut'];
    $pdf->Cell($w[6], $h, u($statut_pdf), 1, 1, 'C');
}

if (empty($liste_eleves)) {
    $pdf->Cell(array_sum($w), 10, u("Aucun élève trouvé."), 1, 1, 'C');
}

$pdf->Output('I', 'Recouvrement_CE.pdf');















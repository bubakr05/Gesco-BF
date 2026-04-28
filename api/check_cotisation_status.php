<?php
require '../session_check.php';
require '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

$eleve_id = (int)($_GET['eleve_id'] ?? 0);
$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

if ($eleve_id <= 0) {
    echo json_encode(['error' => 'No student ID']);
    exit;
}

// 1. Use selected/current scoped year from session_check
$annee_id = (int)($annee_scolaire_info['id'] ?? 0);

if (!$annee_id) {
    echo json_encode(['error' => 'No active year']);
    exit;
}

// 2. Detect school type
$ecole_type = 'publique';
if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_type')) {
    $sql_type = "SELECT ecole_type FROM ecole_info WHERE 1=1";
    $params_type = [];
    if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
        $sql_type .= " AND ecole_id = ?";
        $params_type[] = $ecole_id;
    } else {
        $sql_type .= " AND id = 1";
    }
    $sql_type .= " LIMIT 1";
    $stmt_type = $pdo->prepare($sql_type);
    $stmt_type->execute($params_type);
    $ecole_type = $stmt_type->fetchColumn() ?: 'publique';
}
$is_privee = ($ecole_type === 'privee');
$fee_label = $is_privee ? 'Frais de scolarité' : 'Cotisation CE';

// 3. Get Category ID
$sql_cat = "SELECT id FROM finance_categories WHERE libelle = ? AND annee_scolaires_id = ?";
$params_cat = [$fee_label, $annee_id];
if (function_exists('table_has_column') && table_has_column($pdo, 'finance_categories', 'ecole_id')) {
    $sql_cat .= " AND ecole_id = ?";
    $params_cat[] = $ecole_id;
}
$stmt_cat = $pdo->prepare($sql_cat);
$stmt_cat->execute($params_cat);
$cat_id = $stmt_cat->fetchColumn();

if (!$cat_id) {
    echo json_encode(['has_paid' => false, 'message' => 'Category not found']);
    exit;
}

// 4. Check Payments
$sql_pay = "SELECT SUM(montant_paye) as total FROM finance_paiements WHERE eleve_id = ? AND categorie_id = ?";
$params_pay = [$eleve_id, $cat_id];
if (function_exists('table_has_column') && table_has_column($pdo, 'finance_paiements', 'ecole_id')) {
    $sql_pay .= " AND ecole_id = ?";
    $params_pay[] = $ecole_id;
}
$stmt_pay = $pdo->prepare($sql_pay);
$stmt_pay->execute($params_pay);
$total_paid = (float)($stmt_pay->fetchColumn() ?: 0);

// Expected amount (for private: by class)
$expected = 0;
if ($is_privee && function_exists('table_has_column') && table_has_column($pdo, 'finance_tarifs_classe', 'montant_annuel')) {
    $stmt_classe = $pdo->prepare("SELECT classe_id FROM eleves WHERE id = ? LIMIT 1");
    $stmt_classe->execute([$eleve_id]);
    $classe_id = (int)$stmt_classe->fetchColumn();
    if ($classe_id > 0) {
        $sql_tarif = "SELECT montant_annuel FROM finance_tarifs_classe WHERE categorie_id = ? AND classe_id = ? AND annee_scolaires_id = ?";
        $params_tarif = [$cat_id, $classe_id, $annee_id];
        if (function_exists('table_has_column') && table_has_column($pdo, 'finance_tarifs_classe', 'ecole_id')) {
            $sql_tarif .= " AND ecole_id = ?";
            $params_tarif[] = $ecole_id;
        }
        $stmt_tarif = $pdo->prepare($sql_tarif);
        $stmt_tarif->execute($params_tarif);
        $expected = (float)($stmt_tarif->fetchColumn() ?: 0);
    }
}

if ($total_paid > 0) {
    $message = "L'élève a déjà payé " . number_format($total_paid, 0, ',', ' ') . " F pour " . $fee_label . ".";
    if ($expected > 0) {
        $reste = max(0, $expected - $total_paid);
        $message = "L'élève a déjà payé " . number_format($total_paid, 0, ',', ' ') . " F sur " . number_format($expected, 0, ',', ' ') . " F. Reste: " . number_format($reste, 0, ',', ' ') . " F.";
    }
    echo json_encode([
        'has_paid' => true,
        'amount' => $total_paid,
        'message' => $message
    ]);
} else {
    echo json_encode(['has_paid' => false]);
}


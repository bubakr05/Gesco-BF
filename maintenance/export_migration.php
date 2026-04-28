<?php
require 'session_check.php';

if ($role != 'Administrateur') {
    header('Location: dashboard.php');
    exit;
}

if (!isset($_POST['preview_data'])) {
    header('Location: promotion.php');
    exit;
}

$preview = json_decode(base64_decode($_POST['preview_data']), true);
$decisions = $preview['decisions'];

// Générer le CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="migration_' . date('YmdHis') . '.csv"');

$output = fopen('php://output', 'w');

// En-tête
fprintf($output, "\xEF\xBB\xBF"); // BOM pour UTF-8
fputcsv($output, ['Nom', 'Prénoms', 'Niveau Actuel', 'Moyenne', 'Nouvelle Classe', 'Statut', 'Raison'], ';');

// Données
foreach ($decisions as $d) {
    fputcsv($output, [
        $d['nom'],
        $d['prenoms'],
        $d['niveau_actuel'] . '-' . $d['section'],
        number_format($d['moyenne'], 2),
        $d['nouveau_statut'] === 'Diplômé' ? 'Diplômé' : 'Classe attribuée',
        $d['nouveau_statut'],
        $d['raison']
    ], ';');
}

fclose($output);
exit;
?>

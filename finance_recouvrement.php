<?php
require 'session_check.php';
require 'config/db.php';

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

// 3. Recuperer les classes (Filtrage Enseignant si necessaire)
$classes = [];
$sql_classes = "SELECT * FROM classes WHERE annee_scolaires_id = ?";
$params_classes = [$annee_active['id']];
if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
    $sql_classes .= " AND ecole_id = ?";
    $params_classes[] = $ecole_id;
}
$sql_classes .= " ORDER BY niveau, section";

if ($role == 'Enseignant') {
    $sql_classes = "SELECT * FROM classes WHERE annee_scolaires_id = ? AND enseignant_id = ?";
    $params_classes = [$annee_active['id'], $_SESSION['enseignant_id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_classes .= " AND ecole_id = ?";
        $params_classes[] = $ecole_id;
    }
    $sql_classes .= " ORDER BY niveau, section";
}

$stmt_classes = $pdo->prepare($sql_classes);
$stmt_classes->execute($params_classes);
$classes = $stmt_classes->fetchAll();
// 4. Filtrage
$classe_id_sel = $_GET['classe_id'] ?? '';
$statut_sel = $_GET['statut'] ?? '';

// 5. Récupérer les élèves, leurs paiements et leurs éventuelles exonérations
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

// Filtrage Enseignant (sécurité)
if ($role == 'Enseignant') {
    $sql .= " AND c.enseignant_id = ?";
    $params[] = $_SESSION['enseignant_id'];
}

// Filtre classe
if ($classe_id_sel) {
    $sql .= " AND e.classe_id = ?";
    $params[] = $classe_id_sel;
}

$sql .= " ORDER BY c.niveau, c.section, e.nom";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$eleves_raw = $stmt->fetchAll();

$liste_eleves = [];
$stats = [
    'total_attendu' => 0,
    'total_recouvre' => 0,
    'nb_a_jour' => 0,
    'nb_dettes' => 0,
    'nb_exoneres' => 0
];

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

    // Filtre statut PHP (si demandé)
    if ($statut_sel) {
        if ($statut_sel == 'ok' && $statut != 'A jour') continue;
        if ($statut_sel == 'dette' && ($statut == 'A jour' || $statut == 'Exonéré')) continue;
        if ($statut_sel == 'exonere' && $statut != 'Exonéré') continue;
    }

    // Un élève exonéré n'est pas comptabilisé dans le montant attendu / dettes
    if (!$est_exonere && $montant_attendu_classe > 0) {
        $stats['total_attendu'] += $montant_attendu_classe;
        $stats['total_recouvre'] += $paye;
    }

    $el['paye'] = $paye;
    $el['reste'] = max(0, $reste);
    $el['statut'] = $statut;
    $liste_eleves[] = $el;
}

$taux_recouvrement = ($stats['total_attendu'] > 0) ? ($stats['total_recouvre'] / $stats['total_attendu']) * 100 : 0;

$page_title = "Suivi Recouvrement";
include 'templates/header.php';
?>

<div class="container-fluid px-md-4 mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold"><i class="fas fa-chart-line text-primary me-2"></i>Suivi Recouvrement</h2>
            <?php if ($is_privee): ?>
            <p class="text-muted mb-0">Montant annuel selon la classe (paiement par tranches possible).</p>
            <?php else: ?>
            <p class="text-muted mb-0"> (Montant attendu : <strong><?php echo number_format($montant_attendu, 0, ',', ' '); ?> F</strong> / élève)</p>
            <?php endif; ?>
        </div>
        <a href="finance.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Retour Finance</a>
    </div>

    <!-- STATS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-2">
            <div class="card bg-primary text-white h-100 border-0 shadow-sm">
                <div class="card-body px-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 text-uppercase mb-1" style="font-size: 0.7rem;">Taux Recouvr.</h6>
                            <h3 class="mb-0 fw-bold"><?php echo number_format($taux_recouvrement, 1); ?>%</h3>
                        </div>
                        <i class="fas fa-chart-pie fa-lg opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 text-uppercase mb-1" style="font-size: 0.7rem;">Total Recouvré</h6>
                            <h3 class="mb-0 fw-bold"><?php echo number_format($stats['total_recouvre'], 0, ',', ' '); ?> F</h3>
                        </div>
                        <i class="fas fa-coins fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 text-uppercase mb-1">Reste à Percevoir</h6>
                            <h3 class="mb-0 fw-bold"><?php echo number_format($stats['total_attendu'] - $stats['total_recouvre'], 0, ',', ' '); ?> F</h3>
                        </div>
                        <i class="fas fa-hand-holding-usd fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card bg-info text-white h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 text-uppercase mb-1">Exonérations</h6>
                            <h3 class="mb-0 fw-bold"><?php echo $stats['nb_exoneres']; ?></h3>
                        </div>
                        <i class="fas fa-user-shield fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card bg-light h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted text-uppercase mb-1">Élèves à Jour</h6>
                            <h3 class="mb-0 fw-bold text-dark"><?php echo $stats['nb_a_jour']; ?> <small class="fs-6 text-muted">/ <?php echo count($liste_eleves); ?></small></h3>
                        </div>
                        <i class="fas fa-user-check fa-2x text-muted opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTRES -->
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-body bg-light">
            <form action="finance_recouvrement.php" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Filtrer par Classe</label>
                    <select name="classe_id" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Toutes les classes --</option>
                        <?php foreach ($classes as $cl): ?>
                            <option value="<?php echo $cl['id']; ?>" <?php echo ($classe_id_sel == $cl['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cl['niveau'] . ' ' . $cl['section']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Filtrer par Statut</label>
                    <select name="statut" class="form-select" onchange="this.form.submit()">
                        <option value="">Tout le monde</option>
                        <option value="dette" <?php echo ($statut_sel == 'dette') ? 'selected' : ''; ?>>âŒ En dette (Non payé / Partiel)</option>
                        <option value="ok" <?php echo ($statut_sel == 'ok') ? 'selected' : ''; ?>>âœ… A jour</option>
                        <option value="exonere" <?php echo ($statut_sel == 'exonere') ? 'selected' : ''; ?>>ðŸ›¡ï¸ Exonérée</option>
                    </select>
                </div>
                <div class="col-md-4 text-end">
                    <a href="finance_recouvrement_pdf.php?<?php echo http_build_query($_GET); ?>" target="_blank" class="btn btn-outline-danger"><i class="fas fa-file-pdf me-2"></i>Imprimer la liste (PDF)</a>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLEAU -->
    <div class="card shadow border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Matricule</th>
                        <th>Nom & Prénoms</th>
                        <th>Classe</th>
                        <th class="text-end">Payé</th>
                        <th class="text-end">Reste</th>
                        <th class="text-center">Statut</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($liste_eleves)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Aucun élève trouvé.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($liste_eleves as $el): ?>
                        <tr class="<?php echo ($el['statut'] == 'A jour' || $el['statut'] == 'Exonéré') ? 'table-success' : ''; ?>">
                            <td class="fw-bold text-muted"><?php echo htmlspecialchars($el['matricule']); ?></td>
                            <td><?php echo htmlspecialchars($el['nom'] . ' ' . $el['prenoms']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($el['niveau'] . ' ' . $el['section']); ?></span></td>
                            
                            <td class="text-end font-monospace fw-bold text-success">
                                <?php echo number_format($el['paye'], 0, ',', ' '); ?>
                            </td>
                            
                            <td class="text-end font-monospace fw-bold text-danger">
                                <?php echo ($el['reste'] > 0) ? number_format($el['reste'], 0, ',', ' ') : '-'; ?>
                            </td>
                            
                            <td class="text-center">
                                <?php if ($el['statut'] == 'Exonéré'): ?>
                                    <span class="badge bg-info"><i class="fas fa-user-shield me-1"></i>Exonérée</span>
                                <?php elseif ($el['statut'] == 'A jour'): ?>
                                    <span class="badge bg-success"><i class="fas fa-check me-1"></i>A jour</span>
                                <?php elseif ($el['statut'] == 'Partiel'): ?>
                                    <span class="badge bg-warning text-dark">Partiel</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Non Payé</span>
                                <?php endif; ?>
                            </td>
                             <td class="text-end">
                                <a href="dossier_eleve.php?id=<?php echo $el['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir Dossier"><i class="fas fa-id-card"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>


















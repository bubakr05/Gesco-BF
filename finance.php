<?php
require 'session_check.php';
require 'config/db.php';

// 1. Année sélectionnée (session_check)
$annee_active = $annee_scolaire_info ?: null;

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
        $sql_ecole_type .= " AND (ecole_id = ? OR ecole_id IS NULL)";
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

// 2. Récupérer les catégories et Totaux
$cats = [];
$total_global = 0;
if ($annee_active) {
    $ecole_id = (int)($_SESSION['ecole_id'] ?? 1);
    if ($role == 'Enseignant') {
        // Pour l'enseignant, on calcule son total propre (ce qu'il a encaissé pour ses élèves)
        $sql_total = "SELECT SUM(p.montant_paye)
                      FROM finance_paiements p
                      INNER JOIN eleves e ON p.eleve_id = e.id
                      INNER JOIN classes cl ON e.classe_id = cl.id
                      WHERE cl.annee_scolaires_id = ? AND cl.enseignant_id = ?";
        $params_total = [$annee_active['id'], $_SESSION['enseignant_id'] ?? 0];
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql_total .= " AND cl.ecole_id = ?";
            $params_total[] = $ecole_id;
        }
        if (function_exists('table_has_column') && table_has_column($pdo, 'finance_paiements', 'ecole_id')) {
            $sql_total .= " AND p.ecole_id = ?";
            $params_total[] = $ecole_id;
        }
        $stmt_total = $pdo->prepare($sql_total);
        $stmt_total->execute($params_total);
        $total_global = $stmt_total->fetchColumn() ?: 0;

        // On récupère les catégories sans les totaux globaux pour l'enseignant
        $sql = "SELECT * FROM finance_categories WHERE annee_scolaires_id = ?";
        $params_cat = [$annee_active['id']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'finance_categories', 'ecole_id')) {
            $sql .= " AND (ecole_id = ? OR ecole_id IS NULL)";
            $params_cat[] = $ecole_id;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params_cat);
        $cats = $stmt->fetchAll();
    } else {
        $sql = "SELECT c.*,
                (SELECT SUM(p.montant_paye) FROM finance_paiements p WHERE p.categorie_id = c.id";
        if (function_exists('table_has_column') && table_has_column($pdo, 'finance_paiements', 'ecole_id')) {
            $sql .= " AND p.ecole_id = " . $ecole_id;
        }
        $sql .= ") as total_percu
                FROM finance_categories c
                WHERE c.annee_scolaires_id = ?";
        $params_cat = [$annee_active['id']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'finance_categories', 'ecole_id')) {
            $sql .= " AND (c.ecole_id = ? OR c.ecole_id IS NULL)";
            $params_cat[] = $ecole_id;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params_cat);
        $cats = $stmt->fetchAll();
        foreach($cats as $c) $total_global += (float)($c['total_percu'] ?? 0);

        // Ajouter le total des paiements "Non Classé" (NULL) filtré par les dates de l'année active
        $sql_null = "SELECT SUM(montant_paye) FROM finance_paiements 
                                    WHERE categorie_id IS NULL 
                                    AND date_paiement BETWEEN ? AND ?";
        $params_null = [$annee_active['date_debut'], $annee_active['date_fin']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'finance_paiements', 'ecole_id')) {
            $sql_null .= " AND (ecole_id = ? OR ecole_id IS NULL)";
            $params_null[] = $ecole_id;
        }
        $stmt_null = $pdo->prepare($sql_null);
        $stmt_null->execute($params_null);
        $total_non_classe = $stmt_null->fetchColumn() ?: 0;
        $total_global += $total_non_classe;
    }
}

if ($is_privee && !empty($cats)) {
    $cats = array_values(array_filter($cats, function($cat) {
        return mb_strtolower(trim($cat['libelle'] ?? '')) !== 'cotisation ce';
    }));
}

// 2b. Catégorie principale (Cotisation CE ou Frais de scolarité)
$sql_ce = "SELECT * FROM finance_categories WHERE libelle = ? AND annee_scolaires_id = ?";
$params_ce = [$fee_label, $annee_active['id'] ?? 0];
if (function_exists('table_has_column') && table_has_column($pdo, 'finance_categories', 'ecole_id')) {
    $sql_ce .= " AND (ecole_id = ? OR ecole_id IS NULL)";
    $params_ce[] = $ecole_id;
}
$stmt_ce = $pdo->prepare($sql_ce);
$stmt_ce->execute($params_ce);
$main_category = $stmt_ce->fetch();
$cat_ce_id = $main_category['id'] ?? 0;
$montant_ce = $main_category['montant_standard'] ?? 0;

$cotisation_ce = $is_privee ? null : $main_category;
$frais_scolarite = $is_privee ? $main_category : null;
$has_eleve_matricule = function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'matricule');

// 3. Élèves (Filtrés pour les enseignants)
if ($role == 'Enseignant') {
    // Récupérer les classes de l'enseignant
    $sql_classes = "SELECT id, niveau, section FROM classes WHERE enseignant_id = ? AND annee_scolaires_id = ?";
    $params_classes = [$_SESSION['enseignant_id'] ?? 0, $annee_active['id'] ?? 0];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_classes .= " AND (ecole_id = ? OR ecole_id IS NULL)";
        $params_classes[] = $ecole_id;
    }
    $stmt_classes = $pdo->prepare($sql_classes);
    $stmt_classes->execute($params_classes);
    $classes_filter = $stmt_classes->fetchAll();

    $sql_eleves = "SELECT e.id, e.nom, e.prenoms, c.niveau, c.section, c.id as classe_id, " . ($has_eleve_matricule ? "e.matricule" : "'' AS matricule") . ",
                   (SELECT SUM(p.montant_paye) FROM finance_paiements p WHERE p.eleve_id = e.id AND p.categorie_id = ?) as total_paye,
                   (SELECT COUNT(*) FROM finance_paiements p2 WHERE p2.eleve_id = e.id AND p2.categorie_id = ? AND p2.type_transaction = 'Exoneration') AS nb_exonerations
                   FROM eleves e
                   INNER JOIN classes c ON e.classe_id = c.id
                   WHERE e.statut IN ('Actif', 'Redoublant') AND c.enseignant_id = ?";
    $params_eleves = [$cat_ce_id, $cat_ce_id, $_SESSION['enseignant_id'] ?? 0];
    if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
        $sql_eleves .= " AND (e.ecole_id = ? OR e.ecole_id IS NULL)";
        $params_eleves[] = $ecole_id;
    }
} else {
    // Récupérer toutes les classes
    $sql_classes = "SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ?";
    $params_classes = [$annee_active['id'] ?? 0];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_classes .= " AND (ecole_id = ? OR ecole_id IS NULL)";
        $params_classes[] = $ecole_id;
    }
    $sql_classes .= " ORDER BY niveau, section";
    $stmt_classes = $pdo->prepare($sql_classes);
    $stmt_classes->execute($params_classes);
    $classes_filter = $stmt_classes->fetchAll();

    $sql_eleves = "SELECT e.id, e.nom, e.prenoms, c.niveau, c.section, c.id as classe_id, " . ($has_eleve_matricule ? "e.matricule" : "'' AS matricule") . ",
                   (SELECT SUM(p.montant_paye) FROM finance_paiements p WHERE p.eleve_id = e.id AND p.categorie_id = ?) as total_paye,
                   (SELECT COUNT(*) FROM finance_paiements p2 WHERE p2.eleve_id = e.id AND p2.categorie_id = ? AND p2.type_transaction = 'Exoneration') AS nb_exonerations
                   FROM eleves e LEFT JOIN classes c ON e.classe_id = c.id
                   WHERE e.statut IN ('Actif', 'Redoublant')";
    $params_eleves = [$cat_ce_id, $cat_ce_id];
    if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
        $sql_eleves .= " AND (e.ecole_id = ? OR e.ecole_id IS NULL)";
        $params_eleves[] = $ecole_id;
    }
}
$sql_eleves .= " ORDER BY c.niveau, e.nom";
$stmt_el = $pdo->prepare($sql_eleves);
$stmt_el->execute($params_eleves);
$eleves = $stmt_el->fetchAll();

// Tarifs par classe (uniquement pour Privée)
$tarifs_by_classe = [];
if ($is_privee && $cat_ce_id && $annee_active && table_exists_local($pdo, 'finance_tarifs_classe')) {
    $sql_tarifs = "SELECT classe_id, montant_annuel FROM finance_tarifs_classe WHERE categorie_id = ? AND annee_scolaires_id = ?";
    $params_tarifs = [$cat_ce_id, $annee_active['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_tarifs_classe', 'ecole_id')) {
        $sql_tarifs .= " AND (ecole_id = ? OR ecole_id IS NULL)";
        $params_tarifs[] = $ecole_id;
    }
    $stmt_tarifs = $pdo->prepare($sql_tarifs);
    $stmt_tarifs->execute($params_tarifs);
    foreach ($stmt_tarifs->fetchAll() as $row) {
        $tarifs_by_classe[(int)$row['classe_id']] = (float)$row['montant_annuel'];
    }
}

// Logic for hiding fully paid students
$montant_standard_ce = $main_category['montant_standard'] ?? 0;
$eleves_payables = [];
foreach ($eleves as $el) {
    $total_paye = (float)($el['total_paye'] ?? 0);
    $est_exonere = !empty($el['nb_exonerations']) && (int)$el['nb_exonerations'] > 0;
    $montant_attendu = $is_privee
        ? (float)($tarifs_by_classe[(int)($el['classe_id'] ?? 0)] ?? 0)
        : (float)$montant_standard_ce;
    $est_a_jour = ($montant_attendu > 0 && $total_paye >= $montant_attendu);

    $classe_label = trim(($el['niveau'] ?? '') . (($el['section'] ?? '') ? ' - ' . $el['section'] : ''));
    $nom_complet = trim(($el['nom'] ?? '') . ' ' . ($el['prenoms'] ?? ''));

    $selectable = true;
    $status_label = 'Impayé(e)';
    $status_class = 'text-danger';
    $suffix = ($total_paye > 0 && !$est_a_jour && $montant_attendu > 0) ? ' (Reste: ' . max(0, ($montant_attendu - $total_paye)) . ' F)' : '';

    if ($est_exonere) {
        $selectable = false;
        $status_label = 'Exonéré';
        $status_class = 'text-warning';
    } elseif ($montant_attendu <= 0 && $is_privee) {
        $selectable = true;
        $status_label = 'Tarif non défini';
        $status_class = 'text-warning';
    } elseif ($est_a_jour) {
        $selectable = false;
        $status_label = 'À jour';
        $status_class = 'text-success';
    }

    $eleves_payables[] = [
        'id' => (int)$el['id'],
        'classe_id' => (string)($el['classe_id'] ?? ''),
        'classe' => $classe_label,
        'nom' => $nom_complet,
        'matricule' => trim((string)($el['matricule'] ?? '')),
        'suffix' => $suffix,
        'status_label' => $status_label,
        'status_class' => $status_class,
        'selectable' => $selectable,
        'montant_attendu' => $montant_attendu,
        'total_paye' => $total_paye
    ];
}

// 4. Historique (filtré pour les enseignants)
if ($role == 'Enseignant') {
    $sql_hist = "SELECT p.*, e.nom, e.prenoms, c.libelle as motif
                 FROM finance_paiements p
                 INNER JOIN eleves e ON p.eleve_id = e.id
                 INNER JOIN classes cl ON e.classe_id = cl.id
                 LEFT JOIN finance_categories c ON p.categorie_id = c.id
                 WHERE cl.enseignant_id = ?";
    $params_hist = [$_SESSION['enseignant_id'] ?? 0];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_hist .= " AND cl.ecole_id = ?";
        $params_hist[] = $ecole_id;
    }
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_paiements', 'ecole_id')) {
        $sql_hist .= " AND p.ecole_id = ?";
        $params_hist[] = $ecole_id;
    }
} else {
    $sql_hist = "SELECT p.*, e.nom, e.prenoms, c.libelle as motif,
                 cl.niveau, cl.section, ens.nom as ens_nom, ens.prenoms as ens_prenoms
                 FROM finance_paiements p
                 LEFT JOIN eleves e ON p.eleve_id = e.id
                 LEFT JOIN classes cl ON e.classe_id = cl.id
                 LEFT JOIN enseignants ens ON cl.enseignant_id = ens.id
                 LEFT JOIN finance_categories c ON p.categorie_id = c.id
                 WHERE 1=1";
    $params_hist = [];
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_paiements', 'ecole_id')) {
        $sql_hist .= " AND p.ecole_id = ?";
        $params_hist[] = $ecole_id;
    }
}
$sql_hist .= " ORDER BY p.id DESC LIMIT 15";
$stmt_hist = $pdo->prepare($sql_hist);
$stmt_hist->execute($params_hist);
$historique = $stmt_hist->fetchAll();

// 6. Récupérer les Dépenses
$total_depenses = 0;
$depenses = [];
if (($role == 'Administrateur' || $role == 'Concepteur') && $annee_active) {
    $sql_tot_dep = "SELECT SUM(montant) FROM finance_depenses WHERE annee_scolaires_id = ?";
    $params_tot_dep = [$annee_active['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_depenses', 'ecole_id')) {
        $sql_tot_dep .= " AND (ecole_id = ? OR ecole_id IS NULL)";
        $params_tot_dep[] = $ecole_id;
    }
    $stmt_tot_dep = $pdo->prepare($sql_tot_dep);
    $stmt_tot_dep->execute($params_tot_dep);
    $total_depenses = $stmt_tot_dep->fetchColumn() ?: 0;

    $sql_dep = "SELECT d.*, u.username as auteur FROM finance_depenses d LEFT JOIN utilisateurs u ON d.auteur_id = u.id WHERE d.annee_scolaires_id = ?";
    $params_dep = [$annee_active['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_depenses', 'ecole_id')) {
        $sql_dep .= " AND d.ecole_id = ?";
        $params_dep[] = $ecole_id;
    }
    $sql_dep .= " ORDER BY d.date_depense DESC, d.id DESC LIMIT 15";
    $stmt_dep = $pdo->prepare($sql_dep);
    $stmt_dep->execute($params_dep);
    $depenses = $stmt_dep->fetchAll();
}

$solde_net = $total_global - $total_depenses;

$page_title = "Gestion Financière";
include 'templates/header.php';
?>

<style>
    .ag-glass {
        background: rgba(255, 255, 255, 0.75);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }
    .x-small { font-size: 0.75rem; }
    .xx-small { font-size: 0.65rem; }
    .ls-1 { letter-spacing: 1px; }
    .badge-white-text { 
        color: #ffffff !important; 
        font-weight: 700 !important;
        text-shadow: 0 1px 2px rgba(0,0,0,0.15);
    }
    .ag-animate-up {
        animation: ag-fade-up 0.5s ease-out forwards;
    }
    @keyframes ag-fade-up {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="container-fluid px-md-4 mt-4 ag-animate-up">

    <div class="row align-items-center mb-5">
        <div class="col-md-7">
            <h1 class="display-6 fw-bold text-dark mb-1">
                <i class="fas fa-wallet text-primary me-2"></i>Gestion <span class="text-primary">Financière</span>
            </h1>
            <p class="text-secondary fw-semibold mb-0">
                <i class="far fa-calendar-alt me-1 text-primary"></i> Année : <strong class="text-dark"><?php echo $annee_active['libelle'] ?? 'N/A'; ?></strong>
                <span class="mx-2 opacity-50">|</span> 
                <span class="badge bg-primary badge-white-text rounded-pill px-3 shadow-sm border-0">
                    <?php echo count($historique); ?> transactions récentes
                </span>
            </p>
        </div>
        <div class="col-md-5 text-md-end mt-3 mt-md-0">
            <div class="d-flex flex-wrap justify-content-md-end gap-2 align-items-center">
                <a href="finance_recouvrement.php" class="btn btn-outline-primary rounded-pill px-4 shadow-sm">
                    <i class="fas fa-chart-line me-2"></i>Recouvrement
                </a>
                <div class="ag-glass p-1 rounded-pill d-flex align-items-center shadow-sm border px-3">
                    <div class="text-start me-3">
                        <small class="text-secondary d-block x-small fw-bold text-uppercase ls-1">Solde Caisse</small>
                        <span class="fw-bold text-dark fs-5"><span class="ag-counter" data-target="<?php echo $solde_net; ?>">0</span> <small class="fw-normal opacity-75">F</small></span>
                    </div>
                    <i class="fas fa-vault text-info opacity-100"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Insights -->
    <div class="row g-2 mb-3">
        <?php if($role == 'Administrateur' || $role == 'Concepteur'): ?>
        <div class="col-md-4">
            <div class="ag-glass border-0 rounded-4 p-3 shadow-sm d-flex align-items-center">
                <i class="fas fa-hand-holding-usd fa-2x text-success me-3"></i>
                <div>
                    <div class="small text-secondary fw-bold text-uppercase ls-1" style="font-size: 0.7rem;">Total Recettes</div>
                    <div class="h4 fw-bold text-success mb-0"><span class="ag-counter" data-target="<?php echo $total_global; ?>">0</span></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ag-glass border-0 rounded-4 p-3 shadow-sm d-flex align-items-center">
                <i class="fas fa-file-invoice-dollar fa-2x text-danger me-3"></i>
                <div>
                    <div class="small text-secondary fw-bold text-uppercase ls-1" style="font-size: 0.7rem;">Total Dépenses</div>
                    <div class="h4 fw-bold text-danger mb-0"><span class="ag-counter" data-target="<?php echo $total_depenses; ?>">0</span></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <div class="<?php echo ($role == 'Enseignant') ? 'col-md-12' : 'col-md-4'; ?>">
            <div class="ag-glass border-0 rounded-4 p-3 shadow-sm d-flex align-items-center border-start border-info border-4">
                <i class="fas fa-balance-scale fa-2x text-info me-3"></i>
                <div>
                    <div class="small text-secondary fw-bold text-uppercase ls-1" style="font-size: 0.7rem;">Solde Net</div>
                    <div class="h4 fw-bold text-info mb-0"><span class="ag-counter" data-target="<?php echo $solde_net; ?>">0</span></div>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['success'])) echo '<div class="alert alert-success">'.$_GET['success'].'</div>'; ?>
    <?php if (isset($_GET['error'])) echo '<div class="alert alert-danger">'.$_GET['error'].'</div>'; ?>

    <?php if (!$annee_active): ?>
        <div class="alert alert-danger shadow-lg">
            <h4 class="alert-heading"><i class="bi bi-calendar-x"></i> Année Scolaire Non Configurée !</h4>
            <p>Le module Finance ne peut pas fonctionner sans une année scolaire active.</p>
            <hr>
            <a href="annees_scolaires.php" class="btn btn-danger fw-bold">1. Cliquez ici pour activer une année scolaire</a>
        </div>
    <?php exit; endif; ?>

    <div class="row g-3">
        <!-- Left: Actions & Category Tracking -->
        <div class="col-lg-5 col-md-12">

            <?php if (!empty($cats)): ?>
            <div class="ag-glass border-0 rounded-4 overflow-hidden mb-3 shadow-sm">
                <div class="bg-white border-bottom p-1">
                    <ul class="nav nav-pills nav-fill" id="financeTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-pill small fw-bold py-1" id="eleves-tab" data-bs-toggle="tab" data-bs-target="#eleves-pane" type="button" role="tab">
                                <i class="fas fa-user-graduate me-1"></i>Élèves
                            </button>
                        </li>
                        <?php if ($role == 'Administrateur' || $role == 'Concepteur'): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill small fw-bold py-1" id="dons-tab" data-bs-toggle="tab" data-bs-target="#dons-pane" type="button" role="tab">
                                <i class="fas fa-hand-holding-heart me-1"></i>Dons
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill small fw-bold text-danger py-1" id="depenses-tab" data-bs-toggle="tab" data-bs-target="#depenses-pane" type="button" role="tab">
                                <i class="fas fa-minus-circle me-1"></i>Dépenses
                            </button>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="card-body p-3">
                    <div class="tab-content" id="financeTabContent">
                        <!-- TAB 1: PAIEMENTS ELEVES -->
                        <div class="tab-pane fade show active" id="eleves-pane" role="tabpanel">
                            <form action="finance_action.php" method="POST" id="form-paiement-eleve">
                                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                <input type="hidden" name="action" value="add_payment">

                                <div class="mb-3">
                                    <?php if($role == 'Administrateur' || $role == 'Concepteur'): ?>
                                    <label class="form-label small text-uppercase fw-bold text-secondary ls-1 mb-1" style="font-size: 0.7rem;">Filtrer par Classe</label>
                                    <select id="filter_classe" class="form-select border-0 bg-light rounded-3 mb-2 shadow-sm">
                                        <option value="">-- Toutes les classes --</option>
                                        <?php foreach ($classes_filter as $cl): ?>
                                            <option value="<?php echo $cl['id']; ?>">
                                                <?php echo htmlspecialchars($cl['niveau'] . ($cl['section'] ? ' - '.$cl['section'] : '')); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php endif; ?>

                                    <label class="form-label small text-uppercase fw-bold text-secondary ls-1 mb-1" style="font-size: 0.7rem;">Rechercher l'élève</label>
                                    <div class="position-relative">
                                        <input type="text" id="search_eleve" class="form-control border-0 bg-light rounded-3 shadow-sm" placeholder="Tapez nom ou matricule..." autocomplete="off" required>
                                        <input type="hidden" name="eleve_id" id="selected_eleve_id" required>
                                        <div id="eleve_autocomplete" class="list-group position-absolute w-100 mt-1 shadow-sm" style="z-index: 1000; max-height: 220px; overflow-y: auto; display: none;"></div>
                                    </div>
                                </div>

                                <input type="hidden" name="categorie_id" value="<?php echo (int)$cat_ce_id; ?>">

                                <div class="form-check form-switch mb-3 bg-danger bg-opacity-5 border border-danger border-opacity-10 p-2 rounded-3">
                                    <input class="form-check-input ms-0 me-3" type="checkbox" id="check_exo" name="is_exoneration" value="1" onchange="toggleExo()">
                                    <label class="form-check-label fw-bold text-danger small mb-0" for="check_exo">Cas Social / Exonération</label>
                                </div>

                                <div id="bloc_paiement">
                                    <div class="mb-3">
                                        <label class="form-label small text-uppercase fw-bold text-secondary ls-1 mb-1" style="font-size: 0.7rem;">Montant (FCFA)</label>
                                        <div class="input-group shadow-sm rounded-3 overflow-hidden border-0">
                                            <span class="input-group-text border-0 bg-success text-white px-3"><i class="fas fa-coins"></i></span>
                                            <input type="number" name="montant_paye" id="input_montant" class="form-control border-0 bg-light py-2 fw-bold" value="<?php echo (!$is_privee && $montant_ce > 0) ? $montant_ce : ''; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div id="bloc_motif" style="display:none;">
                                    <div class="mb-3">
                                        <label class="form-label small text-uppercase fw-bold text-muted ls-1 mb-1" style="font-size: 0.65rem;">Justification</label>
                                        <textarea name="motif_exo" class="form-control border-0 bg-light rounded-3 shadow-sm small" rows="2" placeholder="Raison de l'exonération..."></textarea>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-bold shadow-sm" id="btn_submit">
                                    <i class="fas fa-check-circle me-2"></i>Valider
                                </button>
                            </form>
                        </div>

                        <?php if ($role == 'Administrateur' || $role == 'Concepteur'): ?>
                        <!-- TAB 2: DONS & AUTRES -->
                        <div class="tab-pane fade" id="dons-pane" role="tabpanel">
                            <form action="finance_action.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                <input type="hidden" name="action" value="add_payment">
                                <div class="mb-3">
                                    <label class="form-label x-small text-uppercase fw-bold text-muted ls-1">Type d'Entrée</label>
                                    <select name="custom_type" class="form-select border-0 bg-light rounded-3 shadow-sm" required>
                                        <option value="Autre_Revenu">Vente / Activité de l'école</option>
                                        <option value="Don_Financier">Don Financier</option>
                                        <option value="Don_Nature">Don en Nature</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label x-small text-uppercase fw-bold text-muted ls-1">Partenaire / Donateur</label>
                                    <input type="text" name="donateur" class="form-control border-0 bg-light rounded-3 shadow-sm" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label x-small text-uppercase fw-bold text-muted ls-1">Rubrique</label>
                                    <select name="categorie_id" class="form-select border-0 bg-light rounded-3 shadow-sm">
                                        <option value="">-- Non classé --</option>
                                        <?php foreach ($cats as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['libelle']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label x-small text-uppercase fw-bold text-muted ls-1">Montant</label>
                                    <input type="number" name="montant_paye" class="form-control border-0 bg-light rounded-3 shadow-sm" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-bold">Enregistrer l'entrée</button>
                            </form>
                        </div>

                        <!-- TAB 3: DEPENSES -->
                        <div class="tab-pane fade" id="depenses-pane" role="tabpanel">
                            <form action="finance_action.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                <input type="hidden" name="action" value="add_expense">
                                <div class="mb-3">
                                    <label class="form-label x-small text-uppercase fw-bold text-muted ls-1">Description</label>
                                    <input type="text" name="description" class="form-control border-0 bg-light rounded-3 shadow-sm" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label x-small text-uppercase fw-bold text-muted ls-1">Montant</label>
                                    <input type="number" name="montant" class="form-control border-0 bg-light rounded-3 shadow-sm" required>
                                </div>
                                <button type="submit" class="btn btn-danger w-100 rounded-pill py-2 fw-bold">Valider la dépense</button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- État des Rubriques -->
            <?php if (($role == 'Administrateur' || $role == 'Concepteur') && !empty($cats)): ?>
                <div class="ag-glass border-0 rounded-4 overflow-hidden mb-3 shadow-sm">
                    <div class="bg-light p-2 border-bottom">
                        <h6 class="mb-0 fw-bold text-dark x-small text-uppercase ls-1">
                            <i class="fas fa-layer-group text-primary me-2"></i>État des Rubriques
                        </h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 x-small">
                            <thead class="bg-white text-secondary xx-small text-uppercase fw-bold">
                                <tr>
                                    <th class="ps-3">Rubrique</th>
                                    <th class="text-end pe-3">Total Perçu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cats as $cat): ?>
                                <tr>
                                    <td class="ps-3 fw-bold text-dark"><?php echo htmlspecialchars($cat['libelle']); ?></td>
                                    <td class="text-end pe-3 fw-bold text-primary"><?php echo number_format($cat['total_percu'] ?? 0, 0, ',', ' '); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right: Business Journal -->
        <div class="col-lg-7 col-md-12">
            <div class="ag-glass border-0 rounded-4 overflow-hidden shadow-sm">
                <div class="bg-dark p-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-white small text-uppercase ls-1">
                        <i class="fas fa-history text-warning me-2"></i>Journal des Mouvements
                    </h6>
                    <span class="badge bg-white text-dark rounded-pill"><?php echo count($historique); ?></span>
                </div>
                <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light sticky-top shadow-sm">
                            <tr class="text-secondary xx-small text-uppercase fw-bold">
                                <th class="ps-3 py-2">Date</th>
                                <th class="py-2">Bénéficiaire</th>
                                <th class="py-2">Objet</th>
                                <th class="text-end py-2">Montant</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <?php foreach ($historique as $h): ?>
                            <tr>
                                <td class="ps-3 text-secondary py-2" style="font-size: 0.75rem;"><?php echo date('d/m/y', strtotime($h['date_paiement'])); ?></td>
                                <td class="py-2">
                                    <div class="fw-bold text-dark" style="font-size: 0.8rem;">
                                        <?php 
                                        if(!empty($h['nom'])) echo htmlspecialchars($h['nom'] . ' ' . $h['prenoms']);
                                        else echo htmlspecialchars($h['donateur'] ?? 'N/A');
                                        ?>
                                    </div>
                                </td>
                                <td class="py-2"><?php echo htmlspecialchars($h['motif'] ?? 'Divers'); ?></td>
                                <td class="text-end fw-bold py-2">
                                    <?php echo number_format($h['montant_paye'], 0, ',', ' '); ?> F
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Configuration Zone -->
            <?php if ($role == 'Administrateur' || $role == 'Concepteur'): ?>
            <div class="row g-2 mt-2">
                <div class="col-md-6">
                    <div class="ag-glass border-0 rounded-4 p-3 shadow-sm border-start border-info border-4">
                        <h6 class="fw-bold mb-3 text-info x-small text-uppercase ls-1">Nouvelle Rubrique</h6>
                        <form action="finance_action.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                            <input type="hidden" name="action" value="add_category">
                            <input type="text" name="libelle" class="form-control form-control-sm border-0 bg-light mb-2" placeholder="Nom de rubrique..." required>
                            <input type="number" name="montant" class="form-control form-control-sm border-0 bg-light mb-2" placeholder="Prix standard (optionnel)">
                            <button type="submit" class="btn btn-info btn-sm w-100 text-white fw-bold py-1">Créer</button>
                        </form>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="ag-glass border-0 rounded-4 p-3 shadow-sm border-start border-warning border-4">
                        <h6 class="fw-bold mb-3 text-warning x-small text-uppercase ls-1">Réapprovisionnement</h6>
                        <form action="finance_action.php" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                            <input type="hidden" name="action" value="reappro_stock">
                            <select name="category_id" class="form-select form-select-sm border-0 bg-light mb-2">
                                <?php foreach ($cats as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['libelle']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="quantite" class="form-control form-control-sm border-0 bg-light mb-2" placeholder="Quantité à ajouter" required>
                            <button type="submit" class="btn btn-warning btn-sm w-100 fw-bold py-1">Ajouter au stock</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    const filterClasse = document.getElementById('filter_classe');
    const inputEleveSearch = document.getElementById('search_eleve');
    const hiddenEleveId = document.getElementById('selected_eleve_id');
    const autocompleteBox = document.getElementById('eleve_autocomplete');
    const checkExo = document.getElementById('check_exo');
    const blocPaiement = document.getElementById('bloc_paiement');
    const blocMotif = document.getElementById('bloc_motif');
    const btnSubmit = document.getElementById('btn_submit');
    const inputMontant = document.getElementById('input_montant');
    
    const elevesData = <?php echo json_encode($eleves_payables, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?>;

    function toggleExo() {
        const isExo = checkExo.checked;
        blocPaiement.style.display = isExo ? 'none' : 'block';
        blocMotif.style.display = isExo ? 'block' : 'none';
        btnSubmit.innerText = isExo ? "Valider l'Exonération" : "Valider Paiement élève";
        btnSubmit.className = isExo ? "btn btn-warning w-100 rounded-pill py-2 fw-bold" : "btn btn-success w-100 rounded-pill py-2 fw-bold";
    }

    function renderAutocomplete() {
        const query = inputEleveSearch.value.trim().toLowerCase();
        const classId = filterClasse ? filterClasse.value : "";
        
        const filtered = elevesData.filter(el => {
            const matchQuery = el.nom.toLowerCase().includes(query) || (el.matricule && el.matricule.toLowerCase().includes(query));
            const matchClass = !classId || String(el.classe_id) === String(classId);
            return matchQuery && matchClass;
        }).slice(0, 10);

        if (filtered.length === 0 || query === "") {
            autocompleteBox.style.display = "none";
            return;
        }

        autocompleteBox.innerHTML = filtered.map(el => `
            <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center ${el.selectable ? '' : 'disabled bg-light'}" 
                    onclick="selectEleve(${el.id}, '${el.nom.replace(/'/g, "\\'")}', ${el.selectable}, '${el.status_label}')">
                <div>
                    <div class="fw-bold">${el.nom}</div>
                    <small class="text-muted">${el.classe}</small>
                </div>
                <span class="badge ${el.status_class} rounded-pill">${el.status_label}</span>
            </button>
        `).join('');
        autocompleteBox.style.display = "block";
    }

    window.selectEleve = function(id, name, selectable, status) {
        if (!selectable) {
            alert("Cet élève est déjà " + status);
            return;
        }
        hiddenEleveId.value = id;
        inputEleveSearch.value = name;
        autocompleteBox.style.display = "none";
        
        const el = elevesData.find(e => e.id === id);
        if (el && inputMontant && !checkExo.checked) {
            const reste = el.montant_attendu - el.total_paye;
            inputMontant.value = reste > 0 ? reste : el.montant_attendu;
        }
    }

    if (inputEleveSearch) {
        inputEleveSearch.addEventListener('input', renderAutocomplete);
        inputEleveSearch.addEventListener('focus', renderAutocomplete);
    }

    document.addEventListener('click', (e) => {
        if (autocompleteBox && !inputEleveSearch.contains(e.target) && !autocompleteBox.contains(e.target)) {
            autocompleteBox.style.display = "none";
        }
    });

    // Animation Counter-up pour les KPIs Finance
    document.addEventListener("DOMContentLoaded", () => {
        const counters = document.querySelectorAll('.ag-counter');
        const duration = 1500; // ms

        counters.forEach(counter => {
            const target = parseFloat(counter.getAttribute('data-target'));
            if (isNaN(target)) return;

            const startTime = performance.now();
            
            function updateCounter(currentTime) {
                const elapsedTime = currentTime - startTime;
                const progress = Math.min(elapsedTime / duration, 1);
                
                // Ease out quad
                const easeProgress = progress * (2 - progress);
                const currentVal = target * easeProgress;
                
                counter.innerText = new Intl.NumberFormat('fr-FR', { 
                    maximumFractionDigits: 0 
                }).format(Math.floor(currentVal));
                
                if (progress < 1) {
                    requestAnimationFrame(updateCounter);
                } else {
                    counter.innerText = new Intl.NumberFormat('fr-FR', { 
                        maximumFractionDigits: 0 
                    }).format(target);
                }
            }
            
            requestAnimationFrame(updateCounter);
        });
    });
</script>
<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

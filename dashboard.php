<?php
require 'session_check.php';
require 'config/db.php';

// --- LOGIQUE RÉCUPÉRATION DES CLASSES (RESTAURÉE) ---
// 1. Récupérer l'année active
$annee_active = $annee_scolaire_info ?? null;

// 2. Récupérer le nom de l'école
$sql_ecole = 'SELECT nom_ecole FROM ecole_info WHERE 1=1';
$params_ecole = [];
if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
    $sql_ecole .= ' AND ecole_id = ?';
    $params_ecole[] = (int)($_SESSION['ecole_id'] ?? 1);
}
$sql_ecole .= ' LIMIT 1';
$stmt_ecole = $pdo->prepare($sql_ecole);
$stmt_ecole->execute($params_ecole);
$ecole_info = $stmt_ecole->fetch();
$nom_ecole = $ecole_info ? $ecole_info['nom_ecole'] : 'GESCO-BF';

$classes_dashboard = [];
if ($annee_active) {
    if ($role == 'Administrateur' || $role == 'Concepteur') {
        // L'admin et le concepteur voient toutes les classes
        $sql = 'SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ?';
        $params = [$annee_active['id']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        $sql .= ' ORDER BY niveau, section';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $classes_dashboard = $stmt->fetchAll();
    } elseif ($role == 'Enseignant') {
        // L'enseignant ne voit que SA classe
        $sql = 'SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ? AND enseignant_id = ?';
        $params = [$annee_active['id'], $_SESSION['enseignant_id'] ?? 0];
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
    }
}

/**
 * Retourne le nom complet d'un niveau à partir de son sigle
 */
function get_full_niveau_name($sigle) {
    $sigles = [
        'CP1' => 'Cours Préparatoire 1',
        'CP2' => 'Cours Préparatoire 2',
        'CE1' => 'Cours Élémentaire 1',
        'CE2' => 'Cours Élémentaire 2',
        'CM1' => 'Cours Moyen 1',
        'CM2' => 'Cours Moyen 2'
    ];
    return $sigles[strtoupper($sigle)] ?? $sigle;
}

// --- RÉCUPÉRATION EMPLOI DU TEMPS DU JOUR (POUR LES ENSEIGNANTS) ---
$planning_du_jour = [];
$jour_actuel = null;
if ($role == 'Enseignant' && !empty($classes_dashboard)) {
    $jours_fr = [
        1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 
        4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'
    ];
    $jour_index = date('N'); 
    $jour_actuel = $jours_fr[$jour_index] ?? 'Jour inconnu';

    if ($jour_actuel) {
        $classe_ids = array_column($classes_dashboard, 'id');
        $placeholders = implode(',', array_fill(0, count($classe_ids), '?'));
        $sql_planning = "SELECT edt.*, m.libelle as matiere_libelle 
                         FROM emploi_du_temps edt
                         JOIN matieres m ON edt.matiere_id = m.id
                         WHERE edt.classe_id IN ($placeholders) AND edt.jour = ?
                         ORDER BY edt.heure_debut ASC";
        $stmt_pl = $pdo->prepare($sql_planning);
        $params_pl = array_merge($classe_ids, [$jour_actuel]);
        $stmt_pl->execute($params_pl);
        $planning_du_jour = $stmt_pl->fetchAll();
    }
}

// --- CALCUL DES STATISTIQUES DE L'ÉCOLE ---
$stats = [
    'effectif_total' => 0,
    'nb_classes' => 0,
    'nb_enseignants' => 0,
    'nb_matieres' => 0,
    'eleves_garcons' => 0,
    'eleves_filles' => 0,
    'taux_reussite' => 0,
    'taux_echec' => 0,
    'moyenne_generale' => 0,
    'eleves_admis' => 0,
    'eleves_echoues' => 0,
    'eleves_sans_notes' => 0
];

if ($annee_active) {
    // Effectif total (élèves actifs de l'année active)
    $stmt_eff = $pdo->prepare('
        SELECT COUNT(*) FROM eleves e
        INNER JOIN inscriptions i ON e.id = i.eleve_id
        INNER JOIN classes c ON i.classe_id = c.id
        WHERE i.annee_id = ? AND e.statut IN ("Actif", "Redoublant")
    ');
    $stmt_eff->execute([$annee_active['id']]);
    $stats['effectif_total'] = $stmt_eff->fetchColumn();
    if (function_exists('table_has_column') && table_has_column($pdo, 'inscriptions', 'ecole_id')) {
        $sql_eff_tenant = '
            SELECT COUNT(*) FROM eleves e
            INNER JOIN inscriptions i ON e.id = i.eleve_id
            INNER JOIN classes c ON i.classe_id = c.id
            WHERE i.annee_id = ? AND e.statut IN ("Actif", "Redoublant")
        ';
        $params_eff_tenant = [$annee_active['id']];
        if (table_has_column($pdo, 'inscriptions', 'ecole_id')) {
            $sql_eff_tenant .= ' AND i.ecole_id = ?';
            $params_eff_tenant[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        if (table_has_column($pdo, 'eleves', 'ecole_id')) {
            $sql_eff_tenant .= ' AND e.ecole_id = ?';
            $params_eff_tenant[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        if (table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql_eff_tenant .= ' AND c.ecole_id = ?';
            $params_eff_tenant[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        $stmt_eff_tenant = $pdo->prepare($sql_eff_tenant);
        $stmt_eff_tenant->execute($params_eff_tenant);
        $stats['effectif_total'] = (int)$stmt_eff_tenant->fetchColumn();
    }

    // Répartition par sexe and other basic counts are now handled by stats.php via StudentService
    // to be role-aware (filtering by teacher class if necessary).
    // Manual school-wide stats (classes, teachers, matieres) remain for non-teacher roles.
    if ($role !== 'Enseignant') {
        // Nombre de classes
        $stmt_cl = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE annee_scolaires_id = ?');
        $stmt_cl->execute([$annee_active['id']]);
        $stats['nb_classes'] = $stmt_cl->fetchColumn();
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $stmt_cl_tenant = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE annee_scolaires_id = ? AND ecole_id = ?');
            $stmt_cl_tenant->execute([$annee_active['id'], (int)($_SESSION['ecole_id'] ?? 1)]);
            $stats['nb_classes'] = (int)$stmt_cl_tenant->fetchColumn();
        }

        // Nombre d'enseignants (distincts)
        $stmt_ens = $pdo->prepare('
            SELECT COUNT(DISTINCT enseignant_id) FROM classes
            WHERE annee_scolaires_id = ? AND enseignant_id IS NOT NULL
        ');
        $stmt_ens->execute([$annee_active['id']]);
        $stats['nb_enseignants'] = $stmt_ens->fetchColumn();
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $stmt_ens_tenant = $pdo->prepare('
                SELECT COUNT(DISTINCT enseignant_id) FROM classes
                WHERE annee_scolaires_id = ? AND enseignant_id IS NOT NULL AND ecole_id = ?
            ');
            $stmt_ens_tenant->execute([$annee_active['id'], (int)($_SESSION['ecole_id'] ?? 1)]);
            $stats['nb_enseignants'] = (int)$stmt_ens_tenant->fetchColumn();
        }

        // Nombre de matières (année active)
        $stmt_mat = $pdo->prepare('
            SELECT COUNT(DISTINCT m.libelle)
            FROM matieres m
            JOIN classes c ON c.niveau = m.niveau
            WHERE c.annee_scolaires_id = ?
        ');
        $stmt_mat->execute([$annee_active['id']]);
        $stats['nb_matieres'] = $stmt_mat->fetchColumn();
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql_mat_tenant = '
                SELECT COUNT(DISTINCT m.libelle)
                FROM matieres m
                JOIN classes c ON c.niveau = m.niveau
                WHERE c.annee_scolaires_id = ? AND c.ecole_id = ?
            ';
            $params_mat_tenant = [$annee_active['id'], (int)($_SESSION['ecole_id'] ?? 1)];
            if (table_has_column($pdo, 'matieres', 'ecole_id')) {
                $sql_mat_tenant .= ' AND m.ecole_id = ?';
                $params_mat_tenant[] = (int)($_SESSION['ecole_id'] ?? 1);
            }
            $stmt_mat_tenant = $pdo->prepare($sql_mat_tenant);
            $stmt_mat_tenant->execute($params_mat_tenant);
            $stats['nb_matieres'] = (int)$stmt_mat_tenant->fetchColumn();
        }
    }

    // Base stats (gender distribution) are still used from global calculations
    // Success/Failure stats and Best Student are now handled by stats.php -> StudentService 
    // to ensure consistency with the Analytics page (Annual calculation).
}
$page_title = "Tableau de Bord";
require_once 'stats.php'; // Optimized statistics for the modern UI

// --- Calcul du nombre d'impayés (recouvrement) pour l'aperçu analytique ---
$impayes_count = 0;
if (!function_exists('table_exists_local')) {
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
}

if ($annee_active) {
    $ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

    $ecole_type = 'publique';
    if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_type')) {
        $sql_ecole_type = "SELECT ecole_type FROM ecole_info WHERE 1=1";
        $params_ecole_type = [];
        if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
            $sql_ecole_type .= " AND ecole_id = ?";
            $params_ecole_type[] = $ecole_id;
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

    $sql_ce = "SELECT id, montant_standard FROM finance_categories WHERE libelle = ? AND annee_scolaires_id = ?";
    $params_ce = [$fee_label, $annee_active['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_categories', 'ecole_id')) {
        $sql_ce .= " AND ecole_id = ?";
        $params_ce[] = $ecole_id;
    }
    $sql_ce .= " LIMIT 1";
    $stmt_ce = $pdo->prepare($sql_ce);
    $stmt_ce->execute($params_ce);
    $cotisation_ce = $stmt_ce->fetch();

    if ($cotisation_ce) {
        $montant_attendu = (float)$cotisation_ce['montant_standard'];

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

        $sql = "SELECT e.id, e.classe_id, c.id as classe_id,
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

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $eleves_raw = $stmt->fetchAll();

        foreach ($eleves_raw as $el) {
            $paye = (float)($el['total_paye'] ?? 0);
            $montant_attendu_classe = $is_privee
                ? (float)($tarifs_by_classe[(int)$el['classe_id']] ?? 0)
                : $montant_attendu;
            $est_exonere = !empty($el['nb_exonerations']) && $el['nb_exonerations'] > 0;

            if ($est_exonere) {
                continue;
            }
            if ($is_privee && $montant_attendu_classe <= 0) {
                continue;
            }
            if (($montant_attendu_classe - $paye) > 0) {
                $impayes_count++;
            }
        }
    }
}

// --- RÉCUPÉRATION ÉVÉNEMENTS (RÉTABLI) ---
$evt_alert = null;
$show_evt_alert = false;
if ($annee_active) {
    // Note: $ecole_info a déjà été récupéré en début de fichier
    $afficher_evenements = $ecole_info['afficher_evenements'] ?? 0;
    if ($role == 'Administrateur' || $role == 'Concepteur' || ($role == 'Enseignant' && $afficher_evenements)) {
        $show_evt_alert = true;
        // On récupère le prochain événement à venir (ou en cours)
        $sql_events = "SELECT * FROM evenements WHERE date_fin >= DATE(NOW())";
        $params_events = [];
        if (function_exists('table_has_column') && table_has_column($pdo, 'evenements', 'ecole_id')) {
            $sql_events .= " AND ecole_id = ?";
            $params_events[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        $sql_events .= " ORDER BY date_debut ASC LIMIT 1";
        $stmt_events = $pdo->prepare($sql_events);
        $stmt_events->execute($params_events);
        $evt_alert = $stmt_events->fetch();
        
        // Si aucun événement futur, on ne montre pas l'alerte même si le flag est ON
        if (!$evt_alert) $show_evt_alert = false;
    }
}

include 'templates/header.php';
?>



<div class="ag-dashboard-container ag-animate-up">

    <!-- HEADER SECTION -->
    <div class="row mb-5 align-items-center">
        <div class="col-md-7">
            <div class="d-flex align-items-center">
                <div class="rounded-pill bg-primary bg-opacity-10 p-2 me-3 d-none d-md-block">
                    <div class="rounded-pill bg-primary text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px;">
                        <i class="fas fa-chart-pie fs-5"></i>
                    </div>
                </div>
                <div>
                    <h1 class="h3 fw-800 text-dark mb-0">Vue d'ensemble</h1>
                    <p class="text-muted small mb-0 fw-semibold text-uppercase ls-1">
                        <i class="fas fa-school me-1 text-primary"></i> <?php echo htmlspecialchars($nom_ecole); ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-5 text-end d-none d-md-block">
            <div class="ag-glass py-2 px-3 rounded-pill d-inline-flex align-items-center">
                <div class="text-end me-3">
                    <div class="fw-bold small"><?php echo htmlspecialchars($username); ?></div>
                    <div class="text-muted" style="font-size: 0.7rem;"><?php echo $role; ?></div>
                </div>
                <div class="vr mx-2 opacity-10"></div>
                <div class="ms-2">
                    <i class="far fa-calendar-alt text-primary me-1"></i>
                    <span class="fw-bold small"><?php echo date('d/m/Y'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <?php 
    $needs_setup = $role !== 'Enseignant' && (
        (empty($stats['nb_classes']) || $stats['nb_classes'] == 0) || 
        (empty($stats['nb_enseignants']) || $stats['nb_enseignants'] == 0) ||
        (empty($stats['effectif_total']) || $stats['effectif_total'] == 0)
    );
    ?>

    <!-- ONBOARDING BANNER (shown when school needs setup) -->
    <?php if ($needs_setup): ?>
    <div class="ag-onboarding-banner mb-5">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center">
                <div class="onboarding-icon me-3">
                    <i class="fas fa-rocket"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">🚀 Démarrez avec GESCO-BF</h6>
                    <p class="small mb-0 text-muted">Configurez votre école pour débloquer toutes les fonctionnalités.</p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="classes.php" class="btn btn-sm btn-action">Configurer</a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- BALANCED TOP GRID (2 COLUMNS) -->
    <div class="ag-top-grid">
        
        <!-- LEFT COLUMN: PRIORITIES -->
        <div class="ag-widget-card">
            <div class="ag-widget-title">
                <i class="fas fa-tasks me-2 text-danger"></i> Priorités & Actions
            </div>
            
            <div class="ag-priority-list">
                <?php if($impayes_count > 0): ?>
                <a href="finance.php" class="ag-priority-item">
                    <div class="ag-priority-counter bg-danger text-white"><?php echo $impayes_count; ?></div>
                    <div class="ag-priority-label">Élèves en situation d'impayés</div>
                    <div class="ag-priority-action"><i class="fas fa-chevron-right"></i></div>
                </a>
                <?php endif; ?>

                <?php if(isset($sans_notes) && $sans_notes > 0): ?>
                <a href="saisie_notes.php" class="ag-priority-item">
                    <div class="ag-priority-counter bg-warning text-dark"><?php echo $sans_notes; ?></div>
                    <div class="ag-priority-label">Saisies de notes en attente</div>
                    <div class="ag-priority-action"><i class="fas fa-chevron-right"></i></div>
                </a>
                <?php endif; ?>

                <?php if($show_evt_alert && $evt_alert): ?>
                <a href="planning.php" class="ag-priority-item">
                    <div class="ag-priority-counter bg-info text-white"><i class="far fa-calendar-alt"></i></div>
                    <div class="ag-priority-label">Prochain événement : <?php echo htmlspecialchars($evt_alert['titre']); ?></div>
                    <div class="ag-priority-action"><i class="fas fa-chevron-right"></i></div>
                </a>
                <?php endif; ?>

                <?php if($impayes_count == 0 && (isset($sans_notes) && $sans_notes == 0) && !$evt_alert): ?>
                <div class="text-center py-4">
                    <i class="fas fa-check-circle text-success fs-2 mb-2 opacity-25"></i>
                    <p class="small text-muted mb-0">Aucune action urgente pour le moment.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT COLUMN: SEARCH & INSIGHTS -->
        <div class="ag-widget-card">
            <div class="ag-widget-title">
                <i class="fas fa-search me-2 text-primary"></i> Recherche & Performance
            </div>
            
            <!-- Quick Search Box -->
            <div class="mb-4" style="position: relative;">
                <div class="input-group">
                    <span class="input-group-text border-end-0 bg-light"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" id="quickSearchInput" class="form-control border-start-0 bg-light" placeholder="Rechercher un élève..." autocomplete="off">
                </div>
                <div id="quickSearchResults" class="mt-2" style="display:none; position: absolute; z-index: 100; width: 100%; max-width: 400px;">
                    <div class="list-group list-group-flush rounded shadow-lg border" id="resultsList" style="max-height:250px; overflow-y:auto; background: white;"></div>
                </div>
            </div>

            <!-- Best Student Insight -->
            <?php if(isset($best_student) && $best_student): ?>
            <div class="p-3 rounded-lg border bg-light mt-auto">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success bg-opacity-10 p-2 me-3">
                        <i class="fas fa-trophy text-success fs-5"></i>
                    </div>
                    <div>
                        <div class="text-uppercase text-muted" style="font-size: var(--fs-11); letter-spacing: 0.5px;">Major de Promotion</div>
                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($best_student['nom'] . ' ' . $best_student['prenoms']); ?></div>
                        <div class="text-success fw-bold small"><?php echo number_format($best_student['moyenne'], 2); ?>/10 <span class="text-muted fw-normal ms-1">• <?php echo htmlspecialchars($best_student['niveau'] . ($best_student['section'] ? ' ' . $best_student['section'] : '')); ?></span></div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="p-3 rounded-lg border bg-light mt-auto text-center">
                <div class="text-muted small italic">Données de performance en attente de calcul.</div>
            </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- QUICK ACCESS TO CLASSES -->
    <div class="row g-4 mb-5">
        <div class="col-lg-12">
            <div class="ag-glass shadow-sm border-0 rounded-lg p-4">
                    <div class="ag-zone-label mb-0">
                        <i class="fas fa-chalkboard me-2 text-info"></i> Mes Classes
                    </div>
                
                <?php if (!empty($classes_dashboard)): ?>
                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
                    <?php foreach ($classes_dashboard as $cls): ?>
                        <div class="col">
                            <a href="classe_details.php?id=<?php echo $cls['id']; ?>" class="ag-class-card shadow-sm btn-ux" data-ux="loading">
                                <span class="sigle"><?php echo htmlspecialchars($cls['niveau']); ?> <?php echo htmlspecialchars($cls['section'] ?? ''); ?></span>
                                <span class="full-name"><?php echo htmlspecialchars(get_full_niveau_name($cls['niveau'])); ?></span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                    <div class="text-center py-4 bg-light rounded-lg">
                        <i class="fas fa-school text-muted fs-3 mb-2 d-block opacity-25"></i>
                        <p class="small text-muted mb-0">Aucune classe disponible.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($annee_active && in_array($role, ['Administrateur', 'Concepteur', 'Enseignant'])): ?>

    <!-- ZONE ADMINISTRATION -->
    <div class="ag-zone-label mt-4 mb-3">
        <i class="fas fa-cog me-1"></i> Administration
    </div>
    <div class="row mb-5">
        <div class="col-12">
            <div class="row g-4">
                <!-- Group 1: PÉDAGOGIE -->
                <div class="col-12 mb-4">
                    <div class="ag-zone-label mb-3">Pédagogie & Évaluations</div>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                        <?php if(can_access('students')): ?>
                        <div class="col">
                            <a href="eleves.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-blue"><i class="fas fa-user-graduate"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Gestion des Élèves</div>
                                    <div class="card-subtitle">Inscriptions et dossiers</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php if(can_access('notes')): ?>
                        <div class="col">
                            <a href="saisie_notes.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-blue"><i class="fas fa-users"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Saisie par Classe</div>
                                    <div class="card-subtitle">Session groupée par matière</div>
                                </div>
                            </a>
                        </div>
                        <div class="col">
                            <a href="saisie_indiv.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-blue"><i class="fas fa-user-edit"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Saisie par Élève</div>
                                    <div class="card-subtitle">Toutes les notes d'un élève</div>
                                </div>
                            </a>
                        </div>
                        <div class="col">
                            <a href="saisie_fluide.php" class="ag-nav-card btn-ux bg-gradient-light border-primary" data-ux="loading">
                                <div class="ag-icon-square bg-primary text-white"><i class="fas fa-bolt"></i></div>
                                <div class="card-content">
                                    <div class="card-title text-primary fw-bold">Saisie Rapide <span class="badge bg-primary ms-1" style="font-size: 8px;">BETA</span></div>
                                    <div class="card-subtitle">Interface moderne & rapide</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php if(can_access('bulletins')): ?>
                        <div class="col">
                            <a href="bulletins.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-red"><i class="fas fa-file-alt"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Bulletins & Bilans</div>
                                    <div class="card-subtitle">Génération et impression</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php if(can_access('subjects')): ?>
                        <div class="col">
                            <a href="matieres.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-blue"><i class="fas fa-book"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Matières</div>
                                    <div class="card-subtitle">Coefficients et catégories</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Group 1.5: IA & ANALYTICS -->
                <?php if ($role == 'Administrateur' || $role == 'Concepteur'): ?>
                <div class="col-12 mb-4">
                    <div class="ag-zone-label mb-3">Intelligence & Analyse de Données</div>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                        <div class="col">
                            <a href="analytique.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-purple"><i class="fas fa-chart-line"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Analytique Globale</div>
                                    <div class="card-subtitle">Performance école & tendances</div>
                                </div>
                            </a>
                        </div>
                        <div class="col">
                            <a href="ai_alerts.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-red"><i class="fas fa-brain"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Antigravity Predictor</div>
                                    <div class="card-subtitle">Monitoring des élèves à risque</div>
                                </div>
                            </a>
                        </div>
                        <div class="col">
                            <a href="ia_dashboard.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-info"><i class="fas fa-robot"></i></div>
                                <div class="card-content">
                                    <div class="card-title">IA Insights</div>
                                    <div class="card-subtitle">Résumé assisté par IA</div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Group 2: GESTION -->
                <div class="col-12 mb-4">
                    <div class="admin-group-title mb-3">Gestion & Personnel</div>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                        <?php if(can_access('finance')): ?>
                        <div class="col">
                            <a href="finance.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-green"><i class="fas fa-coins"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Caisse & Scolarité</div>
                                    <div class="card-subtitle">Suivi des paiements</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php if(can_access('teachers')): ?>
                        <div class="col">
                            <a href="enseignants.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-amber"><i class="fas fa-chalkboard-teacher"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Enseignants</div>
                                    <div class="card-subtitle">Personnel et planning</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php if(can_access('promotion')): ?>
                        <div class="col">
                            <a href="promotion.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-blue"><i class="fas fa-rocket"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Passage d'Année</div>
                                    <div class="card-subtitle">Promotions et redoublements</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Group 3: CONFIGURATION -->
                <div class="col-12">
                    <div class="admin-group-title mb-3">Configuration</div>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                        <?php if(can_access('classes')): ?>
                        <div class="col">
                            <a href="classes.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-neutral"><i class="fas fa-school"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Parc des Classes</div>
                                    <div class="card-subtitle">Structure et niveaux</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php if(can_access('settings')): ?>
                        <div class="col">
                            <a href="ecole.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-blue"><i class="fas fa-cogs"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Paramètres École</div>
                                    <div class="card-subtitle">Identité et accès</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php if(can_access('cep')): ?>
                        <div class="col">
                            <a href="cep.php" class="ag-nav-card btn-ux" data-ux="loading">
                                <div class="ag-icon-square bg-amber"><i class="fas fa-award"></i></div>
                                <div class="card-content">
                                    <div class="card-title">Session CEP</div>
                                    <div class="card-subtitle">Examens de fin d'année</div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STATISTIQUES SECONDAIRES & RECORDS -->
    <div class="row g-4 mb-5">
        <div class="col-lg-12">
            <div class="glass-secondary p-4">
                <div class="row g-4 d-flex align-items-stretch">
                    <div class="col-md-6 border-end">
                        <div class="d-flex justify-content-between mb-3">
                            <span class="ag-zone-label mb-0">Répartition par Genre</span>
                            <i class="fas fa-venus-mars text-primary" style="font-size: var(--fs-13);"></i>
                        </div>
                        <?php if ($stats['effectif_total'] > 0): ?>
                        <div class="d-flex align-items-center justify-content-around mb-3">
                            <div class="text-center">
                                <div class="h4 mb-0" style="font-size: var(--fs-15);"><?php echo $eleves_garcons; ?></div>
                                <div class="text-muted" style="font-size: var(--fs-11);">Garçons</div>
                            </div>
                            <div class="text-center">
                                <div class="h4 mb-0" style="font-size: var(--fs-15); color: #EF4444;"><?php echo $eleves_filles; ?></div>
                                <div class="text-muted" style="font-size: var(--fs-11);">Filles</div>
                            </div>
                        </div>
                        <div class="progress" style="height: 6px; border-radius: 10px;">
                            <?php 
                            $perc_m = $total_eleves > 0 ? ($eleves_garcons / $total_eleves * 100) : 0;
                            $perc_f = $total_eleves > 0 ? ($eleves_filles / $total_eleves * 100) : 0;
                            ?>
                            <div class="progress-bar bg-primary" style="width: <?php echo $perc_m; ?>%"></div>
                            <div class="progress-bar bg-danger" style="width: <?php echo $perc_f; ?>%"></div>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-users text-muted fs-4 mb-2 d-block opacity-25"></i>
                            <p class="small text-muted mb-0">Aucun élève inscrit</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between mb-3">
                            <span class="ag-zone-label mb-0">Bilan Performance</span>
                            <i class="fas fa-chart-line text-success" style="font-size: var(--fs-13);"></i>
                        </div>
                        <div class="d-flex align-items-center justify-content-around">
                            <div class="text-center">
                                <div class="h4 mb-0" style="font-size: var(--fs-15); color: #10B981;"><?php echo number_format($moyenne_ecole, 2); ?></div>
                                <div class="text-muted" style="font-size: var(--fs-11);">Moyenne Générale</div>
                            </div>
                            <div class="text-center">
                                <div class="h4 mb-0" style="font-size: var(--fs-15); color: #3B82F6;"><?php echo $stats['effectif_total']; ?></div>
                                <div class="text-muted" style="font-size: var(--fs-11);">Élèves Actifs</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php endif; ?>

    <!-- FOOOTER -->
    <div class="text-center mt-5 mb-5 text-muted small opacity-50">
        &copy; <?php echo date('Y'); ?> GESCO-MULTI | <i class="fas fa-shield-alt mx-1"></i> Système Sécurisé
    </div>

</div> <!-- Fermeture ag-dashboard-container -->


<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('quickSearchInput');
    const classSelect = document.getElementById('quickSearchClass');
    const resultsContainer = document.getElementById('quickSearchResults');
    const resultsList = document.getElementById('resultsList');
    
    let debounceTimer;

    function performSearch() {
        const term = searchInput.value.trim();
        const classId = classSelect ? classSelect.value : 0;
        const anneeId = "<?php echo $annee_active['id'] ?? ''; ?>";

        if (term.length < 2) {
            resultsContainer.style.display = 'none';
            resultsList.innerHTML = '';
            return;
        }

        // Loading skeleton
        resultsList.innerHTML = `
            <div class="ag-skeleton-row p-3">
                <div class="ag-skeleton ag-skeleton-avatar" style="width:36px;height:36px;border-radius:50%;min-width:36px"></div>
                <div class="ag-skeleton-text ms-3 flex-grow-1">
                    <div class="ag-skeleton ag-skeleton-line mb-2" style="height:11px;width:65%"></div>
                    <div class="ag-skeleton ag-skeleton-line" style="height:10px;width:45%"></div>
                </div>
            </div>
            <div class="ag-skeleton-row p-3">
                <div class="ag-skeleton ag-skeleton-avatar" style="width:36px;height:36px;border-radius:50%;min-width:36px"></div>
                <div class="ag-skeleton-text ms-3 flex-grow-1">
                    <div class="ag-skeleton ag-skeleton-line mb-2" style="height:11px;width:55%"></div>
                    <div class="ag-skeleton ag-skeleton-line" style="height:10px;width:40%"></div>
                </div>
            </div>`;
        resultsContainer.style.display = 'block';


        fetch(`api/search_eleve.php?term=${encodeURIComponent(term)}&classe_id=${classId}&annee_id=${anneeId}`)
            .then(async (response) => {
                const raw = await response.text();
                let data;
                try {
                    data = JSON.parse(raw);
                } catch (e) {
                    throw new Error('Réponse JSON invalide');
                }
                if (!response.ok) {
                    const message = (data && data.error) ? data.error : `Erreur HTTP ${response.status}`;
                    throw new Error(message);
                }
                return data;
            })
            .then(data => {
                resultsList.innerHTML = '';
                if (!Array.isArray(data)) {
                    throw new Error('Format de réponse inattendu');
                }
                 
                if (data.length > 0) {
                    data.forEach(student => {
                        const item = document.createElement('a');
                        item.href = `dossier_eleve.php?id=${student.id}`;
                        item.className = 'ag-search-result-item';

                        const initials = (student.nom_complet || '?').split(' ').filter(Boolean).map(w=>w[0]).slice(0,2).join('').toUpperCase();

                        let statusBadge = '';
                        if (student.statut === 'Actif') statusBadge = '<span class="badge bg-success-subtle text-success rounded-pill ms-1" style="font-size:10px">Actif</span>';
                        else if (student.statut === 'Redoublant') statusBadge = '<span class="badge bg-warning-subtle text-warning rounded-pill ms-1" style="font-size:10px">Redoublant</span>';
                        else statusBadge = `<span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1" style="font-size:10px">${student.statut}</span>`;

                        let financeDot = '';
                        if (student.statut_finance === 'ok') financeDot = '<span class="badge bg-success ms-1" style="font-size:9px;padding:2px 5px">✓ Payé</span>';
                        else if (student.statut_finance === 'partiel') financeDot = '<span class="badge bg-warning text-dark ms-1" style="font-size:9px;padding:2px 5px">Partiel</span>';
                        else if (student.statut_finance === 'non_paye') financeDot = '<span class="badge bg-danger ms-1" style="font-size:9px;padding:2px 5px">Impayé</span>';

                        item.innerHTML = `
                            <div class="result-avatar">${initials}</div>
                            <div class="flex-grow-1">
                                <div class="result-name">${student.nom_complet} ${statusBadge} ${financeDot}</div>
                                <div class="result-meta"><i class="fas fa-id-badge me-1"></i>${student.matricule} &bull; <i class="fas fa-chalkboard me-1"></i>${student.classe}</div>
                            </div>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        `;
                        resultsList.appendChild(item);
                    });
                    resultsContainer.style.display = 'block';
                } else {
                    resultsList.innerHTML = `
                        <div class="p-4 text-center">
                            <div style="font-size:1.8rem;opacity:0.25;margin-bottom:8px">🔍</div>
                            <div class="fw-medium small text-dark">Aucun élève pour &laquo;${term}&raquo;</div>
                            <div class="text-muted" style="font-size:11px">Vérifiez l'orthographe ou utilisez le matricule</div>
                        </div>
                    `;
                    resultsContainer.style.display = 'block';
                }
            })
            .catch(err => {
                console.error('Search error:', err);
                resultsList.innerHTML = `<div class="p-3 text-center text-danger">Erreur lors de la recherche: ${err.message || 'inconnue'}</div>`;
                resultsContainer.style.display = 'block';
            });
    }

    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(performSearch, 300);
    });

    if (classSelect) {
        classSelect.addEventListener('change', function() {
            if (searchInput.value.trim().length >= 2) {
                performSearch();
            }
        });
    }

    // Close results when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !resultsContainer.contains(e.target)) {
            resultsContainer.style.display = 'none';
        }
    });
    
    // Re-open if input is focused and has content
    searchInput.addEventListener('focus', function() {
        if (searchInput.value.trim().length >= 2 && resultsList.children.length > 0) {
            resultsContainer.style.display = 'block';
        }
    });
});

// ── Counter Animation (data-count) ─────────────────────
function agCountUp(el, target, duration) {
    duration = duration || 700;
    const start = performance.now();
    const num = parseFloat(target);
    const isFloat = String(target).includes('.');
    function tick(now) {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = isFloat ? (eased * num).toFixed(1) : Math.round(eased * num).toLocaleString('fr-FR');
        if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
}
document.addEventListener('DOMContentLoaded', function() {
    const io = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting && !entry.target._counted) {
                entry.target._counted = true;
                agCountUp(entry.target, entry.target.dataset.count);
            }
        });
    }, { threshold: 0.3 });
    document.querySelectorAll('[data-count]').forEach(function(el) {
        el.textContent = '0';
        io.observe(el);
    });
});
</script>

<?php include 'templates/footer.php'; ?>


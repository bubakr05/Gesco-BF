<?php
require 'session_check.php';
require 'config/db.php';

// --- 1. RÉCUPÉRATION DES DONNÉES DE BASE ---
$annee_active = null;
$classes_cm2 = [];
$error_info = '';

// 1a. Trouver l'année scolaire active
try {
    $annee_id = (int)($selected_annee_id ?? 0);
    $sql_annee = 'SELECT * FROM annees_scolaires WHERE id = ?';
    $params_annee = [$annee_id];
    $sql_annee .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_annee, $ecole_id);
    $stmt_annee = $pdo->prepare($sql_annee);
    $stmt_annee->execute($params_annee);
    $annee_active = $stmt_annee->fetch();
    if (!$annee_active) {
        throw new Exception("Aucune année scolaire n'est active.");
    }
} catch (Exception $e) {
    $error_info = $e->getMessage();
}

// 1b. Récupérer les classes de CM2 (filtrées par rôle)
if ($annee_active) {
    $sql_classes = 'SELECT c.id, c.section, e.nom, e.prenoms,
                           (SELECT COUNT(*) FROM eleves el WHERE el.classe_id = c.id AND el.statut IN ("Actif", "Diplômé", "Redoublant")) as effectif
                    FROM classes c
                    LEFT JOIN enseignants e ON c.enseignant_id = e.id
                    WHERE c.annee_scolaires_id = :annee_id AND c.niveau = "CM2"';
    
    $params_classes = [':annee_id' => $annee_active['id']];
    
    if ($role == 'Enseignant') {
        $sql_classes .= ' AND c.enseignant_id = :ens_id';
        $params_classes[':ens_id'] = $_SESSION['enseignant_id'] ?? 0;
    }
    if (table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_classes .= ' AND c.ecole_id = :ecole_id';
        $params_classes[':ecole_id'] = $ecole_id;
    }
    $sql_classes .= ' ORDER BY c.section';
    
    $stmt_classes = $pdo->prepare($sql_classes);
    $stmt_classes->execute($params_classes);
    $classes_cm2 = $stmt_classes->fetchAll();
}

// Calcul des statistiques globales
$total_eleves_cm2 = 0;
foreach ($classes_cm2 as $c) {
    $total_eleves_cm2 += $c['effectif'];
}
$total_classes_cm2 = count($classes_cm2);

$page_title = "Préparation CEP - Dashboard";
include 'templates/header.php';
?>

<div class="container mt-3">
    <!-- Hero / Header Section -->
    <div class="row align-items-center mb-4 bg-white py-3 rounded-4 shadow-sm border-start border-primary border-5">
        <div class="col-md-8 ps-4">
            <h1 class="h2 fw-bold text-dark mb-1 animate-fade-in">
                <i class="fas fa-graduation-cap text-primary me-2"></i> Préparation au CEP
            </h1>
            <p class="text-muted mb-0 small">
                Suivi des candidatures pour l'année 
                <span class="badge bg-soft-primary text-primary border border-primary px-2 py-1 rounded-pill">
                    <?php echo $annee_active ? htmlspecialchars($annee_active['libelle']) : 'N/A'; ?>
                </span>
            </p>
        </div>
        <div class="col-md-4 text-md-end pe-4 mt-2 mt-md-0">
            <div class="d-inline-flex align-items-center bg-light p-1 rounded-pill border shadow-sm">
                <span class="badge bg-primary rounded-pill px-3 py-1 me-2 small">CM2 UNIQUEMENT</span>
                <div class="me-2 ms-1">
                    <span class="fw-bold text-dark small"><?php echo date('d M Y'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <?php // Affichage des messages
    if (!empty($error_info)) echo '<div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-4 border-0 mb-3 py-2 small" role="alert"><i class="fas fa-exclamation-triangle me-2"></i>' . $error_info . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    if (isset($_GET['success'])) echo '<div class="alert alert-success alert-dismissible fade show shadow-sm rounded-4 border-0 mb-3 py-2 small" role="alert"><i class="fas fa-check-circle me-2"></i>' . htmlspecialchars($_GET['success']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    if (isset($_GET['error'])) echo '<div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-4 border-0 mb-3 py-2 small" role="alert"><i class="fas fa-times-circle me-2"></i>' . htmlspecialchars($_GET['error']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    ?>

    <!-- Stats Cards Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-gradient-info text-white overflow-hidden h-100">
                <div class="card-body p-3 position-relative">
                    <div class="z-1 position-relative">
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.65rem;">Candidats CM2</small>
                        <h3 class="fw-bold mb-0 mt-1"><?php echo $total_eleves_cm2; ?></h3>
                    </div>
                    <i class="fas fa-user-graduate position-absolute end-0 bottom-0 text-white-50 mb-n2 me-n1" style="font-size: 4rem; opacity: 0.2;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-gradient-royal text-white overflow-hidden h-100">
                <div class="card-body p-3 position-relative">
                    <div class="z-1 position-relative">
                        <small class="text-white-50 text-uppercase fw-bold">Classes Actives</small>
                        <h3 class="fw-bold mb-0 mt-1"><?php echo $total_classes_cm2; ?></h3>
                    </div>
                    <i class="fas fa-school position-absolute end-0 bottom-0 text-white-50 mb-n2 me-n1" style="font-size: 4rem; opacity: 0.2;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 border-top border-3 border-warning">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="flex-shrink-0 bg-soft-warning p-3 rounded-4 me-3">
                        <i class="fas fa-rocket text-warning fa-lg"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-1">Objectif Excellence</h6>
                        <p class="text-muted small mb-0">Assurez un suivi rigoureux pour chaque candidat au CEP.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Classes Grid Area -->
    <div class="section-title d-flex align-items-center mb-3 ps-2">
        <div class="bg-primary p-1 rounded-2 me-2 text-white">
            <i class="fas fa-th-large small"></i>
        </div>
        <h5 class="mb-0 fw-bold">Gestion par Classe</h5>
    </div>

    <div class="row g-3 pb-5">
        <?php if (empty($classes_cm2)): ?>
            <div class="col-12 text-center py-4 bg-white rounded-4 shadow-sm">
                <div class="p-4">
                    <div class="mb-3 d-inline-block bg-light p-3 rounded-circle">
                         <i class="fas fa-folder-open fa-2x text-muted opacity-50"></i>
                    </div>
                    <h5 class="text-dark fw-bold">Aucune classe de CM2 trouvée</h5>
                    <a href="classes.php" class="btn btn-primary rounded-pill px-4 mt-2 btn-sm">Régler les classes</a>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($classes_cm2 as $index => $classe): ?>
            <div class="col-xl-4 col-md-6 animate-fade-in" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden class-card">
                    <div class="card-header border-0 p-0 overflow-hidden position-relative">
                        <div class="class-header-bg p-3 bg-gradient-primary text-white position-relative">
                            <div class="d-flex justify-content-between align-items-start position-relative z-1">
                                <div>
                                    <span class="badge bg-white-20 text-white rounded-pill px-2 py-1 mb-1" style="font-size: 0.6rem;">CM2</span>
                                    <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($classe['section']); ?></h5>
                                </div>
                                <div class="bg-white text-primary rounded-3 p-1 text-center shadow-sm" style="min-width: 50px;">
                                    <div class="fw-bold h5 mb-0"><?php echo $classe['effectif']; ?></div>
                                    <small class="text-uppercase fw-bold" style="font-size: 0.5rem;">Élèves</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center mb-3 bg-light p-2 rounded-3">
                            <div class="flex-shrink-0">
                                <img src="public/img/avatar-teacher.png" alt="Teacher" class="rounded-circle shadow-sm" style="width: 32px; border: 1px solid white;" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($classe['nom'] ?? 'T'); ?>&background=4e73df&color=fff&size=32'">
                            </div>
                            <div class="flex-grow-1 ms-2">
                                <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.55rem;">Titulaires</small>
                                <p class="mb-0 fw-bold text-dark small text-truncate" style="max-width: 150px;">
                                    <?php echo $classe['nom'] ? htmlspecialchars($classe['prenoms'] . ' ' . $classe['nom']) : '<span class="text-muted fw-normal">Non assigné</span>'; ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="cep_suivi_classe.php?classe_id=<?php echo $classe['id']; ?>" class="btn btn-primary rounded-3 py-2 d-flex align-items-center justify-content-center fw-bold btn-sm action-btn">
                                <i class="fas fa-edit me-1"></i> Suivi & Notes
                            </a>
                            <div class="row gx-2">
                                <div class="col-6">
                                    <a href="cep_liste_candidats_pdf.php?classe_id=<?php echo $classe['id']; ?>" target="_blank" class="btn btn-outline-danger w-100 rounded-3 py-1 small fw-bold btn-sm">
                                        <i class="fas fa-file-pdf me-1"></i> PDF
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="cep_stats.php?classe_id=<?php echo $classe['id']; ?>" class="btn btn-outline-info w-100 rounded-3 py-1 small fw-bold btn-sm">
                                        <i class="fas fa-chart-line me-1"></i> Stats
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
:root {
    --primary-gradient: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
    --info-gradient: linear-gradient(135deg, #36b9cc 0%, #258391 100%);
    --royal-gradient: linear-gradient(135deg, #6610f2 0%, #4c0ab1 100%);
}

.bg-gradient-primary { background: var(--primary-gradient); }
.bg-gradient-info { background: var(--info-gradient); }
.bg-gradient-royal { background: var(--royal-gradient); }
.bg-soft-primary { background-color: rgba(78, 115, 223, 0.1); }
.bg-soft-warning { background-color: rgba(246, 194, 62, 0.1); }
.bg-white-20 { background-color: rgba(255, 255, 255, 0.2); }

.class-card {
    transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
}

.class-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.1) !important;
}

.class-header-bg {
    background: var(--primary-gradient);
}

.action-btn {
    transition: all 0.2s ease;
}

.action-btn:hover {
    filter: brightness(1.1);
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in {
    animation: fadeInUp 0.4s ease-out forwards;
}

/* Premium Typography adjustments */
h1, h2, h3, h4, h5, h6 {
    letter-spacing: -0.01em;
}

.small {
    font-size: 0.85rem;
}
</style>

<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

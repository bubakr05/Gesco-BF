<?php
require 'session_check.php';
require 'config/db.php';
require 'src/services/StudentService.php';
require 'src/helpers/StudentHelper.php';

$studentService = new StudentService($pdo, $_SESSION['ecole_id'] ?? null);

$search = $_GET['search'] ?? '';
$classe_id_filter = $_GET['classe_id'] ?? '';
$statut_filter = $_GET['statut_filter'] ?? $_GET['status_filter'] ?? ''; 
$eleves = [];
$error_info = '';

// Handling auto-reload
if (isset($_GET['reload'])) {
    header('Location: eleves.php');
    exit;
}

// 1. Determine active school year
$annee_active = $studentService->determineActiveAnnee($_SESSION['selected_annee_id'] ?? null);
$annee_id = $annee_active ? $annee_active['id'] : null;

if (!$annee_id) {
    try {
        $stmt_check = $pdo->query("SELECT COUNT(*) as total FROM annees_scolaires");
        if ($stmt_check->fetch()['total'] == 0) {
            $error_info = "Aucune année scolaire trouvée. Veuillez en créer une dans Configuration > Années Scolaires.";
        } else {
            $error_info = "Aucune année scolaire active sélectionnée.";
        }
    } catch (Exception $e) {
        $error_info = "Erreur technique : " . $e->getMessage();
    }
}

// 2. Get available classes
$classes_available = $studentService->getClasses(
    $annee_id, 
    $_SESSION['role'], 
    $_SESSION['enseignant_id'] ?? null
);

// Auto-select first class for teachers if none selected
if ($_SESSION['role'] === 'Enseignant' && empty($classe_id_filter) && !empty($classes_available)) {
    $classe_id_filter = $classes_available[0]['id'];
}

// 3. Get students with filters
$eleves = $studentService->getStudents($annee_id, [
    'role' => $_SESSION['role'],
    'enseignant_id' => $_SESSION['enseignant_id'] ?? null,
    'search' => $search,
    'classe_id' => $classe_id_filter,
    'statut_filter' => $statut_filter
]);

// 4. Calculate stats
$stats = $studentService->calculateStats($eleves, count($classes_available));

// 5. Pagination (after stats calculation)
$total_eleves = count($eleves);
$per_page = 20;
$total_pages = ceil($total_eleves / $per_page);
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

$offset = ($page - 1) * $per_page;
$eleves_paged = array_slice($eleves, $offset, $per_page);

$page_title = "Gestion des Élèves";
include 'templates/header.php';
?>
<link rel="stylesheet" href="public/css/eleves_list.css">

<div class="container-fluid mt-4">
    <?php if ($error_info): ?>
        <div class="alert alert-warning shadow-sm border-0 ag-animate-up">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_info; ?>
            <a href="annees.php" class="alert-link ms-2">Aller aux paramètres</a>
        </div>
    <?php else: ?>
        <!-- HEADER ACTIONS -->
        <div class="d-flex justify-content-between align-items-center mb-4 ag-animate-up">
            <div>
                <h1 class="h2 mb-1 fw-800 text-dark">
                    <i class="fas fa-user-graduate text-primary me-2"></i>Gestion des Élèves
                </h1>
                <p class="text-muted small mb-0 fw-bold text-uppercase ls-1">
                    Année : <span class="text-primary"><?php echo htmlspecialchars($annee_active['libelle']); ?></span>
                </p>
            </div>
            <div class="dropdown">
                <button class="btn btn-nav d-flex align-items-center gap-2 px-4 shadow-sm" type="button" data-bs-toggle="dropdown" style="height: 48px; border-radius: 12px;">
                    <i class="fas fa-user-plus"></i>
                    <span class="fw-bold">Inscrire un élève</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2" style="border-radius: 12px;">
                    <li><a class="dropdown-item py-2 px-3 rounded btn-ux" href="eleve_form.php?tab=quick" data-ux="loading"><i class="fas fa-bolt text-warning me-2"></i>Inscription Rapide</a></li>
                    <li><a class="dropdown-item py-2 px-3 rounded btn-ux" href="eleve_form.php?tab=complete" data-ux="loading"><i class="fas fa-file-signature text-primary me-2"></i>Inscription Complète</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item py-2 px-3 rounded btn-ux text-success" href="eleve_form.php?tab=batch" data-ux="loading"><i class="fas fa-users-cog me-2"></i>Inscription en Lot</a></li>
                </ul>
            </div>
        </div>

        <!-- STATS QUICK BAR -->
        <div class="row g-3 mb-4 ag-animate-up" style="animation-delay: 0.1s;">
            <div class="col-md-3">
                <div class="ag-glass p-3 text-center border-0 shadow-sm h-100">
                    <div class="xx-small text-muted text-uppercase fw-800 ls-1 mb-1">Total Élèves</div>
                    <div class="h4 fw-800 mb-0 text-primary"><?php echo $stats['total']; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="ag-glass p-3 text-center border-0 shadow-sm h-100">
                    <div class="xx-small text-muted text-uppercase fw-800 ls-1 mb-1">Garçons</div>
                    <div class="h4 fw-800 mb-0 text-info"><?php echo $stats['garcons']; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="ag-glass p-3 text-center border-0 shadow-sm h-100">
                    <div class="xx-small text-muted text-uppercase fw-800 ls-1 mb-1">Filles</div>
                    <div class="h4 fw-800 mb-0 text-danger"><?php echo $stats['filles']; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="ag-glass p-3 text-center border-0 shadow-sm h-100">
                    <div class="xx-small text-muted text-uppercase fw-800 ls-1 mb-1">Classes</div>
                    <div class="h4 fw-800 mb-0 text-dark"><?php echo $stats['classes']; ?></div>
                </div>
            </div>
        </div>

        <!-- FILTERS BAR -->
        <div class="ag-glass p-3 shadow-sm border-0 mb-4 ag-animate-up" style="animation-delay: 0.2s;">
            <form action="eleves.php" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted">Rechercher</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Nom ou matricule..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Classe</label>
                    <select name="classe_id" class="form-select">
                        <option value="">Toutes les classes</option>
                        <?php foreach ($classes_available as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $classe_id_filter == $c['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['niveau'] . ($c['section'] ? ' - ' . $c['section'] : '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Statut</label>
                    <select name="statut_filter" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="Actif" <?php echo $statut_filter == 'Actif' ? 'selected' : ''; ?>>Actif</option>
                        <option value="Redoublant" <?php echo $statut_filter == 'Redoublant' ? 'selected' : ''; ?>>Redoublant</option>
                        <option value="Transféré" <?php echo $statut_filter == 'Transféré' ? 'selected' : ''; ?>>Transféré</option>
                        <option value="Abandonné" <?php echo $statut_filter == 'Abandonné' ? 'selected' : ''; ?>>Abandonné</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-nav w-100 fw-bold shadow-sm btn-ux" data-ux="loading" style="height: 38px;">
                        Filtrer
                    </button>
                </div>
            </form>
        </div>

        <!-- STUDENTS LIST -->
        <div class="ag-animate-up" style="animation-delay: 0.3s;">
            <?php if (empty($eleves_paged)): ?>
                <div class="ag-glass p-5 text-center border-0 shadow-sm">
                    <div class="opacity-10 mb-3"><i class="fas fa-users-slash fa-4x"></i></div>
                    <h5 class="fw-bold">Aucun élève trouvé</h5>
                    <p class="text-muted">Modifiez vos critères de recherche ou inscrivez un nouvel élève.</p>
                </div>
            <?php else: ?>
                <div class="card shadow-sm border-0 overflow-hidden mb-4" style="border-radius: 16px;">
                    <div class="list-group list-group-flush">
                        <?php foreach ($eleves_paged as $eleve): ?>
                            <div class="list-group-item list-group-item-action px-4 py-3 border-0 border-bottom">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 48px; height: 48px; min-width: 48px; border-radius: 50%;">
                                            <?php echo StudentHelper::getInitials($eleve['nom'], $eleve['prenoms']); ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark h6 mb-0">
                                                <?php echo htmlspecialchars(strtoupper($eleve['nom']) . ' ' . $eleve['prenoms']); ?>
                                            </div>
                                            <div class="d-flex align-items-center gap-2 mt-1">
                                                <code class="small bg-light px-2 py-0 border rounded text-primary"><?php echo htmlspecialchars($eleve['matricule']); ?></code>
                                                <span class="text-muted small">•</span>
                                                <span class="text-muted small fw-bold"><?php echo htmlspecialchars($eleve['niveau'] . ' ' . $eleve['section']); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex align-items-center gap-3">
                                        <?php echo StudentHelper::getGenderBadge($eleve['sexe']); ?>
                                        <?php echo StudentHelper::getStatusBadge($eleve['statut']); ?>
                                        <div class="vr mx-1 d-none d-md-block" style="height: 30px; opacity: 0.1;"></div>
                                        <div class="btn-group shadow-sm">
                                            <a href="dossier_eleve.php?id=<?php echo $eleve['id']; ?>" class="btn btn-white btn-sm border px-3 btn-ux" data-ux="loading" title="Voir le dossier">
                                                <i class="fas fa-folder-open text-info"></i>
                                            </a>
                                            <a href="eleve_form.php?edit_id=<?php echo $eleve['id']; ?>" class="btn btn-white btn-sm border px-3 btn-ux" data-ux="loading" title="Modifier">
                                                <i class="fas fa-edit text-warning"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- PAGINATION CONTROLS -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Pagination des élèves" class="d-flex justify-content-center ag-animate-up" style="animation-delay: 0.4s;">
                    <ul class="pagination pagination-sm shadow-sm" style="border-radius: 12px; overflow: hidden;">
                        <?php
                        $query_params = $_GET;
                        // Previous button
                        if ($page > 1) {
                            $query_params['page'] = $page - 1;
                            $prev_url = '?' . http_build_query($query_params);
                            echo "<li class='page-item'><a class='page-link text-primary fw-bold' href='$prev_url'><i class='fas fa-chevron-left'></i> Préc</a></li>";
                        } else {
                            echo "<li class='page-item disabled'><span class='page-link text-muted'><i class='fas fa-chevron-left'></i> Préc</span></li>";
                        }

                        // Page numbers
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if ($start_page > 1) {
                            $query_params['page'] = 1;
                            echo "<li class='page-item'><a class='page-link' href='?" . http_build_query($query_params) . "'>1</a></li>";
                            if ($start_page > 2) echo "<li class='page-item disabled'><span class='page-link'>...</span></li>";
                        }

                        for ($i = $start_page; $i <= $end_page; $i++) {
                            $query_params['page'] = $i;
                            $url = '?' . http_build_query($query_params);
                            $active = ($i == $page) ? 'active bg-primary text-white border-primary' : 'text-primary';
                            echo "<li class='page-item'><a class='page-link fw-bold $active' href='$url'>$i</a></li>";
                        }

                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) echo "<li class='page-item disabled'><span class='page-link'>...</span></li>";
                            $query_params['page'] = $total_pages;
                            echo "<li class='page-item'><a class='page-link' href='?" . http_build_query($query_params) . "'>$total_pages</a></li>";
                        }

                        // Next button
                        if ($page < $total_pages) {
                            $query_params['page'] = $page + 1;
                            $next_url = '?' . http_build_query($query_params);
                            echo "<li class='page-item'><a class='page-link text-primary fw-bold' href='$next_url'>Suiv <i class='fas fa-chevron-right'></i></a></li>";
                        } else {
                            echo "<li class='page-item disabled'><span class='page-link text-muted'>Suiv <i class='fas fa-chevron-right'></i></span></li>";
                        }
                        ?>
                    </ul>
                </nav>
                <div class="text-center text-muted small mt-2">
                    Affichage <?php echo $offset + 1; ?> à <?php echo min($offset + $per_page, $total_eleves); ?> sur <?php echo $total_eleves; ?> élèves
                </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
<script src="public/js/ux-feedback.js"></script>
</body>
</html>

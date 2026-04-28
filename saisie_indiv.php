<?php
require_once 'session_check.php';
require_once 'config/db.php';
require_once 'includes/functions.php';

// 1. Année sélectionnée
$annee = $annee_scolaire_info ?: null;
$classes = [];

if ($annee) {
    $sql = 'SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ?';
    $params = [$annee['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql .= ' AND ecole_id = ?';
        $params[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    if ($role == 'Enseignant' && isset($_SESSION['enseignant_id'])) {
        $sql .= ' AND enseignant_id = ?';
        $params[] = $_SESSION['enseignant_id'];
    }
    $sql .= ' ORDER BY niveau, section';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $classes = $stmt->fetchAll();
}

// 2. Sélection
$classe_id = $_GET['classe_id'] ?? null;
$classe_id = $classe_id ?: (($role == 'Enseignant' && !empty($classes)) ? $classes[0]['id'] : null);
$trimestre = $_GET['trimestre'] ?? '1';
$eleves = [];

if ($classe_id && $trimestre) {
    // Correction du filtre statut (Visibilité élargie)
    $sql_el = 'SELECT id, matricule, nom, prenoms FROM eleves WHERE classe_id = ? AND (statut IS NULL OR statut NOT IN ("Supprimé", "Transféré"))';
    $params_el = [$classe_id];
    if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
        $sql_el .= ' AND ecole_id = ?';
        $params_el[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $sql_el .= ' ORDER BY nom, prenoms';
    $stmt = $pdo->prepare($sql_el);
    $stmt->execute($params_el);
    $eleves = $stmt->fetchAll();
}

$page_title = "Saisie Individuelle";
include 'templates/header.php';
?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex justify-content-between align-items-center mb-4 px-2">
        <div>
            <h1 class="h4 fw-800 text-dark mb-1">👤 Saisie par Élève</h1>
            <p class="text-muted xx-small mb-0 fw-bold text-uppercase ls-1">
                Année : <span class="text-primary"><?php echo htmlspecialchars($annee['libelle'] ?? '-'); ?></span>
            </p>
        </div>
    </div>

    <!-- FILTRES -->
    <div class="card ag-glass p-3 mb-4 border-0 shadow-sm mx-2">
        <form action="saisie_indiv.php" method="GET" class="row g-2">
            <div class="col-6 col-md-5">
                <label class="xx-small fw-bold text-muted">Classe</label>
                <select name="classe_id" class="form-select form-select-sm" required onchange="this.form.submit()">
                    <option value="">-- Choisir --</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($classe_id == $c['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['niveau'] . ' ' . $c['section']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-5">
                <label class="xx-small fw-bold text-muted">Période</label>
                <select name="trimestre" class="form-select form-select-sm" required onchange="this.form.submit()">
                    <option value="1" <?php echo ($trimestre == 1) ? 'selected' : ''; ?>>Trimestre 1</option>
                    <option value="2" <?php echo ($trimestre == 2) ? 'selected' : ''; ?>>Trimestre 2</option>
                    <option value="3" <?php echo ($trimestre == 3) ? 'selected' : ''; ?>>Trimestre 3</option>
                </select>
            </div>
            <div class="col-12 col-md-2 align-self-end">
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold shadow-sm" style="height: 31px;">
                    Actualiser
                </button>
            </div>
        </form>
    </div>

    <!-- LISTE DES ÉLÈVES (Cards Mobile-First) -->
    <?php if ($classe_id && $trimestre): ?>
    <div class="row g-3 mx-1">
        <?php if (empty($eleves)): ?>
            <div class="col-12 text-center py-5">
                <div class="ag-glass p-4 rounded-lg d-inline-block">
                    <i class="fas fa-user-slash text-muted fs-3 mb-2 opacity-50"></i>
                    <p class="small text-muted mb-0">Aucun élève trouvé pour cette sélection.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($eleves as $el): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card ag-glass border-0 shadow-sm h-100 transition-all ag-hover-float">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <div class="rounded-pill bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                <span class="fw-bold"><?php echo strtoupper(substr($el['nom'], 0, 1)); ?></span>
                            </div>
                            <div>
                                <h6 class="fw-800 text-dark mb-0 small text-truncate" style="max-width: 180px;">
                                    <?php echo htmlspecialchars($el['nom'] . ' ' . $el['prenoms']); ?>
                                </h6>
                                <p class="xx-small text-muted mb-0"><?php echo htmlspecialchars($el['matricule']); ?></p>
                            </div>
                        </div>
                        <a href="saisie_indiv_form.php?eleve_id=<?php echo $el['id']; ?>&trimestre=<?php echo $trimestre; ?>&classe_id=<?php echo $classe_id; ?>" 
                           class="btn btn-primary btn-sm rounded-pill btn-ux" data-ux="loading">
                           Saisir <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
<script src="public/js/ux-feedback.js"></script>
</body>
</html>

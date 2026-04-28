<?php
require 'session_check.php';
require 'config/db.php';

if (!isset($_GET['classe_id'])) {
    die("Classe non spécifiée");
}
$classe_id = (int)$_GET['classe_id'];

try {
    $annee_id = (int)($selected_annee_id ?? 0);
    $sql_annee = 'SELECT * FROM annees_scolaires WHERE id = ?';
    $params_annee = [$annee_id];
    $sql_annee .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_annee, $ecole_id);
    $stmt_annee = $pdo->prepare($sql_annee);
    $stmt_annee->execute($params_annee);
    $annee_active = $stmt_annee->fetch();
    if (!$annee_active) die("Aucune année active");

    $sql_classe = 'SELECT * FROM classes WHERE id = ? AND annee_scolaires_id = ?';
    $params_classe = [$classe_id, $annee_active['id']];
    $sql_classe .= tenant_scope_sql('classes', 'classes', $params_classe, $ecole_id);
    $stmt_classe = $pdo->prepare($sql_classe);
    $stmt_classe->execute($params_classe);
    $classe = $stmt_classe->fetch();
    if (!$classe) die("Classe introuvable");

    // 1. Statistiques Globales
    $stmt_stats = $pdo->prepare('
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN sexe = "M" THEN 1 ELSE 0 END) as total_m,
            SUM(CASE WHEN sexe = "F" THEN 1 ELSE 0 END) as total_f,
            SUM(CASE WHEN statut = "Diplômé" OR moyenne_cep >= 5 THEN 1 ELSE 0 END) as admis,
            SUM(CASE WHEN (statut = "Diplômé" OR moyenne_cep >= 5) AND sexe = "M" THEN 1 ELSE 0 END) as admis_m,
            SUM(CASE WHEN (statut = "Diplômé" OR moyenne_cep >= 5) AND sexe = "F" THEN 1 ELSE 0 END) as admis_f,
            AVG(moyenne_cep) as moyenne_classe
        FROM eleves 
        WHERE classe_id = ? AND statut IN ("Actif", "Diplômé", "Redoublant")
    ');
    $stmt_stats->execute([$classe_id]);
    $stats = $stmt_stats->fetch();

    $taux_brut = $stats['total'] > 0 ? ($stats['admis'] / $stats['total']) * 100 : 0;
    $taux_m = $stats['total_m'] > 0 ? ($stats['admis_m'] / $stats['total_m']) * 100 : 0;
    $taux_f = $stats['total_f'] > 0 ? ($stats['admis_f'] / $stats['total_f']) * 100 : 0;

    // 2. Top 5 des élèves
    $stmt_top = $pdo->prepare('
        SELECT nom, prenoms, moyenne_cep, sexe 
        FROM eleves 
        WHERE classe_id = ? AND statut IN ("Actif", "Diplômé", "Redoublant") AND moyenne_cep IS NOT NULL
        ORDER BY moyenne_cep DESC LIMIT 5
    ');
    $stmt_top->execute([$classe_id]);
    $top_eleves = $stmt_top->fetchAll();

} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}

$page_title = "Statistiques CEP - " . $classe['niveau'] . ' ' . $classe['section'];
include 'templates/header.php';
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="display-6 fw-bold"><i class="fas fa-chart-bar text-info me-3"></i>Statistiques CEP</h2>
            <p class="text-muted">Analyse des performances pour la classe de <strong><?php echo htmlspecialchars($classe['niveau']); ?> - <?php echo htmlspecialchars($classe['section']); ?></strong></p>
        </div>
        <a href="cep.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Retour</a>
    </div>

    <!-- Analytics Cards -->
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 bg-primary text-white">
                <div class="card-body p-4">
                    <h6 class="text-white-50 small text-uppercase fw-bold">Effectif Total</h6>
                    <h2 class="display-5 fw-bold mb-0"><?php echo $stats['total']; ?></h2>
                    <p class="mb-0 small mt-2"><i class="fas fa-users me-1"></i> Candidats inscrits</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 bg-success text-white">
                <div class="card-body p-4">
                    <h6 class="text-white-50 small text-uppercase fw-bold">Admis (Diplômés)</h6>
                    <h2 class="display-5 fw-bold mb-0"><?php echo $stats['admis']; ?></h2>
                    <p class="mb-0 small mt-2"><i class="fas fa-check-circle me-1"></i> <?php echo number_format($taux_brut, 1); ?>% de réussite</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 bg-info text-white">
                <div class="card-body p-4">
                    <h6 class="text-white-50 small text-uppercase fw-bold">Moyenne Classe</h6>
                    <h2 class="display-5 fw-bold mb-0"><?php echo number_format((float)$stats['moyenne_classe'], 2); ?></h2>
                    <p class="mb-0 small mt-2"><i class="fas fa-star me-1"></i> Sur 10 points</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 bg-danger text-white">
                <div class="card-body p-4">
                    <h6 class="text-white-50 small text-uppercase fw-bold">Échecs</h6>
                    <h2 class="display-5 fw-bold mb-0"><?php echo $stats['total'] - $stats['admis']; ?></h2>
                    <p class="mb-0 small mt-2"><i class="fas fa-times-circle me-1"></i> <?php echo number_format(100 - $taux_brut, 1); ?>% à améliorer</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Gender Breakdown -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-venus-mars text-primary me-2"></i>Réussite par Sexe</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold"><i class="fas fa-mars text-info me-2"></i>Garçons</span>
                            <span class="text-muted"><?php echo $stats['admis_m']; ?> / <?php echo $stats['total_m']; ?> admis</span>
                        </div>
                        <div class="progress" style="height: 12px;">
                            <div class="progress-bar bg-info" role="progressbar" style="width: <?php echo $taux_m; ?>%" aria-valuenow="<?php echo $taux_m; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <p class="text-end small mt-1"><?php echo number_format($taux_m, 1); ?>% de succès</p>
                    </div>

                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold"><i class="fas fa-venus text-danger me-2"></i>Filles</span>
                            <span class="text-muted"><?php echo $stats['admis_f']; ?> / <?php echo $stats['total_f']; ?> admis</span>
                        </div>
                        <div class="progress" style="height: 12px;">
                            <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo $taux_f; ?>%" aria-valuenow="<?php echo $taux_f; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <p class="text-end small mt-1"><?php echo number_format($taux_f, 1); ?>% de succès</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Candidates -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-medal text-warning me-2"></i>Tableau d'Honneur (Top 5)</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php if (empty($top_eleves)): ?>
                            <li class="list-group-item text-center py-4 text-muted italic">Aucune note enregistrée</li>
                        <?php endif; ?>
                        <?php 
                        $rank = 1;
                        foreach ($top_eleves as $eleve): 
                        ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3 border-light">
                                <div class="d-flex align-items-center">
                                    <div class="rank-circle me-3 bg-light text-primary fw-bold"><?php echo $rank++; ?></div>
                                    <div>
                                        <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenoms']); ?></h6>
                                        <small class="text-muted"><?php echo $eleve['sexe'] == 'M' ? 'Garçon' : 'Fille'; ?></small>
                                    </div>
                                </div>
                                <span class="badge bg-success rounded-pill px-3 py-2"><?php echo number_format($eleve['moyenne_cep'], 2); ?> / 10</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.rank-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
}
.display-5 { font-size: 2.5rem; }
.card { transition: transform 0.2s; }
.card:hover { transform: translateY(-2px); }
</style>

<?php include 'templates/footer.php'; ?>

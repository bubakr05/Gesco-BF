<?php
require 'session_check.php'; 
require 'config/db.php';

// --- LOGIQUE RÉCUPÉRATION DES CLASSES (RESTAURÉE) ---
// 1. Récupérer l'année active
$annee_active = $pdo->query('SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1')->fetch();

$classes_dashboard = [];
if ($annee_active) {
    if ($role == 'Administrateur') {
        // L'admin voit toutes les classes
        $stmt = $pdo->prepare('SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ? ORDER BY niveau, section');
        $stmt->execute([$annee_active['id']]);
        $classes_dashboard = $stmt->fetchAll();
    } elseif ($role == 'Enseignant') {
        // L'enseignant ne voit que SA classe
        $stmt = $pdo->prepare('SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ? AND enseignant_id = ?');
        $stmt->execute([$annee_active['id'], $_SESSION['enseignant_id'] ?? 0]);
        $classes_dashboard = $stmt->fetchAll();
    }
}
?>

<?php include 'templates/header.php'; ?>

<div class="container mt-5">
    
    <div class="row mb-5 align-items-center">
        <div class="col-md-8">
            <h1 class="fw-bold text-dark">
                Bienvenue, <span class="text-primary"><?php echo htmlspecialchars($username); ?></span>
            </h1>
            <p class="text-muted fs-5">Tableau de bord de gestion scolaire</p>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-white text-dark p-3 shadow-sm border">
                <i class="far fa-calendar-alt me-2 text-primary"></i> 
                <?php echo date('d/m/Y'); ?>
                <?php if($annee_active): ?>
                    <br><small class="text-muted text-uppercase mt-1 d-block"><?php echo htmlspecialchars($annee_active['libelle']); ?></small>
                <?php endif; ?>
            </span>
        </div>
    </div>

    <?php if (!empty($classes_dashboard)): ?>
        <h6 class="text-uppercase text-muted fw-bold mb-3 ls-1">
            <i class="fas fa-chalkboard me-2"></i> 
            <?php echo ($role == 'Enseignant') ? 'Ma Classe' : 'Accès Rapide aux Classes'; ?>
        </h6>
        <div class="row g-3 mb-5">
            <?php foreach ($classes_dashboard as $cls): ?>
                <div class="col-md-3 col-sm-6">
                    <div class="card h-100 border-primary shadow-sm text-center p-3 position-relative top-card">
                        <a href="classe_details.php?id=<?php echo $cls['id']; ?>" class="text-decoration-none text-dark stretched-link">
                            <h2 class="text-primary fw-bold mb-0">
                                <?php echo htmlspecialchars($cls['niveau']); ?>
                            </h2>
                            <?php if(!empty($cls['section'])): ?>
                                <h4 class="text-secondary"><?php echo htmlspecialchars($cls['section']); ?></h4>
                            <?php endif; ?>
                            <small class="text-muted d-block mt-2">Voir le tableau de bord &rarr;</small>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($annee_active): ?>
        <div class="alert alert-info mb-5"><i class="fas fa-info-circle"></i> Aucune classe disponible pour votre profil.</div>
    <?php else: ?>
        <div class="alert alert-danger mb-5"><i class="fas fa-exclamation-triangle"></i> Aucune année scolaire active.</div>
    <?php endif; ?>


    <?php if ($role == 'Administrateur'): ?>
    <h6 class="text-uppercase text-muted fw-bold mb-3 ls-1"><i class="fas fa-cogs me-2"></i> Administration</h6>
    <div class="row g-4 mb-5">
        
        <div class="col-md-4">
            <div class="card h-100 border-0 position-relative overflow-hidden">
                <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, rgba(255,243,205,0.5) 0%, rgba(255,255,255,0) 100%); z-index:0;"></div>
                <div class="card-body text-center position-relative" style="z-index:1;">
                    <i class="fas fa-rocket card-icon text-warning"></i>
                    <h5 class="card-title fw-bold">Passage d'Année</h5>
                    <p class="card-text text-muted small">Migration automatique des élèves.</p>
                    <a href="promotion.php" class="btn btn-warning text-dark w-100 stretched-link">Lancer</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-user-graduate card-icon text-primary"></i>
                    <h5 class="card-title fw-bold">Élèves</h5>
                    <p class="card-text text-muted small">Inscriptions et listes.</p>
                    <a href="eleves.php" class="btn btn-outline-primary w-100 stretched-link">Gérer</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-coins card-icon text-success"></i>
                    <h5 class="card-title fw-bold">Finances</h5>
                    <p class="card-text text-muted small">COGES, Cantine, Stock.</p>
                    <a href="finance.php" class="btn btn-outline-success w-100 stretched-link">Caisse</a>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100 text-center p-2">
                <a href="classes.php" class="text-decoration-none text-dark stretched-link">
                    <i class="fas fa-chalkboard mb-2 fs-2 text-secondary"></i>
                    <div class="fw-bold">Classes</div>
                </a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-center p-2">
                <a href="enseignants.php" class="text-decoration-none text-dark stretched-link">
                    <i class="fas fa-chalkboard-teacher mb-2 fs-2 text-secondary"></i>
                    <div class="fw-bold">Enseignants</div>
                </a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-center p-2">
                <a href="matieres.php" class="text-decoration-none text-dark stretched-link">
                    <i class="fas fa-book mb-2 fs-2 text-secondary"></i>
                    <div class="fw-bold">Matières</div>
                </a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-center p-2">
                <a href="ecole.php" class="text-decoration-none text-dark stretched-link">
                    <i class="fas fa-school mb-2 fs-2 text-secondary"></i>
                    <div class="fw-bold">Paramètres</div>
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>


    <?php if ($role == 'Enseignant' || $role == 'Administrateur'): ?>
    <h6 class="text-uppercase text-muted fw-bold mb-3 ls-1 mt-4"><i class="fas fa-book-reader me-2"></i> Pédagogie</h6>
    <div class="row g-4 pb-5">
        
        <div class="col-md-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-light d-inline-flex p-3 mb-3">
                        <i class="fas fa-edit fs-3 text-info"></i>
                    </div>
                    <h5 class="fw-bold">Saisie par Matière</h5>
                    <p class="text-muted small mb-2">Pour saisir une interro complète.</p>
                    <a href="saisie_notes.php" class="btn btn-sm btn-info text-white w-100 stretched-link">Saisir</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 text-center border-warning" style="border: 2px solid #ffc107;">
                <div class="card-body">
                    <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex p-3 mb-3">
                        <i class="fas fa-bolt fs-3 text-warning"></i>
                    </div>
                    <h5 class="fw-bold text-dark">Saisie Rapide</h5>
                    <p class="text-muted small mb-2">Par élève (Toutes les matières).</p>
                    <a href="saisie_indiv.php" class="btn btn-sm btn-warning text-dark fw-bold w-100 stretched-link">Démarrer</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-light d-inline-flex p-3 mb-3">
                        <i class="fas fa-file-alt fs-3 text-danger"></i>
                    </div>
                    <h5 class="fw-bold">Bulletins</h5>
                    <p class="text-muted small mb-2">Impression & PDF.</p>
                    <a href="bulletins.php" class="btn btn-sm btn-danger w-100 stretched-link">Imprimer</a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100 p-3 d-flex flex-row align-items-center">
                <div class="rounded-circle bg-light p-3 me-3">
                    <i class="fas fa-calendar-day fs-3 text-secondary"></i>
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-0">Planning</h5>
                    <small class="text-muted">Emploi du temps</small>
                </div>
                <a href="planning.php" class="btn btn-sm btn-secondary stretched-link">Voir</a>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100 p-3 d-flex flex-row align-items-center bg-dark text-white">
                <div class="rounded-circle bg-secondary p-3 me-3">
                    <i class="fas fa-award fs-3 text-warning"></i>
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-0">Examen CEP</h5>
                    <small class="text-white-50">Suivi CM2</small>
                </div>
                <a href="cep.php" class="btn btn-sm btn-outline-light stretched-link">Gérer</a>
            </div>
        </div>

    </div>
    <?php endif; ?>

    <div class="text-center mt-4 mb-4 text-muted small">
        &copy; <?php echo date('Y'); ?> GESCO-BF v1.0 | <i class="fas fa-code"></i> Développé pour le Burkina Faso
    </div>

</div>
<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>
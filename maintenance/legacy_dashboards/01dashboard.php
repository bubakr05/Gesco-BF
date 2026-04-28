<?php
require 'session_check.php';
require 'config/db.php';

// --- LOGIQUE RÉCUPÉRATION DES CLASSES (RESTAURÉE) ---
// 1. Récupérer l'année active
$annee_active = $pdo->query('SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1')->fetch();
$selected_annee_id = $annee_active['id'] ?? 0; // Pour garantir compatibilité code de recherche

$classes_dashboard = [];
$stats = [
    'eleves' => 0,
    'enseignants' => 0,
    'classes' => 0
];

// New data for dashboard cards - Initialize with default values
$effectifs_reussite = [
    'eleves_inscrits' => 0,
    'garcons' => 0,
    'filles' => 0,
    'taux_reussite_trimestriel' => 'N/A',
    'admis' => 0,
    'echoues' => 0
];

$situation_financiere = [
    'montant_encaisse' => 0,
    'montant_restant' => 0,
    'eleves_retard_paiement' => 0
];

$suivi_cep = [
    'candidats_inscrits' => 0,
    'dossiers_incomplets' => 0,
    'taux_reussite_dernier_cep' => 'N/A'
];


if ($annee_active) {
    if ($role == 'Administrateur' || $role == 'Concepteur') {
        // L'admin et le concepteur voient toutes les classes
        $stmt = $pdo->prepare('SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ? ORDER BY niveau, section');
        $stmt->execute([$annee_active['id']]);
        $classes_dashboard = $stmt->fetchAll();

        // --- RECUPERATION DES STATISTIQUES GLOBALES (MODIFIED FOR NEW CARDS) ---
        // 1. Nombre d'élèves actifs (Effectifs & Réussite)
        $stmt_eleves = $pdo->prepare("
            SELECT COUNT(*)
            FROM eleves e
            JOIN classes c ON e.classe_id = c.id
            WHERE c.annee_scolaires_id = ? AND e.statut = 'Actif'
        ");
        $stmt_eleves->execute([$annee_active['id']]);
        $effectifs_reussite['eleves_inscrits'] = $stmt_eleves->fetchColumn();

        // Garçons / Filles
        $stmt_garcons = $pdo->prepare("
            SELECT COUNT(*)
            FROM eleves e
            JOIN classes c ON e.classe_id = c.id
            WHERE c.annee_scolaires_id = ? AND e.statut = 'Actif' AND e.sexe = 'M'
        ");
        $stmt_garcons->execute([$annee_active['id']]);
        $effectifs_reussite['garcons'] = $stmt_garcons->fetchColumn();

        $stmt_filles = $pdo->prepare("
            SELECT COUNT(*)
            FROM eleves e
            JOIN classes c ON e.classe_id = c.id
            WHERE c.annee_scolaires_id = ? AND e.statut = 'Actif' AND e.sexe = 'F'
        ");
        $stmt_filles->execute([$annee_active['id']]);
        $effectifs_reussite['filles'] = $stmt_filles->fetchColumn();

        // Taux de réussite trimestriel (PLACEHOLDER - Requires real data logic)
        // You would typically calculate this based on notes and evaluation data
        // For now, we'll use a placeholder, but this should be dynamic
        $effectifs_reussite['taux_reussite_trimestriel'] = 'N/A';

        // Admis / Échoués (PLACEHOLDER - Requires real data logic)
        // This would come from end-of-year promotion data or a summary table
        $effectifs_reussite['admis'] = 0;
        $effectifs_reussite['echoues'] = 0;

        // Montant encaissé
        $stmt_montant_encaisse = $pdo->prepare("
            SELECT SUM(p.montant_paye)
            FROM finance_paiements p
            JOIN eleves e ON p.eleve_id = e.id
            JOIN classes c ON e.classe_id = c.id
            WHERE c.annee_scolaires_id = ?
        ");
        $stmt_montant_encaisse->execute([$annee_active['id']]);
        $situation_financiere['montant_encaisse'] = $stmt_montant_encaisse->fetchColumn() ?: 0;

        // Montant restant et Élèves en retard de paiement
        // Calculate total expected fees for the active year
        $stmt_total_expected = $pdo->prepare("
            SELECT SUM(fc.montant_standard)
            FROM finance_categories fc
            WHERE fc.annee_scolaires_id = ? AND fc.type = 'Obligatoire'
        ");
        $stmt_total_expected->execute([$annee_active['id']]);
        $total_expected_fees_per_student = $stmt_total_expected->fetchColumn() ?: 0;

        // Get the count of active students for the year
        $stmt_active_students = $pdo->prepare("
            SELECT COUNT(*)
            FROM eleves e
            JOIN classes c ON e.classe_id = c.id
            WHERE c.annee_scolaires_id = ? AND e.statut = 'Actif'
        ");
        $stmt_active_students->execute([$annee_active['id']]);
        $total_active_students = $stmt_active_students->fetchColumn() ?: 0;

        $total_expected_fees_for_year = $total_expected_fees_per_student * $total_active_students;
        $montant_encaisse = $situation_financiere['montant_encaisse'];
        $situation_financiere['montant_restant'] = max(0, $total_expected_fees_for_year - $montant_encaisse);

        // Calculate students in payment delay
        $stmt_delayed_students = $pdo->prepare("
            SELECT COUNT(DISTINCT e.id)
            FROM eleves e
            JOIN classes c ON e.classe_id = c.id
            LEFT JOIN (
                SELECT eleve_id, SUM(montant_paye) as total_paid
                FROM finance_paiements
                WHERE categorie_id IN (SELECT id FROM finance_categories WHERE annee_scolaires_id = ?)
                GROUP BY eleve_id
            ) AS payments ON e.id = payments.eleve_id
            WHERE c.annee_scolaires_id = ? AND e.statut = 'Actif'
            AND (payments.total_paid IS NULL OR payments.total_paid < ?)
        ");
        $stmt_delayed_students->execute([$annee_active['id'], $annee_active['id'], $total_expected_fees_per_student]);
        $situation_financiere['eleves_retard_paiement'] = $stmt_delayed_students->fetchColumn() ?: 0;

        // --- CEP STATS ---
        $cep_stats = ['total' => 0, 'admis' => 0, 'taux_reussite' => 0];
        $cep_candidates = 0;
        $cep_incomplete_dossiers = 0; // This might need a dedicated tracking mechanism

        // Fetch CEP stats if an active year and admin/concepteur role
        if ($annee_active && ($role == 'Administrateur' || $role == 'Concepteur')) {
            $stmt_cep_stats = $pdo->prepare("
                SELECT
                    COUNT(*) as total_candidates,
                    SUM(CASE WHEN statut = 'Diplômé' OR moyenne_cep >= 10 THEN 1 ELSE 0 END) as total_admis
                FROM eleves
                WHERE classe_id IN (SELECT id FROM classes WHERE annee_scolaires_id = ?)
                  AND statut IN ('Actif', 'Diplômé', 'Redoublant')
            ");
            $stmt_cep_stats->execute([$annee_active['id']]);
            $cep_data = $stmt_cep_stats->fetch();

            if ($cep_data) {
                $cep_candidates = $cep_data['total_candidates'];
                $admis_cep = $cep_data['total_admis'];
                $cep_stats['total'] = $cep_candidates;
                $cep_stats['admis'] = $admis_cep;
                $cep_stats['taux_reussite'] = $cep_candidates > 0 ? round(($admis_cep / $cep_candidates) * 100, 1) : 0;
            }

            // Placeholder for incomplete dossiers - this might require a separate tracking system
            $cep_incomplete_dossiers = 0; // Replace with actual data retrieval if possible
        }

        $suivi_cep['candidats_inscrits'] = $cep_candidates;
        $suivi_cep['dossiers_incomplets'] = $cep_incomplete_dossiers;
        $suivi_cep['taux_reussite_dernier_cep'] = $cep_stats['taux_reussite'] . '%';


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

    <!-- BARRE DE RECHERCHE ÉLÈVES (NOUVEAU) -->
    <div class="row justify-content-center mb-5">
        <div class="col-md-10">
            <div class="card shadow-sm border-0 bg-light">
                <div class="card-body p-4">
                    <form action="eleves.php" method="GET" class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-bold text-muted text-uppercase small"><i class="fas fa-search me-2"></i>Recherche rapide d'un élève</label>
                            <div class="input-group input-group-lg">
                                <input type="text" class="form-control" name="search" placeholder="Entrez un nom, prénom ou matricule..." aria-label="Recherche élève">
                                <button class="btn btn-primary px-4" type="submit">Rechercher</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- NOUVELLES CARTES POUR LE TABLEAU DE BORD -->
    <?php if ($role == 'Administrateur' || $role == 'Concepteur' && $annee_active): ?>
    <h6 class="text-uppercase text-muted fw-bold mb-3 ls-1">Vue d'ensemble</h6>
    <div class="row g-4 mb-5">
        <!-- Carte 1: Effectifs & Résultats -->
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 shadow-sm border-0 border-start border-primary border-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="rounded-circle bg-primary bg-opacity-10 p-2 me-3 text-primary">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                        <h5 class="card-title fw-bold mb-0 text-dark">Effectifs & Résultats</h5>
                    </div>
                    <ul class="list-unstyled mb-3 small">
                        <li>Élèves inscrits : <strong class="text-primary"><?php echo $effectifs_reussite['eleves_inscrits']; ?></strong></li>
                        <li>Garçons : <strong class="text-primary"><?php echo $effectifs_reussite['garcons']; ?></strong> / Filles : <strong class="text-primary"><?php echo $effectifs_reussite['filles']; ?></strong></li>
                        <li>Taux de réussite trimestriel : <strong class="text-success"><?php echo $effectifs_reussite['taux_reussite_trimestriel']; ?></strong></li>
                        <li>Admis / Échoués : <strong class="text-success"><?php echo $effectifs_reussite['admis']; ?></strong> / <strong class="text-danger"><?php echo $effectifs_reussite['echoues']; ?></strong></li>
                    </ul>
                    <p class="card-text text-muted small">Vue globale des effectifs et des résultats de l’école pour l’année en cours.</p>
                </div>
            </div>
        </div>

        <!-- Carte 2: Situation financière -->
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 shadow-sm border-0 border-start border-success border-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="rounded-circle bg-success bg-opacity-10 p-2 me-3 text-success">
                            <i class="fas fa-coins fa-2x"></i>
                        </div>
                        <h5 class="card-title fw-bold mb-0 text-dark">Situation des frais scolaires</h5>
                    </div>
                    <ul class="list-unstyled mb-3 small">
                        <li>Montant encaissé : <strong class="text-success"><?php echo number_format($situation_financiere['montant_encaisse'], 0, ',', ' '); ?> F CFA</strong></li>
                        <li>Montant restant : <strong class="text-danger"><?php echo number_format($situation_financiere['montant_restant'], 0, ',', ' '); ?> F CFA</strong></li>
                        <li>Élèves en retard de paiement : <strong class="text-warning"><?php echo $situation_financiere['eleves_retard_paiement']; ?></strong> élève(s)</li>
                    </ul>
                    <p class="card-text text-muted small">Suivi des frais de scolarité et des retards de paiement.</p>
                </div>
            </div>
        </div>

        <!-- Carte 3: CEP (CM2) -->
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 shadow-sm border-0 border-start border-warning border-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="rounded-circle bg-warning bg-opacity-10 p-2 me-3 text-warning">
                            <i class="fas fa-award fa-2x"></i>
                        </div>
                        <h5 class="card-title fw-bold mb-0 text-dark">Suivi des candidats CEP</h5>
                    </div>
                    <ul class="list-unstyled mb-3 small">
                        <li>Candidats inscrits : <strong class="text-warning"><?php echo $suivi_cep['candidats_inscrits']; ?></strong></li>
                        <li>Dossiers incomplets : <strong class="text-danger"><?php echo $suivi_cep['dossiers_incomplets']; ?></strong></li>
                        <li>Taux de réussite dernier CEP : <strong class="text-success"><?php echo $suivi_cep['taux_reussite_dernier_cep']; ?></strong></li>
                    </ul>
                    <p class="card-text text-muted small">Suivi des élèves de CM2 pour l’examen du CEP.</p>
                </div>
            </div>
        </div>

        <!-- Carte 4: Actions rapides -->
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 shadow-sm border-0 border-start border-info border-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-2">
                        <div class="rounded-circle bg-info bg-opacity-10 p-2 me-3 text-info">
                            <i class="fas fa-bolt fa-2x"></i>
                        </div>
                        <h5 class="card-title fw-bold mb-0 text-dark">Actions rapides</h5>
                    </div>
                    <div class="d-grid gap-2 mb-3">
                        <a href="eleve_form.php" class="btn btn-primary btn-sm">Ajouter un nouvel élève</a>
                        <a href="saisie_notes.php" class="btn btn-success btn-sm">Saisir les notes d’une classe</a>
                        <a href="bulletins.php" class="btn btn-warning btn-sm">Imprimer les bulletins</a>
                        <a href="finance.php" class="btn btn-info btn-sm">Ouvrir la caisse</a>
                    </div>
                    <p class="card-text text-muted small">Accédez directement aux actions les plus utilisées.</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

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
        <div class="alert alert-info mb-5"><i class="fas fa-info-circle"></i> Aucune classe n’est encore enregistrée pour cette année scolaire. Veuillez créer les classes dans le menu “Gérer les classes (CP1 à CM2)”.</div>
    <?php else: ?>
        <div class="alert alert-danger mb-5"><i class="fas fa-exclamation-triangle"></i> Aucune année scolaire active.</div>
    <?php endif; ?>


    <?php if ($role == 'Administrateur' || $role == 'Concepteur'): ?>
    <h6 class="text-uppercase text-muted fw-bold mb-3 ls-1"><i class="fas fa-cogs me-2"></i> Administration</h6>
    <div class="row g-4 mb-5">

        <div class="col-md-4">
            <div class="card h-100 border-0 position-relative overflow-hidden">
                <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, rgba(255,243,205,0.5) 0%, rgba(255,255,255,0) 100%); z-index:0;"></div>
                <div class="card-body text-center position-relative" style="z-index:1;">
                    <i class="fas fa-rocket card-icon text-warning"></i>
                    <h5 class="card-title fw-bold">Lancer le passage à la nouvelle année scolaire</h5>
                    <p class="card-text text-muted small">Migration automatique des élèves.</p>
                    <a href="promotion.php" class="btn btn-warning text-dark w-100 stretched-link">Lancer le passage à la nouvelle année scolaire</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-user-graduate card-icon text-primary"></i>
                    <h5 class="card-title fw-bold">Gérer les élèves</h5>
                    <p class="card-text text-muted small">Inscriptions et listes.</p>
                    <a href="eleves.php" class="btn btn-outline-primary w-100 stretched-link">Gérer les élèves</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-coins card-icon text-success"></i>
                    <h5 class="card-title fw-bold">Ouvrir la caisse de l’école</h5>
                    <p class="card-text text-muted small">Gestion des paiements, encaissements et dépenses.</p>
                    <a href="finance.php" class="btn btn-outline-success w-100 stretched-link">Ouvrir la caisse de l’école</a>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100 text-center p-2">
                <a href="classes.php" class="text-decoration-none text-dark stretched-link">
                    <i class="fas fa-chalkboard mb-2 fs-2 text-secondary"></i>
                    <div class="fw-bold">Gérer les classes (CP1 à CM2)</div>
                </a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-center p-2">
                <a href="enseignants.php" class="text-decoration-none text-dark stretched-link">
                    <i class="fas fa-chalkboard-teacher mb-2 fs-2 text-secondary"></i>
                    <div class="fw-bold">Gérer les enseignants</div>
                </a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-center p-2">
                <a href="matieres.php" class="text-decoration-none text-dark stretched-link">
                    <i class="fas fa-book mb-2 fs-2 text-secondary"></i>
                    <div class="fw-bold">Gérer les matières et coefficients</div>
                </a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-center p-2">
                <a href="ecole.php" class="text-decoration-none text-dark stretched-link">
                    <i class="fas fa-school mb-2 fs-2 text-secondary"></i>
                    <div class="fw-bold">Paramètres de l'école</div>
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>


    <?php if ($role == 'Enseignant' || $role == 'Administrateur' || $role == 'Concepteur'): ?>
    <h6 class="text-uppercase text-muted fw-bold mb-3 ls-1 mt-4"><i class="fas fa-book-reader me-2"></i> Pédagogie</h6>
    <div class="row g-4 pb-5">

        <div class="col-md-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-light d-inline-flex p-3 mb-3">
                        <i class="fas fa-edit fs-3 text-info"></i>
                    </div>
                    <h5 class="fw-bold">Saisir les notes d’une classe</h5>
                    <p class="text-muted small mb-2">Saisissez ici les notes de tous les élèves d’une même classe pour une matière donnée.</p>
                    <a href="saisie_notes.php" class="btn btn-sm btn-info text-white w-100 stretched-link">Saisir les notes d'une classe</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 text-center border-warning" style="border: 2px solid #ffc107;">
                <div class="card-body">
                    <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex p-3 mb-3">
                        <i class="fas fa-bolt fs-3 text-warning"></i>
                    </div>
                    <h5 class="fw-bold text-dark">Saisir toutes les notes d’un élève</h5>
                    <p class="text-muted small mb-2">Utilisez cette page pour saisir ou corriger toutes les notes d’un élève sur une seule page.</p>
                    <a href="saisie_indiv.php" class="btn btn-sm btn-warning text-dark fw-bold w-100 stretched-link">Saisir toutes les notes d’un élève</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <div class="rounded-circle bg-light d-inline-flex p-3 mb-3">
                        <i class="fas fa-file-alt fs-3 text-danger"></i>
                    </div>
                    <h5 class="fw-bold">Imprimer les bulletins de notes</h5>
                    <p class="text-muted small mb-2">Générer et imprimer les bulletins de notes pour les élèves.</p>
                    <a href="bulletins.php" class="btn btn-sm btn-danger w-100 stretched-link">Imprimer les bulletins de notes</a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100 p-3 d-flex flex-row align-items-center">
                <div class="rounded-circle bg-light p-3 me-3">
                    <i class="fas fa-calendar-day fs-3 text-secondary"></i>
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-0">Voir le planning des cours</h5>
                    <small class="text-muted">Consultez l'emploi du temps des classes et enseignants.</small>
                </div>
                <a href="planning.php" class="btn btn-sm btn-secondary stretched-link">Voir le planning des cours</a>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100 p-3 d-flex flex-row align-items-center bg-dark text-white">
                <div class="rounded-circle bg-secondary p-3 me-3">
                    <i class="fas fa-award fs-3 text-warning"></i>
                </div>
                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-0">Gérer les candidats au CEP</h5>
                    <small class="text-white-50">Cette page vous permet de préparer l’examen du CEP : listes des candidats, fiches de suivi et statistiques.</small>
                </div>
                <a href="cep.php" class="btn btn-sm btn-outline-light stretched-link">Gérer les candidats au CEP</a>
            </div>
        </div>

    </div>
    <?php endif; ?>

    <div class="text-center mt-4 mb-4 text-muted small">
        &copy; <?php echo date('Y'); ?> GESCO-BF v1.0 | GESCO‑BF vous aide à suivre facilement les élèves, les notes, le CEP et les frais de scolarité de votre école primaire au Burkina Faso.
    </div>

</div>
<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

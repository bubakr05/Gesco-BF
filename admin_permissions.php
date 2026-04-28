<?php
require 'session_check.php';
require 'config/db.php';

// Sécurité : Seul le Concepteur peut accéder
if ($role != 'Concepteur') {
    header('Location: dashboard.php?error=Accès refusé');
    exit;
}

$success = '';
$error = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $droits = $_POST['droits'] ?? [];

    // Modules connus
    $modules = [
        'gestion_eleves',
        'gestion_classes',
        'gestion_finances',
        'gestion_notes',
        'gestion_enseignants',
        'parametres_generaux',
        'acces_analytique',
        'passage_automatique',
        'apercu_analytique_dashboard'
    ];

    try {
        $pdo->beginTransaction();

        foreach ($modules as $mod) {
            $actif = isset($droits[$mod]) ? 1 : 0;

            // On utilise INSERT ... ON DUPLICATE KEY UPDATE
            $stmt = $pdo->prepare("INSERT INTO config_droits (role_cible, module_code, actif)
                                   VALUES ('Administrateur', ?, ?)
                                   ON DUPLICATE KEY UPDATE actif = ?");
            $stmt->execute([$mod, $actif, $actif]);
        }

        $pdo->commit();
        $success = "Permissions mises à jour avec succès.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Erreur : " . $e->getMessage();
    }
}

// Récupérer la config actuelle
$permissions_admin = [];
$stmt = $pdo->prepare("SELECT module_code, actif FROM config_droits WHERE role_cible = 'Administrateur'");
$stmt->execute();
while ($row = $stmt->fetch()) {
    $permissions_admin[$row['module_code']] = (bool)$row['actif'];
}

$page_title = "Gestion des Droits Admin";
include 'templates/header.php';
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Gestion des Droits (Administrateur)</h2>
        <a href="maintenance.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour à Maintenance
        </a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">Définir les fonctionnalités accessibles par l'Administrateur</h5>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                En tant que <strong>Concepteur</strong>, vous avez accès à tout.
                Cochez ci-dessous les modules que l'<strong>Administrateur</strong> (Directeur/Proviseur) est autorisé à voir et utiliser.
            </div>

            <form method="POST">
                <div class="row g-4">

                    <!-- Groupe Pédagogique -->
                    <div class="col-md-6">
                        <h6 class="border-bottom pb-2 text-primary">Pédagogie & Scolarité</h6>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="droits[gestion_eleves]" id="perm_eleves"
                                   <?php echo ($permissions_admin['gestion_eleves'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="perm_eleves">Gestion des Élèves (Inscriptions, Dossiers)</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="droits[gestion_classes]" id="perm_classes"
                                   <?php echo ($permissions_admin['gestion_classes'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="perm_classes">Gestion des Classes & Niveaux</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="droits[gestion_notes]" id="perm_notes"
                                   <?php echo ($permissions_admin['gestion_notes'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="perm_notes">Gestion des Notes & Bulletins</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="droits[acces_analytique]" id="perm_analytique"
                                   <?php echo ($permissions_admin['acces_analytique'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="perm_analytique">
                                Accès Analytique
                                <small class="d-block text-muted">Tableaux de bord, statistiques avancées</small>
                            </label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="droits[apercu_analytique_dashboard]" id="perm_apercu_dashboard"
                                   <?php echo ($permissions_admin['apercu_analytique_dashboard'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="perm_apercu_dashboard">
                                Aperçu Analytique Dashboard
                                <small class="d-block text-muted">Bloc statistiques sur le tableau de bord</small>
                            </label>
                        </div>
                    </div>

                    <!-- Groupe Administratif -->
                    <div class="col-md-6">
                        <h6 class="border-bottom pb-2 text-danger">Administration & Finances</h6>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="droits[gestion_enseignants]" id="perm_enseignants"
                                   <?php echo ($permissions_admin['gestion_enseignants'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="perm_enseignants">Gestion des Enseignants</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="droits[gestion_finances]" id="perm_finances"
                                   <?php echo ($permissions_admin['gestion_finances'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold" for="perm_finances">Gestion Financière (Scolarités, Dépenses)</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="droits[parametres_generaux]" id="perm_params"
                                   <?php echo ($permissions_admin['parametres_generaux'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="perm_params">Paramètres Généraux (École, Années)</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="droits[passage_automatique]" id="perm_passage"
                                   <?php echo ($permissions_admin['passage_automatique'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="perm_passage">
                                Passage Automatique
                                <small class="d-block text-muted">Promotion élèves, passage de classe</small>
                            </label>
                        </div>
                    </div>

                </div>

                <div class="mt-4 pt-3 border-top text-end">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Enregistrer les droits
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>

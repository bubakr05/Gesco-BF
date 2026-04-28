<?php
require 'session_check.php';
require 'config/db.php';

// Vérification des droits d'accès
if (!can_access('passage_automatique')) {
    header('Location: dashboard.php?error=Accès non autorisé');
    exit;
}

// Créer la table de logs migration si elle n'existe pas
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS migration_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        annee_source_id INT,
        annee_cible_id INT,
        admin_id INT,
        date_migration DATETIME DEFAULT CURRENT_TIMESTAMP,
        statut ENUM('Succès', 'Erreur', 'Annulée'),
        promus INT DEFAULT 0,
        redoublants INT DEFAULT 0,
        diplomes INT DEFAULT 0,
        messages TEXT,
        FOREIGN KEY (admin_id) REFERENCES utilisateurs(id),
        FOREIGN KEY (annee_source_id) REFERENCES annees_scolaires(id),
        FOREIGN KEY (annee_cible_id) REFERENCES annees_scolaires(id)
    )");
} catch (Exception $e) {
    // Ignore if table exists
}

// Récupérer les années scolaires
$stmt = $pdo->query('SELECT * FROM annees_scolaires ORDER BY date_debut DESC');
$annees = $stmt->fetchAll();

// Récupérer les logs des 10 dernières migrations
$stmt_logs = $pdo->query('SELECT ml.*, as1.libelle as annee_source, as2.libelle as annee_cible, u.username
                           FROM migration_logs ml
                           LEFT JOIN annees_scolaires as1 ON ml.annee_source_id = as1.id
                           LEFT JOIN annees_scolaires as2 ON ml.annee_cible_id = as2.id
                           LEFT JOIN utilisateurs u ON ml.admin_id = u.id
                           ORDER BY ml.date_migration DESC LIMIT 10');
$logs = $stmt_logs->fetchAll();

$page_title = "Promotion des Élèves";
include 'templates/header.php';
?>

<div class="container mt-5">
    <div class="card shadow border-primary">
        <div class="card-header bg-primary text-white">
            <h3>🚀 Assistant de Passage d'Année Automatique</h3>
            <small class="text-white-50">Gérez les promotions et redoublements des élèves</small>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <strong>⚙️ Comment ça marche ?</strong><br>
                <ul class="mb-0 mt-2 small">
                    <li>✅ Le système calcule la moyenne annuelle de chaque élève (moyenne des 3 trimestres)</li>
                    <li>✅ <strong>Promotion :</strong> Moyenne ≥ 5/10 → Passage en classe supérieure</li>
                    <li>✅ <strong>Redoublement :</strong> Moyenne < 5/10 → Reste au même niveau</li>
                    <li>✅ <strong>CM2 Spécial :</strong> Notes CEP utilisées (seuil 10/20). Réussite = Diplôme</li>
                    <li>✅ L'année cible devient automatiquement active après la migration</li>
                </ul>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>✅ Succès !</strong><br>
                    <?php echo nl2br(htmlspecialchars($_GET['success'])); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>❌ Erreur !</strong><br>
                    <?php echo nl2br(htmlspecialchars($_GET['error'])); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['migration_warnings']) && !empty($_SESSION['migration_warnings'])): ?>
                <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
                    <h5 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>⚠️ Avertissements de Migration</h5>
                    <p class="mb-2">Certains élèves ont été traités avec des données incomplètes :</p>
                    <div style="max-height: 250px; overflow-y: auto;">
                        <ul class="small mb-0">
                            <?php foreach ($_SESSION['migration_warnings'] as $warning): ?>
                                <li><?php echo htmlspecialchars($warning); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['migration_warnings']); ?>
            <?php endif; ?>

            <form action="promotion_action.php" method="POST" onsubmit="return confirmMigration();">
                <input type="hidden" name="action" value="preview_promotion">

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">📚 Année Source (Année finie)</label>
                        <select name="annee_source" class="form-select" id="annee_source" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($annees as $annee): ?>
                                <option value="<?php echo $annee['id']; ?>">
                                    <?php echo htmlspecialchars($annee['libelle']); ?>
                                    <?php echo $annee['active'] ? '(🔴 Active)' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">🎯 Année Cible (Nouvelle rentrée)</label>
                        <select name="annee_cible" class="form-select" id="annee_cible" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($annees as $annee): ?>
                                <option value="<?php echo $annee['id']; ?>">
                                    <?php echo htmlspecialchars($annee['libelle']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text text-muted">Si elle n'existe pas, créez-la d'abord dans "Années Scolaires".</div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">📊 Seuil de Passage (/10)</label>
                        <input type="number" step="0.1" name="seuil_passage" value="5" class="form-control" min="0" max="10" required>
                        <small class="form-text text-muted">Note minimale pour passer au niveau supérieur</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">🛡️ Mode</label>
                        <div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="mode" value="preview" id="mode_preview" checked>
                                <label class="form-check-label" for="mode_preview">
                                    👁️ <strong>Aperçu</strong> - Voir les décisions avant validation
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="mode" value="execute" id="mode_execute">
                                <label class="form-check-label" for="mode_execute">
                                    ⚡ <strong>Exécuter</strong> - Lancer directement la migration
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-success btn-lg btn-ux" data-ux="loading">
                        <i class="fas fa-rocket me-2"></i> Démarrer le Passage d'Année
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="mt-5">
        <h5>📖 Autres actions</h5>
        <div class="btn-group" role="group">
            <a href="eleve_form.php" class="btn btn-outline-primary">
                <i class="fas fa-plus me-2"></i>Nouvel Élève
            </a>
            <a href="sync_inscriptions_annee.php" class="btn btn-outline-secondary">
                <i class="fas fa-sync me-2"></i>Synchroniser Inscriptions
            </a>
            <a href="simulate_promotion.php" class="btn btn-outline-info">
                <i class="fas fa-test me-2"></i>Test de Migration
            </a>
        </div>
    </div>

    <?php if (!empty($logs)): ?>
    <div class="mt-5">
        <h5>📋 Historique des Migrations</h5>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Admin</th>
                        <th>Année Source → Cible</th>
                        <th>Statut</th>
                        <th>Résultats</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><small><?php echo date('d/m/Y H:i', strtotime($log['date_migration'])); ?></small></td>
                        <td><small><?php echo htmlspecialchars($log['username'] ?? 'Inconnu'); ?></small></td>
                        <td><small><?php echo htmlspecialchars(($log['annee_source'] ?? 'N/A') . ' → ' . ($log['annee_cible'] ?? 'N/A')); ?></small></td>
                        <td>
                            <?php
                            $badge_class = [
                                'Succès' => 'bg-success',
                                'Erreur' => 'bg-danger',
                                'Annulée' => 'bg-warning text-dark'
                            ];
                            $class = $badge_class[$log['statut']] ?? 'bg-secondary';
                            ?>
                            <span class="badge <?php echo $class; ?>"><?php echo htmlspecialchars($log['statut']); ?></span>
                        </td>
                        <td>
                            <small>
                                ✅ <?php echo $log['promus']; ?> promus
                                | 🔁 <?php echo $log['redoublants']; ?> redoublants
                                | 🎓 <?php echo $log['diplomes']; ?> diplômés
                            </small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
/**
 * Script de gestion spécifique à la promotion
 * Utilise les utilitaires GescoUX s'ils sont chargés
 */
document.querySelector('form').addEventListener('submit', function(e) {
    if (this.dataset.confirmed === 'true') return;
    
    e.preventDefault();
    const form = this;
    const source = document.getElementById('annee_source').value;
    const cible = document.getElementById('annee_cible').value;
    const mode = document.querySelector('input[name="mode"]:checked').value;

    // 1. Validations de base
    if (!source || !cible) {
        if (window.GescoUX) GescoUX.showToast('Veuillez sélectionner les deux années !', 'error');
        else alert('Veuillez sélectionner les deux années !');
        return false;
    }

    if (source === cible) {
        if (window.GescoUX) GescoUX.showToast('L\'année source et l\'année cible doivent être différentes !', 'error');
        else alert('L\'année source et l\'année cible doivent être différentes !');
        return false;
    }

    // 2. Confirmation si mode exécution
    if (mode === 'execute') {
        const warningTitle = "🚀 Confirmation de Migration";
        const warningMsg = "<b>⚠️ ATTENTION :</b> Cette action va modifier massivement les classes et statuts des élèves.<br><br>Êtes-vous absolument sûr de vouloir continuer ?";
        
        if (window.GescoUX) {
            GescoUX.confirmAction(warningTitle, warningMsg, () => {
                form.dataset.confirmed = 'true';
                form.submit();
            }, 'warning', 'Confirmer la migration');
        } else if (confirm('Confirmer la migration ?')) {
            form.submit();
        }
    } else {
        // Mode aperçu, pas de confirmation nécessaire
        form.dataset.confirmed = 'true';
        form.submit();
    }
});
</script>

</body>
</html>

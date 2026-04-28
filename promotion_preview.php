<?php
require 'session_check.php';
require 'config/db.php';

if ($role != 'Administrateur') {
    header('Location: dashboard.php');
    exit;
}

if (!isset($_SESSION['preview_data'])) {
    header('Location: promotion.php');
    exit;
}

$preview = $_SESSION['preview_data'];
$decisions = $preview['decisions'];
$promus = $preview['promus'];
$redoublants = $preview['redoublants'];
$diplomes = $preview['diplomes'];
$alertes = $preview['alertes'];

// Récupérer les noms des années
$stmt_source = $pdo->prepare('SELECT libelle FROM annees_scolaires WHERE id = ?');
$stmt_source->execute([$preview['annee_source']]);
$annee_source = $stmt_source->fetchColumn();

$stmt_cible = $pdo->prepare('SELECT libelle FROM annees_scolaires WHERE id = ?');
$stmt_cible->execute([$preview['annee_cible']]);
$annee_cible = $stmt_cible->fetchColumn();

$page_title = "Aperçu de Migration";
include 'templates/header.php';
?>

<div class="container mt-5 mb-5">
    <div class="card shadow border-info">
        <div class="card-header bg-info text-white">
            <h3>👁️ Aperçu de la Migration</h3>
            <small><?php echo htmlspecialchars($annee_source); ?> → <?php echo htmlspecialchars($annee_cible); ?></small>
        </div>
        <div class="card-body">
            
            <!-- Statistiques Résumées -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center border-success">
                        <div class="card-body">
                            <h2 class="text-success"><?php echo $promus; ?></h2>
                            <p class="text-muted">Promus</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center border-warning">
                        <div class="card-body">
                            <h2 class="text-warning"><?php echo $redoublants; ?></h2>
                            <p class="text-muted">Redoublants</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center border-primary">
                        <div class="card-body">
                            <h2 class="text-primary"><?php echo $diplomes; ?></h2>
                            <p class="text-muted">Diplômés</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center border-info">
                        <div class="card-body">
                            <h2 class="text-info"><?php echo count($decisions); ?></h2>
                            <p class="text-muted">Total</p>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($alertes)): ?>
            <div class="alert alert-warning alert-dismissible fade show">
                <h5 class="alert-heading">⚠️ Avertissements</h5>
                <ul class="small mb-0">
                    <?php foreach ($alertes as $alerte): ?>
                    <li><?php echo htmlspecialchars($alerte); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Tableau détaillé -->
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead class="table-dark sticky-top">
                        <tr>
                            <th>Élève</th>
                            <th>Niveau</th>
                            <th>Moyenne</th>
                            <th>Décision</th>
                            <th>Raison</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Trier par décision type
                        $sorted = [];
                        foreach ($decisions as $d) {
                            if ($d['nouveau_statut_global'] === 'Diplômé') $sorted[] = [$d, 'diplome'];
                            elseif ($d['est_redoublant']) $sorted[] = [$d, 'redouble'];
                            else $sorted[] = [$d, 'promo'];
                        }
                        
                        usort($sorted, function($a, $b) {
                            $order = ['diplome' => 0, 'promo' => 1, 'redouble' => 2];
                            return ($order[$a[1]] ?? 99) - ($order[$b[1]] ?? 99);
                        });
                        
                        foreach ($sorted as [$d, $type]): 
                            $badge = '';
                            if ($d['nouveau_statut_global'] === 'Diplômé') {
                                $badge = '<span class="badge bg-primary">🎓 Diplômé</span>';
                            } elseif ($d['est_redoublant']) {
                                $badge = '<span class="badge bg-warning text-dark">🔁 Redoublant</span>';
                            } else {
                                $badge = '<span class="badge bg-success">✅ Promotion</span>';
                            }
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($d['nom'] . ' ' . $d['prenoms']); ?></strong></td>
                            <td><?php echo htmlspecialchars($d['niveau_actuel'] . '-' . $d['section']); ?></td>
                            <td>
                                <strong>
                                    <?php 
                                    if ($d['moyenne'] < 0) {
                                        echo '<span class="text-danger">N/A</span>';
                                    } else {
                                        $classe_couleur = $d['moyenne'] >= $preview['seuil'] ? 'text-success' : 'text-danger';
                                        echo '<span class="' . $classe_couleur . '">' . number_format($d['moyenne'], 2) . '/10</span>';
                                    }
                                    ?>
                                </strong>
                            </td>
                            <td><?php echo $badge; ?></td>
                            <td><small><?php echo htmlspecialchars($d['raison']); ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Actions -->
            <div class="row mt-4">
                <div class="col-md-6">
                    <a href="promotion.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-arrow-left me-2"></i>Retour sans migration
                    </a>
                </div>
                <div class="col-md-6">
                    <form method="POST" action="promotion_action.php" class="d-inline w-100">
                        <input type="hidden" name="action" value="confirm_promotion">
                        <input type="hidden" name="annee_source" value="<?php echo $preview['annee_source']; ?>">
                        <input type="hidden" name="annee_cible" value="<?php echo $preview['annee_cible']; ?>">
                        <input type="hidden" name="seuil_passage" value="<?php echo $preview['seuil']; ?>">
                        <input type="hidden" name="mode" value="execute">
                        <button type="submit" class="btn btn-success w-100" onclick="return confirm('✅ Confirmer la migration ? Cette action ne peut pas être annulée.')">
                            <i class="fas fa-check me-2"></i>Confirmer la Migration
                        </button>
                    </form>
                </div>
            </div>

            <!-- Export CSV -->
            <div class="mt-3">
                <form method="POST" action="export_migration.php" class="d-inline">
                    <input type="hidden" name="preview_data" value="<?php echo base64_encode(json_encode($preview)); ?>">
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-download me-2"></i>Télécharger (CSV)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// Nettoyer la session après affichage
unset($_SESSION['preview_data']);
?>

</body>
</html>

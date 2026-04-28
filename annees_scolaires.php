<?php
// gesco_bf/annees_scolaires.php
require 'session_check.php';
require 'config/db.php';

// Sécurité : On vérifie que seul l'Admin peut voir cette page
if ($role != 'Administrateur') {
    header('Location: dashboard.php?error=Accès non autorisé');
    exit;
}

// Récupérer la liste de toutes les années scolaires pour affichage
try {
    $sql = 'SELECT * FROM annees_scolaires';
    $params = [];
    if (function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
        $sql .= ' WHERE ecole_id = ?';
        $params[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $sql .= ' ORDER BY date_debut DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $annees = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_info = "Erreur lors de la récupération des années scolaires: " . $e->getMessage();
    $annees = [];
}
$page_title = "Gestion des Années Scolaires";
include 'templates/header.php';
?>

<div class="container mt-5">
    <div class="row g-4">
        <div class="col-lg-4 col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 id="form_title">Ajouter une Année Scolaire</h4>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetForm()" style="display:none;" id="btn_cancel">Annuler</button>
                </div>
                <div class="card-body">
                    <form action="annees_action.php" method="POST" id="form_annee">
                        <input type="hidden" name="action" value="add" id="form_action">
                        <input type="hidden" name="annee_id" id="annee_id">
                        
                        <div class="mb-3">
                            <label for="libelle" class="form-label">Libellé (ex: 2025-2026)</label>
                            <input type="text" class="form-control" id="libelle" name="libelle" required>
                        </div>
                        <div class="mb-3">
                            <label for="date_debut" class="form-label">Date de début</label>
                            <input type="date" class="form-control" id="date_debut" name="date_debut" required>
                        </div>
                        <div class="mb-3">
                            <label for="date_fin" class="form-label">Date de fin</label>
                            <input type="date" class="form-control" id="date_fin" name="date_fin" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" id="btn_submit">Ajouter</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8 col-md-12">
            <h4>Liste des Années Scolaires</h4>
            
            <?php // Affichage des messages de succès ou d'erreur
            if (isset($_GET['success'])) {
                echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
            }
            if (isset($_GET['error'])) {
                echo '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
            }
            if (isset($error_info)) {
                echo '<div class="alert alert-danger">' . $error_info . '</div>';
            }
            ?>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Libellé</th>
                            <th>Début</th>
                            <th>Fin</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($annees)): ?>
                            <tr>
                                <td colspan="5" class="text-center">Aucune année scolaire trouvée.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($annees as $annee): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($annee['libelle']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($annee['date_debut'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($annee['date_fin'])); ?></td>
                                    <td>
                                        <?php if ($annee['active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!$annee['active']): ?>
                                            <form action="annees_action.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="activate">
                                                <input type="hidden" name="annee_id" value="<?php echo $annee['id']; ?>">
                                                <button type="submit" class="btn btn-success btn-sm" title="Activer cette année">
                                                    Activer
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button class="btn btn-success btn-sm" disabled>Activée</button>
                                        <?php endif; ?>

                                        <button type="button" class="btn btn-warning btn-sm text-white" 
                                                onclick="editAnnee(<?php echo $annee['id']; ?>, '<?php echo addslashes($annee['libelle']); ?>', '<?php echo $annee['date_debut']; ?>', '<?php echo $annee['date_fin']; ?>')">
                                            Modif.
                                        </button>

                                        <?php if (!$annee['active']): ?>
                                            <form action="annees_action.php" method="POST" style="display:inline;" onsubmit="return confirm('Voulez-vous vraiment supprimer cette année ?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="annee_id" value="<?php echo $annee['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Supprimer">
                                                    Suppr.
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function editAnnee(id, libelle, debut, fin) {
        document.getElementById('form_title').innerText = "Modifier l'année " + libelle;
        document.getElementById('form_action').value = 'edit';
        document.getElementById('annee_id').value = id;
        document.getElementById('libelle').value = libelle;
        document.getElementById('date_debut').value = debut;
        document.getElementById('date_fin').value = fin;
        
        const btnSubmit = document.getElementById('btn_submit');
        btnSubmit.innerText = "Enregistrer les modifications";
        btnSubmit.classList.remove('btn-primary');
        btnSubmit.classList.add('btn-warning');

        document.getElementById('btn_cancel').style.display = 'block';
    }

    function resetForm() {
        document.getElementById('form_title').innerText = "Ajouter une Année Scolaire";
        document.getElementById('form_action').value = 'add';
        document.getElementById('annee_id').value = '';
        document.getElementById('form_annee').reset();
        
        const btnSubmit = document.getElementById('btn_submit');
        btnSubmit.innerText = "Ajouter";
        btnSubmit.classList.add('btn-primary');
        btnSubmit.classList.remove('btn-warning');

        document.getElementById('btn_cancel').style.display = 'none';
    }
</script>
<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

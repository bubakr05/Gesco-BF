<?php
require 'session_check.php';
require 'config/db.php';
require 'src/helpers/StudentHelper.php';


if ($role != 'Administrateur') {
    header('Location: dashboard.php?error=Accès non autorisé');
    exit;
}

// ---- Logique d'Édition ----
$edit_mode = false;
$enseignant_a_editer = null;
if (isset($_GET['edit'])) {
    $sql_edit = 'SELECT * FROM enseignants WHERE id = ?';
    $params_edit = [$_GET['edit']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'enseignants', 'ecole_id')) {
        $sql_edit .= ' AND ecole_id = ?';
        $params_edit[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $stmt_edit = $pdo->prepare($sql_edit);
    $stmt_edit->execute($params_edit);
    $enseignant_a_editer = $stmt_edit->fetch();
    if ($enseignant_a_editer) {
        $edit_mode = true;
    }
}

// ---- Récupération de l'année active ----
$annee_active = $annee_scolaire_info ?: null;
$annee_active_id = $annee_active ? $annee_active['id'] : 0;
$annee_active_libelle = $annee_active ? $annee_active['libelle'] : 'N/A';

// ---- Récupération des enseignants pour affichage ----
$sql = "SELECT e.*, u.username as login,
        (SELECT GROUP_CONCAT(CONCAT(niveau, IF(section != '', CONCAT(' ', section), '')) SEPARATOR ', ') 
         FROM classes 
         WHERE enseignant_id = e.id AND annee_scolaires_id = :annee_id";
if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
    $sql .= " AND ecole_id = :ecole_id_cls";
}
$sql .= ") as classes_gerees
        FROM enseignants e 
        LEFT JOIN utilisateurs u ON u.enseignant_id = e.id";
if (function_exists('table_has_column') && table_has_column($pdo, 'utilisateurs', 'ecole_id')) {
    $sql .= " AND u.ecole_id = :ecole_id_u";
}
$sql .= " WHERE 1=1";
if (function_exists('table_has_column') && table_has_column($pdo, 'enseignants', 'ecole_id')) {
    $sql .= " AND e.ecole_id = :ecole_id_e";
}
$sql .= " ORDER BY e.nom, e.prenoms";
$stmt = $pdo->prepare($sql);
$params_list = ['annee_id' => $annee_active_id];
if (strpos($sql, ':ecole_id_cls') !== false) {
    $params_list['ecole_id_cls'] = (int)($_SESSION['ecole_id'] ?? 1);
}
if (strpos($sql, ':ecole_id_u') !== false) {
    $params_list['ecole_id_u'] = (int)($_SESSION['ecole_id'] ?? 1);
}
if (strpos($sql, ':ecole_id_e') !== false) {
    $params_list['ecole_id_e'] = (int)($_SESSION['ecole_id'] ?? 1);
}
$stmt->execute($params_list);
$enseignants = $stmt->fetchAll();

// ---- Calcul des Statistiques ----
$stats_counts = [
    'total' => count($enseignants),
    'titulaires' => 0,
    'vacataires' => 0,
    'contractuels' => 0
];

foreach ($enseignants as $e) {
    if (($e['statut'] ?? '') == 'Titulaire') $stats_counts['titulaires']++;
    elseif (($e['statut'] ?? '') == 'Vacataire') $stats_counts['vacataires']++;
    elseif (($e['statut'] ?? '') == 'Contractuel') $stats_counts['contractuels']++;
}

$page_title = "Gestion des Enseignants";
include 'templates/header.php';

// CSS spécifique
echo '<style>
    .stats-mini-card { padding: 15px; border-radius: 12px; border: 1px solid rgba(0,0,0,0.05); text-align: center; transition: all 0.3s ease; }
    .teacher-row { transition: all 0.2s ease; cursor: default; }
    .teacher-row:hover { background-color: #f8f9fa !important; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    .avatar-circle { box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .teacher-number { width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; }
</style>';
?>

<div class="container-fluid mt-4">
    <!-- En-tête avec titre et stats -->
    <div class="row align-items-center mb-4">
        <div class="col-md-6">
            <h1 class="h2 mb-1">
                <i class="fas fa-chalkboard-teacher text-primary me-2"></i>Gestion des Enseignants
            </h1>
            <small class="text-muted">
                <?php echo $stats_counts['total']; ?> enseignant(s) au total • Année <?php echo htmlspecialchars($annee_active_libelle); ?>
            </small>
        </div>
        <div class="col-md-6">
            <div class="row g-2">
                <div class="col-3"><div class="stats-mini-card bg-primary-subtle text-primary border-primary"><div class="h4 mb-0"><?php echo $stats_counts['total']; ?></div><div class="small fw-bold">TOTAL</div></div></div>
                <div class="col-3"><div class="stats-mini-card bg-success-subtle text-success border-success"><div class="h4 mb-0"><?php echo $stats_counts['titulaires']; ?></div><div class="small fw-bold">TIT.</div></div></div>
                <div class="col-3"><div class="stats-mini-card bg-info-subtle text-info border-info"><div class="h4 mb-0"><?php echo $stats_counts['vacataires']; ?></div><div class="small fw-bold">VAC.</div></div></div>
                <div class="col-3"><div class="stats-mini-card bg-warning-subtle text-warning border-warning"><div class="h4 mb-0"><?php echo $stats_counts['contractuels']; ?></div><div class="small fw-bold">CONT.</div></div></div>
            </div>
        </div>
    </div>

    <?php 
    if (isset($_GET['success'])) echo '<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="fas fa-check-circle me-2"></i>' . htmlspecialchars($_GET['success']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    if (isset($_GET['error'])) echo '<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="fas fa-exclamation-circle me-2"></i>' . htmlspecialchars($_GET['error']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    ?>

    <div class="row g-4">
        <div class="col-lg-4 col-md-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="fas <?php echo $edit_mode ? 'fa-edit' : 'fa-plus-circle'; ?> me-2"></i><?php echo $edit_mode ? 'Modifier un enseignant' : 'Gestion Enseignants'; ?></h5>
                </div>
                <div class="card-body">
                    <!-- Onglets -->
                    <ul class="nav nav-tabs border-bottom-0 mb-3" id="teacherTabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link <?php echo !$edit_mode ? 'active' : ''; ?>" id="quick-add-tab" data-bs-toggle="tab" data-bs-target="#quick-add" type="button" role="tab">Rapide</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link <?php echo $edit_mode ? 'active' : ''; ?>" id="complete-add-tab" data-bs-toggle="tab" data-bs-target="#complete-add" type="button" role="tab"><?php echo $edit_mode ? 'Édition' : 'Complet'; ?></button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="bulk-add-tab" data-bs-toggle="tab" data-bs-target="#bulk-add" type="button" role="tab">En Lot</button>
                        </li>
                    </ul>

                    <div class="tab-content" id="teacherTabsContent">
                        <!-- Ajout Rapide -->
                        <div class="tab-pane fade <?php echo !$edit_mode ? 'show active' : ''; ?>" id="quick-add" role="tabpanel">
                            <form action="enseignants_action.php" method="POST" id="quick-add-form">
                                <input type="hidden" name="action" value="quick_add">
                                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                <div class="mb-3">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" class="form-control" name="nom" required id="quick_nom">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Prénom(s) *</label>
                                    <input type="text" class="form-control" name="prenoms" required id="quick_prenoms">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Téléphone</label>
                                    <input type="tel" class="form-control" name="telephone">
                                </div>
                                <div class="mb-3">
                                    <div class="form-check form-switch ps-5">
                                        <input class="form-check-input" type="checkbox" name="create_account" id="create_account_quick" checked>
                                        <label class="form-check-label" for="create_account_quick">Créer un compte</label>
                                    </div>
                                </div>
                                <div id="generated-info" class="p-2 bg-light rounded mb-3 small d-none">
                                    <div id="generated-matricule"></div>
                                    <div id="generated-username"></div>
                                    <div id="generated-password"></div>
                                </div>
                                <button type="submit" class="btn btn-success w-100">Ajouter Rapidement</button>
                            </form>
                        </div>

                        <!-- Ajout Complet / Édition -->
                        <div class="tab-pane fade <?php echo $edit_mode ? 'show active' : ''; ?>" id="complete-add" role="tabpanel">
                            <form action="enseignants_action.php" method="POST">
                                <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update' : 'add'; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                <?php if ($edit_mode): ?>
                                    <input type="hidden" name="enseignant_id" value="<?php echo $enseignant_a_editer['id']; ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label">Matricule</label>
                                    <input type="text" class="form-control" name="matricule" id="matricule" value="<?php echo $edit_mode ? htmlspecialchars($enseignant_a_editer['matricule'] ?? '') : ''; ?>" placeholder="Laissez vide pour auto">
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Nom *</label>
                                        <input type="text" class="form-control" name="nom" value="<?php echo $edit_mode ? htmlspecialchars($enseignant_a_editer['nom']) : ''; ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Prénom(s) *</label>
                                        <input type="text" class="form-control" name="prenoms" value="<?php echo $edit_mode ? htmlspecialchars($enseignant_a_editer['prenoms']) : ''; ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Statut</label>
                                    <select class="form-select" name="statut">
                                        <option value="Titulaire" <?php echo ($edit_mode && ($enseignant_a_editer['statut'] ?? '') == 'Titulaire') ? 'selected' : ''; ?>>Titulaire</option>
                                        <option value="Vacataire" <?php echo ($edit_mode && ($enseignant_a_editer['statut'] ?? '') == 'Vacataire') ? 'selected' : ''; ?>>Vacataire</option>
                                        <option value="Contractuel" <?php echo ($edit_mode && ($enseignant_a_editer['statut'] ?? '') == 'Contractuel') ? 'selected' : ''; ?>>Contractuel</option>
                                    </select>
                                </div>
                                
                                <hr>
                                <?php
                                $username_val = '';
                                if ($edit_mode) {
                                    $stmt_u = $pdo->prepare("SELECT username FROM utilisateurs WHERE enseignant_id = ? AND ecole_id = ?");
                                    $stmt_u->execute([$enseignant_a_editer['id'], $_SESSION['ecole_id']]);
                                    $u = $stmt_u->fetch();
                                    if ($u) $username_val = $u['username'];
                                }
                                ?>
                                <div class="mb-3">
                                    <label class="form-label">Identifiant (Login)</label>
                                    <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($username_val); ?>" placeholder="Identifiant unique">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Mot de passe <?php echo $edit_mode ? '<small>(Vider pour ne pas changer)</small>' : ''; ?></label>
                                    <input type="password" class="form-control" name="password" <?php echo $edit_mode ? '' : 'required'; ?>>
                                </div>

                                <button type="submit" class="btn btn-primary w-100"><?php echo $edit_mode ? 'Mettre à jour' : 'Enregistrer'; ?></button>
                                <?php if ($edit_mode): ?>
                                    <a href="enseignants.php" class="btn btn-light w-100 mt-2 border">Annuler</a>
                                <?php endif; ?>
                            </form>
                        </div>

                        <!-- Ajout en Lot -->
                        <div class="tab-pane fade" id="bulk-add" role="tabpanel">
                            <form action="enseignants_action.php" method="POST" id="bulk-add-form">
                                <input type="hidden" name="action" value="bulk_add">
                                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                
                                <div id="teachers-container">
                                    <div class="teacher-row border rounded p-2 mb-2 bg-light" data-index="0">
                                        <div class="row g-2">
                                            <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="teachers[0][nom]" placeholder="Nom *" required></div>
                                            <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="teachers[0][prenoms]" placeholder="Prénom(s) *" required></div>
                                            <div class="col-md-2 d-flex"><button type="button" class="btn btn-danger btn-sm w-100 remove-teacher-row"><i class="fas fa-trash"></i></button></div>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm mb-3" id="add-teacher-row"><i class="fas fa-plus"></i> Ligne</button>
                                <button type="submit" class="btn btn-success w-100">Enregistrer tout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8 col-md-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-0">
                    <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-list me-2"></i>Liste des Enseignants</h5>
                    <div class="input-group input-group-sm w-50">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="teacherSearch" class="form-control" placeholder="Rechercher...">
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="teacherTable">
                            <thead class="bg-light text-muted small fw-bold">
                                <tr>
                                    <th class="ps-4">NOM & MATRICULE</th>
                                    <th>IDENTIFIANT</th>
                                    <th>CONTACTS</th>
                                    <th>CLASSES</th>
                                    <th>STATUT</th>
                                    <th class="text-center pe-4">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($enseignants)): ?>
                                    <tr><td colspan="6" class="text-center py-5 text-muted">Aucun enseignant trouvé.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($enseignants as $enseignant): 
                                        $initials = StudentHelper::getInitials($enseignant['nom'], $enseignant['prenoms']);
                                    ?>
                                        <tr class="teacher-row">
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-circle rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;"><?php echo $initials; ?></div>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($enseignant['nom'] . ' ' . $enseignant['prenoms']); ?></div>
                                                        <div class="text-muted small"><?php echo htmlspecialchars($enseignant['matricule'] ?? 'N/A'); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($enseignant['login'] ?? '—'); ?></span></td>
                                            <td class="small"><?php echo htmlspecialchars($enseignant['telephone'] ?? '—'); ?><br><?php echo htmlspecialchars($enseignant['email'] ?? '—'); ?></td>
                                            <td><span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill"><?php echo $enseignant['classes_gerees'] ?: '—'; ?></span></td>
                                            <td><span class="badge bg-<?php echo ($enseignant['statut'] ?? '') == 'Titulaire' ? 'success' : 'warning'; ?>-subtle text-<?php echo ($enseignant['statut'] ?? '') == 'Titulaire' ? 'success' : 'warning'; ?>"><?php echo htmlspecialchars($enseignant['statut'] ?? 'Vacataire'); ?></span></td>
                                            <td class="text-center pe-4">
                                                <div class="btn-group">
                                                    <a href="?edit=<?php echo $enseignant['id']; ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-edit"></i></a>
                                                    <form action="enseignants_action.php" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cet enseignant ?');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="enseignant_id" value="<?php echo $enseignant['id']; ?>">
                                                        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-trash"></i></button>
                                                    </form>
                                                </div>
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
    </div>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
<script>
// Génération d'infos pour l'ajout rapide
document.getElementById('quick_nom')?.addEventListener('input', updateQuickPreview);
document.getElementById('quick_prenoms')?.addEventListener('input', updateQuickPreview);

function updateQuickPreview() {
    const nom = document.getElementById('quick_nom').value.trim();
    const prenoms = document.getElementById('quick_prenoms').value.trim();
    const info = document.getElementById('generated-info');
    
    if (nom && prenoms) {
        const mat = 'ENS' + nom.substring(0,2).toUpperCase() + Math.floor(Math.random()*1000);
        const user = nom.toLowerCase() + '.' + prenoms.split(' ')[0].toLowerCase();
        
        document.getElementById('generated-matricule').innerHTML = '<strong>Matricule:</strong> ' + mat;
        document.getElementById('generated-username').innerHTML = '<strong>Identifiant:</strong> ' + user;
        document.getElementById('generated-password').innerHTML = '<strong>Mot de passe:</strong> Standard123';
        info.classList.remove('d-none');
    } else {
        info.classList.add('d-none');
    }
}

// Gestion de l'ajout en lot
let batchIndex = 1;
document.getElementById('add-teacher-row')?.addEventListener('click', function() {
    const container = document.getElementById('teachers-container');
    const newRow = container.querySelector('.teacher-row').cloneNode(true);
    
    newRow.querySelector('.remove-teacher-row').addEventListener('click', function() {
        if(container.querySelectorAll('.teacher-row').length > 1) newRow.remove();
    });
    
    const inputs = newRow.querySelectorAll('input');
    inputs.forEach(input => {
        input.name = input.name.replace('[0]', '['+batchIndex+']');
        input.value = '';
    });
    
    container.appendChild(newRow);
    batchIndex++;
});

// Recherche
document.getElementById('teacherSearch')?.addEventListener('keyup', function() {
    const val = this.value.toLowerCase();
    document.querySelectorAll('#teacherTable tbody tr').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(val) ? '' : 'none';
    });
});
</script>
</body>
</html>

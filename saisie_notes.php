<?php
require_once 'session_check.php';
require_once 'config/db.php';
require_once 'includes/functions.php';

// --- 1. RÉCUPÉRATION DES DONNÉES DE BASE ---
$annee_active = $annee_scolaire_info ?? null;
$classes_list = [];
$matieres_list = [];
$eleves_list = [];
$notes_existantes = [];
$error_info = '';
$matiere_max = 20;

if (!$annee_active) {
    $error_info = "Aucune année scolaire active n'est sélectionnée.";
}

// 1b. Récupérer les classes
if ($annee_active) {
    $sql_classes = 'SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = :annee_id';
    $params_classes = [':annee_id' => $annee_active['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_classes .= ' AND ecole_id = :ecole_id';
        $params_classes[':ecole_id'] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    
    if ($role == 'Enseignant' && isset($_SESSION['enseignant_id'])) {
        $sql_classes .= ' AND enseignant_id = :ens_id';
        $params_classes[':ens_id'] = $_SESSION['enseignant_id'];
    }
    $sql_classes .= ' ORDER BY niveau, section';
    
    $stmt_classes = $pdo->prepare($sql_classes);
    $stmt_classes->execute($params_classes);
    $classes_list = $stmt_classes->fetchAll();
}

// --- 2. GESTION DES SÉLECTIONS ---
$classe_id_sel = $_GET['classe_id'] ?? null;
if (!$classe_id_sel && $role == 'Enseignant' && !empty($classes_list)) {
    $classe_id_sel = $classes_list[0]['id'];
}

$matiere_id_sel = $_GET['matiere_id'] ?? null;
$trimestre_sel = $_GET['trimestre'] ?? '1';
$type_eval_sel = $_GET['type_eval'] ?? 'IE';
$date_eval_sel = $_GET['date_eval'] ?? date('Y-m-d');

// 2a. Charger les matières
if ($classe_id_sel) {
    $stmt_c = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
    $stmt_c->execute([$classe_id_sel]);
    $classe_info = $stmt_c->fetch();
    
    if ($classe_info) {
        // Match exact or LIKE pour le niveau
        $sql_mat = 'SELECT id, libelle, sur_combien FROM matieres WHERE (niveau = ? OR niveau LIKE ?)';
        $params_mat = [$classe_info['niveau'], $classe_info['niveau'] . '%'];
        if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
            $sql_mat .= ' AND ecole_id = ?';
            $params_mat[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        $sql_mat .= ' ORDER BY libelle';
        $stmt_m = $pdo->prepare($sql_mat);
        $stmt_m->execute($params_mat);
        $matieres_list = $stmt_m->fetchAll();
    }
}

// 2b. Note Max
if ($matiere_id_sel && !empty($matieres_list)) {
    foreach ($matieres_list as $m) {
        if ($m['id'] == $matiere_id_sel) {
            $matiere_max = $m['sur_combien'];
            break;
        }
    }
}

// 2c. Charger élèves et notes existantes
$selection_faite = ($classe_id_sel && $matiere_id_sel);

if ($selection_faite) {
    // Liste des élèves (élargissement du statut pour éviter les listes vides)
    $stmt_e = $pdo->prepare('SELECT id, nom, prenoms, matricule FROM eleves WHERE classe_id = ? AND (statut IS NULL OR statut NOT IN ("Supprimé", "Transféré")) ORDER BY nom, prenoms');
    $stmt_e->execute([$classe_id_sel]);
    $eleves_list = $stmt_e->fetchAll();

    // Notes existantes
    if ($annee_active) {
        $stmt_n = $pdo->prepare('SELECT id, eleve_id, note FROM notes WHERE matiere_id = ? AND annee_scolaires_id = ? AND trimestre = ? AND type_evaluation = ?');
        $stmt_n->execute([$matiere_id_sel, $annee_active['id'], $trimestre_sel, $type_eval_sel]);
        foreach ($stmt_n->fetchAll() as $row) {
            $notes_existantes[$row['eleve_id']] = $row;
        }
    }
}

$page_title = "Saisie des Notes";
include 'templates/header.php';
?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex justify-content-between align-items-center mb-4 px-2">
        <div>
            <h1 class="h4 fw-800 text-dark mb-1">📝 Saisie des Notes</h1>
            <p class="text-muted xx-small mb-0 fw-bold text-uppercase ls-1">
                Année : <span class="text-primary"><?php echo htmlspecialchars($annee_active['libelle'] ?? '-'); ?></span>
            </p>
        </div>
    </div>

    <!-- STEP 1: FILTRES -->
    <div class="card ag-glass p-3 mb-4 border-0 shadow-sm mx-2">
        <form action="saisie_notes.php" method="GET" class="row g-2">
            <div class="col-6 col-md-3">
                <label class="xx-small fw-bold text-muted">Classe</label>
                <select name="classe_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Choisir --</option>
                    <?php foreach ($classes_list as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $classe_id_sel == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['niveau'] . ' - ' . $c['section']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="xx-small fw-bold text-muted">Matière</label>
                <select name="matiere_id" class="form-select form-select-sm">
                    <option value="">-- Choisir --</option>
                    <?php foreach ($matieres_list as $m): ?>
                        <option value="<?php echo $m['id']; ?>" <?php echo $matiere_id_sel == $m['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($m['libelle']); ?> (Max <?php echo $m['sur_combien']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="xx-small fw-bold text-muted">Période</label>
                <select name="trimestre" class="form-select form-select-sm">
                    <option value="1" <?php echo $trimestre_sel == '1' ? 'selected' : ''; ?>>Trim 1</option>
                    <option value="2" <?php echo $trimestre_sel == '2' ? 'selected' : ''; ?>>Trim 2</option>
                    <option value="3" <?php echo $trimestre_sel == '3' ? 'selected' : ''; ?>>Trim 3</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="xx-small fw-bold text-muted">Type</label>
                <select name="type_eval" class="form-select form-select-sm">
                    <option value="IE" <?php echo $type_eval_sel == 'IE' ? 'selected' : ''; ?>>IE</option>
                    <option value="Devoir" <?php echo $type_eval_sel == 'Devoir' ? 'selected' : ''; ?>>Devoir</option>
                    <option value="Composition" <?php echo $type_eval_sel == 'Composition' ? 'selected' : ''; ?>>Comp.</option>
                </select>
            </div>
            <div class="col-12 col-md-2 align-self-end">
                <button type="submit" class="btn btn-nav btn-sm w-100 fw-bold shadow-sm" style="height: 31px;">
                    Charger la liste
                </button>
            </div>
        </form>
    </div>

    <!-- STEP 2: LISTE -->
    <?php if ($selection_faite): ?>
    <div class="mx-2">
        <form action="notes_action.php" method="POST" id="gradesForm">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="save_notes">
            <input type="hidden" name="classe_id" value="<?php echo $classe_id_sel; ?>">
            <input type="hidden" name="matiere_id" value="<?php echo $matiere_id_sel; ?>">
            <input type="hidden" name="trimestre" value="<?php echo $trimestre_sel; ?>">
            <input type="hidden" name="type_eval" value="<?php echo $type_eval_sel; ?>">
            <input type="hidden" name="date_eval" value="<?php echo $date_eval_sel; ?>">
            <input type="hidden" name="annee_scolaires_id" value="<?php echo $annee_active['id'] ?? ''; ?>">

            <div class="card border-0 shadow-sm overflow-hidden mb-5">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-800 text-primary small">
                        <?php echo count($eleves_list); ?> Élève(s) trouvé(s)
                    </h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-3 py-3 x-small fw-800 text-muted">Matricule</th>
                                <th class="py-3 x-small fw-800 text-muted">Nom & Prénoms</th>
                                <th class="pe-3 py-3 text-center x-small fw-800 text-muted" style="width: 130px;">Note / <?php echo $matiere_max; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($eleves_list)): ?>
                                <tr><td colspan="3" class="text-center py-5 text-muted">Aucun élève actif trouvé dans cette classe.</td></tr>
                            <?php else: ?>
                                <?php foreach ($eleves_list as $index => $eleve): 
                                    $n = $notes_existantes[$eleve['id']] ?? null;
                                    $val = $n ? $n['note'] : '';
                                ?>
                                <tr>
                                    <td class="ps-3 text-muted xx-small fw-bold"><?php echo htmlspecialchars($eleve['matricule']); ?></td>
                                    <td class="small fw-bold"><?php echo htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenoms']); ?></td>
                                    <td class="pe-3">
                                        <input type="hidden" name="note_ids[<?php echo $eleve['id']; ?>]" value="<?php echo $n['id'] ?? 0; ?>">
                                        <input type="number" step="0.25" min="0" max="<?php echo $matiere_max; ?>" 
                                               class="form-control text-center fw-800 ag-grade-input" 
                                               name="notes[<?php echo $eleve['id']; ?>]" 
                                               value="<?php echo $val; ?>"
                                               placeholder="--"
                                               inputmode="decimal"
                                               data-index="<?php echo $index; ?>"
                                               style="height: 48px; border-radius: 12px;">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="card-footer bg-white p-3 border-top">
                    <?php if (!empty($eleves_list)): ?>
                        <button type="submit" class="btn btn-result w-100 py-3 fw-800 shadow-sm btn-ux" data-ux="loading">
                            <i class="fas fa-save me-2"></i>Enregistrer les notes
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputs = document.querySelectorAll('.ag-grade-input');
    inputs.forEach(input => {
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const next = document.querySelector(`.ag-grade-input[data-index="${parseInt(this.dataset.index) + 1}"]`);
                if (next) { next.focus(); next.select(); } else { this.blur(); }
            }
        });
        input.addEventListener('focus', function() { this.select(); });
    });
});
</script>

<script src="public/js/bootstrap.bundle.min.js"></script>
<script src="public/js/ux-feedback.js"></script>
</body>
</html>

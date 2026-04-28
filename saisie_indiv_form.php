<?php
require 'session_check.php'; require 'config/db.php';

$eleve_id = (int)($_GET['eleve_id'] ?? 0);
$trimestre = (int)($_GET['trimestre'] ?? 0);
$classe_id = (int)($_GET['classe_id'] ?? 0);
$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

// 1. Infos
$annee = $annee_scolaire_info ?: null;
if (!$annee) {
    $sql_annee = 'SELECT id FROM annees_scolaires WHERE active = 1';
    $params_annee = [];
    if (function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
        $sql_annee .= ' AND ecole_id = ?';
        $params_annee[] = $ecole_id;
    }
    $sql_annee .= ' LIMIT 1';
    $stmt_annee = $pdo->prepare($sql_annee);
    $stmt_annee->execute($params_annee);
    $annee = $stmt_annee->fetch();
}

$sql_eleve = 'SELECT * FROM eleves WHERE id = ?';
$params_eleve = [$eleve_id];
if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
    $sql_eleve .= ' AND ecole_id = ?';
    $params_eleve[] = $ecole_id;
}
$eleve = $pdo->prepare($sql_eleve);
$eleve->execute($params_eleve);
$el = $eleve->fetch();
if (!$el) {
    die('Élève introuvable.');
}

$sql_classe = 'SELECT niveau FROM classes WHERE id = ?';
$params_classe = [$el['classe_id']];
if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
    $sql_classe .= ' AND ecole_id = ?';
    $params_classe[] = $ecole_id;
}
$classe = $pdo->prepare($sql_classe);
$classe->execute($params_classe);
$cl = $classe->fetch();
if (!$cl) {
    die('Classe introuvable.');
}

// 2. Matières
$sql_mat = 'SELECT * FROM matieres WHERE niveau = ?';
$params_mat = [$cl['niveau']];
if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
    $sql_mat .= ' AND ecole_id = ?';
    $params_mat[] = $ecole_id;
}
$sql_mat .= ' ORDER BY libelle';
$stmt = $pdo->prepare($sql_mat);
$stmt->execute($params_mat);
$matieres_raw = $stmt->fetchAll();

// Dédupliquer par libellé (cas-insensible) pour éviter doublons inter-écoles/imports
$matieres = [];
$seen = [];
foreach ($matieres_raw as $m) {
    $key = function_exists('mb_strtolower')
        ? mb_strtolower(trim((string)$m['libelle']), 'UTF-8')
        : strtolower(trim((string)$m['libelle']));
    if ($key === '' || isset($seen[$key])) {
        continue;
    }
    $seen[$key] = true;
    $matieres[] = $m;
}

// 3. Notes existantes
$notes_data = [];
$sql_notes = 'SELECT matiere_id, type_evaluation, note, id as note_id FROM notes WHERE eleve_id = ? AND trimestre = ? AND annee_scolaires_id = ?';
$params_notes = [$eleve_id, $trimestre, $annee['id'] ?? 0];
if (function_exists('table_has_column') && table_has_column($pdo, 'notes', 'ecole_id')) {
    $sql_notes .= ' AND ecole_id = ?';
    $params_notes[] = $ecole_id;
}
$stmt_n = $pdo->prepare($sql_notes);
$stmt_n->execute($params_notes);
while ($row = $stmt_n->fetch()) {
    $notes_data[$row['matiere_id']][$row['type_evaluation']] = ['val' => $row['note'], 'id' => $row['note_id']];
}

function getVal($data, $mid, $type) { return isset($data[$mid][$type]) ? $data[$mid][$type]['val'] : ''; }
function getId($data, $mid, $type) { return isset($data[$mid][$type]) ? $data[$mid][$type]['id'] : 0; }

$page_title = "Saisie " . htmlspecialchars($el['nom']);
include 'templates/header.php';
?>

<div class="container mt-4 mb-5">
    
    <div class="card shadow mb-4 sticky-top border-primary" style="top: 10px; z-index: 1000;">
        <div class="card-body d-flex justify-content-between align-items-center py-2">
            <div>
                <h5 class="m-0 text-primary fw-bold"><?php echo htmlspecialchars($el['nom'].' '.$el['prenoms']); ?></h5>
                <small class="text-muted">Trimestre <?php echo $trimestre; ?> • <?php echo $cl['niveau']; ?></small>
            </div>
            <div>
                <a href="saisie_indiv.php?classe_id=<?php echo $classe_id; ?>&trimestre=<?php echo $trimestre; ?>" class="btn btn-outline-secondary btn-sm me-2">Annuler</a>
                <button type="submit" form="formNotes" class="btn btn-success fw-bold px-4 btn-ux" data-ux="loading">💾 ENREGISTRER</button>
            </div>

        </div>
    </div>

    <div class="alert alert-info py-2 small text-center">
        <i class="fas fa-info-circle"></i> Rappel : Seule la note de <strong>Composition</strong> est utilisée pour le calcul de la moyenne sur le bulletin. Les autres sont facultatives.
    </div>

    <form id="formNotes" action="saisie_indiv_action.php" method="POST">
        <input type="hidden" name="eleve_id" value="<?php echo $eleve_id; ?>">
        <input type="hidden" name="trimestre" value="<?php echo $trimestre; ?>">
        <input type="hidden" name="classe_id" value="<?php echo $classe_id; ?>">
        <input type="hidden" name="annee_id" value="<?php echo $annee['id']; ?>">

        <div class="card shadow border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark text-center">
                        <tr>
                            <th class="text-start ps-4 w-25">Matière</th>
                            <th width="100">Base</th>
                            <th class="text-muted small fw-normal">Moy. Interros<br>(Facultatif)</th>
                            <th class="text-muted small fw-normal">Note Devoir<br>(Facultatif)</th>
                            <th class="bg-warning text-dark border-start border-dark">NOTE COMPO<br>(Bulletin)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($matieres as $m): 
                            $max = $m['sur_combien'];
                            $mid = $m['id'];
                        ?>
                        <tr>
                            <td class="fw-bold text-dark ps-4"><?php echo htmlspecialchars($m['libelle']); ?></td>
                            <td class="text-center"><span class="badge bg-secondary">/ <?php echo $max; ?></span></td>
                            
                            <td class="bg-light">
                                <input type="hidden" name="ids[<?php echo $mid; ?>][IE]" value="<?php echo getId($notes_data, $mid, 'IE'); ?>">
                                <input type="number" step="0.01" min="0" max="<?php echo $max; ?>" 
                                       class="form-control text-center text-muted border-0 bg-light" 
                                       name="notes[<?php echo $mid; ?>][IE]" 
                                       value="<?php echo getVal($notes_data, $mid, 'IE'); ?>" placeholder="-">
                            </td>
                            
                            <td class="bg-light border-end">
                                <input type="hidden" name="ids[<?php echo $mid; ?>][Devoir]" value="<?php echo getId($notes_data, $mid, 'Devoir'); ?>">
                                <input type="number" step="0.01" min="0" max="<?php echo $max; ?>" 
                                       class="form-control text-center text-muted border-0 bg-light" 
                                       name="notes[<?php echo $mid; ?>][Devoir]" 
                                       value="<?php echo getVal($notes_data, $mid, 'Devoir'); ?>" placeholder="-">
                            </td>
                            
                            <td class="bg-warning bg-opacity-10 border-start border-2 border-warning">
                                <input type="hidden" name="ids[<?php echo $mid; ?>][Composition]" value="<?php echo getId($notes_data, $mid, 'Composition'); ?>">
                                <input type="number" step="0.01" min="0" max="<?php echo $max; ?>" 
                                       class="form-control text-center fw-bold border-warning shadow-sm" 
                                       style="font-size: 1.1em;"
                                       name="notes[<?php echo $mid; ?>][Composition]" 
                                       value="<?php echo getVal($notes_data, $mid, 'Composition'); ?>" 
                                       placeholder="Note">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>
<script src="public/js/bootstrap.bundle.min.js"></script>
<script src="public/js/ux-feedback.js"></script>
<script src="public/js/validation-notes.js"></script>
</body></html>

<?php
require 'session_check.php';
require 'config/db.php';

// --- 1. RECUPERATION DES DONNEES DE BASE ---
$annee_active = $annee_scolaire_info ?: null;
$classes_list = [];
$error_info = '';
$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

if (!$annee_active) {
    $error_info = "Aucune annee scolaire n'est active. L'administrateur doit en activer une.";
}

// 1a. Recuperer les classes (filtrees par role + ecole)
if ($annee_active) {
    $sql_classes = 'SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = :annee_id';
    $params_classes = [':annee_id' => (int)$annee_active['id']];

    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_classes .= ' AND ecole_id = :ecole_id';
        $params_classes[':ecole_id'] = $ecole_id;
    }

    if ($role == 'Enseignant') {
        $sql_classes .= ' AND enseignant_id = :ens_id';
        $params_classes[':ens_id'] = (int)($_SESSION['enseignant_id'] ?? 0);
    }
    $sql_classes .= ' ORDER BY niveau, section';

    $stmt_classes = $pdo->prepare($sql_classes);
    $stmt_classes->execute($params_classes);
    $classes_list = $stmt_classes->fetchAll();
}

// --- 2. GESTION DES SELECTIONS ---
$classe_id_sel = $_GET['classe_id'] ?? null;
$classe_id_sel = $classe_id_sel ?: (($role == 'Enseignant' && !empty($classes_list)) ? $classes_list[0]['id'] : null);
$trimestre_sel = $_GET['trimestre'] ?? null;
$type_eval_sel = $_GET['type_eval'] ?? 'Composition';

$matieres_list = [];
$eleves_list = [];
$notes_data = [];
$classe_info = null;

// 2a. Si une classe est selectionnee, charger les donnees
if ($classe_id_sel && $trimestre_sel && $annee_active) {
    $sql_classe = 'SELECT id, niveau FROM classes WHERE id = ?';
    $params_classe = [(int)$classe_id_sel];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_classe .= ' AND ecole_id = ?';
        $params_classe[] = $ecole_id;
    }
    $stmt_classe = $pdo->prepare($sql_classe);
    $stmt_classe->execute($params_classe);
    $classe_info = $stmt_classe->fetch();

    if ($classe_info) {
        $sql_matieres = 'SELECT id, libelle, coefficient, sur_combien FROM matieres WHERE niveau = ?';
        $params_matieres = [$classe_info['niveau']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
            $sql_matieres .= ' AND ecole_id = ?';
            $params_matieres[] = $ecole_id;
        }
        $sql_matieres .= ' ORDER BY libelle';
        $stmt_matieres = $pdo->prepare($sql_matieres);
        $stmt_matieres->execute($params_matieres);
        $matieres_list = $stmt_matieres->fetchAll();

        $sql_eleves = 'SELECT id, nom, prenoms, matricule FROM eleves WHERE classe_id = ? AND (statut IS NULL OR statut NOT IN ("Supprimé", "Transféré"))';
        $params_eleves = [(int)$classe_id_sel];
        if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
            $sql_eleves .= ' AND ecole_id = ?';
            $params_eleves[] = $ecole_id;
        }
        $sql_eleves .= ' ORDER BY nom, prenoms';
        $stmt_eleves = $pdo->prepare($sql_eleves);
        $stmt_eleves->execute($params_eleves);
        $eleves_list = $stmt_eleves->fetchAll();

        $sql_notes = 'SELECT n.eleve_id, n.matiere_id, n.note, n.id as note_id
                      FROM notes n
                      WHERE n.annee_scolaires_id = ? AND n.trimestre = ? AND n.type_evaluation = ?
                        AND n.eleve_id IN (SELECT id FROM eleves WHERE classe_id = ?';
        $params_notes = [(int)$annee_active['id'], $trimestre_sel, $type_eval_sel, (int)$classe_id_sel];

        if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
            $sql_notes .= ' AND ecole_id = ?';
            $params_notes[] = $ecole_id;
        }
        $sql_notes .= ')';

        if (function_exists('table_has_column') && table_has_column($pdo, 'notes', 'ecole_id')) {
            $sql_notes .= ' AND n.ecole_id = ?';
            $params_notes[] = $ecole_id;
        }

        $stmt_notes = $pdo->prepare($sql_notes);
        $stmt_notes->execute($params_notes);
        $notes_brutes = $stmt_notes->fetchAll();

        foreach ($notes_brutes as $note) {
            $notes_data[$note['eleve_id']][$note['matiere_id']] = [
                'note' => $note['note'],
                'note_id' => $note['note_id']
            ];
        }
    }
}

// Listes pour les menus déroulants
$trimestres = ['1' => 'Trimestre 1', '2' => 'Trimestre 2', '3' => 'Trimestre 3'];
$types_eval = ['IE' => 'Interrogation Écrite (IE)', 'Devoir' => 'Devoir', 'Composition' => 'Composition'];

// Si c'est une classe de CM2, ajouter les examens blancs et le CEP
if ($classe_info && $classe_info['niveau'] == 'CM2') {
    $types_eval['EB1'] = 'Examen Blanc 1';
    $types_eval['EB2'] = 'Examen Blanc 2';
    $types_eval['EB3'] = 'Examen Blanc 3';
    $types_eval['CEP'] = 'Examen Final (CEP)';
}

// Fonction pour calculer la mention
function getMention($moyenne) {
    if ($moyenne >= 9) return 'Excellent';
    if ($moyenne >= 8) return 'Très Bien';
    if ($moyenne >= 7) return 'Bien';
    if ($moyenne >= 6) return 'Assez Bien';
    if ($moyenne >= 5) return 'Passable';
    return 'Insuffisant';
}

// Titre dynamique basé sur le type d'évaluation
$is_cep_context = in_array($type_eval_sel, ['EB1', 'EB2', 'EB3', 'CEP'], true);
$page_title = $is_cep_context ? "Notes Examens Blancs & CEP" : "Gestion des Notes par Classe";

include 'templates/header.php';
?>
<style>
    .table-notes { font-size: 0.9em; border-collapse: separate; border-spacing: 0; }
    .table-notes th, .table-notes td { white-space: nowrap; }
    .table-notes th { 
        background-color: #f8f9fa; 
        position: sticky; 
        top: 0; 
        z-index: 10; 
        border-bottom: 2px solid #dee2e6;
        vertical-align: middle;
    }
    .table-notes th.sticky-col {
        left: 0;
        z-index: 15;
        border-right: 2px solid #dee2e6;
    }
    .table-notes td.sticky-col {
        position: sticky;
        left: 0;
        background-color: white !important;
        z-index: 5;
        border-right: 2px solid #dee2e6;
        font-weight: bold;
    }
    .table-notes input[type="number"] { 
        width: 80px; 
        padding: 5px; 
        text-align: center;
        display: inline-block;
    }
    .moyenne-cell { background-color: #e3f2fd; font-weight: bold; }
    .mention-cell { font-weight: bold; text-align: center; }
    .mention-excellent { color: #1b5e20; }
    .mention-tres-bien { color: #2e7d32; }
    .mention-bien { color: #388e3c; }
    .mention-assez-bien { color: #689f38; }
    .mention-passable { color: #f57c00; }
    .mention-insuffisant { color: #c62828; }
    .note-insuffisante { color: #c62828 !important; font-weight: bold; }
    .moyenne-insuffisante { background-color: #ffebee !important; color: #c62828 !important; }
    .table-wrapper { 
        max-height: 650px; 
        overflow: auto; 
        border: 1px solid #dee2e6;
        border-radius: 4px;
        position: relative;
    }
</style>

<div class="container-fluid mt-4">
    <h2>
        <i class="fas <?php echo $is_cep_context ? 'fa-trophy' : 'fa-calculator'; ?>"></i> 
        <?php echo $page_title; ?>
    </h2>
    
    <?php 
    if (!empty($error_info)) echo '<div class="alert alert-danger">' . $error_info . '</div>';
    if (isset($_GET['success'])) echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
    if (isset($_GET['error'])) echo '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
    ?>

    <!-- Formulaire de sélection -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <strong>Sélectionner la classe et l'évaluation</strong>
        </div>
        <div class="card-body">
            <form action="gestion_notes_classe.php" method="GET" class="row g-3">
                <?php if ($is_cep_context): ?>
                    <input type="hidden" name="classe_id" value="<?php echo $classe_id_sel; ?>">
                <?php else: ?>
                    <div class="col-md-4">
                        <label for="classe_id" class="form-label">Classe</label>
                        <select class="form-select" name="classe_id" required>
                            <option value="">-- Choisir une classe --</option>
                            <?php foreach ($classes_list as $classe): ?>
                                <option value="<?php echo $classe['id']; ?>" <?php echo ($classe_id_sel == $classe['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($classe['niveau'] . ' - ' . $classe['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <label for="trimestre" class="form-label">Trimestre</label>
                    <select class="form-select" name="trimestre" required>
                        <option value="">-- Choisir --</option>
                        <?php foreach ($trimestres as $num => $lib): ?>
                            <option value="<?php echo $num; ?>" <?php echo ($trimestre_sel == $num) ? 'selected' : ''; ?>><?php echo $lib; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="type_eval" class="form-label">Type d'évaluation</label>
                    <select class="form-select" name="type_eval" required>
                        <?php foreach ($types_eval as $val => $lib): ?>
                            <option value="<?php echo $val; ?>" <?php echo ($type_eval_sel == $val) ? 'selected' : ''; ?>><?php echo $lib; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-nav w-100 fw-bold">Afficher</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($classe_id_sel && $trimestre_sel && !empty($matieres_list) && !empty($eleves_list)): ?>
    <!-- Tableau de saisie des notes -->
    <form id="formNotes" action="gestion_notes_action.php" method="POST">
        <input type="hidden" name="action" value="save_notes">
        <input type="hidden" name="classe_id" value="<?php echo $classe_id_sel; ?>">
        <input type="hidden" name="trimestre" value="<?php echo $trimestre_sel; ?>">
        <input type="hidden" name="type_eval" value="<?php echo $type_eval_sel; ?>">
        <input type="hidden" name="annee_scolaires_id" value="<?php echo $annee_active['id']; ?>">
        
        <div class="card">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-nav btn-sm text-white" data-bs-toggle="modal" data-bs-target="#exportPdfModal">
                        <i class="fas fa-file-pdf"></i> Exporter PDF
                    </button>
                    <button type="submit" class="btn btn-result btn-sm btn-ux" data-ux="loading">
                        <i class="fas fa-save"></i> Enregistrer toutes les notes
                    </button>
                </div>
            </div>
            <div class="table-wrapper">
                <table class="table table-bordered table-notes mb-0">
                    <thead>
                        <tr>
                            <th class="sticky-col" style="min-width: 200px;">Nom et Prénom</th>
                            <?php foreach ($matieres_list as $matiere): ?>
                                <th class="text-center" style="min-width: 90px;">
                                    <?php 
                                    $is_cm_level = in_array($classe_info['niveau'], ['CM1', 'CM2']);
                                    $base_m = (float)$matiere['sur_combien'];
                                    $coef_m = ($is_cm_level && $base_m > 10) ? 2.0 : 1.0;
                                    ?>
                                    <?php echo htmlspecialchars($matiere['libelle']); ?>
                                    <br><small class="text-muted">/<?php echo $base_m; ?> (Coef: <?php echo $coef_m; ?>)</small>
                                </th>

                            <?php endforeach; ?>
                            <th class="text-center bg-light" style="min-width: 80px;">Total<br><small>Points</small></th>
                            <th class="text-center moyenne-cell" style="min-width: 80px;">Moyenne<br><small>/10</small></th>

                            <th class="text-center" style="min-width: 120px;">Mention</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eleves_list as $eleve): 
                            $eleve_id = $eleve['id'];
                        ?>
                        <tr data-eleve-id="<?php echo $eleve_id; ?>">
                            <td class="sticky-col">
                                <strong><?php echo htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenoms']); ?></strong>
                                <br><small class="text-muted"><?php echo htmlspecialchars($eleve['matricule']); ?></small>
                            </td>
                            <?php foreach ($matieres_list as $matiere): 
                                $matiere_id = $matiere['id'];
                                $note_info = $notes_data[$eleve_id][$matiere_id] ?? null;
                                $note_val = $note_info ? $note_info['note'] : '';
                                $note_id = $note_info ? $note_info['note_id'] : 0;
                            ?>
                            <td class="text-center">
                                <input type="hidden" name="note_ids[<?php echo $eleve_id; ?>][<?php echo $matiere_id; ?>]" value="<?php echo $note_id; ?>">
                                    <?php 
                                    $matiere_base = (float)$matiere['sur_combien'];
                                    $matiere_coef = (in_array($classe_info['niveau'], ['CM1', 'CM2']) && $matiere_base > 10) ? 2.0 : 1.0;
                                    ?>
                                    <input 
                                        type="number" 
                                        step="0.25" 
                                        min="0" 
                                        max="<?php echo $matiere_base; ?>" 
                                        class="form-control form-control-sm note-input" 
                                        name="notes[<?php echo $eleve_id; ?>][<?php echo $matiere_id; ?>]" 
                                        value="<?php echo $note_val; ?>"
                                        data-eleve="<?php echo $eleve_id; ?>"
                                        data-matiere="<?php echo $matiere_id; ?>"
                                        data-coefficient="<?php echo $matiere_coef; ?>"
                                        data-sur="<?php echo $matiere_base; ?>"
                                        placeholder="/<?php echo $matiere_base; ?>">

                            </td>
                            <?php endforeach; ?>
                            <td class="text-center bg-light fw-bold">
                                <span class="total-display" data-eleve="<?php echo $eleve_id; ?>">-</span>
                            </td>
                            <td class="moyenne-cell text-center">
                                <span class="moyenne-display" data-eleve="<?php echo $eleve_id; ?>">-</span>
                            </td>
                            <td class="mention-cell">
                                <span class="mention-display" data-eleve="<?php echo $eleve_id; ?>">-</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer text-end">
                <button type="submit" class="btn btn-result btn-lg btn-ux" data-ux="loading">
                    <i class="fas fa-save"></i> Enregistrer toutes les notes
                </button>
            </div>
        </div>
    </form>

    <script>
        // Calcul automatique des moyennes et mentions
        document.addEventListener('DOMContentLoaded', function() {
            const noteInputs = document.querySelectorAll('.note-input');
            
            // Fonction pour calculer la moyenne d'un élève
            function calculerMoyenne(eleveId) {
                const isCep = <?php echo ($type_eval_sel == 'CEP' || in_array($type_eval_sel, ['EB1','EB2','EB3'])) ? 'true' : 'false'; ?>;
                const inputs = document.querySelectorAll(`input.note-input[data-eleve="${eleveId}"]`);
                let hasAtLeastOneNote = false;
                let totalWeightedPoints = 0;
                let totalCoef = 0;

                inputs.forEach(input => {
                    const note = parseFloat(input.value);
                    const coef = parseFloat(input.dataset.coefficient) || 1;
                    const sur = parseFloat(input.dataset.sur) || 20;

                    const colIndex = input.closest('td').cellIndex;
                    const th = document.querySelectorAll('thead th')[colIndex];
                    const matiereNom = th ? th.textContent.trim() : '';

                    const niveau = "<?php echo $classe_info['niveau'] ?? ''; ?>";
                    const isExcluded = niveau === 'CM2' && (matiereNom.includes('Physique') || matiereNom.includes('Sport'));

                    if (!isNaN(note) && !isExcluded) {
                        hasAtLeastOneNote = true;
                        // Points pondérés sur une base de 10
                        const pointsPonderes = (note / sur) * 10 * coef;
                        totalWeightedPoints += pointsPonderes;
                        totalCoef += coef;
                    }
                });
                
                if (hasAtLeastOneNote && totalCoef > 0) {
                    const moyenne = totalWeightedPoints / totalCoef;
                    return { moyenne, total: totalWeightedPoints };
                }
                return null;
            }

            
            // Fonction pour obtenir la mention
            function getMention(moyenne) {
                if (moyenne >= 9) return { text: 'Excellent', class: 'mention-excellent' };
                if (moyenne >= 8) return { text: 'Très Bien', class: 'mention-tres-bien' };
                if (moyenne >= 7) return { text: 'Bien', class: 'mention-bien' };
                if (moyenne >= 6) return { text: 'Assez Bien', class: 'mention-assez-bien' };
                if (moyenne >= 5) return { text: 'Passable', class: 'mention-passable' };
                return { text: 'Insuffisant', class: 'mention-insuffisant' };
            }

            
            // Fonction pour mettre à jour l'affichage
            function updateMoyenneEtMention(eleveId) {
                const result = calculerMoyenne(eleveId);
                const totalDisplay = document.querySelector(`.total-display[data-eleve="${eleveId}"]`);
                const moyenneDisplay = document.querySelector(`.moyenne-display[data-eleve="${eleveId}"]`);
                const mentionDisplay = document.querySelector(`.mention-display[data-eleve="${eleveId}"]`);
                
                if (result !== null) {
                    const moyenne = result.moyenne;
                    const total = result.total;
                    
                    totalDisplay.textContent = total.toFixed(2);
                    moyenneDisplay.textContent = moyenne.toFixed(2);
                    
                    const isCep = <?php echo $is_cep_context ? 'true' : 'false'; ?>;
                    const seuil = 5; // Toujours 5/10 maintenant

                    
                    if (moyenne < seuil) {
                        moyenneDisplay.parentElement.classList.add('moyenne-insuffisante');
                    } else {
                        moyenneDisplay.parentElement.classList.remove('moyenne-insuffisante');
                    }
                    
                    const mention = getMention(moyenne);
                    mentionDisplay.textContent = mention.text;
                    mentionDisplay.className = 'mention-display ' + mention.class;
                } else {
                    totalDisplay.textContent = '-';
                    moyenneDisplay.textContent = '-';
                    moyenneDisplay.parentElement.classList.remove('moyenne-insuffisante');
                    mentionDisplay.textContent = '-';
                    mentionDisplay.className = 'mention-display';
                }
            }
            
            // Fonction pour mettre à jour la couleur d'une note individuelle
            function updateNoteColor(input) {
                const val = parseFloat(input.value);
                const sur = parseFloat(input.dataset.sur) || 20;
                const seuil = sur / 2; // La moyenne est toujours la moitié du max (5/10 ou 10/20)
                
                if (!isNaN(val) && val < seuil) {
                    input.classList.add('note-insuffisante');
                } else {
                    input.classList.remove('note-insuffisante');
                }
            }
            
            // Écouter les changements sur tous les inputs
            noteInputs.forEach(input => {
                input.addEventListener('input', function() {
                    const eleveId = this.dataset.eleve;
                    updateMoyenneEtMention(eleveId);
                    updateNoteColor(this);
                });
                
                // Calculer au chargement de la page
                const eleveId = input.dataset.eleve;
                updateMoyenneEtMention(eleveId);
                updateNoteColor(input);
            });
            
            // Calculer pour tous les élèves au chargement
            const elevesIds = [...new Set(Array.from(noteInputs).map(input => input.dataset.eleve))];
            elevesIds.forEach(eleveId => {
                updateMoyenneEtMention(eleveId);
            });

            // --- LOGIQUE DE PRÉVISUALISATION ---
            const exportModal = document.getElementById('exportPdfModal');
            const previewBody = document.getElementById('previewBody');
            const previewCount = document.getElementById('previewCount');
            const filterRadios = document.querySelectorAll('input[name="filter"]');

            function updatePreview() {
                const filter = document.querySelector('input[name="filter"]:checked').value;
                const seuil = 5; // Toujours 5/10

                
                previewBody.innerHTML = '';
                let count = 0;

                document.querySelectorAll('tr[data-eleve-id]').forEach(row => {
                    const eleveId = row.dataset.eleveId;
                    const nom = row.querySelector('.sticky-col').innerText.split('\n')[0];
                    const moyenneTxt = document.querySelector(`.moyenne-display[data-eleve="${eleveId}"]`).textContent;
                    const totalTxt = document.querySelector(`.total-display[data-eleve="${eleveId}"]`).textContent;
                    const moyenne = parseFloat(moyenneTxt);
                    const total = parseFloat(totalTxt);

                    let include = false;
                    if (filter === 'all') include = true;
                    else if (filter === 'success' && !isNaN(moyenne) && moyenne >= seuil) include = true;
                    else if (filter === 'failure' && !isNaN(moyenne) && moyenne < seuil) include = true;

                    if (include) {
                        count++;
                        const tr = document.createElement('tr');
                        const tdNom = document.createElement('td');
                        tdNom.textContent = nom;

                        const tdTotal = document.createElement('td');
                        tdTotal.className = 'text-center';
                        tdTotal.textContent = isNaN(total) ? '-' : total.toFixed(2);

                        const tdMoy = document.createElement('td');
                        tdMoy.className = 'text-center font-weight-bold';
                        tdMoy.textContent = isNaN(moyenne) ? '-' : moyenne.toFixed(2);
                        if (!isNaN(moyenne) && moyenne < seuil) tdMoy.style.color = 'red';
                        
                        tr.appendChild(tdNom);
                        tr.appendChild(tdTotal);
                        tr.appendChild(tdMoy);
                        previewBody.appendChild(tr);
                    }
                });

                previewCount.textContent = count;
                if (count === 0) {
                    previewBody.innerHTML = '<tr><td colspan="2" class="text-center text-muted">Aucun élève correspondant</td></tr>';
                }
            }

            exportModal.addEventListener('show.bs.modal', updatePreview);
            filterRadios.forEach(radio => radio.addEventListener('change', updatePreview));
        });
    </script>

    <?php elseif ($classe_id_sel && $trimestre_sel): ?>
        <div class="alert alert-warning">
            <?php if (empty($matieres_list)): ?>
                Aucune matière n'est configurée pour cette classe.
            <?php elseif (empty($eleves_list)): ?>
                Aucun élève actif dans cette classe.
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

<!-- Modal Export PDF -->
<div class="modal fade" id="exportPdfModal" tabindex="-1" aria-labelledby="exportPdfModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="exportPdfModalLabel"><i class="fas fa-file-pdf"></i> Exporter les notes en PDF</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="gestion_notes_pdf.php" method="GET" target="_blank">
                <div class="modal-body">
                    <input type="hidden" name="classe_id" value="<?php echo $classe_id_sel; ?>">
                    <input type="hidden" name="trimestre" value="<?php echo $trimestre_sel; ?>">
                    <input type="hidden" name="type_eval" value="<?php echo $type_eval_sel; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Filtrer par :</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="filter" id="filterAll" value="all" checked>
                            <label class="form-check-label" for="filterAll">Tous les élèves</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="filter" id="filterSuccess" value="success">
                            <label class="form-check-label" for="filterSuccess">Ayant la moyenne (>= 5/10)</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="filter" id="filterFailure" value="failure">
                            <label class="form-check-label" for="filterFailure">N'ayant pas la moyenne (&lt; 5/10)</label>
                        </div>

                    </div>

                    <div class="mt-4">
                        <h6><i class="fas fa-eye"></i> Aperçu de la liste (<span id="previewCount">0</span> élèves)</h6>
                        <div id="previewContainer" style="max-height: 250px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 4px; background: #f8f9fa;">
                            <table class="table table-sm table-striped mb-0" style="font-size: 0.85em;">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Nom et Prénom</th>
                                        <th class="text-center">Total</th>
                                        <th class="text-center">Moyenne</th>
                                    </tr>
                                </thead>
                                <tbody id="previewBody">
                                    <!-- Rempli par JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-info text-white btn-ux" data-ux="loading">Générer le PDF</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
<script src="public/js/ux-feedback.js"></script>
</body>
</html>

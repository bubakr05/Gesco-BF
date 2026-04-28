<?php
require 'session_check.php';
require 'config/db.php';

// --- 1. RÉCUPÉRATION DES DONNÉES DE BASE ---
$annee_active = null;
$classes_list = [];
$planning = [];
$matieres_list = [];
$classe_selectionnee = null;
$error_info = '';

// 1a. Trouver l'année scolaire sélectionnée
try {
    $annee_active = $annee_scolaire_info ?: null;
    if (!$annee_active) {
        throw new Exception("Aucune année scolaire n'est active.");
    }
} catch (Exception $e) {
    $error_info = $e->getMessage();
}

// 1b. Récupérer les classes (filtrées par rôle)
if ($annee_active) {
    $sql_classes = 'SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = :annee_id';
    $params_classes = [':annee_id' => $annee_active['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_classes .= ' AND ecole_id = :ecole_id';
        $params_classes[':ecole_id'] = (int)($_SESSION['ecole_id'] ?? 1);
    }

    if ($role == 'Enseignant') {
        $sql_classes .= ' AND enseignant_id = :ens_id';
        $params_classes[':ens_id'] = $_SESSION['enseignant_id'] ?? 0;
    }
    $sql_classes .= ' ORDER BY niveau, section';

    $stmt_classes = $pdo->prepare($sql_classes);
    $stmt_classes->execute($params_classes);
    $classes_list = $stmt_classes->fetchAll();
}

// 1c. Récupérer infos école et événements
$sql_ecole = "SELECT * FROM ecole_info WHERE 1=1";
$params_ecole = [];
if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
    $sql_ecole .= " AND ecole_id = ?";
    $params_ecole[] = (int)($_SESSION['ecole_id'] ?? 1);
}
$sql_ecole .= " LIMIT 1";
$stmt_ecole = $pdo->prepare($sql_ecole);
$stmt_ecole->execute($params_ecole);
$ecole_info = $stmt_ecole->fetch();
$afficher_evenements = $ecole_info['afficher_evenements'] ?? 0;

$evenements = [];
// Si Admin, Concepteur OU (Enseignant ET affichage activé)
if ($role == 'Administrateur' || $role == 'Concepteur' || ($role == 'Enseignant' && $afficher_evenements)) {
    // On récupère les événements futurs ou récents (ex: depuis 1 mois)
    $sql_events = "SELECT * FROM evenements WHERE date_fin >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $params_events = [];
    if (function_exists('table_has_column') && table_has_column($pdo, 'evenements', 'ecole_id')) {
        $sql_events .= " AND ecole_id = ?";
        $params_events[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $sql_events .= " ORDER BY date_debut ASC";
    $stmt_events = $pdo->prepare($sql_events);
    $stmt_events->execute($params_events);
    $evenements = $stmt_events->fetchAll();
}

// --- 2. SI UNE CLASSE EST SÉLECTIONNÉE ---
$classe_id_sel = $_GET['classe_id'] ?? null;
$classe_id_sel = $classe_id_sel ?: (($role == 'Enseignant' && !empty($classes_list)) ? $classes_list[0]['id'] : null);
$jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];

if ($classe_id_sel) {
    // 2a. Récupérer les infos de la classe
    $stmt_classe_info = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
    $stmt_classe_info->execute([$classe_id_sel]);
    $classe_selectionnee = $stmt_classe_info->fetch();

    if ($classe_selectionnee) {
        // 2b. Récupérer les matières pour le niveau de cette classe
        $sql_matieres = 'SELECT id, libelle FROM matieres WHERE niveau = ?';
        $params_matieres = [$classe_selectionnee['niveau']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
            $sql_matieres .= ' AND ecole_id = ?';
            $params_matieres[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        $sql_matieres .= ' ORDER BY libelle';
        $stmt_matieres = $pdo->prepare($sql_matieres);
        $stmt_matieres->execute($params_matieres);
        $matieres_list = $stmt_matieres->fetchAll();

        // 2c. Récupérer l'emploi du temps existant
        $stmt_planning = $pdo->prepare(
            'SELECT edt.*, m.libelle as matiere_libelle
             FROM emploi_du_temps edt
             JOIN matieres m ON edt.matiere_id = m.id
             WHERE edt.classe_id = ?
             ORDER BY edt.jour, edt.heure_debut'
        );
        $stmt_planning->execute([$classe_id_sel]);
        $planning_brut = $stmt_planning->fetchAll();

        // Organiser par jour
        foreach ($jours as $jour) {
            $planning[$jour] = [];
        }
        foreach ($planning_brut as $creneau) {
            $planning[$creneau['jour']][] = $creneau;
        }
    }
}
$page_title = "Gestion des Emplois du Temps";
include 'templates/header.php';
?>

<div class="container mt-5">
    <h2>Gestion des Emplois du Temps</h2>
    <p>Année scolaire : <strong><?php echo $annee_active ? htmlspecialchars($annee_active['libelle']) : 'N/A'; ?></strong></p>

    <?php // Affichage des messages
    if (!empty($error_info)) echo '<div class="alert alert-danger">' . $error_info . '</div>';
    if (isset($_GET['success'])) echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
    if (isset($_GET['error'])) echo '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
    ?>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs mb-4" id="planningTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo (!isset($_GET['tab']) || $_GET['tab'] == 'planning') ? 'active' : ''; ?>" id="planning-tab" data-bs-toggle="tab" data-bs-target="#planning" type="button" role="tab" aria-controls="planning" aria-selected="true">
                <i class="fas fa-calendar-alt me-2"></i>Emploi du Temps
            </button>
        </li>
        <?php if ($role == 'Administrateur' || $role == 'Concepteur' || ($role == 'Enseignant' && $afficher_evenements)): ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo (isset($_GET['tab']) && $_GET['tab'] == 'events') ? 'active' : ''; ?>" id="events-tab" data-bs-toggle="tab" data-bs-target="#events" type="button" role="tab" aria-controls="events" aria-selected="false">
                <i class="fas fa-bullhorn me-2"></i>Événements & Activités
            </button>
        </li>
        <?php endif; ?>
    </ul>

    <div class="tab-content" id="planningTabsContent">

        <!-- ONGLET 1: PLANNING CLASSES -->
        <div class="tab-pane fade <?php echo (!isset($_GET['tab']) || $_GET['tab'] == 'planning') ? 'show active' : ''; ?>" id="planning" role="tabpanel" aria-labelledby="planning-tab">
            <div class="card card-body mb-4">
                <form action="planning.php" method="GET" class="row g-3">
                    <div class="col-md-8">
                        <label for="classe_id" class="form-label">Sélectionner une classe</label>
                        <select class="form-select" name="classe_id" required>
                            <option value="">-- Choisir une classe --</option>
                            <?php foreach ($classes_list as $classe): ?>
                                <option value="<?php echo $classe['id']; ?>" <?php echo ($classe_id_sel == $classe['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($classe['niveau'] . ' - ' . $classe['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-grid align-self-end">
                        <button type="submit" class="btn btn-primary">Afficher le planning</button>
                    </div>
                </form>
            </div>




    <?php if ($classe_id_sel && $classe_selectionnee): // Si une classe est sélectionnée ?>
        <hr>
        <h3>Planning de la classe : <?php echo htmlspecialchars($classe_selectionnee['niveau'] . ' - ' . $classe_selectionnee['section']); ?></h3>

        <div class="card card-body mb-4 bg-light">
            <h5>Ajouter un créneau</h5>
            <form action="planning_action.php" method="POST" class="row g-3">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="classe_id" value="<?php echo $classe_id_sel; ?>">

                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Matière</label>
                    <select class="form-select" name="matiere_id" required>
                        <?php foreach ($matieres_list as $matiere): ?>
                            <option value="<?php echo $matiere['id']; ?>"><?php echo htmlspecialchars($matiere['libelle']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Jour</label>
                    <select class="form-select" name="jour" required>
                        <?php foreach ($jours as $jour): ?>
                            <option value="<?php echo $jour; ?>"><?php echo $jour; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <label class="form-label">Début</label>
                    <div class="time-control" data-name="heure_debut">
                        <select class="form-select form-select-sm time-mode">
                            <option value="text" selected>Saisie libre</option>
                            <option value="select">Sélecteur</option>
                        </select>
                        <input type="text" class="form-control mt-1 time-text" placeholder="HH:MM" inputmode="numeric">
                        <div class="d-flex gap-2 mt-1 time-select d-none">
                            <select class="form-select time-hour">
                                <?php for($h=0;$h<=23;$h++): ?>
                                <option value="<?php echo sprintf('%02d',$h); ?>"><?php echo sprintf('%02d',$h); ?></option>
                                <?php endfor; ?>
                            </select>
                            <select class="form-select time-minute">
                                <?php foreach(['00','15','30','45'] as $m): ?>
                                <option value="<?php echo $m; ?>"><?php echo $m; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <input type="hidden" name="heure_debut" class="time-hidden">
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <label class="form-label">Fin</label>
                    <div class="time-control" data-name="heure_fin">
                        <select class="form-select form-select-sm time-mode">
                            <option value="text" selected>Saisie libre</option>
                            <option value="select">Sélecteur</option>
                        </select>
                        <input type="text" class="form-control mt-1 time-text" placeholder="HH:MM" inputmode="numeric">
                        <div class="d-flex gap-2 mt-1 time-select d-none">
                            <select class="form-select time-hour">
                                <?php for($h=0;$h<=23;$h++): ?>
                                <option value="<?php echo sprintf('%02d',$h); ?>"><?php echo sprintf('%02d',$h); ?></option>
                                <?php endfor; ?>
                            </select>
                            <select class="form-select time-minute">
                                <?php foreach(['00','15','30','45'] as $m): ?>
                                <option value="<?php echo $m; ?>"><?php echo $m; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <input type="hidden" name="heure_fin" class="time-hidden">
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-12 d-grid align-self-end">
                    <button type="submit" class="btn btn-success">Ajouter</button>
                </div>
            </form>
        </div>

        <div class="planning-grid">
            <?php foreach ($jours as $jour): ?>
                <div class="day-column">
                    <div class="day-header"><?php echo $jour; ?></div>
                    <div class="day-content">
                        <?php if (empty($planning[$jour])): ?>
                            <p class="text-muted text-center small">Aucun cours</p>
                        <?php endif; ?>

                        <?php foreach ($planning[$jour] as $creneau): ?>
                            <div class="creneau">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="creneau-time">
                                        <?php echo date('H:i', strtotime($creneau['heure_debut'])); ?> -
                                        <?php echo date('H:i', strtotime($creneau['heure_fin'])); ?>
                                    </span>
                                    <form action="planning_action.php" method="POST" onsubmit="return confirm('Supprimer ce créneau ?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="emploi_id" value="<?php echo $creneau['id']; ?>">
                                        <input type="hidden" name="classe_id" value="<?php echo $classe_id_sel; ?>">
                                        <button type="submit" class="btn-close" aria-label="Supprimer"></button>
                                    </form>
                                </div>
                                <div class="creneau-matiere"><?php echo htmlspecialchars($creneau['matiere_libelle']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>


    </div> <!-- Fin Tab Planning -->

    <!-- ONGLET 2: ÉVÉNEMENTS -->
    <div class="tab-pane fade <?php echo (isset($_GET['tab']) && $_GET['tab'] == 'events') ? 'show active' : ''; ?>" id="events" role="tabpanel" aria-labelledby="events-tab">
        <div class="card mb-4 shadow-sm border-info">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Événements & Activités Importantes</h5>
                <?php if ($role == 'Administrateur' || $role == 'Concepteur'): ?>
                    <form action="planning_action.php" method="POST" class="d-flex align-items-center">
                        <input type="hidden" name="action" value="toggle_events">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="visible" id="toggleEvents" value="1" onchange="this.form.submit()" <?php echo $afficher_evenements ? 'checked' : ''; ?>>
                            <label class="form-check-label text-white small" for="toggleEvents">Visible Enseignants</label>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($role == 'Administrateur' || $role == 'Concepteur'): ?>
                <button class="btn btn-sm btn-outline-primary mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#addEventForm">
                    <i class="fas fa-plus"></i> Ajouter un événement
                </button>
                <div class="collapse mb-3" id="addEventForm">
                    <div class="card card-body bg-light">
                        <form action="planning_action.php" method="POST" class="row g-2">
                            <input type="hidden" name="action" value="add_event">
                            <div class="col-md-3">
                                <input type="text" name="titre" class="form-control form-control-sm" placeholder="Titre (ex: Conseil)" required>
                            </div>
                            <div class="col-md-2">
                                <select name="type" class="form-select form-select-sm">
                                    <option value="Réunion">Réunion</option>
                                    <option value="Examen">Examen</option>
                                    <option value="Activité">Activité</option>
                                    <option value="Autre">Autre</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="date" name="date_debut" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <input type="date" name="date_fin" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="description" class="form-control form-control-sm" placeholder="Description courte">
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <div class="list-group">
                    <?php if (empty($evenements)): ?>
                        <div class="text-center text-muted py-3">Aucun événement à venir.</div>
                    <?php else: ?>
                        <?php foreach ($evenements as $evt): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1 text-primary">
                                        <?php
                                        $icon = 'fa-calendar-day';
                                        if ($evt['type'] == 'Réunion') $icon = 'fa-users';
                                        if ($evt['type'] == 'Examen') $icon = 'fa-file-alt';
                                        if ($evt['type'] == 'Activité') $icon = 'fa-running';
                                        ?>
                                        <i class="fas <?php echo $icon; ?> me-2"></i><?php echo htmlspecialchars($evt['titre']); ?>
                                        <span class="badge bg-secondary ms-2"><?php echo $evt['type']; ?></span>
                                    </h6>
                                    <small class="text-muted">
                                        <i class="far fa-clock"></i>
                                        Du <?php echo date('d/m/Y', strtotime($evt['date_debut'])); ?>
                                        au <?php echo date('d/m/Y', strtotime($evt['date_fin'])); ?>
                                    </small>
                                    <?php if (!empty($evt['description'])): ?>
                                        <p class="mb-0 small text-dark mt-1"><?php echo htmlspecialchars($evt['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($role == 'Administrateur' || $role == 'Concepteur'): ?>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-warning"
                                                onclick="editEvent(<?php echo htmlspecialchars(json_encode($evt)); ?>)"
                                                title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="planning_action.php" method="POST" onsubmit="return confirm('Confirmer la suppression ?');" class="d-inline">
                                            <input type="hidden" name="action" value="delete_event">
                                            <input type="hidden" name="event_id" value="<?php echo $evt['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div> <!-- Fin Tab Events -->

    </div> <!-- Fin Tab Content -->
</div>

<!-- Modal Edition Événement -->
<div class="modal fade" id="editEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Modifier l'événement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="planning_action.php" method="POST" id="editEventForm">
                    <input type="hidden" name="action" value="edit_event">
                    <input type="hidden" name="event_id" id="edit_event_id">

                    <div class="mb-3">
                        <label class="form-label">Titre</label>
                        <input type="text" name="titre" id="edit_titre" class="form-control" required>
                    </div>

</div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Type</label>
                            <select name="type" id="edit_type" class="form-select">
                                <option value="Réunion">Réunion</option>
                                <option value="Examen">Examen</option>
                                <option value="Activité">Activité</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date Début</label>
                            <input type="date" name="date_debut" id="edit_date_debut" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date Fin</label>
                        <input type="date" name="date_fin" id="edit_date_fin" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
<script>
function editEvent(evt) {
    document.getElementById('edit_event_id').value = evt.id;
    document.getElementById('edit_titre').value = evt.titre;
    document.getElementById('edit_type').value = evt.type;
    document.getElementById('edit_date_debut').value = evt.date_debut;
    document.getElementById('edit_date_fin').value = evt.date_fin;
    document.getElementById('edit_description').value = evt.description || '';

    var myModal = new bootstrap.Modal(document.getElementById('editEventModal'));
    myModal.show();
}

document.addEventListener('DOMContentLoaded', function() {
    function clamp(n, min, max) { return Math.min(Math.max(n, min), max); }
    function formatTextToHHMM(val) {
        var v = (val || '').toString().trim().toLowerCase();
        v = v.replace(/h/g, ':').replace(/\s+/g, '');
        if (/^\d{1,2}$/.test(v)) {
            var h = clamp(parseInt(v,10), 0, 23);
            return (h<10?'0':'')+h+':30';
        }
        if (/^\d{3,4}$/.test(v)) {
            var len = v.length;
            var h = clamp(parseInt(v.slice(0, len-2),10), 0, 23);
            var m = clamp(parseInt(v.slice(len-2),10), 0, 59);
            var hs = (h<10?'0':'')+h;
            var ms = (m<10?'0':'')+m;
            return hs+':'+ms;
        }
        var m2 = v.match(/^(\d{1,2})(?::?(\d{1,2}))$/);
        if (m2) {
            var h = clamp(parseInt(m2[1],10), 0, 23);
            var m = clamp(parseInt(m2[2]||'0',10), 0, 59);
            var hs = (h<10?'0':'')+h;
            var ms = (m<10?'0':'')+m;
            return hs+':'+ms;
        }
        return '';
    }
    function applyControl(root) {
        var mode = root.querySelector('.time-mode');
        var text = root.querySelector('.time-text');
        var selWrap = root.querySelector('.time-select');
        var selH = root.querySelector('.time-hour');
        var selM = root.querySelector('.time-minute');
        var hidden = root.querySelector('.time-hidden');
        function updateHidden() {
            if (mode.value === 'text') {
                var f = formatTextToHHMM(text.value);
                hidden.value = f;
            } else {
                hidden.value = selH.value + ':' + selM.value;
            }
        }
        mode.addEventListener('change', function(){
            if (mode.value === 'text') {
                selWrap.classList.add('d-none');
                text.classList.remove('d-none');
                text.focus();
            } else {
                text.classList.add('d-none');
                selWrap.classList.remove('d-none');
                selH.focus();
            }
            updateHidden();
        });
        text.addEventListener('input', function(){
            var f = formatTextToHHMM(text.value);
            if (f) { hidden.value = f; }
        });
        text.addEventListener('blur', function(){
            var f = formatTextToHHMM(text.value);
            if (f) text.value = f;
            updateHidden();
        });
        selH.addEventListener('change', function(){
            selM.focus();
            updateHidden();
        });
        selM.addEventListener('change', updateHidden);
        updateHidden();
    }
    document.querySelectorAll('.time-control').forEach(applyControl);
    var form = document.querySelector('form[action="planning_action.php"]');
    if (form) {
        form.addEventListener('submit', function(e){
            document.querySelectorAll('.time-control').forEach(function(root){
                var mode = root.querySelector('.time-mode');
                var text = root.querySelector('.time-text');
                var hidden = root.querySelector('.time-hidden');
                if (mode.value === 'text') {
                    var f = formatTextToHHMM(text.value);
                    if (!f) e.preventDefault();
                    else hidden.value = f;
                }
            });
        });
    }
});
</script>
</body>
</html>

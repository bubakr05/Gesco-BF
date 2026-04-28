<?php
require 'session_check.php';
require 'config/db.php';

// Récupération de l'année scolaire active
$annee_active = $annee_scolaire_info ?: null;

// Récupération des classes
$classes = [];
if ($annee_active) {
    // Si c'est un enseignant, on ne sélectionne que ses classes
    if ($role == 'Enseignant') {
        $sql_classes = "SELECT * FROM classes WHERE annee_scolaires_id = ? AND enseignant_id = ?";
        $params_classes = [$annee_active['id'], $_SESSION['enseignant_id']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql_classes .= " AND ecole_id = ?";
            $params_classes[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        $sql_classes .= " ORDER BY niveau, section";
        $stmt_classes = $pdo->prepare($sql_classes);
        $stmt_classes->execute($params_classes);
    } else {
        // Sinon (Admin), toutes les classes
        $sql_classes = "SELECT * FROM classes WHERE annee_scolaires_id = ?";
        $params_classes = [$annee_active['id']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql_classes .= " AND ecole_id = ?";
            $params_classes[] = (int)($_SESSION['ecole_id'] ?? 1);
        }
        $sql_classes .= " ORDER BY niveau, section";
        $stmt_classes = $pdo->prepare($sql_classes);
        $stmt_classes->execute($params_classes);
    }
    $classes = $stmt_classes->fetchAll();
}

// Initialisation des variables pour le mode ajout
$edit_mode = false;
$page_title = "Inscrire un nouvel élève";
$action = "add";
$eleve = []; // Tableau vide par défaut

// Si un ID est passé en URL, on passe en mode édition
if (isset($_GET['edit_id'])) {
    $sql_edit = "SELECT * FROM eleves WHERE id = ?";
    $params_edit = [$_GET['edit_id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
        $sql_edit .= " AND ecole_id = ?";
        $params_edit[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $stmt_edit = $pdo->prepare($sql_edit);
    $stmt_edit->execute($params_edit);
    $eleve = $stmt_edit->fetch();

    if ($eleve) {
        $edit_mode = true;
        $page_title = "Modifier la fiche de l'élève";
        $action = "update";
    }
}

$page_title = $edit_mode ? "Modifier la fiche de l'élève" : "Inscrire un nouvel élève";
include 'templates/header.php';
echo '<link rel="stylesheet" href="public/css/eleves.css">';
?>

<div class="container-fluid py-4">
    <div class="ag-page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <div class="ag-breadcrumb">
                <a href="eleves.php"><i class="fas fa-users"></i> Élèves</a>
                <span class="sep"><i class="fas fa-chevron-right"></i></span>
                <span class="current"><?php echo $page_title; ?></span>
            </div>
            <h1 class="mb-0 fw-800 text-primary"><?php echo $page_title; ?></h1>
        </div>
        <div class="header-actions">
            <?php if (!$edit_mode): ?>
            <button class="btn btn-outline-primary rounded-pill fw-bold shadow-sm" type="button" data-bs-toggle="modal" data-bs-target="#bulkModal">
                <i class="fas fa-users-cog me-2"></i>Saisie par Lot
            </button>
            <?php endif; ?>
            <a href="eleves.php" class="btn btn-back-global shadow-sm">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>
    </div>

    <?php // Affichage des messages
    if (!empty($error_info)) echo '<div class="alert alert-warning animate__animated animate__fadeIn">' . $error_info . '</div>';
    if (isset($_GET['success'])) echo '<div class="alert alert-success animate__animated animate__fadeIn">' . htmlspecialchars($_GET['success']) . '</div>';
    if (isset($_GET['error'])) echo '<div class="alert alert-danger animate__animated animate__fadeIn">' . htmlspecialchars($_GET['error']) . '</div>';
    ?>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="bg-white rounded-4 shadow-sm p-4 p-md-5 border">
                
                <form action="eleves_action.php" method="POST" enctype="multipart/form-data" class="needs-validation" id="stepperForm">
                    <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update' : 'add'; ?>">
                    <input type="hidden" name="eleve_id" value="<?php echo $eleve['id'] ?? ''; ?>">
                    <input type="hidden" name="annee_scolaires_id" value="<?php echo $annee_active['id']; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                    <!-- STEPPER NAV -->
                    <div class="ag-stepper mx-auto mb-5" style="max-width: 600px;">
                        <div class="ag-step active" id="nav-step-1" onclick="goToStep(1)">
                            <div class="ag-step-circle">1</div>
                            <div class="ag-step-label">Identité</div>
                        </div>
                        <div class="ag-step" id="nav-step-2" onclick="goToStep(2)">
                            <div class="ag-step-circle">2</div>
                            <div class="ag-step-label">Scolarité</div>
                        </div>
                        <div class="ag-step" id="nav-step-3" onclick="goToStep(3)">
                            <div class="ag-step-circle">3</div>
                            <div class="ag-step-label">Parents</div>
                        </div>
                    </div>

                    <!-- STEP 1: IDENTITÉ -->
                    <div class="step-content animate__animated animate__fadeIn" id="step-1">
                        <div class="ag-section-divider">État Civil & Santé</div>
                        <div class="row g-4 max-w-800 mx-auto">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Nom *</label>
                                <input type="text" class="form-control form-control-lg" name="nom" value="<?php echo htmlspecialchars($eleve['nom'] ?? ''); ?>" required placeholder="Ex: SOMDA">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Prénom(s) *</label>
                                <input type="text" class="form-control form-control-lg" name="prenoms" value="<?php echo htmlspecialchars($eleve['prenoms'] ?? ''); ?>" required placeholder="Ex: Jean">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Sexe *</label>
                                <select class="form-select form-select-lg" name="sexe" required>
                                    <option value="">-- Choisir --</option>
                                    <option value="M" <?php echo ($eleve['sexe'] ?? '') == 'M' ? 'selected' : ''; ?>>Masculin</option>
                                    <option value="F" <?php echo ($eleve['sexe'] ?? '') == 'F' ? 'selected' : ''; ?>>Féminin</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Date de naissance *</label>
                                <input type="date" class="form-control form-control-lg" name="date_naissance" id="date_naissance" value="<?php echo $eleve['date_naissance'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Lieu de naissance</label>
                                <input type="text" class="form-control form-control-lg" name="lieu_naissance" value="<?php echo htmlspecialchars($eleve['lieu_naissance'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted">Adresse / Quartier</label>
                                <input type="text" class="form-control form-control-lg" name="adresse" value="<?php echo htmlspecialchars($eleve['adresse'] ?? ''); ?>" placeholder="Ex: Cité An III, Ouagadougou">
                            </div>
                            <div class="col-12 text-end mt-5">
                                <button type="button" class="btn btn-primary rounded-pill px-5 py-2 fw-bold shadow-sm" onclick="goToStep(2)">
                                    Continuer <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 2: SCOLARITÉ -->
                    <div class="step-content animate__animated animate__fadeIn" id="step-2" style="display: none;">
                        <div class="ag-section-divider">Scolarité</div>
                        <div class="row g-4 max-w-800 mx-auto">
                            <div class="col-12 text-center mb-3">
                                <div class="avatar-upload mx-auto mb-2">
                                    <div class="avatar-preview shadow-sm mx-auto" style="width: 120px; height: 120px; border: 3px solid #eee; border-radius: 15px; overflow: hidden; background: #fafafa;">
                                        <img src="<?php echo !empty($eleve['photo_path']) ? $eleve['photo_path'] : 'public/images/avatar-student.png'; ?>" id="imagePreview" style="width: 100%; height: 100%; object-fit: cover;">
                                    </div>
                                    <div class="mt-3 text-center">
                                        <label for="photo" class="btn btn-sm btn-outline-primary rounded-pill px-4 fw-bold">
                                            <i class="fas fa-camera me-2"></i> Ajouter une photo
                                        </label>
                                        <input type="file" name="photo" id="photo" hidden accept="image/*">
                                        <input type="hidden" name="photo_actuelle" value="<?php echo $eleve['photo_path'] ?? ''; ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Classe Affectée *</label>
                                <select class="form-select form-select-lg" name="classe_id" id="classe_id" required>
                                    <option value="">-- Choisir une classe --</option>
                                    <?php foreach ($classes as $classe): ?>
                                        <option value="<?php echo $classe['id']; ?>" <?php echo ($eleve['classe_id'] ?? '') == $classe['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($classe['niveau'] . ' - ' . $classe['section']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Matricule</label>
                                <div class="input-group input-group-lg shadow-sm rounded-3">
                                    <input type="text" class="form-control fw-bold" name="matricule" id="matricule" value="<?php echo $eleve['matricule'] ?? ''; ?>" required>
                                    <button type="button" class="btn btn-primary" id="generate-matricule-btn" title="Générer automatique">
                                        <i class="fas fa-magic"></i>
                                    </button>
                                </div>
                                <div class="form-text small">Laissez vide ou utilisez la baguette pour générer automatiquement.</div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-bold text-muted">Statut</label>
                                <select class="form-select form-select-lg" name="statut">
                                    <option value="Actif" <?php echo ($eleve['statut'] ?? '') == 'Actif' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="Redoublant" <?php echo ($eleve['statut'] ?? '') == 'Redoublant' ? 'selected' : ''; ?>>Redoublant</option>
                                    <option value="Abandon" <?php echo ($eleve['statut'] ?? '') == 'Abandon' ? 'selected' : ''; ?>>Abandon</option>
                                </select>
                            </div>
                            
                            <div class="col-12 d-flex justify-content-between flex-wrap gap-2 mt-5">
                                <button type="button" class="btn btn-light rounded-pill px-4 py-2 fw-bold shadow-sm border" onclick="goToStep(1)">
                                    <i class="fas fa-arrow-left me-2"></i> Précédent
                                </button>
                                <button type="button" class="btn btn-primary rounded-pill px-5 py-2 fw-bold shadow-sm" onclick="goToStep(3)">
                                    Continuer <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 3: PARENTS -->
                    <div class="step-content animate__animated animate__fadeIn" id="step-3" style="display: none;">
                        <div class="ag-section-divider">Parents / Tuteur</div>
                        <div class="row g-4 max-w-800 mx-auto">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Nom du Tuteur / Parent</label>
                                <input type="text" class="form-control form-control-lg" name="nom_tuteur" value="<?php echo htmlspecialchars($eleve['nom_tuteur'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">Contact Téléphonique</label>
                                <input type="tel" class="form-control form-control-lg" name="contact_tuteur" value="<?php echo htmlspecialchars($eleve['contact_tuteur'] ?? ''); ?>" placeholder="Ex: 70 00 00 00">
                            </div>

                            <div class="col-12 d-flex justify-content-between flex-wrap gap-2 mt-5">
                                <button type="button" class="btn btn-light rounded-pill px-4 py-2 fw-bold shadow-sm border" onclick="goToStep(2)">
                                    <i class="fas fa-arrow-left me-2"></i> Précédent
                                </button>
                                <button type="submit" class="btn btn-success btn-ux rounded-pill px-5 py-2 fw-bold shadow-lg" data-ux="loading">
                                    <i class="fas fa-save me-2"></i><?php echo $edit_mode ? 'Mettre à jour l\'élève' : 'Terminer l\'Inscription'; ?>
                                </button>
                            </div>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<?php if (!$edit_mode): ?>
<!-- Modal Saisie par Lot -->
<div class="modal fade" id="bulkModal" tabindex="-1" aria-labelledby="bulkModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-light-soft border-bottom-0">
                <h5 class="modal-title fw-bold text-primary" id="bulkModalLabel">
                    <i class="fas fa-users-cog me-2"></i>Saisie groupée d'élèves
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row align-items-center mb-4 g-3">
                    <div class="col-md-4">
                        <select class="form-select form-select-lg border-primary shadow-sm" id="bulk_class_select">
                            <option value="">-- Sélectionner la Classe --</option>
                            <?php foreach ($classes as $classe): ?>
                                <option value="<?php echo $classe['id']; ?>">
                                    <?php echo htmlspecialchars($classe['niveau'] . ' - ' . $classe['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8 text-end">
                        <button type="button" class="btn btn-primary rounded-pill shadow-sm px-4 fw-bold" id="add-bulk-student">
                            <i class="fas fa-plus me-2"></i> Ajouter une ligne
                        </button>
                    </div>
                </div>

                <div class="table-responsive mb-4" style="max-height: 400px; overflow-y: auto;">
                    <div id="bulk-students-container">
                        <div class="text-center py-5 text-muted bg-light rounded-4 border border-dashed">
                            <i class="fas fa-list fa-3x mb-3 text-gray-300"></i>
                            <p>Cliquez sur "Ajouter une ligne" pour commencer la saisie de la liste.</p>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center bg-light-soft p-3 rounded-4 border">
                    <div class="d-flex gap-4">
                        <div>Total : <strong id="bulk-count" class="fs-5 text-dark">0</strong></div>
                        <div class="text-primary"><i class="fas fa-male me-1"></i> Garçons : <strong id="bulk-boys">0</strong></div>
                        <div class="text-danger"><i class="fas fa-female me-1"></i> Filles : <strong id="bulk-girls">0</strong></div>
                    </div>
                    <button type="button" class="btn btn-success btn-ux rounded-pill px-5 shadow fw-bold" id="submit-bulk-students" style="display: none;" data-ux="loading">
                        <i class="fas fa-check-double me-2"></i>Inscrire le Lot
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.max-w-800 { max-width: 800px; }
.form-control-lg, .form-select-lg {
    font-size: 0.95rem;
    padding: 0.75rem 1rem;
    border-radius: 0.5rem;
}
.input-group-lg .btn {
    border-radius: 0 0.5rem 0.5rem 0;
}
.input-group-lg .form-control {
    border-radius: 0.5rem 0 0 0.5rem;
}
</style>

<script>
// --- Stepper Logic ---
let currentStep = 1;

function goToStep(step) {
    // Basic validation before moving forward
    if (step > currentStep) {
        const currentContainer = document.getElementById(`step-${currentStep}`);
        const inputs = currentContainer.querySelectorAll('[required]');
        let isValid = true;
        inputs.forEach(input => {
            if (!input.value) {
                input.classList.add('is-invalid');
                isValid = false;
            } else {
                input.classList.remove('is-invalid');
            }
        });
        if (!isValid) {
            if (typeof showToast === "function") {
                showToast("Veuillez remplir tous les champs obligatoires (*)", "warning");
            } else {
                alert("Veuillez remplir tous les champs obligatoires (*)");
            }
            return;
        }
    }

    // Update UI
    document.querySelectorAll('.step-content').forEach(el => el.style.display = 'none');
    document.getElementById(`step-${step}`).style.display = 'block';
    
    // Update Stepper Navigation
    document.querySelectorAll('.ag-step').forEach((el, index) => {
        if (index + 1 < step) {
            el.classList.add('done');
            el.classList.remove('active');
        } else if (index + 1 === step) {
            el.classList.add('active');
            el.classList.remove('done');
        } else {
            el.classList.remove('active', 'done');
        }
    });
    currentStep = step;
}

// --- Photo Preview ---
document.getElementById('photo')?.addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imagePreview').src = e.target.result;
        }
        reader.readAsDataURL(e.target.files[0]);
    }
});

// --- Matricule Generation ---
document.getElementById('generate-matricule-btn')?.addEventListener('click', function() {
    const nom = document.querySelector('input[name="nom"]').value.trim();
    const prenoms = document.querySelector('input[name="prenoms"]').value.trim();
    if (nom || prenoms) {
        const initiales = (prenoms ? prenoms.split(' ').map(p => p.charAt(0)).join('') : '') + (nom ? nom.charAt(0) : '');
        const annee = new Date().getFullYear();
        const numero = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
        document.getElementById('matricule').value = `ELV-${initiales.toUpperCase()}${annee}-${numero}`;
    } else {
        if (typeof showToast === "function") {
            showToast("Veuillez saisir au moins le nom ou le prénom", "info");
        } else {
            alert("Veuillez saisir au moins le nom ou le prénom");
        }
    }
});

// --- Bulk Enrollment Logic ---
let bulkStudentIndex = 0;

document.getElementById('add-bulk-student')?.addEventListener('click', function() {
    const container = document.getElementById('bulk-students-container');
    if (bulkStudentIndex === 0) container.innerHTML = ''; // Remove empty state

    const index = bulkStudentIndex;
    const row = document.createElement('div');
    row.className = 'bulk-student-row bg-white p-3 rounded-4 border mb-2 shadow-sm animate__animated animate__fadeInUp';
    row.innerHTML = `
        <div class="row g-2 align-items-center">
            <div class="col-auto"><span class="badge bg-primary rounded-circle" style="width:28px;height:28px;display:flex;align-items:center;justify-content:center;">${index + 1}</span></div>
            <div class="col-md-4">
                <input type="text" class="form-control fw-bold" name="bulk_students[${index}][nom]" placeholder="NOM" required>
            </div>
            <div class="col-md-4">
                <input type="text" class="form-control" name="bulk_students[${index}][prenoms]" placeholder="Prénoms" required>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="bulk_students[${index}][sexe]" required>
                    <option value="">Sexe</option>
                    <option value="M">M</option>
                    <option value="F">F</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="button" class="btn btn-light border text-danger rounded-circle remove-bulk-student" title="Supprimer">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        </div>
    `;
    container.appendChild(row);
    row.querySelector('.remove-bulk-student').addEventListener('click', () => {
        row.remove();
        updateBulkStats();
        if(document.querySelectorAll('.bulk-student-row').length === 0) {
            bulkStudentIndex = 0;
            container.innerHTML = `
                <div class="text-center py-5 text-muted bg-light rounded-4 border border-dashed">
                    <i class="fas fa-list fa-3x mb-3 text-gray-300"></i>
                    <p>Cliquez sur "Ajouter une ligne" pour commencer la saisie de la liste.</p>
                </div>
            `;
        }
    });
    row.querySelectorAll('input, select').forEach(el => el.addEventListener('change', updateBulkStats));
    bulkStudentIndex++;
    updateBulkStats();
});

function updateBulkStats() {
    const rows = document.querySelectorAll('.bulk-student-row');
    let m = 0, f = 0;
    rows.forEach(r => {
        const s = r.querySelector('select').value;
        if (s === 'M') m++; if (s === 'F') f++;
    });
    document.getElementById('bulk-count').textContent = rows.length;
    document.getElementById('bulk-boys').textContent = m;
    document.getElementById('bulk-girls').textContent = f;
    document.getElementById('submit-bulk-students').style.display = rows.length > 0 ? 'block' : 'none';
}

document.getElementById('submit-bulk-students')?.addEventListener('click', function() {
    const classId = document.getElementById('bulk_class_select').value;
    if (!classId) {
        if (typeof showToast === "function") showToast("Veuillez sélectionner une classe.", "warning");
        else alert("Veuillez sélectionner une classe.");
        return;
    }
    const rows = document.querySelectorAll('.bulk-student-row');
    const form = document.createElement('form');
    form.method = 'POST'; form.action = 'eleves_action.php';
    form.innerHTML = `<input type="hidden" name="action" value="bulk_add_students"><input type="hidden" name="classe_id" value="${classId}">`;
    rows.forEach((row, i) => {
        const nom = row.querySelector('input[name*="[nom]"]').value;
        const pre = row.querySelector('input[name*="[prenoms]"]').value;
        const sex = row.querySelector('select').value;
        if(nom) form.innerHTML += `<input type="hidden" name="students[${i}][nom]" value="${nom}"><input type="hidden" name="students[${i}][prenoms]" value="${pre}"><input type="hidden" name="students[${i}][sexe]" value="${sex}">`;
    });
    document.body.appendChild(form);
    form.submit();
});
</script>

<?php include 'templates/footer.php'; ?>

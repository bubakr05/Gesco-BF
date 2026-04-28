<?php
require 'session_check.php'; 
require 'config/db.php';

// Sécurité : Seul l'administrateur accède à cette page
if ($role != 'Administrateur') { 
    header('Location: dashboard.php?error=Accès non autorisé'); 
    exit; 
}

// --- LOGIQUE RÉCUPÉRATION DES CLASSES (AJUSTÉE POUR ARCHIVES) ---
// On utilise l'année sélectionnée définie dans session_check.php
$annee_active = $annee_scolaire_info; 

// 2. Récupérer la liste des enseignants (pour le menu déroulant)
$sql_ens = 'SELECT id, nom, prenoms FROM enseignants';
$params_ens = [];
if (function_exists('table_has_column') && table_has_column($pdo, 'enseignants', 'ecole_id')) {
    $sql_ens .= ' WHERE ecole_id = ?';
    $params_ens[] = (int)($_SESSION['ecole_id'] ?? 1);
}
$sql_ens .= ' ORDER BY nom';
$stmt_ens = $pdo->prepare($sql_ens);
$stmt_ens->execute($params_ens);
$enseignants = $stmt_ens->fetchAll();

// 3. Logique d'Édition (Si on a cliqué sur le crayon)
$edit_mode = false;
$classe_a_editer = null;

if (isset($_GET['edit_id']) && $annee_active) {
    $sql_edit = 'SELECT * FROM classes WHERE id = ?';
    $params_edit = [$_GET['edit_id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_edit .= ' AND ecole_id = ?';
        $params_edit[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $stmt_edit = $pdo->prepare($sql_edit);
    $stmt_edit->execute($params_edit);
    $classe_a_editer = $stmt_edit->fetch();
    if ($classe_a_editer) {
        $edit_mode = true;
    }
}

// 4. Récupérer la liste des classes avec le COMPTAGE AUTOMATIQUE des élèves (Via Inscriptions)
$classes = [];
if ($annee_active) {
    $sql = 'SELECT c.*, e.nom, e.prenoms, 
            (SELECT COUNT(*) FROM inscriptions i JOIN eleves el ON i.eleve_id = el.id WHERE i.classe_id = c.id AND el.statut != "Abandonné") as effectif_reel 
            FROM classes c 
            LEFT JOIN enseignants e ON c.enseignant_id = e.id 
            WHERE c.annee_scolaires_id = ? 
            ORDER BY c.niveau, c.section';
    $params_classes = [$annee_active['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql = str_replace('WHERE c.annee_scolaires_id = ? ', 'WHERE c.annee_scolaires_id = ? AND c.ecole_id = ? ', $sql);
        $params_classes[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params_classes);
    $classes = $stmt->fetchAll();
}
$page_title = "Gestion des Classes";
include 'templates/header.php';
echo '<link rel="stylesheet" href="public/css/classes.css">';
?>

<div class="container mt-5">
    
    <?php if (!$annee_active): ?>
        <div class="alert alert-danger text-center">
            <strong>Attention :</strong> Aucune année scolaire n'est active. 
            Veuillez en activer une dans le menu "Configuration > Années Scolaires".
        </div>
    <?php else: ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Gestion des Classes <small class="text-muted">(<?php echo htmlspecialchars($annee_active['libelle']); ?>)</small></h2>
    </div>
    
    <?php 
    if (isset($_GET['success'])) echo '<div class="alert alert-success alert-dismissible fade show">' . htmlspecialchars($_GET['success']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    if (isset($_GET['error'])) echo '<div class="alert alert-danger alert-dismissible fade show">' . htmlspecialchars($_GET['error']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    ?>

    <div class="card mb-4 shadow-sm border-<?php echo $edit_mode ? 'warning' : 'primary'; ?>">
        <div class="card-header <?php echo $edit_mode ? 'bg-warning text-dark' : 'bg-primary text-white'; ?>">
            <h5 class="mb-0"><?php echo $edit_mode ? 'Modifier la classe' : 'Gestion des Classes'; ?></h5>
        </div>
        <div class="card-body">
            <!-- Onglets pour les différentes méthodes de création -->
            <ul class="nav nav-tabs" id="classTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo !$edit_mode ? 'active' : ''; ?>" id="quick-add-class-tab" data-bs-toggle="tab" data-bs-target="#quick-add-class" type="button" role="tab">
                        <i class="fas fa-plus"></i> Ajout Rapide
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $edit_mode ? 'active' : ''; ?>" id="manual-add-class-tab" data-bs-toggle="tab" data-bs-target="#manual-add-class" type="button" role="tab">
                        <i class="fas fa-edit"></i> <?php echo $edit_mode ? 'Modifier' : 'Ajout Manuel'; ?>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="bulk-add-class-tab" data-bs-toggle="tab" data-bs-target="#bulk-add-class" type="button" role="tab">
                        <i class="fas fa-layer-group"></i> Ajout en Lot
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="auto-create-tab" data-bs-toggle="tab" data-bs-target="#auto-create" type="button" role="tab">
                        <i class="fas fa-magic"></i> Création Auto
                    </button>
                </li>
            </ul>

            <div class="tab-content mt-3" id="classTabsContent">
                <!-- Onglet Ajout Rapide -->
                <div class="tab-pane fade <?php echo !$edit_mode ? 'show active' : ''; ?>" id="quick-add-class" role="tabpanel">
                    <form action="classes_action.php" method="POST" id="quick-add-class-form">
                        <input type="hidden" name="action" value="quick_add_class">
                        <input type="hidden" name="annee_scolaires_id" value="<?php echo $annee_active['id']; ?>">

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> <strong>Saisie simplifiée :</strong> Créez rapidement une classe avec génération automatique de la section.
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="quick_niveau" class="form-label">Niveau *</label>
                                    <select name="niveau" class="form-select" id="quick_niveau" required>
                                        <?php foreach(['CP1','CP2','CE1','CE2','CM1','CM2'] as $n): ?>
                                            <option value="<?php echo $n; ?>"><?php echo $n; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="quick_section_type" class="form-label">Type de section</label>
                                    <select class="form-select" id="quick_section_type">
                                        <option value="auto">Générer automatiquement</option>
                                        <option value="letter">Lettres (A, B, C...)</option>
                                        <option value="number">Chiffres (1, 2, 3...)</option>
                                        <option value="none">Sans section</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="quick_effectif_max" class="form-label">Capacité</label>
                                    <input type="number" class="form-control" name="effectif_max" id="quick_effectif_max" value="50" min="1" max="100">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="quick_enseignant_id" class="form-label">Enseignant Titulaire (optionnel)</label>
                            <select name="enseignant_id" class="form-select" id="quick_enseignant_id">
                                <option value="">-- Aucun --</option>
                                <?php foreach($enseignants as $e): ?>
                                    <option value="<?php echo $e['id']; ?>"><?php echo htmlspecialchars($e['nom'].' '.$e['prenoms']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="quick-preview" class="mb-3" style="display: none;">
                            <div class="alert alert-light">
                                <strong>Aperçu de la classe à créer :</strong>
                                <span id="quick-preview-text"></span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-plus"></i> Créer la classe rapidement
                        </button>
                    </form>
                </div>

                <!-- Onglet Ajout Manuel -->
                <div class="tab-pane fade <?php echo $edit_mode ? 'show active' : ''; ?>" id="manual-add-class" role="tabpanel">
                    <form action="classes_action.php" method="POST" class="row g-3 align-items-end">
                        <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update' : 'add'; ?>">
                        <input type="hidden" name="annee_scolaires_id" value="<?php echo $annee_active['id']; ?>">

                        <?php if($edit_mode): ?>
                            <input type="hidden" name="classe_id" value="<?php echo $classe_a_editer['id']; ?>">
                        <?php endif; ?>

                        <div class="col-lg-3 col-md-4 col-12">
                            <label class="form-label">Niveau</label>
                            <select name="niveau" class="form-select" <?php echo $edit_mode ? 'disabled' : ''; ?> required>
                                <?php foreach(['CP1','CP2','CE1','CE2','CM1','CM2'] as $n): ?>
                                    <option value="<?php echo $n; ?>" <?php echo ($edit_mode && $classe_a_editer['niveau'] == $n) ? 'selected' : ''; ?>>
                                        <?php echo $n; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if($edit_mode): ?>
                                <input type="hidden" name="niveau" value="<?php echo $classe_a_editer['niveau']; ?>">
                            <?php endif; ?>
                        </div>

                        <div class="col-lg-3 col-md-4 col-12">
                            <label class="form-label">Section</label>
                            <div class="input-group">
                                <input type="text" name="section" class="form-control"
                                       placeholder="Ex: A, B ou vide"
                                       value="<?php echo $edit_mode ? htmlspecialchars($classe_a_editer['section']) : ''; ?>">
                                <button class="btn btn-outline-secondary" type="button" id="generate-section" title="Générer automatiquement">
                                    <i class="fas fa-magic"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-4 col-12">
                            <label class="form-label">Enseignant Titulaire</label>
                            <select name="enseignant_id" class="form-select">
                                <option value="">-- Aucun --</option>
                                <?php foreach($enseignants as $e): ?>
                                    <option value="<?php echo $e['id']; ?>" <?php echo ($edit_mode && $classe_a_editer['enseignant_id'] == $e['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($e['nom'].' '.$e['prenoms']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-lg-2 col-md-6 col-6">
                            <label class="form-label">Capacité</label>
                            <input type="number" name="effectif_max" class="form-control" value="<?php echo $edit_mode ? $classe_a_editer['effectif_max'] : '50'; ?>" min="1" max="100">
                        </div>

                        <div class="col-lg-2 col-md-6 col-6">
                            <?php if($edit_mode): ?>
                                <div class="d-flex gap-1">
                                    <button type="submit" class="btn btn-warning w-100">Mettre à jour</button>
                                    <a href="classes.php" class="btn btn-secondary">Annuler</a>
                                </div>
                            <?php else: ?>
                                <button type="submit" class="btn btn-primary w-100">Ajouter</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Onglet Ajout en Lot -->
                <div class="tab-pane fade" id="bulk-add-class" role="tabpanel">
                    <div class="alert alert-info">
                        <i class="fas fa-layer-group"></i> <strong>Création en série :</strong> Ajoutez plusieurs classes simultanément avec génération automatique des sections.
                    </div>

                    <form action="classes_action.php" method="POST" id="bulk-add-class-form">
                        <input type="hidden" name="action" value="bulk_add_classes">
                        <input type="hidden" name="annee_scolaires_id" value="<?php echo $annee_active['id']; ?>">

                        <!-- Configuration générale -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-cogs"></i> Configuration des classes</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <label class="form-label">Niveaux à créer</label>
                                        <div class="mb-2">
                                            <?php foreach(['CP1','CP2','CE1','CE2','CM1','CM2'] as $n): ?>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox" name="bulk_niveaux[]" value="<?php echo $n; ?>" id="bulk_<?php echo $n; ?>" checked>
                                                    <label class="form-check-label" for="bulk_<?php echo $n; ?>"><?php echo $n; ?></label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Nombre de sections par niveau</label>
                                        <select class="form-select" name="sections_count" id="sections_count">
                                            <option value="1">1 section (sans lettre)</option>
                                            <option value="2">2 sections (A, B)</option>
                                            <option value="3" selected>3 sections (A, B, C)</option>
                                            <option value="4">4 sections (A, B, C, D)</option>
                                            <option value="5">5 sections (A, B, C, D, E)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Capacité par défaut</label>
                                        <input type="number" class="form-control" name="bulk_effectif_max" value="50" min="1" max="100">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Aperçu des classes à créer -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0"><i class="fas fa-eye"></i> Aperçu des classes à créer</h6>
                                <button type="button" class="btn btn-info btn-sm" id="refresh-preview">
                                    <i class="fas fa-sync"></i> Actualiser
                                </button>
                            </div>
                            <div class="card-body">
                                <div id="bulk-preview" class="row">
                                    <!-- Les classes seront affichées ici dynamiquement -->
                                </div>

                                <div class="mt-3 text-center">
                                    <strong>Total : <span id="total-classes-preview">0</span> classes à créer</strong>
                                </div>

                                <div class="mt-3">
                                    <button type="submit" class="btn btn-success w-100" id="bulk-submit-classes">
                                        <i class="fas fa-layer-group"></i> Créer toutes les classes
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Onglet Création Automatique -->
                <div class="tab-pane fade" id="auto-create" role="tabpanel">
                    <div class="alert alert-warning">
                        <i class="fas fa-magic"></i> <strong>Création automatique :</strong> Génère automatiquement toutes les classes standard pour l'année scolaire.
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-school"></i> Configuration automatique</h6>
                                </div>
                                <div class="card-body">
                                    <form action="classes_action.php" method="POST" id="auto-create-form">
                                        <input type="hidden" name="action" value="auto_create_classes">
                                        <input type="hidden" name="annee_scolaires_id" value="<?php echo $annee_active['id']; ?>">

                                        <div class="mb-3">
                                            <label class="form-label">Modèle de création</label>
                                            <select class="form-select" name="template" id="auto_template">
                                                <option value="standard">Standard (3 classes par niveau : A, B, C)</option>
                                                <option value="minimal">Minimal (1 classe par niveau)</option>
                                                <option value="extended">Étendu (4 classes par niveau : A, B, C, D)</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Capacité des classes</label>
                                            <input type="number" class="form-control" name="auto_effectif_max" value="50" min="20" max="100">
                                        </div>

                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="overwrite_existing" id="overwrite_existing">
                                                <label class="form-check-label" for="overwrite_existing">
                                                    Écraser les classes existantes (⚠️ Attention : données perdues)
                                                </label>
                                            </div>
                                        </div>

                                        <button type="submit" class="btn btn-primary w-100" id="auto-create-submit">
                                            <i class="fas fa-magic"></i> Créer automatiquement toutes les classes
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-info-circle"></i> Informations</h6>
                                </div>
                                <div class="card-body">
                                    <h5>Modèles disponibles :</h5>
                                    <ul class="small">
                                        <li><strong>Standard :</strong> CP1-A,B,C / CP2-A,B,C / etc.</li>
                                        <li><strong>Minimal :</strong> CP1 / CP2 / CE1 / etc.</li>
                                        <li><strong>Étendu :</strong> + classe D par niveau</li>
                                    </ul>

                                    <div class="alert alert-info small">
                                        <strong>Conseil :</strong> Commencez par le modèle Standard, puis ajustez selon vos besoins.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Classe</th>
                    <th>Maître(sse)</th>
                    <th style="width: 20%;">Effectif (Réel / Max)</th>
                    <th style="width: 180px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($classes)): ?>
                    <tr><td colspan="4" class="text-center text-muted p-4">Aucune classe créée pour cette année.</td></tr>
                <?php endif; ?>

                <?php foreach ($classes as $c): 
                    // Affichage propre : "CP1" ou "CP1 - A"
                    $nom_classe = htmlspecialchars($c['niveau']);
                    if (!empty($c['section'])) {
                        $nom_classe .= ' - ' . htmlspecialchars($c['section']);
                    }

                    // Calcul pourcentage barre
                    $pct = ($c['effectif_max'] > 0) ? ($c['effectif_reel']/$c['effectif_max'])*100 : 0;
                    $color_bar = ($pct >= 100) ? 'bg-danger' : 'bg-success';
                ?>
                <tr>
                    <td><strong><?php echo $nom_classe; ?></strong></td>
                    <td>
                        <?php echo $c['nom'] ? htmlspecialchars($c['prenoms'].' '.$c['nom']) : '<span class="badge bg-secondary">Non assigné</span>'; ?>
                    </td>
                    <td>
                        <div class="d-flex justify-content-between mb-1">
                            <span><strong><?php echo $c['effectif_reel']; ?></strong> inscrits</span>
                            <span class="text-muted small">/ <?php echo $c['effectif_max']; ?></span>
                        </div>
                        <div class="progress" style="height:6px;">
                            <div class="progress-bar <?php echo $color_bar; ?>" style="width:<?php echo $pct; ?>%"></div>
                        </div>
                    </td>
                    <td>
                        <div class="btn-group" role="group">
                            <a href="classe_details.php?id=<?php echo $c['id']; ?>" class="btn btn-info btn-sm text-white" title="Voir le tableau de bord">
                                👁️ Voir
                            </a>

                            <a href="classes.php?edit_id=<?php echo $c['id']; ?>" class="btn btn-warning btn-sm" title="Modifier">
                                ✏️
                            </a>
                            
                            <form action="classes_action.php" method="POST" onsubmit="return confirm('Voulez-vous vraiment supprimer cette classe ?\nCela supprimera aussi l\'historique des élèves liés (notes, etc.) !');" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="classe_id" value="<?php echo $c['id']; ?>">
                                <button class="btn btn-danger btn-sm" style="border-top-left-radius: 0; border-bottom-left-radius: 0;" title="Supprimer">
                                    🗑️
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php endif; ?>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
<script>
// Gestion des onglets de classes
document.getElementById('classTabs')?.addEventListener('shown.bs.tab', function (e) {
    const targetTab = e.target.id;

    // Actions spécifiques selon l'onglet affiché
    if (targetTab === 'bulk-add-class-tab') {
        generateBulkPreview();
    }
});

// Génération automatique pour l'ajout rapide
document.getElementById('quick_niveau')?.addEventListener('change', updateQuickPreview);
document.getElementById('quick_section_type')?.addEventListener('change', updateQuickPreview);

function updateQuickPreview() {
    const niveau = document.getElementById('quick_niveau').value;
    const sectionType = document.getElementById('quick_section_type').value;

    if (niveau) {
        let section = '';
        let className = niveau;

        switch(sectionType) {
            case 'auto':
                // Trouver la prochaine section disponible
                section = findNextAvailableSection(niveau);
                break;
            case 'letter':
                section = 'A';
                break;
            case 'number':
                section = '1';
                break;
            case 'none':
                section = '';
                break;
        }

        if (section) {
            className += ' - ' + section;
        }

        document.getElementById('quick-preview-text').textContent = className;
        document.getElementById('quick-preview').style.display = 'block';
    } else {
        document.getElementById('quick-preview').style.display = 'none';
    }
}

function findNextAvailableSection(niveau) {
    // Simulation - en production, cela ferait un appel AJAX
    const existingClasses = ['A', 'B', 'C']; // À récupérer via AJAX
    const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    for (let i = 0; i < letters.length; i++) {
        if (!existingClasses.includes(letters[i])) {
            return letters[i];
        }
    }

    return 'A'; // Fallback
}

// Génération de section automatique
document.getElementById('generate-section')?.addEventListener('click', function() {
    const niveau = document.querySelector('select[name="niveau"]').value;
    if (niveau) {
        const section = findNextAvailableSection(niveau);
        document.querySelector('input[name="section"]').value = section;
    }
});

// Gestion de l'ajout en lot
document.getElementById('sections_count')?.addEventListener('change', generateBulkPreview);
document.querySelectorAll('input[name="bulk_niveaux[]"]').forEach(checkbox => {
    checkbox.addEventListener('change', generateBulkPreview);
});

document.getElementById('refresh-preview')?.addEventListener('click', generateBulkPreview);

function generateBulkPreview() {
    const niveaux = Array.from(document.querySelectorAll('input[name="bulk_niveaux[]"]:checked')).map(cb => cb.value);
    const sectionsCount = parseInt(document.getElementById('sections_count').value);
    const effectifMax = document.querySelector('input[name="bulk_effectif_max"]').value;

    const previewContainer = document.getElementById('bulk-preview');
    let totalClasses = 0;

    previewContainer.innerHTML = '';

    niveaux.forEach(niveau => {
        const niveauCard = document.createElement('div');
        niveauCard.className = 'col-md-6 col-lg-4 mb-3';

        let sections = [];
        if (sectionsCount === 1) {
            sections = [''];
        } else {
            const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            for (let i = 0; i < sectionsCount; i++) {
                sections.push(letters[i]);
            }
        }

        let classesList = '';
        sections.forEach(section => {
            const className = section ? `${niveau} - ${section}` : niveau;
            classesList += `<div class="badge bg-light text-dark me-1 mb-1">${className} (${effectifMax} places)</div>`;
            totalClasses++;
        });

        niveauCard.innerHTML = `
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="mb-0">${niveau}</h6>
                </div>
                <div class="card-body">
                    ${classesList}
                </div>
            </div>
        `;

        previewContainer.appendChild(niveauCard);
    });

    document.getElementById('total-classes-preview').textContent = totalClasses;
}

// Validation du formulaire d'ajout rapide
document.getElementById('quick-add-class-form')?.addEventListener('submit', function(e) {
    const niveau = document.getElementById('quick_niveau').value;
    if (!niveau) {
        e.preventDefault();
        alert('Veuillez sélectionner un niveau.');
        return;
    }

    // Générer automatiquement la section si pas encore fait
    const sectionInput = document.querySelector('input[name="section"]');
    if (!sectionInput || !sectionInput.value) {
        updateQuickPreview();
    }
});

// Validation de l'ajout en lot
document.getElementById('bulk-add-class-form')?.addEventListener('submit', function(e) {
    const niveaux = Array.from(document.querySelectorAll('input[name="bulk_niveaux[]"]:checked'));
    if (niveaux.length === 0) {
        e.preventDefault();
        alert('Veuillez sélectionner au moins un niveau.');
        return;
    }

    const totalClasses = parseInt(document.getElementById('total-classes-preview').textContent);
    if (!confirm(`Confirmer la création de ${totalClasses} classes ?`)) {
        e.preventDefault();
    }
});

// Validation de la création automatique
document.getElementById('auto-create-form')?.addEventListener('submit', function(e) {
    const template = document.getElementById('auto_template').value;
    const overwrite = document.getElementById('overwrite_existing').checked;

    let message = '';
    switch(template) {
        case 'standard':
            message = '18 classes (3 par niveau × 6 niveaux)';
            break;
        case 'minimal':
            message = '6 classes (1 par niveau × 6 niveaux)';
            break;
        case 'extended':
            message = '24 classes (4 par niveau × 6 niveaux)';
            break;
    }

    if (overwrite) {
        message += '\n\n⚠️ ATTENTION : Les classes existantes seront supprimées !';
    }

    if (!confirm(`Confirmer la création automatique de ${message} ?`)) {
        e.preventDefault();
    }
});

// Initialisation au chargement
document.addEventListener('DOMContentLoaded', function() {
    // Générer l'aperçu initial pour l'ajout en lot
    if (document.getElementById('bulk-add-class-tab')?.classList.contains('active')) {
        generateBulkPreview();
    }

    // Initialiser l'aperçu rapide
    updateQuickPreview();
});

// Raccourcis clavier
document.addEventListener('keydown', function(e) {
    const activeTab = document.querySelector('#classTabs .nav-link.active');

    if (activeTab) {
        // Ctrl + Entrée : Soumettre le formulaire actif
        if (e.ctrlKey && e.key === 'Enter') {
            e.preventDefault();
            const activePane = document.querySelector('.tab-pane.show.active');
            const form = activePane.querySelector('form');
            if (form) {
                form.dispatchEvent(new Event('submit'));
            }
        }

        // Ctrl + R : Actualiser l'aperçu (pour ajout en lot)
        if (e.ctrlKey && e.key === 'r' && activeTab.id === 'bulk-add-class-tab') {
            e.preventDefault();
            generateBulkPreview();
        }
    }
});
</script>
</body>
</html>

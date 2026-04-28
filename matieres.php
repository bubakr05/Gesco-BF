<?php
require 'session_check.php';
require 'config/db.php';

$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

// Sécurité : Admin ou Enseignant
if ($role != 'Administrateur' && $role != 'Enseignant') {
    header('Location: dashboard.php?error=Accès non autorisé');
    exit;
}

// --- 1. INITIALISATION DES VARIABLES ---
$edit_mode = false;
$matiere_a_editer = null;
$error_info = '';
$mode = $_GET['mode'] ?? 'simple'; // simple, bulk, templates

// --- 2. LOGIQUE D'ÉDITION ---
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $sql_edit = 'SELECT * FROM matieres WHERE id = ?';
    $params_edit = [(int)$edit_id];
    if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
        $sql_edit .= ' AND ecole_id = ?';
        $params_edit[] = $ecole_id;
    }
    $stmt_edit = $pdo->prepare($sql_edit);
    $stmt_edit->execute($params_edit);
    $matiere_a_editer = $stmt_edit->fetch();

    if ($matiere_a_editer) {
        $edit_mode = true;
        $mode = 'simple';
    }
}

// Niveaux scolaires du Burkina
$niveaux_complets = ['CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2'];
$niveaux = [];

// Si Enseignant, on filtre par ses classes de l'année active
if ($role == 'Enseignant') {
    $enseignant_id = $_SESSION['enseignant_id'] ?? 0;
    $sql_niv = "
        SELECT DISTINCT c.niveau
        FROM classes c
        JOIN annees_scolaires a ON c.annee_scolaires_id = a.id
        WHERE c.enseignant_id = ? AND a.active = 1
    ";
    $params_niv = [$enseignant_id];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_niv .= ' AND c.ecole_id = ?';
        $params_niv[] = $ecole_id;
    }
    $stmt_niv = $pdo->prepare($sql_niv);
    $stmt_niv->execute($params_niv);
    $niveaux = $stmt_niv->fetchAll(PDO::FETCH_COLUMN);

    if (empty($niveaux)) {
        header('Location: dashboard.php?error=Aucune classe assignée pour gérer les matières.');
        exit;
    }
} else {
    $niveaux = $niveaux_complets;
}

// --- 3. MODÈLES PRÉDÉFINIS PAR NIVEAU ---
// Modèles par défaut (utilisés si aucun modèle personnalisé n'existe)
$modeles_defaut = [
    'CP1' => [
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Récitation', 'sur_combien' => 10],
        ['libelle' => 'Copie', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Langage', 'sur_combien' => 10],
        ['libelle' => 'Écriture', 'sur_combien' => 10],
        ['libelle' => 'Calcul', 'sur_combien' => 10],
        ['libelle' => 'Exercice Sensoriel', 'sur_combien' => 10],
    ],
    'CP2' => [
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Récitation', 'sur_combien' => 10],
        ['libelle' => 'Copie', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Langage', 'sur_combien' => 10],
        ['libelle' => 'Écriture', 'sur_combien' => 10],
        ['libelle' => 'Calcul', 'sur_combien' => 10],
        ['libelle' => 'Exercice d’observation', 'sur_combien' => 10],
    ],
    'CE1' => [
        ['libelle' => 'Orthographe', 'sur_combien' => 10],
        ['libelle' => 'Grammaire', 'sur_combien' => 10],
        ['libelle' => 'Conjugaison', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Expression écriture', 'sur_combien' => 10],
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Récitation', 'sur_combien' => 10],
        ['libelle' => 'Opération', 'sur_combien' => 10],
        ['libelle' => 'Problème', 'sur_combien' => 10],
        ['libelle' => 'Sciences', 'sur_combien' => 10],
        ['libelle' => 'Histoire', 'sur_combien' => 10],
        ['libelle' => 'Géographie', 'sur_combien' => 10],
    ],
    'CE2' => [
        ['libelle' => 'Orthographe', 'sur_combien' => 10],
        ['libelle' => 'Grammaire', 'sur_combien' => 10],
        ['libelle' => 'Conjugaison', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Expression écriture', 'sur_combien' => 10],
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Récitation', 'sur_combien' => 10],
        ['libelle' => 'Opération', 'sur_combien' => 10],
        ['libelle' => 'Problème', 'sur_combien' => 10],
        ['libelle' => 'Sciences', 'sur_combien' => 10],
        ['libelle' => 'Histoire', 'sur_combien' => 10],
        ['libelle' => 'Géographie', 'sur_combien' => 10],
    ],
    'CM1' => [
        ['libelle' => 'Rédaction', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Présentation', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Récitation/Chant', 'sur_combien' => 10],
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Épreuve Physique', 'sur_combien' => 10],
        ['libelle' => 'ECM', 'sur_combien' => 10],
        ['libelle' => 'Étude de Texte', 'sur_combien' => 20],
        ['libelle' => 'Opérations', 'sur_combien' => 20],
        ['libelle' => 'Problème', 'sur_combien' => 20],
        ['libelle' => 'Histoire-Géographie', 'sur_combien' => 20],
        ['libelle' => 'Sciences', 'sur_combien' => 20],
    ],
    'CM2' => [
        ['libelle' => 'Rédaction', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Présentation', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Récitation/Chant', 'sur_combien' => 10],
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Épreuve Physique', 'sur_combien' => 10],
        ['libelle' => 'ECM', 'sur_combien' => 10],
        ['libelle' => 'Étude de Texte', 'sur_combien' => 20],
        ['libelle' => 'Opérations', 'sur_combien' => 20],
        ['libelle' => 'Problème', 'sur_combien' => 20],
        ['libelle' => 'Histoire-Géographie', 'sur_combien' => 20],
        ['libelle' => 'Sciences', 'sur_combien' => 20],
    ],
];

// Charger les modèles personnalisés depuis la base de données
$modeles_personnalises = chargerModelesPersonnalises($pdo);

// Fusionner avec les modèles par défaut (les personnalisés écrasent les défauts)
$modeles_matieres = array_merge($modeles_defaut, $modeles_personnalises ?? []);

error_log("Modèles par défaut: " . print_r($modeles_defaut, true));
error_log("Modèles personnalisés: " . print_r($modeles_personnalises, true));
error_log("Modèles finaux: " . print_r($modeles_matieres, true));

// Fonction pour charger les modèles personnalisés
function chargerModelesPersonnalises($pdo) {
    try {
        $stmt = $pdo->query('SELECT niveau, modeles_data FROM matieres_modeles WHERE actif = 1');
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($result)) {
            return null;
        }

        $modeles = [];
        foreach ($result as $row) {
            $modeles[$row['niveau']] = json_decode($row['modeles_data'], true);
        }

        return $modeles;
    } catch (Exception $e) {
        return null;
    }
}

// Fonction pour sauvegarder un modèle personnalisé
function sauvegarderModele($pdo, $niveau, $modeles) {
    try {
        $modeles_json = json_encode($modeles);

        // Vérifier si un modèle existe déjà pour ce niveau
        $stmt_check = $pdo->prepare('SELECT id FROM matieres_modeles WHERE niveau = ?');
        $stmt_check->execute([$niveau]);
        $existing = $stmt_check->fetch();

        if ($existing) {
            // Mettre à jour
            $stmt = $pdo->prepare('UPDATE matieres_modeles SET modeles_data = ?, date_modification = NOW() WHERE niveau = ?');
            $stmt->execute([$modeles_json, $niveau]);
        } else {
            // Créer
            $stmt = $pdo->prepare('INSERT INTO matieres_modeles (niveau, modeles_data, actif, date_creation, date_modification) VALUES (?, ?, 1, NOW(), NOW())');
            $stmt->execute([$niveau, $modeles_json]);
        }

        return true;
    } catch (Exception $e) {
        return false;
    }
}

// --- 4. RÉCUPÉRATION DES MATIÈRES ---
try {
    $matieres_par_niveau = [];
    foreach ($niveaux as $niveau) {
        $sql = 'SELECT * FROM matieres WHERE niveau = ?';
        $params = [$niveau];
        if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $ecole_id;
        }
        $sql .= ' ORDER BY libelle';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $matieres_par_niveau[$niveau] = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error_info = "Erreur BDD : " . $e->getMessage();
}

$page_title = "Gestion des Matières";
include 'templates/header.php';
?>

<div class="container-fluid mt-4">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">📚 Gestion des Matières & Coefficients</h2>
            <p class="text-muted mb-0">Gérez facilement les matières par niveau scolaire</p>
        </div>
        <div class="d-flex gap-2">
            <input type="text" id="searchMatieres" class="form-control" placeholder="🔍 Rechercher une matière..." style="width: 250px;">
                <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    📋 Actions
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="matieres.php?mode=templates">📝 Saisie rapide</a></li>
                    <li><a class="dropdown-item" href="matieres.php?mode=bulk">📊 Saisie en lot</a></li>
                    <li><a class="dropdown-item" href="matieres.php?mode=import">📁 Import CSV</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="matieres.php?mode=models">⚙️ Gérer les modèles</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="check_matieres.php" target="_blank">🔍 Vérifier les données</a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ALERTS -->
    <?php
    if (isset($_GET['success'])) echo '<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i>'.htmlspecialchars($_GET['success']).'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    if (isset($_GET['error'])) echo '<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-2"></i>'.htmlspecialchars($_GET['error']).'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    if ($error_info) echo '<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-database me-2"></i>'.$error_info.'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    ?>

    <!-- NAVIGATION TABS -->
    <ul class="nav nav-tabs mb-4" id="matieresTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $mode == 'simple' ? 'active' : ''; ?>" id="simple-tab" data-bs-toggle="tab" data-bs-target="#simple" type="button" role="tab">
                <i class="fas fa-plus me-2"></i>Saisie Simple
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $mode == 'templates' ? 'active' : ''; ?>" id="templates-tab" data-bs-toggle="tab" data-bs-target="#templates" type="button" role="tab">
                <i class="fas fa-magic me-2"></i>Saisie Rapide
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $mode == 'bulk' ? 'active' : ''; ?>" id="bulk-tab" data-bs-toggle="tab" data-bs-target="#bulk" type="button" role="tab">
                <i class="fas fa-list me-2"></i>Saisie en Lot
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="import-tab" data-bs-toggle="tab" data-bs-target="#import" type="button" role="tab">
                <i class="fas fa-upload me-2"></i>Import CSV
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $mode == 'import_word' ? 'active' : ''; ?>" id="import-word-tab" data-bs-toggle="tab" data-bs-target="#import-word" type="button" role="tab">
                <i class="fas fa-file-word me-2"></i>Import Word
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="models-tab" data-bs-toggle="tab" data-bs-target="#models" type="button" role="tab">
                <i class="fas fa-cog me-2"></i>Modèles
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="list-tab" data-bs-toggle="tab" data-bs-target="#list" type="button" role="tab">
                <i class="fas fa-table me-2"></i>Liste des Matières
            </button>
        </li>
    </ul>

    <!-- TAB CONTENT -->
    <div class="tab-content" id="matieresTabContent">

        <!-- SAISIE SIMPLE -->
        <div class="tab-pane fade <?php echo $mode == 'simple' ? 'show active' : ''; ?>" id="simple" role="tabpanel">
            <div class="row">
                <div class="col-lg-4">
                    <div class="card shadow-sm border-<?php echo $edit_mode ? 'warning' : 'primary'; ?>">
                        <div class="card-header <?php echo $edit_mode ? 'bg-warning text-dark' : 'bg-primary text-white'; ?>">
                            <h5 class="mb-0">
                                <i class="fas fa-<?php echo $edit_mode ? 'edit' : 'plus'; ?> me-2"></i>
                                <?php echo $edit_mode ? 'Modifier la matière' : 'Ajouter une matière'; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form action="matieres_action.php" method="POST" enctype="multipart/form-data" id="matiereForm">
                                <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update' : 'add'; ?>">
                                <?php if ($edit_mode): ?>
                                    <input type="hidden" name="matiere_id" value="<?php echo $matiere_a_editer['id']; ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fas fa-tag me-1"></i>Libellé *
                                    </label>
                                    <input type="text" class="form-control" name="libelle" id="libelleInput"
                                           placeholder="Ex: Mathématiques, Français..."
                                           value="<?php echo $edit_mode ? htmlspecialchars($matiere_a_editer['libelle']) : ''; ?>" required>
                                    <div class="form-text">Nom complet de la matière</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fas fa-calculator me-1"></i>Base de notation
                                    </label>
                                    <select name="sur_combien" class="form-select" id="surCombienSelect">
                                        <option value="10" <?php echo ($edit_mode && $matiere_a_editer['sur_combien'] == 10) ? 'selected' : ''; ?>>Sur 10 points (Activités pratiques, etc.)</option>
                                        <option value="20" <?php echo ($edit_mode && $matiere_a_editer['sur_combien'] == 20) ? 'selected' : ''; ?>>Sur 20 points (Matières principales)</option>
                                    </select>
                                </div>

                                <input type="hidden" name="coefficient" value="1">

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fas fa-graduation-cap me-1"></i>Niveau scolaire *
                                    </label>
                                    <select class="form-select" name="niveau" id="niveauSelect" required>
                                        <option value="">Sélectionner un niveau...</option>
                                        <?php foreach ($niveaux as $niveau): ?>
                                            <option value="<?php echo $niveau; ?>"
                                                <?php echo ($edit_mode && $matiere_a_editer['niveau'] == $niveau) ? 'selected' : ''; ?>>
                                                <?php echo $niveau; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fas fa-file-word me-1 text-primary"></i>Fichier Word associé
                                    </label>
                                    <input type="file" name="support_doc" class="form-control" accept=".doc,.docx">
                                    <div class="form-text">
                                        Vous pouvez joindre un support de cours au format Word (.doc ou .docx).
                                    </div>
                                    <?php if ($edit_mode && !empty($matiere_a_editer['support_doc_path'])): ?>
                                        <div class="mt-2 small">
                                            <i class="fas fa-link me-1 text-secondary"></i>
                                            Fichier actuel :
                                            <a href="<?php echo htmlspecialchars($matiere_a_editer['support_doc_path']); ?>" target="_blank">
                                                Télécharger / ouvrir
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-<?php echo $edit_mode ? 'warning' : 'primary'; ?>" id="submitBtn">
                                        <i class="fas fa-<?php echo $edit_mode ? 'save' : 'plus'; ?> me-2"></i>
                                        <?php echo $edit_mode ? 'Mettre à jour' : 'Ajouter la matière'; ?>
                                    </button>
                                    <?php if ($edit_mode): ?>
                                        <a href="matieres.php" class="btn btn-secondary">
                                            <i class="fas fa-times me-2"></i>Annuler
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <!-- QUICK STATS -->
                    <div class="row mb-4">
                        <?php foreach ($niveaux as $niveau): ?>
                            <div class="col-md-4 col-sm-6 mb-3">
                                <div class="card h-100 border-primary">
                                    <div class="card-body text-center">
                                        <h5 class="card-title"><?php echo $niveau; ?></h5>
                                        <h3 class="text-primary"><?php echo count($matieres_par_niveau[$niveau] ?? []); ?></h3>
                                        <p class="card-text small text-muted">matières définies</p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODÈLES PRÉDÉFINIS -->
        <div class="tab-pane fade <?php echo $mode == 'templates' ? 'show active' : ''; ?>" id="templates" role="tabpanel">
            <div class="alert alert-info">
                <i class="fas fa-lightbulb me-2"></i>
                <strong>Astuce :</strong> Utilisez les modèles prédéfinis pour créer rapidement toutes les matières d'un niveau scolaire.
                Ces modèles sont basés sur le programme officiel du Burkina Faso.
            </div>

            <div class="row">
                <?php foreach ($niveaux as $niveau): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-graduation-cap me-2"></i><?php echo $niveau; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted small mb-3">
                                    <?php echo count($modeles_matieres[$niveau] ?? []); ?> matières incluses :
                                </p>
                                <ul class="list-unstyled small mb-3">
                                    <?php foreach (($modeles_matieres[$niveau] ?? []) as $matiere): ?>
                                        <li>
                                            <i class="fas fa-check text-success me-1"></i>
                                            <?php echo htmlspecialchars($matiere['libelle']); ?>
                                            <small class="text-muted">(/<?php echo $matiere['sur_combien']; ?>)</small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="d-grid">
                                    <button class="btn btn-primary btn-sm" onclick="chargerModele('<?php echo $niveau; ?>')">
                                        <i class="fas fa-magic me-1"></i>Charger ce modèle
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- PRÉVISUALISATION -->
            <div id="previewSection" class="mt-4" style="display: none;">
                <div class="card">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0">
                            <i class="fas fa-eye me-2"></i>Aperçu des matières à créer
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="previewContent"></div>
                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-success" onclick="appliquerModele()">
                                <i class="fas fa-check me-2"></i>Confirmer et créer
                            </button>
                            <button class="btn btn-secondary" onclick="annulerModele()">
                                <i class="fas fa-times me-2"></i>Annuler
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SAISIE EN LOT -->
        <div class="tab-pane fade <?php echo $mode == 'bulk' ? 'show active' : ''; ?>" id="bulk" role="tabpanel">
            <div class="alert alert-info">
                <i class="fas fa-list me-2"></i>
                <strong>Saisie en lot :</strong> Créez plusieurs matières simultanément en remplissant le tableau ci-dessous.
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Saisie en lot des matières</h5>
                        <button class="btn btn-outline-primary btn-sm" onclick="ajouterLigne()">
                            <i class="fas fa-plus me-1"></i>Ajouter une ligne
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <form action="matieres_action.php" method="POST" id="bulkForm">
                        <input type="hidden" name="action" value="bulk_add">

                        <div class="table-responsive">
                            <table class="table table-bordered" id="bulkTable">
                                <thead class="table-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="40%">Libellé *</th>
                                        <th width="20%">Base (/10 ou /20)</th>
                                        <th width="20%">Niveau *</th>
                                        <th width="15%">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="bulkTableBody">
                                    <tr class="bulk-row">
                                        <td class="text-center">1</td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm" name="matieres[0][libelle]"
                                                   placeholder="Ex: Mathématiques" required>
                                        </td>
                                        <td>
                                            <select class="form-select form-select-sm" name="matieres[0][sur_combien]">
                                                <option value="20">/20</option>
                                                <option value="10">/10</option>
                                            </select>
                                        </td>
                                        <td>
                                            <select class="form-select form-select-sm" name="matieres[0][niveau]" required>
                                                <option value="">Choisir...</option>
                                                <?php foreach ($niveaux as $niveau): ?>
                                                    <option value="<?php echo $niveau; ?>"><?php echo $niveau; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-danger" onclick="supprimerLigne(this)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Lignes vides seront ignorées automatiquement
                                </small>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-secondary" onclick="dupliquerDerniereLigne()">
                                    <i class="fas fa-copy me-1"></i>Dupliquer dernière ligne
                                </button>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-2"></i>Créer toutes les matières
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- IMPORT CSV -->
        <div class="tab-pane fade <?php echo $mode == 'import' ? 'show active' : ''; ?>" id="import" role="tabpanel">
            <div class="alert alert-info">
                <i class="fas fa-file-csv me-2"></i>
                <strong>Import CSV :</strong> Importez plusieurs matières à la fois depuis un fichier Excel ou CSV.
                Idéal pour migrer des données depuis un autre système.
            </div>

            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-upload me-2"></i>Importer un fichier CSV
                            </h5>
                        </div>
                        <div class="card-body">
                            <form action="matieres_action.php" method="POST" enctype="multipart/form-data" id="importForm">
                                <input type="hidden" name="action" value="import_csv">

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fas fa-file-excel me-1"></i>Fichier CSV *
                                    </label>
                                    <input type="file" class="form-control" name="csv_file" accept=".csv,.xlsx,.xls" required>
                                    <div class="form-text">
                                        Formats acceptés : CSV, Excel (.xlsx, .xls)
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fas fa-cog me-1"></i>Options d'import
                                    </label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="skip_duplicates" id="skipDuplicates" checked>
                                        <label class="form-check-label" for="skipDuplicates">
                                            Ignorer les matières déjà existantes (recommandé)
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="update_existing" id="updateExisting">
                                        <label class="form-check-label" for="updateExisting">
                                            Mettre à jour les matières existantes avec les nouvelles valeurs
                                        </label>
                                    </div>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-success" id="importBtn">
                                        <i class="fas fa-upload me-2"></i>Importer les matières
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-question-circle me-2"></i>Format du fichier
                            </h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small mb-3">
                                Votre fichier doit contenir les colonnes suivantes :
                            </p>

                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Colonne</th>
                                            <th>Description</th>
                                            <th>Obligatoire</th>
                                            <th>Exemple</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><code>libelle</code></td>
                                            <td>Nom de la matière</td>
                                            <td><span class="badge bg-danger">Oui</span></td>
                                            <td>Mathématiques</td>
                                        </tr>
                                        <tr>
                                            <td><code>niveau</code></td>
                                            <td>Niveau scolaire</td>
                                            <td><span class="badge bg-danger">Oui</span></td>
                                            <td>CM1</td>
                                        </tr>
                                        <tr>
                                            <td><code>sur_combien</code></td>
                                            <td>Base de notation</td>
                                            <td><span class="badge bg-warning text-dark">Non</span></td>
                                            <td>20</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="alert alert-light border mt-3">
                                <strong>💡 Conseil :</strong> Les valeurs de <code>niveau</code> doivent correspondre exactement :
                                CP1, CP2, CE1, CE2, CM1, CM2
                            </div>

                            <div class="mt-3">
                                <a href="#" class="btn btn-outline-primary btn-sm" onclick="telechargerModele()">
                                    <i class="fas fa-download me-1"></i>Télécharger un modèle CSV
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Zone d'aperçu des données importées -->
            <div id="importPreview" class="mt-4" style="display: none;">
                <div class="card border-warning">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0">
                            <i class="fas fa-eye me-2"></i>Aperçu des données à importer
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="previewTableContainer"></div>
                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-success" onclick="confirmerImport()">
                                <i class="fas fa-check me-2"></i>Confirmer l'import
                            </button>
                            <button class="btn btn-secondary" onclick="annulerImport()">
                                <i class="fas fa-times me-2"></i>Annuler
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- IMPORT WORD -->
        <div class="tab-pane fade <?php echo $mode == 'import_word' ? 'show active' : ''; ?>" id="import-word" role="tabpanel">
            <div class="alert alert-info">
                <i class="fas fa-file-word me-2"></i>
                <strong>Import Word :</strong> Importez plusieurs matières à la fois depuis un fichier Word (.docx).
                Idéal pour copier une liste de matières depuis un document existant.
            </div>

            <div class="row">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-file-word me-2"></i>Importer depuis Word
                            </h5>
                        </div>
                        <div class="card-body">
                            <form id="importWordForm" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fas fa-file-word me-1 text-primary"></i>Fichier Word *
                                    </label>
                                    <input type="file" class="form-control" name="word_file" id="wordFile" accept=".docx" required>
                                    <div class="form-text">
                                        Format accepté : Document Word (.docx)
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fas fa-graduation-cap me-1"></i>Niveau cible *
                                    </label>
                                    <select class="form-select" name="niveau" id="wordNiveau" required>
                                        <option value="">Sélectionner le niveau...</option>
                                        <?php foreach ($niveaux as $niveau): ?>
                                            <option value="<?php echo $niveau; ?>"><?php echo $niveau; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">
                                        Toutes les matières seront importées pour ce niveau
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="fas fa-cog me-1"></i>Options d'import
                                    </label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="skip_duplicates_word" id="skipDuplicatesWord" checked>
                                        <label class="form-check-label" for="skipDuplicatesWord">
                                            Ignorer les matières déjà existantes (recommandé)
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="base_notation" id="base20" value="20" checked>
                                        <label class="form-check-label" for="base20">
                                            Base de notation par défaut : <strong>/20</strong>
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="base_notation" id="base10" value="10">
                                        <label class="form-check-label" for="base10">
                                            Base de notation par défaut : <strong>/10</strong>
                                        </label>
                                    </div>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="button" class="btn btn-primary" onclick="previewWordImport()">
                                        <i class="fas fa-eye me-2"></i>Prévisualiser
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-question-circle me-2"></i>Format du fichier Word
                            </h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small mb-3">
                                Votre fichier Word doit contenir les matières, une par ligne :
                            </p>

                            <div class="bg-light p-3 rounded border mb-3">
                                <pre class="mb-0" style="font-size: 0.85rem;">Mathématiques
Français
Histoire-Géographie
Sciences de la Vie et de la Terre
Éducation Physique
Arts Plastiques</pre>
                            </div>

                            <div class="alert alert-light border">
                                <strong>💡 Format optionnel avec base de notation :</strong>
                                <pre class="mb-0 mt-2" style="font-size: 0.85rem;">Mathématiques;20
Français;20
Éducation Physique;10
Arts Plastiques;10</pre>
                            </div>

                            <div class="alert alert-warning small mb-0">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                <strong>Important :</strong> Les lignes vides et les puces sont automatiquement ignorées.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Zone d'aperçu des données importées depuis Word -->
            <div id="wordImportPreview" class="mt-4" style="display: none;">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-check-circle me-2"></i>Aperçu des matières à importer
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="wordPreviewContent"></div>
                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-success" onclick="confirmerWordImport()">
                                <i class="fas fa-check me-2"></i>Confirmer l'import
                            </button>
                            <button class="btn btn-secondary" onclick="annulerWordImport()">
                                <i class="fas fa-times me-2"></i>Annuler
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- GESTION DES MODÈLES -->
        <div class="tab-pane fade <?php echo $mode == 'models' ? 'show active' : ''; ?>" id="models" role="tabpanel">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Gestion des Modèles :</strong> Personnalisez les modèles de matières prédéfinis pour chaque niveau scolaire.
                Ces modèles seront utilisés dans la "Saisie Rapide".
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="list-group" id="niveauxList">
                        <?php foreach ($niveaux_complets as $niveau): ?>
                            <button class="list-group-item list-group-item-action niveau-item"
                                    data-niveau="<?php echo $niveau; ?>"
                                    onclick="chargerModeleEdition('<?php echo $niveau; ?>')">
                                <i class="fas fa-graduation-cap me-2"></i>
                                <?php echo $niveau; ?>
                                <span class="badge bg-primary ms-2" id="count-<?php echo $niveau; ?>">
                                    <?php echo count($modeles_matieres[$niveau] ?? []); ?>
                                </span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="col-md-9">
                    <div id="modeleEditor" class="card" style="display: none;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-edit me-2"></i>
                                Éditeur du modèle <span id="currentNiveauBadge" class="badge bg-primary"></span>
                            </h5>
                            <div>
                                <button class="btn btn-outline-secondary btn-sm" onclick="restaurerDefaut()">
                                    <i class="fas fa-undo me-1"></i>Restaurer défaut
                                </button>
                                <button class="btn btn-success btn-sm" onclick="sauvegarderModele()">
                                    <i class="fas fa-save me-2"></i>Sauvegarder
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="matieresList" class="mb-3">
                                <!-- Les matières seront chargées ici dynamiquement -->
                            </div>

                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-primary btn-sm" onclick="ajouterMatiere()">
                                    <i class="fas fa-plus me-1"></i>Ajouter une matière
                                </button>
                                <button class="btn btn-outline-secondary btn-sm" onclick="trierAlphabetiquement()">
                                    <i class="fas fa-sort-alpha-down me-1"></i>Trier A-Z
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="modeleHelp" class="text-center text-muted py-5">
                        <i class="fas fa-mouse-pointer fa-3x mb-3"></i>
                        <h5>Sélectionnez un niveau</h5>
                        <p>Cliquez sur un niveau à gauche pour modifier son modèle de matières.</p>
                    </div>
                </div>
            </div>

            <!-- Modale pour ajouter/modifier une matière -->
            <div class="modal fade" id="matiereModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-plus me-2"></i>
                                <span id="modalTitle">Ajouter une matière</span>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form id="matiereFormModal">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Libellé *</label>
                                    <input type="text" class="form-control" id="modalLibelle" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Base de notation</label>
                                    <select class="form-select" id="modalSurCombien">
                                        <option value="20">Sur 20 points (matières principales)</option>
                                        <option value="10">Sur 10 points (activités pratiques)</option>
                                    </select>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="button" class="btn btn-primary" onclick="sauvegarderMatiereModal()">Sauvegarder</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- LISTE DES MATIÈRES -->
        <div class="tab-pane fade show active" id="list" role="tabpanel">
            <div class="card">
                <div class="card-header bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-table me-2"></i>Liste des matières par niveau
                        </h5>
                        <div class="d-flex gap-2">
                            <select id="filterNiveau" class="form-select form-select-sm" style="width: auto;">
                                <option value="">Tous les niveaux</option>
                                <?php foreach ($niveaux as $niveau): ?>
                                    <option value="<?php echo $niveau; ?>"><?php echo $niveau; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="accordion" id="accMatieres">
                        <?php foreach ($matieres_par_niveau as $niveau => $matieres): ?>
                            <div class="accordion-item niveau-group" data-niveau="<?php echo $niveau; ?>">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed niveau-header" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $niveau; ?>">
                                        <div class="d-flex justify-content-between align-items-center w-100 me-3">
                                            <span>
                                                <i class="fas fa-graduation-cap me-2"></i>
                                                <strong><?php echo $niveau; ?></strong>
                                                <span class="badge bg-primary ms-2"><?php echo count($matieres); ?> matières</span>
                                            </span>
                                            <span class="text-muted small">
                                                <?php
                                                $total_sur_20 = count(array_filter($matieres, fn($m) => $m['sur_combien'] == 20));
                                                $total_sur_10 = count(array_filter($matieres, fn($m) => $m['sur_combien'] == 10));
                                                echo $total_sur_20 > 0 ? "$total_sur_20 /20" : "";
                                                echo $total_sur_20 > 0 && $total_sur_10 > 0 ? " + " : "";
                                                echo $total_sur_10 > 0 ? "$total_sur_10 /10" : "";
                                                ?>
                                            </span>
                                        </div>
                                    </button>
                                </h2>
                                <div id="collapse<?php echo $niveau; ?>" class="accordion-collapse collapse" data-bs-parent="#accMatieres">
                                    <div class="accordion-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-hover mb-0 matieres-table">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th class="border-0">Matière</th>
                                                        <th class="border-0" width="120">Base</th>
                                                        <th class="border-0" width="150">Dernière modif.</th>
                                                        <th class="border-0 text-end" width="120">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($matieres)): ?>
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted py-4">
                                                                <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                                                Aucune matière définie pour ce niveau.
                                                                <a href="matieres.php?mode=simple" class="d-block mt-2">Ajouter la première matière</a>
                                                            </td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php foreach ($matieres as $matiere): ?>
                                                            <tr class="matiere-row" data-libelle="<?php echo htmlspecialchars(strtolower($matiere['libelle'])); ?>">
                                                                <td>
                                                                    <div class="d-flex align-items-center">
                                                                        <div class="avatar-circle bg-primary text-white me-3 small">
                                                                            <?php echo strtoupper(substr($matiere['libelle'], 0, 1)); ?>
                                                                        </div>
                                                                        <div>
                                                                            <strong><?php echo htmlspecialchars($matiere['libelle']); ?></strong>
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-<?php echo $matiere['sur_combien'] == 20 ? 'success' : 'info'; ?>">
                                                                        / <?php echo $matiere['sur_combien']; ?>
                                                                    </span>
                                                                </td>
                                                                <td>
                                                                    <small class="text-muted">-</small>
                                                                </td>
                                                                <td class="text-end">
                                                                    <div class="btn-group" role="group">
                                                                        <a href="matieres.php?edit_id=<?php echo $matiere['id']; ?>" class="btn btn-sm btn-outline-primary" title="Modifier">
                                                                            <i class="fas fa-edit"></i>
                                                                        </a>
                                                                        <button class="btn btn-sm btn-outline-danger" title="Supprimer"
                                                                                onclick="supprimerMatiere(<?php echo $matiere['id']; ?>, '<?php echo htmlspecialchars(addslashes($matiere['libelle'])); ?>')">
                                                                            <i class="fas fa-trash"></i>
                                                                        </button>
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
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- JavaScript pour fonctionnalités avancées -->
<script>
// Variables globales
let rowCounter = 1;
let selectedModele = null;

// Recherche en temps réel
document.getElementById('searchMatieres').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('.matiere-row');

    rows.forEach(row => {
        const libelle = row.dataset.libelle;
        const isVisible = libelle.includes(searchTerm);
        row.style.display = isVisible ? '' : 'none';
    });

    // Masquer les niveaux sans matières visibles
    document.querySelectorAll('.niveau-group').forEach(group => {
        const niveau = group.dataset.niveau;
        const visibleRows = group.querySelectorAll('.matiere-row[style=""], .matiere-row:not([style*="none"])');
        const header = group.querySelector('.niveau-header');

        if (visibleRows.length === 0 && searchTerm) {
            group.style.display = 'none';
        } else {
            group.style.display = '';
        }
    });
});

// Filtrage par niveau
document.getElementById('filterNiveau').addEventListener('change', function() {
    const selectedNiveau = this.value;
    const groups = document.querySelectorAll('.niveau-group');

    groups.forEach(group => {
        if (!selectedNiveau || group.dataset.niveau === selectedNiveau) {
            group.style.display = '';
        } else {
            group.style.display = 'none';
        }
    });
});

// Fonctions pour les modèles prédéfinis
function chargerModele(niveau) {
    const modeles = <?php echo json_encode($modeles_matieres); ?>;
    const modele = modeles[niveau];

    if (!modele) {
        alert('Aucun modèle disponible pour ce niveau.');
        return;
    }

    selectedModele = { niveau, matieres: modele };

    // Afficher la prévisualisation
    let html = `<div class="alert alert-warning mb-3">
        <strong>Attention :</strong> Cette action va créer ${modele.length} nouvelles matières pour le niveau ${niveau}.
        Les matières déjà existantes ne seront pas modifiées.
    </div>`;

    html += '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Matière</th><th>Base</th></tr></thead><tbody>';

    modele.forEach(matiere => {
        html += `<tr>
            <td>${matiere.libelle}</td>
            <td><span class="badge bg-info">/${matiere.sur_combien}</span></td>
        </tr>`;
    });

    html += '</tbody></table></div>';

    document.getElementById('previewContent').innerHTML = html;
    document.getElementById('previewSection').style.display = 'block';

    // Scroll vers la prévisualisation
    document.getElementById('previewSection').scrollIntoView({ behavior: 'smooth' });
}

function appliquerModele() {
    if (!selectedModele) return;

    const formData = new FormData();
    formData.append('action', 'apply_template');
    formData.append('niveau', selectedModele.niveau);
    formData.append('matieres', JSON.stringify(selectedModele.matieres));

    fetch('matieres_action.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result && result.success) {
            const message = result.message || 'Modèle appliqué avec succès';
            window.location.href = 'matieres.php?success=' + encodeURIComponent(message);
        } else {
            const msg = (result && result.message) ? result.message : 'Erreur inconnue.';
            alert('Erreur lors de l\'application du modèle: ' + msg);
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Erreur technique lors de l\'application du modèle.');
    });
}

function annulerModele() {
    selectedModele = null;
    document.getElementById('previewSection').style.display = 'none';
    document.getElementById('previewContent').innerHTML = '';
}

// Fonctions pour la saisie en lot
function ajouterLigne() {
    rowCounter++;
    const tbody = document.getElementById('bulkTableBody');
    const newRow = document.createElement('tr');
    newRow.className = 'bulk-row';
    newRow.innerHTML = `
        <td class="text-center">${rowCounter}</td>
        <td>
            <input type="text" class="form-control form-control-sm" name="matieres[${rowCounter-1}][libelle]"
                   placeholder="Ex: Mathématiques" required>
        </td>
        <td>
            <select class="form-select form-select-sm" name="matieres[${rowCounter-1}][sur_combien]">
                <option value="20">/20</option>
                <option value="10">/10</option>
            </select>
        </td>
        <td>
            <select class="form-select form-select-sm" name="matieres[${rowCounter-1}][niveau]" required>
                <option value="">Choisir...</option>
                <?php foreach ($niveaux as $niveau): ?>
                    <option value="<?php echo $niveau; ?>"><?php echo $niveau; ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-danger" onclick="supprimerLigne(this)">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(newRow);
}

function supprimerLigne(button) {
    const row = button.closest('tr');
    row.remove();
    rowCounter--;

    // Renuméroter les lignes restantes
    document.querySelectorAll('.bulk-row').forEach((row, index) => {
        row.cells[0].textContent = index + 1;
        // Mettre à jour les names des inputs
        const inputs = row.querySelectorAll('input, select');
        inputs.forEach(input => {
            if (input.name) {
                input.name = input.name.replace(/\[\d+\]/, `[${index}]`);
            }
        });
    });
}

function dupliquerDerniereLigne() {
    const lastRow = document.querySelector('.bulk-row:last-child');
    if (!lastRow) return;

    ajouterLigne();

    const newRow = document.querySelector('.bulk-row:last-child');
    const lastInputs = lastRow.querySelectorAll('input, select');
    const newInputs = newRow.querySelectorAll('input, select');

    lastInputs.forEach((input, index) => {
        if (newInputs[index]) {
            newInputs[index].value = input.value;
        }
    });
}

// Validation du formulaire simple
document.getElementById('matiereForm').addEventListener('submit', function(e) {
    const libelle = document.getElementById('libelleInput').value.trim();
    const niveau = document.getElementById('niveauSelect').value;

    if (!libelle) {
        e.preventDefault();
        alert('Le libellé de la matière est obligatoire.');
        return;
    }

    if (!niveau) {
        e.preventDefault();
        alert('Le niveau scolaire est obligatoire.');
        return;
    }

    // Désactiver le bouton pour éviter les doubles soumissions
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Traitement...';
});

// Validation du formulaire en lot
document.getElementById('bulkForm').addEventListener('submit', function(e) {
    const rows = document.querySelectorAll('.bulk-row');
    let hasValidData = false;

    rows.forEach(row => {
        const libelle = row.querySelector('input[name*="[libelle]"]').value.trim();
        const niveau = row.querySelector('select[name*="[niveau]"]').value;

        if (libelle && niveau) {
            hasValidData = true;
        }
    });

    if (!hasValidData) {
        e.preventDefault();
        alert('Au moins une matière complète (libellé + niveau) est requise.');
        return;
    }

    // Confirmer la création
    if (!confirm(`Confirmer la création de ${rows.length} matière(s) ?`)) {
        e.preventDefault();
        return;
    }
});

// Fonction de suppression avec confirmation
function supprimerMatiere(id, nom) {
    if (confirm(`Êtes-vous sûr de vouloir supprimer la matière "${nom}" ?\n\nCette action est irréversible.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'matieres_action.php';

        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';

        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'matiere_id';
        idInput.value = id;

        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
}

// Initialisation au chargement
document.addEventListener('DOMContentLoaded', function() {
    // Activer l'onglet approprié selon l'URL
    const urlParams = new URLSearchParams(window.location.search);
    const mode = urlParams.get('mode');

    if (mode) {
        const tab = document.querySelector(`#${mode}-tab`);
        if (tab) {
            tab.click();
        }
    }

    // Focus sur le champ de recherche si on est sur l'onglet liste
    if (!mode || mode === 'list') {
        document.getElementById('searchMatieres').focus();
    }
});

// Fonction pour télécharger un modèle CSV
function telechargerModele() {
    const csvContent = `libelle,niveau,sur_combien
Mathématiques,CP1,20
Français,CP1,20
Récitation,CP1,10
Mathématiques,CP2,20
Français,CP2,20
Histoire-Géographie,CP2,20`;

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', 'modele_matieres.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Variables pour l'import CSV
let importData = null;

// Gestion de l'import CSV (aperçu avant confirmation)
document.getElementById('importForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const fileInput = document.querySelector('input[name="csv_file"]');

    if (!fileInput.files[0]) {
        alert('Veuillez sélectionner un fichier.');
        return;
    }

    const file = fileInput.files[0];
    const reader = new FileReader();

    reader.onload = function(e) {
        const csvText = e.target.result;

        // Parser le CSV
        const lines = csvText.split('\n').filter(line => line.trim());
        const headers = lines[0].split(',').map(h => h.trim().toLowerCase());

        // Vérifier les colonnes requises
        if (!headers.includes('libelle') || !headers.includes('niveau')) {
            alert('Le fichier doit contenir au minimum les colonnes "libelle" et "niveau".');
            return;
        }

        // Parser les données
        const data = [];
        for (let i = 1; i < lines.length; i++) {
            const values = lines[i].split(',').map(v => v.trim());
            if (values.length >= headers.length) {
                const row = {};
                headers.forEach((header, index) => {
                    row[header] = values[index] || '';
                });
                if (row.libelle && row.niveau) {
                    data.push(row);
                }
            }
        }

        if (data.length === 0) {
            alert('Aucune donnée valide trouvée dans le fichier.');
            return;
        }

        // Stocker les données pour l'import
        importData = data;

        // Afficher l'aperçu
        afficherApercuImport(data);
    };

    reader.readAsText(file, 'UTF-8');
});

// Afficher l'aperçu des données d'import
function afficherApercuImport(data) {
    let html = `<div class="alert alert-info mb-3">
        <strong>${data.length} matière(s)</strong> trouvée(s) dans le fichier.
    </div>`;

    html += '<div class="table-responsive"><table class="table table-sm table-bordered"><thead class="table-light"><tr>';
    html += '<th>#</th><th>Libellé</th><th>Niveau</th><th>Base</th><th>Statut</th>';
    html += '</tr></thead><tbody>';

    data.forEach((row, index) => {
        const statut = verifierMatiereImport(row);
        const statutBadge = statut.exists ?
            '<span class="badge bg-warning">Existe déjà</span>' :
            '<span class="badge bg-success">À créer</span>';

        html += `<tr>
            <td>${index + 1}</td>
            <td>${row.libelle}</td>
            <td>${row.niveau}</td>
            <td>/${row.sur_combien || 20}</td>
            <td>${statutBadge}</td>
        </tr>`;
    });

    html += '</tbody></table></div>';

    document.getElementById('previewTableContainer').innerHTML = html;
    document.getElementById('importPreview').style.display = 'block';
    document.getElementById('importPreview').scrollIntoView({ behavior: 'smooth' });
}

// Vérifier si une matière existe déjà (simulation côté client)
function verifierMatiereImport(matiere) {
    // Cette fonction simule la vérification - la vraie vérification se fera côté serveur
    return { exists: false }; // Pour l'instant, on suppose qu'elles n'existent pas
}

// Confirmer l'import
function confirmerImport() {
    if (!importData) return;

    const formData = new FormData();
    formData.append('action', 'confirm_import_csv');
    formData.append('data', JSON.stringify(importData));
    formData.append('skip_duplicates', document.getElementById('skipDuplicates').checked ? '1' : '0');
    formData.append('update_existing', document.getElementById('updateExisting').checked ? '1' : '0');

    fetch('matieres_action.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erreur HTTP: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert('Erreur lors de l\'import: ' + (data.message || 'Erreur inconnue'));
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Erreur technique lors de l\'import.');
    });
}

// Annuler l'import
function annulerImport() {
    importData = null;
    document.getElementById('importPreview').style.display = 'none';
    document.getElementById('previewTableContainer').innerHTML = '';
}

// Variables pour l'édition des modèles
let currentNiveau = null;
let currentModeles = null;
let editingIndex = -1;

// Charger un modèle pour l'édition
function chargerModeleEdition(niveau) {
    currentNiveau = niveau;
    currentModeles = JSON.parse(JSON.stringify(modelesMatieres[niveau] || [])); // Copie profonde

    console.log('Chargement du modèle pour niveau:', niveau);
    console.log('Modèles disponibles:', modelesMatieres);
    console.log('Modèle chargé:', currentModeles);

    // Mettre à jour l'interface
    document.getElementById('currentNiveauBadge').textContent = niveau;
    document.getElementById('modeleEditor').style.display = 'block';
    document.getElementById('modeleHelp').style.display = 'none';

    // Activer l'onglet du niveau
    document.querySelectorAll('.niveau-item').forEach(item => {
        item.classList.remove('active');
    });
    document.querySelector(`[data-niveau="${niveau}"]`).classList.add('active');

    afficherMatieresEdition();
}

// Afficher les matières dans l'éditeur
function afficherMatieresEdition() {
    const container = document.getElementById('matieresList');
    let html = '';

    if (currentModeles.length === 0) {
        html = '<div class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x mb-2"></i><br>Aucune matière dans ce modèle</div>';
    } else {
        html = '<div class="row">';
        currentModeles.forEach((matiere, index) => {
            html += `
                <div class="col-md-6 mb-3">
                    <div class="card h-100 border">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div class="flex-grow-1">
                                <strong>${matiere.libelle}</strong>
                                <br><small class="text-muted">/${matiere.sur_combien} points</small>
                            </div>
                            <div class="btn-group" role="group">
                                <button class="btn btn-sm btn-outline-primary" onclick="modifierMatiere(${index})" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="supprimerMatiereModele(${index})" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';
    }

    container.innerHTML = html;
    mettreAJourCompteur();
}

// Mettre à jour le compteur de matières
function mettreAJourCompteur() {
    const count = currentModeles ? currentModeles.length : 0;
    const badge = document.getElementById(`count-${currentNiveau}`);
    if (badge) {
        badge.textContent = count;
    }
}

// Ajouter une matière
function ajouterMatiere() {
    editingIndex = -1;
    document.getElementById('modalTitle').textContent = 'Ajouter une matière';
    document.getElementById('modalLibelle').value = '';
    document.getElementById('modalSurCombien').value = '20';

    const modal = new bootstrap.Modal(document.getElementById('matiereModal'));
    modal.show();
}

// Modifier une matière
function modifierMatiere(index) {
    editingIndex = index;
    const matiere = currentModeles[index];

    document.getElementById('modalTitle').textContent = 'Modifier une matière';
    document.getElementById('modalLibelle').value = matiere.libelle;
    document.getElementById('modalSurCombien').value = matiere.sur_combien;

    const modal = new bootstrap.Modal(document.getElementById('matiereModal'));
    modal.show();
}

// Sauvegarder la matière depuis la modale
function sauvegarderMatiereModal() {
    const libelle = document.getElementById('modalLibelle').value.trim();
    const surCombien = parseInt(document.getElementById('modalSurCombien').value);

    if (!libelle) {
        alert('Le libellé est obligatoire.');
        return;
    }

    const matiere = { libelle, sur_combien: surCombien };

    if (editingIndex === -1) {
        // Ajouter
        currentModeles.push(matiere);
    } else {
        // Modifier
        currentModeles[editingIndex] = matiere;
    }

    afficherMatieresEdition();

    // Fermer la modale
    const modal = bootstrap.Modal.getInstance(document.getElementById('matiereModal'));
    modal.hide();
}

// Supprimer une matière du modèle
function supprimerMatiereModele(index) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette matière du modèle ?')) {
        currentModeles.splice(index, 1);
        afficherMatieresEdition();
    }
}

// Trier les matières alphabétiquement
function trierAlphabetiquement() {
    currentModeles.sort((a, b) => a.libelle.localeCompare(b.libelle));
    afficherMatieresEdition();
}

// Restaurer le modèle par défaut
function restaurerDefaut() {
    if (confirm('Êtes-vous sûr de vouloir restaurer le modèle par défaut ? Toutes vos modifications seront perdues.')) {
        const modelesDefaut = <?php echo json_encode($modeles_defaut); ?>;
        currentModeles = JSON.parse(JSON.stringify(modelesDefaut[currentNiveau] || []));
        afficherMatieresEdition();

        console.log('Modèle restauré:', currentModeles);
        alert('Modèle restauré. Cliquez sur "Sauvegarder" pour appliquer les changements.');
    }
}

// Sauvegarder le modèle
function sauvegarderModele() {
    if (!currentNiveau || !currentModeles) {
        alert('Aucun modèle chargé.');
        return;
    }

    // Validation des données
    if (!Array.isArray(currentModeles)) {
        alert('Erreur: Les données du modèle ne sont pas valides.');
        return;
    }

    // Vérifier que chaque matière a les champs requis
    for (let i = 0; i < currentModeles.length; i++) {
        const matiere = currentModeles[i];
        if (!matiere.libelle || typeof matiere.libelle !== 'string' || matiere.libelle.trim() === '') {
            alert(`Erreur: La matière ${i + 1} n'a pas de libellé valide.`);
            return;
        }
        if (!matiere.sur_combien || ![10, 20].includes(parseInt(matiere.sur_combien))) {
            alert(`Erreur: La matière "${matiere.libelle}" n'a pas une base de notation valide (/10 ou /20).`);
            return;
        }
    }

    console.log('Sauvegarde du modèle pour le niveau:', currentNiveau);
    console.log('Données à sauvegarder:', currentModeles);
    console.log('Nombre de matières:', currentModeles.length);

    // Envoyer au serveur
    const formData = new FormData();
    formData.append('action', 'save_modele');
    formData.append('niveau', currentNiveau);
    formData.append('modeles', JSON.stringify(currentModeles));

    fetch('matieres_action.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        console.log('Statut HTTP:', response.status);
        console.log('Headers:', response.headers);

        if (!response.ok) {
            // Essayer de lire la réponse comme texte pour diagnostiquer
            return response.text().then(text => {
                console.log('Réponse erreur (texte):', text.substring(0, 200));
                throw new Error('Erreur HTTP: ' + response.status + ' - ' + text.substring(0, 100));
            });
        }

        const contentType = response.headers.get('content-type');
        console.log('Content-Type:', contentType);

        if (contentType && contentType.includes('application/json')) {
            return response.json();
        } else {
            // Si ce n'est pas du JSON, lire comme texte et traiter
            return response.text().then(text => {
                console.log('Réponse texte:', text.substring(0, 200));
                try {
                    // Essayer de parser comme JSON quand même
                    return JSON.parse(text);
                } catch (e) {
                    // Si ce n'est pas du JSON, c'est une erreur
                    throw new Error('Réponse non-JSON du serveur: ' + text.substring(0, 100));
                }
            });
        }
    })
    .then(data => {
        console.log('Réponse du serveur:', data);
        if (data.success) {
            // Mettre à jour les modèles globaux
            modelesMatieres[currentNiveau] = JSON.parse(JSON.stringify(currentModeles));
            alert('Modèle sauvegardé avec succès !');
            // Recharger la page pour voir les changements
            window.location.reload();
        } else {
            alert('Erreur lors de la sauvegarde : ' + (data.message || 'Erreur inconnue'));
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Erreur technique lors de la sauvegarde: ' + error.message);
    });
}

// Variables globales pour les modèles
const modelesMatieres = <?php echo json_encode($modeles_matieres); ?>;

console.log('Modèles chargés côté JavaScript:', modelesMatieres);

// Fonction de test pour déboguer (appelable depuis la console)
window.testSauvegarde = function() {
    console.log('=== TEST DE SAUVEGARDE ===');
    console.log('currentNiveau:', currentNiveau);
    console.log('currentModeles:', currentModeles);
    console.log('modelesMatieres:', modelesMatieres);

    if (currentNiveau && currentModeles) {
        sauvegarderModele();
    } else {
        console.log('Erreur: Aucun modèle chargé');
    }
};

// Styles CSS additionnels
const style = document.createElement('style');

// ===========================================
// IMPORT WORD FUNCTIONS
// ===========================================

let wordImportData = [];

// Prévisualiser l'import Word
function previewWordImport() {
    const fileInput = document.getElementById('wordFile');
    const niveauSelect = document.getElementById('wordNiveau');
    
    if (!fileInput.files || fileInput.files.length === 0) {
        alert('Veuillez sélectionner un fichier Word (.docx)');
        return;
    }
    
    if (!niveauSelect.value) {
        alert('Veuillez sélectionner un niveau cible');
        return;
    }
    
    const file = fileInput.files[0];
    const niveau = niveauSelect.value;
    const baseNotation = document.querySelector('input[name="base_notation"]:checked').value;
    
    if (!file.name.toLowerCase().endsWith('.docx')) {
        alert('Seuls les fichiers .docx sont acceptés');
        return;
    }
    
    // Créer FormData pour l'envoi
    const formData = new FormData();
    formData.append('action', 'preview_word');
    formData.append('word_file', file);
    formData.append('niveau', niveau);
    formData.append('base_notation', baseNotation);
    
    // Afficher le loader
    document.getElementById('wordPreviewContent').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Chargement...</span>
            </div>
            <p class="mt-2">Analyse du fichier Word en cours...</p>
        </div>
    `;
    document.getElementById('wordImportPreview').style.display = 'block';
    
    // Envoyer au serveur
    fetch('matieres_action.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            wordImportData = data.matieres || [];
            afficherWordPreview(data.matieres, niveau, data.stats);
        } else {
            document.getElementById('wordPreviewContent').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    ${data.message || 'Erreur lors de l\'analyse du fichier'}
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        document.getElementById('wordPreviewContent').innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Erreur technique lors de l'analyse du fichier: ${error.message}
            </div>
        `;
    });
}

// Afficher l'aperçu des matières Word
function afficherWordPreview(matieres, niveau, stats) {
    if (!matieres || matieres.length === 0) {
        document.getElementById('wordPreviewContent').innerHTML = `
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-circle me-2"></i>
                Aucune matière trouvée dans le fichier Word. Vérifiez le format du fichier.
            </div>
        `;
        return;
    }
    
    let html = `
        <div class="mb-3">
            <div class="d-flex gap-3 flex-wrap">
                <span class="badge bg-primary fs-6">
                    <i class="fas fa-graduation-cap me-1"></i>Niveau: ${niveau}
                </span>
                <span class="badge bg-success fs-6">
                    <i class="fas fa-list me-1"></i>${matieres.length} matière(s) détectée(s)
                </span>
                ${stats && stats.existantes > 0 ? `
                    <span class="badge bg-warning text-dark fs-6">
                        <i class="fas fa-exclamation-triangle me-1"></i>${stats.existantes} déjà existante(s)
                    </span>
                ` : ''}
            </div>
        </div>
        <div class="table-responsive import-preview-table">
            <table class="table table-sm table-striped table-bordered mb-0">
                <thead class="table-light sticky-top">
                    <tr>
                        <th width="5%">#</th>
                        <th>Libellé de la matière</th>
                        <th width="15%">Base</th>
                        <th width="15%">Statut</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    matieres.forEach((m, index) => {
        const statusClass = m.exists ? 'table-warning' : '';
        const statusBadge = m.exists 
            ? '<span class="badge bg-warning text-dark"><i class="fas fa-exclamation-triangle me-1"></i>Existe déjà</span>'
            : '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Nouvelle</span>';
        
        html += `
            <tr class="${statusClass}">
                <td class="text-center">${index + 1}</td>
                <td>${escapeHtml(m.libelle)}</td>
                <td class="text-center">/${m.sur_combien}</td>
                <td>${statusBadge}</td>
            </tr>
        `;
    });
    
    html += `
                </tbody>
            </table>
        </div>
    `;
    
    document.getElementById('wordPreviewContent').innerHTML = html;
}

// Confirmer l'import Word
function confirmerWordImport() {
    if (!wordImportData || wordImportData.length === 0) {
        alert('Aucune donnée à importer.');
        return;
    }
    
    const niveau = document.getElementById('wordNiveau').value;
    const skipDuplicates = document.getElementById('skipDuplicatesWord').checked;
    
    // Filtrer les matières selon l'option de doublons
    const matieresToImport = skipDuplicates 
        ? wordImportData.filter(m => !m.exists) 
        : wordImportData;
    
    if (matieresToImport.length === 0) {
        alert('Toutes les matières existent déjà. Aucune nouvelle matière à importer.');
        return;
    }
    
    if (!confirm(`Êtes-vous sûr de vouloir importer ${matieresToImport.length} matière(s) pour le niveau ${niveau} ?`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'confirm_import_word');
    formData.append('niveau', niveau);
    formData.append('matieres', JSON.stringify(matieresToImport));
    formData.append('skip_duplicates', skipDuplicates ? '1' : '0');
    
    fetch('matieres_action.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Import terminé avec succès !');
            window.location.href = 'matieres.php?mode=import_word&success=' + encodeURIComponent(data.message || 'Import réussi');
        } else {
            alert('Erreur: ' + (data.message || 'Erreur lors de l\'import'));
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Erreur technique: ' + error.message);
    });
}

// Annuler l'import Word
function annulerWordImport() {
    document.getElementById('wordImportPreview').style.display = 'none';
    document.getElementById('wordPreviewContent').innerHTML = '';
    wordImportData = [];
}

// Fonction utilitaire pour échapper le HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ===========================================
// FIN IMPORT WORD FUNCTIONS
// ===========================================


style.textContent = `
    .avatar-circle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 14px;
    }

    .matiere-row[style*="none"] {
        display: none !important;
    }

    .niveau-group[style*="none"] {
        display: none !important;
    }

    .accordion-button:not(.collapsed) {
        background-color: #f8f9fa;
        color: #495057;
    }

    .bulk-row:hover {
        background-color: #f8f9fa;
    }

    .form-control:focus, .form-select:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }

    .import-preview-table {
        max-height: 300px;
        overflow-y: auto;
    }
`;
document.head.appendChild(style);
</script>

<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

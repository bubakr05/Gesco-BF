<?php
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';

// Sécurité : Seul le Concepteur peut accéder
if ($role != 'Concepteur') {
    header('Location: dashboard.php?error=Accès refusé');
    exit;
}

$message = '';
$error = '';
$success = '';

function table_exists_local(PDO $pdo, $table_name) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table_name]);
    return (bool)$stmt->fetchColumn();
}

function column_exists_local(PDO $pdo, $table_name, $column_name) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table_name, $column_name]);
    return (bool)$stmt->fetchColumn();
}

// ==================== TRAITEMENT RESET ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_app') {
    $confirm = $_POST['confirm'] ?? '';
    if ($confirm === 'CONFIRMER') {
        // Modules / parties sélectionnés pour la réinitialisation (facultatif)
        $sections = isset($_POST['reset_sections']) && is_array($_POST['reset_sections'])
            ? $_POST['reset_sections']
            : [];

        ob_start();
        $isCli = false;
        include 'maintenance/reset_app.php';
        $output = ob_get_clean();

        $log_label = empty($sections) ? 'FULL_RESET_APP' : 'PARTIAL_RESET_APP';
        $log_details = empty($sections) ? null : 'Sections: ' . implode(',', $sections);
        log_action($log_label, $log_details);

        $message = "Réinitialisation effectuée.<br><pre class='bg-light p-2 mt-2 border text-start fs-6'>" . $output . "</pre>";
    } else {
        $error = "Veuillez taper 'CONFIRMER' pour valider l'action.";
    }
}

// ==================== DATA FETCHING ====================
// 1. Permissions Admin
$permissions_admin = [];
$stmt = $pdo->prepare("SELECT module_code, actif FROM config_droits WHERE role_cible = 'Administrateur'");
$stmt->execute();
while ($row = $stmt->fetch()) {
    $permissions_admin[$row['module_code']] = (bool)$row['actif'];
}

// 2. Utilisateurs
$all_users = $pdo->query("SELECT id, username, role, is_blocked, (SELECT MAX(created_at) FROM audit_logs WHERE user_id = utilisateurs.id AND action = 'LOGIN_SUCCESS') as last_login FROM utilisateurs ORDER BY role, username")->fetchAll();

// 2b. Utilisateurs par ecole (si multi-ecole actif)
$users_by_school = [];
$has_school_grouping = false;
try {
    if (table_exists_local($pdo, 'ecoles') && column_exists_local($pdo, 'utilisateurs', 'ecole_id')) {
        $has_school_grouping = true;
        $users_rows = $pdo->query("
            SELECT u.id, u.username, u.role, u.is_blocked, u.ecole_id,
                   (SELECT MAX(created_at) FROM audit_logs WHERE user_id = u.id AND action = 'LOGIN_SUCCESS') as last_login,
                   e.nom as ecole_nom, e.actif as ecole_actif
            FROM utilisateurs u
            LEFT JOIN ecoles e ON e.id = u.ecole_id
            ORDER BY e.nom ASC, u.role ASC, u.username ASC
        ")->fetchAll();

        foreach ($users_rows as $u) {
            $school_key = $u['ecole_id'] ? (string)$u['ecole_id'] : 'system';
            if (!isset($users_by_school[$school_key])) {
                $users_by_school[$school_key] = [
                    'ecole_id' => $u['ecole_id'],
                    'ecole_nom' => $u['ecole_nom'] ?: 'Système',
                    'ecole_actif' => $u['ecole_actif'],
                    'admins' => [],
                    'enseignants' => [],
                    'autres' => []
                ];
            }

            if ($u['role'] === 'Administrateur') {
                $users_by_school[$school_key]['admins'][] = $u;
            } elseif ($u['role'] === 'Enseignant') {
                $users_by_school[$school_key]['enseignants'][] = $u;
            } else {
                $users_by_school[$school_key]['autres'][] = $u;
            }
        }
    }
} catch (Exception $e) {
    $has_school_grouping = false;
}

// 3. Audit Logs (50 derniers)
$logs = $pdo->query("SELECT a.*, u.username FROM audit_logs a LEFT JOIN utilisateurs u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 50")->fetchAll();

// 4. Configuration Système
$sys_config = [];
$stmt_conf = $pdo->query("SELECT * FROM config_systeme");
while($row = $stmt_conf->fetch()) { $sys_config[$row['config_key']] = $row['config_value']; }

// 5. Statistiques Système
$stats_system = [
    'total_users' => count($all_users),
    'total_annees' => $pdo->query("SELECT COUNT(*) FROM annees_scolaires")->fetchColumn(),
    'total_eleves' => $pdo->query("SELECT COUNT(*) FROM eleves")->fetchColumn(),
    'db_size' => 0,
    'disk_usage' => 0
];

// Taille DB
try {
    $db_name = $pdo->query("SELECT DATABASE()")->fetchColumn();
    $stmt_size = $pdo->prepare("SELECT SUM(data_length + index_length) as size FROM information_schema.TABLES WHERE table_schema = ?");
    $stmt_size->execute([$db_name]);
    $stats_system['db_size'] = $stmt_size->fetchColumn() ?: 0;
} catch (Exception $e) {}

// Taille Uploads (Optimisé: limité à 2 secondes pour éviter timeout)
$uploadsDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
if (is_dir($uploadsDir)) {
    try {
        $startTime = time();
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadsDir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $file) { 
            if ($file->isFile()) $stats_system['disk_usage'] += $file->getSize(); 
            if (time() - $startTime > 2) break; // Arrêt après 2 secondes pour préserver le chargement
        }
    } catch (Exception $e) {}
}

// 6. Ecoles inscrites (mode multi-ecole)
$schools_section_enabled = false;
$school_stats = [
    'total_ecoles' => 0,
    'active_ecoles' => 0,
    'inactive_ecoles' => 0,
    'total_admins' => 0,
    'total_eleves' => 0
];
$schools_registered = [];

try {
    if (table_exists_local($pdo, 'ecoles')) {
        $schools_section_enabled = true;

        $school_stats['total_ecoles'] = (int)$pdo->query("SELECT COUNT(*) FROM ecoles")->fetchColumn();
        $school_stats['active_ecoles'] = (int)$pdo->query("SELECT COUNT(*) FROM ecoles WHERE actif = 1")->fetchColumn();
        $school_stats['inactive_ecoles'] = max(0, $school_stats['total_ecoles'] - $school_stats['active_ecoles']);

        if (column_exists_local($pdo, 'utilisateurs', 'ecole_id')) {
            $school_stats['total_admins'] = (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'Administrateur' AND ecole_id IS NOT NULL")->fetchColumn();
        }
        if (column_exists_local($pdo, 'eleves', 'ecole_id')) {
            $school_stats['total_eleves'] = (int)$pdo->query("SELECT COUNT(*) FROM eleves WHERE ecole_id IS NOT NULL")->fetchColumn();
        }

        $phoneField = 'NULL';
        $emailField = 'NULL';
        if (table_exists_local($pdo, 'ecole_info')) {
            if (column_exists_local($pdo, 'ecole_info', 'telephone')) {
                $phoneField = 'ei.telephone';
            }
            if (column_exists_local($pdo, 'ecole_info', 'contact_email')) {
                $emailField = 'ei.contact_email';
            } elseif (column_exists_local($pdo, 'ecole_info', 'email')) {
                $emailField = 'ei.email';
            }
        }

        $schools_registered = $pdo->query("
            SELECT
                e.id,
                e.code,
                e.nom,
                e.ville,
                e.actif,
                COALESCE(MAX($phoneField), '') AS telephone,
                COALESCE(MAX($emailField), '') AS contact_email,
                COUNT(DISTINCT CASE WHEN u.role = 'Administrateur' THEN u.id END) AS admins_count,
                COUNT(DISTINCT el.id) AS eleves_count,
                COUNT(DISTINCT c.id) AS classes_count,
                COUNT(DISTINCT ens.id) AS enseignants_count
            FROM ecoles e
            LEFT JOIN ecole_info ei ON ei.ecole_id = e.id
            LEFT JOIN utilisateurs u ON u.ecole_id = e.id
            LEFT JOIN eleves el ON el.ecole_id = e.id
            LEFT JOIN classes c ON c.ecole_id = e.id
            LEFT JOIN enseignants ens ON ens.ecole_id = e.id
            GROUP BY e.id, e.code, e.nom, e.ville, e.actif
            ORDER BY e.actif DESC, e.nom ASC
        ")->fetchAll();
    }
} catch (Exception $e) {
    $schools_section_enabled = false;
}

function formatBytes($bytes, $precision = 2) {
    if ($bytes <= 0) return '0 o';
    $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
    $pow = floor(log($bytes) / log(1024));
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

$page_title = "Module de Contrôle & Maintenance";
$layout_mode = 'maintenance';
include 'templates/header.php';
?>

<style>
    .ag-glass { background: rgba(255,255,255,0.7); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.3); position: relative; z-index: 10; pointer-events: auto !important; }
    .nav-pills .nav-link { border-radius: 12px; font-weight: 600; color: #6c757d; padding: 10px 20px; transition: all 0.3s; pointer-events: auto !important; cursor: pointer !important; }
    .nav-pills .nav-link.active { background: #4e73df; color: white; box-shadow: 0 4px 15px rgba(78,115,223,0.3); }
    .nav-pills .nav-link:hover:not(.active) { background: rgba(78,115,223,0.1); color: #4e73df; }
    .table-hover tbody tr:hover { background-color: rgba(78,115,223,0.05); }
    .badge-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 5px; }
    .log-details { font-family: monospace; font-size: 0.75rem; background: #f8f9fc; padding: 5px; border-radius: 4px; border: 1px solid #e3e6f0; }
    #maintenanceTabs { position: relative; z-index: 100; pointer-events: auto !important; }
</style>

<div class="container-fluid px-4 py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0"><i class="fas fa-microchip text-primary me-2"></i>Centre de <span class="text-primary">Contrôle</span></h2>
            <p class="text-muted small mb-0 font-italic">Interface de maintenance avancée pour le Concepteur</p>
        </div>
        <div class="text-end">
            <span class="badge bg-white shadow-sm border text-dark p-2 rounded-pill">
                <i class="fas fa-server text-success me-1"></i> PHP <?php echo phpversion(); ?> | <?php echo PHP_OS; ?>
            </span>
        </div>
    </div>

    <!-- Stats Bar -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="ag-glass rounded-4 p-3 shadow-sm border-0 d-flex align-items-center">
                <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3"><i class="fas fa-users text-primary fs-4"></i></div>
                <div><small class="text-muted d-block text-uppercase fw-bold ls-1" style="font-size: 0.65rem;">Utilisateurs</small><span class="h4 fw-bold mb-0"><?php echo $stats_system['total_users']; ?></span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ag-glass rounded-4 p-3 shadow-sm border-0 d-flex align-items-center">
                <div class="rounded-circle bg-info bg-opacity-10 p-3 me-3"><i class="fas fa-database text-info fs-4"></i></div>
                <div><small class="text-muted d-block text-uppercase fw-bold ls-1" style="font-size: 0.65rem;">Base de Données</small><span class="h4 fw-bold mb-0"><?php echo formatBytes($stats_system['db_size']); ?></span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ag-glass rounded-4 p-3 shadow-sm border-0 d-flex align-items-center">
                <div class="rounded-circle bg-warning bg-opacity-10 p-3 me-3"><i class="fas fa-hdd text-warning fs-4"></i></div>
                <div><small class="text-muted d-block text-uppercase fw-bold ls-1" style="font-size: 0.65rem;">Espace Fichiers</small><span class="h4 fw-bold mb-0"><?php echo formatBytes($stats_system['disk_usage']); ?></span></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ag-glass rounded-4 p-3 shadow-sm border-0 d-flex align-items-center">
                <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3"><i class="fas fa-calendar-check text-success fs-4"></i></div>
                <div><small class="text-muted d-block text-uppercase fw-bold ls-1" style="font-size: 0.65rem;">Années Scolaires</small><span class="h4 fw-bold mb-0"><?php echo $stats_system['total_annees']; ?></span></div>
            </div>
        </div>
    </div>

    <!-- Notifications -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_GET['success'] ?? ''); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($_GET['error'] ?? ''); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Tabs Navigation -->
    <div class="ag-glass p-2 rounded-4 shadow-sm mb-4">
        <ul class="nav nav-pills nav-fill" id="maintenanceTabs" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-users" type="button"><i class="fas fa-user-cog me-2"></i>Utilisateurs</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-schools" type="button"><i class="fas fa-school me-2"></i>Ecoles</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-permissions" type="button"><i class="fas fa-shield-alt me-2"></i>Droits</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-audit" type="button"><i class="fas fa-fingerprint me-2"></i>Audit Logs</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-health" type="button"><i class="fas fa-heartbeat me-2"></i>Santé & Sync</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-config" type="button"><i class="fas fa-sliders-h me-2"></i>Configuration</button></li>
            <li class="nav-item"><button class="nav-link text-danger" data-bs-toggle="pill" data-bs-target="#tab-danger" type="button"><i class="fas fa-bomb me-2"></i>Danger</button></li>
        </ul>
    </div>

    <!-- Tabs Content -->
    <div class="tab-content">
        
        <!-- Tab: Users -->
        <div class="tab-pane fade show active" id="tab-users">
            <div class="ag-glass rounded-4 overflow-hidden shadow-sm">
                <div class="bg-white p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Gestion des Comptes</h5>
                    <button class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAddUser"><i class="fas fa-user-plus me-2"></i>Nouvel Admin</button>
                </div>
                <div class="p-3 bg-white">
                    <?php if ($has_school_grouping && !empty($users_by_school)): ?>
                        <div class="accordion" id="usersBySchoolAccordion">
                            <?php foreach ($users_by_school as $school_key => $school_group): ?>
                                <?php $collapse_id = 'school_users_' . $school_key; ?>
                                <div class="accordion-item border-0 mb-2">
                                    <h2 class="accordion-header" id="heading_<?php echo $collapse_id; ?>">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $collapse_id; ?>">
                                            <div class="d-flex w-100 justify-content-between align-items-center pe-3">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($school_group['ecole_nom']); ?></strong>
                                                    <?php if ($school_group['ecole_id'] && $school_group['ecole_actif'] !== null): ?>
                                                        <span class="badge <?php echo (int)$school_group['ecole_actif'] === 1 ? 'bg-success' : 'bg-secondary'; ?> rounded-pill ms-2">
                                                            <?php echo (int)$school_group['ecole_actif'] === 1 ? 'Active' : 'Inactive'; ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted small">
                                                    Admins: <?php echo count($school_group['admins']); ?> |
                                                    Enseignants: <?php echo count($school_group['enseignants']); ?>
                                                </div>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="<?php echo $collapse_id; ?>" class="accordion-collapse collapse" data-bs-parent="#usersBySchoolAccordion">
                                        <div class="accordion-body pt-2">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <div class="border rounded-3 p-3 h-100">
                                                        <h6 class="fw-bold text-primary mb-2">Admins</h6>
                                                        <?php if (empty($school_group['admins'])): ?>
                                                            <div class="text-muted small">Aucun admin</div>
                                                        <?php else: ?>
                                                            <div class="list-group">
                                                                <?php foreach ($school_group['admins'] as $u): ?>
                                                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                                                        <div>
                                                                            <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                                                                            <div class="small text-muted">
                                                                                Dernière connexion: <?php echo $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : 'Jamais'; ?>
                                                                            </div>
                                                                        </div>
                                                                        <div class="d-flex align-items-center gap-2">
                                                                            <?php if($u['is_blocked']): ?>
                                                                                <span class="badge bg-danger rounded-pill">Bloqué</span>
                                                                            <?php else: ?>
                                                                                <span class="badge bg-success rounded-pill">Actif</span>
                                                                            <?php endif; ?>
                                                                            <div class="btn-group">
                                                                                <button class="btn btn-sm btn-light border" title="Changer mot de passe" data-bs-toggle="modal" data-bs-target="#modalResetPass" onclick="setUserId(<?php echo $u['id']; ?>, '<?php echo addslashes($u['username']); ?>')"><i class="fas fa-key"></i></button>
                                                                                <?php if($u['id'] != $_SESSION['user_id']): ?>
                                                                                <form action="maintenance_actions.php" method="POST" class="d-inline">
                                                                                    <input type="hidden" name="action" value="toggle_block_user">
                                                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                                                    <button type="submit" class="btn btn-sm <?php echo $u['is_blocked'] ? 'btn-success' : 'btn-outline-danger'; ?>" title="<?php echo $u['is_blocked'] ? 'Débloquer' : 'Bloquer'; ?>"><i class="fas <?php echo $u['is_blocked'] ? 'fa-unlock' : 'fa-user-slash'; ?>"></i></button>
                                                                                </form>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="border rounded-3 p-3 h-100">
                                                        <h6 class="fw-bold text-info mb-2">Enseignants</h6>
                                                        <?php if (empty($school_group['enseignants'])): ?>
                                                            <div class="text-muted small">Aucun enseignant</div>
                                                        <?php else: ?>
                                                            <div class="list-group">
                                                                <?php foreach ($school_group['enseignants'] as $u): ?>
                                                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                                                        <div>
                                                                            <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                                                                            <div class="small text-muted">
                                                                                Dernière connexion: <?php echo $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : 'Jamais'; ?>
                                                                            </div>
                                                                        </div>
                                                                        <div class="d-flex align-items-center gap-2">
                                                                            <?php if($u['is_blocked']): ?>
                                                                                <span class="badge bg-danger rounded-pill">Bloqué</span>
                                                                            <?php else: ?>
                                                                                <span class="badge bg-success rounded-pill">Actif</span>
                                                                            <?php endif; ?>
                                                                            <div class="btn-group">
                                                                                <button class="btn btn-sm btn-light border" title="Changer mot de passe" data-bs-toggle="modal" data-bs-target="#modalResetPass" onclick="setUserId(<?php echo $u['id']; ?>, '<?php echo addslashes($u['username']); ?>')"><i class="fas fa-key"></i></button>
                                                                                <?php if($u['id'] != $_SESSION['user_id']): ?>
                                                                                <form action="maintenance_actions.php" method="POST" class="d-inline">
                                                                                    <input type="hidden" name="action" value="toggle_block_user">
                                                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                                                    <button type="submit" class="btn btn-sm <?php echo $u['is_blocked'] ? 'btn-success' : 'btn-outline-danger'; ?>" title="<?php echo $u['is_blocked'] ? 'Débloquer' : 'Bloquer'; ?>"><i class="fas <?php echo $u['is_blocked'] ? 'fa-unlock' : 'fa-user-slash'; ?>"></i></button>
                                                                                </form>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php if (!empty($school_group['autres'])): ?>
                                                <div class="mt-3">
                                                    <h6 class="fw-bold text-secondary mb-2">Autres comptes</h6>
                                                    <div class="list-group">
                                                        <?php foreach ($school_group['autres'] as $u): ?>
                                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                                <div>
                                                                    <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary ms-2"><?php echo htmlspecialchars($u['role']); ?></span>
                                                                </div>
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <?php if($u['is_blocked']): ?>
                                                                        <span class="badge bg-danger rounded-pill">Bloqué</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-success rounded-pill">Actif</span>
                                                                    <?php endif; ?>
                                                                    <div class="btn-group">
                                                                        <button class="btn btn-sm btn-light border" title="Changer mot de passe" data-bs-toggle="modal" data-bs-target="#modalResetPass" onclick="setUserId(<?php echo $u['id']; ?>, '<?php echo addslashes($u['username']); ?>')"><i class="fas fa-key"></i></button>
                                                                        <?php if($u['id'] != $_SESSION['user_id']): ?>
                                                                        <form action="maintenance_actions.php" method="POST" class="d-inline">
                                                                            <input type="hidden" name="action" value="toggle_block_user">
                                                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                                            <button type="submit" class="btn btn-sm <?php echo $u['is_blocked'] ? 'btn-success' : 'btn-outline-danger'; ?>" title="<?php echo $u['is_blocked'] ? 'Débloquer' : 'Bloquer'; ?>"><i class="fas <?php echo $u['is_blocked'] ? 'fa-unlock' : 'fa-user-slash'; ?>"></i></button>
                                                                        </form>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr class="text-secondary small text-uppercase">
                                        <th class="ps-4">Utilisateur</th>
                                        <th>Rôle</th>
                                        <th>Dernière Connexion</th>
                                        <th>Statut</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($all_users as $u): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="rounded-circle bg-light p-2 me-3 text-center" style="width:40px;"><i class="fas fa-user text-secondary"></i></div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($u['username']); ?></div>
                                            </div>
                                        </td>
                                        <td><span class="badge <?php echo $u['role'] == 'Concepteur' ? 'bg-danger' : ($u['role'] == 'Administrateur' ? 'bg-primary' : 'bg-info'); ?> bg-opacity-10 <?php echo $u['role'] == 'Concepteur' ? 'text-danger' : ($u['role'] == 'Administrateur' ? 'text-primary' : 'text-info'); ?> rounded-pill px-3"><?php echo $u['role']; ?></span></td>
                                        <td class="small text-muted"><?php echo $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : 'Jamais'; ?></td>
                                        <td>
                                            <?php if($u['is_blocked']): ?>
                                                <span class="badge bg-danger rounded-pill px-2"><i class="fas fa-lock me-1"></i>Bloqué</span>
                                            <?php else: ?>
                                                <span class="badge bg-success rounded-pill px-2"><i class="fas fa-check me-1"></i>Actif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-light border" title="Changer mot de passe" data-bs-toggle="modal" data-bs-target="#modalResetPass" onclick="setUserId(<?php echo $u['id']; ?>, '<?php echo addslashes($u['username']); ?>')"><i class="fas fa-key"></i></button>
                                                <?php if($u['id'] != $_SESSION['user_id']): ?>
                                                <form action="maintenance_actions.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="toggle_block_user">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" class="btn btn-sm <?php echo $u['is_blocked'] ? 'btn-success' : 'btn-outline-danger'; ?>" title="<?php echo $u['is_blocked'] ? 'Débloquer' : 'Bloquer'; ?>"><i class="fas <?php echo $u['is_blocked'] ? 'fa-unlock' : 'fa-user-slash'; ?>"></i></button>
                                                </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tab: Schools -->
        <div class="tab-pane fade" id="tab-schools">
            <div class="ag-glass rounded-4 overflow-hidden shadow-sm bg-white">
                <div class="bg-info bg-opacity-10 p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1 fw-bold text-dark"><i class="fas fa-school me-2"></i>Gestion des ecoles inscrites</h5>
                        <p class="small text-muted mb-0">Pilotage des etablissements SaaS et supervision multi-ecole.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="ecoles_management.php" class="btn btn-sm btn-primary rounded-pill px-3">
                            <i class="fas fa-chart-line me-1"></i>Gestion SaaS
                        </a>
                        <a href="ecoles_management.php?open=create_school" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                            <i class="fas fa-plus me-1"></i>Nouvelle ecole
                        </a>
                    </div>
                </div>
                <div class="p-4">
                    <?php if (!$schools_section_enabled): ?>
                        <div class="alert alert-warning mb-0">
                            Le mode multi-ecole n'est pas actif. Lancez la migration multi-ecole pour afficher cette section.
                        </div>
                    <?php else: ?>
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <div class="border rounded-3 p-3 bg-light h-100">
                                    <small class="text-muted d-block">Ecoles inscrites</small>
                                    <span class="h4 fw-bold mb-0"><?php echo (int)$school_stats['total_ecoles']; ?></span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded-3 p-3 bg-light h-100">
                                    <small class="text-muted d-block">Ecoles actives</small>
                                    <span class="h4 fw-bold text-success mb-0"><?php echo (int)$school_stats['active_ecoles']; ?></span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded-3 p-3 bg-light h-100">
                                    <small class="text-muted d-block">Admins ecoles</small>
                                    <span class="h4 fw-bold text-primary mb-0"><?php echo (int)$school_stats['total_admins']; ?></span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="border rounded-3 p-3 bg-light h-100">
                                    <small class="text-muted d-block">Eleves rattaches</small>
                                    <span class="h4 fw-bold text-info mb-0"><?php echo (int)$school_stats['total_eleves']; ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Ecole</th>
                                        <th>Code</th>
                                        <th>Contact</th>
                                        <th>Ville</th>
                                        <th class="text-center">Admins</th>
                                        <th class="text-center">Classes</th>
                                        <th class="text-center">Eleves</th>
                                        <th class="text-center">Enseignants</th>
                                        <th>Statut</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($schools_registered)): ?>
                                        <tr>
                                            <td colspan="10" class="text-center text-muted py-4">Aucune ecole inscrite.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($schools_registered as $school): ?>
                                            <tr>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($school['nom'] ?? ''); ?></td>
                                                <td><code><?php echo htmlspecialchars($school['code'] ?? '-'); ?></code></td>
                                                <td>
                                                    <?php
                                                        $contactLines = [];
                                                        if (!empty($school['telephone'])) { $contactLines[] = htmlspecialchars($school['telephone']); }
                                                        if (!empty($school['contact_email'])) { $contactLines[] = htmlspecialchars($school['contact_email']); }
                                                        echo !empty($contactLines) ? implode('<br>', $contactLines) : '<span class="text-muted">-</span>';
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($school['ville'] ?: '-'); ?></td>
                                                <td class="text-center"><?php echo (int)$school['admins_count']; ?></td>
                                                <td class="text-center"><?php echo (int)$school['classes_count']; ?></td>
                                                <td class="text-center"><?php echo (int)$school['eleves_count']; ?></td>
                                                <td class="text-center"><?php echo (int)$school['enseignants_count']; ?></td>
                                                <td>
                                                    <?php if ((int)$school['actif'] === 1): ?>
                                                        <span class="badge bg-success rounded-pill">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary rounded-pill">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <form action="maintenance_actions.php" method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="toggle_school_status">
                                                        <input type="hidden" name="school_id" value="<?php echo (int)$school['id']; ?>">
                                                        <?php if ((int)$school['actif'] === 1): ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">Desactiver</button>
                                                        <?php else: ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-success">Activer</button>
                                                        <?php endif; ?>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="small text-muted mt-3">
                            Ecoles inactives: <?php echo (int)$school_stats['inactive_ecoles']; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tab: Permissions -->
        <div class="tab-pane fade" id="tab-permissions">
            <div class="ag-glass rounded-4 overflow-hidden shadow-sm">
                <form action="maintenance_actions.php" method="POST">
                    <input type="hidden" name="action" value="update_permissions">
                    <div class="bg-primary bg-opacity-10 p-4 border-bottom">
                        <h5 class="fw-bold mb-1"><i class="fas fa-key me-2"></i>Droits du profil Administrateur</h5>
                        <p class="text-muted small mb-0">Définissez les modules accessibles pour le personnel de direction.</p>
                    </div>
                    <div class="p-4 bg-white">
                        <div class="row g-4">
                            <?php 
                            $mods = [
                                'gestion_eleves' => 'Gestion des Élèves',
                                'gestion_classes' => 'Gestion des Classes',
                                'gestion_finances' => 'Gestion Financière',
                                'gestion_notes' => 'Gestion des Notes',
                                'gestion_enseignants' => 'Gestion des Enseignants',
                                'parametres_generaux' => 'Paramètres Généraux',
                                'passage_automatique' => 'Passage Automatique',
                                'acces_analytique' => 'Analyses & Rapports'
                            ];
                            foreach($mods as $key => $label): ?>
                            <div class="col-md-3">
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="droits[<?php echo $key; ?>]" id="perm_<?php echo $key; ?>" <?php echo ($permissions_admin[$key] ?? true) ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold small" for="perm_<?php echo $key; ?>"><?php echo $label; ?></label>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-4 text-end">
                            <button type="submit" class="btn btn-primary px-5 rounded-pill shadow">Enregistrer les Droits</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tab: Audit -->
        <div class="tab-pane fade" id="tab-audit">
            <div class="ag-glass rounded-4 overflow-hidden shadow-sm bg-white">
                <div class="bg-warning bg-opacity-10 p-3 border-bottom d-flex justify-content-between">
                    <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-fingerprint me-2"></i>Journal d'Audit Système</h5>
                    <span class="badge bg-warning text-dark rounded-pill"><?php echo count($logs); ?> événements récents</span>
                </div>
                <div class="table-responsive" style="max-height: 500px;">
                    <table class="table table-sm align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="bg-light sticky-top">
                            <tr class="text-muted small">
                                <th class="ps-3 py-2">Horodatage</th>
                                <th class="py-2">Utilisateur</th>
                                <th class="py-2">Action</th>
                                <th class="py-2">Cible</th>
                                <th class="py-2">Détails</th>
                                <th class="py-2">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($logs as $l): ?>
                            <tr>
                                <td class="ps-3 text-secondary" style="font-size:0.75rem;"><?php echo date('d/m/y H:i:s', strtotime($l['created_at'])); ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($l['username'] ?? 'Système'); ?></td>
                                <td>
                                    <span class="badge <?php 
                                        if(strpos($l['action'], 'SUCCESS') !== false) echo 'bg-success';
                                        elseif(strpos($l['action'], 'FAILURE') !== false || strpos($l['action'], 'ERROR') !== false) echo 'bg-danger';
                                        else echo 'bg-dark';
                                    ?> bg-opacity-10 <?php 
                                        if(strpos($l['action'], 'SUCCESS') !== false) echo 'text-success';
                                        elseif(strpos($l['action'], 'FAILURE') !== false || strpos($l['action'], 'ERROR') !== false) echo 'text-danger';
                                        else echo 'text-dark';
                                    ?> rounded-pill" style="font-size:0.7rem;"><?php echo $l['action']; ?></span>
                                </td>
                                <td class="text-muted"><?php echo htmlspecialchars($l['target'] ?? ''); ?></td>
                                <td><?php if($l['details']) echo '<div class="log-details">'.htmlspecialchars($l['details'] ?? '').'</div>'; ?></td>
                                <td class="small text-muted opacity-50"><?php echo htmlspecialchars($l['ip_address'] ?? ''); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab: Health -->
        <div class="tab-pane fade" id="tab-health">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="ag-glass rounded-4 p-4 shadow-sm bg-white h-100">
                        <h5 class="fw-bold mb-3 text-success"><i class="fas fa-stethoscope me-2"></i>Contrôle d'Intégrité</h5>
                        <p class="text-muted small">Analyse la base de données pour trouver des incohérences (ex: notes sans élèves, classes vides, etc.).</p>
                        <form action="maintenance_actions.php" method="GET">
                            <input type="hidden" name="action" value="run_integrity_check">
                            <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm"><i class="fas fa-play me-2"></i>Lancer l'Analyse</button>
                        </form>
                        
                        <hr class="my-4">
                        
                        <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-broom me-2"></i>Maintenance Système</h5>
                        <div class="list-group list-group-flush small">
                            <form action="maintenance_actions.php" method="POST" class="list-group-item d-flex justify-content-between align-items-center bg-transparent">
                                <div><i class="fas fa-eraser me-2 text-warning"></i>Nettoyage du Cache</div>
                                <input type="hidden" name="action" value="clear_cache">
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill">Nettoyer</button>
                            </form>
                            <form action="maintenance_actions.php" method="POST" class="list-group-item d-flex justify-content-between align-items-center bg-transparent">
                                <div><i class="fas fa-server me-2 text-info"></i>Sauvegarde Manuelle (SQL)</div>
                                <input type="hidden" name="action" value="backup_database">
                                <button type="submit" class="btn btn-sm btn-outline-info rounded-pill">Télécharger</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="ag-glass rounded-4 p-4 shadow-sm bg-dark text-white h-100">
                        <h5 class="fw-bold mb-3 text-warning"><i class="fas fa-terminal me-2"></i>Console d'Audit (Logs PHP)</h5>
                        <div class="bg-black p-3 rounded-3 border border-secondary" style="height:300px; overflow-y:auto; font-family:monospace; font-size:0.8rem; color:#00ff00;">
                            <?php 
                            $log_file = ini_get('error_log');
                            if ($log_file && is_file($log_file) && is_readable($log_file)) {
                                // Optimized reading of large logs
                                $f = fopen($log_file, "r");
                                $size = @filesize($log_file);
                                if ($size > 0) {
                                    $offset = max(0, $size - 10240); 
                                    fseek($f, $offset);
                                    $content = fread($f, 10240);
                                    fclose($f);
                                    $lines = explode("\n", $content);
                                    $last_30 = array_slice($lines, -30);
                                    echo nl2br(htmlspecialchars(implode("\n", $last_30)));
                                } else {
                                    fclose($f);
                                    echo "Fichier de log vide.";
                                }
                            } else {
                                echo "Aucun log d'erreur PHP détecté.";
                            }
                            ?>
                        </div>
                        <p class="small text-muted mt-2 mb-0">Indique les 30 dernières erreurs système critiques.</p>
                    </div>
                </div>
            </div>

            <!-- New Row for Python Scanner -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="ag-glass rounded-4 p-4 shadow-lg ag-physical ag-gravity-float" style="background: linear-gradient(135deg, #ffffff 0%, #f0f4ff 100%);">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4 class="fw-bold mb-3 text-primary d-flex align-items-center">
                                    <span class="p-2 bg-primary bg-opacity-10 rounded-3 me-3">
                                        <i class="fab fa-python text-primary"></i>
                                    </span>
                                    Analyse de Poids AVANCÉE (Engine Python)
                                </h4>
                                <p class="text-muted fs-6">Utilise un moteur Python optimisé pour scanner l'intégralité du répertoire <code>www/</code>. <br>Identifie instantanément les fichiers volumineux qui saturent votre espace disque.</p>
                                <div class="d-flex gap-2 flex-wrap mb-2">
                                    <span class="badge rounded-pill bg-white text-danger border shadow-sm px-3 py-2"><i class="fas fa-file-pdf me-2"></i>Rapport PDF</span>
                                    <span class="badge rounded-pill bg-white text-info border shadow-sm px-3 py-2"><i class="fas fa-search-plus me-2"></i>Scan Récursif</span>
                                    <span class="badge rounded-pill bg-white text-warning border shadow-sm px-3 py-2"><i class="fas fa-microchip me-2"></i>Antigravity Core</span>
                                </div>
                            </div>
                            <div class="col-md-4 text-center">
                                <form action="maintenance_actions.php" method="POST" id="pythonScannerForm">
                                    <input type="hidden" name="action" value="run_scanner">
                                    <button type="submit" class="ag-btn ag-btn-primary px-5 py-3 shadow-lg ag-hover-bright border-0 w-100" style="background: var(--ag-primary-gradient); font-size: 1.1rem; border-radius: 15px;">
                                        <i class="fas fa-rocket me-2"></i>Lancer le Scanner
                                    </button>
                                </form>
                                <p class="small text-muted mt-3 mb-0 opacity-75"><i class="fas fa-shield-alt me-1"></i> Autorisé pour : <strong>Admin Racine (Concepteur)</strong></p>
                            </div>
                        </div>
                        <div class="ag-gravity-shadow"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Config -->
        <div class="tab-pane fade" id="tab-config">
            <div class="ag-glass rounded-4 p-4 shadow-sm bg-white">
                <form action="maintenance_actions.php" method="POST">
                    <input type="hidden" name="action" value="save_system_config">
                    <h5 class="fw-bold mb-4 border-bottom pb-2">Configuration de l'Établissement</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted text-uppercase">Nom de l'École</label>
                            <input type="text" name="school_name" class="form-control rounded-3" value="<?php echo htmlspecialchars($sys_config['school_name'] ?? 'GESCO-BF'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted text-uppercase">Contact / Mobile</label>
                            <input type="text" name="school_contact" class="form-control rounded-3" value="<?php echo htmlspecialchars($sys_config['school_contact'] ?? ''); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted text-uppercase">Adresse Physique</label>
                            <textarea name="school_address" class="form-control rounded-3" rows="2"><?php echo htmlspecialchars($sys_config['school_address'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch p-3 bg-light rounded-3">
                                <input class="form-check-input ms-0 me-3" type="checkbox" name="maintenance_mode" id="mode_maint" <?php echo ($sys_config['maintenance_mode'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-bold" for="mode_maint">Mode Maintenance Activé (Bloque l'accès aux admins/enseignants)</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 pt-2">
                        <button type="submit" class="btn btn-dark px-4 rounded-pill shadow-sm">Enregistrer la Configuration GLOBALE</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tab: Danger -->
        <div class="tab-pane fade" id="tab-danger">
            <div class="card border-danger shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-danger text-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-radiation me-2"></i>ZONE DE DANGER ULTIME</h5>
                </div>
                <div class="card-body p-5 text-center">
                    <h2 class="text-danger fw-bold mb-4">Réinitialiser l'Application</h2>
                    <p class="text-muted mb-3 mx-auto" style="max-width:650px;">
                        Choisissez les <strong>parties du système</strong> à remettre à zéro (élèves, finances, classes, etc.).
                        Par défaut, si vous ne sélectionnez rien, <strong>tout le système pédagogique sera vidé</strong>
                        (données élèves, notes, finances, classes, enseignants, années).
                    </p>
                    <p class="text-muted small mb-4 mx-auto" style="max-width:650px;">
                        Seuls les comptes <strong>Concepteur / Admin racine</strong> et certains paramètres techniques seront préservés.
                        <span class="text-danger fw-bold">AUCUN RETOUR EN ARRIÈRE POSSIBLE !</span>
                    </p>
                    <button class="btn btn-outline-danger btn-lg rounded-pill px-5 border-2 fw-bold" data-bs-toggle="modal" data-bs-target="#resetModal">
                        RÉINITIALISER (PARTIEL OU TOTAL)
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Simple Modals -->
<div class="modal fade" id="modalAddUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="maintenance_actions.php" method="POST">
                <input type="hidden" name="action" value="add_user">
                <div class="modal-header border-0 pb-0"><h5 class="fw-bold">Nouvel Utilisateur Admin</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body p-4">
                    <div class="mb-3"><label class="small fw-bold">Identifiant</label><input type="text" name="username" class="form-control rounded-3" required></div>
                    <div class="mb-3"><label class="small fw-bold">Mot de passe</label><input type="password" name="password" class="form-control rounded-3" required></div>
                    <div class="mb-0"><label class="small fw-bold">Rôle</label><select name="role" class="form-select rounded-3"><option value="Administrateur">Administrateur</option><option value="Personnel">Personnel</option></select></div>
                </div>
                <div class="modal-footer border-0 pt-0"><button type="submit" class="btn btn-primary rounded-pill px-4">Créer le compte</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalResetPass" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="maintenance_actions.php" method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset_user_id">
                <div class="modal-header border-0 pb-0"><h5 class="fw-bold">Réinitialiser Mot de Passe</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body p-4">
                    <p class="text-muted small">Changement manuel pour <strong id="reset_username"></strong>.</p>
                    <div class="mb-0"><label class="small fw-bold">Nouveau Mot de Passe</label><input type="password" name="new_password" class="form-control rounded-3" required></div>
                </div>
                <div class="modal-footer border-0 pt-0"><button type="submit" class="btn btn-dark rounded-pill px-4">Enregistrer</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Confirmation Reset -->
<div class="modal fade" id="resetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger rounded-4 shadow-lg">
            <form method="POST">
                <input type="hidden" name="action" value="reset_app">
                <div class="modal-header bg-danger text-white border-0">
                    <h5 class="modal-title fw-bold">Confirmation Réinitialisation</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-7 border-end">
                            <h6 class="fw-bold text-danger text-uppercase small mb-3">Sélectionner les parties à réinitialiser</h6>
                            <div class="form-check text-start mb-2">
                                <input class="form-check-input" type="checkbox" name="reset_sections[]" value="eleves_notes" id="reset_eleves">
                                <label class="form-check-label small" for="reset_eleves">
                                    Élèves, inscriptions &amp; notes
                                </label>
                            </div>
                            <div class="form-check text-start mb-2">
                                <input class="form-check-input" type="checkbox" name="reset_sections[]" value="classes_matieres" id="reset_classes">
                                <label class="form-check-label small" for="reset_classes">
                                    Classes, matières &amp; emplois du temps
                                </label>
                            </div>
                            <div class="form-check text-start mb-2">
                                <input class="form-check-input" type="checkbox" name="reset_sections[]" value="finances" id="reset_finances">
                                <label class="form-check-label small" for="reset_finances">
                                    Module financier (paiements, dépenses, rubriques)
                                </label>
                            </div>
                            <div class="form-check text-start mb-2">
                                <input class="form-check-input" type="checkbox" name="reset_sections[]" value="enseignants" id="reset_enseignants">
                                <label class="form-check-label small" for="reset_enseignants">
                                    Enseignants
                                </label>
                            </div>
                            <div class="form-check text-start mb-2">
                                <input class="form-check-input" type="checkbox" name="reset_sections[]" value="annees" id="reset_annees">
                                <label class="form-check-label small" for="reset_annees">
                                    Années scolaires (sera recréée automatiquement)
                                </label>
                            </div>
                            <div class="form-check text-start mb-0">
                                <input class="form-check-input" type="checkbox" name="reset_sections[]" value="uploads" id="reset_uploads">
                                <label class="form-check-label small" for="reset_uploads">
                                    Dossier <code>uploads/</code> (photos, pièces jointes, imports)
                                </label>
                            </div>
                            <p class="text-muted small mt-2 mb-0">
                                Si aucun module n'est coché, <strong>tous les modules ci-dessus seront réinitialisés</strong>.
                            </p>
                        </div>
                        <div class="col-md-5 text-center d-flex flex-column justify-content-center">
                            <p class="text-muted small mb-3">
                                Pour valider, tapez <code class="fs-6">CONFIRMER</code> ci-dessous.
                            </p>
                            <input type="text" name="confirm" class="form-control text-center fw-bold mb-3" required placeholder="Tapez CONFIRMER" autocomplete="off">
                            <button type="submit" class="btn btn-danger btn-lg px-4 rounded-pill shadow">
                                <i class="fas fa-bomb me-1"></i> Lancer la réinitialisation
                            </button>
                            <p class="text-danger small mt-3 mb-0 fw-semibold">
                                Action irréversible. Sauvegardez la base avant d'exécuter cette opération.
                            </p>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function setUserId(id, name) {
    document.getElementById('reset_user_id').value = id;
    document.getElementById('reset_username').innerText = name;
}

// ==========================================
// VANILLA JS - Interactivité 100% autonome
// Fonctionne même si Bootstrap JS ne charge pas
// ==========================================
(function() {
    function initMaintenance() {
        console.log('[Maintenance] Init interactivité autonome...');

        // ========== 1. TABS (Pills) ==========
        var tabLinks = document.querySelectorAll('#maintenanceTabs .nav-link, .nav-link[data-bs-toggle="pill"]');
        for (var i = 0; i < tabLinks.length; i++) {
            tabLinks[i].style.pointerEvents = 'auto';
            tabLinks[i].style.cursor = 'pointer';
            tabLinks[i].style.position = 'relative';
            tabLinks[i].style.zIndex = '9999';
            
            tabLinks[i].addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Désactiver tous les onglets
                var allTabs = document.querySelectorAll('#maintenanceTabs .nav-link');
                for (var j = 0; j < allTabs.length; j++) {
                    allTabs[j].classList.remove('active');
                    allTabs[j].setAttribute('aria-selected', 'false');
                }
                // Activer l'onglet cliqué
                this.classList.add('active');
                this.setAttribute('aria-selected', 'true');
                
                // Masquer tous les panneaux
                var allPanes = document.querySelectorAll('.tab-content > .tab-pane');
                for (var k = 0; k < allPanes.length; k++) {
                    allPanes[k].classList.remove('show', 'active');
                    allPanes[k].style.display = 'none';
                }
                // Afficher le panneau ciblé
                var targetId = this.getAttribute('data-bs-target');
                if (targetId) {
                    var targetPane = document.querySelector(targetId);
                    if (targetPane) {
                        targetPane.classList.add('show', 'active');
                        targetPane.style.display = 'block';
                    }
                }
                console.log('[Maintenance] Tab switched to: ' + targetId);
            });
        }
        
        // Assurer que le premier onglet est visible
        var firstPane = document.querySelector('.tab-content > .tab-pane');
        if (firstPane) {
            firstPane.classList.add('show', 'active');
            firstPane.style.display = 'block';
        }

        // ========== 2. MODALS (Ouverture/Fermeture) ==========
        var modalTriggers = document.querySelectorAll('[data-bs-toggle="modal"]');
        for (var m = 0; m < modalTriggers.length; m++) {
            modalTriggers[m].style.pointerEvents = 'auto';
            modalTriggers[m].style.cursor = 'pointer';
            
            modalTriggers[m].addEventListener('click', function(e) {
                // Laisser Bootstrap gérer si disponible
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) return;
                
                e.preventDefault();
                var targetModal = document.querySelector(this.getAttribute('data-bs-target'));
                if (targetModal) {
                    targetModal.style.display = 'block';
                    targetModal.classList.add('show');
                    targetModal.setAttribute('aria-modal', 'true');
                    targetModal.removeAttribute('aria-hidden');
                    document.body.classList.add('modal-open');
                    
                    // Créer backdrop
                    var backdrop = document.createElement('div');
                    backdrop.className = 'modal-backdrop fade show';
                    backdrop.id = 'gesco-backdrop';
                    document.body.appendChild(backdrop);
                }
            });
        }
        
        // Fermer les modals
        var modalClosers = document.querySelectorAll('[data-bs-dismiss="modal"]');
        for (var c = 0; c < modalClosers.length; c++) {
            modalClosers[c].addEventListener('click', function(e) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) return;
                
                var modal = this.closest('.modal');
                if (modal) {
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                    modal.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('modal-open');
                    var bd = document.getElementById('gesco-backdrop');
                    if (bd) bd.remove();
                }
            });
        }

        // ========== 3. ALERTS (Dismiss) ==========
        var alertClosers = document.querySelectorAll('[data-bs-dismiss="alert"]');
        for (var a = 0; a < alertClosers.length; a++) {
            alertClosers[a].addEventListener('click', function() {
                var alert = this.closest('.alert');
                if (alert) alert.style.display = 'none';
            });
        }
        
        // ========== 4. TOUS LES BOUTONS - Force interactivité ==========
        var allBtns = document.querySelectorAll('.btn, button, [type="submit"], [role="tab"]');
        for (var b = 0; b < allBtns.length; b++) {
            allBtns[b].style.pointerEvents = 'auto';
            allBtns[b].style.cursor = 'pointer';
            allBtns[b].style.position = 'relative';
            allBtns[b].style.zIndex = '10';
        }

        console.log('[Maintenance] Interactivité autonome activée ✓');
    }

    // Exécuter dès que le DOM est prêt
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMaintenance);
    } else {
        initMaintenance();
    }
})();
</script>

<?php include 'templates/footer.php'; ?>

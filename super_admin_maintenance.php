<?php
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';
require 'src/services/MaintenanceService.php';

// Security: Only Super Admins can access
if (!isset($_SESSION['is_super_admin']) || $_SESSION['is_super_admin'] != 1) {
    header('Location: dashboard.php?error=Accès refusé');
    exit;
}

$maintenanceService = new MaintenanceService($pdo);
$message = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

try {
    // Get system health
    $health = $maintenanceService->getSystemHealth();

    // Get recent backups
    $recent_backups = $maintenanceService->getRecentBackups(5);
} catch (Exception $e) {
    if (isset($maintenanceService)) {
        $health = $maintenanceService->getSystemHealthDefaults();
    } else {
        $health = ['database' => ['size_mb' => 0, 'total_rows' => 0, 'table_count' => 0], 'files' => ['uploads_mb' => 0, 'file_count' => 0], 'server' => ['disk_used_percent' => 0, 'disk_free_gb' => 0], 'php' => ['version' => PHP_VERSION], 'status' => 'critical'];
    }
    $recent_backups = [];
    $error = "Erreur lors de la récupération de l'état système : " . $e->getMessage();
}

try {
    // Get recent audit logs
    $logs_stmt = $pdo->query("
        SELECT a.*, u.username 
        FROM audit_logs a 
        LEFT JOIN utilisateurs u ON a.user_id = u.id 
        WHERE a.action LIKE 'SUPER_ADMIN_%'
        ORDER BY a.created_at DESC 
        LIMIT 20
    ");
    $logs = $logs_stmt ? $logs_stmt->fetchAll() : [];

    // Get all users
    $all_users_stmt = $pdo->query("
        SELECT id, username, role, is_super_admin, is_blocked,
               (SELECT MAX(created_at) FROM audit_logs WHERE user_id = utilisateurs.id AND action = 'LOGIN_SUCCESS') as last_login
        FROM utilisateurs 
        ORDER BY is_super_admin DESC, role, username
    ");
    $all_users = $all_users_stmt ? $all_users_stmt->fetchAll() : [];
} catch (Exception $e) {
    $logs = [];
    $all_users = [];
    if (empty($error)) {
        $error = "Erreur lors du chargement des données utilisateurs/logs : " . $e->getMessage();
    }
}

function sa_table_exists(PDO $pdo, $table_name) {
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

function sa_column_exists(PDO $pdo, $table_name, $column_name) {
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

$school_stats = [
    'total_ecoles' => 0,
    'active_ecoles' => 0,
    'inactive_ecoles' => 0,
    'total_admins' => 0,
    'total_eleves' => 0
];
$schools_registered = [];
$schools_section_enabled = false;

try {
    if (sa_table_exists($pdo, 'ecoles')) {
        $schools_section_enabled = true;

        $school_stats['total_ecoles'] = (int)$pdo->query("SELECT COUNT(*) FROM ecoles")->fetchColumn();
        $school_stats['active_ecoles'] = (int)$pdo->query("SELECT COUNT(*) FROM ecoles WHERE actif = 1")->fetchColumn();
        $school_stats['inactive_ecoles'] = max(0, $school_stats['total_ecoles'] - $school_stats['active_ecoles']);

        if (sa_column_exists($pdo, 'utilisateurs', 'ecole_id')) {
            $school_stats['total_admins'] = (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'Administrateur' AND ecole_id IS NOT NULL")->fetchColumn();
        }
        if (sa_column_exists($pdo, 'eleves', 'ecole_id')) {
            $school_stats['total_eleves'] = (int)$pdo->query("SELECT COUNT(*) FROM eleves WHERE ecole_id IS NOT NULL")->fetchColumn();
        }

        $phoneField = 'NULL';
        $emailField = 'NULL';
        if (sa_table_exists($pdo, 'ecole_info')) {
            if (sa_column_exists($pdo, 'ecole_info', 'telephone')) {
                $phoneField = 'ei.telephone';
            }
            if (sa_column_exists($pdo, 'ecole_info', 'contact_email')) {
                $emailField = 'ei.contact_email';
            } elseif (sa_column_exists($pdo, 'ecole_info', 'email')) {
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

$layout_mode = 'maintenance';
include 'templates/header.php';
?>

<link rel="stylesheet" href="public/css/super_admin.css">

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3 mb-0">
                <i class="bi bi-gear-fill text-danger"></i> Maintenance Système
                <span class="badge bg-danger ms-2">Super Admin</span>
            </h1>
            <p class="text-muted mb-0">Gestion avancée du système GESCO</p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- System Health Dashboard -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-database-fill text-primary fs-3 me-3"></i>
                        <div>
                            <h6 class="mb-0 text-muted">Base de données</h6>
                            <h3 class="mb-0"><?= $health['database']['size_mb'] ?> MB</h3>
                        </div>
                    </div>
                    <small class="text-muted">
                        <?= number_format($health['database']['total_rows']) ?> lignes • 
                        <?= $health['database']['table_count'] ?> tables
                    </small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-folder-fill text-warning fs-3 me-3"></i>
                        <div>
                            <h6 class="mb-0 text-muted">Fichiers</h6>
                            <h3 class="mb-0"><?= $health['files']['uploads_mb'] ?> MB</h3>
                        </div>
                    </div>
                    <small class="text-muted"><?= number_format($health['files']['file_count']) ?> fichiers</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-hdd-fill text-info fs-3 me-3"></i>
                        <div>
                            <h6 class="mb-0 text-muted">Disque</h6>
                            <h3 class="mb-0"><?= $health['server']['disk_used_percent'] ?>%</h3>
                        </div>
                    </div>
                    <small class="text-muted">
                        <?= $health['server']['disk_free_gb'] ?> GB libre
                    </small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-speedometer2 text-success fs-3 me-3"></i>
                        <div>
                            <h6 class="mb-0 text-muted">Statut</h6>
                            <h3 class="mb-0">
                                <?php if ($health['status'] == 'healthy'): ?>
                                    <span class="badge bg-success">Sain</span>
                                <?php elseif ($health['status'] == 'warning'): ?>
                                    <span class="badge bg-warning">Attention</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Critique</span>
                                <?php endif; ?>
                            </h3>
                        </div>
                    </div>
                    <small class="text-muted">PHP <?= $health['php']['version'] ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Cards -->
    <div class="row g-3 mb-4">
        <!-- Database Backup -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-save text-primary"></i> Sauvegarde
                    </h5>
                    <p class="card-text text-muted small">Créer une sauvegarde complète de la base de données</p>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#backupModal">
                        <i class="bi bi-download"></i> Créer un backup
                    </button>
                </div>
            </div>
        </div>

        <!-- Optimize Database -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-lightning text-warning"></i> Optimisation
                    </h5>
                    <p class="card-text text-muted small">Optimiser toutes les tables de la base de données</p>
                    <form action="super_admin_actions.php" method="POST" class="d-inline">
                        <input type="hidden" name="action" value="optimize_db">
                        <button type="submit" class="btn btn-warning btn-sm">
                            <i class="bi bi-lightning-fill"></i> Optimiser
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Clear Cache -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-trash text-info"></i> Cache
                    </h5>
                    <p class="card-text text-muted small">Vider le cache système et les fichiers temporaires</p>
                    <form action="super_admin_actions.php" method="POST" class="d-inline">
                        <input type="hidden" name="action" value="clear_cache">
                        <button type="submit" class="btn btn-info btn-sm text-white">
                            <i class="bi bi-trash-fill"></i> Vider le cache
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modules Management -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 bg-light">
                <div class="card-body">
                    <h5 class="card-title text-dark">
                        <i class="bi bi-boxes text-purple"></i> Modules
                    </h5>
                    <p class="card-text text-muted small">Activer/Désactiver les modules pour les Admins</p>
                    <a href="super_admin_modules.php" class="btn btn-dark btn-sm">
                        <i class="bi bi-gear-wide-connected"></i> Gérer
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Schools Management -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0"><i class="bi bi-building"></i> Gestion des ecoles inscrites</h5>
                <small class="text-muted">Informations et statistiques par ecole</small>
            </div>
            <div class="d-flex gap-2">
                <a href="ecoles_management.php" class="btn btn-sm btn-primary">
                    <i class="bi bi-graph-up me-1"></i> Gestion SaaS
                </a>
                <a href="ecoles_management.php?open=create_school" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-plus-circle me-1"></i> Nouvelle ecole
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if (!$schools_section_enabled): ?>
                <div class="alert alert-warning mb-0">
                    Le mode multi-ecole n'est pas actif sur cette base.
                </div>
            <?php else: ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <small class="text-muted d-block">Ecoles inscrites</small>
                            <h4 class="mb-0"><?= (int)$school_stats['total_ecoles'] ?></h4>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <small class="text-muted d-block">Ecoles actives</small>
                            <h4 class="mb-0 text-success"><?= (int)$school_stats['active_ecoles'] ?></h4>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <small class="text-muted d-block">Admins ecoles</small>
                            <h4 class="mb-0 text-primary"><?= (int)$school_stats['total_admins'] ?></h4>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <small class="text-muted d-block">Eleves rattaches</small>
                            <h4 class="mb-0 text-info"><?= (int)$school_stats['total_eleves'] ?></h4>
                        </div>
                    </div>
                </div>

                <div class="small text-muted mb-3">Ecoles inactives: <?= (int)$school_stats['inactive_ecoles'] ?></div>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead>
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
                                    <td colspan="10" class="text-center text-muted py-3">Aucune ecole inscrite.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($schools_registered as $school): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($school['nom'] ?? '') ?></td>
                                        <td><code><?= htmlspecialchars($school['code'] ?? '-') ?></code></td>
                                        <td>
                                            <?php
                                                $contactLines = [];
                                                if (!empty($school['telephone'])) { $contactLines[] = htmlspecialchars($school['telephone']); }
                                                if (!empty($school['contact_email'])) { $contactLines[] = htmlspecialchars($school['contact_email']); }
                                                echo !empty($contactLines) ? implode('<br>', $contactLines) : '<span class="text-muted">-</span>';
                                            ?>
                                        </td>
                                        <td><?= htmlspecialchars($school['ville'] ?: '-') ?></td>
                                        <td class="text-center"><?= (int)$school['admins_count'] ?></td>
                                        <td class="text-center"><?= (int)$school['classes_count'] ?></td>
                                        <td class="text-center"><?= (int)$school['eleves_count'] ?></td>
                                        <td class="text-center"><?= (int)$school['enseignants_count'] ?></td>
                                        <td>
                                            <?php if ((int)$school['actif'] === 1): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <form action="super_admin_actions.php" method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_school_status">
                                                <input type="hidden" name="school_id" value="<?= (int)$school['id'] ?>">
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
            <?php endif; ?>
        </div>
    </div>

    <!-- Dangerous Actions -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-danger shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title text-danger">
                        <i class="bi bi-exclamation-triangle-fill"></i> Réinitialisation Application
                    </h5>
                    <p class="card-text text-muted small">
                        Réinitialiser l'application aux données de démonstration. 
                        <strong>Cette action est irréversible!</strong>
                        Un backup automatique sera créé avant la réinitialisation.
                    </p>
                    <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#resetModal">
                        <i class="bi bi-arrow-clockwise"></i> Réinitialiser l'app
                    </button>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-warning shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title text-warning">
                        <i class="bi bi-clock-history"></i> Nettoyage des données
                    </h5>
                    <p class="card-text text-muted small">
                        Supprimer les anciennes données (logs d'audit, historiques) de plus de 90 jours
                    </p>
                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#cleanupModal">
                        <i class="bi bi-broom-fill"></i> Nettoyer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Backups -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-archive"></i> Sauvegardes récentes</h5>
        </div>
        <div class="card-body">
            <?php if (empty($recent_backups)): ?>
                <p class="text-muted mb-0">Aucune sauvegarde disponible</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Fichier</th>
                                <th>Taille</th>
                                <th>Type</th>
                                <th>Créé par</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_backups as $backup): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($backup['filename']) ?></code></td>
                                    <td><?= round($backup['file_size'] / 1024 / 1024, 2) ?> MB</td>
                                    <td>
                                        <span class="badge bg-<?= $backup['backup_type'] == 'pre_reset' ? 'danger' : 'primary' ?>">
                                            <?= htmlspecialchars($backup['backup_type']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($backup['username'] ?? 'Système') ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($backup['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Users Management -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-people"></i> Gestion des utilisateurs</h5>
            <a href="create_school_admin.php" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-person-plus-fill me-1"></i> Nouveau Responsable
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>Utilisateur</th>
                            <th>Rôle</th>
                            <th>Super Admin</th>
                            <th>Statut</th>
                            <th>Dernière connexion</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($user['role']) ?></span></td>
                                <td>
                                    <?php if ($user['is_super_admin']): ?>
                                        <i class="bi bi-shield-fill-check text-danger"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['is_blocked']): ?>
                                        <span class="badge bg-danger">Bloqué</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Actif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small">
                                    <?= $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Jamais' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Audit Logs -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-journal-text"></i> Logs Super Admin récents</h5>
        </div>
        <div class="card-body">
            <?php if (empty($logs)): ?>
                <p class="text-muted mb-0">Aucune action enregistrée</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Utilisateur</th>
                                <th>Action</th>
                                <th>Détails</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="text-muted small"><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($log['username'] ?? 'Système') ?></td>
                                    <td><code class="small"><?= htmlspecialchars($log['action']) ?></code></td>
                                    <td class="text-muted small"><?= htmlspecialchars($log['details'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Backup Modal -->
<div class="modal fade" id="backupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="super_admin_actions.php" method="POST">
                <input type="hidden" name="action" value="backup_db">
                <div class="modal-header">
                    <h5 class="modal-title">Créer une sauvegarde</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Description (optionnel)</label>
                        <input type="text" name="description" class="form-control" placeholder="Ex: Backup avant mise à jour">
                    </div>
                    <div class="alert alert-info small">
                        <i class="bi bi-info-circle"></i> La sauvegarde sera créée dans le dossier <code>backups/</code>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-download"></i> Créer le backup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Modal -->
<div class="modal fade" id="resetModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-danger">
            <form action="super_admin_actions.php" method="POST">
                <input type="hidden" name="action" value="reset_app">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle-fill"></i> Réinitialisation Application
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <strong>ATTENTION!</strong> Cette action va:
                        <ul class="mb-0 mt-2">
                            <li>Supprimer toutes les données actuelles</li>
                            <li>Réinitialiser aux données de démonstration</li>
                            <li>Créer un backup automatique avant la réinitialisation</li>
                        </ul>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tapez <strong>CONFIRMER</strong> pour continuer</label>
                        <input type="text" name="confirm" class="form-control" required autocomplete="off">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-arrow-clockwise"></i> Réinitialiser
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cleanup Modal -->
<div class="modal fade" id="cleanupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="super_admin_actions.php" method="POST">
                <input type="hidden" name="action" value="cleanup_old_data">
                <div class="modal-header">
                    <h5 class="modal-title">Nettoyage des données</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Supprimer les données de plus de:</p>
                    <select name="days" class="form-select">
                        <option value="30">30 jours</option>
                        <option value="60">60 jours</option>
                        <option value="90" selected>90 jours</option>
                        <option value="180">180 jours</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-broom-fill"></i> Nettoyer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>

<?php
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';

if (!(isset($_SESSION['is_super_admin']) && (int)$_SESSION['is_super_admin'] === 1) && $role !== 'Concepteur') {
    header('Location: dashboard.php?error=Acces refuse');
    exit;
}

function mgmt_table_exists(PDO $pdo, $table_name) {
    $stmt = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1");
    $stmt->execute([$table_name]);
    return (bool)$stmt->fetchColumn();
}
function mgmt_column_exists(PDO $pdo, $table_name, $column_name) {
    $stmt = $pdo->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1");
    $stmt->execute([$table_name, $column_name]);
    return (bool)$stmt->fetchColumn();
}
function ensure_saas_school_settings_table(PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS saas_school_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ecole_id INT NOT NULL,
        plan_name VARCHAR(50) NOT NULL DEFAULT 'Starter',
        max_eleves INT NOT NULL DEFAULT 500,
        max_admins INT NOT NULL DEFAULT 3,
        max_enseignants INT NOT NULL DEFAULT 50,
        storage_quota_mb INT NOT NULL DEFAULT 1024,
        subscription_status VARCHAR(30) NOT NULL DEFAULT 'active',
        trial_ends_at DATE NULL,
        subscription_ends_at DATE NULL,
        notes TEXT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_saas_school_settings_ecole (ecole_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

$msg = $_GET['success'] ?? '';
$err = $_GET['error'] ?? '';
$open_modal = trim($_GET['open'] ?? '');
$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$plan = trim($_GET['plan'] ?? '');

$schools_enabled = false;
$schools = [];
$stats = ['schools'=>0,'active'=>0,'inactive'=>0,'suspended'=>0,'admins'=>0,'students'=>0];

try {
    if (mgmt_table_exists($pdo, 'ecoles')) {
        ensure_saas_school_settings_table($pdo);
        $schools_enabled = true;
        $stats['schools'] = (int)$pdo->query("SELECT COUNT(*) FROM ecoles")->fetchColumn();
        $stats['active'] = (int)$pdo->query("SELECT COUNT(*) FROM ecoles WHERE actif = 1")->fetchColumn();
        $stats['inactive'] = max(0, $stats['schools'] - $stats['active']);
        $stats['suspended'] = (int)$pdo->query("SELECT COUNT(*) FROM saas_school_settings WHERE subscription_status='suspended'")->fetchColumn();
        if (mgmt_column_exists($pdo, 'utilisateurs', 'ecole_id')) {
            $stats['admins'] = (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='Administrateur' AND ecole_id IS NOT NULL")->fetchColumn();
        }
        if (mgmt_column_exists($pdo, 'eleves', 'ecole_id')) {
            $stats['students'] = (int)$pdo->query("SELECT COUNT(*) FROM eleves WHERE ecole_id IS NOT NULL")->fetchColumn();
        }

        $phoneField = 'NULL';
        $emailField = 'NULL';
        if (mgmt_table_exists($pdo, 'ecole_info')) {
            if (mgmt_column_exists($pdo, 'ecole_info', 'telephone')) $phoneField = 'ei.telephone';
            if (mgmt_column_exists($pdo, 'ecole_info', 'contact_email')) $emailField = 'ei.contact_email';
            elseif (mgmt_column_exists($pdo, 'ecole_info', 'email')) $emailField = 'ei.email';
        }

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = "(e.nom LIKE ? OR e.code LIKE ? OR e.ville LIKE ?)";
            $like = "%$q%";
            $params = [$like, $like, $like];
        }
        if ($status === 'active') $where[] = "e.actif = 1";
        if ($status === 'inactive') $where[] = "e.actif = 0";
        if ($status === 'suspended') $where[] = "ss.subscription_status = 'suspended'";
        if ($plan !== '') { $where[] = "COALESCE(ss.plan_name,'Starter') = ?"; $params[] = $plan; }

        $sql = "SELECT e.id, e.code, e.nom, e.ville, e.actif,
            COALESCE(MAX($phoneField),'') AS telephone,
            COALESCE(MAX($emailField),'') AS contact_email,
            COALESCE(ss.plan_name,'Starter') AS plan_name,
            COALESCE(ss.subscription_status,'active') AS subscription_status,
            COALESCE(ss.max_eleves,500) AS max_eleves,
            COALESCE(ss.max_admins,3) AS max_admins,
            COALESCE(ss.max_enseignants,50) AS max_enseignants,
            COALESCE(ss.storage_quota_mb,1024) AS storage_quota_mb,
            ss.trial_ends_at, ss.subscription_ends_at, ss.notes,
            COUNT(DISTINCT CASE WHEN u.role='Administrateur' THEN u.id END) AS admins_count,
            COUNT(DISTINCT el.id) AS students_count,
            COUNT(DISTINCT c.id) AS classes_count,
            COUNT(DISTINCT ens.id) AS teachers_count
            FROM ecoles e
            LEFT JOIN saas_school_settings ss ON ss.ecole_id=e.id
            LEFT JOIN ecole_info ei ON ei.ecole_id=e.id
            LEFT JOIN utilisateurs u ON u.ecole_id=e.id
            LEFT JOIN eleves el ON el.ecole_id=e.id
            LEFT JOIN classes c ON c.ecole_id=e.id
            LEFT JOIN enseignants ens ON ens.ecole_id=e.id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY e.id,e.code,e.nom,e.ville,e.actif,ss.plan_name,ss.subscription_status,ss.max_eleves,ss.max_admins,ss.max_enseignants,ss.storage_quota_mb,ss.trial_ends_at,ss.subscription_ends_at,ss.notes
            ORDER BY e.actif DESC,e.nom ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $schools = $stmt->fetchAll();
    }
} catch (Exception $e) { $err = $err ?: $e->getMessage(); }

$page_title = 'Gestion SaaS des Ecoles';
include 'templates/header.php';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h2 class="mb-0"><i class="bi bi-buildings text-primary me-2"></i>Gestion SaaS des Ecoles</h2></div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createSchoolModal">Inscrire une ecole</button>
            <a href="super_admin_maintenance.php" class="btn btn-outline-secondary btn-sm">Retour maintenance</a>
        </div>
    </div>
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <?php if (!$schools_enabled): ?>
        <div class="alert alert-warning">Mode multi-ecole non actif.</div>
    <?php else: ?>
        <div class="row g-2 mb-3">
            <div class="col-md-2"><div class="card"><div class="card-body py-2"><small>Ecoles</small><h5><?= (int)$stats['schools'] ?></h5></div></div></div>
            <div class="col-md-2"><div class="card"><div class="card-body py-2"><small>Actives</small><h5 class="text-success"><?= (int)$stats['active'] ?></h5></div></div></div>
            <div class="col-md-2"><div class="card"><div class="card-body py-2"><small>Inactives</small><h5><?= (int)$stats['inactive'] ?></h5></div></div></div>
            <div class="col-md-2"><div class="card"><div class="card-body py-2"><small>Suspendues</small><h5 class="text-danger"><?= (int)$stats['suspended'] ?></h5></div></div></div>
            <div class="col-md-2"><div class="card"><div class="card-body py-2"><small>Admins</small><h5><?= (int)$stats['admins'] ?></h5></div></div></div>
            <div class="col-md-2"><div class="card"><div class="card-body py-2"><small>Eleves</small><h5><?= (int)$stats['students'] ?></h5></div></div></div>
        </div>

        <div class="card border-0 shadow-sm mb-3"><div class="card-body">
            <form method="GET" class="row g-2">
                <!-- No CSRF needed for GET search, but added for consistency if needed later -->
                <div class="col-md-5"><input type="text" name="q" class="form-control" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher ecole/code/ville"></div>
                <div class="col-md-2"><select name="status" class="form-select"><option value="">Tous statuts</option><option value="active" <?= $status==='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $status==='inactive'?'selected':'' ?>>Inactive</option><option value="suspended" <?= $status==='suspended'?'selected':'' ?>>Suspendue</option></select></div>
                <div class="col-md-2"><select name="plan" class="form-select"><option value="">Tous plans</option><option value="Starter" <?= $plan==='Starter'?'selected':'' ?>>Starter</option><option value="Pro" <?= $plan==='Pro'?'selected':'' ?>>Pro</option><option value="Enterprise" <?= $plan==='Enterprise'?'selected':'' ?>>Enterprise</option></select></div>
                <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary w-100">Filtrer</button><a href="ecoles_management.php" class="btn btn-outline-secondary w-100">Reset</a></div>
            </form>
        </div></div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Ecole</th><th>Plan</th><th>Stats</th><th>Quotas</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if (empty($schools)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Aucune ecole.</td></tr>
                    <?php else: foreach ($schools as $s): ?>
                        <?php
                            $today = date('Y-m-d');
                            $trial_ended = ((string)$s['subscription_status'] === 'trial' && !empty($s['trial_ends_at']) && (string)$s['trial_ends_at'] < $today);
                            $subscription_expired = ((string)$s['subscription_status'] === 'expired') || (!empty($s['subscription_ends_at']) && (string)$s['subscription_ends_at'] < $today);
                            $needs_upgrade = $trial_ended || $subscription_expired;
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($s['nom']) ?></div>
                                <small class="text-muted"><code><?= htmlspecialchars($s['code'] ?? '-') ?></code> | <?= htmlspecialchars($s['ville'] ?? '-') ?></small><br>
                                <small class="text-muted"><?= htmlspecialchars(trim(($s['telephone'] ?? '') . ' ' . ($s['contact_email'] ?? ''))) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?= htmlspecialchars($s['plan_name']) ?></span>
                                <span class="badge bg-<?= ($s['subscription_status']==='suspended'||$s['subscription_status']==='expired')?'danger':(($s['subscription_status']==='trial')?'warning':'success') ?>"><?= htmlspecialchars($s['subscription_status']) ?></span>
                                <?php if ($needs_upgrade): ?>
                                    <div class="small text-danger mt-1 fw-semibold">Periode d'essai terminee ou abonnement expire.</div>
                                    <button class="btn btn-sm btn-danger mt-1 btn-edit-saas"
                                        data-bs-toggle="modal"
                                        data-bs-target="#saasSettingsModal"
                                        data-school-id="<?= (int)$s['id'] ?>"
                                        data-school-name="<?= htmlspecialchars($s['nom'], ENT_QUOTES) ?>"
                                        data-plan-name="<?= htmlspecialchars($s['plan_name'], ENT_QUOTES) ?>"
                                        data-subscription-status="<?= htmlspecialchars($s['subscription_status'], ENT_QUOTES) ?>"
                                        data-max-eleves="<?= (int)$s['max_eleves'] ?>"
                                        data-max-admins="<?= (int)$s['max_admins'] ?>"
                                        data-max-enseignants="<?= (int)$s['max_enseignants'] ?>"
                                        data-storage-quota-mb="<?= (int)$s['storage_quota_mb'] ?>"
                                        data-trial-ends-at="<?= htmlspecialchars((string)$s['trial_ends_at'], ENT_QUOTES) ?>"
                                        data-subscription-ends-at="<?= htmlspecialchars((string)$s['subscription_ends_at'], ENT_QUOTES) ?>"
                                        data-notes="<?= htmlspecialchars((string)$s['notes'], ENT_QUOTES) ?>"
                                    >Mettre a jour</button>
                                <?php endif; ?>
                            </td>
                            <td><small>Admins: <?= (int)$s['admins_count'] ?> | Eleves: <?= (int)$s['students_count'] ?><br>Classes: <?= (int)$s['classes_count'] ?> | Enseignants: <?= (int)$s['teachers_count'] ?></small></td>
                            <td><small>Eleves <?= (int)$s['students_count'] ?>/<?= (int)$s['max_eleves'] ?><br>Admins <?= (int)$s['admins_count'] ?>/<?= (int)$s['max_admins'] ?><br>Stockage <?= (int)$s['storage_quota_mb'] ?>MB</small></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <form method="POST" action="ecoles_management_actions.php"><?php csrf_field(); ?><input type="hidden" name="action" value="toggle_school_status"><input type="hidden" name="school_id" value="<?= (int)$s['id'] ?>"><button class="btn btn-sm <?= (int)$s['actif']===1 ? 'btn-outline-danger':'btn-outline-success' ?>"><?= (int)$s['actif']===1 ? 'Desactiver':'Activer' ?></button></form>
                                    <button class="btn btn-sm btn-outline-primary btn-edit-saas" data-bs-toggle="modal" data-bs-target="#saasSettingsModal" data-school-id="<?= (int)$s['id'] ?>" data-school-name="<?= htmlspecialchars($s['nom'], ENT_QUOTES) ?>" data-plan-name="<?= htmlspecialchars($s['plan_name'], ENT_QUOTES) ?>" data-subscription-status="<?= htmlspecialchars($s['subscription_status'], ENT_QUOTES) ?>" data-max-eleves="<?= (int)$s['max_eleves'] ?>" data-max-admins="<?= (int)$s['max_admins'] ?>" data-max-enseignants="<?= (int)$s['max_enseignants'] ?>" data-storage-quota-mb="<?= (int)$s['storage_quota_mb'] ?>" data-trial-ends-at="<?= htmlspecialchars((string)$s['trial_ends_at'], ENT_QUOTES) ?>" data-subscription-ends-at="<?= htmlspecialchars((string)$s['subscription_ends_at'], ENT_QUOTES) ?>" data-notes="<?= htmlspecialchars((string)$s['notes'], ENT_QUOTES) ?>">Plan/Quota</button>
                                    <button class="btn btn-sm btn-outline-dark btn-create-admin" data-bs-toggle="modal" data-bs-target="#createAdminModal" data-school-id="<?= (int)$s['id'] ?>" data-school-name="<?= htmlspecialchars($s['nom'], ENT_QUOTES) ?>" <?= (((int)$s['actif'] !== 1) || in_array((string)$s['subscription_status'], ['suspended','expired'], true) || ((int)$s['admins_count'] >= (int)$s['max_admins'])) ? 'disabled title="Action indisponible (statut ou quota)"' : '' ?>>Ajouter admin</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="createSchoolModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <form method="POST" action="ecoles_management_actions.php">
        <?php csrf_field(); ?>
        <input type="hidden" name="action" value="create_school">
        <div class="modal-header"><h5 class="modal-title">Nouvelle ecole inscrite</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-2">
                <div class="col-md-8"><label class="form-label">Nom ecole</label><input type="text" name="nom_ecole" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Ville</label><input type="text" name="ville" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Telephone</label><input type="text" name="telephone" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Email contact</label><input type="email" name="contact_email" class="form-control"></div>
            </div>
            <hr>
            <div class="row g-2">
                <div class="col-12"><small class="text-muted">Creation admin ecole (optionnelle)</small></div>
                <div class="col-md-4"><label class="form-label">Identifiant</label><input type="text" name="admin_username" class="form-control"></div>
                <div class="col-md-4"><label class="form-label">Email admin</label><input type="email" name="admin_email" class="form-control"></div>
                <div class="col-md-4"><label class="form-label">Mot de passe</label><input type="password" name="admin_password" class="form-control" minlength="8"></div>
                <div class="col-md-4"><label class="form-label">Confirmer mot de passe</label><input type="password" name="admin_password_confirm" class="form-control" minlength="8"></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Creer</button></div>
    </form>
</div></div></div>

<div class="modal fade" id="saasSettingsModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <form method="POST" action="ecoles_management_actions.php">
    <?php csrf_field(); ?>
    <input type="hidden" name="action" value="save_saas_settings"><input type="hidden" name="school_id" id="saas_school_id">
    <div class="modal-header"><h5 class="modal-title">Parametres SaaS - <span id="saas_school_name"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row g-2">
        <div class="col-md-4"><label class="form-label">Plan</label><select name="plan_name" id="saas_plan_name" class="form-select"><option>Starter</option><option>Pro</option><option>Enterprise</option></select></div>
        <div class="col-md-4"><label class="form-label">Statut</label><select name="subscription_status" id="saas_subscription_status" class="form-select"><option value="active">active</option><option value="trial">trial</option><option value="suspended">suspended</option><option value="expired">expired</option></select></div>
        <div class="col-md-4"><label class="form-label">Stockage MB</label><input type="number" min="0" name="storage_quota_mb" id="saas_storage_quota_mb" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Max eleves</label><input type="number" min="0" name="max_eleves" id="saas_max_eleves" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Max admins</label><input type="number" min="0" name="max_admins" id="saas_max_admins" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Max enseignants</label><input type="number" min="0" name="max_enseignants" id="saas_max_enseignants" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Fin trial</label><input type="date" name="trial_ends_at" id="saas_trial_ends_at" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Fin abonnement</label><input type="date" name="subscription_ends_at" id="saas_subscription_ends_at" class="form-control"></div>
        <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" id="saas_notes" class="form-control" rows="2"></textarea></div>
    </div></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>
</div></div></div>

<div class="modal fade" id="createAdminModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form method="POST" action="ecoles_management_actions.php">
    <?php csrf_field(); ?>
    <input type="hidden" name="action" value="create_school_admin"><input type="hidden" name="school_id" id="admin_school_id">
    <div class="modal-header"><h5 class="modal-title">Nouvel admin - <span id="admin_school_name"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label">Identifiant</label><input type="text" name="username" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">Email (optionnel)</label><input type="email" name="email" class="form-control"></div>
        <div class="mb-2"><label class="form-label">Mot de passe</label><input type="password" name="password" class="form-control" required minlength="8"></div>
        <div class="mb-0"><label class="form-label">Confirmer</label><input type="password" name="confirm_password" class="form-control" required minlength="8"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-dark">Creer</button></div>
    </form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit-saas').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('saas_school_id').value = b.dataset.schoolId || '';
            document.getElementById('saas_school_name').textContent = b.dataset.schoolName || '';
            document.getElementById('saas_plan_name').value = b.dataset.planName || 'Starter';
            document.getElementById('saas_subscription_status').value = b.dataset.subscriptionStatus || 'active';
            document.getElementById('saas_max_eleves').value = b.dataset.maxEleves || 500;
            document.getElementById('saas_max_admins').value = b.dataset.maxAdmins || 3;
            document.getElementById('saas_max_enseignants').value = b.dataset.maxEnseignants || 50;
            document.getElementById('saas_storage_quota_mb').value = b.dataset.storageQuotaMb || 1024;
            document.getElementById('saas_trial_ends_at').value = b.dataset.trialEndsAt || '';
            document.getElementById('saas_subscription_ends_at').value = b.dataset.subscriptionEndsAt || '';
            document.getElementById('saas_notes').value = b.dataset.notes || '';
        });
    });
    document.querySelectorAll('.btn-create-admin').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('admin_school_id').value = b.dataset.schoolId || '';
            document.getElementById('admin_school_name').textContent = b.dataset.schoolName || '';
        });
    });

    <?php if ($open_modal === 'create_school'): ?>
    var createSchoolModal = document.getElementById('createSchoolModal');
    if (createSchoolModal && window.bootstrap) {
        new bootstrap.Modal(createSchoolModal).show();
    }
    <?php endif; ?>
});
</script>
<?php include 'templates/footer.php'; ?>

<?php
/**
 * Configure Super Admin Access
 * This script restricts Super Admin status to designated technical accounts only
 */

session_start();
require 'config/db.php';

// Security check - must be logged in
if (!isset($_SESSION['user_id'])) {
    die("Vous devez être connecté pour accéder à cette page.");
}

$executed = false;
$message = '';
$current_super_admins = [];

// Get current Super Admins
$stmt = $pdo->query("SELECT id, username, role, is_super_admin FROM utilisateurs ORDER BY is_super_admin DESC, role");
$all_users = $stmt->fetchAll();

foreach ($all_users as $user) {
    if ($user['is_super_admin'] == 1) {
        $current_super_admins[] = $user;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['execute'])) {
    $selected_username = $_POST['super_admin_username'] ?? '';
    
    if (empty($selected_username)) {
        $message = "<div class='alert alert-danger'>Veuillez sélectionner un compte Super Admin.</div>";
    } else {
        try {
            // Step 1: Remove Super Admin from everyone
            $pdo->exec("UPDATE utilisateurs SET is_super_admin = 0");
            
            // Step 2: Grant Super Admin to selected user
            $stmt = $pdo->prepare("UPDATE utilisateurs SET is_super_admin = 1 WHERE username = ?");
            $stmt->execute([$selected_username]);
            
            $executed = true;
            $message = "<div class='alert alert-success'><strong>✓ Succès!</strong> Le statut Super Admin a été configuré.<br>Seul <strong>$selected_username</strong> a maintenant accès au module de maintenance.</div>";
            
            // Refresh current super admins
            $stmt = $pdo->query("SELECT id, username, role, is_super_admin FROM utilisateurs WHERE is_super_admin = 1");
            $current_super_admins = $stmt->fetchAll();
            
        } catch (Exception $e) {
            $message = "<div class='alert alert-danger'>Erreur: " . $e->getMessage() . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Configuration Super Admin</title>
    <link rel="stylesheet" href="public/css/bootstrap.min.css">
    <link rel="stylesheet" href="public/css/app-theme.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; padding: 20px; }
        .container { max-width: 900px; }
        .card { margin-bottom: 20px; }
        .user-card { border-left: 4px solid #6c757d; }
        .user-card.super-admin { border-left-color: #dc3545; background: #fff5f5; }
        .badge-super { background: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h3 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Configuration Super Admin</h3>
            </div>
            <div class="card-body">
                <?php echo $message; ?>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Important:</strong> Le statut Super Admin donne accès au module de maintenance système (backups, réinitialisation, etc.). 
                    Réservez-le uniquement aux comptes techniques de confiance.
                </div>

                <h5 class="mb-3">État Actuel</h5>
                
                <?php if (empty($current_super_admins)): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Aucun Super Admin configuré! Vous devez en désigner un.
                    </div>
                <?php else: ?>
                    <div class="mb-4">
                        <?php foreach ($current_super_admins as $sa): ?>
                            <div class="card user-card super-admin mb-2">
                                <div class="card-body py-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-user-shield text-danger me-2"></i>
                                            <strong><?php echo htmlspecialchars($sa['username']); ?></strong>
                                            <span class="badge bg-secondary ms-2"><?php echo htmlspecialchars($sa['role']); ?></span>
                                        </div>
                                        <span class="badge badge-super">SUPER ADMIN</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <hr>

                <h5 class="mb-3">Configurer le Super Admin</h5>
                
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Sélectionnez le compte qui aura accès au module de maintenance:</label>
                        <select name="super_admin_username" class="form-select" required>
                            <option value="">-- Choisir un compte --</option>
                            <?php foreach ($all_users as $user): ?>
                                <?php 
                                $selected = ($user['is_super_admin'] == 1) ? 'selected' : '';
                                $icon = ($user['role'] === 'Concepteur') ? '👨‍💻' : (($user['role'] === 'Administrateur') ? '👔' : '👨‍🏫');
                                ?>
                                <option value="<?php echo htmlspecialchars($user['username']); ?>" <?php echo $selected; ?>>
                                    <?php echo $icon; ?> <?php echo htmlspecialchars($user['username']); ?> 
                                    (<?php echo htmlspecialchars($user['role']); ?>)
                                    <?php echo ($user['is_super_admin'] == 1) ? ' ⭐ ACTUEL' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">
                            Tous les autres comptes perdront le statut Super Admin.
                        </small>
                    </div>

                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Attention:</strong> Cette action va:
                        <ul class="mb-0 mt-2">
                            <li>Retirer le statut Super Admin de TOUS les utilisateurs</li>
                            <li>L'accorder UNIQUEMENT au compte sélectionné</li>
                            <li>Cacher le bouton de maintenance pour tous les autres</li>
                        </ul>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" name="execute" class="btn btn-danger">
                            <i class="fas fa-shield-alt me-2"></i>Configurer le Super Admin
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Retour au Dashboard
                        </a>
                    </div>
                </form>

                <?php if ($executed): ?>
                    <div class="alert alert-success mt-4">
                        <h5><i class="fas fa-check-circle me-2"></i>Configuration Terminée!</h5>
                        <p class="mb-2">Prochaines étapes:</p>
                        <ol class="mb-0">
                            <li>Déconnectez-vous de votre session actuelle</li>
                            <li>Reconnectez-vous avec le compte configuré</li>
                            <li>Le bouton engrenage rouge apparaîtra en bas à droite</li>
                        </ol>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-users me-2"></i>Tous les Utilisateurs</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Rôle</th>
                                <th>Super Admin</th>
                                <th>Accès Maintenance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_users as $user): ?>
                                <tr class="<?php echo ($user['is_super_admin'] == 1) ? 'table-danger' : ''; ?>">
                                    <td>
                                        <i class="fas fa-user me-1"></i>
                                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($user['role']); ?></span>
                                    </td>
                                    <td>
                                        <?php if ($user['is_super_admin'] == 1): ?>
                                            <span class="badge bg-danger">OUI</span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark">Non</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['is_super_admin'] == 1): ?>
                                            <i class="fas fa-check-circle text-success"></i> Oui
                                        <?php else: ?>
                                            <i class="fas fa-times-circle text-muted"></i> Non
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

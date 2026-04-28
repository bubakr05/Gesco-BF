<?php
/**
 * Create School Admin User
 * Allows Super Admin to create restricted Administrator accounts
 */
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';

// Security: Only Super Admins can access
if (!isset($_SESSION['is_super_admin']) || $_SESSION['is_super_admin'] != 1) {
    header('Location: dashboard.php?error=Accès refusé');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($username) || empty($password)) {
        $message = "<div class='alert alert-danger'>Veuillez remplir tous les champs.</div>";
    } elseif ($password !== $confirm_password) {
        $message = "<div class='alert alert-danger'>Les mots de passe ne correspondent pas.</div>";
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ?");
        $stmt->execute([$username]);
        
        if ($stmt->fetch()) {
             $message = "<div class='alert alert-warning'>Cet utilisateur existe déjà.</div>";
        } else {
            try {
                $ecole_id_current = (int)($_SESSION['ecole_id'] ?? 1);
                if (function_exists('table_has_column') && table_has_column($pdo, 'saas_school_settings', 'ecole_id')) {
                    $stmt_lim = $pdo->prepare("
                        SELECT COALESCE(max_admins, 3) AS max_admins,
                               COALESCE(subscription_status, 'active') AS subscription_status
                        FROM saas_school_settings
                        WHERE ecole_id = ?
                        LIMIT 1
                    ");
                    $stmt_lim->execute([$ecole_id_current]);
                    $lim = $stmt_lim->fetch();
                    if ($lim && in_array((string)$lim['subscription_status'], ['suspended', 'expired'], true)) {
                        throw new Exception("Ajout admin bloque: abonnement " . $lim['subscription_status'] . ".");
                    }
                    if ($lim && function_exists('table_has_column') && table_has_column($pdo, 'utilisateurs', 'ecole_id')) {
                        $stmt_cnt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE role = 'Administrateur' AND ecole_id = ?");
                        $stmt_cnt->execute([$ecole_id_current]);
                        $admin_count = (int)$stmt_cnt->fetchColumn();
                        $max_admins = (int)$lim['max_admins'];
                        if ($admin_count >= $max_admins) {
                            throw new Exception("Quota admins atteint ($admin_count/$max_admins).");
                        }
                    }
                }

                // Create the user
                // Role: Administrateur
                // is_super_admin: 0 (CRITICAL: This ensures no maintenance access)
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                if (function_exists('table_has_column') && table_has_column($pdo, 'utilisateurs', 'ecole_id')) {
                    $stmt = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role, is_super_admin, ecole_id) VALUES (?, ?, 'Administrateur', 0, ?)");
                    $stmt->execute([$username, $hashed_password, $ecole_id_current]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role, is_super_admin) VALUES (?, ?, 'Administrateur', 0)");
                    $stmt->execute([$username, $hashed_password]);
                }
                
                $message = "<div class='alert alert-success'>
                                <h4><i class='fas fa-check-circle'></i> Compte Créé !</h4>
                                <p>L'utilisateur <strong>" . htmlspecialchars($username) . "</strong> a été créé avec le rôle <strong>Administrateur</strong>.</p>
                                <hr>
                                <p class='mb-0 small'><i class='fas fa-shield-alt text-success'></i> Ce profil a accès à la gestion de l'école mais <strong>PAS</strong> au module de maintenance technique.</p>
                            </div>";
                            
                log_action('CREATE_USER', "Created School Admin: $username");
                
            } catch (Exception $e) {
                $message = "<div class='alert alert-danger'>Erreur: " . $e->getMessage() . "</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer Responsable École - Super Admin</title>
    <link rel="stylesheet" href="public/css/bootstrap.min.css">
    <link rel="stylesheet" href="public/css/app-theme.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .card { border: none; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1); border-radius: 10px; }
        .card-header { background: #343a40; color: white; border-radius: 10px 10px 0 0 !important; }
        .form-control { border-radius: 8px; padding: 10px 15px; }
        .btn-create { border-radius: 8px; padding: 10px 20px; font-weight: 600; letter-spacing: 0.5px; }
    </style>
</head>
<body class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <a href="super_admin_maintenance.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Retour Maintenance
                    </a>
                </div>
                
                <?php echo $message; ?>

                <div class="card">
                    <div class="card-header py-3">
                        <h4 class="mb-0 text-center"><i class="fas fa-user-tie me-2"></i>Nouveau Responsable École</h4>
                    </div>
                    <div class="card-body p-4">
                         <div class="alert alert-info small mb-4">
                            <i class="fas fa-info-circle me-2"></i>
                            Ce formulaire crée un compte <strong>Administrateur</strong> standard.<br>
                            Il aura accès aux modules de gestion (Élèves, Finances, Notes...) mais <strong>AUCUN accès</strong> à la maintenance système ou aux sauvegardes.
                        </div>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Nom d'utilisateur</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-user"></i></span>
                                    <input type="text" name="username" class="form-control" required placeholder="Ex: directeur">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="password" class="form-control" required placeholder="••••••••">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">Confirmer le mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="confirm_password" class="form-control" required placeholder="••••••••">
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-create">
                                    <i class="fas fa-plus-circle me-2"></i>Créer le Profil Responsable
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

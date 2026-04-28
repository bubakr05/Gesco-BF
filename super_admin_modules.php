<?php
/**
 * Super Admin - Gestion des Modules
 * Permet d'activer/désactiver les modules pour les administrateurs
 */
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';

// Sécurité : Seul le Super Admin peut accéder
if (!isset($_SESSION['is_super_admin']) || $_SESSION['is_super_admin'] != 1) {
    header('Location: dashboard.php?error=Accès refusé. Réservé au Super Admin.');
    exit;
}

// Traitement du formulaire
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_modules'])) {
    try {
        // 1. D'abord on désactive tout (pour gérer les cases non cochées)
        $pdo->exec("UPDATE app_modules SET enabled_for_admin = 0");
        
        // 2. On active ceux qui sont cochés
        if (isset($_POST['modules']) && is_array($_POST['modules'])) {
            $stmt = $pdo->prepare("UPDATE app_modules SET enabled_for_admin = 1 WHERE module_code = ?");
            foreach ($_POST['modules'] as $code) {
                $stmt->execute([$code]);
            }
        }
        
        log_action('UPDATE_MODULES_CONFIG', 'Admin Access Updated');
        $message = "<div class='alert alert-success'>✅ Configuration des modules mise à jour avec succès!</div>";
    } catch (Exception $e) {
        $message = "<div class='alert alert-danger'>❌ Erreur: " . $e->getMessage() . "</div>";
    }
}

// Récupération des modules
// Récupération des modules
// Note: PDO::FETCH_GROUP groupe par la première colonne (ici category)
$stmt = $pdo->query("SELECT category, module_code, module_name, description, icon, route, enabled_for_admin, display_order FROM app_modules ORDER BY category, display_order");
$modules = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Modules - Super Admin</title>
    <link rel="stylesheet" href="public/css/bootstrap.min.css">
    <link rel="stylesheet" href="public/css/app-theme.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="public/css/super_admin.css">
    <style>
        .module-card { transition: all 0.3s ease; }
        .module-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .form-check-input:checked { background-color: #198754; border-color: #198754; }
        .category-header { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px; color: #6c757d; text-transform: uppercase; font-size: 0.9rem; font-weight: bold; letter-spacing: 1px; }
    </style>
</head>
<body class="bg-light">
    
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="fw-bold text-dark"><i class="fas fa-cubes text-primary me-2"></i>Gestion des Modules</h1>
                <p class="text-muted">Activez ou désactivez les fonctionnalités pour les Administrateurs.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Retour</a>
        </div>

        <?php echo $message; ?>

        <div class="alert alert-info border-0 shadow-sm d-flex align-items-center">
            <i class="fas fa-info-circle fs-4 text-info me-3"></i>
            <div>
                <strong>Information :</strong> Les modifications affectent uniquement les utilisateurs ayant le rôle <strong>Administrateur</strong>.
                <br>Le Super Admin et le Concepteur conservent toujours l'accès à tous les modules.
            </div>
        </div>

        <form method="post" action="">
            <div class="row g-4">
                <?php 
                $categories = [
                    'core' => 'Modules Principaux', 
                    'academic' => 'Gestion Académique', 
                    'finance' => 'Finance & Comptabilité',
                    'reports' => 'Rapports & Analyses',
                    'tools' => 'Outils & Planning',
                    'admin' => 'Administration Système'
                ];
                
                foreach ($categories as $cat_key => $cat_name): 
                    if (!isset($modules[$cat_key])) continue;
                ?>
                <div class="col-12">
                    <h5 class="category-header mt-3">
                        <?php echo $cat_name; ?>
                    </h5>
                    <div class="row g-3">
                        <?php foreach ($modules[$cat_key] as $mod): ?>
                        <div class="col-md-4 col-lg-3">
                            <label class="card h-100 border-0 shadow-sm module-card cursor-pointer">
                                <div class="card-body d-flex align-items-center">
                                    <div class="form-check form-switch me-3">
                                        <input class="form-check-input fs-4" type="checkbox" name="modules[]" 
                                               value="<?php echo $mod['module_code']; ?>" 
                                               <?php echo ($mod['enabled_for_admin'] == 1) ? 'checked' : ''; ?>>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center mb-1">
                                            <i class="fas <?php echo $mod['icon']; ?> text-secondary me-2"></i>
                                            <span class="fw-bold text-dark"><?php echo $mod['module_name']; ?></span>
                                        </div>
                                        <small class="text-muted d-block lh-sm" style="font-size: 0.8rem;">
                                            <?php echo $mod['description']; ?>
                                        </small>
                                    </div>
                                </div>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="fixed-bottom bg-white border-top shadow-lg p-3">
                <div class="container d-flex justify-content-between align-items-center">
                    <span class="text-muted small"><i class="fas fa-shield-alt"></i> Zone Super Admin</span>
                    <button type="submit" name="update_modules" class="btn btn-primary btn-lg fw-bold px-5">
                        <i class="fas fa-save me-2"></i>Enregistrer les modifications
                    </button>
                </div>
            </div>
        </form>
        <br><br><br>
    </div>

    <script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

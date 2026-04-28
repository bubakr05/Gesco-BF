<?php
session_start();
require 'config/db.php';

// Force super admin status for testing
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT is_super_admin FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $is_super_admin = $stmt->fetchColumn();
    $_SESSION['is_super_admin'] = $is_super_admin;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Bouton Super Admin</title>
    <link rel="stylesheet" href="public/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/super_admin.css">
    <style>
        body { padding: 20px; background: #f5f5f5; }
        .info-box { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .ok { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Test du Bouton Super Admin</h1>
        
        <div class="info-box">
            <h3>État de la session:</h3>
            <?php if (isset($_SESSION['user_id'])): ?>
                <p class="ok">✓ Connecté en tant que: <strong><?= htmlspecialchars($_SESSION['username'] ?? '') ?></strong></p>
                <p>Rôle: <code><?= htmlspecialchars($_SESSION['role'] ?? '') ?></code></p>
                <p>is_super_admin dans session: <code><?= htmlspecialchars(var_export($_SESSION['is_super_admin'] ?? 'NON DÉFINI', true)) ?></code></p>
                
                <?php
                $stmt = $pdo->prepare("SELECT is_super_admin FROM utilisateurs WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $db_value = $stmt->fetchColumn();
                ?>
                <p>is_super_admin dans DB: <code><?= var_export($db_value, true) ?></code></p>
                
                <?php if ($_SESSION['is_super_admin'] == 1): ?>
                    <p class="ok">✓ Vous ÊTES Super Admin - Le bouton DEVRAIT apparaître</p>
                <?php else: ?>
                    <p class="error">✗ Vous N'ÊTES PAS Super Admin dans la session</p>
                <?php endif; ?>
            <?php else: ?>
                <p class="error">✗ Vous n'êtes pas connecté</p>
            <?php endif; ?>
        </div>
        
        <div class="info-box">
            <h3>Test du code du bouton:</h3>
            <p>Le code ci-dessous devrait afficher le bouton si vous êtes Super Admin:</p>
            
            <div style="background: #f8f9fa; padding: 15px; border-left: 3px solid #007bff; margin: 10px 0;">
                <strong>Code PHP:</strong>
                <pre>&lt;?php if (isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1): ?&gt;</pre>
            </div>
            
            <p><strong>Résultat:</strong></p>
            <?php if (isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1): ?>
                <p class="ok">✓ La condition est VRAIE - Le bouton devrait s'afficher</p>
            <?php else: ?>
                <p class="error">✗ La condition est FAUSSE - Le bouton ne s'affichera pas</p>
                <p>Raison: 
                    <?php if (!isset($_SESSION['is_super_admin'])): ?>
                        La variable $_SESSION['is_super_admin'] n'existe pas
                    <?php elseif ($_SESSION['is_super_admin'] != 1): ?>
                        La valeur est <?= htmlspecialchars(var_export($_SESSION['is_super_admin'], true)) ?> au lieu de 1
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>
        
        <div class="info-box">
            <h3>Affichage du bouton:</h3>
            <p>Si tout fonctionne, vous devriez voir un bouton engrenage rouge en bas à droite de cette page.</p>
            <p style="color: orange;">⚠ Regardez bien en <strong>bas à droite</strong> de votre écran!</p>
        </div>
        
        <div class="info-box" style="background: #e7f3ff;">
            <h3>Actions de correction:</h3>
            
            <?php if (!isset($_SESSION['user_id'])): ?>
                <p>1. <a href="index.php">Connectez-vous d'abord</a></p>
            <?php elseif (!isset($_SESSION['is_super_admin']) || $_SESSION['is_super_admin'] != 1): ?>
                <p>Votre session n'a pas le flag Super Admin. Cliquez ci-dessous pour forcer la mise à jour:</p>
                <form method="post" style="margin-top: 10px;">
                    <button type="submit" name="force_update" class="btn btn-primary">
                        🔄 Forcer la mise à jour de la session
                    </button>
                </form>
                
                <?php
                if (isset($_POST['force_update'])) {
                    $stmt = $pdo->prepare("SELECT is_super_admin FROM utilisateurs WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $is_sa = $stmt->fetchColumn();
                    
                    if ($is_sa == 1) {
                        $_SESSION['is_super_admin'] = 1;
                        echo "<p class='ok' style='margin-top:10px;'>✓ Session mise à jour! Rechargez la page.</p>";
                        echo "<script>setTimeout(function(){ location.reload(); }, 1000);</script>";
                    } else {
                        echo "<p class='error' style='margin-top:10px;'>Votre compte n'est pas Super Admin dans la base.</p>";
                        echo "<p>Exécutez manuellement la commande UPDATE pour cet utilisateur si nécessaire.</p>";
                    }
                }
                ?>
            <?php else: ?>
                <p class="ok">✓ Tout est OK! Le bouton devrait être visible en bas à droite.</p>
                <p>Si vous ne le voyez toujours pas:</p>
                <ol>
                    <li>Videz le cache de votre navigateur (Ctrl+F5)</li>
                    <li>Vérifiez que le fichier <code>public/css/super_admin.css</code> existe</li>
                    <li>Regardez la console du navigateur (F12) pour des erreurs</li>
                </ol>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- BOUTON SUPER ADMIN - COPIE DU CODE DU FOOTER -->
    <?php if (isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1): ?>
    <a href="super_admin_maintenance.php" 
       class="maintenance-footer-btn" 
       data-bs-toggle="tooltip" 
       data-bs-placement="left" 
       title="Maintenance système">
        <i class="bi bi-gear-fill"></i>
    </a>
    <?php endif; ?>
    
    <script src="public/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
</body>
</html>

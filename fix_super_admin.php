<?php
/**
 * Quick Fix - Super Admin Button
 * This script will fix the issue and update your session
 */

session_start();
require 'config/db.php';

echo "<!DOCTYPE html>";
echo "<html><head><title>Fix Super Admin</title>";
echo "<style>body{font-family:Arial;padding:20px;background:#f5f5f5;} .card{background:white;padding:20px;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);margin-bottom:20px;} .ok{color:green;font-weight:bold;} .error{color:red;font-weight:bold;} .warning{color:orange;font-weight:bold;} code{background:#f4f4f4;padding:2px 6px;border-radius:3px;} .btn{display:inline-block;padding:10px 20px;background:#007bff;color:white;text-decoration:none;border-radius:5px;margin-top:10px;}</style>";
echo "</head><body>";

echo "<h1>🔧 Correction Super Admin</h1>";

$fixed = false;
$errors = [];

try {
    // Step 1: Ensure column exists
    echo "<div class='card'>";
    echo "<h2>Étape 1: Vérification de la colonne</h2>";
    
    $stmt = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'is_super_admin'");
    if (!$stmt->fetch()) {
        echo "<p class='warning'>⚠ Colonne manquante, création en cours...</p>";
        $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN is_super_admin TINYINT(1) DEFAULT 0 AFTER role");
        echo "<p class='ok'>✓ Colonne is_super_admin créée!</p>";
        $fixed = true;
    } else {
        echo "<p class='ok'>✓ Colonne is_super_admin existe</p>";
    }
    echo "</div>";
    
    // Step 2: Promote admin user
    echo "<div class='card'>";
    echo "<h2>Étape 2: Promotion de l'utilisateur admin</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE is_super_admin = 1");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        echo "<p class='warning'>⚠ Aucun Super Admin trouvé, promotion en cours...</p>";
        
        // Promote admin user
        $pdo->exec("UPDATE utilisateurs SET is_super_admin = 1 WHERE username = 'admin'");
        
        // Also promote Concepteur if exists
        $pdo->exec("UPDATE utilisateurs SET is_super_admin = 1 WHERE role = 'Concepteur'");
        
        echo "<p class='ok'>✓ Utilisateur(s) promu(s) en Super Admin!</p>";
        $fixed = true;
    } else {
        echo "<p class='ok'>✓ Super Admin(s) configuré(s): $count utilisateur(s)</p>";
    }
    
    // Show who is super admin
    $stmt = $pdo->query("SELECT username, role FROM utilisateurs WHERE is_super_admin = 1");
    $super_admins = $stmt->fetchAll();
    echo "<ul>";
    foreach ($super_admins as $sa) {
        echo "<li><strong>{$sa['username']}</strong> ({$sa['role']})</li>";
    }
    echo "</ul>";
    echo "</div>";
    
    // Step 3: Update current session if logged in
    echo "<div class='card'>";
    echo "<h2>Étape 3: Mise à jour de la session</h2>";
    
    if (isset($_SESSION['user_id'])) {
        echo "<p>Utilisateur connecté: <strong>{$_SESSION['username']}</strong></p>";
        
        // Get fresh data from database
        $stmt = $pdo->prepare("SELECT is_super_admin FROM utilisateurs WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $is_super_admin = $stmt->fetchColumn();
        
        if ($is_super_admin == 1) {
            $_SESSION['is_super_admin'] = 1;
            echo "<p class='ok'>✓ Session mise à jour! Vous êtes maintenant Super Admin</p>";
            echo "<p class='ok'>✓ Le bouton devrait maintenant apparaître!</p>";
            $fixed = true;
        } else {
            echo "<p class='warning'>⚠ Votre compte n'est pas Super Admin dans la base de données</p>";
            echo "<p>Voulez-vous promouvoir votre compte actuel?</p>";
            echo "<form method='post' style='margin-top:10px;'>";
            echo "<input type='hidden' name='promote_me' value='1'>";
            echo "<button type='submit' class='btn'>Oui, me promouvoir en Super Admin</button>";
            echo "</form>";
        }
    } else {
        echo "<p class='warning'>⚠ Vous n'êtes pas connecté</p>";
        echo "<p>Veuillez vous connecter d'abord, puis revenez sur cette page.</p>";
    }
    echo "</div>";
    
    // Handle self-promotion
    if (isset($_POST['promote_me']) && isset($_SESSION['user_id'])) {
        $pdo->prepare("UPDATE utilisateurs SET is_super_admin = 1 WHERE id = ?")->execute([$_SESSION['user_id']]);
        $_SESSION['is_super_admin'] = 1;
        echo "<div class='card'>";
        echo "<p class='ok'>✓ Vous avez été promu en Super Admin!</p>";
        echo "</div>";
        $fixed = true;
    }
    
    // Create backups folder
    echo "<div class='card'>";
    echo "<h2>Étape 4: Dossier backups</h2>";
    $backup_dir = __DIR__ . '/backups';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
        echo "<p class='ok'>✓ Dossier backups créé</p>";
        $fixed = true;
    } else {
        echo "<p class='ok'>✓ Dossier backups existe</p>";
    }
    echo "</div>";
    
    // Final instructions
    echo "<div class='card' style='background:#e7f3ff;border-left:4px solid #007bff;'>";
    echo "<h2>📋 Prochaines étapes</h2>";
    
    if ($fixed) {
        echo "<p><strong>Des corrections ont été appliquées!</strong></p>";
    }
    
    if (isset($_SESSION['user_id']) && isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1) {
        echo "<p class='ok' style='font-size:18px;'>✅ TOUT EST PRÊT!</p>";
        echo "<ol>";
        echo "<li>Retournez au dashboard</li>";
        echo "<li>Regardez en <strong>bas à droite</strong> de la page</li>";
        echo "<li>Vous devriez voir un <strong>bouton engrenage rouge</strong></li>";
        echo "<li>Cliquez dessus pour accéder à la maintenance</li>";
        echo "</ol>";
        echo "<a href='dashboard.php' class='btn'>→ Aller au Dashboard</a>";
    } else {
        echo "<ol>";
        echo "<li><strong>Déconnectez-vous</strong> complètement</li>";
        echo "<li><strong>Reconnectez-vous</strong> avec le compte admin</li>";
        echo "<li>Le bouton engrenage rouge apparaîtra</li>";
        echo "</ol>";
        echo "<a href='logout.php' class='btn' style='background:#dc3545;'>Se déconnecter</a>";
    }
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='card' style='background:#ffe7e7;border-left:4px solid #dc3545;'>";
    echo "<h2>❌ Erreur</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "</body></html>";

<?php
/**
 * Diagnostic Script - Super Admin Button
 * Check why the button is not appearing
 */

session_start();
require 'config/db.php';

echo "<!DOCTYPE html>";
echo "<html><head><title>Diagnostic Super Admin</title>";
echo "<style>body{font-family:Arial;padding:20px;} .ok{color:green;} .error{color:red;} .warning{color:orange;} code{background:#f4f4f4;padding:2px 6px;border-radius:3px;}</style>";
echo "</head><body>";

echo "<h1>🔍 Diagnostic Super Admin</h1>";

// Check 1: Database column exists
echo "<h2>1. Vérification de la colonne is_super_admin</h2>";
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'is_super_admin'");
    $column = $stmt->fetch();
    if ($column) {
        echo "<p class='ok'>✓ La colonne <code>is_super_admin</code> existe dans la table utilisateurs</p>";
    } else {
        echo "<p class='error'>✗ La colonne <code>is_super_admin</code> n'existe PAS!</p>";
        echo "<p>Solution: Exécutez le script d'installation ou ajoutez la colonne manuellement.</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>Erreur: " . $e->getMessage() . "</p>";
}

// Check 2: Super admin users
echo "<h2>2. Utilisateurs Super Admin</h2>";
try {
    $stmt = $pdo->query("SELECT id, username, role, is_super_admin FROM utilisateurs ORDER BY is_super_admin DESC, id");
    $users = $stmt->fetchAll();
    
    $has_super_admin = false;
    echo "<table border='1' cellpadding='5' style='border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Rôle</th><th>Super Admin</th></tr>";
    
    foreach ($users as $user) {
        $is_sa = $user['is_super_admin'] ?? 0;
        if ($is_sa == 1) $has_super_admin = true;
        
        $class = $is_sa == 1 ? 'ok' : '';
        echo "<tr class='$class'>";
        echo "<td>{$user['id']}</td>";
        echo "<td><strong>{$user['username']}</strong></td>";
        echo "<td>{$user['role']}</td>";
        echo "<td>" . ($is_sa == 1 ? '✓ OUI' : '✗ Non') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if (!$has_super_admin) {
        echo "<p class='error'>✗ Aucun utilisateur n'a le statut Super Admin!</p>";
        echo "<p>Solution: Exécutez cette requête SQL:</p>";
        echo "<pre>UPDATE utilisateurs SET is_super_admin = 1 WHERE username = 'VOTRE_USERNAME';</pre>";
    } else {
        echo "<p class='ok'>✓ Au moins un utilisateur a le statut Super Admin</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>Erreur: " . $e->getMessage() . "</p>";
}

// Check 3: Current session
echo "<h2>3. Session actuelle</h2>";
if (isset($_SESSION['user_id'])) {
    echo "<p class='ok'>✓ Vous êtes connecté</p>";
    echo "<ul>";
    echo "<li>User ID: <code>{$_SESSION['user_id']}</code></li>";
    echo "<li>Username: <code>{$_SESSION['username']}</code></li>";
    echo "<li>Rôle: <code>{$_SESSION['role']}</code></li>";
    
    $is_super_admin_session = $_SESSION['is_super_admin'] ?? 'NON DÉFINI';
    if ($is_super_admin_session === 1 || $is_super_admin_session === '1') {
        echo "<li class='ok'>Super Admin: <code>OUI ✓</code></li>";
    } else {
        echo "<li class='error'>Super Admin: <code>$is_super_admin_session ✗</code></li>";
    }
    echo "</ul>";
    
    // Check in database
    $stmt = $pdo->prepare("SELECT is_super_admin FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $db_value = $stmt->fetchColumn();
    
    echo "<p><strong>Valeur dans la base de données:</strong> <code>$db_value</code></p>";
    
    if ($db_value == 1 && $is_super_admin_session != 1) {
        echo "<p class='warning'>⚠ PROBLÈME: Vous êtes Super Admin dans la base mais pas dans la session!</p>";
        echo "<p><strong>Solution:</strong> Déconnectez-vous et reconnectez-vous pour mettre à jour la session.</p>";
    }
} else {
    echo "<p class='error'>✗ Vous n'êtes pas connecté</p>";
}

// Check 4: Footer file
echo "<h2>4. Fichier footer.php</h2>";
$footer_path = __DIR__ . '/templates/footer.php';
if (file_exists($footer_path)) {
    echo "<p class='ok'>✓ Le fichier footer.php existe</p>";
    
    $footer_content = file_get_contents($footer_path);
    if (strpos($footer_content, 'maintenance-footer-btn') !== false) {
        echo "<p class='ok'>✓ Le code du bouton est présent dans footer.php</p>";
    } else {
        echo "<p class='error'>✗ Le code du bouton n'est PAS dans footer.php!</p>";
    }
    
    if (strpos($footer_content, 'is_super_admin') !== false) {
        echo "<p class='ok'>✓ La vérification is_super_admin est présente</p>";
    } else {
        echo "<p class='error'>✗ La vérification is_super_admin est absente!</p>";
    }
} else {
    echo "<p class='error'>✗ Le fichier footer.php n'existe pas!</p>";
}

// Check 5: CSS file
echo "<h2>5. Fichier CSS</h2>";
$css_path = __DIR__ . '/public/css/super_admin.css';
if (file_exists($css_path)) {
    echo "<p class='ok'>✓ Le fichier super_admin.css existe</p>";
} else {
    echo "<p class='error'>✗ Le fichier super_admin.css n'existe pas!</p>";
}

// Summary
echo "<h2>📋 Résumé et Actions</h2>";
echo "<ol>";
echo "<li>Si la colonne n'existe pas → Exécutez <code>install_super_admin.php</code></li>";
echo "<li>Si aucun utilisateur n'est Super Admin → Exécutez la requête UPDATE dans phpMyAdmin</li>";
echo "<li>Si la session n'a pas is_super_admin → <strong>Déconnectez-vous et reconnectez-vous</strong></li>";
echo "<li>Si le bouton n'est pas dans footer.php → Le fichier doit être mis à jour</li>";
echo "</ol>";

echo "<hr>";
echo "<p><a href='dashboard.php'>← Retour au dashboard</a></p>";
echo "</body></html>";

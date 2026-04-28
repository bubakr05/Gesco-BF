<?php
require 'session_check.php';

echo "<h1>Diagnostic des Droits & Modules</h1>";

echo "<h2>1. Session Utilisateur</h2>";
echo "<ul>";
echo "<li><strong>Utilisateur:</strong> " . htmlspecialchars($_SESSION['username'] ?? 'Non défini') . "</li>";
echo "<li><strong>Rôle:</strong> " . htmlspecialchars($_SESSION['role'] ?? 'Non défini') . "</li>";
echo "<li><strong>Super Admin (Session):</strong> " . (isset($_SESSION['is_super_admin']) ? $_SESSION['is_super_admin'] : 'Non défini') . "</li>";
echo "</ul>";

echo "<h2>2. Vérification Base de Données</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Module (Code)</th><th>Nom</th><th>Activé pour Admin (DB)</th><th>Accès Session (can_access)</th></tr>";

try {
    $stmt = $pdo->query("SELECT * FROM app_modules ORDER BY category, display_order");
    $modules = $stmt->fetchAll();
    
    foreach ($modules as $mod) {
        $access = can_access($mod['module_code']) ? '✅ OUI' : '❌ NON';
        $db_status = $mod['enabled_for_admin'] ? '✅ 1 (Activé)' : '❌ 0 (Désactivé)';
        $style = ($access == '✅ OUI' && !$mod['enabled_for_admin'] && $_SESSION['role'] == 'Administrateur') ? 'background-color: #ffcccc;' : '';
        
        echo "<tr style='$style'>";
        echo "<td>{$mod['module_code']}</td>";
        echo "<td>{$mod['module_name']}</td>";
        echo "<td>$db_status</td>";
        echo "<td>$access</td>";
        echo "</tr>";
    }
} catch (Exception $e) {
    echo "<tr><td colspan='4'>Erreur DB: " . $e->getMessage() . "</td></tr>";
}
echo "</table>";

echo "<h2>3. Dump des Variables</h2>";
echo "<pre>";
echo "admin_modules_access array:\n";
print_r($admin_modules_access ?? 'Variable $admin_modules_access non définie');
echo "\nLogic check:\n";
if ($_SESSION['role'] == 'Administrateur') {
    echo "Role is Administrateur.\n";
    if (isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1) {
        echo "Mais is_super_admin est 1! Donc accès tout.\n";
    } else {
        echo "is_super_admin est 0. Devrait respecter la DB.\n";
    }
} else {
    echo "Role n'est pas Administrateur. Logique standard s'applique.\n";
}
echo "</pre>";
?>

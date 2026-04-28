<?php
require 'config/db.php';

// Mock session
$_SESSION = [];
$_SESSION['user_id'] = 999;
$_SESSION['role'] = 'Administrateur';
$_SESSION['is_super_admin'] = 0;

// Re-implement logic from session_check.php to test it in isolation
$admin_modules_access = [];
$role = $_SESSION['role'];

if ($role == 'Administrateur') {
    try {
        $stmt_perm = $pdo->query("SELECT module_code, enabled_for_admin FROM app_modules");
        $all_mods = $stmt_perm->fetchAll(PDO::FETCH_ASSOC);
        foreach ($all_mods as $row) {
            $admin_modules_access[$row['module_code']] = (bool)$row['enabled_for_admin'];
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

function test_can_access($module_code) {
    global $role, $admin_modules_access;
    $is_super_admin = $_SESSION['is_super_admin'];
    
    if ($is_super_admin == 1) return true;
    if ($role === 'Concepteur') return true;
    
    if ($role === 'Administrateur') {
        return $admin_modules_access[$module_code] ?? true;
    }
    return true; 
}

echo "Testing permissions for role: $role\n";
echo "Loaded permissions from DB:\n";
print_r($admin_modules_access);

echo "\nCheck specific modules:\n";
$modules = ['promotion', 'students', 'finance'];
foreach ($modules as $m) {
    echo "Access to '$m': " . (test_can_access($m) ? 'GRANTED' : 'DENIED') . "\n";
}
?>

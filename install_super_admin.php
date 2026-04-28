<?php
/**
 * Super Admin Module - Installation Script
 * Execute this file once to install the super admin module
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'config/db.php';

echo "=== Installation du Module Super Admin ===\n\n";

try {
    // Step 1: Add is_super_admin column
    echo "Étape 1: Ajout de la colonne is_super_admin...\n";
    try {
        $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN is_super_admin TINYINT(1) DEFAULT 0 AFTER role");
        echo "✓ Colonne is_super_admin ajoutée\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "⚠ Colonne is_super_admin existe déjà\n";
        } else {
            throw $e;
        }
    }

    // Step 2: Create index
    echo "\nÉtape 2: Création de l'index...\n";
    try {
        $pdo->exec("CREATE INDEX idx_super_admin ON utilisateurs(is_super_admin)");
        echo "✓ Index créé\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key') !== false) {
            echo "⚠ Index existe déjà\n";
        } else {
            throw $e;
        }
    }

    // Step 3: Create maintenance_backups table
    echo "\nÉtape 3: Création de la table maintenance_backups...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS maintenance_backups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            filename VARCHAR(255) NOT NULL,
            file_size BIGINT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            backup_type ENUM('manual', 'automatic', 'pre_reset') DEFAULT 'manual',
            description TEXT,
            FOREIGN KEY (created_by) REFERENCES utilisateurs(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "✓ Table maintenance_backups créée\n";

    // Step 4: Create system_health_logs table
    echo "\nÉtape 4: Création de la table system_health_logs...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS system_health_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            check_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            db_size_mb DECIMAL(10,2),
            total_users INT,
            total_students INT,
            total_classes INT,
            disk_usage_percent DECIMAL(5,2),
            php_memory_mb INT,
            status ENUM('healthy', 'warning', 'critical') DEFAULT 'healthy',
            notes TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "✓ Table system_health_logs créée\n";

    // Step 5: Promote first admin user to super admin
    echo "\nÉtape 5: Promotion d'un utilisateur en Super Admin...\n";
    
    // Find first Administrateur or Concepteur
    $stmt = $pdo->query("SELECT id, username, role FROM utilisateurs WHERE role IN ('Administrateur', 'Concepteur') ORDER BY id LIMIT 1");
    $user = $stmt->fetch();
    
    if ($user) {
        $pdo->prepare("UPDATE utilisateurs SET is_super_admin = 1 WHERE id = ?")->execute([$user['id']]);
        echo "✓ Utilisateur '{$user['username']}' ({$user['role']}) promu en Super Admin\n";
    } else {
        echo "⚠ Aucun administrateur trouvé. Vous devrez promouvoir un utilisateur manuellement.\n";
    }

    // Step 6: Create backups directory
    echo "\nÉtape 6: Création du dossier backups...\n";
    $backup_dir = __DIR__ . '/backups';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
        echo "✓ Dossier backups créé\n";
    } else {
        echo "⚠ Dossier backups existe déjà\n";
    }

    // Verification
    echo "\n=== Vérification ===\n";
    $stmt = $pdo->query("SELECT username, role, is_super_admin FROM utilisateurs WHERE is_super_admin = 1");
    $super_admins = $stmt->fetchAll();
    
    echo "Super Admins configurés:\n";
    foreach ($super_admins as $sa) {
        echo "  - {$sa['username']} ({$sa['role']})\n";
    }

    echo "\n✅ Installation terminée avec succès!\n";
    echo "\nProchaines étapes:\n";
    echo "1. Déconnectez-vous de votre session actuelle\n";
    echo "2. Reconnectez-vous avec un compte Super Admin\n";
    echo "3. Vous verrez un bouton engrenage rouge en bas à droite\n";
    echo "4. Cliquez dessus pour accéder au module de maintenance\n";

} catch (Exception $e) {
    echo "\n❌ Erreur: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}

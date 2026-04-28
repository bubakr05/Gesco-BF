-- Super Admin Role Migration
-- Add support for Super Admin role in the system

-- 1. Add is_super_admin column to utilisateurs table
ALTER TABLE utilisateurs 
ADD COLUMN is_super_admin TINYINT(1) DEFAULT 0 AFTER role;

-- 2. Create index for faster queries
CREATE INDEX idx_super_admin ON utilisateurs(is_super_admin);

-- 3. Promote existing Concepteur to Super Admin (optional - adjust username as needed)
-- UPDATE utilisateurs SET is_super_admin = 1 WHERE role = 'Concepteur' LIMIT 1;

-- 4. Add super admin actions to audit log types (for reference)
-- These will be logged automatically when actions are performed
-- Examples: SUPER_ADMIN_RESET_APP, SUPER_ADMIN_BACKUP_DB, SUPER_ADMIN_CLEAR_CACHE, etc.

-- 5. Create maintenance_backups table for tracking backups
CREATE TABLE IF NOT EXISTS maintenance_backups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    file_size BIGINT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    backup_type ENUM('manual', 'automatic', 'pre_reset') DEFAULT 'manual',
    description TEXT,
    FOREIGN KEY (created_by) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Add system health tracking table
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Verification queries
-- SELECT * FROM utilisateurs WHERE is_super_admin = 1;
-- SHOW COLUMNS FROM utilisateurs LIKE 'is_super_admin';

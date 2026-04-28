<?php

/**
 * MaintenanceService
 * Handles system maintenance operations for Super Admins
 */
class MaintenanceService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        // Ensure buffered queries are enabled to avoid unbuffered query errors
        $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
    }

    /**
     * Get comprehensive system health metrics
     */
    public function getSystemHealth() {
        $health = [
            'database' => $this->getDatabaseHealth(),
            'files' => $this->getFileSystemHealth(),
            'php' => $this->getPHPInfo(),
            'server' => $this->getServerInfo(),
            'status' => 'healthy'
        ];

        // Determine overall status
        if ($health['database']['size_mb'] > 1000 || $health['files']['uploads_mb'] > 500) {
            $health['status'] = 'warning';
        }

        return $health;
    }

    /**
     * Get database health metrics
     */
    private function getDatabaseHealth() {
        $stats = [
            'size_mb' => 0,
            'table_count' => 0,
            'row_counts' => [],
            'total_rows' => 0
        ];

        try {
            // Get database size
            $stmt = $this->pdo->query("
                SELECT 
                    SUM(data_length + index_length) / 1024 / 1024 AS size_mb,
                    COUNT(*) AS table_count
                FROM information_schema.TABLES 
                WHERE table_schema = DATABASE()
            ");
            $db_stats = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($db_stats) {
                $stats['size_mb'] = round($db_stats['size_mb'] ?? 0, 2);
                $stats['table_count'] = $db_stats['table_count'] ?? 0;
            }

            // Get row counts
            $tables = ['eleves', 'enseignants', 'classes', 'notes', 'utilisateurs', 'audit_logs'];
            $counts = [];
            foreach ($tables as $table) {
                try {
                    $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM $table");
                    $counts[$table] = $stmt->fetchColumn();
                } catch (Exception $e) {
                    $counts[$table] = 0; // Table might not exist
                }
            }
            $stats['row_counts'] = $counts;
            $stats['total_rows'] = array_sum($counts);
        } catch (Exception $e) {
            // Silence errors to avoid 500
        }

        return $stats;
    }

    /**
     * Get file system health
     */
    private function getFileSystemHealth() {
        $uploads_dir = __DIR__ . '/../../uploads';
        $size = 0;
        $file_count = 0;

        try {
            if (is_dir($uploads_dir) && is_readable($uploads_dir)) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($uploads_dir, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::SELF_FIRST
                );
                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        $size += $file->getSize();
                        $file_count++;
                    }
                }
            }
        } catch (Exception $e) {
            // Permission issues
        }

        return [
            'uploads_mb' => round($size / 1024 / 1024, 2),
            'file_count' => $file_count,
            'uploads_path' => $uploads_dir
        ];
    }

    /**
     * Get default health values when check fails
     */
    public function getSystemHealthDefaults() {
        return [
            'database' => ['size_mb' => 0, 'total_rows' => 0, 'table_count' => 0],
            'files' => ['uploads_mb' => 0, 'file_count' => 0, 'uploads_path' => $this->uploads_dir],
            'server' => ['disk_used_percent' => 0, 'disk_free_gb' => 0],
            'php' => ['version' => PHP_VERSION],
            'status' => 'critical'
        ];
    }

    /**
     * Get PHP configuration info
     */
    private function getPHPInfo() {
        return [
            'version' => PHP_VERSION,
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size')
        ];
    }

    /**
     * Get server information
     */
    private function getServerInfo() {
        $disk_free = 0;
        $disk_total = 1; // Avoid division by zero
        $disk_used_percent = 0;

        try {
            if (function_exists('disk_free_space') && @disk_free_space('/') !== false) {
                $disk_free = disk_free_space('/');
                $disk_total = disk_total_space('/');
                $disk_used_percent = (($disk_total - $disk_free) / $disk_total) * 100;
            }
        } catch (Exception $e) {
            // Restricted environment
        }

        return [
            'os' => PHP_OS,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'disk_free_gb' => round($disk_free / 1024 / 1024 / 1024, 2),
            'disk_total_gb' => round($disk_total / 1024 / 1024 / 1024, 2),
            'disk_used_percent' => round($disk_used_percent, 2)
        ];
    }

    /**
     * Create database backup
     * Robust implementation with mysqldump attempt and PHP fallback
     */
    public function backupDatabase($description = null, $type = 'manual', $user_id = null) {
        $backup_dir = __DIR__ . '/../../backups';
        if (!is_dir($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }

        $filename = 'backup_' . date('Y-m-d_His') . '.sql';
        $filepath = $backup_dir . '/' . $filename;

        // Get database credentials
        $db_name = $this->pdo->query("SELECT DATABASE()")->fetchColumn();
        $db_host = '127.0.0.1';
        $db_user = 'root';
        $db_pass = '';

        $success = false;
        $method = 'mysqldump';

        // 1. Try with mysqldump
        $mysqldump_path = $this->getMysqldumpPath();
        if ($mysqldump_path) {
            $command = sprintf(
                '%s -h %s -u %s %s %s > %s',
                escapeshellarg($mysqldump_path),
                escapeshellarg($db_host),
                escapeshellarg($db_user),
                $db_pass ? '-p' . escapeshellarg($db_pass) : '',
                escapeshellarg($db_name),
                escapeshellarg($filepath)
            );
            
            @exec($command, $output, $return_var);
            if ($return_var === 0 && file_exists($filepath) && filesize($filepath) > 0) {
                $success = true;
            }
        }

        // 2. Fallback to PHP dump if mysqldump failed
        if (!$success) {
            $method = 'php_native';
            $success = $this->backupDatabasePHP($filepath);
        }

        if (!$success || !file_exists($filepath)) {
            throw new Exception("Échec de la création du backup (méthode: $method)");
        }

        // Log backup in database
        $file_size = filesize($filepath);
        $stmt = $this->pdo->prepare("
            INSERT INTO maintenance_backups (filename, file_size, created_by, backup_type, description)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$filename, $file_size, $user_id, $type, ($description ?: "Backup via $method")]);

        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'size_mb' => round($file_size / 1024 / 1024, 2),
            'method' => $method
        ];
    }

    /**
     * Locate mysqldump executable in common paths
     */
    private function getMysqldumpPath() {
        // Try if it's already in the PATH
        @exec('mysqldump --version', $output, $return_var);
        if ($return_var === 0) return 'mysqldump';

        // Common Windows Server paths (WAMP, XAMPP)
        $common_paths = [
            'C:\wamp64\bin\mysql\mysql*\bin\mysqldump.exe',
            'C:\wamp\bin\mysql\mysql*\bin\mysqldump.exe',
            'C:\xampp\mysql\bin\mysqldump.exe'
        ];

        foreach ($common_paths as $pattern) {
            $matches = glob($pattern);
            if (!empty($matches)) {
                return end($matches); // Use the latest found version
            }
        }

        return null;
    }

    /**
     * Native PHP backup logic (used as fallback)
     */
    private function backupDatabasePHP($filepath) {
        try {
            $handle = fopen($filepath, 'w');
            if (!$handle) return false;

            fwrite($handle, "-- GESCO-BF Native PHP Backup\n");
            fwrite($handle, "-- Date: " . date('Y-m-d H:i:s') . "\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tables_stmt = $this->pdo->query("SHOW TABLES");
            $tables = $tables_stmt->fetchAll(PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                // Structure
                $create_stmt = $this->pdo->query("SHOW CREATE TABLE `$table` ");
                $create = $create_stmt->fetch(PDO::FETCH_ASSOC);
                fwrite($handle, "DROP TABLE IF EXISTS `$table`;\n");
                fwrite($handle, $create['Create Table'] . ";\n\n");

                // Data
                $rows_stmt = $this->pdo->query("SELECT * FROM `$table` ");
                while ($row = $rows_stmt->fetch(PDO::FETCH_ASSOC)) {
                    $values = array_map(function($v) {
                        if ($v === null) return 'NULL';
                        return $this->pdo->quote($v);
                    }, array_values($row));

                    $cols = "`" . implode("`, `", array_keys($row)) . "`";
                    $vals = implode(", ", $values);
                    fwrite($handle, "INSERT INTO `$table` ($cols) VALUES ($vals);\n");
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($handle);
            return true;
        } catch (Exception $e) {
            if (isset($handle)) fclose($handle);
            return false;
        }
    }

    /**
     * Optimize database tables
     */
    public function optimizeDatabase() {
        // Use fetchAll() to buffer the results before iterating
        $stmt = $this->pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $results = [];
        foreach ($tables as $table) {
            // Use query() instead of exec() because OPTIMIZE returns a result set
            $optimize_stmt = $this->pdo->query("OPTIMIZE TABLE `$table`");
            // Fetch the result to clear the buffer
            $optimize_stmt->fetchAll();
            $results[] = $table;
        }

        return $results;
    }

    /**
     * Clear application cache
     */
    public function clearCache() {
        $cleared = [];

        // Clear PHP opcache if available
        if (function_exists('opcache_reset')) {
            opcache_reset();
            $cleared[] = 'PHP OPcache';
        }

        // Clear session files
        $session_path = session_save_path();
        if ($session_path && is_dir($session_path)) {
            $files = glob($session_path . '/sess_*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            $cleared[] = 'Session files (' . count($files) . ')';
        }

        // Clear temp uploads
        $temp_dir = __DIR__ . '/../../uploads/temp';
        if (is_dir($temp_dir)) {
            $files = glob($temp_dir . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            $cleared[] = 'Temp files (' . count($files) . ')';
        }

        return $cleared;
    }

    /**
     * Reset application to demo state
     */
    public function resetApplication($user_id = null) {
        // Create automatic backup before reset
        $backup = $this->backupDatabase('Pre-reset automatic backup', 'pre_reset', $user_id);

        // Execute reset script
        ob_start();
        $isCli = false;
        include __DIR__ . '/../../maintenance/reset_app.php';
        $output = ob_get_clean();

        return [
            'backup' => $backup,
            'output' => $output,
            'success' => true
        ];
    }

    /**
     * Cleanup old data
     */
    public function cleanupOldData($days = 90) {
        $cutoff_date = date('Y-m-d', strtotime("-$days days"));
        
        $deleted = [];

        // Clean old audit logs
        $stmt = $this->pdo->prepare("DELETE FROM audit_logs WHERE created_at < ?");
        $stmt->execute([$cutoff_date]);
        $deleted['audit_logs'] = $stmt->rowCount();

        // Clean old system health logs
        $stmt = $this->pdo->prepare("DELETE FROM system_health_logs WHERE check_time < ?");
        $stmt->execute([$cutoff_date]);
        $deleted['health_logs'] = $stmt->rowCount();

        return $deleted;
    }

    /**
     * Get recent backups
     */
    public function getRecentBackups($limit = 10) {
        try {
            // Cast to integer to avoid SQL syntax errors with LIMIT
            $limit = (int)$limit;
            
            $stmt = $this->pdo->query("
                SELECT b.*, u.username 
                FROM maintenance_backups b
                LEFT JOIN utilisateurs u ON b.created_by = u.id
                ORDER BY b.created_at DESC
                LIMIT $limit
            ");
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return []; // Table might not exist yet
        }
    }

    /**
     * Log system health check
     */
    public function logHealthCheck() {
        $health = $this->getSystemHealth();
        
        $stmt = $this->pdo->prepare("
            INSERT INTO system_health_logs 
            (db_size_mb, total_users, total_students, total_classes, disk_usage_percent, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $health['database']['size_mb'],
            $health['database']['row_counts']['utilisateurs'] ?? 0,
            $health['database']['row_counts']['eleves'] ?? 0,
            $health['database']['row_counts']['classes'] ?? 0,
            $health['server']['disk_used_percent'],
            $health['status']
        ]);

        return true;
    }
}

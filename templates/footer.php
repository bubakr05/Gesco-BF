<?php
// Simple footer template for GESCO-BF
?>
    </div><!-- /.container -->
    
    <?php
    if (!defined('BASE_URL') && file_exists(__DIR__ . '/../config/app.php')) {
        require_once __DIR__ . '/../config/app.php';
    }
    ?>

    <?php if (isset($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1): ?>
    <!-- Super Admin Maintenance Button -->
    <a href="<?php echo BASE_URL; ?>/super_admin_maintenance.php" 
       class="maintenance-footer-btn" 
       data-bs-toggle="tooltip" 
       data-bs-placement="left" 
       title="Maintenance système">
        <i class="bi bi-gear-fill"></i>
    </a>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/super_admin.css">
    <?php endif; ?>
    
    <!-- Bootstrap Bundle with Popper (Local + CDN Fallback) -->
    <script src="<?php echo BASE_URL; ?>/public/js/bootstrap.bundle.min.js"></script>
    <script>
    if (typeof bootstrap === 'undefined') {
        console.warn('[GESCO] Bootstrap local 404 — chargement CDN...');
        var s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js';
        s.integrity = 'sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM';
        s.crossOrigin = 'anonymous';
        document.head.appendChild(s);
    }
    </script>
    
    <!-- Custom Scripts -->
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
            alerts.forEach(function(alert) {
                if (alert.classList.contains('fade')) {
                    alert.classList.remove('show');
                }
            });
        }, 5000);
        
        // Tooltips initialization
        try {
            if (typeof bootstrap !== 'undefined') {
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
                var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl)
                });
            }
        } catch (e) {
            console.error("Bootstrap Tooltip init failed:", e);
        }
    </script>
</body>
</html>
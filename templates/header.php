<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " | GESCO-BF" : "GESCO-BF | Gestion Scolaire"; ?></title>
    
    <?php
    // Charge la configuration applicative (BASE_URL) si disponible
    if (!defined('BASE_URL') && file_exists(__DIR__ . '/../config/app.php')) {
        require_once __DIR__ . '/../config/app.php';
    }
    ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/vendor/bootstrap-icons/bootstrap-icons.min.css">
    
    <!-- Global Design System (Embedded triggers system font stacks) -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/antigravity_core.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/app-theme.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/ux-enhancements.css?v=<?php echo time(); ?>">

    <!-- Modern Typography (Optional CDN - fallback handled in antigravity_core.css) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/alerts_custom.css">
    <script src="<?php echo BASE_URL; ?>/public/js/app_alerts.js"></script>
    <script src="<?php echo BASE_URL; ?>/public/js/ux-feedback.js"></script>

</head>
<?php
$layout_mode = $layout_mode ?? 'default';
$body_class = ($layout_mode === 'maintenance') ? 'layout-maintenance' : '';
?>
<body class="<?php echo $body_class; ?>">

<?php include 'templates/navbar.php'; ?>
<?php if ($layout_mode === 'maintenance'): ?>
<style>
    body.layout-maintenance {
        background: linear-gradient(180deg, #fff5f5 0%, #ffffff 45%);
    }
    body.layout-maintenance .navbar-glass {
        background: linear-gradient(135deg, #7a0b0b 0%, #b11a1a 60%, #d62f2f 100%);
        border-bottom: 1px solid rgba(255, 255, 255, 0.15);
        box-shadow: 0 8px 24px rgba(122, 11, 11, 0.35);
    }
    body.layout-maintenance .navbar-glass .navbar-brand,
    body.layout-maintenance .navbar-glass .nav-link {
        color: #fff !important;
    }
    body.layout-maintenance .navbar-glass .btn,
    body.layout-maintenance .navbar-glass .badge {
        border-color: rgba(255, 255, 255, 0.35) !important;
    }
    body.layout-maintenance .navbar-glass .navbar-toggler-icon {
        filter: invert(1);
    }
</style>
<?php endif; ?>

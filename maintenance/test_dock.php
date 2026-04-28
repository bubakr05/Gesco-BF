<?php
// Mock user context
$role = 'Administrateur';
$username = 'Test Admin';
?>
$page_title = "Test Dock";
include 'templates/header.php';
?>
<body style="min-height: 100vh; background: #f0f0f0;">

<!-- Include the navbar which has the Dock -->
<?php include 'templates/navbar.php'; ?>

<div class="container py-5 text-center">
    <h1 class="display-4">Test Page for React Dock</h1>
    <p class="lead">The Dock should be visible at the bottom of this screen.</p>
</div>

</body>
</html>

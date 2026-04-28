<?php
require 'session_check.php';
require 'config/db.php';

$stmt = $pdo->prepare('SELECT username' . (table_has_column($pdo, 'utilisateurs', 'email') ? ', email' : '') . ' FROM utilisateurs WHERE id = ?');
$stmt->execute([$user_id]);
$user_row = $stmt->fetch() ?: [];
$current_username = $user_row['username'] ?? '';
$current_email_user = $user_row['email'] ?? '';

$contact_phone = '';
$contact_email = '';
if (table_has_column($pdo, 'ecole_info', 'ecole_id')) {
    $cols = 'telephone';
    if (table_has_column($pdo, 'ecole_info', 'contact_email')) {
        $cols .= ', contact_email';
    } elseif (table_has_column($pdo, 'ecole_info', 'email')) {
        $cols .= ', email';
    }
    $stmt_ec = $pdo->prepare("SELECT $cols FROM ecole_info WHERE ecole_id = ? LIMIT 1");
    $stmt_ec->execute([$ecole_id]);
    $row_ec = $stmt_ec->fetch() ?: [];
    $contact_phone = $row_ec['telephone'] ?? '';
    $contact_email = $row_ec['contact_email'] ?? ($row_ec['email'] ?? '');
}

$page_title = "Mon Profil";
include 'templates/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8 col-12">
            <div class="card">
                <div class="card-header"><h4>Modifier mon profil</h4></div>
                <div class="card-body">
                    <?php
                    if (isset($_GET['success'])) echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
                    if (isset($_GET['error'])) echo '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
                    ?>
                    <form action="profile_action.php" method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-3">
                            <label>Nom d'utilisateur</label>
                            <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($current_username); ?>" required>
                        </div>

                        <?php if (table_has_column($pdo, 'utilisateurs', 'email')): ?>
                        <div class="mb-3">
                            <label>Email du compte</label>
                            <input type="email" class="form-control" name="user_email" value="<?php echo htmlspecialchars($current_email_user); ?>">
                        </div>
                        <?php endif; ?>

                        <?php if ($role === 'Administrateur' || $role === 'Concepteur'): ?>
                        <hr>
                        <h6 class="mb-3">Contact ecole</h6>
                        <div class="mb-3">
                            <label>Telephone ecole</label>
                            <input type="text" class="form-control" name="contact_phone" value="<?php echo htmlspecialchars($contact_phone); ?>">
                        </div>
                        <div class="mb-3">
                            <label>Email ecole</label>
                            <input type="email" class="form-control" name="contact_email" value="<?php echo htmlspecialchars($contact_email); ?>">
                        </div>
                        <?php endif; ?>

                        <hr>
                        <div class="mb-3">
                            <label>Mot de passe ACTUEL (Obligatoire)</label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label>Nouveau mot de passe</label>
                            <input type="password" class="form-control" name="new_password">
                        </div>
                        <div class="mb-3">
                            <label>Confirmer nouveau mot de passe</label>
                            <input type="password" class="form-control" name="confirm_password">
                        </div>
                        <div class="d-grid"><button type="submit" class="btn btn-primary">Mettre a jour</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

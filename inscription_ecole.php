<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GESCO-BF | Creation Ecole</title>
    <link rel="stylesheet" href="public/css/bootstrap.min.css">
    <link rel="stylesheet" href="public/css/app-theme.css?v=<?php echo time(); ?>">
    <style>
        body {
            background: linear-gradient(140deg, #f8fafc, #e2e8f0);
            min-height: 100vh;
        }
        .card-wrap {
            max-width: 680px;
        }
        .card {
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        .form-control {
            min-height: 48px;
        }
    </style>
</head>
<body class="d-flex align-items-center py-5">
<div class="container">
    <div class="mx-auto card-wrap">
        <div class="mb-3">
            <a href="index.php" class="btn btn-sm btn-outline-secondary">Retour</a>
        </div>

        <div class="card">
            <div class="card-body p-4 p-md-5">
                <h1 class="h4 fw-bold mb-2">Creer votre ecole</h1>
                <p class="text-muted mb-4">Mode SaaS: votre ecole et votre compte administrateur sont crees automatiquement.</p>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
                <?php endif; ?>

                <form method="POST" action="inscription_ecole_action.php">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Nom de l'ecole</label>
                            <input type="text" name="nom_ecole" class="form-control" required maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Ville</label>
                            <input type="text" name="ville" class="form-control" maxlength="100" value="Ouagadougou">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Telephone</label>
                            <input type="text" name="telephone" class="form-control" required maxlength="50">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email administrateur</label>
                            <input type="email" name="email" class="form-control" required maxlength="150">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mt-4 py-3 fw-bold">
                        Creer mon espace (acces auto par email)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>

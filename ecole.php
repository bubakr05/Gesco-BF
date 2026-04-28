<?php
require 'session_check.php'; require 'config/db.php';
if ($role != 'Administrateur') { header('Location: dashboard.php'); exit; }

$ecole = [];
if (table_has_column($pdo, 'ecole_info', 'ecole_id')) {
    $stmt_ecole = $pdo->prepare('SELECT * FROM ecole_info WHERE ecole_id = ? LIMIT 1');
    $stmt_ecole->execute([$ecole_id]);
    $ecole = $stmt_ecole->fetch() ?: [];
} else {
    $ecole = $pdo->query('SELECT * FROM ecole_info WHERE id = 1')->fetch() ?: [];
}

$page_title = "Parametres Ecole";
include 'templates/header.php';
?>
<div class="container mt-5"><div class="row justify-content-center"><div class="col-md-8"><div class="card">
    <div class="card-header bg-primary text-white"><h4>Parametres Ecole</h4></div>
    <div class="card-body">
        <div class="mb-4 d-flex justify-content-between">
            <a href="annees_scolaires.php" class="btn btn-outline-primary fw-bold">Annees Scolaires</a>
            <a href="promotion.php" class="btn btn-outline-danger fw-bold">Passage d'annee</a>
        </div>
        <?php if (isset($_GET['success'])) echo '<div class="alert alert-success">Enregistre !</div>'; ?>
        <form action="ecole_action.php" method="POST" enctype="multipart/form-data">
            <div class="mb-3"><label>Nom Ecole</label><input type="text" class="form-control" name="nom_ecole" value="<?php echo htmlspecialchars($ecole['nom_ecole']??''); ?>" required></div>
            <div class="row">
                <div class="col-md-6 col-12 mb-3"><label>CEB</label><input type="text" class="form-control" name="ceb" value="<?php echo htmlspecialchars($ecole['ceb']??''); ?>"></div>
                <div class="col-md-6 col-12 mb-3"><label>Ville</label><input type="text" class="form-control" name="ville" value="<?php echo htmlspecialchars($ecole['ville']??''); ?>"></div>
            </div>
            <?php if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_type')): ?>
            <div class="mb-3">
                <label>Type d'école</label>
                <select class="form-select" name="ecole_type">
                    <option value="publique" <?php if(($ecole['ecole_type'] ?? 'publique') === 'publique') echo 'selected'; ?>>Publique</option>
                    <option value="privee" <?php if(($ecole['ecole_type'] ?? '') === 'privee') echo 'selected'; ?>>Privée</option>
                </select>
            </div>
            <?php endif; ?>

            <div class="mb-3">
                <label>Titre du Responsable</label>
                <select class="form-select" name="titre_directeur">
                    <option value="Le Directeur" <?php if(($ecole['titre_directeur']??'') == 'Le Directeur') echo 'selected'; ?>>Le Directeur</option>
                    <option value="La Directrice" <?php if(($ecole['titre_directeur']??'') == 'La Directrice') echo 'selected'; ?>>La Directrice</option>
                    <option value="Le Proviseur" <?php if(($ecole['titre_directeur']??'') == 'Le Proviseur') echo 'selected'; ?>>Le Proviseur</option>
                    <option value="La Proviseure" <?php if(($ecole['titre_directeur']??'') == 'La Proviseure') echo 'selected'; ?>>La Proviseure</option>
                </select>
            </div>
            <div class="mb-3"><label>Telephone</label><input type="text" class="form-control" name="telephone" value="<?php echo htmlspecialchars($ecole['telephone']??''); ?>"></div>
            <div class="row align-items-center">
                <div class="col-md-8 col-12 mb-3"><label>Logo</label><input type="file" class="form-control" name="logo"></div>
                <div class="col-md-4 col-12 text-center">
                    <?php if(!empty($ecole['logo_path'])) echo '<img src="'.$ecole['logo_path'].'?t='.time().'" style="max-height:60px">'; ?>
                </div>
            </div>
            <button type="submit" class="btn btn-success mt-4 w-100">Enregistrer</button>
        </form>
    </div></div></div></div></div>
<script src="public/js/bootstrap.bundle.min.js"></script></body></html>



<?php
require 'session_check.php';
require 'config/db.php';

// --- 1. RÉCUPÉRATION DES CLASSES (Filtrage selon le rôle et année sélectionnée) ---
$annee_id = (int)($annee_scolaire_info['id'] ?? 0);
$sql_classes = "SELECT id, niveau, section FROM classes c WHERE c.annee_scolaires_id = ?";
$params_classes = [$annee_id];
if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
    $sql_classes .= " AND c.ecole_id = ?";
    $params_classes[] = (int)($_SESSION['ecole_id'] ?? 1);
}
if ($_SESSION['role'] === 'Enseignant' && !empty($_SESSION['enseignant_id'])) {
    $sql_classes .= " AND c.enseignant_id = ?";
    $params_classes[] = $_SESSION['enseignant_id'];
}
$sql_classes .= " ORDER BY c.niveau, c.section";
$stmt_classes = $pdo->prepare($sql_classes);
$stmt_classes->execute($params_classes);
$classes_available = $stmt_classes->fetchAll();

$page_title = "Importation Massive d'Élèves";
include 'templates/header.php';
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-file-import text-success me-2"></i> Importation Massive d'Élèves</h2>
        <a href="eleves.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Retour à la liste</a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-upload me-2 text-primary"></i>Charger le fichier</h5>
                </div>
                <div class="card-body">
                    <form action="eleves_import_action.php" method="POST" enctype="multipart/form-data">
                        <div class="mb-4">
                            <label for="classe_id" class="form-label fw-bold">Classe de destination</label>
                            <select name="classe_id" id="classe_id" class="form-select form-select-lg" required>
                                <option value="">-- Choisir la classe --</option>
                                <?php foreach ($classes_available as $cl): ?>
                                    <option value="<?php echo $cl['id']; ?>">
                                        <?php echo htmlspecialchars($cl['niveau'] . ' ' . $cl['section']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Tous les élèves du fichier seront inscrits dans cette classe.</small>
                        </div>

                        <div class="mb-4">
                            <label for="file_import" class="form-label fw-bold">Fichier (CSV, TXT ou Word .docx)</label>
                            <input type="file" name="file_import" id="file_import" class="form-control form-control-lg" accept=".csv,.txt,.docx" required>
                            <div class="form-text mt-2">
                                <span class="badge bg-light text-dark border"><i class="fas fa-info-circle me-1"></i> CSV/TXT : Séparateur point-virgule (;)</span>
                                <span class="badge bg-light text-dark border ms-2"><i class="fas fa-file-word me-1 text-primary"></i> WORD : Tableau ou liste simple</span>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg shadow-sm">
                                <i class="fas fa-check-circle me-2"></i> Lancer l'importation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 bg-light">
                <div class="card-body">
                    <h5 class="fw-bold mb-3"><i class="fas fa-lightbulb me-2 text-warning"></i>Instructions</h5>
                    <p class="small text-muted">Le fichier doit contenir les informations dans l'ordre suivant :</p>
                    <ol class="small fw-bold">
                        <li>Matricule</li>
                        <li>Nom</li>
                        <li>Prénoms</li>
                        <li>Date naissance (AAAA-MM-JJ ou JJ/MM/AAAA)</li>
                        <li>Lieu naissance</li>
                        <li>Sexe (M ou F)</li>
                        <li>Adresse</li>
                        <li>Nom Tuteur</li>
                        <li>Contact Tuteur</li>
                        <li>Statut (Actif, etc.)</li>
                    </ol>
                    <hr>
                    <p class="small mb-2"><strong>Exemple CSV :</strong></p>
                    <code class="d-block p-2 bg-dark text-white rounded small mb-3">
                        0024A1;TRAORE;Amadou;2016-02-15;Ouaga;M;Secteur 22;Ibrahim;71223344;Actif
                    </code>
                    <p class="small text-muted"><em>Pour Word, remplissez simplement un tableau avec ces colonnes.</em></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

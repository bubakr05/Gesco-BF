<?php
require 'session_check.php';
require 'config/db.php';

// --- LOGIQUE RÉCUPÉRATION DES CLASSES (AJUSTÉE POUR ARCHIVES) ---
// On utilise l'année sélectionnée définie dans session_check.php
$annee_active = $annee_scolaire_info ?? null; 

// 2. Récupérer les classes (Filtrage selon le rôle, l'année et l'école)
$classes_list = [];
if (!empty($annee_active) && !empty($selected_annee_id)) {
    $sql = 'SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ?';
    $params = [$selected_annee_id];

    // Isolation multi-établissements
    if (!empty($_SESSION['ecole_id'])) {
        $sql .= ' AND ecole_id = ?';
        $params[] = $_SESSION['ecole_id'];
    }

    // Si c'est un enseignant, il ne voit que SA classe
    if ($role == 'Enseignant') {
        $sql .= ' AND enseignant_id = ?';
        $params[] = $_SESSION['enseignant_id'] ?? 0;
    }

    $sql .= ' ORDER BY niveau, section';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $classes_list = $stmt->fetchAll();
}

// 3. Gestion de la sélection (Formulaire GET)
$classe_id_sel = $_GET['classe_id'] ?? null;
$classe_id_sel = $classe_id_sel ?: (($role == 'Enseignant' && !empty($classes_list)) ? $classes_list[0]['id'] : null);
$trimestre_sel = $_GET['trimestre'] ?? '1'; // Par défaut 1er Trimestre
$eleves_list = [];

// 4. Si une classe et un trimestre sont choisis, on charge les élèves (via Inscriptions)
if ($classe_id_sel && $trimestre_sel) {
    // Récupérer les matières de cette classe pour le calcul
    $stmt_classe_info = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
    $stmt_classe_info->execute([$classe_id_sel]);
    $niveau_classe = $stmt_classe_info->fetchColumn();

    // Récupérer les matières de cette classe avec filtre ecole_id
    $sql_mat = 'SELECT id, libelle, sur_combien FROM matieres WHERE niveau = ?';
    $mat_params = [$niveau_classe];
    if (isset($_SESSION['ecole_id'])) {
        $sql_mat .= ' AND ecole_id = ?';
        $mat_params[] = $_SESSION['ecole_id'];
    }
    $stmt_mat = $pdo->prepare($sql_mat);
    $stmt_mat->execute($mat_params);
    $matieres = $stmt_mat->fetchAll();
    $is_cm = in_array($niveau_classe, ['CM1', 'CM2']);

    // Récupérer tous les élèves inscrits dans cette classe pour CETTE année
    $stmt_eleves = $pdo->prepare(
        'SELECT e.id, e.matricule, e.nom, e.prenoms 
         FROM eleves e
         JOIN inscriptions i ON e.id = i.eleve_id
         WHERE i.classe_id = ? AND i.annee_id = ? AND e.statut != "Abandonné"'
    );
    $stmt_eleves->execute([$classe_id_sel, $selected_annee_id]);
    $temp_eleves = $stmt_eleves->fetchAll();

    $eleves_list = [];
    foreach ($temp_eleves as $eleve) {
        $total_pts_pond = 0;
        $total_coef = 0;
        
        foreach ($matieres as $m) {
            // Exclusion CM2 : Sport/Épreuve Physique
            if ($niveau_classe == 'CM2' && (stripos($m['libelle'], 'Physique') !== false || stripos($m['libelle'], 'Sport') !== false)) {
                continue;
            }

            $sql_note = "SELECT note FROM notes 
                         WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? 
                         AND type_evaluation='Composition'";
            $stmt_n = $pdo->prepare($sql_note);
            $stmt_n->execute([$eleve['id'], $m['id'], $trimestre_sel, $selected_annee_id]);
            $note = $stmt_n->fetchColumn();
            
            $base = (float)($m['sur_combien'] ?: 20); // Fallback to 20 to avoid div by zero
            $coef = ($is_cm && $base > 10) ? 2.0 : 1.0;

            if ($note !== false && $base > 0) {
                $note_10 = ($note / $base) * 10;
                $total_pts_pond += ($note_10 * $coef);
                $total_coef += $coef;
            }
        }

        $moyenne = ($total_coef > 0) ? $total_pts_pond / $total_coef : 0;
        
        // Détermination de l'appréciation
        if($moyenne >= 9) $appr = "Excellent";
        elseif($moyenne >= 8) $appr = "Très Bien";
        elseif($moyenne >= 7) $appr = "Bien";
        elseif($moyenne >= 6) $appr = "Assez Bien";
        elseif($moyenne >= 5) $appr = "Passable";
        else $appr = "Insuffisant";

        $eleve['moyenne'] = $moyenne;
        $eleve['appreciation'] = $appr;
        $eleves_list[] = $eleve;
    }

    // Trier par moyenne décroissante
    usort($eleves_list, function($a, $b) {
        return $b['moyenne'] <=> $a['moyenne'];
    });
}

$trimestres = ['1' => '1er Trimestre', '2' => '2ème Trimestre', '3' => '3ème Trimestre'];
$page_title = "Gestion des Bulletins";
include 'templates/header.php'; ?>

<div class="container mt-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-file-invoice text-danger me-2"></i> Bulletins de Notes</h2>
        <?php if (empty($annee_active)): ?>
            <span class="badge bg-danger">Aucune année active</span>
        <?php else: ?>
            <span class="badge bg-primary">Année : <?php echo htmlspecialchars($annee_active['libelle']); ?></span>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body bg-light">
            <form action="bulletins.php" method="GET" class="row g-3 align-items-end">
                
                <div class="col-lg-5 col-md-12">
                    <label for="classe_id" class="form-label fw-bold">Classe</label>
                    <select class="form-select" name="classe_id" required>
                        <option value="">-- Choisir une classe --</option>
                        <?php foreach ($classes_list as $classe): ?>
                            <option value="<?php echo $classe['id']; ?>" <?php echo ($classe_id_sel == $classe['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($classe['niveau'] . ' - ' . $classe['section']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-lg-4 col-md-6 col-12">
                    <label for="trimestre" class="form-label fw-bold">Période</label>
                    <select class="form-select" name="trimestre" required>
                        <?php foreach ($trimestres as $num => $lib): ?>
                            <option value="<?php echo $num; ?>" <?php echo ($trimestre_sel == $num) ? 'selected' : ''; ?>>
                                <?php echo $lib; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-lg-3 col-md-6 col-12">
                    <button type="submit" class="btn btn-primary w-100 btn-ux" data-ux="loading">
                        <i class="fas fa-search me-2"></i> Afficher
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($classe_id_sel && $trimestre_sel): ?>
        <div class="card shadow border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-primary">Liste des élèves</h5>
                <span class="badge bg-secondary"><?php echo count($eleves_list); ?> élèves</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Matricule</th>
                            <th>Nom & Prénom(s)</th>
                            <th class="text-center">Moyenne</th>
                            <th class="text-center">Appréciation</th>
                            <th class="text-center" style="width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($eleves_list)): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">Aucun élève trouvé dans cette classe.</td></tr>
                        <?php endif; ?>
                        
                        <?php foreach ($eleves_list as $eleve): ?>
                            <tr>
                                <td class="fw-bold text-muted"><?php echo htmlspecialchars($eleve['matricule']); ?></td>
                                <td><?php echo htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenoms']); ?></td>
                                <td class="text-center fw-bold">
                                    <span class="<?php echo ($eleve['moyenne'] < 5) ? 'text-danger' : 'text-success'; ?>">
                                        <?php echo number_format($eleve['moyenne'], 2); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?php 
                                        if($eleve['moyenne'] >= 7) echo 'bg-success';
                                        elseif($eleve['moyenne'] >= 5) echo 'bg-info';
                                        else echo 'bg-warning text-dark';
                                    ?>">
                                        <?php echo $eleve['appreciation']; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group" role="group">
                                        
                                        <a href="bulletin_view.php?eleve_id=<?php echo $eleve['id']; ?>&trimestre=<?php echo $trimestre_sel; ?>" 
                                           class="btn btn-primary btn-sm btn-ux" 
                                           data-ux="loading"
                                           title="Voir à l'écran avant impression">
                                            <i class="fas fa-eye"></i> Aperçu
                                        </a>

                                        <a href="bulletin_pdf.php?eleve_id=<?php echo $eleve['id']; ?>&trimestre=<?php echo $trimestre_sel; ?>" 
                                           target="_blank" 
                                           class="btn btn-outline-danger btn-sm" 
                                           title="Télécharger le PDF">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

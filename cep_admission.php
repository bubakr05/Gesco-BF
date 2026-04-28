<?php
require 'session_check.php';
require 'config/db.php';

if (!isset($_GET['classe_id'])) {
    die("Aucune classe spécifiée.");
}
$classe_id = (int)$_GET['classe_id'];

// 1. Récupérer Classe & Année Active
$annee_id = (int)($selected_annee_id ?? 0);
$sql_annee = 'SELECT * FROM annees_scolaires WHERE id = ?';
$params_annee = [$annee_id];
$sql_annee .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_annee, $ecole_id);
$stmt_annee = $pdo->prepare($sql_annee);
$stmt_annee->execute($params_annee);
$annee_active = $stmt_annee->fetch();
if (!$annee_active) die("Année scolaire non active.");

$sql_classe = 'SELECT * FROM classes WHERE id = ? AND annee_scolaires_id = ?';
$params_classe = [$classe_id, $annee_active['id']];
$sql_classe .= tenant_scope_sql('classes', 'classes', $params_classe, $ecole_id);
$stmt_classe = $pdo->prepare($sql_classe);
$stmt_classe->execute($params_classe);
$classe = $stmt_classe->fetch();
if (!$classe) die("Classe introuvable.");

// 2. Traitement du Formulaire
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_admission') {
    $moyennes = $_POST['moyenne'] ?? [];
    
    // Récupérer tous les élèves actifs ou redoublants de cette classe
    $stmt_all = $pdo->prepare('SELECT id FROM eleves WHERE classe_id = ? AND statut IN ("Actif", "Redoublant", "Diplômé")');
    $stmt_all->execute([$classe_id]);
    $all_ids = $stmt_all->fetchAll(PDO::FETCH_COLUMN);

    $count_admis = 0;
    $count_redoublant = 0;

    $pdo->beginTransaction();
    try {
        foreach ($all_ids as $eid) {
            // Save Manual Average
            $moy_val = isset($moyennes[$eid]) && $moyennes[$eid] !== '' ? (float)$moyennes[$eid] : null;
            $pdo->prepare('UPDATE eleves SET moyenne_cep = ? WHERE id = ?')->execute([$moy_val, $eid]);

            if ($moy_val !== null && $moy_val >= 5) {
                // Admis -> Diplômé
                $pdo->prepare('UPDATE eleves SET statut = "Diplômé" WHERE id = ?')->execute([$eid]);
                $count_admis++;
            } else {
                // Non Admis -> Redoublant (ou garde statut actuel si pas de moyenne ?)
                // On considère que si on délibère, on fixe le sort.
                $pdo->prepare('UPDATE eleves SET statut = "Redoublant" WHERE id = ?')->execute([$eid]);
                $count_redoublant++;
            }
        }
        $pdo->commit();
        $message = '<div class="alert alert-success"><i class="fas fa-check-double me-2"></i>Délibération validée ! ' . $count_admis . ' admis (Diplômés) et ' . $count_redoublant . ' ajournés (Redoublants).</div>';
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = '<div class="alert alert-danger">Erreur : ' . $e->getMessage() . '</div>';
    }
}

// 3. Récupérer les élèves pour affichage
$stmt_eleves = $pdo->prepare('SELECT id, matricule, nom, prenoms, date_naissance, statut, moyenne_cep FROM eleves WHERE classe_id = ? ORDER BY nom, prenoms');
$stmt_eleves->execute([$classe_id]);
$eleves = $stmt_eleves->fetchAll();

// Fonction de calcul de moyenne (identique à celle de cep_resultats.php)
function getMoyenneCEP($pdo, $eleve_id, $annee_id) {
    $sql = "SELECT n.note, n.note_sur, m.sur_combien as matiere_sur
            FROM notes n
            JOIN matieres m ON n.matiere_id = m.id
            WHERE n.eleve_id = ? AND n.type_evaluation = 'CEP' AND n.annee_scolaires_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$eleve_id, $annee_id]);
    $notes = $stmt->fetchAll();
    
    if (empty($notes)) return null;

    $total_pts_pond = 0;
    $total_coef = 0;
    foreach ($notes as $n) {
        $note = (float)$n['note'];
        $sur_pour_coef = (float)$n['matiere_sur'];
        $coef = ($sur_pour_coef > 10) ? 2.0 : 1.0;
        
        $note_10 = ($note / (float)$n['note_sur']) * 10;
        $total_pts_pond += ($note_10 * $coef);
        $total_coef += $coef;
    }
    
    return ($total_coef > 0) ? $total_pts_pond / $total_coef : null;
}


// Helper pour la mention
function getMention($moy) {
    if ($moy === false || $moy === null || $moy === '') return '-';
    $m = (float)$moy;
    if ($m < 5) return 'Insuffisant';
    if ($m < 6) return 'Passable';
    if ($m < 7) return 'Assez Bien';
    if ($m < 8) return 'Bien';
    if ($m < 9) return 'Très Bien';
    return 'Excellent';
}


$page_title = "Délibération CEP - " . $classe['niveau'] . ' ' . $classe['section'];
include 'templates/header.php';
?>

<div class="container mt-5 mb-5 align-items-center">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0"><i class="fas fa-user-graduate text-success me-2"></i> Délibération CEP</h2>
            <p class="text-muted small mb-0">Saisissez la moyenne pour obtenir automatiquement la mention et le statut.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="cep_liste_admis_pdf.php?classe_id=<?php echo $classe_id; ?>" target="_blank" class="btn btn-outline-danger shadow-sm">
                <i class="fas fa-file-pdf me-2"></i>Imprimer Liste des Admis
            </a>
            <a href="cep_suivi_classe.php?classe_id=<?php echo $classe_id; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Retour</a>
        </div>
    </div>

    <?php echo $message; ?>

    <form action="" method="POST" id="formAdmission" onsubmit="return confirm('Confirmez-vous la validation des résultats de la délibération ?');">
        <input type="hidden" name="action" value="save_admission">
        
        <div class="card shadow border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-striped">
                    <thead class="table-dark text-center">
                        <tr>
                            <th class="ps-4 text-start">Matricule</th>
                            <th class="text-start">Nom & Prénom(s)</th>
                            <th>Date Naissance</th>
                            <th class="bg-primary border-start border-light" width="120">Moyenne CEP (/10)</th>
                            <th class="bg-primary border-end border-light">Mention</th>
                            <th>Statut Actuel</th>
                            <th class="bg-success text-white">RÉSULTAT</th>

                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($eleves)): ?>
                            <tr><td colspan="7" class="text-center py-4">Aucun élève trouvé.</td></tr>
                        <?php endif; ?>

                        <?php foreach ($eleves as $el): 
                            $is_admis = ($el['statut'] === 'Diplômé');
                            
                            // Priorité : Moyenne Manuelle > Moyenne Calculée
                            $moy_calc = getMoyenneCEP($pdo, $el['id'], $annee_active['id']);
                            $moy_stored = $el['moyenne_cep'];
                            
                            $is_auto = false;
                            if ($moy_stored !== null && $moy_stored !== '') {
                                $val_afficher = $moy_stored;
                            } elseif ($moy_calc !== false && $moy_calc !== null) {
                                $val_afficher = number_format($moy_calc, 2);
                                $is_auto = true;
                            } else {
                                $val_afficher = '';
                            }
                            
                            $mention = getMention($val_afficher);
                        ?>
                        <tr class="row-eleve <?php echo ($val_afficher !== '' && (float)$val_afficher >= 5) ? 'table-success' : ''; ?>">

                            <td class="ps-4 fw-bold font-monospace text-start"><?php echo htmlspecialchars($el['matricule']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($el['nom'] . ' ' . $el['prenoms']); ?>
                            </td>
                            <td class="text-center"><?php echo date('d/m/Y', strtotime($el['date_naissance'])); ?></td>
                            
                            <!-- Moyenne Input -->
                            <td class="text-center border-start p-1">
                                <input type="number" 
                                       step="0.01" 
                                       min="0" 
                                       max="10" 
                                       name="moyenne[<?php echo $el['id']; ?>]" 
                                       class="form-control text-center fw-bold input-moyenne" 
                                       value="<?php echo $val_afficher; ?>"
                                       data-id="<?php echo $el['id']; ?>"
                                       placeholder="-">

                            </td>
                            
                            <!-- Mention -->
                            <td class="text-center border-end small text-muted fst-italic cell-mention" id="mention-<?php echo $el['id']; ?>">
                                <?php echo $mention; ?>
                            </td>

                            <td class="text-center">
                                <span class="badge <?php echo ($el['statut'] == 'Diplômé') ? 'bg-success' : 'bg-secondary'; ?>">
                                    <?php echo htmlspecialchars($el['statut']); ?>
                                </span>
                            </td>
                            <td class="text-center bg-light border-start fw-bold cell-resultat">
                                <?php if ($val_afficher !== ''): ?>
                                    <span class="<?php echo (float)$val_afficher >= 5 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo (float)$val_afficher >= 5 ? 'ADMIS' : 'ÉCHEC'; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>

                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card-footer bg-white p-3 text-end sticky-bottom">
                <button type="submit" class="btn btn-success btn-lg fw-bold px-5 shadow">
                    <i class="fas fa-check-double me-2"></i> VALIDER LA DÉLIBÉRATION
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    function getMentionJs(moy) {
        if (moy === '' || moy === null || isNaN(moy)) return '-';
        if (moy < 5) return 'Insuffisant';
        if (moy < 6) return 'Passable';
        if (moy < 7) return 'Assez Bien';
        if (moy < 8) return 'Bien';
        if (moy < 9) return 'Très Bien';
        return 'Excellent';
    }


    const inputs = document.querySelectorAll('.input-moyenne');
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            const val = parseFloat(this.value);
            const id = this.dataset.id;
            const row = this.closest('tr');
            const mentionCell = document.getElementById('mention-' + id);
            const resultatCell = row.querySelector('.cell-resultat');

            // Update Mention
            mentionCell.textContent = getMentionJs(this.value);

            // Auto Result Logic
            if (!isNaN(val)) {
                if (val >= 5) {
                    resultatCell.innerHTML = '<span class="text-success">ADMIS</span>';
                    row.classList.add('table-success');
                } else {
                    resultatCell.innerHTML = '<span class="text-danger">ÉCHEC</span>';
                    row.classList.remove('table-success');
                }
            } else {

                resultatCell.innerHTML = '<span class="text-muted">-</span>';
                row.classList.remove('table-success');
            }
        });
    });
</script>

<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

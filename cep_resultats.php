<?php
require 'session_check.php';
require 'config/db.php';

if (!isset($_GET['classe_id'])) {
    die("Classe non spécifiée");
}
$classe_id = (int)$_GET['classe_id'];

try {
    $annee_id = (int)($selected_annee_id ?? 0);
    $sql_annee = 'SELECT * FROM annees_scolaires WHERE id = ?';
    $params_annee = [$annee_id];
    $sql_annee .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_annee, $ecole_id);
    $stmt_annee = $pdo->prepare($sql_annee);
    $stmt_annee->execute($params_annee);
    $annee_active = $stmt_annee->fetch();
    if (!$annee_active) die("Aucune année active");

    $sql_classe = 'SELECT * FROM classes WHERE id = ? AND annee_scolaires_id = ?';
    $params_classe = [$classe_id, $annee_active['id']];
    $sql_classe .= tenant_scope_sql('classes', 'classes', $params_classe, $ecole_id);
    $stmt_classe = $pdo->prepare($sql_classe);
    $stmt_classe->execute($params_classe);
    $classe = $stmt_classe->fetch();
    if (!$classe) die("Classe introuvable");

    $stmt_eleves = $pdo->prepare('SELECT id, matricule, nom, prenoms FROM eleves WHERE classe_id = ? AND statut IN ("Actif", "Diplômé", "Redoublant") ORDER BY nom, prenoms');
    $stmt_eleves->execute([$classe_id]);
    $eleves = $stmt_eleves->fetchAll();

    function getMoyenneEvaluation($pdo, $eleve_id, $type_eval, $annee_id) {
        $sql = "SELECT n.note, n.note_sur, m.sur_combien as matiere_sur
                FROM notes n
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.eleve_id = ? AND n.type_evaluation = ? AND n.annee_scolaires_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$eleve_id, $type_eval, $annee_id]);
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


    $results = [];
    foreach ($eleves as $el) {
        $results[] = [
            'id' => $el['id'],
            'matricule' => $el['matricule'],
            'nom_complet' => $el['nom'] . ' ' . $el['prenoms'],
            'eb1' => getMoyenneEvaluation($pdo, $el['id'], 'EB1', $annee_active['id']),
            'eb2' => getMoyenneEvaluation($pdo, $el['id'], 'EB2', $annee_active['id']),
            'eb3' => getMoyenneEvaluation($pdo, $el['id'], 'EB3', $annee_active['id']),
            'cep' => getMoyenneEvaluation($pdo, $el['id'], 'CEP', $annee_active['id'])
        ];
    }

} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}

$page_title = "Résultats CEP - " . $classe['niveau'] . ' ' . $classe['section'];
include 'templates/header.php';
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-chart-line text-info me-2"></i> Tableau de Synthèse des Résultats (CEP)</h2>
        <a href="cep_suivi_classe.php?classe_id=<?php echo $classe_id; ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Retour au suivi
        </a>
    </div>

    <div class="card shadow border-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0 align-middle">
                <thead class="table-dark text-center">
                    <tr>
                        <th rowspan="2" class="align-middle">Matricule</th>
                        <th rowspan="2" class="align-middle text-start">Nom & Prénom(s)</th>
                        <th colspan="3">Examens Blancs (Moyennes / 10)</th>
                        <th rowspan="2" class="align-middle bg-success text-white">CEP FINAL (/10)</th>
                    </tr>
                    <tr>
                        <th width="12%">EB 1</th>
                        <th width="12%">EB 2</th>
                        <th width="12%">EB 3</th>

                    </tr>
                </thead>
                <tbody class="text-center">
                    <?php if (empty($results)): ?>
                        <tr><td colspan="6" class="py-4 text-muted">Aucun élève trouvé.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($results as $res): ?>
                    <tr>
                        <td class="fw-bold"><?php echo htmlspecialchars($res['matricule']); ?></td>
                        <td class="text-start"><?php echo htmlspecialchars($res['nom_complet']); ?></td>
                        <td>
                            <?php if ($res['eb1'] === null): ?>
                                <span class="text-muted small">-</span>
                            <?php else: ?>
                                <span class="badge <?php echo $res['eb1'] >= 5 ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo number_format($res['eb1'], 2); ?>
                                </span>

                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($res['eb2'] === null): ?>
                                <span class="text-muted small">-</span>
                            <?php else: ?>
                                <span class="badge <?php echo $res['eb2'] >= 5 ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo number_format($res['eb2'], 2); ?>
                                </span>

                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($res['eb3'] === null): ?>
                                <span class="text-muted small">-</span>
                            <?php else: ?>
                                <span class="badge <?php echo $res['eb3'] >= 5 ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo number_format($res['eb3'], 2); ?>
                                </span>

                            <?php endif; ?>
                        </td>
                        <td class="bg-light">
                             <?php if ($res['cep'] === null): ?>
                                 <span class="text-muted small">-</span>
                             <?php else: ?>
                                 <span class="h5 m-0 fw-bold <?php echo $res['cep'] >= 5 ? 'text-success' : 'text-danger'; ?>">
                                     <?php echo number_format($res['cep'], 2); ?>
                                 </span>
                             <?php endif; ?>

                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

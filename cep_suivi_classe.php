<?php
require 'session_check.php';
require 'config/db.php';

// --- 1. VÉRIFICATION DES PARAMÈTRES ET SÉCURITÉ ---
if (!isset($_GET['classe_id'])) {
    header('Location: cep.php?error=Aucune classe sélectionnée.');
    exit;
}
$classe_id_sel = (int)$_GET['classe_id'];

// 1a. Récupérer l'année active
$annee_id = (int)($selected_annee_id ?? 0);
$sql_annee = 'SELECT id FROM annees_scolaires WHERE id = ?';
$params_annee = [$annee_id];
$sql_annee .= tenant_scope_sql('annees_scolaires', 'annees_scolaires', $params_annee, $ecole_id);
$stmt_annee = $pdo->prepare($sql_annee);
$stmt_annee->execute($params_annee);
$annee_active = $stmt_annee->fetch();
if (!$annee_active) {
    header('Location: cep.php?error=Aucune année active.');
    exit;
}

// 1b. Récupérer les infos de la classe
$sql_classe = 'SELECT c.*, e.nom, e.prenoms 
     FROM classes c 
     LEFT JOIN enseignants e ON c.enseignant_id = e.id 
     WHERE c.id = ? AND c.annee_scolaires_id = ?';
$params_classe = [$classe_id_sel, $annee_active['id']];
$sql_classe .= tenant_scope_sql('c', 'classes', $params_classe, $ecole_id);
$stmt_classe = $pdo->prepare($sql_classe);
$stmt_classe->execute($params_classe);
$classe_info = $stmt_classe->fetch();

// 1c. Vérifications de sécurité
if (!$classe_info) {
    header('Location: cep.php?error=Classe introuvable.');
    exit;
}
if ($classe_info['niveau'] != 'CM2') {
    header('Location: cep.php?error=Cette classe n\'est pas un CM2.');
    exit;
}
if ($role == 'Enseignant' && $classe_info['enseignant_id'] != ($_SESSION['enseignant_id'] ?? 0)) {
    header('Location: cep.php?error=Accès non autorisé à cette classe.');
    exit;
}

// 2. Récupérer la liste des élèves (infos nécessaires pour l'examen)
$sql_eleves = 'SELECT id, matricule, nom, prenoms, sexe, date_naissance, lieu_naissance 
     FROM eleves 
     WHERE classe_id = ? AND statut IN ("Actif", "Diplômé", "Redoublant")';
$params_eleves = [$classe_id_sel];
if (table_has_column($pdo, 'eleves', 'ecole_id')) {
    $sql_eleves .= ' AND ecole_id = ?';
    $params_eleves[] = $ecole_id;
}
$sql_eleves .= ' ORDER BY nom, prenoms';
$stmt_eleves = $pdo->prepare($sql_eleves);
$stmt_eleves->execute($params_eleves);
$eleves_list = $stmt_eleves->fetchAll();

// 2b. Liste des candidats ayant reussi l'examen blanc (EB1/EB2/EB3)
$eb_sel = $_GET['eb'] ?? 'EB1';
$eb_allowed = ['EB1', 'EB2', 'EB3'];
if (!in_array($eb_sel, $eb_allowed, true)) {
    $eb_sel = 'EB1';
}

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
        if ((float)$n['note_sur'] <= 0) continue;
        $note_10 = ($note / (float)$n['note_sur']) * 10;
        $total_pts_pond += ($note_10 * $coef);
        $total_coef += $coef;
    }

    return ($total_coef > 0) ? $total_pts_pond / $total_coef : null;
}

$reussites_eb = [];
foreach ($eleves_list as $el) {
    $moy = getMoyenneEvaluation($pdo, $el['id'], $eb_sel, $annee_active['id']);
    if ($moy !== null && $moy >= 5) {
        $reussites_eb[] = [
            'matricule' => $el['matricule'],
            'nom_complet' => $el['nom'] . ' ' . $el['prenoms'],
            'moyenne' => $moy
        ];
    }
}
$page_title = "Suivi CEP";
include 'templates/header.php';
?>

<div class="container mt-5">
    <h2>
        <a href="cep.php" class="btn btn-light btn-sm me-2">&larr;</a>
        Suivi CEP : Classe <?php echo htmlspecialchars($classe_info['niveau'] . ' - ' . $classe_info['section']); ?>
    </h2>
    <p class="lead">
        Enseignant : <strong><?php echo htmlspecialchars($classe_info['prenoms'] . ' ' . $classe_info['nom']); ?></strong>
    </p>

    <?php // Affichage des messages
    if (isset($_GET['success'])) echo '<div class="alert alert-success">' . htmlspecialchars($_GET['success']) . '</div>';
    if (isset($_GET['error'])) echo '<div class="alert alert-danger">' . htmlspecialchars($_GET['error']) . '</div>';
    ?>

    <div class="card card-body bg-light mb-4">
        <div class="row">
            <div class="col-md-6 border-end">
                <h5>Saisie des Examens Blancs</h5>
                <div class="d-grid gap-2">
                    <a href="gestion_notes_classe.php?classe_id=<?php echo $classe_id_sel; ?>&trimestre=3&type_eval=EB1" class="btn btn-outline-primary">
                        <i class="fas fa-edit me-2"></i>Examen Blanc n°1
                    </a>
                    <a href="gestion_notes_classe.php?classe_id=<?php echo $classe_id_sel; ?>&trimestre=3&type_eval=EB2" class="btn btn-outline-primary">
                        <i class="fas fa-edit me-2"></i>Examen Blanc n°2
                    </a>
                    <a href="gestion_notes_classe.php?classe_id=<?php echo $classe_id_sel; ?>&trimestre=3&type_eval=EB3" class="btn btn-outline-primary">
                        <i class="fas fa-edit me-2"></i>Examen Blanc n°3
                    </a>
                </div>
            </div>
            <div class="col-md-6">
                <h5>Notes Finales & Documents</h5>
                <div class="d-grid gap-2">
                    <a href="gestion_notes_classe.php?classe_id=<?php echo $classe_id_sel; ?>&trimestre=3&type_eval=CEP" class="btn btn-dark">
                        <i class="fas fa-trophy me-2"></i>Saisir Notes CEP Officiel
                    </a>
                    <a href="cep_resultats.php?classe_id=<?php echo $classe_id_sel; ?>" class="btn btn-info text-white">
                        <i class="fas fa-chart-bar me-2"></i>Consulter le Tableau des Résultats
                    </a>
                    <a href="cep_admission.php?classe_id=<?php echo $classe_id_sel; ?>" class="btn btn-success fw-bold">
                        <i class="fas fa-user-graduate me-2"></i>Saisir Admission / Résultats
                    </a>
                    <a href="cep_liste_candidats_pdf.php?classe_id=<?php echo $classe_id_sel; ?>" target="_blank" class="btn btn-danger">
                        <i class="fas fa-file-pdf me-2"></i>Générer la Liste des Candidats (PDF)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-body bg-white border mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h5 class="mb-1">Reussite Examen Blanc</h5>
                <div class="text-muted small">Candidats ayant obtenu au moins 5/10.</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="cep_suivi_classe.php?classe_id=<?php echo $classe_id_sel; ?>&eb=EB1" class="btn btn-sm <?php echo $eb_sel === 'EB1' ? 'btn-primary' : 'btn-outline-primary'; ?>">EB1</a>
                <a href="cep_suivi_classe.php?classe_id=<?php echo $classe_id_sel; ?>&eb=EB2" class="btn btn-sm <?php echo $eb_sel === 'EB2' ? 'btn-primary' : 'btn-outline-primary'; ?>">EB2</a>
                <a href="cep_suivi_classe.php?classe_id=<?php echo $classe_id_sel; ?>&eb=EB3" class="btn btn-sm <?php echo $eb_sel === 'EB3' ? 'btn-primary' : 'btn-outline-primary'; ?>">EB3</a>
                <a href="cep_liste_reussite_eb_pdf.php?classe_id=<?php echo $classe_id_sel; ?>&eb=<?php echo $eb_sel; ?>" target="_blank" class="btn btn-sm btn-danger">
                    <i class="fas fa-file-pdf me-1"></i>Liste PDF
                </a>
            </div>
        </div>

        <div class="table-responsive mt-3">
            <table class="table table-sm table-striped table-bordered mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Matricule</th>
                        <th>Nom & Prénom(s)</th>
                        <th class="text-center">Moyenne <?php echo htmlspecialchars($eb_sel); ?> (/10)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reussites_eb)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">Aucun candidat reussi pour <?php echo htmlspecialchars($eb_sel); ?>.</td></tr>
                    <?php else: ?>
                        <?php foreach ($reussites_eb as $r): ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($r["matricule"]); ?></td>
                                <td><?php echo htmlspecialchars($r["nom_complet"]); ?></td>
                                <td class="text-center"><span class="badge bg-success"><?php echo number_format($r["moyenne"], 2); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <h4>Liste des Élèves (Candidats)</h4>
    <div class="table-responsive">
        <table class="table table-striped table-hover table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Matricule</th>
                    <th>Nom & Prénom(s)</th>
                    <th>Sexe</th>
                    <th>Date de Naissance</th>
                    <th>Lieu de Naissance</th>
                    <th>Action (Individuelle)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($eleves_list)): ?>
                        <tr><td colspan="6" class="text-center">Aucun élève actif dans cette classe.</td></tr>
                <?php endif; ?>
                
                <?php foreach ($eleves_list as $eleve): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($eleve['matricule']); ?></strong></td>
                        <td><?php echo htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenoms']); ?></td>
                        <td><?php echo $eleve['sexe'] == 'M' ? 'Masculin' : 'Féminin'; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($eleve['date_naissance'])); ?></td>
                        <td><?php echo htmlspecialchars($eleve['lieu_naissance']); ?></td>
                        <td class="text-center">
                            <a href="cep_fiche_eleve_pdf.php?eleve_id=<?php echo $eleve['id']; ?>" target="_blank" class="btn btn-outline-danger btn-sm">
                                Fiche d'inscription (PDF)
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

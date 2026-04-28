<?php
require 'session_check.php';
require 'config/db.php';

if (!isset($_GET['id'])) {
    header('Location: eleves.php');
    exit;
}

$eleve_id = (int)$_GET['id'];

// 1. Récupérer les infos de l'élève
$sql_el = '
    SELECT e.*, c.niveau, c.section, c.id as classe_id
    FROM eleves e
    LEFT JOIN classes c ON e.classe_id = c.id
    WHERE e.id = ?
';
$params_el = [$eleve_id];
if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
    $sql_el .= ' AND e.ecole_id = ?';
    $params_el[] = (int)($_SESSION['ecole_id'] ?? 1);
}
if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
    $sql_el .= ' AND (c.id IS NULL OR c.ecole_id = ?)';
    $params_el[] = (int)($_SESSION['ecole_id'] ?? 1);
}
$stmt = $pdo->prepare($sql_el);
$stmt->execute($params_el);
$eleve = $stmt->fetch();

if (!$eleve) {
    die("Eleve introuvable.");
}

// 2. Récupérer l'année sélectionnée
$annee_active = $annee_scolaire_info ?: null;

// 2b. Récupérer TOUTES les inscriptions (pour l'onglet Historique)
$sql_hist = "
    SELECT i.*, a.libelle as annee, c.niveau, c.section, a.active
    FROM inscriptions i
    JOIN annees_scolaires a ON i.annee_id = a.id
    JOIN classes c ON i.classe_id = c.id
    WHERE i.eleve_id = ?
";
$params_hist = [$eleve_id];
if (function_exists('table_has_column') && table_has_column($pdo, 'inscriptions', 'ecole_id')) {
    $sql_hist .= ' AND i.ecole_id = ?';
    $params_hist[] = (int)($_SESSION['ecole_id'] ?? 1);
}
if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
    $sql_hist .= ' AND c.ecole_id = ?';
    $params_hist[] = (int)($_SESSION['ecole_id'] ?? 1);
}
if (function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
    $sql_hist .= ' AND a.ecole_id = ?';
    $params_hist[] = (int)($_SESSION['ecole_id'] ?? 1);
}
$sql_hist .= ' ORDER BY a.date_debut DESC';
$stmt_hist = $pdo->prepare($sql_hist);
$stmt_hist->execute($params_hist);
$all_inscriptions = $stmt_hist->fetchAll();

// 2c. Si on consulte une année archivée, utiliser la classe de CETTE année-là
$is_archive = ($selected_annee_id != ($annee_active['id'] ?? null));
$inscription_selected = null;
foreach ($all_inscriptions as $ins) {
    if ($ins['annee_id'] == $selected_annee_id) {
        $inscription_selected = $ins;
        break;
    }
}
if ($inscription_selected) {
    // Remplacer les infos de classe par celles de l'inscription historique
    $eleve['classe_id'] = $inscription_selected['classe_id'];
    $eleve['niveau'] = $inscription_selected['niveau'];
    $eleve['section'] = $inscription_selected['section'];
}

$ecole = [];
if (table_has_column($pdo, 'ecole_info', 'ecole_id')) {
    $stmt_ecole = $pdo->prepare('SELECT * FROM ecole_info WHERE ecole_id = ? LIMIT 1');
    $stmt_ecole->execute([(int)($_SESSION['ecole_id'] ?? 1)]);
    $ecole = $stmt_ecole->fetch() ?: [];
} else {
    try {
        $ecole = $pdo->query('SELECT * FROM ecole_info ORDER BY id ASC LIMIT 1')->fetch() ?: [];
    } catch (Exception $e) {
        $ecole = [];
    }
}

$school_name = trim((string)($ecole['nom_ecole'] ?? ''));
if ($school_name === '') {
    $school_name = 'Ecole primaire';
}

$school_logo = trim((string)($ecole['logo_path'] ?? ''));
$school_phone = trim((string)($ecole['telephone'] ?? ''));
$director_title = trim((string)($ecole['titre_directeur'] ?? 'Le Directeur'));


// 3. Fonction pour calculer la moyenne et le rang (similaire à bulletin_view.php)
function getPerformance($pdo, $eleve_id, $classe_id, $trimestre, $annee_id) {
    // A. Récupérer niveau de la classe
    $stmt_c = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
    $stmt_c->execute([$classe_id]);
    $classe_info = $stmt_c->fetch();
    $niveau = $classe_info['niveau'] ?? '';
    $is_cm = in_array($niveau, ['CM1', 'CM2']);

    // B. Récupérer matières
    $stmt_mat = $pdo->prepare('SELECT id, libelle, sur_combien FROM matieres WHERE niveau = ?');
    $stmt_mat->execute([$niveau]);
    $matieres = $stmt_mat->fetchAll();

    // C. Calculer moyenne de l'élève
    $total_pts_pond = 0;
    $total_coef = 0;
    foreach($matieres as $m) {
        // EXCLUSION CM2
        if ($niveau == 'CM2' && (stripos($m['libelle'], 'Physique') !== false || stripos($m['libelle'], 'Sport') !== false)) {
            continue;
        }

        $stmt_n = $pdo->prepare("SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition'");
        $stmt_n->execute([$eleve_id, $m['id'], $trimestre, $annee_id]);
        $note = $stmt_n->fetchColumn();

        $base = (float)$m['sur_combien'];
        $coef = ($is_cm && $base > 10) ? 2.0 : 1.0;

        if ($note !== false) {
            $note_10 = ($note / $base) * 10;
            $total_pts_pond += ($note_10 * $coef);
            $total_coef += $coef;
        }
    }
    $moyenne = ($total_coef > 0) ? $total_pts_pond / $total_coef : 0;

    // D. Calculer Rang
    $rang = '-';
    if ($total_coef > 0) {
        $stmt_all = $pdo->prepare('SELECT id FROM eleves WHERE classe_id = ? AND statut IN ("Actif", "Redoublant")');
        $stmt_all->execute([$classe_id]);
        $all_eleves = $stmt_all->fetchAll(PDO::FETCH_COLUMN);

        $moyennes_classe = [];
        foreach($all_eleves as $eid) {
            $pts_p = 0; $coef_p = 0;
            foreach($matieres as $m) {
                if ($niveau == 'CM2' && (stripos($m['libelle'], 'Physique') !== false || stripos($m['libelle'], 'Sport') !== false)) {
                    continue;
                }
                $stmt_n = $pdo->prepare("SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition'");
                $stmt_n->execute([$eid, $m['id'], $trimestre, $annee_id]);
                $n = $stmt_n->fetchColumn();
                $b = (float)$m['sur_combien'];
                $c = ($is_cm && $b > 10) ? 2.0 : 1.0;
                if($n !== false) {
                    $pts_p += ($n / $b) * 10 * $c;
                    $coef_p += $c;
                }
            }
            $moyennes_classe[$eid] = ($coef_p > 0) ? $pts_p / $coef_p : 0;
        }
        arsort($moyennes_classe);
        $rank_num = array_search($eleve_id, array_keys($moyennes_classe)) + 1;
        $rang = $rank_num . ($rank_num == 1 ? 'er' : 'ème');
    }

    return ['moyenne' => $moyenne, 'rang' => $rang, 'has_notes' => ($total_coef > 0 && $total_pts_pond > 0)];
}


// 4. Fonction pour récupérer les notes faibles (Note < 5/10)
function getFailingNotes($pdo, $eleve_id, $classe_id, $annee_id) {
    // Récupérer niveau
    $stmt_niv = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
    $stmt_niv->execute([$classe_id]);
    $niveau = $stmt_niv->fetchColumn();

    // Récupérer matières
    $stmt_mat = $pdo->prepare('SELECT id, libelle, sur_combien FROM matieres WHERE niveau = ?');
    $stmt_mat->execute([$niveau]);
    $matieres = $stmt_mat->fetchAll();

    $failing_notes = [];

    foreach($matieres as $m) {
        // EXCLUSION CM2
        if ($niveau == 'CM2' && (stripos($m['libelle'], 'Physique') !== false || stripos($m['libelle'], 'Sport') !== false)) {
            continue;
        }

        for($t=1; $t<=3; $t++) {
            $stmt_n = $pdo->prepare("SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition'");
            $stmt_n->execute([$eleve_id, $m['id'], $t, $annee_id]);
            $note = $stmt_n->fetchColumn();

            if ($note !== false) {
                $base = (float)$m['sur_combien'];
                $note_10 = ($note / $base) * 10;

                if ($note_10 < 5) {
                    $failing_notes[] = [
                        'libelle' => $m['libelle'],
                        'note' => $note,
                        'sur' => $base,
                        'trimestre' => $t
                    ];
                }
            }
        }
    }
    return $failing_notes;
}


$page_title = "Dossier Élève - " . $eleve['nom'];
include 'templates/header.php';
?>

<style>
.profile-header {
    background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%);
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
    border-radius: 0 0 20px 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.profile-img {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    border: 5px solid white;
    object-fit: cover;
    background-color: #f8f9fa;
}
.nav-pills .nav-link {
    color: #495057;
    margin-right: 10px;
    border-radius: 50px;
    padding: 10px 25px;
    font-weight: 500;
}
.nav-pills .nav-link.active {
    background-color: #0d6efd;
    box-shadow: 0 2px 5px rgba(13, 110, 253, 0.3);
}
.info-label {
    font-weight: bold;
    color: #6c757d;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.info-value {
    font-size: 1.1rem;
    font-weight: 500;
    color: #212529;
    margin-bottom: 1.5rem;
}

/* Container pour les cartes avec espace pour les bordures */
#student-card-container {
    padding: 10px;
}

/* Styles pour la carte d'identité scolaire */
.student-card {
    width: 85.6mm;
    height: 54mm;
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border: none;
    border-radius: 10px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    overflow: visible;
    position: relative;
    page-break-after: always;
}

/* Bordures colorées du Burkina Faso */
.student-card::before {
    content: '';
    position: absolute;
    top: -5px;
    left: -5px;
    right: -5px;
    height: 5px;
    background: #009e49; /* Vert en haut */
    z-index: 1;
    border-radius: 10px 10px 0 0;
}

.student-card::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: -5px;
    right: -5px;
    height: 5px;
    background: #ce1126; /* Rouge en bas */
    z-index: 1;
    border-radius: 0 0 10px 10px;
}

/* Bordures jaunes sur les côtés */
.student-card-front,
.student-card-back {
    position: relative;
}

.student-card-front::before,
.student-card-back::before {
    content: '';
    position: absolute;
    top: -5px;
    left: -5px;
    bottom: -5px;
    width: 5px;
    background: #fcd116; /* Jaune à gauche */
    z-index: 1;
}

.student-card-front::after,
.student-card-back::after {
    content: '';
    position: absolute;
    top: -5px;
    right: -5px;
    bottom: -5px;
    width: 5px;
    background: #fcd116; /* Jaune à droite */
    z-index: 1;
}

/* RECTO */
.student-card-front .card-header-section {
    background: linear-gradient(135deg, #f8f9fa 0%, #eef2f7 100%);
    padding: 4px 8px 5px;
    display: grid;
    grid-template-columns: 26px 1fr;
    gap: 6px;
    align-items: center;
    border-bottom: 1px solid #dee2e6;
}

.ministry-logo {
    width: 26px;
    height: 26px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    overflow: hidden;
    background: #ffffff;
    border: 1px solid rgba(0,0,0,0.08);
}

.ministry-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.ministry-text {
    text-align: left;
    color: #212529;
    width: 100%;
}

.ministry-name-short {
    font-size: 5.8px;
    font-weight: 600;
    line-height: 1.1;
    margin-bottom: 1px;
    color: #495057;
    text-transform: uppercase;
}

.school-name-card {
    font-size: 8px;
    font-weight: bold;
    line-height: 1.2;
    margin-bottom: 1px;
    color: #212529;
    letter-spacing: 0.25px;
    text-transform: uppercase;
}

.card-title-main {
    font-size: 6.6px;
    font-weight: bold;
    margin: 1px 0;
    letter-spacing: 0.3px;
    color: #212529;
}

.card-header-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
}

.academic-year,
.card-status-chip {
    font-size: 5.8px;
    font-weight: 500;
    color: #6c757d;
}

.card-status-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 1.5px 5px;
    border-radius: 999px;
    background: #e8f5e9;
    color: #1b5e20;
    font-weight: 700;
    text-transform: uppercase;
}

.card-body-section {
    display: grid;
    grid-template-columns: 25mm 1fr;
    padding: 6px 8px 5px;
    gap: 7px;
    align-items: start;
}

.student-photo {
    width: 25mm;
    height: 29mm;
    border: 1px solid #adb5bd;
    border-radius: 5px;
    overflow: hidden;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
}

.student-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.photo-placeholder {
    color: #6c757d;
    font-size: 18px;
}

.student-info {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.info-row {
    display: grid;
    grid-template-columns: 15mm 1fr;
    gap: 2px;
    font-size: 7.1px;
    line-height: 1.2;
    align-items: start;
}

.info-row .label {
    font-weight: bold;
    color: #495057;
    min-width: 0;
    text-transform: uppercase;
}

.info-row .value {
    color: #212529;
    font-weight: 600;
    text-transform: uppercase;
    word-break: break-word;
}

.info-row .value.value-mixed {
    text-transform: none;
}

.student-card-front .card-footer-section {
    padding: 0 8px 7px;
    border-top: none;
}

.card-contact-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3px 6px;
    margin-bottom: 4px;
}

.card-contact-item {
    min-width: 0;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    padding: 3px 4px;
}

.card-contact-item.card-contact-full {
    grid-column: 1 / -1;
}

.card-contact-item .contact-label {
    display: block;
    font-size: 5.5px;
    font-weight: 700;
    color: #6c757d;
    text-transform: uppercase;
    margin-bottom: 1px;
}

.card-contact-item .contact-value {
    display: block;
    font-size: 6.2px;
    line-height: 1.2;
    color: #212529;
    font-weight: 600;
    word-break: break-word;
}

.signature-section {
    display: flex;
    justify-content: flex-end;
}

.signature-line {
    text-align: center;
    border-top: 1px solid #495057;
    padding-top: 2px;
    width: 70px;
}

.signature-line small {
    font-size: 5.8px;
    color: #6c757d;
}

/* VERSO */
.student-card-back {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
}

.back-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #eef2f7 100%);
    color: #212529;
    padding: 6px 8px;
    text-align: center;
    border-bottom: 1px solid #dee2e6;
}

.back-header h6 {
    margin: 0;
    font-size: 8px;
    font-weight: bold;
    letter-spacing: 0.4px;
}

.back-content {
    padding: 8px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    height: calc(54mm - 27px);
    justify-content: space-between;
}

.back-student-summary {
    text-align: center;
    padding-top: 2px;
}

.back-student-summary .student-name {
    font-size: 8px;
    font-weight: 700;
    color: #212529;
    line-height: 1.2;
    text-transform: uppercase;
}

.back-student-summary .student-meta {
    font-size: 6.5px;
    color: #6c757d;
    margin-top: 2px;
}

.qr-section {
    text-align: center;
    margin-top: 0;
}

.qr-code {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 5px;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    margin-bottom: 4px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}

.qr-helper {
    font-size: 6.6px;
    line-height: 1.35;
    color: #495057;
    margin: 0 auto;
    max-width: 90%;
}

.qr-code canvas,
.qr-code img {
    display: block;
    width: 68px !important;
    height: 68px !important;
}

.validity-section {
    text-align: center;
    padding-top: 4px;
    border-top: 1px dashed #dee2e6;
    margin-top: 0;
}

.validity-section small {
    display: block;
    font-size: 5.8px;
    color: #6c757d;
    line-height: 1.3;
}

/* Media queries pour l'impression */
@media print {
    body * {
        visibility: hidden;
    }
    
    #student-card-container,
    #student-card-container * {
        visibility: visible;
    }
    
    #student-card-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    
    .student-card {
        box-shadow: none;
        border: 1px solid #000;
        margin: 10mm auto;
    }
    
    @page {
        size: A4;
        margin: 10mm;
    }
}
</style>

<div class="profile-header text-center">
    <div class="container">
        <?php if(!empty($eleve['photo_path']) && file_exists($eleve['photo_path'])): ?>
            <img src="<?php echo htmlspecialchars($eleve['photo_path']); ?>" alt="Photo" class="profile-img shadow-sm mb-3">
        <?php else: ?>
            <div class="profile-img d-inline-flex align-items-center justify-content-center shadow-sm mb-3 text-secondary" style="font-size: 3rem;">
                <i class="fas fa-user"></i>
            </div>
        <?php endif; ?>

        <h2 class="fw-bold mb-1"><?php echo htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenoms']); ?></h2>
        <p class="mb-2 opacity-75"><i class="fas fa-id-card me-2"></i><?php echo htmlspecialchars($eleve['matricule']); ?></p>
        <span class="badge bg-white text-primary rounded-pill px-3 py-2 text-uppercase fw-bold">
            <?php echo htmlspecialchars($eleve['niveau'] . ' ' . $eleve['section']); ?>
        </span>
        <span class="badge bg-warning text-dark rounded-pill px-3 py-2 text-uppercase fw-bold ms-2">
            <?php echo htmlspecialchars($eleve['statut']); ?>
        </span>
    </div>
</div>

<div class="container mb-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <ul class="nav nav-pills" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="pills-infos-tab" data-bs-toggle="tab" data-bs-target="#pills-infos" type="button" role="tab" aria-controls="pills-infos" aria-selected="true"><i class="fas fa-user me-2"></i>Informations</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pills-academic-tab" data-bs-toggle="tab" data-bs-target="#pills-academic" type="button" role="tab" aria-controls="pills-academic" aria-selected="false"><i class="fas fa-graduation-cap me-2"></i>Scolarité</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pills-card-tab" data-bs-toggle="tab" data-bs-target="#pills-card" type="button" role="tab" aria-controls="pills-card" aria-selected="false"><i class="fas fa-id-card me-2"></i>Carte Scolaire</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pills-history-tab" data-bs-toggle="tab" data-bs-target="#pills-history" type="button" role="tab" aria-controls="pills-history" aria-selected="false"><i class="fas fa-history me-2"></i>Historique</button>
            </li>
        </ul>

        <div>
            <?php if (($role == 'Administrateur' || $role == 'Enseignant' || $role == 'Concepteur') && !$is_archive): ?>
                <a href="eleve_form.php?edit_id=<?php echo $eleve['id']; ?>" class="btn btn-outline-primary me-2"><i class="fas fa-edit me-1"></i> Modifier</a>
            <?php endif; ?>
            <a href="eleves.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="tab-content" id="pills-tabContent">

                <!-- TAB 1: INFORMATIONS -->
                <div class="tab-pane fade show active" id="pills-infos">
                    <h5 class="text-primary fw-bold mb-4 border-bottom pb-2">Informations Personnelles</h5>
                    <div class="row">
                        <!-- Removed Sexe, Date, Lieu blocks as requested -->
                        <div class="col-12">
                            <div class="info-label">Adresse</div>
                            <div class="info-value"><?php echo nl2br(htmlspecialchars($eleve['adresse'] ?? '-')); ?></div>
                        </div>
                    </div>

                    <h5 class="text-primary fw-bold mb-4 border-bottom pb-2 mt-4">Historique & Scolarité</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-label">Première Inscription</div>
                            <div class="info-value">
                                <?php 
                                $first_inscr = !empty($all_inscriptions) ? $all_inscriptions[count($all_inscriptions) - 1] : null;
                                if ($first_inscr): ?>
                                    <span class="badge bg-light text-dark border">
                                        <i class="fas fa-calendar-alt me-2 text-primary"></i><?php echo htmlspecialchars($first_inscr['annee']); ?>
                                    </span>
                                    <div class="mt-2 text-muted small">
                                        Classe d'entrée : <strong><?php echo htmlspecialchars($first_inscr['niveau'] . ' ' . $first_inscr['section']); ?></strong>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted fst-italic">Donnée non disponible</span>
                                    <div class="mt-1 small text-muted">Date d'enregistrement : <?php echo date('d/m/Y', strtotime($eleve['date_inscription'])); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Nombre d'années dans l'école</div>
                            <div class="info-value">
                                <span class="badge bg-primary"><?php echo count($all_inscriptions); ?> an(s)</span>
                            </div>
                        </div>
                    </div>

                    <h5 class="text-primary fw-bold mb-4 border-bottom pb-2 mt-4">Responsables</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-label">Nom du Tuteur</div>
                            <div class="info-value"><?php echo htmlspecialchars($eleve['nom_tuteur'] ?? '-'); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-label">Contact</div>
                            <div class="info-value">
                                <?php if(!empty($eleve['contact_tuteur'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($eleve['contact_tuteur']); ?>" class="text-decoration-none text-dark">
                                        <i class="fas fa-phone me-2 text-success"></i><?php echo htmlspecialchars($eleve['contact_tuteur']); ?>
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: PERFORMANCES -->
                <div class="tab-pane fade" id="pills-academic">
                    <h5 class="text-primary fw-bold mb-4 border-bottom pb-2">Suivi Académique - <?php echo $annee_scolaire_info['libelle']; ?></h5>

                    <?php
                    // Calcul de la moyenne annuelle POUR L'ANNEE SELECTIONNEE
                    $total_moyennes = 0;
                    $count_trimestres = 0;
                    $all_trimesters_data = [];

                    for($t = 1; $t <= 3; $t++) {
                        $stats_t = getPerformance($pdo, $eleve_id, $eleve['classe_id'], $t, $selected_annee_id);
                        $all_trimesters_data[$t] = $stats_t;
                        if($stats_t['has_notes']) {
                            $total_moyennes += $stats_t['moyenne'];
                            $count_trimestres++;
                        }
                    }

                    // La moyenne annuelle est calculée uniquement si les 3 trimestres sont disponibles
                    $moyenne_annuelle = ($count_trimestres == 3) ? $total_moyennes / 3 : null;
                    
                    // Récupérer les notes faibles pour l'année sélectionnée
                    $notes_a_renforcer = getFailingNotes($pdo, $eleve_id, $eleve['classe_id'], $selected_annee_id);

                    // Récupérer le statut de fin d'année (Note: en l'état actuel de la BDD, ces champs sont dans 'eleves' donc pour l'année en cours)
                    $stmt_statut = $pdo->prepare("SELECT statut_fin_annee, classe_suivante, annee_scolaire_statut FROM eleves WHERE id = ?");
                    $stmt_statut->execute([$id ?? $eleve_id]);
                    $statut_data = $stmt_statut->fetch();

                    $is_cm2 = (!empty($eleve['niveau']) && stripos($eleve['niveau'], 'CM2') !== false);
                    $is_diplome = ($eleve['statut'] == 'Diplômé');
                    ?>





                    <!-- Trimester cards restored -->
                    <div class="row g-2 justify-content-center mb-4">
                        <?php
                        $trimestres = [1, 2, 3];
                        foreach($trimestres as $t):
                            $stats = $all_trimesters_data[$t]; // Utiliser les données déjà calculées
                            $has_data = $stats['has_notes'];
                        ?>
                            <div class="col-md-3">
                                <div class="card h-100 <?php echo $has_data ? 'border-primary' : 'border-light bg-light'; ?>">
                                    <div class="card-header text-center py-2 <?php echo $has_data ? 'bg-primary text-white' : 'bg-transparent text-muted'; ?> fw-bold">
                                        Trimestre <?php echo $t; ?>
                                    </div>
                                    <div class="card-body text-center p-2">
                                        <?php if ($has_data): ?>
                                            <div class="d-flex justify-content-center align-items-center mb-2">
                                                <div class="h2 fw-bold mb-0 me-2 <?php echo ($stats['moyenne'] >= 5) ? 'text-success' : 'text-danger'; ?>">
                                                    <?php echo number_format($stats['moyenne'], 2); ?>
                                                    <small class="fs-6 text-muted">/10</small>
                                                </div>
                                                <span class="badge bg-secondary">Rg: <?php echo $stats['rang']; ?></span>
                                            </div>

                                            <div class="progress mb-2" style="height: 4px;">
                                                <div class="progress-bar <?php echo ($stats['moyenne'] >= 5) ? 'bg-success' : 'bg-danger'; ?>" style="width: <?php echo $stats['moyenne'] * 10; ?>%"></div>
                                            </div>
                                            <div class="d-grid gap-2">
                                                <a href="bulletin_view.php?eleve_id=<?php echo $eleve_id; ?>&trimestre=<?php echo $t; ?>" class="btn btn-outline-primary btn-sm py-0" style="font-size: 0.85rem;"><i class="fas fa-eye me-1"></i> Bulletin</a>
                                            </div>

                                            <?php
                                            // Filtrer les notes faibles pour ce trimestre
                                            $failing_in_trimester = array_filter($notes_a_renforcer, function($n) use ($t) {
                                                return $n['trimestre'] == $t;
                                            });
                                            ?>

                                            <?php if (!empty($failing_in_trimester)): ?>
                                                <div class="mt-1 border-top pt-1" style="background-color: #fff3cd;">
                                                    <div class="text-danger fw-bold mb-1" style="font-size: 0.7rem;">Suivi Requis</div>
                                                    <?php foreach($failing_in_trimester as $fail): ?>
                                                        <div class="d-flex justify-content-between align-items-center px-1" style="font-size: 0.7rem;">
                                                            <span class="text-truncate text-muted" style="max-width: 65%;" title="<?php echo htmlspecialchars($fail['libelle']); ?>">
                                                                <?php echo htmlspecialchars($fail['libelle']); ?>
                                                            </span>
                                                            <span class="text-danger fw-bold"><?php echo number_format($fail['note'], 2); ?>/<?php echo $fail['sur']; ?></span>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="py-4 text-muted">
                                                <i class="fas fa-folder-open fa-3x mb-3 opacity-25"></i>
                                                <p>Aucune note disponible</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="card mb-4 border-primary">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Bilan Annuel</h5>
                        </div>
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-6 text-center border-end">
                                    <h6 class="text-muted text-uppercase mb-2">Moyenne Annuelle</h6>
                                    <?php if ($moyenne_annuelle !== null): ?>
                                        <div class="display-3 fw-bold <?php echo ($moyenne_annuelle >= 5) ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo number_format($moyenne_annuelle, 2); ?>
                                            <small class="fs-6 text-muted">/10</small>
                                        </div>
                                    <?php else: ?>
                                        <div class="display-6 fw-bold text-muted my-3">
                                            En attente
                                        </div>
                                    <?php endif; ?>
                                    <p class="text-muted small mb-0">(Moyenne des 3 trimestres)</p>
                                </div>
                                <div class="col-md-6 text-center">
                                    <h6 class="text-muted text-uppercase mb-3">Décision de Fin d'Année</h6>
                                    <?php if ($is_diplome): ?>
                                        <div class="alert alert-success d-inline-block mb-0 p-3">
                                            <i class="fas fa-award fa-3x mb-2 d-block"></i>
                                            <span class="h4 fw-bold">DIPLOME CEP</span>
                                        </div>
                                    <?php elseif (isset($statut_data['statut_fin_annee']) && $statut_data['statut_fin_annee']): ?>
                                        <?php
                                        $s = $statut_data['statut_fin_annee'];

                                        // Logique de progression automatique pour l'affichage
                                        $cycles = ['CP1'=>'CP2', 'CP2'=>'CE1', 'CE1'=>'CE2', 'CE2'=>'CM1', 'CM1'=>'CM2'];
                                        $current_niv = $eleve['niveau'];
                                        $next_niv = $cycles[$current_niv] ?? null;

                                        // Si 'Passé' et pas CM2 (ou si on a un niveau suivant défini)
                                        if ($s == 'Passé' && $next_niv) {
                                            echo '<span class="badge bg-success fs-5 fs-md-4 px-3 px-md-4 py-2 rounded-pill text-wrap" style="white-space: normal; line-height: 1.2;">Passe en classe de ' . $next_niv . '</span>';
                                        } elseif ($s == 'Passé') {
                                            echo '<span class="badge bg-success fs-5 fs-md-4 px-3 px-md-4 py-2 rounded-pill">Admis</span>';
                                        } elseif ($s == 'Redoublant') {
                                            echo '<span class="badge bg-danger fs-5 fs-md-4 px-3 px-md-4 py-2 rounded-pill">Redouble</span>';
                                        } else {
                                            $class = ($s == 'Abandonné') ? 'danger' : 'secondary';
                                            echo '<span class="badge bg-' . $class . ' fs-5 fs-md-4 px-3 px-md-4 py-2 rounded-pill text-wrap" style="white-space: normal;">' . htmlspecialchars($s) . '</span>';
                                        }
                                        ?>
                                    <?php else: ?>
                                        <!-- PROVISOIRE : Calcul automatique si non délibéré -->
                                        <?php if ($moyenne_annuelle !== null): ?>
                                            <?php
                                            $cycles = ['CP1'=>'CP2', 'CP2'=>'CE1', 'CE1'=>'CE2', 'CE2'=>'CM1', 'CM1'=>'CM2'];
                                            $current_niv = $eleve['niveau'];
                                            $next_niv = $cycles[$current_niv] ?? null;

                                            if ($moyenne_annuelle >= 5) {
                                                if ($next_niv) {
                                                    echo '<span class="badge bg-success bg-opacity-75 fs-5 fs-md-4 px-3 px-md-4 py-2 rounded-pill text-wrap" style="white-space: normal; line-height: 1.2;">Passe en classe de ' . $next_niv . ' (Prov)</span>';
                                                } else {
                                                    echo '<span class="badge bg-success bg-opacity-75 fs-5 fs-md-4 px-3 px-md-4 py-2 rounded-pill text-wrap" style="white-space: normal;">Admis (Provisoire)</span>';
                                                }
                                            } else {
                                                echo '<span class="badge bg-danger bg-opacity-75 fs-5 fs-md-4 px-3 px-md-4 py-2 rounded-pill text-wrap" style="white-space: normal;">Redouble (Provisoire)</span>';
                                            }
                                            ?>
                                        <?php else: ?>
                                            <div class="text-muted fst-italic">En attente de délibération</div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- TAB 3: CARTE D'IDENTITE SCOLAIRE -->
                <div class="tab-pane fade" id="pills-card">
                    <div class="text-center mb-4">
                        <h5 class="text-primary fw-bold mb-3"><i class="fas fa-id-card me-2"></i>Carte d'identite scolaire</h5>
                        <button onclick="printCard()" class="btn btn-primary">
                            <i class="fas fa-print me-2"></i>Imprimer la carte
                        </button>
                        <p class="text-muted small mt-2">Format standard carte d'identite (85.6mm x 54mm)</p>
                    </div>

                    <div id="student-card-container" class="d-flex justify-content-center align-items-center flex-column gap-4">
                        <?php
                        $card_logo_path = (!empty($school_logo) && file_exists($school_logo))
                            ? $school_logo
                            : 'assets/images/logo_ministere.png';
                        ?>
                        <div class="student-card student-card-front">
                            <div class="card-header-section">
                                <div class="ministry-logo">
                                    <img src="<?php echo htmlspecialchars($card_logo_path); ?>" alt="Logo ecole">
                                </div>
                                <div class="ministry-text">
                                    <div class="ministry-name-short">Carte scolaire officielle</div>
                                    <div class="school-name-card"><?php echo htmlspecialchars($school_name); ?></div>
                                    <div class="card-title-main">Carte d'identite scolaire</div>
                                    <div class="card-header-meta">
                                        <span class="academic-year"><?php echo htmlspecialchars($annee_active['libelle'] ?? 'Annee en cours'); ?></span>
                                        <span class="card-status-chip"><?php echo htmlspecialchars($eleve['statut'] ?? 'Actif'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="card-body-section">
                                <div class="student-photo">
                                    <?php if(!empty($eleve['photo_path']) && file_exists($eleve['photo_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($eleve['photo_path']); ?>" alt="Photo">
                                    <?php else: ?>
                                        <div class="photo-placeholder">
                                            <i class="fas fa-user"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="student-info">
                                    <div class="info-row">
                                        <span class="label">Nom:</span>
                                        <span class="value"><?php echo htmlspecialchars($eleve['nom']); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Prenoms:</span>
                                        <span class="value"><?php echo htmlspecialchars($eleve['prenoms']); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Matricule:</span>
                                        <span class="value"><?php echo htmlspecialchars($eleve['matricule']); ?></span>
                                    </div>
                                    <div class="info-row">
                                        <span class="label">Classe:</span>
                                        <span class="value"><?php echo htmlspecialchars($eleve['niveau'] . ' ' . $eleve['section']); ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer-section">
                                <div class="card-contact-grid">
                                    <div class="card-contact-item">
                                        <span class="contact-label">Tuteur</span>
                                        <span class="contact-value"><?php echo htmlspecialchars($eleve['nom_tuteur'] ?? 'Non renseigne'); ?></span>
                                    </div>
                                    <div class="card-contact-item">
                                        <span class="contact-label">Contact</span>
                                        <span class="contact-value"><?php echo htmlspecialchars($eleve['contact_tuteur'] ?? 'Non renseigne'); ?></span>
                                    </div>
                                    <div class="card-contact-item card-contact-full">
                                        <span class="contact-label">Adresse</span>
                                        <span class="contact-value"><?php echo htmlspecialchars($eleve['adresse'] ?? 'Non renseignee'); ?></span>
                                    </div>
                                </div>
                                <div class="signature-section">
                                    <div class="signature-line">
                                        <small><?php echo htmlspecialchars($director_title); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="student-card student-card-back">
                            <div class="back-header">
                                <h6>ACCES AU DOSSIER ELEVE</h6>
                            </div>
                            
                            <div class="back-content">
                                <div class="back-student-summary">
                                    <div class="student-name"><?php echo htmlspecialchars(trim($eleve['nom'] . ' ' . $eleve['prenoms'])); ?></div>
                                    <div class="student-meta"><?php echo htmlspecialchars($eleve['matricule']); ?> - <?php echo htmlspecialchars($eleve['niveau'] . ' ' . $eleve['section']); ?></div>
                                </div>

                                <div class="qr-section">
                                    <div class="qr-code">
                                        <div id="qrcode-<?php echo $eleve_id; ?>"></div>
                                    </div>
                                    <p class="qr-helper mb-0">Scannez ce code pour ouvrir directement le dossier de l'eleve.</p>
                                </div>

                                <div class="validity-section">
                                    <small><?php echo htmlspecialchars($school_name); ?></small>
                                    <small>Valide pour l'annee scolaire <?php echo htmlspecialchars($annee_active['libelle'] ?? 'en cours'); ?></small>
                                    <?php if ($school_phone !== ''): ?>
                                        <small>Contact ecole : <?php echo htmlspecialchars($school_phone); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: HISTORIQUE -->
                <div class="tab-pane fade" id="pills-history">
                    <h5 class="text-primary fw-bold mb-4 border-bottom pb-2">Historique des Inscriptions</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Année Scolaire</th>
                                    <th>Classe</th>
                                    <th>Statut</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_inscriptions as $ins): ?>
                                    <tr class="<?php echo ($selected_annee_id == $ins['annee_id']) ? 'table-primary bg-opacity-10' : ''; ?>">
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($ins['annee']); ?></div>
                                            <?php if ($ins['active']): ?>
                                                <span class="badge bg-success small">Année Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary small">Archive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($ins['niveau'] . ' ' . $ins['section']); ?></td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?php echo htmlspecialchars($eleve['statut']); // Note: this is current status, ideally we'd want status AT THAT TIME but inscriptions table doesn't have it yet ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <a href="dossier_eleve.php?id=<?php echo $eleve_id; ?>&set_annee=<?php echo $ins['annee_id']; ?>#pills-academic" 
                                                   class="btn btn-sm <?php echo ($selected_annee_id == $ins['annee_id']) ? 'btn-primary' : 'btn-outline-primary'; ?>">
                                                    <i class="fas fa-eye me-1"></i> Voir cette année
                                                </a>
                                                <a href="bulletins.php?classe_id=<?php echo $ins['classe_id']; ?>&set_annee=<?php echo $ins['annee_id']; ?>" 
                                                   class="btn btn-sm btn-outline-secondary">
                                                    <i class="fas fa-file-invoice me-1"></i> Bulletins
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
// Script pour gérer l'activation des onglets au chargement (via hash)
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier si bootstrap est chargé
    if (typeof bootstrap === 'undefined') {
        console.error("Bootstrap n'est pas chargé");
        return;
    }

    // 1. Activer l'onglet si un hash est présent dans l'URL
    var hash = window.location.hash;
    if (hash) {
        // Chercher le bouton qui cible cet ID
        var targetBtn = document.querySelector('button[data-bs-target="' + hash + '"]');
        if (targetBtn) {
            var tab = new bootstrap.Tab(targetBtn);
            tab.show();
        }
    }

    // 2. Mettre à jour le hash quand on change d'onglet
    var tabElList = [].slice.call(document.querySelectorAll('button[data-bs-toggle="tab"]'));
    tabElList.forEach(function (tabEl) {
        tabEl.addEventListener('shown.bs.tab', function (event) {
            var targetId = event.target.getAttribute('data-bs-target');
            if(history.pushState) {
                history.pushState(null, null, targetId);
            } else {
                window.location.hash = targetId;
            }
        });
    });

    // 3. Générer le QR code pour la carte d'identité
    generateQRCode();
});

// Fonction pour générer le QR code
function generateQRCode() {
    var qrcodeElement = document.getElementById('qrcode-<?php echo $eleve_id; ?>');
    if (qrcodeElement && typeof QRCode !== 'undefined') {
        // Effacer le contenu existant
        qrcodeElement.innerHTML = '';
        
        // URL vers le dossier de l'élève
        var studentUrl = window.location.origin + window.location.pathname + '?id=<?php echo $eleve_id; ?>';
        
        // Générer le QR code
        new QRCode(qrcodeElement, {
            text: studentUrl,
            width: 68,
            height: 68,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.M
        });
    }
}

// Fonction pour imprimer la carte
function printCard() {
    window.print();
}
</script>
<?php include 'templates/footer.php'; ?>

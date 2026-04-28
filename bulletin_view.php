<?php
require 'session_check.php';
require 'config/db.php';

if (!isset($_GET['eleve_id']) || !isset($_GET['trimestre'])) die("Erreur données");
$eleve_id = (int)$_GET['eleve_id'];
$trimestre = (int)$_GET['trimestre'];
$trimestres_lib = ['1' => 'PREMIER TRIMESTRE', '2' => 'DEUXIEME TRIMESTRE', '3' => 'TROISIEME TRIMESTRE'];

function getNoteComposition($pdo, $eid, $mid, $tri, $aid) {
    $sql = "SELECT note FROM notes 
            WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? 
            AND type_evaluation='Composition'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$eid, $mid, $tri, $aid]);
    return $stmt->fetchColumn();
}

try {
    // --- LOGIQUE RÉCUPÉRATION DES DONNÉES (AJUSTÉE POUR ARCHIVES) ---
    $annee_active = $annee_scolaire_info; 
    if (function_exists('table_has_column') && table_has_column($pdo, 'ecole_info', 'ecole_id')) {
        $stmt_ecole = $pdo->prepare('SELECT * FROM ecole_info WHERE ecole_id = ? LIMIT 1');
        $stmt_ecole->execute([(int)($_SESSION['ecole_id'] ?? 1)]);
        $ecole = $stmt_ecole->fetch();
    } else {
        $ecole = $pdo->query('SELECT * FROM ecole_info WHERE id = 1')->fetch();
    }
    
    // Récupérer l'élève
    $stmt_e = $pdo->prepare('SELECT * FROM eleves WHERE id = ?');
    $stmt_e->execute([$eleve_id]);
    $eleve = $stmt_e->fetch();
    
    // Récupérer la classe de l'élève POUR L'ANNÉE SÉLECTIONNÉE (via Inscriptions)
    $stmt_cl_hist = $pdo->prepare('
        SELECT c.*, e.nom as ens_nom, e.prenoms as ens_prenoms 
        FROM inscriptions i 
        JOIN classes c ON i.classe_id = c.id 
        LEFT JOIN enseignants e ON c.enseignant_id = e.id 
        WHERE i.eleve_id = ? AND i.annee_id = ?
    ');
    $stmt_cl_hist->execute([$eleve_id, $selected_annee_id]);
    $classe = $stmt_cl_hist->fetch();

    if (!$classe) die("L'élève n'était pas inscrit pour cette année scolaire.");

    // Effectif de la classe cette année-là
    $eff = $pdo->prepare('SELECT COUNT(*) FROM inscriptions WHERE classe_id = ? AND annee_id = ?');
    $eff->execute([$classe['id'], $selected_annee_id]);
    $effectif_classe = $eff->fetchColumn();

    $sql_mat = 'SELECT * FROM matieres WHERE niveau = ?';
    $params_mat = [$classe['niveau']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
        $sql_mat .= ' AND ecole_id = ?';
        $params_mat[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $sql_mat .= ' ORDER BY libelle';
    $stmt_mat = $pdo->prepare($sql_mat);
    $stmt_mat->execute($params_mat);
    $matieres = $stmt_mat->fetchAll();

    $lignes_bulletin = [];
    $total_pts_pond = 0;
    $total_coef = 0;
    $total_points_brut = 0;
    $total_max_brut = 0;
    
    $is_cm = in_array($classe['niveau'], ['CM1', 'CM2']);

    foreach($matieres as $m) {
        // EXCLUSION CM2 : Epreuve Physique / Sport sauf pour CEP
        if ($classe['niveau'] == 'CM2' && (stripos($m['libelle'], 'Physique') !== false || stripos($m['libelle'], 'Sport') !== false)) {
            continue;
        }

        $note = getNoteComposition($pdo, $eleve_id, $m['id'], $trimestre, $selected_annee_id);
        $base = (float)$m['sur_combien'];
        
        // Règle Coef
        $coef = 1.0;
        if ($is_cm && $base > 10) {
            $coef = 2.0;
        }

        if ($note !== false) {
            $note_10 = ($note / $base) * 10;
            if ($note_10 >= 10) $appr = 'Très bien';
            elseif ($note_10 >= 7) $appr = 'Bien';
            elseif ($note_10 >= 6) $appr = 'Assez bien';
            elseif ($note_10 >= 5) $appr = 'Passable';
            else $appr = 'Insuffisant';
            $lignes_bulletin[] = ['nom' => $m['libelle'], 'base' => $base, 'note' => $note, 'appr' => $appr];
            $total_pts_pond += ($note_10 * $coef);
            $total_coef += $coef;
            $total_points_brut += $note;
        } else {
            $lignes_bulletin[] = ['nom' => $m['libelle'], 'base' => $base, 'note' => '-', 'appr' => '-'];
        }
        $total_max_brut += $base;
    }

    $moyenne_10 = ($total_coef > 0) ? $total_pts_pond / $total_coef : 0;


    $liste_moyennes = [];
    // Camarades de classe CETTE ANNÉE LÀ
    $camarades = $pdo->prepare('SELECT eleve_id FROM inscriptions WHERE classe_id=? AND annee_id=?');
    $camarades->execute([$classe['id'], $selected_annee_id]);
    foreach($camarades->fetchAll(PDO::FETCH_COLUMN) as $cid) {
        $pts_p = 0; $coef_p = 0;
        foreach($matieres as $m) {
            // EXCLUSION CM2
            if ($classe['niveau'] == 'CM2' && (stripos($m['libelle'], 'Physique') !== false || stripos($m['libelle'], 'Sport') !== false)) {
                continue;
            }
            $n = getNoteComposition($pdo, $cid, $m['id'], $trimestre, $selected_annee_id);
            $b = (float)$m['sur_combien'];
            $c = ($is_cm && $b > 10) ? 2.0 : 1.0;
            if($n !== false) { 
                $n_10 = ($n / $b) * 10;
                $pts_p += ($n_10 * $c);
                $coef_p += $c;
            }
        }
        $liste_moyennes[$cid] = ($coef_p > 0) ? $pts_p / $coef_p : 0;
    }

    arsort($liste_moyennes);
    $rang = array_search($eleve_id, array_keys($liste_moyennes)) + 1;

} catch (Exception $e) { die("Erreur : " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Aperçu Bulletin</title>
    <link rel="stylesheet" href="public/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="public/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="public/css/app-theme.css?v=<?php echo time(); ?>">
    <style>
        @page { size: A4; margin: 8mm; }
        body { background-color: #525659; font-family: 'Times New Roman', serif; font-size: 11pt; }
        .bulletin-paper { width: 210mm; background: white; margin: 20px auto; padding: 10mm 15mm; box-shadow: 0 0 15px rgba(0,0,0,0.5); }
        .header-text { text-align: center; line-height: 1.1; }
        .header-text h4 { font-size: 14pt; }
        .header-text small, .header-text i { font-size: 9pt; }
        .table-notes { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .table-notes th { background-color: #eee; text-align: center; border: 1px solid #000; padding: 3px 5px; font-family: Arial, sans-serif; font-weight: bold; font-size: 9pt; }
        .table-notes td { border: 1px solid #000; padding: 2px 5px; font-family: Arial, sans-serif; font-size: 9pt; }
        .bloc-resume { border: 2px solid #000; padding: 6px; margin-top: 8px; background-color: #fff; }
        .bloc-resume h5 { font-size: 10pt; margin-bottom: 2px; }
        .bloc-resume h1 { font-size: 20pt; }
        .bloc-resume h2 { font-size: 16pt; }
        .bloc-resume h3 { font-size: 14pt; }
        h3.text-center { font-size: 13pt; margin: 8px 0 !important; }
        .row.mb-4.p-3 { padding: 6px !important; margin-bottom: 5px !important; }
        .row.mb-4.p-3 strong, .row.mb-4.p-3 br + strong { font-size: 10pt; }
        hr { margin: 5px 0; }
        @media print {
            body { background-color: white; margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .bulletin-paper { box-shadow: none; margin: 0; padding: 8mm 12mm; width: 100%; min-height: auto; }
        }
    </style>
</head>
<body>

<div class="container-fluid bg-dark p-3 mb-4 no-print fixed-top shadow">
    <div class="d-flex justify-content-between align-items-center">
        <a href="bulletins.php?classe_id=<?php echo $eleve['classe_id']; ?>&trimestre=<?php echo $trimestre; ?>" class="btn btn-outline-light"><i class="fas fa-arrow-left"></i> Retour</a>
        <h5 class="text-white m-0">Aperçu du Bulletin</h5>
        <div>
            <button onclick="window.print()" class="btn btn-secondary me-2"><i class="fas fa-print"></i> Imprimer Rapide</button>
            <a href="bulletin_pdf.php?eleve_id=<?php echo $eleve_id; ?>&trimestre=<?php echo $trimestre; ?>" class="btn btn-danger btn-ux" data-ux="loading">
                <i class="fas fa-file-pdf"></i> Télécharger PDF Officiel
            </a>
        </div>
    </div>
</div>
<div style="height: 80px;" class="no-print"></div>

<div class="bulletin-paper">
    <div class="row mb-4">
        <div class="col-2 text-center">
            <?php if(!empty($ecole['logo_path'])) echo '<img src="'.$ecole['logo_path'].'" width="80">'; ?>
        </div>
        <div class="col-8 header-text">
            <img src="public/img/embleme_bf.png" style="height: 60px; margin-bottom: 5px;"><br>
            <b>MINISTÈRE DE L'ÉDUCATION NATIONALE</b><br>
            <small>BURKINA FASO - La Patrie ou La Mort, Nous Vaincrons</small><br><br>
            <h4 class="m-0 text-uppercase font-weight-bold"><?php echo htmlspecialchars($ecole['nom_ecole']); ?></h4>
            <small><?php echo htmlspecialchars($ecole['ceb'].' - '.$ecole['ville']); ?></small><br>
            <i>Année Scolaire : <?php echo htmlspecialchars($annee_active['libelle']); ?></i>
        </div>
        <div class="col-2"></div>
    </div>
    <hr style="border: 1px solid black; margin: 3px 0;">

    <h3 class="text-center text-uppercase" style="text-decoration: underline; font-family: Arial, sans-serif; margin: 5px 0;">
        Bulletin de Notes - <?php echo $trimestres_lib[$trimestre]; ?>
    </h3>

    <div class="row mb-4 p-3 border border-dark mx-0" style="background-color: #f9f9f9;">
        <div class="col-8" style="font-family: Arial, sans-serif;">
            <strong>Nom :</strong> <?php echo htmlspecialchars(strtoupper($eleve['nom'])); ?><br>
            <strong>Prénoms :</strong> <?php echo htmlspecialchars($eleve['prenoms']); ?><br>
            <strong>Matricule :</strong> <?php echo htmlspecialchars($eleve['matricule']); ?><br>
            <strong>Classe :</strong> <?php echo htmlspecialchars($classe['niveau'].' '.$classe['section']); ?><br>
            <strong>Effectif :</strong> <?php echo $effectif_classe; ?> Élèves
        </div>
        <div class="col-4 text-center">
            <?php if(!empty($eleve['photo_path']) && file_exists($eleve['photo_path'])): ?>
                <img src="<?php echo $eleve['photo_path']; ?>" style="max-height: 70px; border: 1px solid #ccc;">
            <?php else: ?>
                <div style="height: 70px; width: 60px; border: 1px dashed #ccc; display:flex; align-items:center; justify-content:center; font-size:0.7em; margin:auto;">PHOTO</div>
            <?php endif; ?>
        </div>
    </div>

    <table class="table-notes">
        <thead>
            <tr>
                <th>DISCIPLINES</th>
                <th width="15%">NOTE COMPO</th>
                <th width="15%">SUR</th>
                <th width="25%">APPRÉCIATION</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($lignes_bulletin as $l): ?>
            <tr>
                <td><?php echo htmlspecialchars($l['nom']); ?></td>
                <td class="text-center font-weight-bold"><?php echo ($l['note'] === '-') ? '-' : number_format($l['note'], 2); ?></td>
                <td class="text-center"><?php echo $l['base']; ?></td>
                <td class="text-center small"><i><?php echo $l['appr']; ?></i></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr style="background-color: #f5f5f5; font-weight: bold; font-family: Arial, sans-serif;">
                <td>TOTAL DES POINTS</td>
                <td class="text-center"><?php echo number_format($total_points_brut, 2); ?></td>
                <td class="text-center">/ <?php echo number_format($total_max_brut, 0); ?></td>
                <td></td>
            </tr>
            <tr style="background-color: #eee; font-weight: bold; font-family: Arial, sans-serif;">
                <td>MOYENNE</td>
                <td class="text-center"><?php echo number_format($moyenne_10, 2); ?></td>
                <td class="text-center">/ 10</td>
                <td></td>
            </tr>
        </tfoot>

    </table>

    <div class="bloc-resume">
        <div class="row text-center" style="font-family: Arial, sans-serif;">
            <div class="col-6 border-end border-dark">
                <h5>MOYENNE TRIMESTRIELLE</h5>
                <h1 class="m-0 font-weight-bold" style="<?php if($moyenne_10 < 5) echo 'color:red;'; ?>"><?php echo number_format($moyenne_10, 2); ?> / 10</h1>

                <?php
                if ($moyenne_10 >= 10) $appr_gen = "Très bien";
                elseif ($moyenne_10 >= 7) $appr_gen = "Bien";
                elseif ($moyenne_10 >= 6) $appr_gen = "Assez bien";
                elseif ($moyenne_10 >= 5) $appr_gen = "Passable";
                else $appr_gen = "Insuffisant";
                ?>
                <div class="mt-2 text-uppercase fw-bold text-muted"><?php echo $appr_gen; ?></div>
            </div>
            <div class="col-6">
                <h5>RANG</h5>
                <h2 class="m-0"><?php echo $rang; ?><sup><?php echo ($rang==1)?'er':'e'; ?></sup> <span class="fs-6 text-muted">/ <?php echo $effectif_classe; ?></span></h2>
            </div>
        </div>

        <?php 
        $niveau_actuel = $classe['niveau'] ?? '';
        $is_cm2 = (stripos($niveau_actuel, 'CM2') !== false);
        if ($trimestre == 3 && !$is_cm2): ?>
        <?php
        // Calcul de la moyenne annuelle (T1 + T2 + T3) / 3
        $moy_t = [];
        for ($tt = 1; $tt <= 3; $tt++) {
            $stmt_moy = $pdo->prepare("
                SELECT AVG(n.note / n.note_sur * 10) as moy
                FROM notes n
                WHERE n.eleve_id = ? AND n.trimestre = ? AND n.annee_scolaires_id = ? AND n.type_evaluation = 'Composition'
            ");
            $stmt_moy->execute([$eleve_id, $tt, $selected_annee_id]);
            $r = $stmt_moy->fetch();
            if ($r && $r['moy'] !== null) $moy_t[$tt] = (float)$r['moy'];
        }
        $moyenne_annuelle = (count($moy_t) == 3) ? array_sum($moy_t) / 3 : null;

        // Déterminer la décision de passage
        $cycles = ['CP1'=>'CP2', 'CP2'=>'CE1', 'CE1'=>'CE2', 'CE2'=>'CM1', 'CM1'=>'CM2'];
        $classe_suivante = $cycles[$niveau_actuel] ?? null;
        ?>
        <div class="row text-center mt-3 pt-3 border-top border-dark">
            <div class="col-6 border-end border-dark">
                <h5>MOYENNE ANNUELLE</h5>
                <?php if ($moyenne_annuelle !== null): ?>
                    <h1 class="m-0 fw-bold" style="<?php if($moyenne_annuelle < 5) echo 'color:red;'; ?>"><?php echo number_format($moyenne_annuelle, 2); ?> / 10</h1>
                <?php else: ?>
                    <h3 class="m-0 text-muted">En attente</h3>
                <?php endif; ?>
            </div>
            <div class="col-6">
                <h5>DÉCISION</h5>
                <?php if ($moyenne_annuelle !== null && $moyenne_annuelle >= 5 && $classe_suivante): ?>
                    <h3 class="m-0 text-success fw-bold">Passe en Classe de <?php echo $classe_suivante; ?></h3>
                <?php elseif ($moyenne_annuelle !== null && $moyenne_annuelle < 5): ?>
                    <h3 class="m-0 text-danger fw-bold">Redouble</h3>
                <?php else: ?>
                    <h3 class="m-0 text-muted">—</h3>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="row mt-3" style="font-family: Arial, sans-serif; font-size: 9pt;">
        <div class="col-4 text-center"><p class="mb-1"><strong>L'Enseignant(e)</strong></p><br><small><?php echo htmlspecialchars($classe['ens_prenoms'].' '.$classe['ens_nom']); ?></small></div>
        <div class="col-4 text-center"><p class="mb-1"><strong>Le Parent</strong></p></div>
        <div class="col-4 text-center"><p class="mb-1"><strong><?php echo htmlspecialchars($ecole['titre_directeur'] ?? 'Le Directeur'); ?></strong></p><br><small>Ouagadougou, le <?php echo date('d/m/Y'); ?></small></div>
    </div>
</div>
</body>
</html>

<?php
require 'session_check.php';
require 'config/db.php';

// Sécurité : Seul l'admin ou le concepteur accède à l'analytique globale
if ($role == 'Enseignant') {
    header('Location: dashboard.php');
    exit();
}

// Vérification des droits d'accès
if (!can_access('acces_analytique')) {
    header('Location: dashboard.php?error=Accès non autorisé');
    exit;
}

// Récupérer l'année sélectionnée (session_check)
$annee_active = $annee_scolaire_info ?: null;

// --- GESTION DES FILTRES ---
$trimestre_sel = $_GET['trimestre'] ?? '1';
$type_eval_sel = $_GET['type_eval'] ?? 'Composition';

// Listes pour les menus déroulants
$trimestres = ['1' => 'Trimestre 1', '2' => 'Trimestre 2', '3' => 'Trimestre 3'];
$types_eval = ['IE' => 'Interrogation Écrite (IE)', 'Devoir' => 'Devoir', 'Composition' => 'Composition', 'EB1' => 'Examen Blanc 1', 'EB2' => 'Examen Blanc 2', 'EB3' => 'Examen Blanc 3', 'CEP' => 'Examen Final (CEP)'];

// --- GESTION DES FILTRES ---
$trimestre_sel = $_GET['trimestre'] ?? '1';
$type_eval_sel = $_GET['type_eval'] ?? 'Composition';
$classe_sel = $_GET['classe_id'] ?? '';

// Listes pour les menus déroulants
$trimestres = ['1' => 'Trimestre 1', '2' => 'Trimestre 2', '3' => 'Trimestre 3', 'annuel' => 'Annuel (Global)'];
$types_eval = ['IE' => 'Interrogation Écrite (IE)', 'Devoir' => 'Devoir', 'Composition' => 'Composition', 'EB1' => 'Examen Blanc 1', 'EB2' => 'Examen Blanc 2', 'EB3' => 'Examen Blanc 3', 'CEP' => 'Examen Final (CEP)'];

// Récupérer les classes de l'année sélectionnée
$classes = [];
if ($selected_annee_id) {
    $sql_cls = 'SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ?';
    $params_cls = [$selected_annee_id];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_cls .= ' AND ecole_id = ?';
        $params_cls[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $sql_cls .= ' ORDER BY niveau, section';
    $stmt = $pdo->prepare($sql_cls);
    $stmt->execute($params_cls);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Utiliser l'année sélectionnée pour toutes les statistiques
$stats_annee_id = $selected_annee_id;
$annee_nom = $annee_scolaire_info['libelle'] ?? 'N/A';

// Fonction pour obtenir les statistiques globales
function getStatistiquesGlobales($pdo, $annee_id, $trimestre, $type_eval) {
    $stats = [];

    // Nombre total d'élèves
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM eleves e JOIN inscriptions i ON e.id = i.eleve_id WHERE e.statut IN ('Actif', 'Redoublant', 'Diplômé') AND i.annee_id = ?");
    $stmt->execute([$annee_id]);
    $stats['total_eleves'] = $stmt->fetchColumn();

    // Nombre total de classes
    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM classes WHERE annee_scolaires_id = ?');
    $stmt->execute([$annee_id]);
    $stats['total_classes'] = $stmt->fetchColumn();

    if ($trimestre === 'annuel') {
        // --- LOGIQUE ANNUELLE ---
        $stmt_ct = $pdo->prepare("SELECT COUNT(DISTINCT trimestre) FROM notes WHERE annee_scolaires_id = ? AND type_evaluation = ? AND trimestre IN (1, 2, 3)");
        $stmt_ct->execute([$annee_id, $type_eval]);
        $nb_trim = $stmt_ct->fetchColumn() ?: 1;

        $sql_moy_annuelle = "
            SELECT c.niveau, AVG(student_annual.weighted_moy) as moyenne
            FROM classes c
            JOIN inscriptions i ON c.id = i.classe_id
            JOIN eleves e ON i.eleve_id = e.id
            JOIN (
                SELECT sub_e.id as eleve_id, 
                    SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                    / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                FROM eleves sub_e
                JOIN notes n ON sub_e.id = n.eleve_id
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.type_evaluation = ? AND n.annee_scolaires_id = ? AND n.trimestre IN (1, 2, 3)
                AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                GROUP BY sub_e.id
            ) student_annual ON e.id = student_annual.eleve_id
            WHERE c.annee_scolaires_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
            GROUP BY c.niveau
            ORDER BY c.niveau
        ";
        $stmt = $pdo->prepare($sql_moy_annuelle);
        $stmt->execute([$type_eval, $annee_id, $annee_id]);
        $stats['moyennes_par_niveau'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Taux de réussite Annuel
        $sql_taux = "
            SELECT c.niveau,
                COUNT(e.id) as total_eleves,
                SUM(CASE WHEN student_annual.weighted_moy >= 5 THEN 1 ELSE 0 END) as eleves_admis
            FROM classes c
            JOIN inscriptions i ON c.id = i.classe_id
            JOIN eleves e ON i.eleve_id = e.id
            JOIN (
                SELECT sub_e.id as eleve_id, 
                    SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                    / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                FROM eleves sub_e
                JOIN notes n ON sub_e.id = n.eleve_id
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.type_evaluation = ? AND n.annee_scolaires_id = ? AND n.trimestre IN (1, 2, 3)
                AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                GROUP BY sub_e.id
            ) student_annual ON e.id = student_annual.eleve_id
            WHERE c.annee_scolaires_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
            GROUP BY c.niveau
            ORDER BY c.niveau
        ";
        $stmt = $pdo->prepare($sql_taux);
        $stmt->execute([$type_eval, $annee_id, $annee_id]);
        $stats['taux_reussite'] = $stmt->fetchAll(PDO::FETCH_ASSOC);


    } else {
        // --- LOGIQUE TRIMESTRIELLE EXISTANTE ---
        // Moyenne générale par niveau
        $stmt = $pdo->prepare("
            SELECT c.niveau, AVG(eleve_stats.weighted_moy) as moyenne
            FROM classes c
            JOIN inscriptions i ON c.id = i.classe_id
            JOIN eleves e ON i.eleve_id = e.id
            JOIN (
                SELECT sub_e.id as eleve_id, 
                    SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                    / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                FROM eleves sub_e
                JOIN notes n ON sub_e.id = n.eleve_id
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.trimestre = ? AND n.type_evaluation = ? AND n.annee_scolaires_id = ?
                AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                GROUP BY sub_e.id
            ) eleve_stats ON e.id = eleve_stats.eleve_id
            WHERE i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
            GROUP BY c.niveau
            ORDER BY c.niveau
        ");
        $stmt->execute([$trimestre, $type_eval, $annee_id, $annee_id]);
        $stats['moyennes_par_niveau'] = $stmt->fetchAll(PDO::FETCH_ASSOC);


        // Taux de réussite par niveau
        $stmt = $pdo->prepare("
            SELECT c.niveau,
                   COUNT(e.id) as total_eleves,
                   SUM(CASE WHEN eleve_stats.weighted_moy >= 5 THEN 1 ELSE 0 END) as eleves_admis
            FROM classes c
            JOIN inscriptions i ON c.id = i.classe_id
            JOIN eleves e ON i.eleve_id = e.id
            JOIN (
                SELECT sub_e.id as eleve_id, 
                    SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                    / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                FROM eleves sub_e
                JOIN notes n ON sub_e.id = n.eleve_id
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.trimestre = ? AND n.type_evaluation = ? AND n.annee_scolaires_id = ?
                AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                GROUP BY sub_e.id
            ) eleve_stats ON e.id = eleve_stats.eleve_id
            WHERE i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
            GROUP BY c.niveau
            ORDER BY c.niveau
        ");
        $stmt->execute([$trimestre, $type_eval, $annee_id, $annee_id]);
        $stats['taux_reussite'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    }

    return $stats;
}

// Fonction pour obtenir les performances par matière
function getPerformancesParMatiere($pdo, $annee_id, $trimestre, $type_eval) {
    if ($trimestre === 'annuel') {
        $stmt = $pdo->prepare('
            SELECT m.libelle as matiere, c.niveau,
                (SUM(n.note) / (COUNT(n.id) * NULLIF(m.sur_combien, 0)) * 10) as moyenne,
                COUNT(n.id) as nombre_notes
            FROM notes n
            JOIN matieres m ON n.matiere_id = m.id
            JOIN eleves e ON n.eleve_id = e.id
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            WHERE i.annee_id = ? AND n.type_evaluation = ? AND n.trimestre IN (1, 2, 3)
            AND NOT (m.niveau = "CM2" AND (m.libelle LIKE "%Physique%" OR m.libelle LIKE "%Sport%"))
            GROUP BY m.libelle, c.niveau, m.sur_combien
            ORDER BY m.libelle, c.niveau
        ');
        $stmt->execute([$annee_id, $type_eval]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare('
            SELECT m.libelle as matiere, c.niveau,
                   (SUM(n.note) / (COUNT(n.id) * NULLIF(m.sur_combien, 0))) * 10 as moyenne,
                   COUNT(n.id) as nombre_notes
            FROM notes n
            JOIN matieres m ON n.matiere_id = m.id
            JOIN eleves e ON n.eleve_id = e.id
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            WHERE i.annee_id = ? AND n.trimestre = ? AND n.type_evaluation = ?
            AND NOT (m.niveau = "CM2" AND (m.libelle LIKE "%Physique%" OR m.libelle LIKE "%Sport%"))
            GROUP BY m.libelle, c.niveau, m.sur_combien
            ORDER BY m.libelle, c.niveau
        ');
        $stmt->execute([$annee_id, $trimestre, $type_eval]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


// Fonction pour obtenir les élèves à risque
function getElevesARisque($pdo, $annee_id, $trimestre, $type_eval, $seuil = 5, $classe_id = '') {
    $params = [];
    if ($trimestre === 'annuel') {
        $sql = "
            SELECT e.id, e.matricule, e.nom, e.prenoms, c.niveau, c.section,
                student_annual.weighted_moy as moyenne,
                (
                    SELECT GROUP_CONCAT(DISTINCT m_weak.libelle SEPARATOR ', ')
                    FROM notes n_weak
                    JOIN matieres m_weak ON n_weak.matiere_id = m_weak.id
                    WHERE n_weak.eleve_id = e.id AND n_weak.annee_scolaires_id = ? 
                    AND n_weak.type_evaluation = ? AND n_weak.trimestre IN (1, 2, 3)
                    AND (n_weak.note / m_weak.sur_combien * 10) < ?
                ) as lacunes
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            JOIN (
                SELECT sub_e.id as eleve_id, 
                    SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                    / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                FROM eleves sub_e
                JOIN notes n ON sub_e.id = n.eleve_id
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.type_evaluation = ? AND n.annee_scolaires_id = ? AND n.trimestre IN (1, 2, 3) 
                AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                GROUP BY sub_e.id
            ) student_annual ON e.id = student_annual.eleve_id
            WHERE i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
        ";
        $params = [$annee_id, $type_eval, $seuil, $type_eval, $annee_id, $annee_id];
    } else {
        $sql = "
            SELECT e.id, e.matricule, e.nom, e.prenoms, c.niveau, c.section,
                eleve_stats.weighted_moy as moyenne,
                (
                    SELECT GROUP_CONCAT(DISTINCT m_weak.libelle SEPARATOR ', ')
                    FROM notes n_weak
                    JOIN matieres m_weak ON n_weak.matiere_id = m_weak.id
                    WHERE n_weak.eleve_id = e.id 
                    AND n_weak.trimestre = ? 
                    AND n_weak.type_evaluation = ? 
                    AND n_weak.annee_scolaires_id = ?
                    AND (n_weak.note / m_weak.sur_combien * 10) < ?
                ) as lacunes
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            JOIN (
                SELECT sub_e.id as eleve_id, 
                    SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                    / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                FROM eleves sub_e
                JOIN notes n ON sub_e.id = n.eleve_id
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.trimestre = ? AND n.type_evaluation = ? AND n.annee_scolaires_id = ?
                AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                GROUP BY sub_e.id
            ) eleve_stats ON e.id = eleve_stats.eleve_id
            WHERE i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
        ";
        $params = [$trimestre, $type_eval, $annee_id, $seuil, $trimestre, $type_eval, $annee_id, $annee_id];
    }

    if ($classe_id) {
        $sql .= ' AND c.id = ?';
        $params[] = $classe_id;
    }

    $sql .= ' HAVING moyenne < ? ORDER BY moyenne ASC';
    $params[] = $seuil;

    if (!$classe_id) { $sql .= ' LIMIT 20'; }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Fonction pour obtenir le meilleur élève de l'école (Global)
function getMeilleurEleveEcole($pdo, $annee_id, $trimestre, $type_eval) {
    if ($trimestre === 'annuel') {
        $sql = "
            SELECT e.id, e.nom, e.prenoms, c.niveau, c.section, student_annual.weighted_moy as moyenne
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            JOIN (
                SELECT sub_e.id as eleve_id, 
                    SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                    / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                FROM eleves sub_e
                JOIN notes n ON sub_e.id = n.eleve_id
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.type_evaluation = ? AND n.annee_scolaires_id = ? AND n.trimestre IN (1, 2, 3)
                AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                GROUP BY sub_e.id
            ) student_annual ON e.id = student_annual.eleve_id
            WHERE i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
            HAVING moyenne > 0
            ORDER BY moyenne DESC LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$type_eval, $annee_id, $annee_id]);
    } else {
        $sql = "
            SELECT e.id, e.nom, e.prenoms, c.niveau, c.section, eleve_stats.weighted_moy as moyenne
            FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            JOIN classes c ON i.classe_id = c.id
            JOIN (
                SELECT sub_e.id as eleve_id, 
                    SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                    / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                FROM eleves sub_e
                JOIN notes n ON sub_e.id = n.eleve_id
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.trimestre = ? AND n.type_evaluation = ? AND n.annee_scolaires_id = ?
                AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                GROUP BY sub_e.id
            ) eleve_stats ON e.id = eleve_stats.eleve_id
            WHERE i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
            HAVING moyenne > 0
            ORDER BY moyenne DESC LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$trimestre, $type_eval, $annee_id, $annee_id]);
    }
    return $stmt->fetch(PDO::FETCH_ASSOC);
}


// Fonction pour obtenir le meilleur élève par classe
function getMeilleursParClasse($pdo, $annee_id, $trimestre, $type_eval) {
    $stmt_cls = $pdo->prepare("SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ? ORDER BY niveau, section");
    $stmt_cls->execute([$annee_id]);
    $classes = $stmt_cls->fetchAll(PDO::FETCH_ASSOC);

    $meilleurs = [];
    foreach($classes as $cls) {
        if ($trimestre === 'annuel') {
            $sql = "
                SELECT e.id, e.nom, e.prenoms, student_annual.weighted_moy as moyenne
                FROM eleves e
                JOIN (
                    SELECT sub_e.id as eleve_id, 
                        SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                        / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                    FROM eleves sub_e
                    JOIN notes n ON sub_e.id = n.eleve_id
                    JOIN matieres m ON n.matiere_id = m.id
                    WHERE n.type_evaluation = ? AND n.annee_scolaires_id = ? AND n.trimestre IN (1, 2, 3)
                    AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                    GROUP BY sub_e.id
                ) student_annual ON e.id = student_annual.eleve_id
                JOIN inscriptions i ON e.id = i.eleve_id
                WHERE i.classe_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
                HAVING moyenne > 0
                ORDER BY moyenne DESC LIMIT 1
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$type_eval, $annee_id, $cls['id']]);
        } else {
            $sql = "
                SELECT e.id, e.nom, e.prenoms, eleve_stats.weighted_moy as moyenne
                FROM eleves e
                JOIN inscriptions i ON e.id = i.eleve_id
                JOIN (
                    SELECT sub_e.id as eleve_id, 
                        SUM((n.note / m.sur_combien) * 10 * (CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END)) 
                        / NULLIF(SUM(CASE WHEN m.sur_combien > 10 AND m.niveau IN ('CM1', 'CM2') THEN 2 ELSE 1 END), 0) as weighted_moy
                    FROM eleves sub_e
                    JOIN notes n ON sub_e.id = n.eleve_id
                    JOIN matieres m ON n.matiere_id = m.id
                    WHERE n.trimestre = ? AND n.type_evaluation = ? AND n.annee_scolaires_id = ?
                    AND NOT (m.niveau = 'CM2' AND (m.libelle LIKE '%Physique%' OR m.libelle LIKE '%Sport%'))
                    GROUP BY sub_e.id
                ) eleve_stats ON e.id = eleve_stats.eleve_id
                WHERE i.classe_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')
                HAVING moyenne > 0
                ORDER BY moyenne DESC LIMIT 1
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$trimestre, $type_eval, $annee_id, $cls['id']]);
        }
        $best = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($best) {
            $meilleurs[] = [
                'classe' => $cls['niveau'] . ' ' . $cls['section'],
                'eleve' => $best['nom'] . ' ' . $best['prenoms'],
                'eleve_id' => $best['id'],
                'moyenne' => $best['moyenne']
            ];
        }
    }
    return $meilleurs;
}


$stats = [];
$performances = [];
$eleves_vigilance = [];
$meilleur_ecole = null;
$meilleurs_classes = [];
$nb_matieres = 0;

if ($stats_annee_id) {
    $stats = getStatistiquesGlobales($pdo, $stats_annee_id, $trimestre_sel, $type_eval_sel);
    $performances = getPerformancesParMatiere($pdo, $stats_annee_id, $trimestre_sel, $type_eval_sel);
    $eleves_vigilance = getElevesARisque($pdo, $stats_annee_id, $trimestre_sel, $type_eval_sel, 5, $classe_sel);
    $meilleur_ecole = getMeilleurEleveEcole($pdo, $stats_annee_id, $trimestre_sel, $type_eval_sel);
    $meilleurs_classes = getMeilleursParClasse($pdo, $stats_annee_id, $trimestre_sel, $type_eval_sel);
    $stmt_matieres = $pdo->prepare('
        SELECT COUNT(DISTINCT m.libelle)
        FROM matieres m
        JOIN classes c ON c.niveau = m.niveau
        WHERE c.annee_scolaires_id = ?
    ');
    $stmt_matieres->execute([$stats_annee_id]);
    $nb_matieres = (int) $stmt_matieres->fetchColumn();
}

include 'templates/header.php';
?>

<div class="container py-5">
    <!-- Header Section -->
    <div class="ag-glass rounded-4 p-4 mb-5 border-0 shadow-lg">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center mb-2">
                    <div class="bg-primary bg-opacity-10 p-2 rounded-3 me-3">
                        <i class="fas fa-chart-line fa-2x text-primary"></i>
                    </div>
                    <div>
                        <h1 class="fw-bold text-dark mb-0">Statistiques & Analyses</h1>
                        <p class="text-muted mb-0">Vision panoramique des performances académiques</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-5 mt-4 mt-lg-0">
                <form action="analytique.php" method="GET" class="row g-2">
                    <div class="col-md-4">
                        <label class="small fw-bold text-uppercase text-muted mb-1" style="font-size: 0.6rem;">Période</label>
                        <select class="form-select border-0 bg-light rounded-3" name="trimestre" onchange="this.form.submit()">
                            <?php foreach ($trimestres as $val => $lib): ?>
                                <option value="<?php echo $val; ?>" <?php echo ($trimestre_sel == $val) ? 'selected' : ''; ?>><?php echo $lib; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="small fw-bold text-uppercase text-muted mb-1" style="font-size: 0.6rem;">Évaluation</label>
                        <select class="form-select border-0 bg-light rounded-3" name="type_eval" onchange="this.form.submit()">
                            <?php foreach ($types_eval as $val => $lib): ?>
                                <option value="<?php echo $val; ?>" <?php echo ($type_eval_sel == $val) ? 'selected' : ''; ?>><?php echo $lib; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="small fw-bold text-uppercase text-muted mb-1" style="font-size: 0.6rem;">Classe</label>
                        <select class="form-select border-0 bg-light rounded-3" name="classe_id" onchange="this.form.submit()">
                            <option value="">Toutes</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo ($classe_sel == $c['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['niveau'] . ' ' . $c['section']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (!$annee_active): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i> Aucune année scolaire active n'est configurée.
        </div>
    <?php else: ?>

        <div class="alert bg-primary text-white border-0 rounded-4 py-3 px-4 shadow-sm mb-5 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <i class="fas fa-info-circle me-3 fa-lg"></i>
                <div>
                    <span class="opacity-75 small text-uppercase fw-bold">Analyse en cours :</span>
                    <strong class="ms-1"><?php echo $types_eval[$type_eval_sel]; ?></strong> 
                    <span class="mx-2 opacity-50">|</span>
                    <strong><?php echo $trimestres[$trimestre_sel]; ?></strong>
                </div>
            </div>
            <span class="badge bg-white text-primary px-3 py-2 rounded-pill fw-bold">
                <i class="fas fa-calendar-alt me-1"></i> <?php echo htmlspecialchars($annee_nom); ?>
            </span>
        </div>

        <!-- Stat Cards Grid - More Compact & High Visibility -->
        <style>
            .ag-stat-card-mini {
                padding: 1.25rem 1rem !important;
                min-width: auto !important;
            }
            .ag-stat-card-mini .ag-stat-value {
                font-size: 2.25rem !important;
                margin-bottom: 0.1rem !important;
            }
            .ag-stat-card-mini .ag-stat-label {
                font-size: 0.65rem !important;
                color: var(--ag-dark);
                opacity: 0.8;
            }
            .ag-stat-card-mini i {
                font-size: 1.25rem !important;
            }
        </style>
        <div class="row g-3 mb-5">
            <div class="col-md-3">
                <div class="ag-stat-card ag-stat-card-mini ag-glass border-0 rounded-4 h-100 ag-gravity-float" style="animation-delay: 0s;">
                    <div class="bg-primary bg-opacity-10 p-2 rounded-3 mb-2">
                        <i class="fas fa-users text-primary"></i>
                    </div>
                    <div class="ag-stat-value" style="color: var(--ag-primary); background: var(--ag-primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        <?php echo $stats['total_eleves'] ?? 0; ?>
                    </div>
                    <div class="ag-stat-label">Effectif Global</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="ag-stat-card ag-stat-card-mini ag-glass border-0 rounded-4 h-100 ag-gravity-float" style="animation-delay: 0.2s;">
                    <div class="bg-success bg-opacity-10 p-2 rounded-3 mb-2">
                        <i class="fas fa-chalkboard text-success"></i>
                    </div>
                    <div class="ag-stat-value" style="color: var(--ag-success); background: var(--ag-success-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        <?php echo $stats['total_classes'] ?? 0; ?>
                    </div>
                    <div class="ag-stat-label">Classes</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="ag-stat-card ag-stat-card-mini ag-glass border-0 rounded-4 h-100 ag-gravity-float" style="animation-delay: 0.4s;">
                    <div class="bg-info bg-opacity-10 p-2 rounded-3 mb-2">
                        <i class="fas fa-book text-info"></i>
                    </div>
                    <div class="ag-stat-value" style="color: var(--ag-secondary); background: var(--ag-secondary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        <?php echo $nb_matieres; ?>
                    </div>
                    <div class="ag-stat-label">Matières</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="ag-stat-card ag-stat-card-mini ag-glass border-0 rounded-4 h-100 ag-gravity-float" style="animation-delay: 0.6s;">
                    <div class="bg-danger bg-opacity-10 p-2 rounded-3 mb-2">
                        <i class="fas fa-exclamation-triangle text-danger"></i>
                    </div>
                    <div class="ag-stat-value" style="color: var(--ag-danger); background: var(--ag-danger-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        <?php echo count($eleves_vigilance); ?>
                    </div>
                    <div class="ag-stat-label">Vigilance</div>
                </div>
            </div>
        </div>

        <!-- Honor Roll Section -->
        <div class="row g-4 mb-5">
            <!-- Global Best Student - Spotlight effect -->
            <div class="col-lg-4">
                <div class="ag-glass border-0 rounded-4 h-100 overflow-hidden position-relative ag-gravity-float" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.05) 0%, rgba(168, 85, 247, 0.05) 100%);">
                    <div class="bg-primary text-white p-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-crown me-2"></i>Tableau d'Excellence</h6>
                        <span class="badge bg-white text-primary rounded-pill">Top #1</span>
                    </div>
                    <div class="card-body text-center py-5">
                        <?php if ($meilleur_ecole): ?>
                            <div class="position-relative d-inline-block mb-4">
                                <div class="rounded-circle bg-white shadow-lg d-flex align-items-center justify-content-center" style="width: 120px; height: 120px; border: 4px solid var(--ag-primary);">
                                    <i class="fas fa-user-graduate fa-4x text-primary opacity-25"></i>
                                    <div class="position-absolute translate-middle-y" style="bottom: -15px; right: -15px;">
                                        <div class="bg-warning rounded-circle p-2 shadow-sm border border-white">
                                            <i class="fas fa-award text-white"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <h4 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($meilleur_ecole['nom'] . ' ' . $meilleur_ecole['prenoms']); ?></h4>
                            <p class="text-primary fw-bold mb-4">
                                <span class="bg-primary bg-opacity-10 px-3 py-1 rounded-pill"><?php echo htmlspecialchars($meilleur_ecole['niveau'] . ' ' . $meilleur_ecole['section']); ?></span>
                            </p>
                            <div class="display-4 fw-bold text-dark mb-1"><?php echo number_format($meilleur_ecole['moyenne'], 2); ?><small class="fs-4 opacity-50">/10</small></div>
                            <p class="text-muted small mb-4">Meilleure moyenne de l'établissement</p>
                            
                            <a href="bulletin_view.php?eleve_id=<?php echo $meilleur_ecole['id']; ?>&trimestre=<?php echo $trimestre_sel; ?>" class="btn btn-primary rounded-pill px-4 py-2 ag-hover-float shadow">
                                <i class="fas fa-file-invoice me-2"></i> Consulter le Bulletin
                            </a>
                        <?php else: ?>
                            <div class="py-5 text-muted opacity-50">
                                <i class="fas fa-chart-area fa-3x mb-3"></i>
                                <p>Aucune donnée disponible</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Best per Class List -->
            <div class="col-lg-8">
                <div class="ag-glass border-0 rounded-4 h-100 overflow-hidden">
                    <div class="bg-dark text-white p-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold"><i class="fas fa-medal me-2 text-warning"></i>Élites par Classe</h6>
                        <small class="opacity-50"><?php echo count($meilleurs_classes); ?> classes analysées</small>
                    </div>
                    <div class="table-responsive" style="max-height: 400px;">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light sticky-top">
                                <tr class="text-uppercase small fw-bold">
                                    <th class="ps-4 py-3">Classe</th>
                                    <th>Élève</th>
                                    <th class="text-center">Performance</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($meilleurs_classes as $m): ?>
                                <tr class="ag-hover-bright">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary bg-opacity-10 rounded-2 p-1 px-2 me-2 small fw-bold" style="min-width: 50px; text-align: center; border: 1px solid rgba(99, 102, 241, 0.2); color: #312e81 !important;">
                                                <?php echo htmlspecialchars($m['classe']); ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($m['eleve']); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <div class="progress rounded-pill bg-light" style="height: 10px; width: 100px; margin: 0 auto 5px;">
                                            <div class="progress-bar bg-success rounded-pill" role="progressbar" style="width: <?php echo ($m['moyenne'] * 10); ?>%"></div>
                                        </div>
                                        <span class="badge bg-success-soft text-success rounded-pill px-2" style="font-size: 0.7rem;">
                                            <?php echo number_format($m['moyenne'], 2); ?>/10
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="bulletin_view.php?eleve_id=<?php echo $m['eleve_id']; ?>&trimestre=<?php echo $trimestre_sel; ?>" class="btn btn-sm btn-outline-primary rounded-circle" title="Voir le bulletin">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($meilleurs_classes)): ?>
                                    <tr><td colspan="4" class="text-center py-5 text-muted">Aucune donnée de performance disponible</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graphiques Analysis -->
        <div class="row g-4 mb-5">
            <div class="col-lg-7">
                <div class="ag-glass border-0 rounded-4 p-4 h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-chart-bar me-2 text-primary"></i>Moyennes par Niveau</h5>
                    </div>
                    <div style="height: 350px;">
                        <canvas id="moyennesNiveauChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ag-glass border-0 rounded-4 p-4 h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-chart-pie me-2 text-secondary"></i>Taux de Réussite</h5>
                    </div>
                    <div style="height: 350px;">
                        <canvas id="tauxReussiteChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performances par matière détaillée -->
        <div class="row mb-5">
            <div class="col-md-12">
                <div class="ag-glass border-0 rounded-4 p-4 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-layer-group me-2 text-info"></i>Distribution des Performances par Matière</h5>
                    </div>
                    <div style="height: 400px;">
                        <canvas id="performancesMatiereChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vigilance Pédagogique -->
        <?php if (!empty($eleves_vigilance)): ?>
        <div class="row mb-5">
            <div class="col-md-12">
                <div class="ag-glass border-0 rounded-4 overflow-hidden border-start border-danger border-5 shadow-sm">
                    <div class="bg-danger text-white p-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold">
                            <i class="fas fa-exclamation-triangle me-2"></i>Priorités de Soutien Pédagogique
                        </h5>
                        <span class="badge bg-white text-danger font-monospace px-3">Moyenne < 5.00</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light small text-uppercase fw-bold">
                                <tr>
                                    <th class="ps-4">Identifiant</th>
                                    <th>Nom Complet</th>
                                    <th>Classe</th>
                                    <th>Matières à améliorer</th>
                                    <th class="text-center">Moyenne</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eleves_vigilance as $eleve): ?>
                                <tr class="ag-hover-bright">
                                    <td class="ps-4"><code class="text-primary fw-bold"><?php echo htmlspecialchars($eleve['matricule']); ?></code></td>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenoms']); ?></td>
                                    <td><span class="badge bg-light text-dark border-0 rounded-pill px-3"><?php echo htmlspecialchars($eleve['niveau'] . ' ' . $eleve['section']); ?></span></td>
                                    <td>
                                        <?php if (!empty($eleve['lacunes'])): ?>
                                            <?php 
                                            $lacunes = explode(', ', $eleve['lacunes']);
                                            foreach($lacunes as $l): ?>
                                                <span class="badge bg-danger bg-opacity-10 rounded-pill me-1 mb-1" style="font-size: 0.75rem; color: #991b1b !important; border: 1px solid rgba(153, 27, 27, 0.3) !important;">
                                                    <?php echo htmlspecialchars($l); ?>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted small italic">Aucune (Non évalué ?)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center">
                                            <div class="progress rounded-pill bg-light me-2" style="height: 6px; width: 60px;">
                                                <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo ($eleve['moyenne'] * 10); ?>%"></div>
                                            </div>
                                            <span class="text-danger fw-bold"><?php echo number_format($eleve['moyenne'], 2); ?></span>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="bulletin_view.php?eleve_id=<?php echo $eleve['id']; ?>&trimestre=<?php echo $trimestre_sel; ?>" class="btn btn-sm btn-outline-danger shadow-sm rounded-pill px-3">
                                            <i class="fas fa-file-alt me-1"></i> Bulletin
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Diagnostic Data - For Admin transparency -->
        <div class="ag-glass border-0 rounded-4 p-4 mb-5 border-top border-primary border-4 shadow-sm bg-light bg-opacity-50">
            <div class="d-flex align-items-center mb-3">
                <i class="fas fa-flask me-3 text-primary"></i>
                <h6 class="mb-0 fw-bold text-muted">Transparence des Données & Diagnostic</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-borderless bg-white bg-opacity-50 rounded-3 mb-0">
                    <thead class="text-uppercase small fw-bold text-muted">
                        <tr>
                            <th class="ps-3">Niveau</th>
                            <th>Inscrits</th>
                            <th>Évalués</th>
                            <th>Admis (>=5)</th>
                            <th>Taux de R.</th>
                            <th class="text-end pe-3">Moy. Niveau</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php foreach ($stats['taux_reussite'] as $tr):
                            $moy_niv = 0;
                            foreach($stats['moyennes_par_niveau'] as $mn) {
                                if($mn['niveau'] == $tr['niveau']) $moy_niv = $mn['moyenne'];
                            }

                            $stmt = $pdo->prepare("SELECT COUNT(DISTINCT eleve_id) FROM notes n JOIN eleves e ON n.eleve_id = e.id JOIN classes c ON e.classe_id = c.id WHERE c.niveau = ? AND n.annee_scolaires_id = ? AND n.trimestre = ? AND n.type_evaluation = ?");
                            $stmt->execute([$tr['niveau'], $annee_active['id'], $trimestre_sel, $type_eval_sel]);
                            $eleves_avec_notes = $stmt->fetchColumn();
                            
                            $taux = $tr['total_eleves'] > 0 ? ($tr['eleves_admis'] / $tr['total_eleves'] * 100) : 0;
                        ?>
                        <tr class="border-top border-light">
                            <td class="ps-3 fw-bold"><?php echo $tr['niveau']; ?></td>
                            <td><?php echo $tr['total_eleves']; ?></td>
                            <td class="<?php echo ($eleves_avec_notes == 0) ? 'text-danger fw-bold' : ''; ?>"><?php echo $eleves_avec_notes; ?></td>
                            <td><?php echo $tr['eleves_admis']; ?></td>
                            <td>
                                <span class="badge <?php echo $taux >= 50 ? 'bg-success-soft text-success' : 'bg-danger-soft text-danger'; ?>">
                                    <?php echo number_format($taux, 1); ?>%
                                </span>
                            </td>
                            <td class="text-end pe-3 fw-bold"><?php echo number_format($moy_niv, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Préparation des données pour les graphiques
const moyennesParNiveau = <?php echo json_encode($stats['moyennes_par_niveau'] ?? []); ?>;
const tauxReussite = <?php echo json_encode($stats['taux_reussite'] ?? []); ?>;
const performancesMatiere = <?php echo json_encode($performances); ?>;

// Palette de couleurs Antigravity
const AG_COLORS = {
    primary: '#6366f1',
    primarySoft: 'rgba(99, 102, 241, 0.2)',
    secondary: '#a855f7',
    secondarySoft: 'rgba(168, 85, 247, 0.2)',
    success: '#22c55e',
    warning: '#f59e0b',
    danger: '#ef4444',
    info: '#0ea5e9',
    dark: '#0f172a'
};

// Graphique des moyennes par niveau
const ctx1 = document.getElementById('moyennesNiveauChart').getContext('2d');
const gradientBg = ctx1.createLinearGradient(0, 0, 0, 400);
gradientBg.addColorStop(0, 'rgba(99, 102, 241, 0.8)');
gradientBg.addColorStop(1, 'rgba(168, 85, 247, 0.4)');

new Chart(ctx1, {
    type: 'bar',
    data: {
        labels: moyennesParNiveau.map(item => item.niveau),
        datasets: [{
            label: 'Moyenne générale',
            data: moyennesParNiveau.map(item => parseFloat(item.moyenne)),
            backgroundColor: gradientBg,
            borderRadius: 10,
            barThickness: 40
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                max: 10,
                grid: { display: true, color: 'rgba(0,0,0,0.05)' },
                ticks: { stepSize: 2 }
            },
            x: {
                grid: { display: false }
            }
        }
    }
});

// Graphique des taux de réussite
const ctx2 = document.getElementById('tauxReussiteChart').getContext('2d');
const tauxReussiteData = tauxReussite.map(item => ({
    niveau: item.niveau,
    taux: item.total_eleves > 0 ? (item.eleves_admis / item.total_eleves * 100) : 0
}));

new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: tauxReussiteData.map(item => item.niveau),
        datasets: [{
            data: tauxReussiteData.map(item => item.taux),
            backgroundColor: [
                'rgba(99, 102, 241, 0.8)',
                'rgba(168, 85, 247, 0.8)',
                'rgba(34, 197, 94, 0.8)',
                'rgba(245, 158, 11, 0.8)',
                'rgba(14, 165, 233, 0.8)',
                'rgba(239, 68, 68, 0.8)'
            ],
            borderWidth: 0,
            hoverOffset: 20
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '70%',
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } },
            tooltip: {
                backgroundColor: 'rgba(15, 23, 42, 0.9)',
                padding: 12,
                callbacks: {
                    label: function(context) {
                        return ' ' + context.label + ': ' + context.parsed.toFixed(1) + '% de réussite';
                    }
                }
            }
        }
    }
});

// Graphique des performances par matière
const ctx3 = document.getElementById('performancesMatiereChart').getContext('2d');

const matieresGroupes = {};
performancesMatiere.forEach(item => {
    if (!matieresGroupes[item.matiere]) {
        matieresGroupes[item.matiere] = {};
    }
    matieresGroupes[item.matiere][item.niveau] = parseFloat(item.moyenne);
});

const matieres = Object.keys(matieresGroupes);
const niveaux = ['CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2'];
const datasets = niveaux.map((niveau, index) => ({
    label: niveau,
    data: matieres.map(matiere => matieresGroupes[matiere][niveau] || null),
    backgroundColor: `hsla(${240 + (index * 20)}, 70%, 60%, 0.8)`,
    borderRadius: 5,
    borderWidth: 0
}));

new Chart(ctx3, {
    type: 'bar',
    data: {
        labels: matieres,
        datasets: datasets
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                max: 10,
                grid: { color: 'rgba(0,0,0,0.05)' }
            },
            x: {
                grid: { display: false }
            }
        },
        plugins: {
            legend: { position: 'top', labels: { usePointStyle: true } }
        }
    }
});
</script>

</div>
<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

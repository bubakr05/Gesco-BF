<?php
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

require '../session_check.php';
require '../config/db.php';

header('Content-Type: application/json; charset=utf-8');

function respond_json($payload, int $status = 200): void {
    if (ob_get_length() !== false) {
        ob_clean();
    }
    http_response_code($status);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        http_response_code(500);
        echo '{"error":"Erreur encodage JSON"}';
        exit;
    }
    echo $json;
    exit;
}

$term = trim((string)($_GET['term'] ?? ''));
$classe_id = (int)($_GET['classe_id'] ?? 0);
$trimestre = (int)($_GET['trimestre'] ?? 1);
$trimestre = in_array($trimestre, [1, 2, 3], true) ? $trimestre : 1;
$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);
$annee_active = $annee_scolaire_info ?: null;

if (strlen($term) < 2) {
    respond_json([]);
}

if (!$annee_active || empty($annee_active['id'])) {
    respond_json(['error' => 'Aucune annee scolaire disponible'], 400);
}

try {
    $sql = "SELECT e.id, e.nom, e.prenoms, e.matricule, e.photo_path, e.statut, c.niveau, c.section, c.id as classe_id
            FROM eleves e
            JOIN inscriptions i ON i.eleve_id = e.id
            JOIN classes c ON i.classe_id = c.id
            WHERE i.annee_id = :annee_id
              AND (e.nom LIKE :term1 OR e.prenoms LIKE :term2 OR e.matricule LIKE :term3)";
    $params = [
        ':annee_id' => (int)$annee_active['id'],
        ':term1' => "%$term%",
        ':term2' => "%$term%",
        ':term3' => "%$term%"
    ];

    if (function_exists('table_has_column') && table_has_column($pdo, 'inscriptions', 'ecole_id')) {
        $sql .= " AND i.ecole_id = :ecole_i";
        $params[':ecole_i'] = $ecole_id;
    }
    if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
        $sql .= " AND e.ecole_id = :ecole_e";
        $params[':ecole_e'] = $ecole_id;
    }
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql .= " AND c.ecole_id = :ecole_c";
        $params[':ecole_c'] = $ecole_id;
    }

    if (($_SESSION['role'] ?? '') === 'Enseignant' && !empty($_SESSION['enseignant_id'])) {
        $sql .= " AND c.enseignant_id = :ens_id";
        $params[':ens_id'] = (int)$_SESSION['enseignant_id'];
    }

    if ($classe_id > 0) {
        $sql .= " AND i.classe_id = :classe_id";
        $params[':classe_id'] = $classe_id;
    }

    $sql .= " ORDER BY c.niveau, c.section, e.nom, e.prenoms LIMIT 40";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sql_ce = "SELECT id, montant_standard FROM finance_categories WHERE libelle = 'Cotisation CE' AND annee_scolaires_id = ?";
    $params_ce = [(int)$annee_active['id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_categories', 'ecole_id')) {
        $sql_ce .= " AND ecole_id = ?";
        $params_ce[] = $ecole_id;
    }
    $stmt_ce = $pdo->prepare($sql_ce);
    $stmt_ce->execute($params_ce);
    $cat_ce = $stmt_ce->fetch(PDO::FETCH_ASSOC);
    $montant_attendu = (float)($cat_ce['montant_standard'] ?? 0);
    $ce_id = (int)($cat_ce['id'] ?? 0);

    $results = [];
    foreach ($eleves as $eleve) {
        $sql_mat = 'SELECT id, sur_combien, coefficient FROM matieres WHERE niveau = ?';
        $params_mat = [$eleve['niveau']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
            $sql_mat .= ' AND ecole_id = ?';
            $params_mat[] = $ecole_id;
        }
        $stmt_mat = $pdo->prepare($sql_mat);
        $stmt_mat->execute($params_mat);
        $matieres = $stmt_mat->fetchAll(PDO::FETCH_ASSOC);

        $total_points = 0;
        $total_max = 0;
        $has_notes = false;
        foreach ($matieres as $m) {
            $sql_note = "SELECT note FROM notes
                         WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=?
                           AND type_evaluation='Composition'";
            $params_note = [$eleve['id'], $m['id'], $trimestre, (int)$annee_active['id']];
            if (function_exists('table_has_column') && table_has_column($pdo, 'notes', 'ecole_id')) {
                $sql_note .= " AND ecole_id = ?";
                $params_note[] = $ecole_id;
            }
            $stmt_note = $pdo->prepare($sql_note);
            $stmt_note->execute($params_note);
            $note = $stmt_note->fetchColumn();

            if ($note !== false) {
                $total_points += (float)$note;
                $has_notes = true;
            }
            $total_max += (float)$m['sur_combien'];
        }

        $moyenne = ($total_max > 0 && $has_notes) ? (($total_points / $total_max) * 10) : 0;
        $statut_finance = 'N/A';

        if ($ce_id > 0) {
            $sql_exo = "SELECT COUNT(*) FROM finance_paiements WHERE eleve_id = ? AND categorie_id = ? AND type_transaction = 'Exoneration'";
            $params_exo = [$eleve['id'], $ce_id];
            if (function_exists('table_has_column') && table_has_column($pdo, 'finance_paiements', 'ecole_id')) {
                $sql_exo .= " AND ecole_id = ?";
                $params_exo[] = $ecole_id;
            }
            $stmt_exo = $pdo->prepare($sql_exo);
            $stmt_exo->execute($params_exo);
            $nb_exonerations = (int)($stmt_exo->fetchColumn() ?: 0);

            if ($nb_exonerations > 0) {
                $statut_finance = 'exonere';
            } else {
                $sql_pay = "SELECT SUM(montant_paye) FROM finance_paiements WHERE eleve_id = ? AND categorie_id = ?";
                $params_pay = [$eleve['id'], $ce_id];
                if (function_exists('table_has_column') && table_has_column($pdo, 'finance_paiements', 'ecole_id')) {
                    $sql_pay .= " AND ecole_id = ?";
                    $params_pay[] = $ecole_id;
                }
                $stmt_pay = $pdo->prepare($sql_pay);
                $stmt_pay->execute($params_pay);
                $paye = (float)($stmt_pay->fetchColumn() ?: 0);

                if ($paye >= $montant_attendu && $montant_attendu > 0) {
                    $statut_finance = 'ok';
                } elseif ($paye > 0) {
                    $statut_finance = 'partiel';
                } elseif ($montant_attendu > 0) {
                    $statut_finance = 'non_paye';
                }
            }
        }

        $results[] = [
            'id' => (int)$eleve['id'],
            'nom_complet' => trim(($eleve['nom'] ?? '') . ' ' . ($eleve['prenoms'] ?? '')),
            'matricule' => $eleve['matricule'],
            'classe' => trim(($eleve['niveau'] ?? '') . ' ' . ($eleve['section'] ?? '')),
            'moyenne' => $has_notes ? number_format($moyenne, 2) : '-',
            'photo' => (!empty($eleve['photo_path']) && file_exists('../' . $eleve['photo_path'])) ? $eleve['photo_path'] : null,
            'link_bulletin' => "bulletin_view.php?eleve_id={$eleve['id']}&trimestre={$trimestre}",
            'statut_finance' => $statut_finance,
            'statut' => $eleve['statut']
        ];
    }

    respond_json($results);
} catch (Throwable $e) {
    error_log('search_eleve.php: ' . $e->getMessage());
    respond_json(['error' => 'Erreur serveur recherche eleve'], 500);

}

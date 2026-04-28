<?php
require '../session_check.php';
require '../config/db.php';

header('Content-Type: application/json; charset=utf-8');

if ($role != 'Administrateur' && $role != 'Enseignant') {
    echo json_encode(['error' => 'Acces non autorise']);
    exit;
}

$action = $_GET['action'] ?? '';
$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_data') {
        $classe_id = (int)($_GET['classe_id'] ?? 0);
        $trimestre = (int)($_GET['trimestre'] ?? 1);
        $type_eval = $_GET['type_eval'] ?? 'IE';

        $sql_classe = 'SELECT * FROM classes WHERE id = ?';
        $params_classe = [$classe_id];
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql_classe .= ' AND ecole_id = ?';
            $params_classe[] = $ecole_id;
        }
        if ($role === 'Enseignant') {
            $sql_classe .= ' AND enseignant_id = ?';
            $params_classe[] = (int)($_SESSION['enseignant_id'] ?? 0);
        }
        $stmt = $pdo->prepare($sql_classe);
        $stmt->execute($params_classe);
        $classe = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$classe) {
            throw new Exception('Classe non trouvee ou non autorisee');
        }

        $sql_mat = 'SELECT * FROM matieres WHERE niveau = ?';
        $params_mat = [$classe['niveau']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
            $sql_mat .= ' AND ecole_id = ?';
            $params_mat[] = $ecole_id;
        }
        $sql_mat .= ' ORDER BY libelle';
        $stmt = $pdo->prepare($sql_mat);
        $stmt->execute($params_mat);
        $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sql_eleves = "SELECT e.id, e.nom, e.prenoms, e.matricule
                       FROM eleves e
                       JOIN inscriptions i ON i.eleve_id = e.id
                       WHERE i.classe_id = ? AND i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant')";
        $params_eleves = [$classe_id, $classe['annee_scolaires_id']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'inscriptions', 'ecole_id')) {
            $sql_eleves .= ' AND i.ecole_id = ?';
            $params_eleves[] = $ecole_id;
        }
        if (function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id')) {
            $sql_eleves .= ' AND e.ecole_id = ?';
            $params_eleves[] = $ecole_id;
        }
        $sql_eleves .= ' ORDER BY e.nom, e.prenoms';
        $stmt = $pdo->prepare($sql_eleves);
        $stmt->execute($params_eleves);
        $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sql_notes = 'SELECT * FROM notes WHERE annee_scolaires_id = ? AND trimestre = ? AND type_evaluation = ? AND eleve_id IN (SELECT i.eleve_id FROM inscriptions i WHERE i.classe_id = ? AND i.annee_id = ?)';
        $params_notes = [$classe['annee_scolaires_id'], $trimestre, $type_eval, $classe_id, $classe['annee_scolaires_id']];
        if (function_exists('table_has_column') && table_has_column($pdo, 'notes', 'ecole_id')) {
            $sql_notes .= ' AND ecole_id = ?';
            $params_notes[] = $ecole_id;
        }
        $stmt = $pdo->prepare($sql_notes);
        $stmt->execute($params_notes);
        $notes_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $notes = [];
        foreach ($notes_raw as $n) {
            $notes[$n['eleve_id']][$n['matiere_id']] = $n['note'];
        }

        echo json_encode([
            'classe' => $classe,
            'matieres' => $matieres,
            'eleves' => $eleves,
            'notes' => $notes
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save_note') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // CSRF Check for AJAX/JSON request
        $token = $data['csrf_token'] ?? null;
        if (!$token || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
             http_response_code(403);
             echo json_encode(['error' => 'CSRF token validation failed']);
             exit;
        }

        $eleve_id = (int)($data['eleve_id'] ?? 0);
        $matiere_id = (int)($data['matiere_id'] ?? 0);
        $note = $data['note'] ?? null;
        $trimestre = (int)($data['trimestre'] ?? 1);
        $type_eval = $data['type_eval'] ?? 'IE';
        $annee_id = (int)($data['annee_id'] ?? 0);
        $note_sur = (float)($data['note_sur'] ?? 20);

        if (!$eleve_id || !$matiere_id || !$annee_id) {
            throw new Exception('Donnees manquantes pour la sauvegarde');
        }

        $sql_access = 'SELECT c.id FROM inscriptions i JOIN classes c ON c.id = i.classe_id WHERE i.eleve_id = ? AND i.annee_id = ?';
        $params_access = [$eleve_id, $annee_id];
        if (function_exists('table_has_column') && table_has_column($pdo, 'inscriptions', 'ecole_id')) {
            $sql_access .= ' AND i.ecole_id = ?';
            $params_access[] = $ecole_id;
        }
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql_access .= ' AND c.ecole_id = ?';
            $params_access[] = $ecole_id;
        }
        if ($role === 'Enseignant') {
            $sql_access .= ' AND c.enseignant_id = ?';
            $params_access[] = (int)($_SESSION['enseignant_id'] ?? 0);
        }
        $stmt = $pdo->prepare($sql_access);
        $stmt->execute($params_access);
        if (!$stmt->fetchColumn()) {
            throw new Exception('Acces non autorise a cet eleve/classe');
        }

        $sql_existing = 'SELECT id FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation=?';
        $params_existing = [$eleve_id, $matiere_id, $trimestre, $annee_id, $type_eval];
        if (function_exists('table_has_column') && table_has_column($pdo, 'notes', 'ecole_id')) {
            $sql_existing .= ' AND ecole_id = ?';
            $params_existing[] = $ecole_id;
        }
        $stmt = $pdo->prepare($sql_existing);
        $stmt->execute($params_existing);
        $existing_id = $stmt->fetchColumn();

        if ($note === '' || $note === null) {
            if ($existing_id) {
                $pdo->prepare('DELETE FROM notes WHERE id = ?')->execute([$existing_id]);
            }
        } else {
            if ($existing_id) {
                $pdo->prepare('UPDATE notes SET note = ?, note_sur = ? WHERE id = ?')
                    ->execute([$note, $note_sur, $existing_id]);
            } else {
                if (function_exists('table_has_column') && table_has_column($pdo, 'notes', 'ecole_id')) {
                    $pdo->prepare('INSERT INTO notes (eleve_id, matiere_id, trimestre, annee_scolaires_id, type_evaluation, note, note_sur, ecole_id) VALUES (?,?,?,?,?,?,?,?)')
                        ->execute([$eleve_id, $matiere_id, $trimestre, $annee_id, $type_eval, $note, $note_sur, $ecole_id]);
                } else {
                    $pdo->prepare('INSERT INTO notes (eleve_id, matiere_id, trimestre, annee_scolaires_id, type_evaluation, note, note_sur) VALUES (?,?,?,?,?,?,?)')
                        ->execute([$eleve_id, $matiere_id, $trimestre, $annee_id, $type_eval, $note, $note_sur]);
                }
            }
        }

        echo json_encode(['status' => 'success']);
        exit;
    }

    echo json_encode(['error' => 'Action non supportee']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

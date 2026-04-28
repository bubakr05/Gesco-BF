<?php

class GradeService {
    private $pdo;
    private $ecoleId;
    private $columnCache = [];

    public function __construct($pdo, $ecoleId = null) {
        $this->pdo = $pdo;
        $this->ecoleId = (int)($ecoleId ?? ($_SESSION['ecole_id'] ?? 1));
    }

    private function hasColumn($table, $column) {
        $key = $table . '.' . $column;
        if (array_key_exists($key, $this->columnCache)) {
            return $this->columnCache[$key];
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT 1
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
                  AND COLUMN_NAME = ?
                LIMIT 1
            ");
            $stmt->execute([$table, $column]);
            $this->columnCache[$key] = (bool)$stmt->fetchColumn();
        } catch (Exception $e) {
            $this->columnCache[$key] = false;
        }

        return $this->columnCache[$key];
    }

    /**
     * Save a batch of student grades for a specific evaluation.
     */
    public function saveGrades($data) {
        $matiere_id = $data['matiere_id'];
        $annee_id = $data['annee_scolaires_id'];
        $trimestre = $data['trimestre'];
        $type_eval = $data['type_eval'];
        $date_eval = $data['date_eval'];
        $notes = $data['notes'] ?? [];
        $note_ids = $data['note_ids'] ?? [];
        $hasNotesEcole = $this->hasColumn('notes', 'ecole_id');

        // Get max score for the subject
        $stmt_m = $this->pdo->prepare('SELECT sur_combien FROM matieres WHERE id = ?');
        $stmt_m->execute([$matiere_id]);
        $sur = $stmt_m->fetchColumn() ?: 20;

        try {
            $this->pdo->beginTransaction();

            foreach ($notes as $eleve_id => $note) {
                $nid = (int)($note_ids[$eleve_id] ?? 0);
                $note = trim($note);

                if ($nid > 0 && $note === '') {
                    $sqlDelete = 'DELETE FROM notes WHERE id = ?';
                    $paramsDelete = [$nid];
                    if ($hasNotesEcole) {
                        $sqlDelete .= ' AND ecole_id = ?';
                        $paramsDelete[] = $this->ecoleId;
                    }
                    $this->pdo->prepare($sqlDelete)->execute($paramsDelete);
                } elseif ($nid > 0 || $note !== '') {
                    // Validation
                    if ($note !== '') {
                        $note_num = floatval($note);
                        if ($note_num < 0 || $note_num > $sur) {
                            throw new Exception("La note ne peut pas dépasser $sur (Valeur: $note)");
                        }
                    }

                    if ($nid > 0) {
                        $sqlUpdate = 'UPDATE notes SET note = ? WHERE id = ?';
                        $paramsUpdate = [$note, $nid];
                        if ($hasNotesEcole) {
                            $sqlUpdate .= ' AND ecole_id = ?';
                            $paramsUpdate[] = $this->ecoleId;
                        }
                        $this->pdo->prepare($sqlUpdate)->execute($paramsUpdate);
                    } elseif ($note !== '') {
                        if ($hasNotesEcole) {
                            $this->pdo->prepare('INSERT INTO notes (eleve_id, matiere_id, annee_scolaires_id, trimestre, type_evaluation, note, note_sur, date_evaluation, ecole_id) VALUES (?,?,?,?,?,?,?,?,?)')
                                ->execute([$eleve_id, $matiere_id, $annee_id, $trimestre, $type_eval, $note, $sur, $date_eval, $this->ecoleId]);
                        } else {
                            $this->pdo->prepare('INSERT INTO notes (eleve_id, matiere_id, annee_scolaires_id, trimestre, type_evaluation, note, note_sur, date_evaluation) VALUES (?,?,?,?,?,?,?,?)')
                                ->execute([$eleve_id, $matiere_id, $annee_id, $trimestre, $type_eval, $note, $sur, $date_eval]);
                        }
                    }
                }
            }

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}

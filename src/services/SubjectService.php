<?php

class SubjectService {
    private $pdo;
    private $ecoleId;

    public function __construct($pdo, $ecoleId = null) {
        $this->pdo = $pdo;
        $this->ecoleId = $ecoleId !== null ? (int)$ecoleId : null;
    }

    private function hasEcoleColumn(): bool {
        return function_exists('table_has_column') && table_has_column($this->pdo, 'matieres', 'ecole_id');
    }

    private function scopeSql(array &$params): string {
        if ($this->hasEcoleColumn() && $this->ecoleId) {
            $params[] = $this->ecoleId;
            return ' AND ecole_id = ?';
        }
        return '';
    }

    /**
     * Add a single subject.
     */
    public function addSubject($data) {
        $libelle = trim($data['libelle']);
        $niveau = $data['niveau'];
        $sur = $data['sur_combien'] ?? 10;

        if (empty($libelle) || empty($niveau)) {
            throw new Exception("Libellé et niveau obligatoires.");
        }

        $params_check = [$libelle, $niveau];
        $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ?';
        $sql_check .= $this->scopeSql($params_check);
        $stmt_check = $this->pdo->prepare($sql_check);
        $stmt_check->execute($params_check);
        if ($stmt_check->fetch()) {
            throw new Exception("Cette matière existe déjà pour ce niveau.");
        }

        if ($this->hasEcoleColumn() && $this->ecoleId) {
            $stmt = $this->pdo->prepare('INSERT INTO matieres (libelle, coefficient, niveau, sur_combien, ecole_id) VALUES (?,?,?,?,?)');
            return $stmt->execute([$libelle, 1, $niveau, $sur, $this->ecoleId]);
        }

        $stmt = $this->pdo->prepare('INSERT INTO matieres (libelle, coefficient, niveau, sur_combien) VALUES (?,?,?,?)');
        return $stmt->execute([$libelle, 1, $niveau, $sur]);
    }

    /**
     * Update subject details.
     */
    public function updateSubject($id, $data) {
        $libelle = trim($data['libelle']);
        $niveau = $data['niveau'];
        $sur = $data['sur_combien'] ?? 10;

        $params_check = [$libelle, $niveau, $id];
        $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ? AND id != ?';
        $sql_check .= $this->scopeSql($params_check);
        $stmt_check = $this->pdo->prepare($sql_check);
        $stmt_check->execute($params_check);
        if ($stmt_check->fetch()) {
            throw new Exception("Une autre matière porte déjà ce nom pour ce niveau.");
        }

        $params_up = [$libelle, $niveau, $sur, $id];
        $sql_up = 'UPDATE matieres SET libelle=?, coefficient=1, niveau=?, sur_combien=? WHERE id=?';
        $sql_up .= $this->scopeSql($params_up);
        $stmt = $this->pdo->prepare($sql_up);
        return $stmt->execute($params_up);
    }

    /**
     * Delete a subject if not used in grades.
     */
    public function deleteSubject($id) {
        $stmt_check = $this->pdo->prepare('SELECT COUNT(*) FROM notes WHERE matiere_id = ?');
        $stmt_check->execute([$id]);
        if ($stmt_check->fetchColumn() > 0) {
            throw new Exception("Matière utilisée dans des notes.");
        }

        $params_del = [$id];
        $sql_del = 'DELETE FROM matieres WHERE id = ?';
        $sql_del .= $this->scopeSql($params_del);
        $stmt = $this->pdo->prepare($sql_del);
        return $stmt->execute($params_del);
    }

    /**
     * Apply a subject template to a level.
     */
    public function applyTemplate($niveau, $matieres) {
        try {
            $this->pdo->beginTransaction();
            foreach ($matieres as $m) {
                $libelle = trim($m['libelle']);
                $sur = $m['sur_combien'] ?? 20;

                $params_check = [$libelle, $niveau];
                $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ?';
                $sql_check .= $this->scopeSql($params_check);
                $stmt_check = $this->pdo->prepare($sql_check);
                $stmt_check->execute($params_check);
                if (!$stmt_check->fetch()) {
                    if ($this->hasEcoleColumn() && $this->ecoleId) {
                        $this->pdo->prepare('INSERT INTO matieres (libelle, coefficient, niveau, sur_combien, ecole_id) VALUES (?,?,?,?,?)')
                            ->execute([$libelle, 1, $niveau, $sur, $this->ecoleId]);
                    } else {
                        $this->pdo->prepare('INSERT INTO matieres (libelle, coefficient, niveau, sur_combien) VALUES (?,?,?,?)')
                            ->execute([$libelle, 1, $niveau, $sur]);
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

    /**
     * Save a subject model for a level.
     */
    public function saveModel($niveau, $modelDataJson) {
        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare('DELETE FROM matieres_modeles WHERE niveau = ?')->execute([$niveau]);
            $stmt = $this->pdo->prepare('INSERT INTO matieres_modeles (niveau, modeles_data, actif, date_creation, date_modification) VALUES (?, ?, 1, NOW(), NOW())');
            $stmt->execute([$niveau, $modelDataJson]);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}

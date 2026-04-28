<?php

class ClassService {
    private $pdo;
    private $ecoleId;
    private $columnCache = [];

    public function __construct($pdo, $ecoleId = null) {
        $this->pdo = $pdo;
        $this->ecoleId = $ecoleId ? (int)$ecoleId : null;
    }

    private function hasColumn($table, $column) {
        $key = $table . '.' . $column;
        if (isset($this->columnCache[$key])) {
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

    private function assertYearScope($annee_id) {
        $sql = 'SELECT id FROM annees_scolaires WHERE id = ?';
        $params = [(int)$annee_id];
        if ($this->hasColumn('annees_scolaires', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetchColumn()) {
            throw new Exception('Annee scolaire invalide pour cette ecole.');
        }
    }

    private function normalizeTeacherId($enseignant_id) {
        if (empty($enseignant_id)) {
            return null;
        }
        $sql = 'SELECT id FROM enseignants WHERE id = ?';
        $params = [(int)$enseignant_id];
        if ($this->hasColumn('enseignants', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetchColumn()) {
            throw new Exception('Enseignant invalide pour cette ecole.');
        }
        return (int)$enseignant_id;
    }

    /**
     * Add a single class with optional section generation.
     */
    public function addClass($data) {
        $niveau = $data['niveau'];
        $section = isset($data['section']) ? trim($data['section']) : '';
        $annee_id = $data['annee_scolaires_id'];
        $this->assertYearScope($annee_id);
        $enseignant_id = $this->normalizeTeacherId($data['enseignant_id'] ?? null);
        $effectif_max = !empty($data['effectif_max']) ? (int)$data['effectif_max'] : 50;

        if (empty($section) && isset($data['auto_section'])) {
            $section = $this->generateNextSection($niveau, $annee_id);
        }

        if ($this->hasColumn('classes', 'ecole_id')) {
            $stmt = $this->pdo->prepare('INSERT INTO classes (niveau, section, annee_scolaires_id, enseignant_id, effectif_max, ecole_id) VALUES (?, ?, ?, ?, ?, ?)');
            return $stmt->execute([$niveau, $section, $annee_id, $enseignant_id, $effectif_max, $this->ecoleId]);
        }

        $stmt = $this->pdo->prepare('INSERT INTO classes (niveau, section, annee_scolaires_id, enseignant_id, effectif_max) VALUES (?, ?, ?, ?, ?)');
        return $stmt->execute([$niveau, $section, $annee_id, $enseignant_id, $effectif_max]);
    }

    /**
     * Update class details.
     */
    public function updateClass($id, $data) {
        $section = isset($data['section']) ? trim($data['section']) : '';
        $enseignant_id = $this->normalizeTeacherId($data['enseignant_id'] ?? null);
        $effectif_max = !empty($data['effectif_max']) ? (int)$data['effectif_max'] : 50;

        $sql = 'UPDATE classes SET section = ?, enseignant_id = ?, effectif_max = ? WHERE id = ?';
        $params = [$section, $enseignant_id, $effectif_max, $id];
        if ($this->hasColumn('classes', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete a class.
     */
    public function deleteClass($id) {
        $sql = 'DELETE FROM classes WHERE id = ?';
        $params = [$id];
        if ($this->hasColumn('classes', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Generate next available section letter for a level.
     */
    public function generateNextSection($niveau, $annee_id) {
        $this->assertYearScope($annee_id);
        $sql = 'SELECT section FROM classes WHERE niveau = ? AND annee_scolaires_id = ?';
        $params = [$niveau, $annee_id];
        if ($this->hasColumn('classes', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }
        $sql .= ' ORDER BY section';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $existing_sections = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($existing_sections) || (count($existing_sections) === 1 && $existing_sections[0] === '')) {
            return 'A';
        }

        $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        for ($i = 0; $i < strlen($letters); $i++) {
            $letter = $letters[$i];
            if (!in_array($letter, $existing_sections)) {
                return $letter;
            }
        }

        $number = 1;
        while (in_array((string)$number, $existing_sections)) {
            $number++;
        }
        return (string)$number;
    }

    /**
     * Bulk create classes based on levels and section counts.
     */
    public function bulkCreate($niveaux, $annee_id, $sections_count = 1, $effectif_max = 50) {
        try {
            $this->assertYearScope($annee_id);
            $this->pdo->beginTransaction();
            foreach ($niveaux as $niveau) {
                if ($sections_count <= 1) {
                    if ($this->hasColumn('classes', 'ecole_id')) {
                        $this->pdo->prepare('INSERT IGNORE INTO classes (niveau, section, annee_scolaires_id, effectif_max, ecole_id) VALUES (?, ?, ?, ?, ?)')
                            ->execute([$niveau, '', $annee_id, $effectif_max, $this->ecoleId]);
                    } else {
                        $this->pdo->prepare('INSERT IGNORE INTO classes (niveau, section, annee_scolaires_id, effectif_max) VALUES (?, ?, ?, ?)')
                            ->execute([$niveau, '', $annee_id, $effectif_max]);
                    }
                } else {
                    $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                    for ($i = 0; $i < min($sections_count, 26); $i++) {
                        $section = $letters[$i];
                        if ($this->hasColumn('classes', 'ecole_id')) {
                            $this->pdo->prepare('INSERT IGNORE INTO classes (niveau, section, annee_scolaires_id, effectif_max, ecole_id) VALUES (?, ?, ?, ?, ?)')
                                ->execute([$niveau, $section, $annee_id, $effectif_max, $this->ecoleId]);
                        } else {
                            $this->pdo->prepare('INSERT IGNORE INTO classes (niveau, section, annee_scolaires_id, effectif_max) VALUES (?, ?, ?, ?)')
                                ->execute([$niveau, $section, $annee_id, $effectif_max]);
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

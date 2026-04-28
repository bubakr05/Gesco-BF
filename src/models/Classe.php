<?php

/**
 * Model: Classe (Class)
 * Represents an academic class in the database
 */
class Classe {
    private $pdo;
    
    public $id;
    public $niveau;
    public $section;
    public $annee_scolaires_id;
    public $enseignant_id;
    public $effectif_max;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Find class by ID
     */
    public static function find($pdo, $id) {
        $stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$data) return null;
        
        $classe = new self($pdo);
        $classe->hydrate($data);
        return $classe;
    }

    /**
     * Find all classes with optional filters
     */
    public static function findAll($pdo, $filters = []) {
        $sql = 'SELECT * FROM classes WHERE 1=1';
        $params = [];

        if (!empty($filters['annee_id'])) {
            $sql .= ' AND annee_scolaires_id = ?';
            $params[] = $filters['annee_id'];
        }

        if (!empty($filters['niveau'])) {
            $sql .= ' AND niveau = ?';
            $params[] = $filters['niveau'];
        }

        if (!empty($filters['enseignant_id'])) {
            $sql .= ' AND enseignant_id = ?';
            $params[] = $filters['enseignant_id'];
        }

        $sql .= ' ORDER BY niveau, section';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $classes = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $classe = new self($pdo);
            $classe->hydrate($data);
            $classes[] = $classe;
        }
        
        return $classes;
    }

    /**
     * Save class to database
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        } else {
            return $this->insert();
        }
    }

    /**
     * Delete class
     */
    public function delete() {
        if (!$this->id) return false;
        
        $stmt = $this->pdo->prepare('DELETE FROM classes WHERE id = ?');
        return $stmt->execute([$this->id]);
    }

    /**
     * Get class name (niveau + section)
     */
    public function getName() {
        return $this->section ? "{$this->niveau} - {$this->section}" : $this->niveau;
    }

    /**
     * Get students in this class
     */
    public function getStudents($annee_id = null) {
        if (!$annee_id) {
            $annee_id = $this->annee_scolaires_id;
        }

        $stmt = $this->pdo->prepare('
            SELECT e.* FROM eleves e
            JOIN inscriptions i ON e.id = i.eleve_id
            WHERE i.classe_id = ? AND i.annee_id = ?
            ORDER BY e.nom, e.prenoms
        ');
        $stmt->execute([$this->id, $annee_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get teacher assigned to this class
     */
    public function getTeacher() {
        if (!$this->enseignant_id) return null;
        
        $stmt = $this->pdo->prepare('SELECT * FROM enseignants WHERE id = ?');
        $stmt->execute([$this->enseignant_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Hydrate model from array
     */
    private function hydrate($data) {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    /**
     * Insert new class
     */
    private function insert() {
        $stmt = $this->pdo->prepare('
            INSERT INTO classes (niveau, section, annee_scolaires_id, enseignant_id, effectif_max)
            VALUES (?, ?, ?, ?, ?)
        ');
        
        $result = $stmt->execute([
            $this->niveau,
            $this->section,
            $this->annee_scolaires_id,
            $this->enseignant_id,
            $this->effectif_max
        ]);
        
        if ($result) {
            $this->id = $this->pdo->lastInsertId();
        }
        
        return $result;
    }

    /**
     * Update existing class
     */
    private function update() {
        $stmt = $this->pdo->prepare('
            UPDATE classes 
            SET niveau=?, section=?, annee_scolaires_id=?, enseignant_id=?, effectif_max=?
            WHERE id=?
        ');
        
        return $stmt->execute([
            $this->niveau,
            $this->section,
            $this->annee_scolaires_id,
            $this->enseignant_id,
            $this->effectif_max,
            $this->id
        ]);
    }
}

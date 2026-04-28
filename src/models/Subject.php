<?php

/**
 * Model: Subject (Matiere)
 * Represents an academic subject in the database
 */
class Subject {
    private $pdo;
    
    public $id;
    public $libelle;
    public $coefficient;
    public $niveau;
    public $sur_combien;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Find subject by ID
     */
    public static function find($pdo, $id) {
        $stmt = $pdo->prepare('SELECT * FROM matieres WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$data) return null;
        
        $subject = new self($pdo);
        $subject->hydrate($data);
        return $subject;
    }

    /**
     * Find all subjects for a level
     */
    public static function findByLevel($pdo, $niveau) {
        $stmt = $pdo->prepare('SELECT * FROM matieres WHERE niveau = ? ORDER BY libelle');
        $stmt->execute([$niveau]);
        
        $subjects = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $subject = new self($pdo);
            $subject->hydrate($data);
            $subjects[] = $subject;
        }
        
        return $subjects;
    }

    /**
     * Check if subject is used in grades
     */
    public function isUsed() {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM notes WHERE matiere_id = ?');
        $stmt->execute([$this->id]);
        return $stmt->fetchColumn() > 0;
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
}

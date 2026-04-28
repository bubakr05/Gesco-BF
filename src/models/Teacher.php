<?php

/**
 * Model: Teacher (Enseignant)
 * Represents a teacher entity in the database
 */
class Teacher {
    private $pdo;
    
    public $id;
    public $matricule;
    public $nom;
    public $prenoms;
    public $telephone;
    public $email;
    public $diplome;
    public $statut;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Find teacher by ID
     */
    public static function find($pdo, $id) {
        $stmt = $pdo->prepare('SELECT * FROM enseignants WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$data) return null;
        
        $teacher = new self($pdo);
        $teacher->hydrate($data);
        return $teacher;
    }

    /**
     * Find all teachers
     */
    public static function findAll($pdo, $filters = []) {
        $sql = 'SELECT * FROM enseignants WHERE 1=1';
        $params = [];

        if (!empty($filters['statut'])) {
            $sql .= ' AND statut = ?';
            $params[] = $filters['statut'];
        }

        $sql .= ' ORDER BY nom, prenoms';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $teachers = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $teacher = new self($pdo);
            $teacher->hydrate($data);
            $teachers[] = $teacher;
        }
        
        return $teachers;
    }

    /**
     * Get teacher's user account
     */
    public function getUser() {
        $stmt = $this->pdo->prepare('SELECT * FROM utilisateurs WHERE enseignant_id = ?');
        $stmt->execute([$this->id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get classes taught by this teacher
     */
    public function getClasses($annee_id = null) {
        $sql = 'SELECT * FROM classes WHERE enseignant_id = ?';
        $params = [$this->id];

        if ($annee_id) {
            $sql .= ' AND annee_scolaires_id = ?';
            $params[] = $annee_id;
        }

        $sql .= ' ORDER BY niveau, section';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get full name
     */
    public function getFullName() {
        return "{$this->prenoms} {$this->nom}";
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

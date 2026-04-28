<?php

/**
 * Model: Student
 * Represents a student entity in the database
 */
class Student {
    private $pdo;
    
    public $id;
    public $matricule;
    public $nom;
    public $prenoms;
    public $date_naissance;
    public $lieu_naissance;
    public $sexe;
    public $adresse;
    public $nom_tuteur;
    public $contact_tuteur;
    public $photo_path;
    public $statut;
    public $classe_id;
    public $statut_fin_annee;
    public $classe_suivante;
    public $annee_scolaire_statut;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Find student by ID
     */
    public static function find($pdo, $id) {
        $stmt = $pdo->prepare('SELECT * FROM eleves WHERE id = ?');
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$data) return null;
        
        $student = new self($pdo);
        $student->hydrate($data);
        return $student;
    }

    /**
     * Find all students with optional filters
     */
    public static function findAll($pdo, $filters = []) {
        $sql = 'SELECT * FROM eleves WHERE 1=1';
        $params = [];

        if (!empty($filters['classe_id'])) {
            $sql .= ' AND classe_id = ?';
            $params[] = $filters['classe_id'];
        }

        if (!empty($filters['statut'])) {
            $sql .= ' AND statut = ?';
            $params[] = $filters['statut'];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $students = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $student = new self($pdo);
            $student->hydrate($data);
            $students[] = $student;
        }
        
        return $students;
    }

    /**
     * Save student to database
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        } else {
            return $this->insert();
        }
    }

    /**
     * Delete student
     */
    public function delete() {
        if (!$this->id) return false;
        
        $stmt = $this->pdo->prepare('DELETE FROM eleves WHERE id = ?');
        return $stmt->execute([$this->id]);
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
     * Insert new student
     */
    private function insert() {
        $stmt = $this->pdo->prepare('
            INSERT INTO eleves (matricule, nom, prenoms, date_naissance, lieu_naissance, sexe, adresse, nom_tuteur, contact_tuteur, photo_path, statut, classe_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $result = $stmt->execute([
            $this->matricule,
            $this->nom,
            $this->prenoms,
            $this->date_naissance,
            $this->lieu_naissance,
            $this->sexe,
            $this->adresse,
            $this->nom_tuteur,
            $this->contact_tuteur,
            $this->photo_path,
            $this->statut,
            $this->classe_id
        ]);
        
        if ($result) {
            $this->id = $this->pdo->lastInsertId();
        }
        
        return $result;
    }

    /**
     * Update existing student
     */
    private function update() {
        $stmt = $this->pdo->prepare('
            UPDATE eleves 
            SET matricule=?, nom=?, prenoms=?, date_naissance=?, lieu_naissance=?, sexe=?, adresse=?, nom_tuteur=?, contact_tuteur=?, photo_path=?, statut=?, classe_id=?, statut_fin_annee=?, classe_suivante=?, annee_scolaire_statut=?
            WHERE id=?
        ');
        
        return $stmt->execute([
            $this->matricule,
            $this->nom,
            $this->prenoms,
            $this->date_naissance,
            $this->lieu_naissance,
            $this->sexe,
            $this->adresse,
            $this->nom_tuteur,
            $this->contact_tuteur,
            $this->photo_path,
            $this->statut,
            $this->classe_id,
            $this->statut_fin_annee,
            $this->classe_suivante,
            $this->annee_scolaire_statut,
            $this->id
        ]);
    }

    /**
     * Get student's current class
     */
    public function getClass() {
        if (!$this->classe_id) return null;
        return Classe::find($this->pdo, $this->classe_id);
    }

    /**
     * Get student's inscriptions
     */
    public function getInscriptions() {
        $stmt = $this->pdo->prepare('SELECT * FROM inscriptions WHERE eleve_id = ?');
        $stmt->execute([$this->id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get student's grades
     */
    public function getGrades($annee_id = null, $trimestre = null) {
        $sql = 'SELECT * FROM notes WHERE eleve_id = ?';
        $params = [$this->id];

        if ($annee_id) {
            $sql .= ' AND annee_scolaires_id = ?';
            $params[] = $annee_id;
        }

        if ($trimestre) {
            $sql .= ' AND trimestre = ?';
            $params[] = $trimestre;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

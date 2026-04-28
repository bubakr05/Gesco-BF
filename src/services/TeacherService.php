<?php

class TeacherService {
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

    /**
     * Add a single teacher with optional account creation.
     */
    public function addTeacher($data) {
        $matricule = !empty($data['matricule']) ? $data['matricule'] : $this->generateMatricule($data['nom'], $data['prenoms']);
        $email = !empty($data['email']) ? $data['email'] : null;
        $telephone = !empty($data['telephone']) ? trim($data['telephone']) : null;

        // Preventive check for unique phone number
        if ($telephone) {
            $stmt = $this->pdo->prepare("SELECT id FROM enseignants WHERE telephone = ? LIMIT 1");
            $stmt->execute([$telephone]);
            if ($stmt->fetch()) {
                throw new Exception("Le numéro de téléphone '$telephone' est déjà attribué à un autre enseignant.");
            }
        }

        try {
            $this->pdo->beginTransaction();

            if ($this->hasColumn('enseignants', 'ecole_id')) {
                $stmt = $this->pdo->prepare('INSERT INTO enseignants (matricule, nom, prenoms, telephone, email, diplome, statut, ecole_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $matricule,
                    $data['nom'],
                    $data['prenoms'],
                    $telephone,
                    $email,
                    $data['diplome'] ?? null,
                    $data['statut'] ?? 'Titulaire',
                    $this->ecoleId
                ]);
            } else {
                $stmt = $this->pdo->prepare('INSERT INTO enseignants (matricule, nom, prenoms, telephone, email, diplome, statut) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $matricule,
                    $data['nom'],
                    $data['prenoms'],
                    $telephone,
                    $email,
                    $data['diplome'] ?? null,
                    $data['statut'] ?? 'Titulaire'
                ]);
            }

            $enseignant_id = $this->pdo->lastInsertId();

            if (!empty($data['username']) && !empty($data['password'])) {
                $this->createAccount($enseignant_id, $data['username'], $data['password']);
            }

            $this->pdo->commit();
            return $enseignant_id;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update teacher details and associated account.
     */
    public function updateTeacher($id, $data) {
        $matricule = !empty($data['matricule']) ? $data['matricule'] : null;
        $email = !empty($data['email']) ? $data['email'] : null;
        $telephone = !empty($data['telephone']) ? trim($data['telephone']) : null;

        // Preventive check for unique phone number
        if ($telephone) {
            $stmt = $this->pdo->prepare("SELECT id FROM enseignants WHERE telephone = ? AND id != ? LIMIT 1");
            $stmt->execute([$telephone, $id]);
            if ($stmt->fetch()) {
                throw new Exception("Le numéro de téléphone '$telephone' est déjà attribué à un autre enseignant.");
            }
        }

        try {
            $this->pdo->beginTransaction();

            $sql = 'UPDATE enseignants SET matricule=?, nom=?, prenoms=?, telephone=?, email=?, diplome=?, statut=? WHERE id=?';
            $params = [
                $matricule,
                $data['nom'],
                $data['prenoms'],
                $telephone,
                $email,
                $data['diplome'] ?? null,
                $data['statut'] ?? 'Titulaire',
                $id
            ];
            if ($this->hasColumn('enseignants', 'ecole_id')) {
                $sql .= ' AND ecole_id = ?';
                $params[] = $this->ecoleId;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            // Account management
            if (!empty($data['username'])) {
                $user = $this->getUserByTeacherId($id);
                if ($user) {
                    $this->updateAccount($user['id'], $data['username'], $data['password'] ?? null);
                } else if (!empty($data['password'])) {
                    $this->createAccount($id, $data['username'], $data['password']);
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
     * Delete a teacher and their associated account.
     */
    public function deleteTeacher($id) {
        try {
            $this->pdo->beginTransaction();
            $sqlUser = 'DELETE FROM utilisateurs WHERE enseignant_id = ?';
            $paramsUser = [$id];
            if ($this->hasColumn('utilisateurs', 'ecole_id')) {
                $sqlUser .= ' AND ecole_id = ?';
                $paramsUser[] = $this->ecoleId;
            }
            $this->pdo->prepare($sqlUser)->execute($paramsUser);

            $sqlEns = 'DELETE FROM enseignants WHERE id = ?';
            $paramsEns = [$id];
            if ($this->hasColumn('enseignants', 'ecole_id')) {
                $sqlEns .= ' AND ecole_id = ?';
                $paramsEns[] = $this->ecoleId;
            }
            $this->pdo->prepare($sqlEns)->execute($paramsEns);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // Helper methods
    public function generateMatricule($nom, $prenoms) {
        $initiales = '';
        foreach (explode(' ', $prenoms) as $prenom) {
            $initiales .= strtoupper(substr($prenom, 0, 1));
        }
        return 'ENS' . $initiales . strtoupper(substr($nom, 0, 3)) . str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
    }

    private function createAccount($teacher_id, $username, $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if ($this->hasColumn('utilisateurs', 'ecole_id')) {
            $stmt = $this->pdo->prepare('INSERT INTO utilisateurs (username, password_hash, role, enseignant_id, ecole_id) VALUES (?, ?, ?, ?, ?)');
            return $stmt->execute([$username, $hash, 'Enseignant', $teacher_id, $this->ecoleId]);
        }

        $stmt = $this->pdo->prepare('INSERT INTO utilisateurs (username, password_hash, role, enseignant_id) VALUES (?, ?, ?, ?)');
        return $stmt->execute([$username, $hash, 'Enseignant', $teacher_id]);
    }

    private function updateAccount($user_id, $username, $password = null) {
        if ($password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare('UPDATE utilisateurs SET username = ?, password_hash = ? WHERE id = ?');
            return $stmt->execute([$username, $hash, $user_id]);
        } else {
            $stmt = $this->pdo->prepare('UPDATE utilisateurs SET username = ? WHERE id = ?');
            return $stmt->execute([$username, $user_id]);
        }
    }

    private function getUserByTeacherId($teacher_id) {
        $sql = 'SELECT id FROM utilisateurs WHERE enseignant_id = ?';
        $params = [$teacher_id];
        if ($this->hasColumn('utilisateurs', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
}

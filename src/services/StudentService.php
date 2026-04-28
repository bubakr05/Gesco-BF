<?php

class StudentService {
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
     * Determines the school year to use based on active status, session, or history
     */
    public function determineActiveAnnee($selected_annee_id = null) {
        try {
            $sql = "SELECT * FROM annees_scolaires WHERE active = 1";
            $params = [];
            if ($this->hasColumn('annees_scolaires', 'ecole_id')) {
                $sql .= " AND ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            $sql .= " LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $annee = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($annee) return $annee;

            if ($selected_annee_id) {
                $sql = "SELECT * FROM annees_scolaires WHERE id = ?";
                $params = [$selected_annee_id];
                if ($this->hasColumn('annees_scolaires', 'ecole_id')) {
                    $sql .= " AND ecole_id = ?";
                    $params[] = $this->ecoleId;
                }
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                $annee = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($annee) return $annee;
            }

            $sql = "SELECT * FROM annees_scolaires";
            $params = [];
            if ($this->hasColumn('annees_scolaires', 'ecole_id')) {
                $sql .= " WHERE ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            $sql .= " ORDER BY date_debut DESC LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error in determineActiveAnnee: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Retrieves classes available for the given year and role
     */
    public function getClasses($annee_id, $role = null, $enseignant_id = null) {
        if (!$annee_id) return [];

        $sql = "SELECT id, niveau, section FROM classes WHERE annee_scolaires_id = ?";
        $params = [$annee_id];

        if ($this->hasColumn('classes', 'ecole_id')) {
            $sql .= " AND ecole_id = ?";
            $params[] = $this->ecoleId;
        }

        if ($role === 'Enseignant' && $enseignant_id) {
            $sql .= " AND enseignant_id = ?";
            $params[] = $enseignant_id;
        }
        $sql .= " ORDER BY niveau, section";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error in getClasses: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieves students with filtering
     */
    public function getStudents($annee_id, $filters = []) {
        if (!$annee_id) return [];

        $query = "SELECT e.*, i.classe_id, c.niveau, c.section
                  FROM eleves e
                  JOIN inscriptions i ON e.id = i.eleve_id
                  JOIN classes c ON i.classe_id = c.id
                  WHERE i.annee_id = ?";
        $params = [$annee_id];

        if ($this->hasColumn('inscriptions', 'ecole_id')) {
            $query .= " AND i.ecole_id = ?";
            $params[] = $this->ecoleId;
        }
        if ($this->hasColumn('eleves', 'ecole_id')) {
            $query .= " AND e.ecole_id = ?";
            $params[] = $this->ecoleId;
        }
        if ($this->hasColumn('classes', 'ecole_id')) {
            $query .= " AND c.ecole_id = ?";
            $params[] = $this->ecoleId;
        }

        if (isset($filters['role']) && $filters['role'] === 'Enseignant' && !empty($filters['enseignant_id'])) {
            $query .= " AND c.enseignant_id = ?";
            $params[] = $filters['enseignant_id'];
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query .= " AND (e.nom LIKE ? OR e.prenoms LIKE ? OR e.matricule LIKE ?)";
            $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
        }

        if (!empty($filters['classe_id'])) {
            $query .= " AND i.classe_id = ?";
            $params[] = $filters['classe_id'];
        }

        if (!empty($filters['statut_filter'])) {
            $query .= " AND e.statut = ?";
            $params[] = $filters['statut_filter'];
        }

        $query .= " ORDER BY c.niveau, c.section, e.nom, e.prenoms";

        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error in getStudents: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Calculates statistics for the given student list
     */
    public function calculateStats($eleves, $classes_count) {
        $stats = [
            'total' => count($eleves),
            'garcons' => 0,
            'filles' => 0,
            'actifs' => 0,
            'redoublants' => 0,
            'classes' => $classes_count
        ];

        foreach ($eleves as $eleve) {
            if (($eleve['sexe'] ?? '') == 'M') $stats['garcons']++;
            elseif (($eleve['sexe'] ?? '') == 'F') $stats['filles']++;

            $statut = trim($eleve['statut'] ?? '');
            if ($statut === '' || $statut === 'Actif') $stats['actifs']++;
            if ($statut === 'Redoublant') $stats['redoublants']++;
        }

        return $stats;
    }

    /**
     * Calculates statistics per class
     */
    public function calculateClassStats($classes, $eleves) {
        $stats_classes = [];
        foreach ($classes as $classe) {
            $stats_classes[$classe['id']] = [
                'nom' => $classe['niveau'] . ($classe['section'] ? ' - ' . $classe['section'] : ''),
                'total' => 0,
                'garcons' => 0,
                'filles' => 0
            ];
        }

        foreach ($eleves as $eleve) {
            $cid = $eleve['classe_id'];
            if (isset($stats_classes[$cid])) {
                $stats_classes[$cid]['total']++;
                if (($eleve['sexe'] ?? '') == 'M') $stats_classes[$cid]['garcons']++;
                elseif (($eleve['sexe'] ?? '') == 'F') $stats_classes[$cid]['filles']++;
            }
        }

        return $stats_classes;
    }

    /**
     * Retrieves global statistics (Effectif and Average) for modern dashboard cards
     */
    public function getGlobalStats($annee_id, $role = null, $enseignant_id = null) {
        if (!$annee_id) return ['effectif' => 0, 'moyenne' => 0];

        try {
            $sql_eff = "SELECT COUNT(*) FROM eleves e
                        INNER JOIN inscriptions i ON e.id = i.eleve_id
                        INNER JOIN classes c ON i.classe_id = c.id
                        WHERE i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')";
            $params_eff = [$annee_id];

            if ($this->hasColumn('inscriptions', 'ecole_id')) {
                $sql_eff .= " AND i.ecole_id = ?";
                $params_eff[] = $this->ecoleId;
            }
            if ($this->hasColumn('eleves', 'ecole_id')) {
                $sql_eff .= " AND e.ecole_id = ?";
                $params_eff[] = $this->ecoleId;
            }
            if ($this->hasColumn('classes', 'ecole_id')) {
                $sql_eff .= " AND c.ecole_id = ?";
                $params_eff[] = $this->ecoleId;
            }

            if ($role === 'Enseignant' && $enseignant_id) {
                $sql_eff .= " AND c.enseignant_id = ?";
                $params_eff[] = $enseignant_id;
            }

            $stmt_eff = $this->pdo->prepare($sql_eff);
            $stmt_eff->execute($params_eff);
            $effectif = $stmt_eff->fetchColumn();

            $sql_gen = "SELECT sexe, COUNT(*) as nb FROM eleves e
                        INNER JOIN inscriptions i ON e.id = i.eleve_id
                        INNER JOIN classes c ON i.classe_id = c.id
                        WHERE i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')";
            $params_gen = [$annee_id];
            if ($this->hasColumn('inscriptions', 'ecole_id')) {
                $sql_gen .= " AND i.ecole_id = ?";
                $params_gen[] = $this->ecoleId;
            }
            if ($this->hasColumn('eleves', 'ecole_id')) {
                $sql_gen .= " AND e.ecole_id = ?";
                $params_gen[] = $this->ecoleId;
            }
            if ($this->hasColumn('classes', 'ecole_id')) {
                $sql_gen .= " AND c.ecole_id = ?";
                $params_gen[] = $this->ecoleId;
            }
            if ($role === 'Enseignant' && $enseignant_id) {
                $sql_gen .= " AND c.enseignant_id = ?";
                $params_gen[] = $enseignant_id;
            }
            $sql_gen .= " GROUP BY sexe";

            $stmt_gen = $this->pdo->prepare($sql_gen);
            $stmt_gen->execute($params_gen);
            $genders = $stmt_gen->fetchAll(PDO::FETCH_ASSOC);
            $garcons = 0;
            $filles = 0;
            foreach ($genders as $g) {
                if ($g['sexe'] === 'M') $garcons = (int)$g['nb'];
                if ($g['sexe'] === 'F') $filles = (int)$g['nb'];
            }

            $sql_t = "SELECT COUNT(DISTINCT trimestre) FROM notes WHERE annee_scolaires_id = ? AND type_evaluation = 'Composition'";
            $params_t = [$annee_id];
            if ($this->hasColumn('notes', 'ecole_id')) {
                $sql_t .= " AND ecole_id = ?";
                $params_t[] = $this->ecoleId;
            }
            $stmt_t = $this->pdo->prepare($sql_t);
            $stmt_t->execute($params_t);
            $nb_trim = $stmt_t->fetchColumn() ?: 1;

            $sql_annual = "SELECT annual_moy.eleve_id, annual_moy.moyenne
                           FROM (
                               SELECT e_sub.id as eleve_id,
                                   (SUM( (COALESCE(trim_stats.total_notes, 0) / NULLIF(max_scores.total_sur, 0)) * 10 ) / ?) as moyenne
                               FROM eleves e_sub
                               JOIN inscriptions i_sub ON e_sub.id = i_sub.eleve_id
                               JOIN classes c_sub ON i_sub.classe_id = c_sub.id
                               JOIN (
                                   SELECT niveau, SUM(sur_combien) as total_sur
                                   FROM matieres";
            $params_annual = [$nb_trim];
            if ($this->hasColumn('matieres', 'ecole_id')) {
                $sql_annual .= " WHERE ecole_id = ?";
                $params_annual[] = $this->ecoleId;
            }
            $sql_annual .= " GROUP BY niveau
                               ) max_scores ON c_sub.niveau = max_scores.niveau
                               INNER JOIN (
                                   SELECT eleve_id, trimestre, SUM(note) as total_notes
                                   FROM notes
                                   WHERE annee_scolaires_id = ? AND type_evaluation = 'Composition'";
            $params_annual[] = $annee_id;
            if ($this->hasColumn('notes', 'ecole_id')) {
                $sql_annual .= " AND ecole_id = ?";
                $params_annual[] = $this->ecoleId;
            }
            $sql_annual .= " GROUP BY eleve_id, trimestre
                               ) trim_stats ON e_sub.id = trim_stats.eleve_id
                               WHERE i_sub.annee_id = ?
                               AND e_sub.statut IN ('Actif', 'Redoublant', 'Diplômé')";
            $params_annual[] = $annee_id;
            if ($this->hasColumn('inscriptions', 'ecole_id')) {
                $sql_annual .= " AND i_sub.ecole_id = ?";
                $params_annual[] = $this->ecoleId;
            }
            if ($this->hasColumn('eleves', 'ecole_id')) {
                $sql_annual .= " AND e_sub.ecole_id = ?";
                $params_annual[] = $this->ecoleId;
            }
            if ($this->hasColumn('classes', 'ecole_id')) {
                $sql_annual .= " AND c_sub.ecole_id = ?";
                $params_annual[] = $this->ecoleId;
            }
            if ($role === 'Enseignant' && $enseignant_id) {
                $sql_annual .= " AND c_sub.enseignant_id = ?";
                $params_annual[] = $enseignant_id;
            }
            $sql_annual .= " GROUP BY e_sub.id) as annual_moy";

            $stmt_annual = $this->pdo->prepare($sql_annual);
            $stmt_annual->execute($params_annual);
            $student_averages = $stmt_annual->fetchAll(PDO::FETCH_ASSOC);

            $admis = 0;
            $echoues = 0;
            $somme_moy = 0;
            foreach ($student_averages as $sa) {
                $val = (float)$sa['moyenne'];
                if ($val >= 5.0) $admis++;
                else $echoues++;
                $somme_moy += $val;
            }

            $nb_evalues = count($student_averages);

            return [
                'effectif' => (int)$effectif,
                'garcons' => $garcons,
                'filles' => $filles,
                'evalues' => $nb_evalues,
                'admis' => $admis,
                'echoues' => $echoues,
                'nb_trim' => (int)$nb_trim,
                'moyenne' => $nb_evalues > 0 ? round($somme_moy / $nb_evalues, 2) : 0
            ];
        } catch (Exception $e) {
            error_log("Error in getGlobalStats: " . $e->getMessage());
            return ['effectif' => 0, 'moyenne' => 0, 'nb_trim' => 0];
        }
    }

    /**
     * Retrieves the best student (highest average) for hero card
     */
    public function getBestStudent($annee_id, $role = null, $enseignant_id = null) {
        if (!$annee_id) return null;

        try {
            $sql_t = "SELECT COUNT(DISTINCT trimestre) FROM notes WHERE annee_scolaires_id = ? AND type_evaluation = 'Composition'";
            $params_t = [$annee_id];
            if ($this->hasColumn('notes', 'ecole_id')) {
                $sql_t .= " AND ecole_id = ?";
                $params_t[] = $this->ecoleId;
            }
            $stmt_t = $this->pdo->prepare($sql_t);
            $stmt_t->execute($params_t);
            $nb_trim = $stmt_t->fetchColumn() ?: 1;

            $sql = "SELECT e.id, e.nom, e.prenoms, c.niveau, c.section,
                           ROUND(student_annual.moy_annuelle, 2) as moyenne
                    FROM eleves e
                    JOIN inscriptions i ON e.id = i.eleve_id
                    JOIN classes c ON i.classe_id = c.id
                    JOIN (
                        SELECT e_sub.id as eleve_id, (
                            SUM(
                                (COALESCE(trim_stats.total_notes, 0) / NULLIF(max_scores.total_sur, 0)) * 10
                            ) / ?
                        ) as moy_annuelle
                        FROM eleves e_sub
                        JOIN inscriptions i_sub ON e_sub.id = i_sub.eleve_id
                        JOIN classes c_sub ON i_sub.classe_id = c_sub.id
                        JOIN (
                            SELECT niveau, SUM(sur_combien) as total_sur
                            FROM matieres";
            $params = [$nb_trim];
            if ($this->hasColumn('matieres', 'ecole_id')) {
                $sql .= " WHERE ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            $sql .= " GROUP BY niveau
                        ) max_scores ON c_sub.niveau = max_scores.niveau
                        INNER JOIN (
                            SELECT eleve_id, trimestre, SUM(note) as total_notes
                            FROM notes
                            WHERE type_evaluation = 'Composition' AND annee_scolaires_id = ?
                            AND trimestre IN (1, 2, 3)";
            $params[] = $annee_id;
            if ($this->hasColumn('notes', 'ecole_id')) {
                $sql .= " AND ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            $sql .= " GROUP BY eleve_id, trimestre
                        ) trim_stats ON e_sub.id = trim_stats.eleve_id
                        WHERE i_sub.annee_id = ?";
            $params[] = $annee_id;
            if ($this->hasColumn('inscriptions', 'ecole_id')) {
                $sql .= " AND i_sub.ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            if ($this->hasColumn('eleves', 'ecole_id')) {
                $sql .= " AND e_sub.ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            if ($this->hasColumn('classes', 'ecole_id')) {
                $sql .= " AND c_sub.ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            $sql .= " GROUP BY e_sub.id
                    ) student_annual ON e.id = student_annual.eleve_id
                    WHERE i.annee_id = ? AND e.statut IN ('Actif', 'Redoublant', 'Diplômé')";
            $params[] = $annee_id;

            if ($this->hasColumn('inscriptions', 'ecole_id')) {
                $sql .= " AND i.ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            if ($this->hasColumn('eleves', 'ecole_id')) {
                $sql .= " AND e.ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            if ($this->hasColumn('classes', 'ecole_id')) {
                $sql .= " AND c.ecole_id = ?";
                $params[] = $this->ecoleId;
            }
            if ($role === 'Enseignant' && $enseignant_id) {
                $sql .= " AND c.enseignant_id = ?";
                $params[] = $enseignant_id;
            }

            $sql .= " ORDER BY moyenne DESC LIMIT 1";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error in getBestStudent: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create/Register a new student.
     */
    public function registerStudent($data, $annee_id) {
        $matricule = !empty($data['matricule']) ? $data['matricule'] : $this->generateMatricule($data['nom'], $data['prenoms']);
        $date_naissance = (!empty($data['date_naissance']) && $data['date_naissance'] !== '') ? $data['date_naissance'] : null;
        $contact = !empty($data['contact_tuteur']) ? trim($data['contact_tuteur']) : null;

        // Pre-emptive check for duplicate parent contact (optional policy but requested)
        if ($contact) {
            $stmt = $this->pdo->prepare("SELECT id, nom, prenoms FROM eleves WHERE contact_tuteur = ? LIMIT 1");
            $stmt->execute([$contact]);
            $existing = $stmt->fetch();
            if ($existing) {
                // Warning/Exception depending on strictly unique preference. 
                // For schools, siblings might share a contact. 
                // However, since user asked to apply the "logic" (which was an Exception), I'll throw it or log it.
                // Let's assume they want it unique as per the request "applique cette logique".
                throw new Exception("Le numéro de téléphone du tuteur '$contact' est déjà utilisé par l'élève {$existing['prenoms']} {$existing['nom']}.");
            }
        }

        try {
            $this->pdo->beginTransaction();

            if ($this->hasColumn('eleves', 'ecole_id')) {
                $stmt = $this->pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, lieu_naissance, sexe, adresse, nom_tuteur, contact_tuteur, photo_path, statut, classe_id, ecole_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([
                    $matricule,
                    $data['nom'],
                    $data['prenoms'],
                    $date_naissance,
                    $data['lieu_naissance'] ?? null,
                    $data['sexe'],
                    $data['adresse'] ?? null,
                    $data['nom_tuteur'] ?? null,
                    $data['contact_tuteur'] ?? null,
                    $data['photo_path'] ?? null,
                    $data['statut'] ?? 'Actif',
                    $data['classe_id'],
                    $this->ecoleId
                ]);
            } else {
                $stmt = $this->pdo->prepare('INSERT INTO eleves (matricule, nom, prenoms, date_naissance, lieu_naissance, sexe, adresse, nom_tuteur, contact_tuteur, photo_path, statut, classe_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([
                    $matricule,
                    $data['nom'],
                    $data['prenoms'],
                    $date_naissance,
                    $data['lieu_naissance'] ?? null,
                    $data['sexe'],
                    $data['adresse'] ?? null,
                    $data['nom_tuteur'] ?? null,
                    $data['contact_tuteur'] ?? null,
                    $data['photo_path'] ?? null,
                    $data['statut'] ?? 'Actif',
                    $data['classe_id']
                ]);
            }

            $new_eleve_id = $this->pdo->lastInsertId();

            if ($new_eleve_id && !empty($data['classe_id']) && $annee_id) {
                if ($this->hasColumn('inscriptions', 'ecole_id')) {
                    $stmt_inscr = $this->pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id, ecole_id) VALUES (?, ?, ?, ?)');
                    $stmt_inscr->execute([$new_eleve_id, $data['classe_id'], $annee_id, $this->ecoleId]);
                } else {
                    $stmt_inscr = $this->pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
                    $stmt_inscr->execute([$new_eleve_id, $data['classe_id'], $annee_id]);
                }
            }

            $this->pdo->commit();
            return $new_eleve_id;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update student information.
     */
    public function updateStudent($id, $data, $annee_id) {
        $date_naissance = (!empty($data['date_naissance']) && $data['date_naissance'] !== '') ? $data['date_naissance'] : null;
        $contact = !empty($data['contact_tuteur']) ? trim($data['contact_tuteur']) : null;

        if ($contact) {
            $stmt = $this->pdo->prepare("SELECT id, nom, prenoms FROM eleves WHERE contact_tuteur = ? AND id != ? LIMIT 1");
            $stmt->execute([$contact, $id]);
            $existing = $stmt->fetch();
            if ($existing) {
                throw new Exception("Le numéro de téléphone du tuteur '$contact' est déjà utilisé par l'élève {$existing['prenoms']} {$existing['nom']}.");
            }
        }

        try {
            $this->pdo->beginTransaction();

            $sql = 'UPDATE eleves SET matricule=?, nom=?, prenoms=?, date_naissance=?, lieu_naissance=?, sexe=?, adresse=?, nom_tuteur=?, contact_tuteur=?, photo_path=?, statut=?, classe_id=?, statut_fin_annee=?, classe_suivante=?, annee_scolaire_statut=? WHERE id=?';
            $params = [
                $data['matricule'],
                $data['nom'],
                $data['prenoms'],
                $date_naissance,
                $data['lieu_naissance'] ?? null,
                $data['sexe'],
                $data['adresse'] ?? null,
                $data['nom_tuteur'] ?? null,
                $data['contact_tuteur'] ?? null,
                $data['photo_path'] ?? null,
                $data['statut'] ?? 'Actif',
                $data['classe_id'],
                $data['statut_fin_annee'] ?? null,
                $data['classe_suivante'] ?? null,
                $data['annee_scolaire_statut'] ?? null,
                $id
            ];
            if ($this->hasColumn('eleves', 'ecole_id')) {
                $sql .= ' AND ecole_id=?';
                $params[] = $this->ecoleId;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            if (!empty($data['classe_id']) && $annee_id) {
                $sql_check = 'SELECT id FROM inscriptions WHERE eleve_id = ? AND annee_id = ?';
                $params_check = [$id, $annee_id];
                if ($this->hasColumn('inscriptions', 'ecole_id')) {
                    $sql_check .= ' AND ecole_id = ?';
                    $params_check[] = $this->ecoleId;
                }
                $stmt_check = $this->pdo->prepare($sql_check);
                $stmt_check->execute($params_check);
                if ($stmt_check->fetch()) {
                    $sql_upd = 'UPDATE inscriptions SET classe_id = ? WHERE eleve_id = ? AND annee_id = ?';
                    $params_upd = [$data['classe_id'], $id, $annee_id];
                    if ($this->hasColumn('inscriptions', 'ecole_id')) {
                        $sql_upd .= ' AND ecole_id = ?';
                        $params_upd[] = $this->ecoleId;
                    }
                    $this->pdo->prepare($sql_upd)->execute($params_upd);
                } else {
                    if ($this->hasColumn('inscriptions', 'ecole_id')) {
                        $this->pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id, ecole_id) VALUES (?, ?, ?, ?)')->execute([$id, $data['classe_id'], $annee_id, $this->ecoleId]);
                    } else {
                        $this->pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)')->execute([$id, $data['classe_id'], $annee_id]);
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
     * Delete student.
     */
    public function deleteStudent($id) {
        $sql = 'DELETE FROM eleves WHERE id=?';
        $params = [$id];
        if ($this->hasColumn('eleves', 'ecole_id')) {
            $sql .= ' AND ecole_id=?';
            $params[] = $this->ecoleId;
        }
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function generateMatricule($nom, $prenoms) {
        $initiales = '';
        foreach (explode(' ', $prenoms) as $prenom) {
            $initiales .= strtoupper(substr($prenom, 0, 1));
        }
        $annee = date('Y');
        $numero = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
        return 'ELEVE' . $initiales . $annee . $numero;
    }
}

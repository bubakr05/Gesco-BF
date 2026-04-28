<?php

class FinanceService {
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
     * Create a new finance category for the active school year.
     */
    public function addCategory($libelle, $montant, $type, $stock = null, $is_stockable = 0) {
        $annee_id = $this->getActiveAnneeId();
        if (!$annee_id) throw new Exception("Aucune annee active.");

        if ($this->hasColumn('finance_categories', 'ecole_id')) {
            $stmt = $this->pdo->prepare('INSERT INTO finance_categories (libelle, montant_standard, type, annee_scolaires_id, stock_actuel, is_stockable, ecole_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
            return $stmt->execute([$libelle, $montant, $type, $annee_id, $stock, $is_stockable, $this->ecoleId]);
        }

        $stmt = $this->pdo->prepare('INSERT INTO finance_categories (libelle, montant_standard, type, annee_scolaires_id, stock_actuel, is_stockable) VALUES (?, ?, ?, ?, ?, ?)');
        return $stmt->execute([$libelle, $montant, $type, $annee_id, $stock, $is_stockable]);
    }

    /**
     * Register a payment, exoneration, or donation.
     */
    public function addPayment($data, $author_id) {
        $eleve_id = !empty($data['eleve_id']) ? $data['eleve_id'] : null;
        $cat_id = !empty($data['categorie_id']) ? $data['categorie_id'] : null;
        $is_exoneration = isset($data['is_exoneration']);

        if ($eleve_id && !$cat_id) {
            $ecole_type = $this->getSchoolType();
            if ($ecole_type === 'privee') {
                $cat_id = $this->getOrCreateFraisScolariteCategory($data['montant_standard'] ?? 0);
            } else {
                $cat_id = $this->getOrCreateCotisationCategory($data['montant_standard'] ?? 0);
            }
        }

        $montant = $is_exoneration ? 0 : (!empty($data['montant_paye']) ? $data['montant_paye'] : 0);
        $type_trans = $is_exoneration ? 'Exoneration' : ($data['custom_type'] ?? 'Espece');

        $description = $data['description'] ?? null;
        if ($eleve_id && !$is_exoneration && !empty($data['tranche'])) {
            $tranche = trim((string)$data['tranche']);
            $allowed = ['T1', 'T2', 'T3', 'LIBRE'];
            if (in_array($tranche, $allowed, true) && $this->getSchoolType() === 'privee') {
                $frais_id = $this->getOrCreateFraisScolariteCategory(0);
                if ((int)$cat_id === (int)$frais_id) {
                    $label_map = [
                        'T1' => 'Tranche 1',
                        'T2' => 'Tranche 2',
                        'T3' => 'Tranche 3',
                        'LIBRE' => 'Montant libre'
                    ];
                    $label = $label_map[$tranche] ?? null;
                    if ($label) {
                        if ($description) {
                            if (stripos($description, $label) === false) {
                                $description .= ' | ' . $label;
                            }
                        } else {
                            $description = $label;
                        }
                    }
                }
            }
        }

        try {
            $this->pdo->beginTransaction();

            if ($cat_id) {
                $this->updateStock($cat_id, $type_trans);
            }

            if ($this->hasColumn('finance_paiements', 'ecole_id')) {
                $stmt = $this->pdo->prepare('INSERT INTO finance_paiements (eleve_id, categorie_id, montant_paye, date_paiement, auteur_id, type_transaction, motif_exoneration, donateur, description, ecole_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $eleve_id,
                    $cat_id,
                    $montant,
                    date('Y-m-d'),
                    $author_id,
                    $type_trans,
                    $is_exoneration ? ($data['motif_exo'] ?? null) : null,
                    $data['donateur'] ?? null,
                    $description,
                    $this->ecoleId
                ]);
            } else {
                $stmt = $this->pdo->prepare('INSERT INTO finance_paiements (eleve_id, categorie_id, montant_paye, date_paiement, auteur_id, type_transaction, motif_exoneration, donateur, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $eleve_id,
                    $cat_id,
                    $montant,
                    date('Y-m-d'),
                    $author_id,
                    $type_trans,
                    $is_exoneration ? ($data['motif_exo'] ?? null) : null,
                    $data['donateur'] ?? null,
                    $description
                ]);
            }

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Delete a payment.
     */
    public function deletePayment($id) {
        $sql = 'DELETE FROM finance_paiements WHERE id = ?';
        $params = [$id];
        if ($this->hasColumn('finance_paiements', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Add an expense.
     */
    public function addExpense($description, $montant, $cat, $date, $author_id) {
        $annee_id = $this->getActiveAnneeId();
        if (!$annee_id) throw new Exception("Annee inactive.");

        if ($this->hasColumn('finance_depenses', 'ecole_id')) {
            $stmt = $this->pdo->prepare("INSERT INTO finance_depenses (description, montant, categorie, date_depense, auteur_id, annee_scolaires_id, ecole_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            return $stmt->execute([$description, $montant, $cat, $date, $author_id, $annee_id, $this->ecoleId]);
        }

        $stmt = $this->pdo->prepare("INSERT INTO finance_depenses (description, montant, categorie, date_depense, auteur_id, annee_scolaires_id) VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$description, $montant, $cat, $date, $author_id, $annee_id]);
    }

    /**
     * Delete an expense.
     */
    public function deleteExpense($id) {
        $sql = "DELETE FROM finance_depenses WHERE id = ?";
        $params = [$id];
        if ($this->hasColumn('finance_depenses', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    private function getActiveAnneeId() {
        $sql = 'SELECT id FROM annees_scolaires WHERE active = 1';
        $params = [];
        if ($this->hasColumn('annees_scolaires', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public function getOrCreateCotisationCategory($montant = 0) {
        $annee_id = $this->getActiveAnneeId();
        $sql = "SELECT id FROM finance_categories WHERE libelle = ? AND annee_scolaires_id = ?";
        $params = ['Cotisation CE', $annee_id];
        if ($this->hasColumn('finance_categories', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $id = $stmt->fetchColumn();

        if (!$id) {
            if ($this->hasColumn('finance_categories', 'ecole_id')) {
                $stmt = $this->pdo->prepare("INSERT INTO finance_categories (libelle, montant_standard, type, annee_scolaires_id, stock_actuel, is_stockable, ecole_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute(['Cotisation CE', $montant, 'Optionnel', $annee_id, null, 0, $this->ecoleId]);
            } else {
                $stmt = $this->pdo->prepare("INSERT INTO finance_categories (libelle, montant_standard, type, annee_scolaires_id, stock_actuel, is_stockable) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute(['Cotisation CE', $montant, 'Optionnel', $annee_id, null, 0]);
            }
            $id = $this->pdo->lastInsertId();
        }
        return $id;
    }

    public function getOrCreateFraisScolariteCategory($montant = 0) {
        $annee_id = $this->getActiveAnneeId();
        $sql = "SELECT id FROM finance_categories WHERE libelle = ? AND annee_scolaires_id = ?";
        $params = ['Frais de scolarité', $annee_id];
        if ($this->hasColumn('finance_categories', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $id = $stmt->fetchColumn();

        if (!$id) {
            if ($this->hasColumn('finance_categories', 'ecole_id')) {
                $stmt = $this->pdo->prepare("INSERT INTO finance_categories (libelle, montant_standard, type, annee_scolaires_id, stock_actuel, is_stockable, ecole_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute(['Frais de scolarité', $montant, 'Optionnel', $annee_id, null, 0, $this->ecoleId]);
            } else {
                $stmt = $this->pdo->prepare("INSERT INTO finance_categories (libelle, montant_standard, type, annee_scolaires_id, stock_actuel, is_stockable) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute(['Frais de scolarité', $montant, 'Optionnel', $annee_id, null, 0]);
            }
            $id = $this->pdo->lastInsertId();
        }
        return $id;
    }

    private function getSchoolType() {
        if (!$this->hasColumn('ecole_info', 'ecole_type')) {
            return 'publique';
        }

        $sql = 'SELECT ecole_type FROM ecole_info WHERE 1=1';
        $params = [];
        if ($this->hasColumn('ecole_info', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        } else {
            $sql .= ' AND id = 1';
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $type = $stmt->fetchColumn();
        return $type ?: 'publique';
    }

    private function updateStock($cat_id, $type_trans) {
        $sql = 'SELECT stock_actuel, is_stockable FROM finance_categories WHERE id = ?';
        $params = [$cat_id];
        if ($this->hasColumn('finance_categories', 'ecole_id')) {
            $sql .= ' AND ecole_id = ?';
            $params[] = $this->ecoleId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $cat = $stmt->fetch();

        if ($cat && $cat['is_stockable'] && !in_array($type_trans, ['Don_Nature', 'Don_Financier'])) {
            if ($cat['stock_actuel'] > 0) {
                $sql_update = 'UPDATE finance_categories SET stock_actuel = stock_actuel - 1 WHERE id = ?';
                $params_update = [$cat_id];
                if ($this->hasColumn('finance_categories', 'ecole_id')) {
                    $sql_update .= ' AND ecole_id = ?';
                    $params_update[] = $this->ecoleId;
                }
                $this->pdo->prepare($sql_update)->execute($params_update);
            }
        }
    }
}

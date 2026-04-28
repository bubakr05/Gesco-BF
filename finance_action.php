<?php
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';
require 'src/services/FinanceService.php';

if ($role != 'Administrateur' && $role != 'Enseignant') {
    header('Location: dashboard.php');
    exit;
}

$financeService = new FinanceService($pdo, $_SESSION['ecole_id'] ?? null);
$action = $_POST['action'] ?? '';

// --- VÉRIFICATION CSRF ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        header('Location: finance.php?error=Erreur de sécurité : Token CSRF invalide.');
        exit;
    }
}

// --- 1. CRÉER UNE CATÉGORIE ---
if ($action == 'add_category') {
    try {
        $stock = ($_POST['stock'] !== '') ? (int)$_POST['stock'] : null;
        $is_stockable = isset($_POST['is_stockable']) ? 1 : 0;
        $financeService->addCategory($_POST['libelle'], $_POST['montant'], $_POST['type'], $stock, $is_stockable);
        log_action('CREATE_FINANCE_CATEGORY', $_POST['libelle']);
        header('Location: finance.php?success=Rubrique ajoutée.');
    } catch (Exception $e) {
        header('Location: finance.php?error=' . urlencode($e->getMessage()));
    }
    exit;
}

// --- 2. ENREGISTRER UN PAIEMENT OU UNE EXONÉRATION OU UN DON ---
if ($action == 'add_payment') {
    try {
        $financeService->addPayment($_POST, $_SESSION['user_id']);
        log_action('ADD_PAYMENT', ($_POST['eleve_id'] ? 'Pupil ID '.$_POST['eleve_id'] : 'Donor: '.($_POST['donateur'] ?? 'Unknown')), 'Amount: '.($_POST['montant_paye'] ?? 0));
        header('Location: finance.php?success=Opération enregistrée.');
    } catch (Exception $e) {
        header('Location: finance.php?error=' . urlencode($e->getMessage()));
    }
    exit;
}

// --- 3. APPROVISIONNER LE STOCK ---
if ($action == 'reappro_stock') {
    // Note: Simple enough to keep here or move to service if preferred.
    $sql = 'UPDATE finance_categories SET stock_actuel = COALESCE(stock_actuel, 0) + ? WHERE id = ?';
    $params = [(int)$_POST['quantite'], $_POST['category_id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_categories', 'ecole_id')) {
        $sql .= ' AND ecole_id = ?';
        $params[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    log_action('STOCK_REFILL', 'Category ID: '.$_POST['category_id'], 'Quantity: '.$_POST['quantite']);
    header('Location: finance.php?success=Stock mis à jour.');
    exit;
}

// --- 4. ANNULER ---
if ($action == 'delete_payment') {
    $financeService->deletePayment($_POST['paiement_id']);
    header('Location: finance.php?success=Annulé.');
    exit;
}

// --- 5. METTRE A JOUR MONTANT CATEGORIE ---
if ($action == 'update_category_amount') {
    $sql = 'UPDATE finance_categories SET montant_standard = ? WHERE id = ?';
    $params = [$_POST['new_amount'], $_POST['category_id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'finance_categories', 'ecole_id')) {
        $sql .= ' AND ecole_id = ?';
        $params[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    header('Location: finance.php?success=Montant mis à jour.');
    exit;
}

// --- 6. INITIALISER COTISATION CE ---
if ($action == 'init_cotisation_ce') {
    // Uses the getOrCreate internal logic of service
    $montant = $_POST['montant'] ?? 0;
    $financeService->getOrCreateCotisationCategory($montant);
    header('Location: finance.php?success=Cotisation CE activée avec un montant de ' . $montant . ' F.');
    exit;
}

// --- 6b. INITIALISER FRAIS DE SCOLARITÉ ---
if ($action == 'init_frais_scolarite') {
    $montant = $_POST['montant'] ?? 0;
    $financeService->getOrCreateFraisScolariteCategory($montant);
    header('Location: finance.php?success=Frais de scolarité activés.');
    exit;
}

// --- 6c. ENREGISTRER TARIFS SCOLARITÉ PAR CLASSE ---
if ($action == 'save_tarifs_scolarite') {
    try {
        $annee_id = $annee_scolaire_info['id'] ?? 0;
        if (!$annee_id) {
            throw new Exception("Année scolaire non active.");
        }
        $categorie_id = (int)($_POST['categorie_id'] ?? 0);
        if (!$categorie_id) {
            throw new Exception("Catégorie non définie.");
        }
        $tarifs = $_POST['tarifs'] ?? [];
        if (!is_array($tarifs)) {
            throw new Exception("Tarifs invalides.");
        }

        $table_check = $pdo->prepare("
            SELECT 1 FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'finance_tarifs_classe'
            LIMIT 1
        ");
        $table_check->execute();
        if (!$table_check->fetchColumn()) {
            throw new Exception("Table finance_tarifs_classe manquante. Lancez la migration.");
        }

        foreach ($tarifs as $classe_id => $montant) {
            $classe_id = (int)$classe_id;
            $montant = (int)$montant;
            if ($classe_id <= 0) continue;

            $sql_check = "SELECT id FROM finance_tarifs_classe WHERE categorie_id = ? AND classe_id = ? AND annee_scolaires_id = ?";
            $params_check = [$categorie_id, $classe_id, $annee_id];
            if (function_exists('table_has_column') && table_has_column($pdo, 'finance_tarifs_classe', 'ecole_id')) {
                $sql_check .= " AND ecole_id = ?";
                $params_check[] = (int)($_SESSION['ecole_id'] ?? 1);
            }
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute($params_check);
            $existing_id = $stmt_check->fetchColumn();

            if ($existing_id) {
                $sql_upd = "UPDATE finance_tarifs_classe SET montant_annuel = ? WHERE id = ?";
                $params_upd = [$montant, $existing_id];
                if (function_exists('table_has_column') && table_has_column($pdo, 'finance_tarifs_classe', 'ecole_id')) {
                    $sql_upd .= " AND ecole_id = ?";
                    $params_upd[] = (int)($_SESSION['ecole_id'] ?? 1);
                }
                $pdo->prepare($sql_upd)->execute($params_upd);
            } else {
                $sql_ins = "INSERT INTO finance_tarifs_classe (categorie_id, classe_id, annee_scolaires_id, montant_annuel";
                $sql_vals = " VALUES (?, ?, ?, ?";
                $params_ins = [$categorie_id, $classe_id, $annee_id, $montant];
                if (function_exists('table_has_column') && table_has_column($pdo, 'finance_tarifs_classe', 'ecole_id')) {
                    $sql_ins .= ", ecole_id";
                    $sql_vals .= ", ?";
                    $params_ins[] = (int)($_SESSION['ecole_id'] ?? 1);
                }
                $sql_ins .= ")";
                $sql_vals .= ")";
                $pdo->prepare($sql_ins . $sql_vals)->execute($params_ins);
            }
        }

        header('Location: finance.php?success=Tarifs de scolarité enregistrés.');
    } catch (Exception $e) {
        header('Location: finance.php?error=' . urlencode($e->getMessage()));
    }
    exit;
}

// --- 7. AJOUTER UNE DÉPENSE ---
if ($action == 'add_expense') {
    try {
        $financeService->addExpense($_POST['description'], $_POST['montant'], $_POST['categorie'], $_POST['date_depense'], $_SESSION['user_id']);
        log_action('ADD_EXPENSE', $_POST['description'], 'Amount: '.$_POST['montant']);
        header('Location: finance.php?success=Dépense enregistrée.');
    } catch (Exception $e) {
        header('Location: finance.php?error=' . urlencode($e->getMessage()));
    }
    exit;
}

// --- 8. SUPPRIMER UNE DÉPENSE ---
if ($action == 'delete_expense') {
    $financeService->deleteExpense($_POST['id']);
    header('Location: finance.php?success=Dépense supprimée.');
    exit;
}
?>

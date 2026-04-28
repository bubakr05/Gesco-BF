<?php
require 'session_check.php'; 
require 'config/db.php'; 

if ($role != 'Administrateur' && $role != 'Enseignant') exit;

$action = $_POST['action'];

function insertMatiereScoped(PDO $pdo, string $libelle, string $niveau, int $surCombien): void {
    $ecoleId = (int)($_SESSION['ecole_id'] ?? 1);
    $hasEcoleColumn = function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id');

    if ($hasEcoleColumn) {
        $pdo->prepare('INSERT INTO matieres (libelle, coefficient, niveau, sur_combien, ecole_id) VALUES (?,?,?,?,?)')
            ->execute([$libelle, 1, $niveau, $surCombien, $ecoleId]);
        return;
    }

    $pdo->prepare('INSERT INTO matieres (libelle, coefficient, niveau, sur_combien) VALUES (?,?,?,?)')
        ->execute([$libelle, 1, $niveau, $surCombien]);
}

function matieres_scope_sql(PDO $pdo, array &$params): string {
    $ecoleId = (int)($_SESSION['ecole_id'] ?? 1);
    if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
        $params[] = $ecoleId;
        return ' AND ecole_id = ?';
    }
    return '';
}

// Vérifier si c'est un appel AJAX
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Gestion des différentes actions
try {
    if ($action == 'add') {
        // Action classique d'ajout d'une matière
        handleAddMatiere();

    } elseif ($action == 'update') {
        // Action classique de mise à jour
        handleUpdateMatiere();

    } elseif ($action == 'delete') {
        // Action classique de suppression
        handleDeleteMatiere();

    } elseif ($action == 'apply_template') {
        // Application d'un modèle prédéfini
        handleApplyTemplate();

    } elseif ($action == 'bulk_add') {
        // Saisie en lot
        handleBulkAdd();

    } elseif ($action == 'confirm_import_csv') {
        // Import CSV confirmé
        handleConfirmImportCsv();

    } elseif ($action == 'save_modele') {
        // Sauvegarde d'un modèle personnalisé
        handleSaveModele();

    } elseif ($action == 'preview_word') {
        // Prévisualisation import Word
        handlePreviewWord();

    } elseif ($action == 'confirm_import_word') {
        // Import Word confirmé
        handleConfirmImportWord();

    } else {
        throw new Exception("Action non reconnue.");
    }

} catch (Exception $e) {
    if ($isAjax) {
        // Pour les appels AJAX, retourner du JSON même en cas d'erreur
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    } else {
        // Pour les appels normaux, redirection avec message d'erreur
        header('Location: matieres.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

// Fonctions de gestion des actions

/**
 * Vérifie/ajoute la colonne support_doc_path dans la table matieres (pour stocker le fichier Word).
 */
function ensureSupportDocColumn(PDO $pdo) {
    static $done = false;
    if ($done) return;

    $stmt = $pdo->query("SHOW COLUMNS FROM matieres LIKE 'support_doc_path'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE matieres ADD COLUMN support_doc_path VARCHAR(255) NULL AFTER niveau");
    }
    $done = true;
}

/**
 * Gère l'upload d'un fichier Word pour une matière donnée et retourne le chemin relatif enregistré.
 */
function uploadSupportDoc(PDO $pdo, int $matiereId, ?string $oldPath = null): ?string {
    if (!isset($_FILES['support_doc']) || empty($_FILES['support_doc']['name'])) {
        return $oldPath;
    }

    if ($_FILES['support_doc']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Erreur lors de l'upload du fichier Word.");
    }

    $ext = strtolower(pathinfo($_FILES['support_doc']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['doc', 'docx'])) {
        throw new Exception("Le fichier doit être un document Word (.doc ou .docx).");
    }

    $uploadDir = __DIR__ . '/uploads/matieres';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'matiere_' . $matiereId . '_' . time() . '.' . $ext;
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($_FILES['support_doc']['tmp_name'], $destination)) {
        throw new Exception("Impossible d'enregistrer le fichier Word sur le serveur.");
    }

    // Supprimer l'ancien fichier si nécessaire
    if ($oldPath) {
        $oldFullPath = __DIR__ . '/' . ltrim($oldPath, '/');
        if (is_file($oldFullPath)) {
            @unlink($oldFullPath);
        }
    }

    // Chemin relatif sauvegardé en base
    return 'uploads/matieres/' . $filename;
}

function handleAddMatiere() {
    global $pdo, $role;

    $libelle = trim($_POST['libelle']);
    $niveau = $_POST['niveau'];
    $sur = $_POST['sur_combien'] ?? 10;

    // Validation
    if (empty($libelle)) {
        throw new Exception("Le libellé de la matière est obligatoire.");
    }
    if (empty($niveau)) {
        throw new Exception("Le niveau est obligatoire.");
    }

    // Vérifications pour les enseignants
    if ($role == 'Enseignant') {
        checkTeacherAccess($niveau);
    }

    // Vérifier les doublons
    $params_check = [$libelle, $niveau];
    $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ?';
    $sql_check .= matieres_scope_sql($pdo, $params_check);
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute($params_check);
    if ($stmt_check->fetch()) {
        throw new Exception("Cette matière existe déjà pour ce niveau.");
    }

    // S'assurer que la colonne support_doc_path existe
    ensureSupportDocColumn($pdo);

    // Insertion de base
    insertMatiereScoped($pdo, $libelle, $niveau, (int)$sur);
    $matiereId = (int)$pdo->lastInsertId();

    // Upload éventuel du fichier Word
    $supportPath = uploadSupportDoc($pdo, $matiereId, null);
    if ($supportPath) {
        $pdo->prepare('UPDATE matieres SET support_doc_path = ? WHERE id = ?')
            ->execute([$supportPath, $matiereId]);
    }

    header('Location: matieres.php?success=Matière ajoutée avec succès');
}

function handleUpdateMatiere() {
    global $pdo, $role;

    $id = $_POST['matiere_id'];
    $libelle = trim($_POST['libelle']);
    $niveau = $_POST['niveau'];
    $sur = $_POST['sur_combien'] ?? 10;

    // Validation
    if (empty($libelle)) {
        throw new Exception("Le libellé de la matière est obligatoire.");
    }
    if (empty($niveau)) {
        throw new Exception("Le niveau est obligatoire.");
    }

    // Vérifications pour les enseignants
    if ($role == 'Enseignant') {
        checkTeacherAccess($niveau);
        checkTeacherMatiereAccess($id);
    }

    // Vérifier les doublons (sauf pour cette matière)
    $params_check = [$libelle, $niveau, $id];
    $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ? AND id != ?';
    $sql_check .= matieres_scope_sql($pdo, $params_check);
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute($params_check);
    if ($stmt_check->fetch()) {
        throw new Exception("Une autre matière porte déjà ce nom pour ce niveau.");
    }

    // S'assurer que la colonne support_doc_path existe
    ensureSupportDocColumn($pdo);

    // Récupérer l'ancien chemin du fichier éventuel
    $oldPath = null;
    $params_old = [$id];
    $sql_old = 'SELECT support_doc_path FROM matieres WHERE id = ?';
    $sql_old .= matieres_scope_sql($pdo, $params_old);
    $stmtOld = $pdo->prepare($sql_old);
    $stmtOld->execute($params_old);
    $oldPath = $stmtOld->fetchColumn() ?: null;

    // Mise à jour des infos de base
    $params_up = [$libelle, $niveau, $sur, $id];
    $sql_up = 'UPDATE matieres SET libelle=?, coefficient=1, niveau=?, sur_combien=? WHERE id=?';
    $sql_up .= matieres_scope_sql($pdo, $params_up);
    $pdo->prepare($sql_up)->execute($params_up);

    // Upload / remplacement éventuel du fichier Word
    $newPath = uploadSupportDoc($pdo, (int)$id, $oldPath);
    if ($newPath !== $oldPath) {
        $params_path = [$newPath, $id];
        $sql_path = 'UPDATE matieres SET support_doc_path = ? WHERE id = ?';
        $sql_path .= matieres_scope_sql($pdo, $params_path);
        $pdo->prepare($sql_path)->execute($params_path);
    }

    header('Location: matieres.php?success=Matière mise à jour avec succès');
}

function handleDeleteMatiere() {
    global $pdo, $role;

    $id = $_POST['matiere_id'];

    // Vérifications pour les enseignants
    if ($role == 'Enseignant') {
        checkTeacherMatiereAccess($id);
    }

    // Vérifier si la matière est utilisée dans des notes
    $stmt_check = $pdo->prepare('SELECT COUNT(*) FROM notes WHERE matiere_id = ?');
    $stmt_check->execute([$id]);
    if ($stmt_check->fetchColumn() > 0) {
        throw new Exception("Cette matière ne peut pas être supprimée car elle contient des notes.");
    }

    // Suppression
    $params_del = [$id];
    $sql_del = 'DELETE FROM matieres WHERE id=?';
    $sql_del .= matieres_scope_sql($pdo, $params_del);
    $pdo->prepare($sql_del)->execute($params_del);

    header('Location: matieres.php?success=Matière supprimée avec succès');
}

function handleApplyTemplate() {
    global $pdo, $role, $isAjax;

    $niveau = $_POST['niveau'];
    $matieres_json = $_POST['matieres'];

    if (empty($niveau) || empty($matieres_json)) {
        throw new Exception("Données du modèle invalides.");
    }

    $matieres = json_decode($matieres_json, true);
    if (!$matieres) {
        throw new Exception("Format des données du modèle invalide.");
    }

    // Vérifications pour les enseignants
    if ($role == 'Enseignant') {
        checkTeacherAccess($niveau);
    }

    $pdo->beginTransaction();

    try {
        $ajoutees = 0;
        $existantes = 0;

        foreach ($matieres as $matiere) {
            $libelle = trim($matiere['libelle']);
            $sur_combien = $matiere['sur_combien'] ?? 20;

            // Vérifier si la matière existe déjà
            $params_check = [$libelle, $niveau];
            $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ?';
            $sql_check .= matieres_scope_sql($pdo, $params_check);
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute($params_check);

            if (!$stmt_check->fetch()) {
                // Créer la matière
                insertMatiereScoped($pdo, $libelle, $niveau, (int)$sur_combien);
                $ajoutees++;
            } else {
                $existantes++;
            }
        }

        $pdo->commit();

        $message = "Modèle appliqué : $ajoutees matière(s) créée(s)";
        if ($existantes > 0) {
            $message .= " ($existantes matière(s) déjà existante(s))";
        }

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'message' => $message]);
            exit;
        }

        header('Location: matieres.php?success=' . urlencode($message));

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function handleBulkAdd() {
    global $pdo, $role;

    if (!isset($_POST['matieres']) || !is_array($_POST['matieres'])) {
        throw new Exception("Aucune donnée de matière reçue.");
    }

    $matieres = $_POST['matieres'];
    $valides = [];
    $erreurs = [];

    // Filtrer et valider les données
    foreach ($matieres as $matiere) {
        $libelle = trim($matiere['libelle'] ?? '');
        $niveau = $matiere['niveau'] ?? '';
        $sur_combien = $matiere['sur_combien'] ?? 20;

        if (!empty($libelle) && !empty($niveau)) {
            $valides[] = [
                'libelle' => $libelle,
                'niveau' => $niveau,
                'sur_combien' => $sur_combien
            ];
        }
    }

    if (empty($valides)) {
        throw new Exception("Aucune matière valide à créer.");
    }

    // Vérifications pour les enseignants
    if ($role == 'Enseignant') {
        $niveaux_access = [];
        $enseignant_id = $_SESSION['enseignant_id'] ?? 0;

        $stmt_niv = $pdo->prepare("
            SELECT DISTINCT c.niveau
            FROM classes c
            JOIN annees_scolaires a ON c.annee_scolaires_id = a.id
            WHERE c.enseignant_id = ? AND a.active = 1
        ");
        $stmt_niv->execute([$enseignant_id]);
        $niveaux_access = $stmt_niv->fetchAll(PDO::FETCH_COLUMN);

        // Filtrer les matières selon les droits de l'enseignant
        $valides = array_filter($valides, function($m) use ($niveaux_access) {
            return in_array($m['niveau'], $niveaux_access);
        });
    }

    $pdo->beginTransaction();

    try {
        $creees = 0;
        $existantes = 0;

        foreach ($valides as $matiere) {
            // Vérifier les doublons
            $params_check = [$matiere['libelle'], $matiere['niveau']];
            $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ?';
            $sql_check .= matieres_scope_sql($pdo, $params_check);
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute($params_check);

            if (!$stmt_check->fetch()) {
                insertMatiereScoped($pdo, $matiere['libelle'], $matiere['niveau'], (int)$matiere['sur_combien']);
                $creees++;
            } else {
                $existantes++;
            }
        }

        $pdo->commit();

        $message = "$creees matière(s) créée(s) avec succès";
        if ($existantes > 0) {
            $message .= " ($existantes matière(s) déjà existante(s))";
        }

        header('Location: matieres.php?success=' . urlencode($message));

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function handleConfirmImportCsv() {
    global $pdo, $role;

    $data_json = $_POST['data'] ?? '';
    $skip_duplicates = $_POST['skip_duplicates'] === '1';
    $update_existing = $_POST['update_existing'] === '1';

    if (empty($data_json)) {
        throw new Exception("Aucune donnée d'import reçue.");
    }

    $data = json_decode($data_json, true);
    if (!$data || !is_array($data)) {
        throw new Exception("Format des données d'import invalide.");
    }

    // Niveaux valides
    $niveaux_valides = ['CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2'];

    // Vérifications pour les enseignants
    $niveaux_access = [];
    if ($role == 'Enseignant') {
        $enseignant_id = $_SESSION['enseignant_id'] ?? 0;
        $stmt_niv = $pdo->prepare("
            SELECT DISTINCT c.niveau
            FROM classes c
            JOIN annees_scolaires a ON c.annee_scolaires_id = a.id
            WHERE c.enseignant_id = ? AND a.active = 1
        ");
        $stmt_niv->execute([$enseignant_id]);
        $niveaux_access = $stmt_niv->fetchAll(PDO::FETCH_COLUMN);
    }

    $pdo->beginTransaction();

    try {
        $creees = 0;
        $mises_a_jour = 0;
        $ignorees = 0;
        $erreurs = 0;

        foreach ($data as $matiere) {
            $libelle = trim($matiere['libelle'] ?? '');
            $niveau = trim($matiere['niveau'] ?? '');
            $sur_combien = (int)($matiere['sur_combien'] ?? 20);

            // Validation des données
            if (empty($libelle) || empty($niveau)) {
                $erreurs++;
                continue;
            }

            if (!in_array($niveau, $niveaux_valides)) {
                $erreurs++;
                continue;
            }

            if (!in_array($sur_combien, [10, 20])) {
                $sur_combien = 20; // Valeur par défaut
            }

            // Vérifications pour les enseignants
            if ($role == 'Enseignant' && !in_array($niveau, $niveaux_access)) {
                $erreurs++;
                continue;
            }

            // Vérifier si la matière existe déjà
            $params_check = [$libelle, $niveau];
            $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ?';
            $sql_check .= matieres_scope_sql($pdo, $params_check);
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute($params_check);
            $existing = $stmt_check->fetch();

            if ($existing) {
                if ($update_existing) {
                    // Mettre à jour
                    $pdo->prepare('UPDATE matieres SET sur_combien = ? WHERE id = ?')
                        ->execute([$sur_combien, $existing['id']]);
                    $mises_a_jour++;
                } elseif ($skip_duplicates) {
                    $ignorees++;
                } else {
                    $erreurs++;
                }
            } else {
                // Créer
                insertMatiereScoped($pdo, $libelle, $niveau, (int)$sur_combien);
                $creees++;
            }
        }

        $pdo->commit();

        $message = "Import terminé : $creees matière(s) créée(s), $mises_a_jour mise(s) à jour, $ignorees ignorée(s)";
        if ($erreurs > 0) {
            $message .= ", $erreurs erreur(s)";
        }

        header('Location: matieres.php?mode=import&success=' . urlencode($message));

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function handleSaveModele() {
    global $pdo, $role;

    // Logs de débogage
    error_log("=== Début handleSaveModele ===");
    error_log("POST data: " . print_r($_POST, true));
    error_log("Role: " . $role);

    // Seuls les administrateurs peuvent modifier les modèles
    if ($role != 'Administrateur') {
        throw new Exception("Accès refusé : seuls les administrateurs peuvent modifier les modèles.");
    }

    $niveau = $_POST['niveau'] ?? '';
    $modeles_json = $_POST['modeles'] ?? '';

    error_log("Niveau: " . $niveau);
    error_log("Modeles JSON: " . $modeles_json);

    if (empty($niveau) || !in_array($niveau, ['CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2'])) {
        throw new Exception("Niveau invalide.");
    }

    if (empty($modeles_json)) {
        throw new Exception("Aucune donnée de modèle reçue.");
    }

    $modeles = json_decode($modeles_json, true);
    error_log("Modeles décodés: " . print_r($modeles, true));

    if (!$modeles || !is_array($modeles)) {
        throw new Exception("Format des données de modèle invalide.");
    }

    // Valider les données du modèle
    error_log("Validation des " . count($modeles) . " matières...");
    foreach ($modeles as $index => $matiere) {
        error_log("Matière $index: " . print_r($matiere, true));

        if (!isset($matiere['libelle']) || !isset($matiere['sur_combien'])) {
            throw new Exception("Format de matière invalide dans le modèle (matière $index).");
        }

        $libelle = trim($matiere['libelle']);
        $sur_combien = (int)$matiere['sur_combien'];

        if (empty($libelle)) {
            throw new Exception("Libellé de matière vide dans le modèle (matière $index).");
        }

        if (!in_array($sur_combien, [10, 20])) {
            throw new Exception("Base de notation invalide dans le modèle (matière $index: $sur_combien).");
        }
    }
    error_log("Validation réussie");

    // Sauvegarder dans la base de données
    error_log("Début de la transaction");
    $pdo->beginTransaction();

    try {
        error_log("Suppression de l'ancien modèle pour niveau: $niveau");
        // Supprimer l'ancien modèle s'il existe
        $stmt_delete = $pdo->prepare('DELETE FROM matieres_modeles WHERE niveau = ?');
        $result_delete = $stmt_delete->execute([$niveau]);
        error_log("Suppression réussie: " . ($result_delete ? 'oui' : 'non'));

        error_log("Insertion du nouveau modèle");
        // Insérer le nouveau modèle
        $stmt = $pdo->prepare('INSERT INTO matieres_modeles (niveau, modeles_data, actif, date_creation, date_modification) VALUES (?, ?, 1, NOW(), NOW())');
        $result_insert = $stmt->execute([$niveau, $modeles_json]);
        error_log("Insertion réussie: " . ($result_insert ? 'oui' : 'non'));

        $pdo->commit();
        error_log("Transaction validée");

        // Vérifier si c'est un appel AJAX
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        error_log("Appel AJAX: " . ($isAjax ? 'oui' : 'non'));

        if ($isAjax) {
            // Retourner JSON pour les appels AJAX
            header('Content-Type: application/json');
            $response = json_encode(['success' => true, 'message' => 'Modèle sauvegardé avec succès pour le niveau ' . $niveau]);
            error_log("Réponse JSON: " . $response);
            echo $response;
            exit;
        } else {
            // Redirection normale pour les autres cas
            header('Location: matieres.php?mode=models&success=Modèle sauvegardé avec succès pour le niveau ' . $niveau);
        }

    } catch (Exception $e) {
        error_log("Erreur lors de la sauvegarde: " . $e->getMessage());
        $pdo->rollBack();

        // Vérifier si c'est un appel AJAX
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if ($isAjax) {
            // Pour les appels AJAX, retourner du JSON avec l'erreur
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        } else {
            // Pour les appels normaux, relancer l'exception
            throw $e;
        }
    }
}

// Fonctions utilitaires

function checkTeacherAccess($niveau) {
    global $pdo;

    $enseignant_id = $_SESSION['enseignant_id'] ?? 0;
    $ecole_id = (int)($_SESSION['ecole_id'] ?? 1);
    $sql = "
        SELECT COUNT(*) FROM classes c
        JOIN annees_scolaires a ON c.annee_scolaires_id = a.id
        WHERE c.enseignant_id = ? AND c.niveau = ? AND a.active = 1
    ";
    $params = [$enseignant_id, $niveau];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql .= ' AND c.ecole_id = ?';
        $params[] = $ecole_id;
    }
    if (function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
        $sql .= ' AND a.ecole_id = ?';
        $params[] = $ecole_id;
    }
    $stmt_check = $pdo->prepare($sql);
    $stmt_check->execute($params);

    if ($stmt_check->fetchColumn() == 0) {
        throw new Exception("Accès refusé pour ce niveau.");
    }
}

function checkTeacherMatiereAccess($matiere_id) {
    global $pdo;

    $enseignant_id = $_SESSION['enseignant_id'] ?? 0;
    $ecole_id = (int)($_SESSION['ecole_id'] ?? 1);
    $sql = "
        SELECT COUNT(*) FROM matieres m
        JOIN classes c ON m.niveau = c.niveau
        JOIN annees_scolaires a ON c.annee_scolaires_id = a.id
        WHERE m.id = ? AND c.enseignant_id = ? AND a.active = 1
    ";
    $params = [$matiere_id, $enseignant_id];
    if (function_exists('table_has_column') && table_has_column($pdo, 'matieres', 'ecole_id')) {
        $sql .= ' AND m.ecole_id = ?';
        $params[] = $ecole_id;
    }
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql .= ' AND c.ecole_id = ?';
        $params[] = $ecole_id;
    }
    if (function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
        $sql .= ' AND a.ecole_id = ?';
        $params[] = $ecole_id;
    }
    $stmt_check = $pdo->prepare($sql);
    $stmt_check->execute($params);

    if ($stmt_check->fetchColumn() == 0) {
        throw new Exception("Accès refusé pour cette matière.");
    }
}

// ===========================================
// IMPORT WORD FUNCTIONS
// ===========================================

/**
 * Extraire le texte d'un fichier DOCX (ZIP contenant du XML)
 */
function extractTextFromDocx($filePath) {
    $text = [];
    
    // Le fichier DOCX est un ZIP
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        throw new Exception("Impossible d'ouvrir le fichier Word. Vérifiez qu'il s'agit d'un fichier .docx valide.");
    }
    
    // Lire le contenu principal (document.xml)
    $content = $zip->getFromName('word/document.xml');
    $zip->close();
    
    if ($content === false) {
        throw new Exception("Le fichier Word ne contient pas de document valide.");
    }
    
    // Parser le XML
    $xml = @simplexml_load_string($content);
    if ($xml === false) {
        throw new Exception("Erreur lors de la lecture du contenu du fichier Word.");
    }
    
    // Enregistrer les namespaces Word
    $namespaces = $xml->getNamespaces(true);
    $w = isset($namespaces['w']) ? $namespaces['w'] : 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    
    // Extraire tous les paragraphes
    $xml->registerXPathNamespace('w', $w);
    $paragraphs = $xml->xpath('//w:p');
    
    foreach ($paragraphs as $paragraph) {
        $paragraph->registerXPathNamespace('w', $w);
        $runs = $paragraph->xpath('.//w:t');
        
        $paragraphText = '';
        foreach ($runs as $run) {
            $paragraphText .= (string)$run;
        }
        
        $paragraphText = trim($paragraphText);
        if (!empty($paragraphText)) {
            $text[] = $paragraphText;
        }
    }
    
    return $text;
}

/**
 * Parser les lignes de texte pour extraire les matières
 */
function parseMatieresFromLines($lines, $defaultBase = 20) {
    $matieres = [];
    
    foreach ($lines as $line) {
        $line = trim($line);
        
        // Ignorer les lignes vides
        if (empty($line)) continue;
        
        // Ignorer les lignes qui commencent par des caractères spéciaux courants (puces, numéros, etc.)
        $line = preg_replace('/^[\-\•\*\>\d\.\)\]\s]+/', '', $line);
        $line = trim($line);
        
        if (empty($line)) continue;
        
        // Vérifier si la ligne contient une base de notation (format: "Matière;20" ou "Matière/10")
        $libelle = $line;
        $surCombien = $defaultBase;
        
        // Format avec point-virgule: "Mathématiques;20"
        if (strpos($line, ';') !== false) {
            $parts = explode(';', $line, 2);
            $libelle = trim($parts[0]);
            if (isset($parts[1])) {
                $base = (int)trim($parts[1]);
                if ($base == 10 || $base == 20) {
                    $surCombien = $base;
                }
            }
        }
        // Format avec slash: "Mathématiques/10"
        elseif (preg_match('/^(.+?)\/\s*(\d+)\s*$/', $line, $matches)) {
            $libelle = trim($matches[1]);
            $base = (int)$matches[2];
            if ($base == 10 || $base == 20) {
                $surCombien = $base;
            }
        }
        
        // Ignorer si le libellé est vide ou trop court
        if (strlen($libelle) < 2) continue;
        
        // Ignorer si c'est juste un nombre
        if (is_numeric($libelle)) continue;
        
        $matieres[] = [
            'libelle' => $libelle,
            'sur_combien' => $surCombien
        ];
    }
    
    return $matieres;
}

/**
 * Gérer la prévisualisation de l'import Word
 */
function handlePreviewWord() {
    global $pdo, $role;
    
    header('Content-Type: application/json');
    
    // Vérifier le fichier uploadé
    if (!isset($_FILES['word_file']) || $_FILES['word_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'upload du fichier.']);
        exit;
    }
    
    $file = $_FILES['word_file'];
    $niveau = $_POST['niveau'] ?? '';
    $baseNotation = (int)($_POST['base_notation'] ?? 20);
    
    // Valider l'extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'docx') {
        echo json_encode(['success' => false, 'message' => 'Seuls les fichiers .docx sont acceptés.']);
        exit;
    }
    
    // Valider le niveau
    $niveaux_valides = ['CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2'];
    if (!in_array($niveau, $niveaux_valides)) {
        echo json_encode(['success' => false, 'message' => 'Niveau invalide.']);
        exit;
    }
    
    // Vérifier les droits de l'enseignant
    if ($role == 'Enseignant') {
        $enseignant_id = $_SESSION['enseignant_id'] ?? 0;
        $ecole_id = (int)($_SESSION['ecole_id'] ?? 1);
        $sql_check = "
            SELECT COUNT(*) FROM classes c
            JOIN annees_scolaires a ON c.annee_scolaires_id = a.id
            WHERE c.enseignant_id = ? AND c.niveau = ? AND a.active = 1
        ";
        $params_check = [$enseignant_id, $niveau];
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql_check .= ' AND c.ecole_id = ?';
            $params_check[] = $ecole_id;
        }
        if (function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
            $sql_check .= ' AND a.ecole_id = ?';
            $params_check[] = $ecole_id;
        }
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute($params_check);
        
        if ($stmt_check->fetchColumn() == 0) {
            echo json_encode(['success' => false, 'message' => 'Accès refusé pour ce niveau.']);
            exit;
        }
    }
    
    try {
        // Extraire le texte du fichier DOCX
        $lines = extractTextFromDocx($file['tmp_name']);
        
        if (empty($lines)) {
            echo json_encode(['success' => false, 'message' => 'Aucun texte trouvé dans le fichier Word.']);
            exit;
        }
        
        // Parser les matières
        $matieres = parseMatieresFromLines($lines, $baseNotation);
        
        if (empty($matieres)) {
            echo json_encode(['success' => false, 'message' => 'Aucune matière valide détectée dans le fichier.']);
            exit;
        }
        
        // Vérifier lesquelles existent déjà
        $existantes = 0;
        foreach ($matieres as &$matiere) {
            $params_check = [$matiere['libelle'], $niveau];
            $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ?';
            $sql_check .= matieres_scope_sql($pdo, $params_check);
            $stmt = $pdo->prepare($sql_check);
            $stmt->execute($params_check);
            $matiere['exists'] = (bool)$stmt->fetch();
            if ($matiere['exists']) $existantes++;
        }
        unset($matiere);
        
        echo json_encode([
            'success' => true,
            'matieres' => $matieres,
            'stats' => [
                'total' => count($matieres),
                'existantes' => $existantes,
                'nouvelles' => count($matieres) - $existantes
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    
    exit;
}

/**
 * Gérer la confirmation de l'import Word
 */
function handleConfirmImportWord() {
    global $pdo, $role;
    
    header('Content-Type: application/json');
    
    $niveau = $_POST['niveau'] ?? '';
    $matieresJson = $_POST['matieres'] ?? '';
    $skipDuplicates = ($_POST['skip_duplicates'] ?? '1') === '1';
    
    // Valider le niveau
    $niveaux_valides = ['CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2'];
    if (!in_array($niveau, $niveaux_valides)) {
        echo json_encode(['success' => false, 'message' => 'Niveau invalide.']);
        exit;
    }
    
    // Décoder les matières
    $matieres = json_decode($matieresJson, true);
    if (!$matieres || !is_array($matieres)) {
        echo json_encode(['success' => false, 'message' => 'Données de matières invalides.']);
        exit;
    }
    
    // Vérifier les droits de l'enseignant
    if ($role == 'Enseignant') {
        $enseignant_id = $_SESSION['enseignant_id'] ?? 0;
        $ecole_id = (int)($_SESSION['ecole_id'] ?? 1);
        $sql_check = "
            SELECT COUNT(*) FROM classes c
            JOIN annees_scolaires a ON c.annee_scolaires_id = a.id
            WHERE c.enseignant_id = ? AND c.niveau = ? AND a.active = 1
        ";
        $params_check = [$enseignant_id, $niveau];
        if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
            $sql_check .= ' AND c.ecole_id = ?';
            $params_check[] = $ecole_id;
        }
        if (function_exists('table_has_column') && table_has_column($pdo, 'annees_scolaires', 'ecole_id')) {
            $sql_check .= ' AND a.ecole_id = ?';
            $params_check[] = $ecole_id;
        }
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute($params_check);
        
        if ($stmt_check->fetchColumn() == 0) {
            echo json_encode(['success' => false, 'message' => 'Accès refusé pour ce niveau.']);
            exit;
        }
    }
    
    $pdo->beginTransaction();
    
    try {
        $creees = 0;
        $ignorees = 0;
        
        foreach ($matieres as $matiere) {
            $libelle = trim($matiere['libelle'] ?? '');
            $surCombien = (int)($matiere['sur_combien'] ?? 20);
            
            if (empty($libelle)) continue;
            
            if (!in_array($surCombien, [10, 20])) {
                $surCombien = 20;
            }
            
            // Vérifier si la matière existe déjà
            $params_check = [$libelle, $niveau];
            $sql_check = 'SELECT id FROM matieres WHERE libelle = ? AND niveau = ?';
            $sql_check .= matieres_scope_sql($pdo, $params_check);
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute($params_check);
            $existing = $stmt_check->fetch();
            
            if ($existing) {
                if ($skipDuplicates) {
                    $ignorees++;
                    continue;
                }
            }
            
            if (!$existing) {
                // Créer la matière
                insertMatiereScoped($pdo, $libelle, $niveau, (int)$surCombien);
                $creees++;
            }
        }
        
        $pdo->commit();
        
        $message = "$creees matière(s) créée(s) avec succès pour le niveau $niveau";
        if ($ignorees > 0) {
            $message .= " ($ignorees matière(s) déjà existante(s) ignorée(s))";
        }
        
        echo json_encode(['success' => true, 'message' => $message]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    
    exit;
}
?>

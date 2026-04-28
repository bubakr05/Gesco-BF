<?php
require 'session_check.php';
require 'config/db.php';

if ($_SESSION['role'] != 'Administrateur' && $_SESSION['role'] != 'Enseignant') {
    die("Accès refusé.");
}

if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_FILES['file_import']) || empty($_POST['classe_id'])) {
    header('Location: eleves_import.php?error=Données manquantes.');
    exit;
}

$classe_id = (int)$_POST['classe_id'];
$file = $_FILES['file_import'];

// Vérifier si l'enseignant a accès à cette classe
if ($_SESSION['role'] == 'Enseignant') {
    $sql_cls = 'SELECT id FROM classes WHERE id = ? AND enseignant_id = ?';
    $params_cls = [$classe_id, $_SESSION['enseignant_id']];
    if (function_exists('table_has_column') && table_has_column($pdo, 'classes', 'ecole_id')) {
        $sql_cls .= ' AND ecole_id = ?';
        $params_cls[] = (int)($_SESSION['ecole_id'] ?? 1);
    }
    $stmt = $pdo->prepare($sql_cls);
    $stmt->execute($params_cls);
    if (!$stmt->fetch()) {
        header('Location: eleves_import.php?error=Action non autorisée sur cette classe.');
        exit;
    }
}

// Récupérer l'année sélectionnée (session_check.php)
$annee_active = $annee_scolaire_info ?: null;
if (!$annee_active || empty($annee_active['id'])) {
    header('Location: eleves_import.php?error=Aucune année scolaire active.');
    exit;
}
$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);

// Guard SaaS quota/status for student imports
$saas_limits = null;
if (function_exists('table_has_column') && table_has_column($pdo, 'saas_school_settings', 'ecole_id')) {
    $stmt_limits = $pdo->prepare("
        SELECT COALESCE(max_eleves, 500) AS max_eleves,
               COALESCE(subscription_status, 'active') AS subscription_status
        FROM saas_school_settings
        WHERE ecole_id = ?
        LIMIT 1
    ");
    $stmt_limits->execute([$ecole_id]);
    $saas_limits = $stmt_limits->fetch();
    if ($saas_limits && in_array((string)$saas_limits['subscription_status'], ['suspended', 'expired'], true)) {
        header('Location: eleves_import.php?error=' . urlencode("Import bloque: abonnement " . $saas_limits['subscription_status'] . "."));
        exit;
    }
}

$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$data_rows = [];

// --- FONCTION POUR LIRE WORD (.docx) ---
function read_docx($filename) {
    $content = '';
    if (!$filename || !file_exists($filename)) return false;
    
    $zip = new ZipArchive();
    if ($zip->open($filename) === TRUE) {
        $xml_content = $zip->getFromName('word/document.xml');
        $zip->close();
        
        if ($xml_content) {
            // Un parser simple pour extraire le texte des cellules de tableau (w:t) ou paragraphes
            $dom = new DOMDocument();
            $dom->loadXML($xml_content);
            $paragraphs = $dom->getElementsByTagName('p');
            $rows = [];
            
            // On cherche d'abord s'il y a des tableaux (w:tr)
            $table_rows = $dom->getElementsByTagName('tr');
            if ($table_rows->length > 0) {
                foreach ($table_rows as $tr) {
                    $cells = $tr->getElementsByTagName('tc');
                    $rowData = [];
                    foreach ($cells as $tc) {
                        $rowData[] = trim($tc->textContent);
                    }
                    if (!empty($rowData)) $rows[] = $rowData;
                }
            } else {
                // Sinon on lit paragraphe par paragraphe
                foreach ($paragraphs as $p) {
                    $text = trim($p->textContent);
                    if ($text) {
                        // On suppose que dans un paragraphe, les champs sont séparés par un point-virgule
                        $rows[] = explode(';', $text);
                    }
                }
            }
            return $rows;
        }
    }
    return false;
}

// --- LECTURE DU FICHIER ---
if ($extension === 'docx') {
    $data_rows = read_docx($file['tmp_name']);
} else {
    // CSV ou TXT
    if (($handle = fopen($file['tmp_name'], "r")) !== FALSE) {
        while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
            $data_rows[] = $data;
        }
        fclose($handle);
    }
}

if (empty($data_rows)) {
    header('Location: eleves_import.php?error=Le fichier est vide ou illisible.');
    exit;
}

$success_count = 0;
$existing_count = 0;
$error_count = 0;
$errors_list = [];
$header_detected = false;

// --- INSERTION DANS LA BASE ---
$has_eleve_ecole = function_exists('table_has_column') && table_has_column($pdo, 'eleves', 'ecole_id');
$has_inscr_ecole = function_exists('table_has_column') && table_has_column($pdo, 'inscriptions', 'ecole_id');

$sql_insert = "INSERT INTO eleves (matricule, nom, prenoms, date_naissance, lieu_naissance, sexe, adresse, nom_tuteur, contact_tuteur, statut, classe_id";
$sql_insert .= $has_eleve_ecole ? ", ecole_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)" : ") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt_insert = $pdo->prepare($sql_insert);

$sql_find_existing = 'SELECT id FROM eleves WHERE matricule = ?';
if ($has_eleve_ecole) {
    $sql_find_existing .= ' AND ecole_id = ?';
}
$stmt_find_existing = $pdo->prepare($sql_find_existing);

foreach ($data_rows as $index => $row) {
    // Ignorer si la ligne ne contient pas assez de colonnes (au moins matricule, nom, prenoms)
    if (count($row) < 3 || empty($row[0]) || empty($row[1])) continue;
    
    // Détection intelligente de la ligne d'en-tête (uniquement pour la première ligne)
    if (!$header_detected && $index === 0) {
        $first_cell = trim($row[0]);
        $second_cell = trim($row[1] ?? '');
        $third_cell = trim($row[2] ?? '');
        
        // Vérifier si c'est une ligne d'en-tête (contient des mots-clés dans les premières cellules)
        if (stripos($first_cell, 'matricule') !== false || 
            stripos($first_cell, 'date') !== false || 
            stripos($first_cell, 'nom') !== false ||
            stripos($second_cell, 'nom') !== false ||
            stripos($second_cell, 'prénom') !== false ||
            stripos($second_cell, 'prenom') !== false ||
            stripos($third_cell, 'prénom') !== false ||
            stripos($third_cell, 'prenom') !== false) {
            $header_detected = true;
            continue; // Skip header row
        }
        
        // Vérifier si le matricule n'est pas numérique (indique probablement un en-tête)
        if (!preg_match('/^[A-Z0-9]/i', $first_cell)) {
            $header_detected = true;
            continue; // Skip header row
        }
    }

    // Nettoyage et complétion des données facultatives
    $matricule = trim($row[0]);
    $nom = trim($row[1]);
    $prenoms = trim($row[2] ?? '');
    
    // Gestion du format de date
    $dob = trim($row[3] ?? '2015-01-01');
    if (!empty($dob) && $dob !== '2015-01-01') {
        // Essayer de convertir différents formats de date
        $date_formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'];
        $valid_date = false;
        
        foreach ($date_formats as $format) {
            $date_obj = DateTime::createFromFormat($format, $dob);
            if ($date_obj && $date_obj->format($format) === $dob) {
                $dob = $date_obj->format('Y-m-d');
                $valid_date = true;
                break;
            }
        }
        
        if (!$valid_date) {
            $error_count++;
            $errors_list[] = "Ligne " . ($index + 1) . " : Format de date invalide '$dob'. Utilisez YYYY-MM-DD ou DD/MM/YYYY.";
            continue;
        }
    }
    
    $pob = trim($row[4] ?? '');
    $sexe = strtoupper(trim($row[5] ?? 'M'));
    if ($sexe != 'M' && $sexe != 'F') $sexe = 'M';
    $adresse = trim($row[6] ?? '');
    $tuteur = trim($row[7] ?? '');
    $contact = trim($row[8] ?? '');
    $statut = trim($row[9] ?? 'Actif');

    try {
        if (!empty($contact)) {
            $stmt_check_contact = $pdo->prepare("SELECT nom, prenoms FROM eleves WHERE contact_tuteur = ? AND matricule != ? LIMIT 1");
            $stmt_check_contact->execute([$contact, $matricule]);
            $existing_contact = $stmt_check_contact->fetch();
            if ($existing_contact) {
                $error_count++;
                $errors_list[] = "Ligne " . ($index + 1) . " : Le contact '$contact' est déjà utilisé par l'élève {$existing_contact['prenoms']} {$existing_contact['nom']}.";
                continue;
            }
        }

        if ($saas_limits && $has_eleve_ecole) {
            $stmt_current = $pdo->prepare("SELECT COUNT(*) FROM eleves WHERE ecole_id = ?");
            $stmt_current->execute([$ecole_id]);
            $current_students = (int)$stmt_current->fetchColumn();
            if ($current_students >= (int)$saas_limits['max_eleves']) {
                $error_count++;
                $errors_list[] = "Ligne " . ($index + 1) . " : quota eleves atteint ($current_students/" . (int)$saas_limits['max_eleves'] . ").";
                continue;
            }
        }

        $params_find = [$matricule];
        if ($has_eleve_ecole) {
            $params_find[] = $ecole_id;
        }
        $stmt_find_existing->execute($params_find);
        $existing_id = (int)($stmt_find_existing->fetchColumn() ?: 0);

        if ($existing_id > 0) {
            // Matricule déjà existant: on rattache à la classe/année actuelle au lieu d'échouer.
            $sql_upd = 'UPDATE eleves SET classe_id = ?, statut = ? WHERE id = ?';
            $params_upd = [$classe_id, $statut, $existing_id];
            if ($has_eleve_ecole) {
                $sql_upd .= ' AND ecole_id = ?';
                $params_upd[] = $ecole_id;
            }
            $pdo->prepare($sql_upd)->execute($params_upd);

            $sql_inscr = 'INSERT IGNORE INTO inscriptions (eleve_id, classe_id, annee_id';
            $sql_inscr .= $has_inscr_ecole ? ', ecole_id) VALUES (?, ?, ?, ?)' : ') VALUES (?, ?, ?)';
            $params_inscr = [$existing_id, $classe_id, $annee_active['id']];
            if ($has_inscr_ecole) {
                $params_inscr[] = $ecole_id;
            }
            $pdo->prepare($sql_inscr)->execute($params_inscr);
            $existing_count++;
            continue;
        }

        $params_insert = [$matricule, $nom, $prenoms, $dob, $pob, $sexe, $adresse, $tuteur, $contact, $statut, $classe_id];
        if ($has_eleve_ecole) {
            $params_insert[] = $ecole_id;
        }
        $stmt_insert->execute($params_insert);
        $new_eleve_id = (int)$pdo->lastInsertId();

        if ($new_eleve_id && $annee_active['id']) {
            $sql_inscr = 'INSERT IGNORE INTO inscriptions (eleve_id, classe_id, annee_id';
            $sql_inscr .= $has_inscr_ecole ? ', ecole_id) VALUES (?, ?, ?, ?)' : ') VALUES (?, ?, ?)';
            $params_inscr = [$new_eleve_id, $classe_id, $annee_active['id']];
            if ($has_inscr_ecole) {
                $params_inscr[] = $ecole_id;
            }
            $pdo->prepare($sql_inscr)->execute($params_inscr);
        }

        $success_count++;
    } catch (PDOException $e) {
        $error_count++;
        if ($e->getCode() == 23000) {
            $errors_list[] = "Ligne " . ($index + 1) . " : Doublon détecté pour '$matricule'.";
        } elseif ($e->getCode() == 22007) {
            // Erreur de format de date
            $errors_list[] = "Ligne " . ($index + 1) . " : Format de date invalide '$dob'. Utilisez YYYY-MM-DD ou DD/MM/YYYY.";
        } else {
            $errors_list[] = "Ligne " . ($index + 1) . " : Erreur technique (" . $e->getCode() . ").";
        }
    }
}

// Stocker les erreurs en session pour les afficher
if (!empty($errors_list)) {
    $_SESSION['import_errors'] = $errors_list;
}

$msg = "$success_count élèves créés. $existing_count élèves existants réinscrits/actualisés. $error_count erreurs.";
if ($error_count > 0) {
    header("Location: eleves.php?success=" . urlencode($msg) . "&has_errors=1");
} else {
    header("Location: eleves.php?success=" . urlencode($msg));
}
exit;
?>

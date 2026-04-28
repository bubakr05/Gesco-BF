<?php
require 'config/db.php';

/**
 * Script de RÉINITIALISATION de l'application.
 *
 * - Vide les principales tables fonctionnelles
 * - Recrée le compte admin (admin / admin)
 * - Recrée une année scolaire par défaut
 * - Vide le dossier uploads/ (pièces jointes, imports, etc.)
 *
 * À lancer de préférence EN LIGNE DE COMMANDE depuis le dossier du projet :
 *   php reset_app.php
 */

$isCli = (php_sapi_name() === 'cli');

// Sécurité : Seul le CLI, le Concepteur ou l'Administrateur peut exécuter
if (!$isCli) {
    // Si on n'est pas en CLI, on vérifie la session
    if (session_status() === PHP_SESSION_NONE) session_start();

    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Concepteur', 'Administrateur']) && !($_SESSION['is_super_admin'] ?? false)) {
        die("❌ Accès refusé : Seuls les profils Concepteur, Administrateur et Super Admin peuvent réinitialiser l'application.");
    }
}

function out($message)
{
    global $isCli;
    if ($isCli) {
        echo $message . "\n";
    } else {
        echo nl2br(htmlspecialchars($message)) . "<br>";
    }
}

out("⚠️  ATTENTION: Lancement de la réinitialisation de l'application...");
out("Toutes les données (élèves, paiements, classes, etc.) seront supprimées.");

try {
    // Désactiver les contraintes de clés étrangères
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    $tables = [
        'notes',
        'emploi_du_temps',
        'finance_paiements',
        'finance_depenses',
        'finance_categories',
        'inscriptions',
        'matieres_modeles',
        'eleves',
        'classes',
        'matieres',
        'enseignants',
        // 'utilisateurs', // On ne vide plus cette table pour garder l'accès
        'annees_scolaires',
    ];

    foreach ($tables as $table) {
        $pdo->exec("TRUNCATE TABLE `$table`");
        out(" - Table '$table' vidée.");
    }

    // Protection de l'accès Maintenance : Ne pas supprimer le concepteur et l'admin
    $pdo->exec("DELETE FROM utilisateurs WHERE role NOT IN ('Concepteur', 'Administrateur') AND is_super_admin = 0 AND username != 'admin'");
    out(" - Table 'utilisateurs' nettoyée (Comptes Admin et Concepteur préservés).");

    // Réactiver les contraintes
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // Données de base (Bootstrap)

    // 1. Admin (uniquement s'il n'existe pas)
    $checkAdmin = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = 'admin' LIMIT 1");
    $checkAdmin->execute();
    if (!$checkAdmin->fetch()) {
        $passHash = password_hash('admin', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role) VALUES (?, ?, ?)");
        $stmt->execute(['admin', $passHash, 'Administrateur']);
        out(" - Compte Admin créé (admin/admin).");
    } else {
        out(" - Compte Admin existant conservé.");
    }

    // 2. Année Scolaire par défaut
    $pdo->exec("INSERT INTO annees_scolaires (libelle, date_debut, date_fin, active) VALUES ('2025-2026', '2025-10-01', '2026-07-15', 1)");
    out(" - Année 2025-2026 recréée et activée.");

    // 2b. Créer la table matieres_modeles si elle n'existe pas
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'matieres_modeles'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("
                CREATE TABLE matieres_modeles (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  niveau ENUM('CP1', 'CP2', 'CE1', 'CE2', 'CM1', 'CM2') NOT NULL UNIQUE,
                  modeles_data LONGTEXT NOT NULL,
                  actif BOOLEAN NOT NULL DEFAULT TRUE,
                  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  date_modification TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB;
            ");
            out(" - Table 'matieres_modeles' créée (nécessaire pour les modèles personnalisés).");
        } else {
            out(" - Table 'matieres_modeles' existe déjà.");
        }
    } catch (Exception $e) {
        out(" - Note : Table matieres_modeles (vérification ignorée si problème).");
    }

    // 2c. Mise à jour de l'ENUM type_evaluation pour inclure CEP, EB1, EB2, EB3
    // (Nécessaire pour que le système de promotion fonctionne correctement)
    try {
        $pdo->exec("ALTER TABLE notes MODIFY COLUMN type_evaluation ENUM('IE', 'Devoir', 'Composition', 'EB1', 'EB2', 'EB3', 'CEP') NOT NULL");
        out(" - Table 'notes' : types d'évaluation CEP et EB ajoutés (nécessaires pour la promotion).");
    } catch (Exception $e) {
        // Si l'ALTER échoue (colonne déjà correcte ou autre), on ignore
        out(" - Note : Types d'évaluation (vérification ignorée si déjà à jour).");
    }

    // 3. Nettoyage du dossier uploads/ (toujours au niveau racine du projet)
    $uploadsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (is_dir($uploadsDir)) {
        $files = scandir($uploadsDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $path = $uploadsDir . DIRECTORY_SEPARATOR . $file;
            if (is_file($path)) {
                @unlink($path);
            } elseif (is_dir($path)) {
                // suppression récursive simple
                $it = new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS);
                $ri = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
                foreach ($ri as $child) {
                    if ($child->isDir()) {
                        @rmdir($child->getRealPath());
                    } else {
                        @unlink($child->getRealPath());
                    }
                }
                @rmdir($path);
            }
        }
        out(" - Dossier 'uploads/' nettoyé.");
    } else {
        out(" - Dossier 'uploads/' non trouvé (ignoré).");
    }

    out("✅ Réinitialisation TERMINÉE avec succès.");

} catch (Exception $e) {
    out("❌ ERREUR: " . $e->getMessage());
}
?>

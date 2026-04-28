<?php
require 'config/db.php';

function table_exists(PDO $pdo, $table) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
}

function column_exists(PDO $pdo, $table, $column) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table, $column]);
    return (bool)$stmt->fetchColumn();
}

function index_exists(PDO $pdo, $table, $index) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND INDEX_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table, $index]);
    return (bool)$stmt->fetchColumn();
}

function fk_exists(PDO $pdo, $table, $constraint) {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND CONSTRAINT_NAME = ?
          AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        LIMIT 1
    ");
    $stmt->execute([$table, $constraint]);
    return (bool)$stmt->fetchColumn();
}

function log_step($msg) {
    echo $msg . "<br>";
}

try {
    // 1) Table ecoles
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ecoles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(30) NOT NULL UNIQUE,
            nom VARCHAR(150) NOT NULL,
            ville VARCHAR(100) DEFAULT NULL,
            actif TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    log_step("OK: table ecoles");

    // 2) Ecole par defaut
    $nom = 'Ecole 1';
    $ville = null;
    if (table_exists($pdo, 'ecole_info')) {
        $row = $pdo->query("SELECT nom_ecole, ville FROM ecole_info WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $nom = $row['nom_ecole'] ?: $nom;
            $ville = $row['ville'] ?: null;
        }
    }
    $stmt = $pdo->prepare("SELECT id FROM ecoles WHERE id = 1 LIMIT 1");
    $stmt->execute();
    if (!$stmt->fetchColumn()) {
        $stmtIns = $pdo->prepare("INSERT INTO ecoles (id, code, nom, ville, actif) VALUES (1, 'ECOLE-001', ?, ?, 1)");
        $stmtIns->execute([$nom, $ville]);
        log_step("OK: ecole par defaut creee");
    } else {
        log_step("OK: ecole par defaut existe deja");
    }

    // 3) Ajout ecole_id (si absent)
    $tables = [
        'utilisateurs',
        'annees_scolaires',
        'ecole_info',
        'enseignants',
        'classes',
        'eleves',
        'matieres',
        'notes',
        'inscriptions',
        'finance_categories',
        'finance_paiements',
        'finance_depenses'
    ];

    foreach ($tables as $table) {
        if (!table_exists($pdo, $table)) {
            log_step("WARN: table absente, ignoree -> " . $table);
            continue;
        }
        if (!column_exists($pdo, $table, 'ecole_id')) {
            $pdo->exec("ALTER TABLE {$table} ADD COLUMN ecole_id INT NULL");
            log_step("OK: colonne ecole_id ajoutee -> " . $table);
        } else {
            log_step("OK: colonne ecole_id deja presente -> " . $table);
        }
    }

    if (table_exists($pdo, 'ecole_info') && !column_exists($pdo, 'ecole_info', 'contact_email')) {
        $pdo->exec("ALTER TABLE ecole_info ADD COLUMN contact_email VARCHAR(150) NULL");
        log_step("OK: colonne contact_email ajoutee -> ecole_info");
    }

    // 4) Backfill + NOT NULL
    foreach ($tables as $table) {
        if (!table_exists($pdo, $table) || !column_exists($pdo, $table, 'ecole_id')) {
            continue;
        }
        $pdo->exec("UPDATE {$table} SET ecole_id = 1 WHERE ecole_id IS NULL");
        $pdo->exec("ALTER TABLE {$table} MODIFY COLUMN ecole_id INT NOT NULL");
        log_step("OK: backfill ecole_id -> " . $table);
    }

    // 5) Index
    $indexes = [
        ['utilisateurs', 'idx_utilisateurs_ecole', 'ecole_id'],
        ['annees_scolaires', 'idx_annees_ecole', 'ecole_id'],
        ['ecole_info', 'idx_ecole_info_ecole', 'ecole_id'],
        ['enseignants', 'idx_enseignants_ecole', 'ecole_id'],
        ['classes', 'idx_classes_ecole_annee', 'ecole_id, annee_scolaires_id'],
        ['eleves', 'idx_eleves_ecole_classe', 'ecole_id, classe_id'],
        ['matieres', 'idx_matieres_ecole_niveau', 'ecole_id, niveau'],
        ['notes', 'idx_notes_ecole_annee', 'ecole_id, annee_scolaires_id'],
        ['inscriptions', 'idx_inscriptions_ecole_annee', 'ecole_id, annee_id'],
        ['finance_categories', 'idx_fin_cat_ecole_annee', 'ecole_id, annee_scolaires_id'],
        ['finance_paiements', 'idx_fin_pay_ecole_date', 'ecole_id, date_paiement'],
        ['finance_depenses', 'idx_fin_dep_ecole_annee', 'ecole_id, annee_scolaires_id']
    ];

    foreach ($indexes as $idx) {
        [$table, $name, $cols] = $idx;
        if (!table_exists($pdo, $table)) continue;
        if (!index_exists($pdo, $table, $name)) {
            $pdo->exec("CREATE INDEX {$name} ON {$table} ({$cols})");
            log_step("OK: index cree -> {$name}");
        }
    }

    // 5.1) Unicite des annees scolaires par ecole (et non globale)
    if (table_exists($pdo, 'annees_scolaires') && column_exists($pdo, 'annees_scolaires', 'ecole_id')) {
        if (index_exists($pdo, 'annees_scolaires', 'libelle')) {
            $pdo->exec("ALTER TABLE annees_scolaires DROP INDEX libelle");
            log_step("OK: index unique global supprime -> annees_scolaires.libelle");
        }
        if (!index_exists($pdo, 'annees_scolaires', 'uq_annees_ecole_libelle')) {
            $pdo->exec("CREATE UNIQUE INDEX uq_annees_ecole_libelle ON annees_scolaires (ecole_id, libelle)");
            log_step("OK: index unique multi-ecole cree -> uq_annees_ecole_libelle");
        }
    }

    // 6) FK vers ecoles(id)
    $fks = [
        ['utilisateurs', 'fk_utilisateurs_ecole'],
        ['annees_scolaires', 'fk_annees_ecole'],
        ['ecole_info', 'fk_ecole_info_ecole'],
        ['enseignants', 'fk_enseignants_ecole'],
        ['classes', 'fk_classes_ecole'],
        ['eleves', 'fk_eleves_ecole'],
        ['matieres', 'fk_matieres_ecole'],
        ['notes', 'fk_notes_ecole'],
        ['inscriptions', 'fk_inscriptions_ecole'],
        ['finance_categories', 'fk_fin_cat_ecole'],
        ['finance_paiements', 'fk_fin_pay_ecole'],
        ['finance_depenses', 'fk_fin_dep_ecole']
    ];

    foreach ($fks as $fk) {
        [$table, $name] = $fk;
        if (!table_exists($pdo, $table) || !column_exists($pdo, $table, 'ecole_id')) continue;
        if (!fk_exists($pdo, $table, $name)) {
            $pdo->exec("ALTER TABLE {$table} ADD CONSTRAINT {$name} FOREIGN KEY (ecole_id) REFERENCES ecoles(id)");
            log_step("OK: FK creee -> {$name}");
        }
    }

    echo "<br><strong>Migration multi-ecole terminee avec succes.</strong>";
} catch (Exception $e) {
    echo "Erreur migration multi-ecole: " . $e->getMessage();
}

<?php
require_once __DIR__ . '/../config/db.php';

$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
if (!$dbName) {
    die('Base de données inconnue.');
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

function find_unique_indexes(PDO $pdo, $table) {
    $stmt = $pdo->prepare("
        SELECT INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS cols
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND NON_UNIQUE = 0
        GROUP BY INDEX_NAME
    ");
    $stmt->execute([$table]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo "<pre>";
echo "Base: {$dbName}\n";

if (!column_exists($pdo, 'matieres', 'ecole_id')) {
    echo "Colonne ecole_id absente. Aucune modification.\n";
    exit;
}

$uniqueIndexes = find_unique_indexes($pdo, 'matieres');
$toDrop = [];
foreach ($uniqueIndexes as $idx) {
    $cols = strtolower(str_replace('`', '', $idx['cols']));
    if ($cols === 'libelle,niveau' || $cols === 'niveau,libelle') {
        $toDrop[] = $idx['INDEX_NAME'];
    }
}

try {
    foreach ($toDrop as $idxName) {
        echo "Suppression index unique: {$idxName}\n";
        $pdo->exec("ALTER TABLE matieres DROP INDEX `{$idxName}`");
    }

    // Créer l'index unique par école si absent
    $uniqueIndexes = find_unique_indexes($pdo, 'matieres');
    $hasScoped = false;
    foreach ($uniqueIndexes as $idx) {
        $cols = strtolower(str_replace('`', '', $idx['cols']));
        if ($cols === 'ecole_id,niveau,libelle' || $cols === 'ecole_id,libelle,niveau') {
            $hasScoped = true;
            break;
        }
    }

    if (!$hasScoped) {
        echo "Création index unique: uk_matieres_ecole_niveau\n";
        $pdo->exec("ALTER TABLE matieres ADD UNIQUE INDEX uk_matieres_ecole_niveau (ecole_id, niveau, libelle)");
    } else {
        echo "Index unique par école déjà présent.\n";
    }

    echo "OK: index corrigé.\n";
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}
echo "</pre>";

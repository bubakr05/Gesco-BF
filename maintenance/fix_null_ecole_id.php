<?php
require_once __DIR__ . '/../session_check.php';
require_once __DIR__ . '/../config/db.php';

if ($role !== 'Administrateur' && $role !== 'Concepteur') {
    die("Accès refusé.");
}

$ecole_id = (int)($_SESSION['ecole_id'] ?? 1);
if ($ecole_id <= 0) {
    die("École non définie.");
}

function column_exists_local(PDO $pdo, $table, $column) {
    $stmt = $pdo->prepare("
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table, $column]);
    return (bool)$stmt->fetchColumn();
}

echo "<h3>Correction ecole_id NULL</h3>";
echo "<p>École ciblée : <strong>{$ecole_id}</strong></p>";

$tables = [
    'eleves',
    'classes',
    'finance_categories',
    'finance_paiements',
    'finance_depenses',
    'annees_scolaires',
    'inscriptions'
];

foreach ($tables as $table) {
    if (!column_exists_local($pdo, $table, 'ecole_id')) {
        echo "<p>⏭️ {$table}: colonne ecole_id absente.</p>";
        continue;
    }

    $stmt = $pdo->prepare("UPDATE {$table} SET ecole_id = ? WHERE ecole_id IS NULL");
    $stmt->execute([$ecole_id]);
    $count = $stmt->rowCount();
    echo "<p>✅ {$table}: {$count} lignes corrigées.</p>";
}

echo "<p>Terminé.</p>";

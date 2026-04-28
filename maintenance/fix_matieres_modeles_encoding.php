<?php
require_once __DIR__ . '/../config/db.php';

// Force UTF-8 for safety
$pdo->exec("SET NAMES utf8mb4");

$modeles = [
    'CP1' => [
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Récitation', 'sur_combien' => 10],
        ['libelle' => 'Copie', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Langage', 'sur_combien' => 10],
        ['libelle' => 'Écriture', 'sur_combien' => 10],
        ['libelle' => 'Calcul', 'sur_combien' => 10],
        ['libelle' => 'Exercice Sensoriel', 'sur_combien' => 10],
    ],
    'CP2' => [
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Récitation', 'sur_combien' => 10],
        ['libelle' => 'Copie', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Langage', 'sur_combien' => 10],
        ['libelle' => 'Écriture', 'sur_combien' => 10],
        ['libelle' => 'Calcul', 'sur_combien' => 10],
        ['libelle' => 'Exercice d’observation', 'sur_combien' => 10],
    ],
    'CE1' => [
        ['libelle' => 'Orthographe', 'sur_combien' => 10],
        ['libelle' => 'Grammaire', 'sur_combien' => 10],
        ['libelle' => 'Conjugaison', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Expression écriture', 'sur_combien' => 10],
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Récitation', 'sur_combien' => 10],
        ['libelle' => 'Opération', 'sur_combien' => 10],
        ['libelle' => 'Problème', 'sur_combien' => 10],
        ['libelle' => 'Sciences', 'sur_combien' => 10],
        ['libelle' => 'Histoire', 'sur_combien' => 10],
        ['libelle' => 'Géographie', 'sur_combien' => 10],
    ],
    'CE2' => [
        ['libelle' => 'Orthographe', 'sur_combien' => 10],
        ['libelle' => 'Grammaire', 'sur_combien' => 10],
        ['libelle' => 'Conjugaison', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Expression écriture', 'sur_combien' => 10],
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Récitation', 'sur_combien' => 10],
        ['libelle' => 'Opération', 'sur_combien' => 10],
        ['libelle' => 'Problème', 'sur_combien' => 10],
        ['libelle' => 'Sciences', 'sur_combien' => 10],
        ['libelle' => 'Histoire', 'sur_combien' => 10],
        ['libelle' => 'Géographie', 'sur_combien' => 10],
    ],
    'CM1' => [
        ['libelle' => 'Rédaction', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Présentation', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Récitation/Chant', 'sur_combien' => 10],
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Épreuve Physique', 'sur_combien' => 10],
        ['libelle' => 'ECM', 'sur_combien' => 10],
        ['libelle' => 'Étude de Texte', 'sur_combien' => 20],
        ['libelle' => 'Opérations', 'sur_combien' => 20],
        ['libelle' => 'Problème', 'sur_combien' => 20],
        ['libelle' => 'Histoire-Géographie', 'sur_combien' => 20],
        ['libelle' => 'Sciences', 'sur_combien' => 20],
    ],
    'CM2' => [
        ['libelle' => 'Rédaction', 'sur_combien' => 10],
        ['libelle' => 'Dictée', 'sur_combien' => 10],
        ['libelle' => 'Présentation', 'sur_combien' => 10],
        ['libelle' => 'Dessin', 'sur_combien' => 10],
        ['libelle' => 'Récitation/Chant', 'sur_combien' => 10],
        ['libelle' => 'Lecture', 'sur_combien' => 10],
        ['libelle' => 'Épreuve Physique', 'sur_combien' => 10],
        ['libelle' => 'ECM', 'sur_combien' => 10],
        ['libelle' => 'Étude de Texte', 'sur_combien' => 20],
        ['libelle' => 'Opérations', 'sur_combien' => 20],
        ['libelle' => 'Problème', 'sur_combien' => 20],
        ['libelle' => 'Histoire-Géographie', 'sur_combien' => 20],
        ['libelle' => 'Sciences', 'sur_combien' => 20],
    ],
];

try {
    $pdo->beginTransaction();
    foreach ($modeles as $niveau => $rows) {
        $json = json_encode($rows, JSON_UNESCAPED_UNICODE);
        $stmt_check = $pdo->prepare('SELECT id FROM matieres_modeles WHERE niveau = ?');
        $stmt_check->execute([$niveau]);
        if ($stmt_check->fetchColumn()) {
            $stmt = $pdo->prepare('UPDATE matieres_modeles SET modeles_data = ?, actif = 1, date_modification = NOW() WHERE niveau = ?');
            $stmt->execute([$json, $niveau]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO matieres_modeles (niveau, modeles_data, actif, date_creation, date_modification) VALUES (?, ?, 1, NOW(), NOW())');
            $stmt->execute([$niveau, $json]);
        }
    }
    $pdo->commit();
    echo "OK: modèles mis à jour.";
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "Erreur: " . $e->getMessage();
}

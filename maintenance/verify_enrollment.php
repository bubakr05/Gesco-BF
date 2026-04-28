<?php
require 'session_check.php';
require 'config/db.php';

if ($role != 'Administrateur') exit;

echo "<h3>Vérification de la Cohérence des Données</h3>";

// 1. Vérifier si tous les élèves "Actifs" de l'année en cours ont une inscription
$stmt_annee = $pdo->query('SELECT id FROM annees_scolaires WHERE active = 1 LIMIT 1');
$annee_id = $stmt_annee->fetchColumn();

if ($annee_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM eleves WHERE classe_id IS NOT NULL AND statut != 'Diplômé' AND id NOT IN (SELECT eleve_id FROM inscriptions WHERE annee_id = ?)");
    $stmt->execute([$annee_id]);
    $missing = $stmt->fetchColumn();
    
    if ($missing > 0) {
        echo "<p style='color:orange;'>⚠️ Il manque $missing inscriptions pour l'année active. <a href='sync_inscriptions.php'>Lancer la synchro</a></p>";
    } else {
        echo "<p style='color:green;'>✅ Cohérence inscriptions OK pour l'année active.</p>";
    }
}

// 2. Vérifier si eleves.classe_id correspond à inscriptions.classe_id pour l'année active
$stmt_diff = $pdo->prepare("SELECT COUNT(*) FROM eleves e JOIN inscriptions i ON e.id = i.eleve_id WHERE i.annee_id = ? AND e.classe_id != i.classe_id");
$stmt_diff->execute([$annee_id]);
$diff = $stmt_diff->fetchColumn();

if ($diff > 0) {
    echo "<p style='color:red;'>❌ $diff élèves ont une classe différente entre la fiche principale et l'inscription annuelle.</p>";
} else {
    echo "<p style='color:green;'>✅ Correspondance des classes OK.</p>";
}
?>

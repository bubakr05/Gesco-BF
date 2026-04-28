<?php
require 'session_check.php';
require 'config/db.php';

if ($role != 'Administrateur') die("Accès refusé.");

echo "<h2>Synchronisation des Inscriptions</h2>";

try {
    // 1. Récupérer l'année active
    $stmt_annee = $pdo->query('SELECT id, libelle FROM annees_scolaires WHERE active = 1 LIMIT 1');
    $annee = $stmt_annee->fetch();

    if (!$annee) {
        echo "<p style='color:red;'>Erreur : Aucune année scolaire active trouvée.</p>";
        exit;
    }

    echo "<p>Année active détectée : <strong>" . htmlspecialchars($annee['libelle']) . "</strong></p>";

    // 2. Trouver les élèves qui ont une classe_id mais pas d'entrée dans inscriptions pour cette année
    $sql_missing = "SELECT e.id, e.nom, e.prenoms, e.classe_id 
                    FROM eleves e
                    LEFT JOIN inscriptions i ON e.id = i.eleve_id AND i.annee_id = ?
                    WHERE e.classe_id IS NOT NULL AND i.id IS NULL AND e.statut != 'Diplômé'";
    
    $stmt_missing = $pdo->prepare($sql_missing);
    $stmt_missing->execute([$annee['id']]);
    $missing = $stmt_missing->fetchAll();

    if (empty($missing)) {
        echo "<p style='color:green;'>✓ Tous les élèves actifs sont déjà correctement inscrits pour cette année.</p>";
    } else {
        echo "<p>Calcul de " . count($missing) . " inscriptions manquantes...</p>";
        
        $stmt_ins = $pdo->prepare('INSERT INTO inscriptions (eleve_id, classe_id, annee_id) VALUES (?, ?, ?)');
        $count = 0;
        
        foreach ($missing as $m) {
            $stmt_ins->execute([$m['id'], $m['classe_id'], $annee['id']]);
            $count++;
        }
        
        echo "<p style='color:green;'>✓ $count inscriptions ont été synchronisées avec succès !</p>";
    }

    echo "<br><a href='eleves.php' class='btn btn-primary'>Retour à la liste des élèves</a>";

} catch (Exception $e) {
    echo "<p style='color:red;'>Erreur technique : " . $e->getMessage() . "</p>";
}
?>

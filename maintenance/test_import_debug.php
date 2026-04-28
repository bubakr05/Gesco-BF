<?php
require 'config/db.php';

echo "<h3>Test de format de date pour l'importation</h3>";

// Tester différents formats de date
$test_dates = [
    '2017-05-12',     // Format MySQL standard
    '12/05/2017',     // Format français
    '12-05-2017',     // Format français avec tirets
    '2017/05/12',     // Format avec slashs
    '05/12/2017',     // Format américain (incorrect)
    'invalid-date',   // Date invalide
    ''                // Vide
];

echo "<h4>Test de conversion des dates :</h4>";
echo "<table class='table table-bordered'>";
echo "<tr><th>Date d'origine</th><th>Format détecté</th><th>Résultat</th><th>Valide</th></tr>";

foreach ($test_dates as $date_input) {
    $result = "Non traitée";
    $format_detected = "Aucun";
    $is_valid = false;
    
    if (!empty($date_input) && $date_input !== '2015-01-01') {
        $date_formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'];
        
        foreach ($date_formats as $format) {
            $date_obj = DateTime::createFromFormat($format, $date_input);
            if ($date_obj && $date_obj->format($format) === $date_input) {
                $result = $date_obj->format('Y-m-d');
                $format_detected = $format;
                $is_valid = true;
                break;
            }
        }
        
        if (!$is_valid) {
            $result = "Format invalide";
            $format_detected = "Inconnu";
        }
    } elseif (empty($date_input)) {
        $result = "2015-01-01 (par défaut)";
        $format_detected = "Vide";
        $is_valid = true;
    }
    
    $valid_class = $is_valid ? 'text-success' : 'text-danger';
    echo "<tr>";
    echo "<td>" . htmlspecialchars($date_input) . "</td>";
    echo "<td>" . htmlspecialchars($format_detected) . "</td>";
    echo "<td>" . htmlspecialchars($result) . "</td>";
    echo "<td class='$valid_class'>" . ($is_valid ? '✓ Oui' : '✗ Non') . "</td>";
    echo "</tr>";
}

echo "</table>";

// Vérifier la structure de la base de données
echo "<h4>Structure de la table 'eleves' :</h4>";
try {
    $stmt = $pdo->query("DESCRIBE eleves");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table class='table table-sm table-striped'>";
    echo "<tr><th>Champ</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Erreur lors de la vérification de la structure : " . $e->getMessage() . "</div>";
}

echo "<hr>";
echo "<p><a href='eleves_import.php' class='btn btn-primary'>Retour à l'importation</a></p>";
echo "<p><a href='eleves.php' class='btn btn-secondary'>Retour à la liste des élèves</a></p>";
?>

<link href="public/css/bootstrap.min.css" rel="stylesheet">
<div class="container mt-4">
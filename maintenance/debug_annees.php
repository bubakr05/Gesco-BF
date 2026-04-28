<?php
require 'session_check.php';
require 'config/db.php';

echo "<h2>🔍 Diagnostic des Années Scolaires</h2>";
echo "<style>
    .success { color: green; background: #e6ffe6; padding: 10px; border-left: 4px solid green; margin: 10px 0; }
    .warning { color: orange; background: #fff3cd; padding: 10px; border-left: 4px solid orange; margin: 10px 0; }
    .error { color: red; background: #ffe6e6; padding: 10px; border-left: 4px solid red; margin: 10px 0; }
    .info { color: blue; background: #e6f3ff; padding: 10px; border-left: 4px solid blue; margin: 10px 0; }
</style>";

// 1. Vérifier la session
echo "<h3>1. Informations de session</h3>";
echo "<div class='info'>";
echo "<strong>Utilisateur :</strong> " . ($_SESSION['username'] ?? 'Non défini') . "<br>";
echo "<strong>Rôle :</strong> " . ($_SESSION['role'] ?? 'Non défini') . "<br>";
echo "<strong>selected_annee_id :</strong> " . ($_SESSION['selected_annee_id'] ?? 'Non défini') . "<br>";
echo "<strong>enseignant_id :</strong> " . ($_SESSION['enseignant_id'] ?? 'Non défini') . "<br>";
echo "</div>";

// 2. Vérifier toutes les années scolaires
echo "<h3>2. Années scolaires dans la base</h3>";
try {
    $stmt = $pdo->query("SELECT id, libelle, active, date_debut, date_fin FROM annees_scolaires ORDER BY date_debut DESC");
    $annees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($annees)) {
        echo "<div class='error'>❌ Aucune année scolaire trouvée dans la base de données !</div>";
        echo "<p><a href='annees_scolaires.php'>Créer une année scolaire</a></p>";
        exit;
    }

    echo "<div class='info'>📅 Total : " . count($annees) . " année(s) trouvée(s)</div>";

    foreach ($annees as $annee) {
        $status = $annee['active'] ? "<span class='badge bg-success'>ACTIVE</span>" : "<span class='badge bg-secondary'>Inactive</span>";
        echo "<div class='info'>";
        echo "ID: {$annee['id']} | {$annee['libelle']} | {$status} | {$annee['date_debut']} → {$annee['date_fin']}";
        echo "</div>";
    }

} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur lors de la récupération des années : " . $e->getMessage() . "</div>";
}

// 3. Vérifier l'année active
echo "<h3>3. Année active - Diagnostic détaillé</h3>";
try {
    // Vérifier d'abord toutes les années avec leur statut active
    $stmt_all_active = $pdo->query("SELECT id, libelle, active FROM annees_scolaires ORDER BY id");
    $all_annees_status = $stmt_all_active->fetchAll(PDO::FETCH_ASSOC);

    echo "<div class='info'><strong>Statut de toutes les années :</strong></div>";
    foreach ($all_annees_status as $annee) {
        $status_icon = $annee['active'] ? '🟢' : '⚪';
        $status_text = $annee['active'] ? 'ACTIVE' : 'inactive';
        echo "<div style='margin-left: 20px;'>{$status_icon} ID {$annee['id']}: {$annee['libelle']} ({$status_text})</div>";
    }

    // Requête spécifique pour l'année active
    $stmt_active = $pdo->query("SELECT * FROM annees_scolaires WHERE active = 1 LIMIT 1");
    $annee_active = $stmt_active->fetch(PDO::FETCH_ASSOC);

    echo "<div class='info'><strong>Résultat de la requête active = 1 :</strong></div>";
    if ($annee_active) {
        echo "<div class='success'>";
        echo "✅ Année active trouvée : {$annee_active['libelle']} (ID: {$annee_active['id']})";
        echo "<br>📅 Date début: {$annee_active['date_debut']}";
        echo "<br>📅 Date fin: {$annee_active['date_fin']}";
        echo "<br>🎯 Active: {$annee_active['active']}";
        echo "</div>";

        // Tester si cette année a des classes
        $stmt_classes = $pdo->prepare("SELECT COUNT(*) as total FROM classes WHERE annee_scolaires_id = ?");
        $stmt_classes->execute([$annee_active['id']]);
        $total_classes = $stmt_classes->fetch()['total'];

        echo "<div class='info'>🏫 Classes associées : {$total_classes}</div>";

    } else {
        echo "<div class='error'>";
        echo "❌ Aucune année avec active = 1 trouvée !";
        echo "</div>";

        // Vérifier s'il y a des années avec active = 0
        $stmt_inactive = $pdo->query("SELECT COUNT(*) as total FROM annees_scolaires WHERE active = 0");
        $total_inactive = $stmt_inactive->fetch()['total'];

        echo "<div class='warning'>📊 Années inactives trouvées : {$total_inactive}</div>";

        // Essayer d'activer la première année disponible
        if (!empty($annees)) {
            $premiere_annee = $annees[0];
            echo "<div class='info'>🔧 Tentative d'activation automatique de : {$premiere_annee['libelle']} (ID: {$premiere_annee['id']})</div>";

            try {
                // D'abord désactiver toutes les années
                $pdo->exec("UPDATE annees_scolaires SET active = 0");

                // Puis activer la première
                $pdo->prepare("UPDATE annees_scolaires SET active = 1 WHERE id = ?")->execute([$premiere_annee['id']]);

                // Mettre à jour la session
                $_SESSION['selected_annee_id'] = $premiere_annee['id'];

                echo "<div class='success'>✅ Année activée automatiquement ! <a href='eleves.php'>Tester maintenant</a></div>";
            } catch (Exception $e) {
                echo "<div class='error'>❌ Échec de l'activation automatique : " . $e->getMessage() . "</div>";
            }
        } else {
            echo "<div class='error'>❌ Aucune année disponible pour l'activation automatique !</div>";
        }
    }

} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur lors de la vérification de l'année active : " . $e->getMessage() . "</div>";
}

// 4. Vérifier les classes
echo "<h3>4. Classes de l'année active</h3>";
try {
    if ($annee_active) {
        $stmt_classes = $pdo->prepare("SELECT COUNT(*) as total FROM classes WHERE annee_scolaires_id = ?");
        $stmt_classes->execute([$annee_active['id']]);
        $total_classes = $stmt_classes->fetch()['total'];

        echo "<div class='info'>🏫 {$total_classes} classe(s) trouvée(s) pour l'année active</div>";
    } else {
        echo "<div class='warning'>⚠️ Impossible de vérifier les classes (pas d'année active)</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur lors du comptage des classes : " . $e->getMessage() . "</div>";
}

// 5. Recommandations
echo "<h3>5. Actions recommandées</h3>";

if (!$annee_active && !empty($annees)) {
    echo "<div class='info'>";
    echo "<strong>🔧 Solutions :</strong><br>";
    echo "• <a href='annees_scolaires.php'>Aller dans Configuration > Années Scolaires</a> pour activer une année<br>";
    echo "• Ou <a href='?reload=1'>cliquer ici</a> pour une activation automatique";
    echo "</div>";
} elseif ($annee_active) {
    echo "<div class='success'>";
    echo "<strong>✅ Configuration correcte !</strong><br>";
    echo "• <a href='eleves.php'>Retour à la gestion des élèves</a><br>";
    echo "• <a href='classes.php'>Gérer les classes</a>";
    echo "</div>";
} else {
    echo "<div class='error'>";
    echo "<strong>🚨 Configuration requise :</strong><br>";
    echo "• <a href='annees_scolaires.php'>Créer votre première année scolaire</a>";
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='dashboard.php'>Retour au tableau de bord</a></p>";
?>
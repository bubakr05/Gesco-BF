<?php
/**
 * Script de mise à jour des permissions - Ajout des nouveaux modules
 *
 * Ajoute les modules suivants dans la table config_droits :
 * - acces_analytique : Accès aux tableaux de bord analytiques
 * - passage_automatique : Accès à la promotion automatique des élèves
 *
 * À exécuter une seule fois pour mettre à jour la base de données.
 */

require 'config/db.php';

echo "<h1>Mise à jour des Permissions - Nouveaux Modules</h1>";
echo "<p>Ajout des modules : <strong>Analytique</strong> et <strong>Passage Automatique</strong></p>";
echo "<hr>";

try {
    // Liste des nouveaux modules à ajouter
    $nouveaux_modules = [
        [
            'code' => 'acces_analytique',
            'nom' => 'Accès Analytique',
            'description' => 'Accès aux tableaux de bord et statistiques avancées'
        ],
        [
            'code' => 'passage_automatique',
            'nom' => 'Passage Automatique',
            'description' => 'Accès à la promotion automatique et passage de classe des élèves'
        ],
        [
            'code' => 'apercu_analytique_dashboard',
            'nom' => 'Aperçu Analytique Dashboard',
            'description' => 'Affichage du bloc de statistiques sur le tableau de bord'
        ]
    ];

    $pdo->beginTransaction();

    foreach ($nouveaux_modules as $module) {
        // Vérifier si le module existe déjà
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM config_droits WHERE role_cible = 'Administrateur' AND module_code = ?");
        $stmt_check->execute([$module['code']]);
        $existe = $stmt_check->fetchColumn();

        if ($existe > 0) {
            echo "ℹ️ Module '<strong>{$module['nom']}</strong>' ({$module['code']}) existe déjà.<br>";
        } else {
            // Insérer le nouveau module avec actif = 1 (activé par défaut)
            $stmt_insert = $pdo->prepare("
                INSERT INTO config_droits (role_cible, module_code, actif)
                VALUES ('Administrateur', ?, 1)
            ");
            $stmt_insert->execute([$module['code']]);

            echo "✅ Module '<strong>{$module['nom']}</strong>' ({$module['code']}) ajouté avec succès.<br>";
            echo "&nbsp;&nbsp;&nbsp;└─ Description : {$module['description']}<br>";
        }
    }

    $pdo->commit();

    echo "<hr>";
    echo "<h3 style='color: green;'>✅ Mise à jour terminée avec succès !</h3>";

    echo "<div style='background: #f0f8ff; padding: 15px; border-left: 4px solid #0066cc; margin-top: 20px;'>";
    echo "<h4>📋 Modules de permissions disponibles :</h4>";

    // Afficher tous les modules existants
    $stmt_all = $pdo->query("SELECT module_code, actif FROM config_droits WHERE role_cible = 'Administrateur' ORDER BY module_code");
    $all_modules = $stmt_all->fetchAll();

    $modules_names = [
        'gestion_eleves' => 'Gestion des Élèves',
        'gestion_classes' => 'Gestion des Classes',
        'gestion_finances' => 'Gestion Financière',
        'gestion_notes' => 'Gestion des Notes',
        'gestion_enseignants' => 'Gestion des Enseignants',
        'parametres_generaux' => 'Paramètres Généraux',
        'acces_analytique' => 'Accès Analytique',
        'passage_automatique' => 'Passage Automatique',
        'apercu_analytique_dashboard' => 'Aperçu Analytique Dashboard'
    ];

    echo "<ul>";
    foreach ($all_modules as $mod) {
        $nom = $modules_names[$mod['module_code']] ?? $mod['module_code'];
        $statut = $mod['actif'] ? '<span style="color: green;">✅ Activé</span>' : '<span style="color: red;">❌ Désactivé</span>';
        echo "<li><strong>{$nom}</strong> ({$mod['module_code']}) : {$statut}</li>";
    }
    echo "</ul>";
    echo "</div>";

    echo "<div style='background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin-top: 20px;'>";
    echo "<h4>⚠️ Important :</h4>";
    echo "<ul>";
    echo "<li>Les nouveaux modules sont <strong>activés par défaut</strong> pour l'Administrateur</li>";
    echo "<li>Le Concepteur a <strong>toujours tous les droits</strong> (non modifiable)</li>";
    echo "<li>Vous pouvez modifier ces permissions depuis : <strong>Menu Concepteur → Maintenance → Droits d'Accès</strong></li>";
    echo "<li>Les pages protégées : <code>analytique.php</code>, <code>promotion.php</code> et le bloc analytique du dashboard</li>";
    echo "</ul>";
    echo "</div>";

    echo "<div style='margin-top: 30px; text-align: center;'>";
    echo "<a href='maintenance.php' style='padding: 10px 20px; background: #0066cc; color: white; text-decoration: none; border-radius: 5px;'>🛠️ Aller à Maintenance</a> ";
    echo "<a href='dashboard.php' style='padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>🏠 Retour au Dashboard</a>";
    echo "</div>";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545; margin-top: 20px;'>";
    echo "<h3 style='color: #721c24;'>❌ Erreur lors de la mise à jour</h3>";
    echo "<p><strong>Message :</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Fichier :</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Ligne :</strong> " . htmlspecialchars($e->getLine()) . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p style='text-align: center; color: #666; font-size: 0.9em;'>";
echo "&copy; " . date('Y') . " GESCO-BF | Script de mise à jour des permissions";
echo "</p>";
?>

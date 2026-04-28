<?php
require 'config/db.php';

try {
    // Check if table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'app_modules'");
    if ($stmt->rowCount() == 0) {
        echo "❌ La table 'app_modules' n'existe pas.<br>";
    } else {
        echo "✅ La table 'app_modules' existe.<br>";
        
        // Check content
        $stmt = $pdo->query("SELECT * FROM app_modules");
        $modules = $stmt->fetchAll();
        echo "Nombre de modules trouvés : " . count($modules) . "<br>";
        
        if (count($modules) == 0) {
            echo "⚠️ La table est vide. Tentative de remplissage...<br>";
            
            $sql = "INSERT INTO app_modules (module_code, module_name, description, icon, route, category, enabled_for_admin, display_order) VALUES
            ('students', 'Gestion Élèves', 'Inscription et gestion des élèves', 'fa-user-graduate', 'eleves.php', 'core', 1, 1),
            ('classes', 'Gestion Classes', 'Création et gestion des classes', 'fa-chalkboard', 'classes.php', 'core', 1, 2),
            ('teachers', 'Gestion Enseignants', 'Gestion des enseignants', 'fa-chalkboard-teacher', 'enseignants.php', 'core', 1, 3),
            ('subjects', 'Matières', 'Gestion des matières', 'fa-book', 'matieres.php', 'academic', 1, 4),
            ('notes', 'Saisie Notes', 'Saisie et gestion des notes', 'fa-edit', 'saisie_notes.php', 'academic', 1, 5),
            ('bulletins', 'Bulletins', 'Génération des bulletins', 'fa-file-alt', 'bulletins.php', 'academic', 1, 6),
            ('finance', 'Finances', 'Gestion financière', 'fa-coins', 'finance.php', 'finance', 1, 7),
            ('planning', 'Planning', 'Emploi du temps', 'fa-calendar-day', 'planning.php', 'tools', 1, 8),
            ('analytics', 'Analytique', 'Statistiques et analyses', 'fa-chart-pie', 'analytique.php', 'reports', 1, 9),
            ('cep', 'Examen CEP', 'Gestion examen CEP', 'fa-award', 'cep.php', 'academic', 1, 10),
            ('promotion', 'Passage Année', 'Promotion automatique', 'fa-rocket', 'promotion.php', 'admin', 1, 11),
            ('settings', 'Paramètres', 'Configuration école', 'fa-school', 'ecole.php', 'admin', 1, 12)";
            
            $pdo->exec($sql);
            echo "✅ Modules insérés avec succès.<br>";
        } else {
            echo "<ul>";
            foreach ($modules as $m) {
                echo "<li>{$m['module_name']} ({$m['module_code']}) - " . ($m['enabled_for_admin'] ? 'ON' : 'OFF') . "</li>";
            }
            echo "</ul>";
        }
    }
} catch (PDOException $e) {
    echo "❌ Erreur SQL : " . $e->getMessage();
}
?>

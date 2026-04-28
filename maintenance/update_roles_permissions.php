<?php
require 'config/db.php';

echo "<h1>Mise à jour de la base de données : Rôle Concepteur & Permissions</h1>";

try {
    // 1. Modifier la colonne ROLE dans la table utilisateurs
    // On ajoute 'Concepteur' à l'enum existant
    $pdo->exec("ALTER TABLE utilisateurs MODIFY COLUMN role ENUM('Administrateur', 'Enseignant', 'Personnel', 'Concepteur') NOT NULL");
    echo "✅ Table 'utilisateurs' mise à jour (Ajout du rôle 'Concepteur').<br>";

} catch (PDOException $e) {
    echo "ℹ️ Note sur 'utilisateurs' : " . $e->getMessage() . "<br>";
}

try {
    // 2. Créer la table config_droits
    $sql = "CREATE TABLE IF NOT EXISTS config_droits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        role_cible VARCHAR(50) NOT NULL, -- Ex: 'Administrateur'
        module_code VARCHAR(50) NOT NULL, -- Ex: 'finance', 'notes'
        actif BOOLEAN NOT NULL DEFAULT TRUE,
        UNIQUE KEY uk_role_module (role_cible, module_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql);
    echo "✅ Table 'config_droits' créée ou déjà existante.<br>";

} catch (PDOException $e) {
    echo "❌ Erreur création 'config_droits' : " . $e->getMessage() . "<br>";
}

try {
    // 3. Insérer l'utilisateur Concepteur par défaut 
    // Login: concepteur / Pass: concepteur
    $username = 'concepteur';
    
    // Vérifier s'il existe déjà
    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ?");
    $stmt->execute([$username]);
    if (!$stmt->fetch()) {
        $password_hash = password_hash('concepteur', PASSWORD_DEFAULT);
        $role = 'Concepteur';
        
        $stmt_ins = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role) VALUES (?, ?, ?)");
        $stmt_ins->execute([$username, $password_hash, $role]);
        echo "✅ Utilisateur 'concepteur' créé par défaut (pass: concepteur).<br>";
    } else {
        echo "ℹ️ L'utilisateur 'concepteur' existe déjà.<br>";
    }

} catch (PDOException $e) {
    echo "❌ Erreur insertion utilisateur : " . $e->getMessage() . "<br>";
}

try {
    // 4. Initialiser les droits par défaut pour Administrateur (tout actif)
    $modules = [
        'gestion_eleves' => true,
        'gestion_classes' => true,
        'gestion_finances' => true,
        'gestion_notes' => true,
        'gestion_enseignants' => true,
        'parametres_generaux' => true
    ];
    
    $stmt_check = $pdo->prepare("SELECT count(*) FROM config_droits WHERE role_cible = 'Administrateur'");
    $stmt_check->execute();
    $count = $stmt_check->fetchColumn();
    
    if ($count == 0) {
        $stmt_perm = $pdo->prepare("INSERT INTO config_droits (role_cible, module_code, actif) VALUES (?, ?, ?)");
        foreach ($modules as $mod => $val) {
            $stmt_perm->execute(['Administrateur', $mod, $val ? 1 : 0]);
        }
        echo "✅ Droits par défaut initialisés pour l'Administrateur.<br>";
    } else {
        echo "ℹ️ Droits déjà configurés.<br>";
    }

} catch (PDOException $e) {
    echo "❌ Erreur initialisation droits : " . $e->getMessage() . "<br>";
}

echo "<br><strong>Opérations terminées.</strong>";
?>

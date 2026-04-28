<?php
/**
 * Script de création de l'utilisateur Concepteur
 * À exécuter une seule fois pour créer le compte concepteur/concepteur
 */

require_once 'config/db.php';

try {
    // Vérifier d'abord si le rôle Concepteur existe dans l'ENUM
    $checkEnum = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'role'");
    $row = $checkEnum->fetch(PDO::FETCH_ASSOC);

    echo "<h2>Vérification de la structure de la table...</h2>";
    echo "<p>Type actuel du champ 'role': " . $row['Type'] . "</p>";

    // Vérifier si 'Concepteur' est déjà dans l'ENUM
    if (strpos($row['Type'], 'Concepteur') === false) {
        echo "<p style='color: orange;'>⚠️ Le rôle 'Concepteur' n'existe pas dans l'ENUM. Ajout en cours...</p>";

        // Modifier l'ENUM pour ajouter 'Concepteur'
        $pdo->exec("ALTER TABLE utilisateurs
                    MODIFY COLUMN role ENUM('Administrateur', 'Enseignant', 'Personnel', 'Concepteur')
                    NOT NULL");

        echo "<p style='color: green;'>✓ Rôle 'Concepteur' ajouté avec succès!</p>";
    } else {
        echo "<p style='color: green;'>✓ Le rôle 'Concepteur' existe déjà dans l'ENUM.</p>";
    }

    // Vérifier si l'utilisateur concepteur existe déjà
    $checkUser = $pdo->prepare("SELECT * FROM utilisateurs WHERE username = 'concepteur'");
    $checkUser->execute();

    if ($checkUser->rowCount() > 0) {
        echo "<p style='color: orange;'>⚠️ L'utilisateur 'concepteur' existe déjà.</p>";

        // Option pour réinitialiser le mot de passe
        $user = $checkUser->fetch();
        $newPassword = password_hash('concepteur', PASSWORD_BCRYPT);

        $updateStmt = $pdo->prepare("UPDATE utilisateurs
                                     SET password_hash = ?, role = 'Concepteur'
                                     WHERE username = 'concepteur'");
        $updateStmt->execute([$newPassword]);

        echo "<p style='color: green;'>✓ Mot de passe de l'utilisateur 'concepteur' réinitialisé!</p>";
        echo "<p><strong>Vous pouvez maintenant vous connecter avec:</strong></p>";
        echo "<ul>";
        echo "<li>Nom d'utilisateur: <strong>concepteur</strong></li>";
        echo "<li>Mot de passe: <strong>concepteur</strong></li>";
        echo "</ul>";

    } else {
        echo "<p style='color: blue;'>Création de l'utilisateur 'concepteur'...</p>";

        // Créer l'utilisateur concepteur
        $passwordHash = password_hash('concepteur', PASSWORD_BCRYPT);

        $insertStmt = $pdo->prepare("INSERT INTO utilisateurs (username, password_hash, role)
                                     VALUES ('concepteur', ?, 'Concepteur')");
        $insertStmt->execute([$passwordHash]);

        echo "<p style='color: green;'>✓ Utilisateur 'concepteur' créé avec succès!</p>";
        echo "<p><strong>Identifiants de connexion:</strong></p>";
        echo "<ul>";
        echo "<li>Nom d'utilisateur: <strong>concepteur</strong></li>";
        echo "<li>Mot de passe: <strong>concepteur</strong></li>";
        echo "</ul>";
    }

    echo "<hr>";
    echo "<p style='color: green; font-size: 18px;'><strong>✓ Configuration terminée avec succès!</strong></p>";
    echo "<p><a href='index.php'>← Retour à la page de connexion</a></p>";

    // Afficher tous les utilisateurs pour vérification
    echo "<h3>Liste des utilisateurs dans la base:</h3>";
    $allUsers = $pdo->query("SELECT id, username, role FROM utilisateurs ORDER BY id");
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>ID</th><th>Username</th><th>Rôle</th></tr>";
    foreach ($allUsers as $u) {
        echo "<tr><td>{$u['id']}</td><td>{$u['username']}</td><td>{$u['role']}</td></tr>";
    }
    echo "</table>";

} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Code d'erreur: " . $e->getCode() . "</p>";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Création Utilisateur Concepteur</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        h2 { color: #333; }
        p { line-height: 1.6; }
        table {
            background: white;
            margin: 20px 0;
        }
        th {
            background-color: #4CAF50;
            color: white;
        }
    </style>
</head>
<body>
</body>
</html>

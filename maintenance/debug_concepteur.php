<?php
/**
 * Script de diagnostic pour l'utilisateur Concepteur
 * Permet de voir l'état actuel et de tester la connexion
 */

require_once 'config/db.php';

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Diagnostic Utilisateur Concepteur</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        .info { color: blue; }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            margin: 20px 0;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #4CAF50;
            color: white;
        }
        .section {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
        .test-result {
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
        }
        .test-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }
        .test-fail {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <h1>🔍 Diagnostic Utilisateur Concepteur</h1>";

try {
    // 1. Vérifier la structure de la table utilisateurs
    echo "<div class='section'>";
    echo "<h2>1️⃣ Structure de la table utilisateurs</h2>";

    $checkEnum = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'role'");
    $row = $checkEnum->fetch(PDO::FETCH_ASSOC);

    echo "<p><strong>Type du champ 'role':</strong> <code>" . htmlspecialchars($row['Type']) . "</code></p>";

    if (strpos($row['Type'], 'Concepteur') !== false) {
        echo "<p class='success'>✓ Le rôle 'Concepteur' est présent dans l'ENUM</p>";
    } else {
        echo "<p class='error'>✗ Le rôle 'Concepteur' est ABSENT de l'ENUM</p>";
        echo "<p class='warning'>⚠️ Vous devez exécuter le script create_concepteur.php pour l'ajouter</p>";
    }
    echo "</div>";

    // 2. Vérifier l'existence de l'utilisateur concepteur
    echo "<div class='section'>";
    echo "<h2>2️⃣ Recherche de l'utilisateur 'concepteur'</h2>";

    $checkUser = $pdo->prepare("SELECT id, username, role, password_hash, enseignant_id FROM utilisateurs WHERE username = 'concepteur'");
    $checkUser->execute();

    if ($checkUser->rowCount() > 0) {
        $user = $checkUser->fetch();
        echo "<p class='success'>✓ L'utilisateur 'concepteur' existe dans la base de données</p>";
        echo "<table>";
        echo "<tr><th>Champ</th><th>Valeur</th></tr>";
        echo "<tr><td>ID</td><td>" . $user['id'] . "</td></tr>";
        echo "<tr><td>Username</td><td>" . htmlspecialchars($user['username']) . "</td></tr>";
        echo "<tr><td>Rôle</td><td>" . htmlspecialchars($user['role']) . "</td></tr>";
        echo "<tr><td>Password Hash</td><td>" . substr($user['password_hash'], 0, 30) . "...</td></tr>";
        echo "<tr><td>Enseignant ID</td><td>" . ($user['enseignant_id'] ?? 'NULL') . "</td></tr>";
        echo "</table>";

        // 3. Tester la vérification du mot de passe
        echo "<h3>Test de vérification du mot de passe</h3>";

        $testPassword = 'concepteur';
        $isValid = password_verify($testPassword, $user['password_hash']);

        if ($isValid) {
            echo "<div class='test-result test-success'>";
            echo "<p class='success'>✓ Le mot de passe 'concepteur' est VALIDE</p>";
            echo "<p>La connexion devrait fonctionner normalement.</p>";
            echo "</div>";
        } else {
            echo "<div class='test-result test-fail'>";
            echo "<p class='error'>✗ Le mot de passe 'concepteur' est INVALIDE</p>";
            echo "<p>Le hash stocké ne correspond pas au mot de passe 'concepteur'.</p>";
            echo "<p class='warning'>⚠️ Solution: Réexécutez le script create_concepteur.php pour réinitialiser le mot de passe</p>";
            echo "</div>";
        }

        // Test avec différents mots de passe courants
        echo "<h4>Test avec d'autres mots de passe possibles:</h4>";
        $testPasswords = ['admin', 'password', '123456', 'Concepteur', 'CONCEPTEUR'];
        foreach ($testPasswords as $testPwd) {
            if (password_verify($testPwd, $user['password_hash'])) {
                echo "<p class='info'>✓ Le mot de passe est: <strong>" . htmlspecialchars($testPwd) . "</strong></p>";
            }
        }

    } else {
        echo "<p class='error'>✗ L'utilisateur 'concepteur' N'EXISTE PAS dans la base de données</p>";
        echo "<p class='warning'>⚠️ Vous devez exécuter le script create_concepteur.php pour le créer</p>";
    }
    echo "</div>";

    // 4. Liste de tous les utilisateurs
    echo "<div class='section'>";
    echo "<h2>3️⃣ Liste complète des utilisateurs</h2>";

    $allUsers = $pdo->query("SELECT id, username, role, enseignant_id FROM utilisateurs ORDER BY id");
    echo "<table>";
    echo "<tr><th>ID</th><th>Username</th><th>Rôle</th><th>Enseignant ID</th></tr>";

    $hasConcepteur = false;
    foreach ($allUsers as $u) {
        $highlight = ($u['username'] === 'concepteur') ? " style='background-color: #ffffcc;'" : "";
        if ($u['username'] === 'concepteur') $hasConcepteur = true;
        echo "<tr{$highlight}>";
        echo "<td>{$u['id']}</td>";
        echo "<td>" . htmlspecialchars($u['username']) . "</td>";
        echo "<td>" . htmlspecialchars($u['role']) . "</td>";
        echo "<td>" . ($u['enseignant_id'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    if (!$hasConcepteur) {
        echo "<p class='warning'>⚠️ Aucun utilisateur 'concepteur' trouvé dans la liste</p>";
    }
    echo "</div>";

    // 5. Recommandations
    echo "<div class='section'>";
    echo "<h2>4️⃣ Recommandations</h2>";

    $problems = [];
    $solutions = [];

    // Vérifier les problèmes
    $checkUser2 = $pdo->prepare("SELECT password_hash FROM utilisateurs WHERE username = 'concepteur'");
    $checkUser2->execute();

    if ($checkUser2->rowCount() === 0) {
        $problems[] = "L'utilisateur 'concepteur' n'existe pas";
        $solutions[] = "Exécuter <code>create_concepteur.php</code> pour créer l'utilisateur";
    } else {
        $user2 = $checkUser2->fetch();
        if (!password_verify('concepteur', $user2['password_hash'])) {
            $problems[] = "Le mot de passe de l'utilisateur 'concepteur' n'est pas 'concepteur'";
            $solutions[] = "Réexécuter <code>create_concepteur.php</code> pour réinitialiser le mot de passe";
        }
    }

    if (strpos($row['Type'], 'Concepteur') === false) {
        $problems[] = "Le rôle 'Concepteur' n'existe pas dans la structure de la table";
        $solutions[] = "Exécuter <code>create_concepteur.php</code> pour ajouter le rôle";
    }

    if (empty($problems)) {
        echo "<div class='test-result test-success'>";
        echo "<p class='success'>✓ Tout semble correct ! Vous devriez pouvoir vous connecter avec:</p>";
        echo "<ul>";
        echo "<li><strong>Username:</strong> concepteur</li>";
        echo "<li><strong>Password:</strong> concepteur</li>";
        echo "</ul>";
        echo "<p><a href='index.php' style='padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 5px;'>Aller à la page de connexion</a></p>";
        echo "</div>";
    } else {
        echo "<div class='test-result test-fail'>";
        echo "<h3>Problèmes détectés:</h3>";
        echo "<ul>";
        foreach ($problems as $problem) {
            echo "<li class='error'>" . $problem . "</li>";
        }
        echo "</ul>";

        echo "<h3>Solutions:</h3>";
        echo "<ol>";
        foreach ($solutions as $solution) {
            echo "<li>" . $solution . "</li>";
        }
        echo "</ol>";

        echo "<p><a href='create_concepteur.php' style='padding: 10px 20px; background: #ff9800; color: white; text-decoration: none; border-radius: 5px;'>Exécuter create_concepteur.php</a></p>";
        echo "</div>";
    }
    echo "</div>";

} catch (PDOException $e) {
    echo "<div class='section'>";
    echo "<p class='error'>❌ Erreur de base de données: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Code:</strong> " . $e->getCode() . "</p>";
    echo "</div>";
}

echo "<div class='section'>";
echo "<p><a href='index.php'>← Retour à la page de connexion</a></p>";
echo "</div>";

echo "</body></html>";
?>

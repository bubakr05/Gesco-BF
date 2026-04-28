<?php

// Database connection variables from C:\wamp64\www\1gesco\config\db.php
$host = '127.0.0.1';
$db = 'gesco_eco';
$user = 'root';
$pass = ''; // Mot de passe vide comme trouvé dans bd.php
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "Connexion à la base de données réussie.\n";
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Dummy IDs for demonstration
$annee_scolaires_id = 1; // Assuming an active school year ID

// Sample data to simulate student progression and decline
$notes_data = [
    // Student 1: Progression in Maths (eleve_id=1, matiere_id=1)
    ['eleve_id' => 1, 'matiere_id' => 1, 'trimestre' => 1, 'type_evaluation' => 'Interro', 'note' => 8, 'note_sur' => 20, 'date_evaluation' => '2023-10-10'],
    ['eleve_id' => 1, 'matiere_id' => 1, 'trimestre' => 1, 'type_evaluation' => 'Devoir', 'note' => 10, 'note_sur' => 20, 'date_evaluation' => '2023-11-05'],
    ['eleve_id' => 1, 'matiere_id' => 1, 'trimestre' => 2, 'type_evaluation' => 'Interro', 'note' => 12, 'note_sur' => 20, 'date_evaluation' => '2024-01-15'],
    ['eleve_id' => 1, 'matiere_id' => 1, 'trimestre' => 2, 'type_evaluation' => 'Projet', 'note' => 14, 'note_sur' => 20, 'date_evaluation' => '2024-02-20'],

    // Student 2: Declining in French (eleve_id=2, matiere_id=2)
    ['eleve_id' => 2, 'matiere_id' => 2, 'trimestre' => 1, 'type_evaluation' => 'Devoir', 'note' => 15, 'note_sur' => 20, 'date_evaluation' => '2023-10-12'],
    ['eleve_id' => 2, 'matiere_id' => 2, 'trimestre' => 1, 'type_evaluation' => 'Interro', 'note' => 13, 'note_sur' => 20, 'date_evaluation' => '2023-11-10'],
    ['eleve_id' => 2, 'matiere_id' => 2, 'trimestre' => 2, 'type_evaluation' => 'Devoir', 'note' => 10, 'note_sur' => 20, 'date_evaluation' => '2024-01-20'],
    ['eleve_id' => 2, 'matiere_id' => 2, 'trimestre' => 2, 'type_evaluation' => 'Projet', 'note' => 8, 'note_sur' => 20, 'date_evaluation' => '2024-02-25'],

    // Student 3: Stable, average in English (eleve_id=3, matiere_id=3)
    ['eleve_id' => 3, 'matiere_id' => 3, 'trimestre' => 1, 'type_evaluation' => 'Interro', 'note' => 11, 'note_sur' => 20, 'date_evaluation' => '2023-10-15'],
    ['eleve_id' => 3, 'matiere_id' => 3, 'trimestre' => 1, 'type_evaluation' => 'Devoir', 'note' => 10, 'note_sur' => 20, 'date_evaluation' => '2023-11-15'],
    ['eleve_id' => 3, 'matiere_id' => 3, 'trimestre' => 2, 'type_evaluation' => 'Interro', 'note' => 12, 'note_sur' => 20, 'date_evaluation' => '2024-01-25'],
    ['eleve_id' => 3, 'matiere_id' => 3, 'trimestre' => 2, 'type_evaluation' => 'Devoir', 'note' => 11, 'note_sur' => 20, 'date_evaluation' => '2024-03-01'],

    // Student 4: Fluctuating in Maths, needs help (eleve_id=4, matiere_id=1)
    ['eleve_id' => 4, 'matiere_id' => 1, 'trimestre' => 1, 'type_evaluation' => 'Interro', 'note' => 7, 'note_sur' => 20, 'date_evaluation' => '2023-10-18'],
    ['eleve_id' => 4, 'matiere_id' => 1, 'trimestre' => 1, 'type_evaluation' => 'Devoir', 'note' => 11, 'note_sur' => 20, 'date_evaluation' => '2023-11-18'],
    ['eleve_id' => 4, 'matiere_id' => 1, 'trimestre' => 2, 'type_evaluation' => 'Interro', 'note' => 6, 'note_sur' => 20, 'date_evaluation' => '2024-01-28'],
    ['eleve_id' => 4, 'matiere_id' => 1, 'trimestre' => 2, 'type_evaluation' => 'Devoir', 'note' => 9, 'note_sur' => 20, 'date_evaluation' => '2024-03-05'],

    // Student 5: Generally low in French (eleve_id=5, matiere_id=2)
    ['eleve_id' => 5, 'matiere_id' => 2, 'trimestre' => 1, 'type_evaluation' => 'Interro', 'note' => 5, 'note_sur' => 20, 'date_evaluation' => '2023-10-20'],
    ['eleve_id' => 5, 'matiere_id' => 2, 'trimestre' => 1, 'type_evaluation' => 'Devoir', 'note' => 7, 'note_sur' => 20, 'date_evaluation' => '2023-11-20'],
    ['eleve_id' => 5, 'matiere_id' => 2, 'trimestre' => 2, 'type_evaluation' => 'Interro', 'note' => 6, 'note_sur' => 20, 'date_evaluation' => '2024-02-01'],
    ['eleve_id' => 5, 'matiere_id' => 2, 'trimestre' => 2, 'type_evaluation' => 'Projet', 'note' => 4, 'note_sur' => 20, 'date_evaluation' => '2024-03-10'],
];

$stmt = $pdo->prepare(
    'INSERT INTO notes (eleve_id, matiere_id, annee_scolaires_id, trimestre, type_evaluation, note, note_sur, date_evaluation)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);

$pdo->beginTransaction();
try {
    foreach ($notes_data as $data) {
        $stmt->execute([
            $data['eleve_id'],
            $data['matiere_id'],
            $annee_scolaires_id,
            $data['trimestre'],
            $data['type_evaluation'],
            $data['note'],
            $data['note_sur'],
            $data['date_evaluation']
        ]);
    }
    $pdo->commit();
    echo "20 notes ont été insérées avec succès dans la table 'notes'.\n";
} catch (\Exception $e) {
    $pdo->rollBack();
    echo "Erreur lors de l'insertion des notes : " . $e->getMessage() . "\n";
}

$pdo = null; // Close the connection

?>

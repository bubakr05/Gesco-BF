<?php
require 'session_check.php'; require 'config/db.php';
$url = 'planning.php?classe_id=' . $_POST['classe_id'];
function normalize_time($t) {
    $t = trim($t);
    if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $t, $m)) {
        return sprintf('%02d:%02d:00', (int)$m[1], (int)$m[2]);
    }
    return null;
}
if ($_POST['action'] == 'add') {
    $hd = normalize_time($_POST['heure_debut']);
    $hf = normalize_time($_POST['heure_fin']);
    if ($hd === null || $hf === null) {
        header('Location: ' . $url . '&error=Heure invalide (HH:MM)');
        exit;
    }
    $pdo->prepare('INSERT INTO emploi_du_temps (classe_id, matiere_id, jour, heure_debut, heure_fin) VALUES (?,?,?,?,?)')
        ->execute([$_POST['classe_id'], $_POST['matiere_id'], $_POST['jour'], $hd, $hf]);
} elseif ($_POST['action'] == 'delete') {
    $pdo->prepare('DELETE FROM emploi_du_temps WHERE id=?')->execute([$_POST['emploi_id']]);

} elseif ($_POST['action'] == 'add_event') {
    // Ajout d'un événement (Admin seulement)
    if ($role != 'Administrateur') die('Accès refusé');
    
    $pdo->prepare('INSERT INTO evenements (titre, type, date_debut, date_fin, description) VALUES (?,?,?,?,?)')
        ->execute([
            $_POST['titre'], 
            $_POST['type'], 
            $_POST['date_debut'], 
            $_POST['date_fin'], 
            $_POST['description']
        ]);
        
    $url = 'planning.php?success=Événement ajouté';

} elseif ($_POST['action'] == 'delete_event') {
    // Suppression d'un événement (Admin seulement)
    if ($role != 'Administrateur') die('Accès refusé');
    
    $pdo->prepare('DELETE FROM evenements WHERE id=?')->execute([$_POST['event_id']]);
    $url = 'planning.php?success=Événement supprimé';

} elseif ($_POST['action'] == 'edit_event') {
    // Modification d'un événement (Admin seulement)
    if ($role != 'Administrateur') die('Accès refusé');

    $pdo->prepare('UPDATE evenements SET titre=?, type=?, date_debut=?, date_fin=?, description=? WHERE id=?')
        ->execute([
            $_POST['titre'], 
            $_POST['type'], 
            $_POST['date_debut'], 
            $_POST['date_fin'], 
            $_POST['description'],
            $_POST['event_id']
        ]);
        
    $url = 'planning.php?success=Événement modifié';

} elseif ($_POST['action'] == 'toggle_events') {
    // Bascule de visibilité (Admin seulement)
    if ($role != 'Administrateur') die('Accès refusé');
    
    $status = isset($_POST['visible']) ? 1 : 0;
    $pdo->prepare('UPDATE ecole_info SET afficher_evenements = ? WHERE id = 1')->execute([$status]);
    $url = 'planning.php?success=Visibilité mise à jour';
}

header('Location: ' . $url);
?>

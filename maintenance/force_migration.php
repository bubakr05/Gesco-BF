<?php
require 'session_check.php';
require 'config/db.php';

if ($role != 'Administrateur') exit;

/**
 * Script de récupération pour les élèves restés "bloqués" dans l'ancienne année
 */

$id_source = 1; // 2025-2026
$id_cible = 2;  // 2026-2027

echo "<h2>Relance de la migration pour les élèves restés en 2025-2026</h2>";

// On inclut la fonction de calcul (copie de promotion_action.php)
function recover_calculerMoyenne(PDO $pdo, $eleve_id, $classe_id, $annee_id) {
    $stmt_niv = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
    $stmt_niv->execute([$classe_id]);
    $niveau = $stmt_niv->fetchColumn();
    if (!$niveau) return 0;

    $stmt_mat = $pdo->prepare('SELECT id, sur_combien FROM matieres WHERE niveau = ?');
    $stmt_mat->execute([$niveau]);
    $matieres = $stmt_mat->fetchAll();
    if (empty($matieres)) return 0;

    $somme_trimestres = 0;
    $trimestres_avec_notes = 0;

    for ($t=1; $t<=3; $t++) {
        $pts = 0; $max = 0; $has_notes = false;
        foreach ($matieres as $m) {
            $stmt_n = $pdo->prepare("SELECT note FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition' LIMIT 1");
            $stmt_n->execute([$eleve_id, $m['id'], $t, $annee_id]);
            $n = $stmt_n->fetch();
            if ($n === false) {
                $stmt_alt = $pdo->prepare("SELECT AVG(note) FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation != 'Composition'");
                $stmt_alt->execute([$eleve_id, $m['id'], $t, $annee_id]);
                $n_alt = $stmt_alt->fetchColumn();
                if ($n_alt !== null) { $pts += (float)$n_alt; $has_notes = true; }
            } else { $pts += (float)$n['note']; $has_notes = true; }
            $max += (float)$m['sur_combien'];
        }
        if ($has_notes && $max > 0) { $somme_trimestres += ($pts / $max) * 10; $trimestres_avec_notes++; }
    }
    return ($trimestres_avec_notes > 0) ? ($somme_trimestres / $trimestres_avec_notes) : -1;
}

function getNiveauSuivant($niveau_actuel) {
    $map = ['CP1'=>'CP2','CP2'=>'CE1','CE1'=>'CE2','CE2'=>'CM1','CM1'=>'CM2','CM2'=>'FIN'];
    return $map[$niveau_actuel] ?? null;
}

// Trouver les élèves restés dans l'année source
$stmt = $pdo->prepare('SELECT e.*, c.niveau, c.section FROM eleves e JOIN classes c ON e.classe_id = c.id WHERE c.annee_scolaires_id = ?');
$stmt->execute([$id_source]);
$eleves = $stmt->fetchAll();

echo "Élèves trouvés en source : " . count($eleves) . "<br>";

$success = 0;
foreach ($eleves as $eleve) {
    $moyenne = recover_calculerMoyenne($pdo, $eleve['id'], $eleve['classe_id'], $id_source);
    $admis = ($moyenne >= 5);
    $nouvelle_classe_id = null;
    $nouveau_statut = 'Actif';

    if ($eleve['niveau'] == 'CM2') {
        if ($admis) { $nouveau_statut = 'Diplômé'; } 
        else {
            $stmt_c = $pdo->prepare('SELECT id FROM classes WHERE niveau="CM2" AND annee_scolaires_id=? LIMIT 1');
            $stmt_c->execute([$id_cible]);
            $nouvelle_classe_id = $stmt_c->fetchColumn(); $nouveau_statut = 'Redoublant';
        }
    } else {
        $niv_suiv = $admis ? getNiveauSuivant($eleve['niveau']) : $eleve['niveau'];
        $nouveau_statut = $admis ? 'Actif' : 'Redoublant';
        $stmt_c = $pdo->prepare('SELECT id FROM classes WHERE niveau=? AND annee_scolaires_id=? LIMIT 1');
        $stmt_c->execute([$niv_suiv, $id_cible]);
        $nouvelle_classe_id = $stmt_c->fetchColumn();
    }

    $stmt_up = $pdo->prepare('UPDATE eleves SET classe_id = ?, statut = ? WHERE id = ?');
    if($stmt_up->execute([$nouvelle_classe_id, $nouveau_statut, $eleve['id']])) $success++;
}

echo "Migration manuelle terminée : $success élèves traités.<br>";
echo "<a href='dashboard.php'>Retour au tableau de bord</a>";

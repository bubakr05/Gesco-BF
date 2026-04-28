<?php
require 'session_check.php'; 
require 'config/db.php';

if ($role != 'Administrateur') exit;

// Créer la table de logs migration si elle n'existe pas
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS migration_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        annee_source_id INT,
        annee_cible_id INT,
        admin_id INT,
        date_migration DATETIME DEFAULT CURRENT_TIMESTAMP,
        statut ENUM('Succès', 'Erreur', 'Annulée'),
        promus INT DEFAULT 0,
        redoublants INT DEFAULT 0,
        diplomes INT DEFAULT 0,
        messages TEXT
    )");
} catch (Exception $e) {
    // Ignore if table exists
}

function getNiveauSuivant($niveau_actuel) {
    $map = [
        'CP1' => 'CP2',
        'CP2' => 'CE1',
        'CE1' => 'CE2',
        'CE2' => 'CM1',
        'CM1' => 'CM2',
        'CM2' => 'FIN'
    ];
    return $map[$niveau_actuel] ?? null;
}

function calculerMoyenneAnnuelleSur10(PDO $pdo, $eleve_id, $classe_id, $annee_id) {
    $infos = ['moyenne' => -1, 'trimestres_manquants' => [], 'notes_manquantes' => false];
    
    try {
        $stmt_niv = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
        $stmt_niv->execute([$classe_id]);
        $niveau = $stmt_niv->fetchColumn();
        if (!$niveau) return $infos;

        $is_cm = in_array($niveau, ['CM1', 'CM2']);

        // Récupérer les matières
        $stmt_mat = $pdo->prepare('SELECT id, libelle as nom, sur_combien FROM matieres WHERE niveau = ?');
        $stmt_mat->execute([$niveau]);
        $matieres = $stmt_mat->fetchAll();
        if (empty($matieres)) return $infos;

        $somme_moyennes_trim = 0;
        $trimestres_valides = 0;

        for ($t=1; $t<=3; $t++) {
            $total_pts_pond = 0; 
            $total_coef = 0;
            $has_notes_in_trim = false;

            foreach ($matieres as $m) {
                // Exclusion CM2 : Sport / Épreuve Physique (cohérence avec bulletins)
                if ($niveau == 'CM2' && (stripos($m['nom'], 'Physique') !== false || stripos($m['nom'], 'Sport') !== false)) {
                    continue;
                }

                // Règle Coefficient : CP1-CE2 = 1 | CM1-CM2 = 1 si /10, 2 si /20
                $sur_combien = (float)$m['sur_combien'];
                $coef = ($is_cm && $sur_combien > 10) ? 2.0 : 1.0;

                // 1. Priorité : Composition
                $stmt_n = $pdo->prepare("SELECT note, note_sur FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation='Composition' LIMIT 1");
                $stmt_n->execute([$eleve_id, $m['id'], $t, $annee_id]);
                $n = $stmt_n->fetch();
                
                if ($n !== false) {
                    $note = (float)$n['note'];
                    $note_sur = (float)$n['note_sur'];
                    // Ramener la note sur 10 avant d'appliquer le coef
                    $note_10 = ($note / $note_sur) * 10;
                    $total_pts_pond += ($note_10 * $coef);
                    $total_coef += $coef;
                    $has_notes_in_trim = true;
                } else {
                    // 2. Fallback : moyenne des évaluations continues
                    $stmt_alt = $pdo->prepare("SELECT note, note_sur FROM notes WHERE eleve_id=? AND matiere_id=? AND trimestre=? AND annee_scolaires_id=? AND type_evaluation != 'Composition'");
                    $stmt_alt->execute([$eleve_id, $m['id'], $t, $annee_id]);
                    $notes_alt = $stmt_alt->fetchAll();
                    
                    if (!empty($notes_alt)) {
                        $sum_alt_10 = 0;
                        foreach($notes_alt as $na) {
                            $sum_alt_10 += ((float)$na['note'] / (float)$na['note_sur']) * 10;
                        }
                        $avg_alt_10 = $sum_alt_10 / count($notes_alt);
                        $total_pts_pond += ($avg_alt_10 * $coef);
                        $total_coef += $coef;
                        $has_notes_in_trim = true;
                    }
                }
            }
            
            if ($has_notes_in_trim && $total_coef > 0) {
                // Moyenne du trimestre déjà sur 10 par construction
                $moy_trim_sur_10 = $total_pts_pond / $total_coef;
                $somme_moyennes_trim += $moy_trim_sur_10;
                $trimestres_valides++;
            } else {
                $infos['trimestres_manquants'][] = $t;
            }
        }
        
        if ($trimestres_valides > 0) {
            $infos['moyenne'] = $somme_moyennes_trim / $trimestres_valides;
        }
        
        return $infos;
    } catch (Exception $e) {
        return $infos;
    }
}

function calculerMoyenneCEPSur10(PDO $pdo, $eleve_id, $classe_id, $annee_id) {
    $infos = ['moyenne' => -1, 'absent_cep' => true];
    
    try {
        $stmt_niv = $pdo->prepare('SELECT niveau FROM classes WHERE id = ?');
        $stmt_niv->execute([$classe_id]);
        $niveau = $stmt_niv->fetchColumn();
        if (!$niveau) return $infos;

        // Récupérer les notes CEP
        $sql = "SELECT n.note, n.note_sur, m.sur_combien as matiere_sur
                FROM notes n
                JOIN matieres m ON n.matiere_id = m.id
                WHERE n.eleve_id = ? AND n.type_evaluation = 'CEP' AND n.annee_scolaires_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$eleve_id, $annee_id]);
        $notes = $stmt->fetchAll();
        
        if (!empty($notes)) {
            $total_pts_pond = 0;
            $total_coef = 0;
            foreach ($notes as $n) {
                $note = (float)$n['note'];
                $sur_pour_coef = (float)$n['matiere_sur'];
                $coef = ($sur_pour_coef > 10) ? 2.0 : 1.0;
                
                $note_10 = ($note / (float)$n['note_sur']) * 10;
                $total_pts_pond += ($note_10 * $coef);
                $total_coef += $coef;
            }
            
            if ($total_coef > 0) {
                $infos['moyenne'] = $total_pts_pond / $total_coef;
                $infos['absent_cep'] = false;
            }
        }
        
        return $infos;
    } catch (Exception $e) {
        return $infos;
    }
}


function enregistrerMigration($pdo, $annee_source, $annee_cible, $statut, $promus, $redoublants, $diplomes, $messages) {
    try {
        $admin_id = $_SESSION['user_id'] ?? null;
        $stmt = $pdo->prepare('INSERT INTO migration_logs (annee_source_id, annee_cible_id, admin_id, statut, promus, redoublants, diplomes, messages) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([$annee_source, $annee_cible, $admin_id, $statut, $promus, $redoublants, $diplomes, $messages]);
    } catch (Exception $e) {
        // Ignore logging errors
    }
}

$action = $_POST['action'] ?? null;
$id_source = $_POST['annee_source'];
$id_cible  = $_POST['annee_cible'];
$seuil     = (float)$_POST['seuil_passage'];
$mode      = $_POST['mode'] ?? 'preview';

if ($id_source == $id_cible) {
    header('Location: promotion.php?error=L\'année source et cible doivent être différentes.');
    exit;
}

$stmt_check_source = $pdo->prepare('SELECT id FROM annees_scolaires WHERE id = ?');
$stmt_check_source->execute([$id_source]);
if (!$stmt_check_source->fetch()) {
    header('Location: promotion.php?error=L\'année source sélectionnée n\'existe pas.');
    exit;
}

$stmt_check_cible = $pdo->prepare('SELECT id FROM annees_scolaires WHERE id = ?');
$stmt_check_cible->execute([$id_cible]);
if (!$stmt_check_cible->fetch()) {
    header('Location: promotion.php?error=L\'année cible sélectionnée n\'existe pas.');
    exit;
}

try {
    $pdo->beginTransaction();
    // 1. Initialiser le mappage des classes (Niveau/Section Source -> Niveau/Section Cible)
    $stmt_classes = $pdo->prepare('SELECT * FROM classes WHERE annee_scolaires_id = ?');
    $stmt_classes->execute([$id_source]);
    $classes_source = $stmt_classes->fetchAll();

    foreach ($classes_source as $cls) {
        // Vérifier si la classe existe déjà dans l'année cible, sinon la créer
        $stmt_check = $pdo->prepare('SELECT id FROM classes WHERE niveau = ? AND section = ? AND annee_scolaires_id = ?');
        $stmt_check->execute([$cls['niveau'], $cls['section'], $id_cible]);
        $new_class_id = $stmt_check->fetchColumn();

        if (!$new_class_id) {
            $stmt_ins = $pdo->prepare('INSERT INTO classes (niveau, section, annee_scolaires_id, effectif_max) VALUES (?, ?, ?, ?)');
            $stmt_ins->execute([$cls['niveau'], $cls['section'], $id_cible, $cls['effectif_max']]);
        }
    }

    // 2. Récupérer les élèves actifs
    $stmt_eleves = $pdo->prepare('SELECT e.*, i.classe_id, c.niveau, c.section 
                                  FROM eleves e 
                                  JOIN inscriptions i ON e.id = i.eleve_id 
                                  JOIN classes c ON i.classe_id = c.id
                                  WHERE i.annee_id = ? AND e.statut IN ("Actif", "Redoublant", "Diplômé")
                                  ORDER BY FIELD(c.niveau, "CM2", "CM1", "CE2", "CE1", "CP2", "CP1")');
    $stmt_eleves->execute([$id_source]);
    $eleves = $stmt_eleves->fetchAll();

    $decisions = [];
    $compteur_promus = 0;
    $compteur_redoublants = 0;
    $compteur_diplomes = 0;
    $alertes_donnees = [];

    foreach ($eleves as $eleve) {
        $res_calcul = calculerMoyenneAnnuelleSur10($pdo, $eleve['id'], $eleve['classe_id'], $id_source);
        $moyenne_annuelle = $res_calcul['moyenne'];
        
        if (!empty($res_calcul['trimestres_manquants'])) {
            $alertes_donnees[] = "{$eleve['nom']} {$eleve['prenoms']} : Manque T" . implode(',', $res_calcul['trimestres_manquants']);
        }

        $niveau_actuel = $eleve['niveau'];
        $section_actuelle = $eleve['section'];
        $nouvelle_classe_id = null;
        $nouveau_statut_global = 'Actif'; // Presque tout le monde devient 'Actif' dans la nouvelle année
        $est_redoublant = 0;
        $raison = '';

        if ($niveau_actuel == 'CM2') {
            // Logique CM2 : Admission CEP
            // Priorité 1 : Le statut 'Diplômé' déjà enregistré (via délibération manuelle)
            // Priorité 2 : Calcul auto de la moyenne CEP
            $moy_cep = -1;
            $admis_cep = ($eleve['statut'] == 'Diplômé');
            
            if (!$admis_cep) {
                $res_cep = calculerMoyenneCEPSur10($pdo, $eleve['id'], $eleve['classe_id'], $id_source);
                if (!$res_cep['absent_cep']) {
                    $moy_cep = $res_cep['moyenne'];
                    $admis_cep = ($moy_cep >= 5); // Seuil 5/10 car la moyenne est sur 10
                }
            }

            if ($admis_cep) {
                $compteur_diplomes++;
                $nouveau_statut_global = 'Diplômé';
                $nouvelle_classe_id = null; // Quitte l'école
                $raison = "Admis au CEP" . ($moy_cep > 0 ? " (" . number_format($moy_cep, 2) . "/10)" : "");
            } else {
                // Redouble CM2
                $compteur_redoublants++;
                $est_redoublant = 1;
                $stmt_cls = $pdo->prepare('SELECT id FROM classes WHERE niveau = "CM2" AND section = ? AND annee_scolaires_id = ?');
                $stmt_cls->execute([$section_actuelle, $id_cible]);
                $nouvelle_classe_id = $stmt_cls->fetchColumn();
                $raison = "Redouble CM2 (Échec CEP)";
            }
        } else {
            // Logique CP1 à CM1 : Moyenne Annuelle
            if ($moyenne_annuelle >= $seuil) {
                // Promotion
                $niveau_suivant = getNiveauSuivant($niveau_actuel);
                $compteur_promus++;
                $est_redoublant = 0;
                
                $stmt_cls = $pdo->prepare('SELECT id FROM classes WHERE niveau = ? AND section = ? AND annee_scolaires_id = ?');
                $stmt_cls->execute([$niveau_suivant, $section_actuelle, $id_cible]);
                $nouvelle_classe_id = $stmt_cls->fetchColumn();
                $raison = "Promu en $niveau_suivant (Moy: " . number_format($moyenne_annuelle, 2) . "/10)";
            } else {
                // Redoublement
                $compteur_redoublants++;
                $est_redoublant = 1;
                
                $stmt_cls = $pdo->prepare('SELECT id FROM classes WHERE niveau = ? AND section = ? AND annee_scolaires_id = ?');
                $stmt_cls->execute([$niveau_actuel, $section_actuelle, $id_cible]);
                $nouvelle_classe_id = $stmt_cls->fetchColumn();
                $raison = "Redouble " . ($moyenne_annuelle >= 0 ? " (Moy: " . number_format($moyenne_annuelle, 2) . "/10)" : "(Pas de notes)");
            }
        }

        // Sécurité : Si la classe cible n'a pas été trouvée par section, prendre la première du niveau
        if ($nouvelle_classe_id === false && $nouveau_statut_global != 'Diplômé') {
            $stmt_safe = $pdo->prepare('SELECT id FROM classes WHERE niveau = ? AND annee_scolaires_id = ? LIMIT 1');
            $stmt_safe->execute([$est_redoublant ? $niveau_actuel : getNiveauSuivant($niveau_actuel), $id_cible]);
            $nouvelle_classe_id = $stmt_safe->fetchColumn();
        }

        $decisions[] = [
            'eleve_id' => $eleve['id'],
            'nom' => $eleve['nom'],
            'prenoms' => $eleve['prenoms'],
            'niveau_actuel' => $niveau_actuel,
            'section' => $section_actuelle,
            'moyenne' => $moyenne_annuelle,
            'nouvelle_classe_id' => $nouvelle_classe_id ?: null,
            'nouveau_statut_global' => $nouveau_statut_global,
            'est_redoublant' => $est_redoublant,
            'raison' => $raison
        ];
    }

    if ($mode === 'preview') {
        $_SESSION['preview_data'] = [
            'decisions' => $decisions,
            'promus' => $compteur_promus,
            'redoublants' => $compteur_redoublants,
            'diplomes' => $compteur_diplomes,
            'alertes' => $alertes_donnees,
            'annee_source' => $id_source,
            'annee_cible' => $id_cible,
            'seuil' => $seuil
        ];
        
        $pdo->rollBack(); // On annule la création des classes pour le mode aperçu
        header('Location: promotion_preview.php');
        exit;
    }

    foreach ($decisions as $decision) {
        // Mise à jour de la table principale 'eleves'
        // Pour la nouvelle année, presque tous les inscrits sont 'Actif'.
        // On stocke s'ils sont redoublants dans un champ dédié (on suppose qu'il s'appelle 'statut' ou qu'on utilise le redoublant indicateur)
        
        $statut_pour_fiche = $decision['nouveau_statut_global']; // 'Diplômé' ou 'Actif'
        
        // Si c'est un redoublant, on peut marquer 'Redoublant' comme statut principal ou avoir une colonne dédiée.
        // Dans ce système, 'Redoublant' semble être une valeur de la colonne 'statut'.
        $statut_final = ($decision['est_redoublant'] == 1) ? 'Redoublant' : 'Actif';
        if ($decision['nouveau_statut_global'] == 'Diplômé') {
            $statut_final = 'Diplômé';
        }

        $sql_update = 'UPDATE eleves 
                        SET classe_id = ?, 
                            statut = ?, 
                            statut_fin_annee = NULL, 
                            classe_suivante = NULL, 
                            annee_scolaire_statut = ? 
                        WHERE id = ?';
        $pdo->prepare($sql_update)->execute([
            $decision['nouvelle_classe_id'], 
            $statut_final, 
            $id_cible, 
            $decision['eleve_id']
        ]);

        // Inscription dans la nouvelle année (seulement si non diplômé et a une classe)
        if ($decision['nouvelle_classe_id'] && $decision['nouveau_statut_global'] != 'Diplômé') {
            // Utiliser une logique de mise à jour si l'inscription existe déjà (ex: promotion re-lancée)
            $stmt_ins_hist = $pdo->prepare('
                INSERT INTO inscriptions (eleve_id, classe_id, annee_id) 
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE classe_id = VALUES(classe_id)
            ');
            $stmt_ins_hist->execute([$decision['eleve_id'], $decision['nouvelle_classe_id'], $id_cible]);
        }
    }

    // Basculer l'année active
    $pdo->query('UPDATE annees_scolaires SET active = 0');
    $stmt_act = $pdo->prepare('UPDATE annees_scolaires SET active = 1 WHERE id = ?');
    $stmt_act->execute([$id_cible]);

    $pdo->commit();
    $_SESSION['selected_annee_id'] = $id_cible;

    $msg = "Migration réussie : " . $compteur_promus . " promus, " . $compteur_redoublants . " redoublants, " . $compteur_diplomes . " diplômés";
    enregistrerMigration($pdo, $id_source, $id_cible, 'Succès', $compteur_promus, $compteur_redoublants, $compteur_diplomes, $msg);

    $success_msg = "✅ Migration terminée avec succès !<br>";
    $success_msg .= "<strong>Année scolaire active: NOUVELLE ANNÉE</strong><br><br>";
    $success_msg .= "📊 <strong>Résultats :</strong><br>";
    $success_msg .= "✅ Promus / Passés : <strong>$compteur_promus</strong><br>";
    $success_msg .= "🔁 Redoublants : <strong>$compteur_redoublants</strong><br>";
    $success_msg .= "🎓 Diplômés (CEP) : <strong>$compteur_diplomes</strong>";

    if (!empty($alertes_donnees)) {
        $_SESSION['migration_warnings'] = $alertes_donnees;
    }

    header('Location: promotion.php?success=' . urlencode($success_msg));

} catch (Exception $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    enregistrerMigration($pdo, $id_source ?? null, $id_cible ?? null, 'Erreur', 0, 0, 0, $e->getMessage());
    
    header('Location: promotion.php?error=' . urlencode("❌ Erreur : " . $e->getMessage()));
}
?>

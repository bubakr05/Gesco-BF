<?php
require 'session_check.php';
require 'config/db.php';

if (!isset($_GET['id'])) { header('Location: classes.php'); exit; }
$classe_id = (int)$_GET['id'];

// 1. Infos de la Classe & Enseignant
$stmt = $pdo->prepare('SELECT c.*, a.libelle as annee, e.nom, e.prenoms, e.telephone 
                       FROM classes c 
                       JOIN annees_scolaires a ON c.annee_scolaires_id = a.id
                       LEFT JOIN enseignants e ON c.enseignant_id = e.id 
                       WHERE c.id = ?');
$stmt->execute([$classe_id]);
$classe = $stmt->fetch();

if (!$classe) die("Classe introuvable.");

// Sécurité Enseignant : Ne voir que sa classe
if ($role == 'Enseignant' && $_SESSION['enseignant_id'] != $classe['enseignant_id']) {
    die("Accès non autorisé à cette classe.");
}

// 2. Liste des Élèves (Inscrits dans cette classe pour cette année)
$stmt_eleves = $pdo->prepare('
    SELECT e.* 
    FROM eleves e
    JOIN inscriptions i ON e.id = i.eleve_id
    WHERE i.classe_id = ? AND e.statut IN ("Actif", "Redoublant") 
    ORDER BY e.nom, e.prenoms
');
$stmt_eleves->execute([$classe_id]);
$eleves = $stmt_eleves->fetchAll();
$effectif = count($eleves);

// 3. Emploi du temps
$jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
$planning = [];
$stmt_plan = $pdo->prepare('SELECT p.*, m.libelle FROM emploi_du_temps p JOIN matieres m ON p.matiere_id = m.id WHERE p.classe_id = ? ORDER BY p.heure_debut');
$stmt_plan->execute([$classe_id]);
$raw_plan = $stmt_plan->fetchAll();
foreach($raw_plan as $p) { $planning[$p['jour']][] = $p; }

// 4. Statistiques rapides (Moyenne de classe au T1 par exemple)
// (Calcul simplifié pour l'exemple)
$moyenne_classe = 0; // À implémenter si besoin de stats lourdes
$page_title = "Détails de la Classe";
include 'templates/header.php';
?>

<div class="container mt-4">
    <div class="card mb-4 border-primary">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="text-primary mb-0">
                        Classe : <?php echo htmlspecialchars((string)($classe['niveau'] ?? '')); ?> 
                        <?php if(!empty($classe['section'])) echo ' - ' . htmlspecialchars((string)($classe['section'] ?? '')); ?>
                    </h2>
                    <p class="text-muted mb-0">Année : <?php echo $classe['annee']; ?></p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="badge bg-info text-dark p-2 mb-1" style="font-size: 1em;">
                        👨‍🏫 Maître(sse) : <?php echo !empty($classe['nom']) ? htmlspecialchars(trim((string)($classe['prenoms'] ?? '') . ' ' . (string)($classe['nom'] ?? ''))) : 'Non assigné'; ?>
                    </div>
                    <div class="badge bg-success p-2" style="font-size: 1em;">
                        🎓 Effectif : <?php echo $effectif; ?> / <?php echo $classe['effectif_max']; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item"><button class="nav-link active" id="eleves-tab" data-bs-toggle="tab" data-bs-target="#eleves" type="button">Liste des Élèves</button></li>
        <li class="nav-item"><button class="nav-link" id="planning-tab" data-bs-toggle="tab" data-bs-target="#planning" type="button">Emploi du Temps</button></li>
        <li class="nav-item"><button class="nav-link" id="actions-tab" data-bs-toggle="tab" data-bs-target="#actions" type="button">Actions Rapides</button></li>
    </ul>

    <div class="tab-content card card-body border-top-0 shadow-sm" id="myTabContent">
        
        <div class="tab-pane fade show active" id="eleves">
            <div class="d-flex justify-content-between mb-3">
                <h5>Liste nominale</h5>
                <a href="liste_eleves_pdf.php?classe_id=<?php echo $classe_id; ?>" target="_blank" class="btn btn-sm btn-outline-danger">🖨️ Imprimer Liste</a>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-sm table-hover">
                    <thead class="table-light"><tr><th>Matricule</th><th>Nom Prénoms</th><th>Sexe</th><th>Date Naiss.</th><th>Tuteur</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach($eleves as $el): ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string)($el['matricule'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars(trim((string)($el['nom'] ?? '') . ' ' . (string)($el['prenoms'] ?? ''))); ?></td>
                            <td><?php echo $el['sexe']; ?></td>
                            <td><?php echo !empty($el['date_naissance']) ? date('d/m/Y', strtotime((string)$el['date_naissance'])) : '-'; ?></td>
                            <td>
                                <?php 
                                echo htmlspecialchars((string)($el['nom_tuteur'] ?? '')); 
                                if(!empty($el['contact_tuteur'])) echo '<br><small class="text-muted">'.$el['contact_tuteur'].'</small>'; 
                                ?>
                            </td>
                            <td>
                                <a href="eleve_form.php?edit_id=<?php echo $el['id']; ?>" class="btn btn-xs btn-warning" style="padding: 0 5px;">Modif</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($eleves)) echo '<tr><td colspan="6" class="text-center text-muted">Aucun élève</td></tr>'; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="planning">
            <h5>Emploi du temps hebdomadaire</h5>
            <div class="planning-grid">
                <?php foreach($jours as $jour): ?>
                <div class="day-column">
                    <div class="day-header">
                        <?php echo $jour; ?>
                        <?php $count = isset($planning[$jour]) ? count($planning[$jour]) : 0; ?>
                        <span class="badge bg-secondary ms-2"><?php echo $count; ?></span>
                    </div>
                    <div class="day-content">
                        <?php if(!empty($planning[$jour])): ?>
                            <?php usort($planning[$jour], function($a,$b){ return strcmp($a['heure_debut'],$b['heure_debut']); }); ?>
                            <?php foreach($planning[$jour] as $cours): ?>
                                <div class="creneau">
                                    <span class="creneau-time">
                                        <?php echo date('H:i', strtotime($cours['heure_debut'])).' - '.date('H:i', strtotime($cours['heure_fin'])); ?>
                                    </span>
                                    <div class="creneau-matiere"><?php echo htmlspecialchars((string)($cours['libelle'] ?? '')); ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center small py-3">Aucun cours</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-3 text-end">
                <a href="planning.php?classe_id=<?php echo $classe_id; ?>" class="btn btn-sm btn-primary">Modifier le planning</a>
            </div>
        </div>

        <div class="tab-pane fade" id="actions">
            <div class="row">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6>📊 Gestion Notes</h6>
                            <p class="small text-muted">Tableau complet avec moyennes</p>
                            <a href="gestion_notes_classe.php?classe_id=<?php echo $classe_id; ?>" class="btn btn-sm btn-success w-100">Gérer</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6>📝 Notes</h6>
                            <p class="small text-muted">Saisir les notes pour cette classe</p>
                            <a href="saisie_notes.php?classe_id=<?php echo $classe_id; ?>" class="btn btn-sm btn-primary w-100">Saisir</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6>📄 Bulletins</h6>
                            <p class="small text-muted">Imprimer les bulletins de la classe</p>
                            <a href="bulletins.php?classe_id=<?php echo $classe_id; ?>" class="btn btn-sm btn-danger w-100">Voir</a>
                        </div>
                    </div>
                </div>
                <?php if($classe['niveau'] == 'CM2'): ?>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6>🏅 Examen CEP</h6>
                            <p class="small text-muted">Gérer les candidats</p>
                            <a href="cep_suivi_classe.php?classe_id=<?php echo $classe_id; ?>" class="btn btn-sm btn-warning w-100">Gérer</a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script src="public/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
require 'session_check.php';
require 'config/db.php';
require 'includes/functions.php';

// Sample data (The JSON structure requested by Data_Scholar_AI)
$alerts_json = [
    [
        "eleve_id" => 12,
        "nom" => "Kaboré",
        "prenom" => "Aminata",
        "classe" => "3ème A",
        "risque" => "Critique",
        "cause" => "Chute brutale de 14/20 à 07/20 en Mathématiques.",
        "conseil" => "Session de rattrapage en Géométrie et entretien parents sous 48h.",
        "score" => 92
    ],
    [
        "eleve_id" => 45,
        "nom" => "Traoré",
        "prenom" => "Seydou",
        "classe" => "4ème B",
        "risque" => "Élevé",
        "cause" => "Absentéisme injustifié répété (4 jours en 2 semaines).",
        "conseil" => "Contact téléphonique avec le tuteur légal.",
        "score" => 78
    ],
    [
        "eleve_id" => 8,
        "nom" => "Sawadogo",
        "prenom" => "Fatoumata",
        "classe" => "6ème C",
        "risque" => "Modéré",
        "cause" => "Baisse légère mais constante sur l'ensemble des matières.",
        "conseil" => "Proposition de tutorat par les pairs.",
        "score" => 55
    ]
];

$title = "Alertes IA - Monitoring Prédictif";
include 'templates/header.php';
?>

<link rel="stylesheet" href="public/css/ai_alerts.css">

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h1 class="fw-bold text-dark mb-1"><i class="fas fa-brain me-2 text-danger"></i>Antigravity Predictor</h1>
            <p class="text-muted">Système d'analyse prédictif des risques académiques</p>
        </div>
        <div class="neu-card px-4 py-2">
            <span class="small fw-bold">Statut IA: <span class="text-success pulse-dot">Actif</span></span>
        </div>
    </div>

    <div class="row g-4" id="alertsGrid">
        <?php foreach ($alerts_json as $alert): ?>
        <div class="col-md-4 alert-card-container">
            <div class="neu-card p-4 h-100 ai-alert-card <?php echo $alert['score'] > 80 ? 'neu-alert-critical ag-pulse-heart' : ''; ?>">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="fw-bold mb-0"><?php echo $alert['nom'] . ' ' . $alert['prenom']; ?></h5>
                        <span class="small opacity-75"><?php echo $alert['classe']; ?></span>
                    </div>
                    <span class="badge rounded-pill bg-white text-dark shadow-sm">ID: <?php echo $alert['eleve_id']; ?></span>
                </div>
                
                <div class="mb-4">
                    <label class="small text-muted text-uppercase fw-bold d-block mb-1">Niveau de Risque</label>
                    <div class="progress rounded-pill bg-dark bg-opacity-10" style="height: 10px;">
                        <div class="progress-bar <?php echo $alert['score'] > 80 ? 'bg-white' : ($alert['score'] > 60 ? 'bg-warning' : 'bg-success'); ?>" 
                             style="width: <?php echo $alert['score']; ?>%"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="small fw-bold"><?php echo $alert['risque']; ?></span>
                        <span class="small"><?php echo $alert['score']; ?>%</span>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="small text-muted text-uppercase fw-bold d-block mb-1">Cause Détectée</label>
                    <p class="small mb-0 opacity-75"><?php echo $alert['cause']; ?></p>
                </div>

                <div class="mt-auto">
                    <button class="ag-btn w-100 justify-content-center border-0 neu-card py-2 btn-ia-details" 
                            data-details='<?php echo json_encode($alert); ?>'
                            style="<?php echo $alert['score'] > 80 ? 'background: rgba(255,255,255,0.2); color:white;' : ''; ?>">
                        <i class="fas fa-eye me-2"></i>Détails IA
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- IA Explication Overlay -->
<div class="ia-overlay" id="iaOverlay"></div>
<div class="neu-card ia-focus-mode p-5" id="iaModal" style="display: none;">
    <button class="btn-close float-end" id="closeIaModal"></button>
    <h3 class="fw-bold mb-4" id="modalTitle">Explication de l'IA</h3>
    <div id="modalContent">
        <!-- Contenu injecté via JS -->
    </div>
    <div class="mt-4 p-3 bg-dark rounded-4 text-white font-monospace small" id="jsonStructure">
        <!-- JSON structure highlight -->
    </div>
</div>

<script>
document.querySelectorAll('.btn-ia-details').forEach(btn => {
    btn.addEventListener('click', function() {
        const data = JSON.parse(this.getAttribute('data-details'));
        const container = document.getElementById('alertsGrid');
        const cards = container.querySelectorAll('.alert-card-container');
        
        // Trigger Gravity Fall for other cards
        cards.forEach(card => {
            if (!card.contains(this)) {
                card.style.transition = "transform 1.5s cubic-bezier(0.5, -0.5, 1, 0.5), opacity 1s ease";
                card.style.transform = `translateY(120vh) rotate(${Math.random() * 60 - 30}deg)`;
                card.style.opacity = "0";
                card.style.pointerEvents = "none";
            }
        });

        // Show Overlay and Modal
        setTimeout(() => {
            document.getElementById('iaOverlay').classList.add('active');
            const modal = document.getElementById('iaModal');
            modal.style.display = 'block';
            
            document.getElementById('modalTitle').innerText = `Analyse IA : ${data.nom} ${data.prenom}`;
            document.getElementById('modalContent').innerHTML = `
                <div class="neu-card p-4 mb-4 bg-light border-0">
                    <h6 class="fw-bold text-danger mb-3"><i class="fas fa-exclamation-triangle me-2"></i>Conseil Stratégique</h6>
                    <p class="mb-0">${data.conseil}</p>
                </div>
                <p class="text-muted small">Analyse basée sur 15 indicateurs (notes, assiduité, comportement).</p>
            `;
            
            document.getElementById('jsonStructure').innerHTML = `
                <span class="text-secondary">// Structure JSON reçue</span><br>
                {<br>
                &nbsp;&nbsp;<span class="json-key">"eleve_id"</span>: <span class="json-number">${data.eleve_id}</span>,<br>
                &nbsp;&nbsp;<span class="json-key">"risque"</span>: <span class="json-string">"${data.risque}"</span>,<br>
                &nbsp;&nbsp;<span class="json-key">"cause"</span>: <span class="json-string">"${data.cause}"</span>,<br>
                &nbsp;&nbsp;<span class="json-key">"conseil"</span>: <span class="json-string">"${data.conseil}"</span><br>
                }
            `;
        }, 500);
    });
});

document.getElementById('closeIaModal').addEventListener('click', function() {
    location.reload(); // Quick reset for the simulation
});
</script>

<!-- AI Physics Override Engine Hooks -->
<script src="public/js/ai_physics_override.js" defer></script>

<?php include 'templates/footer.php'; ?>

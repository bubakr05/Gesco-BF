<?php
// ia_dashboard.php - Version Smart Analysis avec Effet Antigravity

// Fonction pour lire les fichiers JSON
function read_json_file(string $filepath): array
{
    if (!file_exists($filepath)) {
        return [];
    }
    $json_data = file_get_contents($filepath);
    if ($json_data === false) {
        return [];
    }
    $data = json_decode($json_data, true);
    return json_last_error() === JSON_ERROR_NONE ? $data : [];
}

// Chargement des données
$results_file = "data/ai_results.json";
$student_results = read_json_file($results_file);

$intelligence_file = "data/intelligence.json";
$intelligence_data = read_json_file($intelligence_file);
$alerts = $intelligence_data["alerts"] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IA Dashboard - 1Gesco</title>
    <link rel="stylesheet" href="public/css/bootstrap.min.css">
    <link rel="stylesheet" href="public/css/app-theme.css?v=<?php echo time(); ?>">
    <style>
        :root {
            --bg-dark: #0f172a;
            --card-bg: #1e293b;
            --text-main: #e2e8f0;
            --accent-blue: #38bdf8;
            --accent-red: #f43f5e;
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-main);
            margin: 0;
            padding: 20px;
            overflow-x: hidden;
        }

        h1 {
            text-align: center;
            color: var(--accent-blue);
            font-size: 2.5rem;
            margin-bottom: 40px;
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        /* --- SECTION FLASH INFO IA (ANTIGRAVITY) --- */
        .flash-info-container {
            position: relative;
            height: 300px;
            margin-bottom: 60px;
            background: radial-gradient(circle at center, rgba(56, 189, 248, 0.1) 0%, transparent 70%);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            overflow: hidden;
        }

        .flash-title {
            position: absolute;
            top: 15px;
            left: 25px;
            color: var(--accent-red);
            font-weight: 800;
            font-size: 1.2rem;
            z-index: 100;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .ai-bubble {
            position: absolute;
            padding: 12px 20px;
            background: rgba(56, 189, 248, 0.2);
            backdrop-filter: blur(8px);
            border: 1px solid var(--accent-blue);
            border-radius: 30px;
            color: white;
            font-size: 0.9rem;
            white-space: nowrap;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            animation: antigravity-float 8s infinite ease-in-out;
            cursor: default;
            user-select: none;
        }

        @keyframes antigravity-float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(15px, -40px) rotate(2deg); }
            50% { transform: translate(-20px, -20px) rotate(-3deg); }
            75% { transform: translate(10px, -50px) rotate(1deg); }
        }

        /* --- DASHBOARD CARDS --- */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 25px;
            padding: 10px;
        }

        .student-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            border: 1px solid #334155;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .student-card.priority-red {
            border-left: 5px solid var(--accent-red);
            background: linear-gradient(to right, rgba(244, 63, 94, 0.05), var(--card-bg));
            animation: card-hover 4s infinite ease-in-out alternate;
        }

        @keyframes card-hover {
            from { transform: translateY(0); }
            to { transform: translateY(-8px); }
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-red { background: var(--accent-red); color: white; }
        .status-green { background: #10b981; color: white; }

        .grades-history {
            margin-top: 15px;
            font-size: 0.85rem;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    <h1><span style="font-weight: 200;">1Gesco</span> IA Insight</h1>

    <!-- Zone Flash Info Antigravity -->
    <div class="flash-info-container">
        <div class="flash-title">
            <span class="pulse">●</span> FLASH INFO IA
        </div>

        <?php if (!empty($alerts)): ?>
            <?php foreach ($alerts as $i => $alert):

                $x = rand(5, 70);
                $y = rand(20, 70);
                $delay = $i * 1.2;
                ?>
                <div class="ai-bubble" style="left:<?= $x ?>%; top:<?= $y ?>%; animation-delay: -<?= $delay ?>s;">
                    <?= htmlspecialchars($alert) ?>
                </div>
            <?php
            endforeach; ?>
        <?php else: ?>
            <div style="display:flex; justify-content:center; align-items:center; height:100%; color:#475569;">
                Aucune alerte critique détectée ce jour.
            </div>
        <?php endif; ?>
    </div>

    <!-- Grille des Résultats -->
    <div class="dashboard-grid">
        <?php if (!empty($student_results)): ?>
            <?php foreach ($student_results as $id => $data): ?>
                <div class="student-card <?= $data["status"] ===
                "Priorité Rouge"
                    ? "priority-red"
                    : "" ?>">
                    <h2 style="margin:0 0 10px 0; color: var(--accent-blue);"><?= htmlspecialchars(
                        $id,
                    ) ?></h2>

                    <div class="status-badge <?= $data["status"] ===
                    "Priorité Rouge"
                        ? "status-red"
                        : "status-green" ?>">
                        <?= htmlspecialchars($data["status"]) ?>
                    </div>

                    <?php if (!empty($data["grades_last_3_months"])): ?>
                        <div class="grades-history">
                            <strong>Dernières notes :</strong>
                            <div style="margin-top:5px;">
                                <?php foreach (
                                    array_slice(
                                        $data["grades_last_3_months"],
                                        0,
                                        3,
                                    )
                                    as $g
                                ): ?>
                                    <span style="background:#0f172a; padding:2px 6px; border-radius:4px; margin-right:5px;">
                                        <?= htmlspecialchars($g[1]) ?>/20
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 50px;">
                <p>Initialisation de l'analyse en cours...</p>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>

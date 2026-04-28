<?php
/**
 * Test de l'animation des statistiques
 */

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Animation Stats</title>
    <style>
        .stats-number {
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .stats-card {
            padding: 20px;
            margin: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <h2>🧪 Test de l'animation des statistiques</h2>

    <div class='stats-card'>
        <div>Total Élèves</div>
        <h3 class='stats-number'>42</h3>
    </div>

    <div class='stats-card'>
        <div>Garçons/Filles</div>
        <h3 class='stats-number'>25/17</h3>
    </div>

    <div class='stats-card'>
        <div>Élèves Actifs</div>
        <h3 class='stats-number'>38</h3>
    </div>

    <div class='stats-card'>
        <div>Classes</div>
        <h3 class='stats-number'>8</h3>
    </div>

    <br><br>
    <button onclick='animateStats()'>Lancer l'animation</button>
    <button onclick='resetStats()'>Remettre les valeurs originales</button>

    <script>
// Statistiques animées (version corrigée)
function animateStats() {
    const statNumbers = document.querySelectorAll('.stats-number');
    statNumbers.forEach(number => {
        const originalText = number.textContent.trim();

        // Ne pas animer les stats qui contiennent '/' (comme '30/31')
        if (originalText.includes('/')) {
            console.log('Skipping animation for:', originalText);
            return;
        }

        const target = parseInt(originalText);
        let current = 0;
        const increment = target / 50; // Animation sur 50 frames

        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                number.textContent = target;
                clearInterval(timer);
            } else {
                number.textContent = Math.floor(current);
            }
        }, 20);
    });
}

function resetStats() {
    // Remettre les valeurs originales
    document.querySelectorAll('.stats-number')[0].textContent = '42';
    document.querySelectorAll('.stats-number')[1].textContent = '25/17';
    document.querySelectorAll('.stats-number')[2].textContent = '38';
    document.querySelectorAll('.stats-number')[3].textContent = '8';
}

// Test automatique au chargement
window.addEventListener('load', function() {
    setTimeout(function() {
        console.log('Lancement automatique de l\'animation...');
        animateStats();
    }, 1000);
});
    </script>
</body>
</html>";
?>
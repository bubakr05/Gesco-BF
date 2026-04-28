/**
 * ai_physics_override.js
 * Specialized physics parameters for AI Alerts.
 * 
 * Target: .ai-alert-card
 * Effect: "Lead weights" - high mass, low bounce.
 */

(function () {
    console.log("Antigravity: Initializing AI Physics Override...");

    // This function monitors the main engine for alert cards and applies overrides
    function applyAIPhysics() {
        if (typeof AntigravityEngine === 'undefined') {
            // Wait for engine if not loaded yet
            setTimeout(applyAIPhysics, 100);
            return;
        }

        const alertCards = document.querySelectorAll('.ai-alert-card');

        alertCards.forEach(card => {
            // Apply Physical Overrides
            // We assume the engine looks for these data attributes or object properties
            card.dataset.agMass = "2.5";      // Standard is 1.0 (Lead effect)
            card.dataset.agRestitution = "0.1"; // Standard is 0.7 (No bounce)
            card.dataset.agGravityScale = "1.8"; // Fall faster

            // If the engine has an active object list, we updates the entry
            if (AntigravityEngine.registry) {
                const entry = AntigravityEngine.registry.get(card);
                if (entry) {
                    entry.mass = 2.5;
                    entry.restitution = 0.1;
                    entry.gravityScale = 1.8;
                    console.log("Antigravity: Override applied to high-risk card:", card);
                }
            }
        });
    }

    // Run on boot and after potential dynamic changes
    window.addEventListener('load', applyAIPhysics);

    // Antigravity Hook: If the engine emits an 'objectAdded' event
    document.addEventListener('agObjectAdded', (e) => {
        if (e.detail.element.classList.contains('ai-alert-card')) {
            e.detail.physics.mass = 2.5;
            e.detail.physics.restitution = 0.1;
            e.detail.physics.gravityScale = 1.8;
        }
    });

})();

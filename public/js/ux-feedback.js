/**
 * ux-feedback.js - GESCO-BF Interaction Engine
 * Handles button states, slow connection warnings, and non-technical feedback.
 */

const GescoUX = {
    /**
     * Set a button to loading state
     * @param {HTMLElement} btn 
     */
    setLoading: function(btn) {
        if (!btn) return;
        btn.classList.add('btn-ux', 'is-loading');
        
        // For submit buttons: do NOT use 'disabled' attribute — it cancels native form submission.
        // The .is-loading CSS class alone provides the visual feedback.
        if (btn.type !== 'submit') {
            btn.setAttribute('disabled', 'disabled');
        }
        
        // Start "Slow connection" timer
        btn._uxTimer = setTimeout(() => {
            showToast("La connexion semble lente... patience.", "info");
            btn.classList.add('ag-pulse-warning');
        }, 4000);
    },

    /**
     * Restore button and show success
     * @param {HTMLElement} btn 
     * @param {string} msg 
     */
    setSuccess: function(btn, msg = "Terminé avec succès") {
        this.clearTimers(btn);
        btn.classList.remove('is-loading', 'ag-pulse-warning');
        btn.classList.add('is-success');
        
        showToast(msg, "success");
        
        setTimeout(() => {
            btn.classList.remove('is-success');
            btn.removeAttribute('disabled');
        }, 2000);
    },

    /**
     * Show simplified error and restore button
     * @param {HTMLElement} btn 
     * @param {string} errorType - 'network', 'auth', 'logic'
     */
    setError: function(btn, errorType = 'network') {
        this.clearTimers(btn);
        btn.classList.remove('is-loading', 'ag-pulse-warning');
        btn.classList.add('is-error');
        
        let message = "Une erreur est survenue.";
        if (errorType === 'network') message = "Problème de connexion. Vérifiez votre signal internet.";
        if (errorType === 'auth') message = "Vous n'avez pas la permission ou session expirée.";
        if (errorType === 'logic') message = "Action impossible pour le moment. Réessayez plus tard.";
        
        showToast(message, "error");
        
        setTimeout(() => {
            btn.classList.remove('is-error');
            btn.removeAttribute('disabled');
        }, 3000);
    },

    clearTimers: function(btn) {
        if (btn && btn._uxTimer) {
            clearTimeout(btn._uxTimer);
        }
    },

    /**
     * Simple wrapper for confirm & action
     */
    confirmAction: function(title, text, action, icon = 'question', confirmButtonText = 'Confirmer', confirmButtonColor = '#28a745') {
        Swal.fire({
            title: title,
            text: text,
            icon: icon,
            showCancelButton: true,
            confirmButtonColor: confirmButtonColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmButtonText,
            cancelButtonText: 'Annuler',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                action();
            }
        });
    },

    /**
     * Note validation logic (moved from validation-notes.js)
     */
    validateNote: function(input) {
        const value = input.value.trim();
        if (value === '') {
            input.classList.remove('is-invalid');
            this._removeNoteError(input);
            return true;
        }
        
        const numValue = parseFloat(value);
        const maxValue = parseFloat(input.getAttribute('max'));
        
        if (isNaN(numValue) || numValue > maxValue || numValue < 0) {
            input.classList.add('is-invalid');
            const msg = numValue < 0 ? 'Note négative' : `Max ${maxValue}`;
            this._showNoteError(input, msg);
            return false;
        }
        
        input.classList.remove('is-invalid');
        this._removeNoteError(input);
        return true;
    },

    _showNoteError: function(input, message) {
        this._removeNoteError(input);
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback d-block small mt-1';
        errorDiv.textContent = message;
        input.parentNode.appendChild(errorDiv);
    },

    _removeNoteError: function(input) {
        const error = input.parentNode?.querySelector('.invalid-feedback');
        if (error) error.remove();
    }
};

/**
 * Toast Helper
 */
function showToast(message, icon = 'info') {
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });
    Toast.fire({ icon: icon, title: message });
}

// Global Listener for UX Interactions
document.addEventListener('DOMContentLoaded', () => {

    // 1. Submit Feedback — attached to the FORM's submit event so the
    //    browser has already collected field values before we do anything.
    document.addEventListener('submit', (e) => {
        const btn = e.target.querySelector('[data-ux="loading"]');
        if (btn && !btn.classList.contains('is-loading')) {
            GescoUX.setLoading(btn);
        }
    });

    // 2. Loading Feedback for non-submit buttons (AJAX, links, etc.)
    document.addEventListener('click', (e) => {
        const loadingBtn = e.target.closest('[data-ux="loading"]');
        if (loadingBtn && !loadingBtn.classList.contains('is-loading')) {

            // Skip submit buttons — handled by the 'submit' listener above.
            if (loadingBtn.type === 'submit') return;

            GescoUX.setLoading(loadingBtn);
        }

        // 3. Declarative Confirmation
        const confirmBtn = e.target.closest('[data-ux="confirm"]');
        if (confirmBtn) {
            e.preventDefault();
            const type = confirmBtn.getAttribute('data-confirm-type') || 'info';
            const title = confirmBtn.getAttribute('data-confirm-title') || 'Êtes-vous sûr ?';
            const text = confirmBtn.getAttribute('data-confirm-text') || 'Cette action est irréversible.';
            
            let color = '#28a745';
            let icon = 'question';
            let btnText = 'Continuer';

            if (type === 'danger') { color = '#dc3545'; icon = 'warning'; btnText = 'Oui, supprimer'; }
            else if (type === 'save') { color = '#17a2b8'; icon = 'info'; btnText = 'Enregistrer'; }
            else if (type === 'success') { color = '#28a745'; icon = 'success'; btnText = 'Valider'; }

            GescoUX.confirmAction(title, text, () => {
                if (confirmBtn.tagName === 'A') window.location.href = confirmBtn.href;
                else if (confirmBtn.type === 'submit') confirmBtn.form.submit();
                else if (confirmBtn.dataset.action) window[confirmBtn.dataset.action]();
            }, icon, btnText, color);
        }
    });

    // 4. Automated Note Validation (Inputs with name containing "notes")
    document.addEventListener('input', (e) => {
        if (e.target.matches('input[type="number"][name*="notes"]')) {
            GescoUX.validateNote(e.target);
        }
    });

    // 5. Auto-submit instrumentation for data-ux="loading" forms
    document.addEventListener('change', (e) => {
        if (e.target.matches('select[onchange*="submit"]')) {
            const form = e.target.form;
            const btn = form?.querySelector('[data-ux="loading"]');
            if (btn) GescoUX.setLoading(btn);
        }
    });
});

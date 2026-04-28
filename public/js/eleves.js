/**
 * eleves.js - Dashboard Élèves Functionality
 * Manages view switching, filtering, search, and UI interactions.
 */

// Global configuration
const DEBOUNCE_DELAY = 800;

document.addEventListener('DOMContentLoaded', function () {
    // 1. View Mode Management
    initViewModes();

    // 2. Search and Filtering
    initSearchAndFilters();

    // 3. UI Enhancements
    initAnimations();
    initTooltips();

    // 4. Keyboard Shortcuts
    initKeyboardShortcuts();
});

/**
 * Handles switching between Table, Cards, and Compact views
 */
function initViewModes() {
    const radioButtons = document.querySelectorAll('input[name="view_mode"]');
    if (radioButtons.length === 0) return;

    radioButtons.forEach(radio => {
        radio.addEventListener('change', function () {
            const viewMode = this.id.replace('-view', '');

            // Hide all views
            document.querySelectorAll('.view-content').forEach(content => {
                content.classList.remove('active');
            });

            // Show selected view
            const targetView = document.getElementById(`${viewMode}-view-content`);
            if (targetView) {
                targetView.classList.add('active');
                // Save preference to localStorage
                localStorage.setItem('students_view_mode', viewMode);
            }
        });
    });

    // Restore preferred view from localStorage
    const savedView = localStorage.getItem('students_view_mode') || 'table';
    const preferredRadio = document.getElementById(`${savedView}-view`);
    if (preferredRadio) {
        preferredRadio.checked = true;
        // Trigger the change event to update the UI
        preferredRadio.dispatchEvent(new Event('change'));
    }
}

/**
 * Handles real-time search with debounce and filter auto-submission
 */
function initSearchAndFilters() {
    const searchInput = document.getElementById('search-input');
    const clearButton = document.getElementById('clear-search');
    const classFilter = document.getElementById('class-filter');
    const statusFilter = document.getElementById('status-filter');
    const searchForm = document.getElementById('search-input')?.closest('form');

    let searchTimeout;

    // Debounced search
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            const searchTerm = this.value.trim();

            searchTimeout = setTimeout(() => {
                if (searchTerm.length >= 2 || searchTerm.length === 0) {
                    submitWithLoading(searchForm);
                }
            }, DEBOUNCE_DELAY);
        });
    }

    // Clear search button
    if (clearButton && searchInput) {
        clearButton.addEventListener('click', function () {
            searchInput.value = '';
            searchInput.focus();
            submitWithLoading(searchForm);
        });
    }

    // Auto-submit on filter change
    if (classFilter) {
        classFilter.addEventListener('change', () => submitWithLoading(searchForm));
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', () => submitWithLoading(searchForm));
    }
}

/**
 * Submits the form while showing a loading state
 * @param {HTMLFormElement} form 
 */
function submitWithLoading(form) {
    if (!form) return;

    const container = document.querySelector('.content-container');
    if (container) {
        container.classList.add('loading');
    }

    form.submit();
}

/**
 * Handles confirmation and form submission for student deletion
 * @param {number} studentId - The ID of the student to delete
 * @param {string} studentName - The full name for display in the confirmation dialog
 */
function confirmDelete(studentId, studentName) {
    const message = `Êtes-vous sûr de vouloir supprimer l'élève <b>"${studentName}"</b> ?<br><br><span class="text-danger">⚠️ Cette action est IRRÉVERSIBLE et supprimera :</span><br>• Toutes les notes de l'élève<br>• Son historique scolaire<br>• Ses inscriptions`;

    showConfirm('Suppression définitive', message, () => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'eleves_action.php';

        const params = {
            'action': 'delete',
            'eleve_id': studentId
        };

        for (const [key, value] of Object.entries(params)) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = value;
            form.appendChild(input);
        }

        document.body.appendChild(form);
        form.submit();
    }, 'warning');
}

/**
 * Helper to animate numerical statistics
 */
function animateStats() {
    const statNumbers = document.querySelectorAll('.stats-number');
    statNumbers.forEach(number => {
        const originalText = number.textContent.trim();

        // Skip animation for fractions like "30/31"
        if (originalText.includes('/')) return;

        const target = parseInt(originalText);
        if (isNaN(target)) return;

        let current = 0;
        const increment = target / 50; // Animate over 50 frames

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

/**
 * Initialise interactive UI elements
 */
function initAnimations() {
    // Stat animations
    setTimeout(animateStats, 500);

    // Card hover effects (already in CSS, but adding explicit JS handling for smoother transition if needed)
    document.querySelectorAll('.student-card').forEach(card => {
        card.addEventListener('mouseenter', function () {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
        });

        card.addEventListener('mouseleave', function () {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '';
        });
    });
}

/**
 * Initialise Bootstrap tooltips
 */
function initTooltips() {
    const tooltips = document.querySelectorAll('[title]');
    tooltips.forEach(element => {
        element.setAttribute('data-bs-toggle', 'tooltip');
        element.setAttribute('data-bs-placement', 'top');
    });

    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Global keyboard shortcuts
 */
function initKeyboardShortcuts() {
    document.addEventListener('keydown', function (e) {
        // Ctrl + F : Focus search
        if (e.ctrlKey && e.key === 'f') {
            e.preventDefault();
            document.getElementById('search-input')?.focus();
        }

        // Ctrl + N : New registration
        if (e.ctrlKey && e.key === 'n') {
            e.preventDefault();
            window.location.href = 'eleve_form.php';
        }

        // Escape : Clear search if focused
        if (e.key === 'Escape') {
            const searchInput = document.getElementById('search-input');
            if (searchInput && searchInput === document.activeElement) {
                document.getElementById('clear-search')?.click();
            }
        }
    });
}

/**
 * Print utility
 */
function printList() {
    window.print();
}

/**
 * Excel export placeholder
 */
function exportToExcel() {
    showToast('Fonctionnalité d\'export Excel à implémenter prochainement.', 'info');
}

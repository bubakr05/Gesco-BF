/**
 * app_alerts.js - Global Custom Alert System for GESCO-BF
 * Powered by SweetAlert2
 */

// 1. Toast Configuration (Top-Right notifications)
const GESCO_TOAST = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    customClass: {
        popup: 'ag-toast-glass'
    },
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer)
        toast.addEventListener('mouseleave', Swal.resumeTimer)
    }
});

/**
 * Shows a quick notification toast
 * @param {string} title - Main message
 * @param {string} icon - 'success', 'error', 'warning', 'info', 'question'
 */
function showToast(title, icon = 'success') {
    GESCO_TOAST.fire({
        icon: icon,
        title: title
    });
}

/**
 * Shows a stylish confirmation dialog
 * @param {string} title - Dialog title
 * @param {string} text - Detailed message
 * @param {function} onConfirm - Callback if user confirms
 * @param {string} icon - icon type
 */
function showConfirm(title, text, onConfirm, icon = 'warning') {
    Swal.fire({
        title: title,
        html: text,
        icon: icon,
        showCancelButton: true,
        confirmButtonText: 'Confirmer',
        cancelButtonText: 'Annuler',
        customClass: {
            popup: 'ag-swal-glass'
        },
        buttonsStyling: true
    }).then((result) => {
        if (result.isConfirmed && typeof onConfirm === 'function') {
            onConfirm();
        }
    });
}

// 4. Override global alert/confirm if needed (Optional but cleaner)
// window.alert = (msg) => showToast(msg, 'info');

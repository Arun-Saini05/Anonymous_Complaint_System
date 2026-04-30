/**
 * Admin Panel JavaScript
 * Anonymous Complaint & Feedback System
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize components
    initSidebarToggle();
    initConfirmations();
    initAutoRefresh();
});

/**
 * Sidebar Toggle for Mobile
 */
function initSidebarToggle() {
    // Make toggle function globally available
    window.toggleSidebar = function () {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.sidebar-overlay');

        if (sidebar) {
            sidebar.classList.toggle('active');
        }
        if (overlay) {
            overlay.classList.toggle('active');
        }
    };
}

/**
 * Confirmation Dialogs
 */
function initConfirmations() {
    // Status update confirmation
    const statusForms = document.querySelectorAll('form[data-confirm]');
    statusForms.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const message = this.dataset.confirm || 'Are you sure?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
}

/**
 * Auto Refresh Dashboard (optional)
 */
function initAutoRefresh() {
    // Refresh dashboard every 5 minutes to show new complaints
    if (window.location.pathname.includes('dashboard.php')) {
        setTimeout(function () {
            // Show notification instead of auto-refresh
            const badge = document.querySelector('.nav-item-badge');
            if (badge) {
                badge.style.animation = 'pulse 1s infinite';
            }
        }, 300000); // 5 minutes
    }
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `alert alert-${type} animate-fade-in`;
    toast.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 1000; max-width: 400px;';
    toast.innerHTML = `
        <span class="alert-icon">${type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ'}</span>
        <div class="alert-content">${message}</div>
    `;

    document.body.appendChild(toast);

    setTimeout(function () {
        toast.remove();
    }, 5000);
}

/**
 * Copy text to clipboard
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function () {
        showToast('Copied to clipboard!', 'success');
    }).catch(function () {
        showToast('Failed to copy', 'error');
    });
}

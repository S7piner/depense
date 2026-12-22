/**
 * MonBudget — Scripts de l'interface
 */

/* --------------------------------------------------------------------------
   Palette : lit les jetons CSS pour que les graphiques suivent le thème
   -------------------------------------------------------------------------- */
function mbVar(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

window.MB = {
    color: mbVar,
    isDark: function () { return document.documentElement.getAttribute('data-bs-theme') === 'dark'; },
    formatMoney: function (v, devise) {
        return Math.round(v).toLocaleString('fr-FR').replace(/ | /g, ' ') + (devise ? ' ' + devise : '');
    }
};

/* Valeurs par défaut Chart.js (exécuté avant les scripts de page) */
(function applyChartDefaults() {
    if (!window.Chart) return;
    const text = mbVar('--muted') || '#6E756C';
    const line = mbVar('--line') || '#E5DECF';
    Chart.defaults.font.family = "'Manrope', system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = text;
    Chart.defaults.borderColor = line;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.pointStyle = 'circle';
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.legend.labels.boxHeight = 8;
    Chart.defaults.plugins.legend.labels.padding = 14;
    Chart.defaults.plugins.tooltip.backgroundColor = '#0E2A20';
    Chart.defaults.plugins.tooltip.titleColor = '#fff';
    Chart.defaults.plugins.tooltip.bodyColor = '#EAF2EC';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 10;
    Chart.defaults.plugins.tooltip.titleFont = { weight: '700' };
    Chart.defaults.plugins.tooltip.boxPadding = 4;
    Chart.defaults.elements.bar.borderRadius = 6;
    Chart.defaults.elements.arc.borderColor = mbVar('--surface') || '#fff';
    Chart.defaults.scale.grid.color = line;
    Chart.defaults.scale.border = { display: false };
})();

/* --------------------------------------------------------------------------
   Interface
   -------------------------------------------------------------------------- */
document.addEventListener('DOMContentLoaded', function () {
    updateDarkModeIcons(MB.isDark());

    // Sidebar mobile
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const openers = [document.getElementById('sidebarToggle'), document.getElementById('dockMenu')].filter(Boolean);

    function setSidebar(open) {
        if (!sidebar) return;
        sidebar.classList.toggle('show', open);
        if (backdrop) backdrop.classList.toggle('show', open);
        openers.forEach(b => b.setAttribute('aria-expanded', open ? 'true' : 'false'));
    }
    openers.forEach(b => b.addEventListener('click', function (e) {
        e.stopPropagation();
        setSidebar(!sidebar.classList.contains('show'));
    }));
    if (backdrop) backdrop.addEventListener('click', () => setSidebar(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') setSidebar(false); });

    // Bordure de la topbar au défilement
    const bars = document.querySelectorAll('#appNavbar, .l-nav');
    const onScroll = () => bars.forEach(b => b.classList.toggle('is-scrolled', window.scrollY > 8));
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Dépense rapide : focus sur le montant + raccourci « D »
    const quickModal = document.getElementById('quickExpenseModal');
    if (quickModal) {
        quickModal.addEventListener('shown.bs.modal', function () {
            const input = document.getElementById('quick_montant');
            if (input) input.focus();
        });
        document.addEventListener('keydown', function (e) {
            const tag = (e.target.tagName || '').toLowerCase();
            if (e.ctrlKey || e.metaKey || e.altKey || ['input', 'textarea', 'select'].includes(tag) || e.target.isContentEditable) return;
            if (e.key === 'd' || e.key === 'D') {
                e.preventDefault();
                bootstrap.Modal.getOrCreateInstance(quickModal).show();
            }
        });
    }

    // Fermeture automatique des messages flash
    document.querySelectorAll('.page-content > .alert-dismissible, .auth-card .alert-dismissible').forEach(function (alert) {
        setTimeout(function () {
            try { bootstrap.Alert.getOrCreateInstance(alert).close(); } catch (e) {}
        }, 6000);
    });
});

/* --------------------------------------------------------------------------
   Thème clair / sombre
   -------------------------------------------------------------------------- */
function toggleDarkMode() {
    const isDark = !MB.isDark();
    if (isDark) {
        document.documentElement.setAttribute('data-bs-theme', 'dark');
    } else {
        document.documentElement.removeAttribute('data-bs-theme');
    }
    try { localStorage.setItem('monbudget_theme', isDark ? 'dark' : 'light'); } catch (e) {}
    updateDarkModeIcons(isDark);
    // Les graphiques lisent la palette au chargement : on les redessine
    if (window.Chart && document.querySelector('canvas')) {
        setTimeout(() => window.location.reload(), 120);
    }
}

function updateDarkModeIcons(isDark) {
    document.querySelectorAll('.dark-mode-icon').forEach(icon => {
        icon.classList.toggle('bi-moon-stars', !isDark);
        icon.classList.toggle('bi-sun', isDark);
    });
}

/**
 * Confirmation de suppression générique
 */
function confirmDelete(message) {
    return confirm(message || 'Êtes-vous sûr de vouloir supprimer cet élément ? Cette action est irréversible.');
}

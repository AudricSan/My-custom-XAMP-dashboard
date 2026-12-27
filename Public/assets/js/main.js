// JavaScript principal du dashboard

// Thème sombre automatique selon la préférence système
function applySystemTheme() {
    const logo = document.getElementById('main-logo');
    const baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '';
    if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
        document.body.classList.add('dark-theme');
        if (logo) logo.src = baseUrl + '/assets/images/logoBN.png';
    } else {
        document.body.classList.remove('dark-theme');
        if (logo) logo.src = baseUrl + '/assets/images/logo.png';
    }

    if (typeof updateChartsTheme === 'function') {
        updateChartsTheme();
    }
}

applySystemTheme();
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', applySystemTheme);

// Rafraîchissement automatique des informations système
function updateSysInfo() {
    const baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '';
    fetch(baseUrl + '/api/server-status')
        .then(response => response.json())
        .then(data => {
            updateElement('hostname', data.hostname);
            updateElement('os', data.os);
            updateElement('disk_used_gb', data.disk_used_gb);
            updateElement('disk_total_gb', data.disk_total_gb);
            updateElement('disk_percent', data.disk_percent);
            updateElement('disk_free_gb', data.disk_free_gb);

            // SystemInfo retourne déjà l'unité "Go"
            const memTotalEl = document.getElementById('mem_total');
            const memFreeEl = document.getElementById('mem_free');
            if (memTotalEl) memTotalEl.textContent = data.mem_total ? data.mem_total : 'Indisponible';
            if (memFreeEl) memFreeEl.textContent = data.mem_free ? data.mem_free : 'Indisponible';

            updateElement('apacheVersion', data.apacheVersion);
            updateElement('phpVersion', data.phpVersion);
            updateElement('serverSoftware', data.serverSoftware);

            const mysqlEl = document.getElementById('mysqlVersion');
            if (mysqlEl) {
                mysqlEl.innerHTML = data.mysqlVersion
                    ? data.mysqlVersion + ' (port: ' + data.mysqlPort + ') <a href="http://dev.mysql.com/doc/index.html" target="_blank">Documentation</a>'
                    : 'Non détecté';
            }

            const mariadbEl = document.getElementById('mariadbVersion');
            if (mariadbEl) {
                mariadbEl.innerHTML = data.mariadbVersion
                    ? data.mariadbVersion + ' (port: ' + data.mariadbPort + ') <a href="https://mariadb.com/kb/en/documentation/" target="_blank">Documentation</a>'
                    : 'Non détecté';
            }

            updateServiceStatus('status-apache', data.apacheVersion && data.apacheVersion !== 'N/A');
            updateServiceStatus('status-mysql', data.mysqlVersion || data.mariadbVersion);
            checkPhpMyAdmin();
        })
        .catch(() => {});
}

function updateElement(id, value) {
    const el = document.getElementById(id);
    if (el && value !== undefined) {
        el.textContent = value;
    }
}

function updateServiceStatus(dotId, isActive) {
    const dot = document.getElementById(dotId);
    if (!dot) return;

    if (isActive) {
        dot.classList.add('status-active');
        dot.classList.remove('status-inactive');
        dot.title = 'Actif';
    } else {
        dot.classList.remove('status-active');
        dot.classList.add('status-inactive');
        dot.title = 'Inactif';
    }
}

function checkPhpMyAdmin() {
    const phpmyadminDot = document.getElementById('status-phpmyadmin');
    if (!phpmyadminDot) return;

    fetch('/phpmyadmin/', { method: 'HEAD' })
        .then(r => updateServiceStatus('status-phpmyadmin', r.ok))
        .catch(() => updateServiceStatus('status-phpmyadmin', false));
}

// Toast notifications (crée l'élément #toast automatiquement s'il n'existe pas)
function showToast(message, isError = false) {
    let toast = document.getElementById('toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toast';
        document.body.appendChild(toast);
    }

    toast.textContent = message;
    toast.className = isError ? 'toast toast-error' : 'toast toast-success';
    if (document.body.classList.contains('dark-theme')) {
        toast.classList.add('dark-theme');
    }
    toast.style.display = 'block';

    clearTimeout(toast._hideTimer);
    const hide = () => {
        toast.style.display = 'none';
    };
    toast._hideTimer = setTimeout(hide, 3500);
    toast.onclick = hide;
}

// Copier du texte dans le presse-papiers avec notification
function copyText(text, label) {
    if (!navigator.clipboard) {
        showToast('Copie non supportée par ce navigateur.', true);
        return;
    }
    navigator.clipboard.writeText(text)
        .then(() => showToast((label ? label + ' copié' : 'Copié dans le presse-papiers') + ' !'))
        .catch(() => showToast('Impossible de copier.', true));
}

// Raccourci clavier "/" pour cibler la barre de recherche active
document.addEventListener('keydown', function(e) {
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
        const search = document.querySelector('[data-shortcut-search]');
        if (search) {
            e.preventDefault();
            search.focus();
            search.select();
        }
    }
});

// Vérification de Material Symbols et fallback Font Awesome
window.addEventListener('load', function() {
    const testIcon = document.createElement('span');
    testIcon.className = 'material-symbols-outlined';
    testIcon.textContent = 'settings';
    testIcon.style.position = 'absolute';
    testIcon.style.visibility = 'hidden';
    document.body.appendChild(testIcon);

    const computedFont = window.getComputedStyle(testIcon).fontFamily;
    document.body.removeChild(testIcon);

    if (!computedFont.includes('Material')) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css';
        document.head.appendChild(link);

        const iconMap = {
            'settings': 'fa-gear',
            'build': 'fa-hammer',
            'dns': 'fa-globe',
            'folder': 'fa-folder',
            'fiber_manual_record': 'fa-circle'
        };

        document.querySelectorAll('.material-symbols-outlined').forEach(icon => {
            const text = icon.textContent.trim();
            if (iconMap[text]) {
                icon.className = 'fas ' + iconMap[text];
            }
        });
    }
});

// Initialiser le rafraîchissement automatique
const interval = typeof REFRESH_INTERVAL !== 'undefined' ? REFRESH_INTERVAL : 30000;
updateSysInfo();
setInterval(updateSysInfo, interval);

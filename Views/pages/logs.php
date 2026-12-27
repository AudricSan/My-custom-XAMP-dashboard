<?php
$pageTitle = 'Logs Apache & PHP';
require __DIR__ . '/../../Public/assets/html/header.php';

$currentPath = match ($logType) {
    'access' => $accessLogPath,
    'php' => $phpLogPath ?? '',
    default => $errorLogPath,
};
$currentLabel = match ($logType) {
    'access' => "Logs d'accès",
    'php' => 'Erreurs PHP',
    default => 'Erreurs Apache',
};
?>

<div class="logs-container">
    <div class="logs-header">
        <h1><?= $icon('description') ?>Logs Apache &amp; PHP <small style="font-size:0.55em;opacity:0.75;">(<?= $e($stackLabel ?? '') ?>)</small></h1>

        <div class="logs-controls">
            <div class="log-type-switcher">
                <a href="<?= BASE_URL ?>/logs?type=error&lines=<?= $lines ?>"
                   class="btn-log <?= $logType === 'error' ? 'active' : '' ?>">
                    <?= $icon('error') ?> Erreurs Apache
                </a>
                <a href="<?= BASE_URL ?>/logs?type=access&lines=<?= $lines ?>"
                   class="btn-log <?= $logType === 'access' ? 'active' : '' ?>">
                    <?= $icon('visibility') ?> Accès
                </a>
                <a href="<?= BASE_URL ?>/logs?type=php&lines=<?= $lines ?>"
                   class="btn-log <?= $logType === 'php' ? 'active' : '' ?>">
                    <?= $icon('code') ?> PHP
                </a>
            </div>

            <div class="lines-selector">
                <label for="lines-count"><strong>Lignes :</strong></label>
                <select id="lines-count" onchange="window.location.href='<?= BASE_URL ?>/logs?type=<?= $e($logType) ?>&lines=' + this.value">
                    <?php foreach ([10, 25, 50, 100, 200, 500, 1000] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $lines === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="button" class="btn-log" onclick="window.location.reload()">
                <?= $icon('refresh') ?> Actualiser
            </button>

            <a href="<?= BASE_URL ?>/" class="btn-log">
                <?= $icon('arrow_back') ?> Retour
            </a>
        </div>
    </div>

    <div class="logs-info">
        <span><strong>Type :</strong> <?= $e($currentLabel) ?></span>
        <span><strong>Taille :</strong> <?= $e($fileSize) ?></span>
        <span><strong>Lignes :</strong> <span id="log-visible-count"><?= count($logContent) ?></span> / <?= $lines ?></span>
        <?php if ($fileExists): ?>
            <span><strong>Fichier :</strong> <code><?= $e(basename($currentPath)) ?></code></span>
        <?php endif; ?>
        <label style="margin-left:auto;display:flex;align-items:center;gap:6px;cursor:pointer;">
            <input type="checkbox" id="log-auto-refresh"> Auto-actualisation (10 s)
        </label>
    </div>

    <?php if ($fileExists && !empty($logContent)): ?>
        <div class="logs-filter-bar">
            <input type="search"
                   id="log-search"
                   class="search-input"
                   placeholder="Filtrer les lignes... ( / )"
                   data-shortcut-search
                   autocomplete="off">
            <button type="button" class="filter-chip active" data-log-level="all">Tous</button>
            <button type="button" class="filter-chip" data-log-level="error">Erreurs</button>
            <button type="button" class="filter-chip" data-log-level="warning">Warnings</button>
            <button type="button" class="filter-chip" data-log-level="notice">Notices</button>
        </div>
    <?php endif; ?>

    <div class="log-viewer" id="log-viewer">
        <?php if (!$fileExists): ?>
            <div class="log-empty">
                <span class="material-symbols-outlined">warning</span>
                <p><strong>Fichier de log introuvable</strong></p>
                <p>Le fichier <code><?= $e($currentPath) ?></code> n'existe pas ou n'est pas accessible.</p>
            </div>
        <?php elseif (empty($logContent)): ?>
            <div class="log-empty">
                <span class="material-symbols-outlined">check_circle</span>
                <p><strong>Aucun log disponible</strong></p>
                <p>Le fichier de log est vide.</p>
            </div>
        <?php else: ?>
            <?php foreach ($logContent as $line): ?>
                <?php
                $class = 'info';
                if (preg_match('/\[error\]|\[crit\]|\[alert\]|\[emerg\]|fatal error|parse error|exception/i', $line)) {
                    $class = 'error';
                } elseif (preg_match('/\[warn\]|warning:/i', $line)) {
                    $class = 'warning';
                } elseif (preg_match('/\[notice\]|deprecated:/i', $line)) {
                    $class = 'notice';
                }
                ?>
                <div class="log-line <?= $class ?>" data-level="<?= $class ?>"><?= $e($line) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
(function() {
    const search = document.getElementById('log-search');
    const chips = document.querySelectorAll('[data-log-level]');
    const lines = Array.from(document.querySelectorAll('.log-line'));
    const countEl = document.getElementById('log-visible-count');
    const autoToggle = document.getElementById('log-auto-refresh');
    let level = 'all';

    function applyFilter() {
        const q = search ? search.value.trim().toLowerCase() : '';
        let visible = 0;
        lines.forEach(el => {
            const matchText = q === '' || el.textContent.toLowerCase().includes(q);
            const matchLevel = level === 'all' || el.dataset.level === level;
            const show = matchText && matchLevel;
            el.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        if (countEl) countEl.textContent = visible;
    }

    if (search) {
        search.addEventListener('input', applyFilter);
        search.addEventListener('keydown', e => {
            if (e.key === 'Escape') { search.value = ''; applyFilter(); search.blur(); }
        });
    }
    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            chips.forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            level = chip.dataset.logLevel;
            applyFilter();
        });
    });

    // Auto-refresh mémorisé dans localStorage
    if (autoToggle) {
        let timer = null;
        const start = () => { timer = setInterval(() => window.location.reload(), 10000); };
        if (localStorage.getItem('logs_auto_refresh') === '1') {
            autoToggle.checked = true;
            start();
        }
        autoToggle.addEventListener('change', () => {
            localStorage.setItem('logs_auto_refresh', autoToggle.checked ? '1' : '0');
            clearInterval(timer);
            if (autoToggle.checked) start();
        });
    }
})();
</script>

<?php require __DIR__ . '/../../Public/assets/html/footer.php'; ?>

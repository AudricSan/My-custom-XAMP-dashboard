<?php
use App\Helpers\Functions;
$e = [Functions::class, 'escape'];
$icon = [Functions::class, 'icon'];
$recentCutoff = time() - (7 * 86400);
?>
<?php if (!empty($projectsData)): ?>
    <div class='projects card'>
        <div class="widget-toolbar">
            <h2 class="no-margin"><?= $icon('folder') ?>Mes Projets <small id="projects-count" class="count-badge"><?= count($projectsData) ?></small></h2>
            <div class="toolbar-controls">
                <input type="search"
                       id="projects-search"
                       class="search-input"
                       placeholder="Rechercher un projet... ( / )"
                       data-shortcut-search
                       autocomplete="off">
                <button type="button" class="filter-chip active" data-proj-filter="all">Tous</button>
                <button type="button" class="filter-chip" data-proj-filter="recent">Récents (7j)</button>
            </div>
        </div>
        <ul class='projects-list' id="projects-list">
            <?php foreach ($projectsData as $proj): ?>
                <?php
                    $color = $projectColors[$proj['name']] ?? '#888';
                    $isRecent = !empty($proj['lastMod']) && $proj['lastMod'] >= $recentCutoff;
                ?>
                <li data-name="<?= $e(strtolower($proj['name'])) ?>" data-recent="<?= $isRecent ? '1' : '0' ?>">
                    <?= $icon('fiber_manual_record') ?>
                    <a href='/<?= rawurlencode($proj['name']) ?>/' target='_blank'><?= $e($proj['name']) ?></a>
                    <span style="font-size:0.9em;color:<?= $color ?>;">(<?= $e($proj['lastModStr']) ?>)</span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p id="projects-empty" class="empty-hint" style="display:none;">Aucun projet ne correspond à ce filtre.</p>
    </div>

    <script>
    (function() {
        const input = document.getElementById('projects-search');
        const list = document.getElementById('projects-list');
        const count = document.getElementById('projects-count');
        const empty = document.getElementById('projects-empty');
        const chips = document.querySelectorAll('[data-proj-filter]');
        if (!input || !list) return;

        let mode = 'all';
        const items = Array.from(list.querySelectorAll('li'));

        function applyFilter() {
            const q = input.value.trim().toLowerCase();
            let visible = 0;
            items.forEach(li => {
                const matchText = q === '' || li.dataset.name.includes(q);
                const matchMode = mode === 'all' || li.dataset.recent === '1';
                const show = matchText && matchMode;
                li.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            count.textContent = q === '' && mode === 'all' ? items.length : `${visible} / ${items.length}`;
            empty.style.display = visible === 0 ? 'block' : 'none';
        }

        input.addEventListener('input', applyFilter);
        input.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                input.value = '';
                applyFilter();
                input.blur();
            }
        });
        chips.forEach(chip => {
            chip.addEventListener('click', () => {
                chips.forEach(c => c.classList.remove('active'));
                chip.classList.add('active');
                mode = chip.dataset.projFilter;
                applyFilter();
            });
        });
    })();
    </script>
<?php endif; ?>

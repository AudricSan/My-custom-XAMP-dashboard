<?php
use App\Core\Csrf;
$pageTitle = 'Gestion VirtualHosts';
require __DIR__ . '/../../Public/assets/html/header.php';
$includeLine = 'Include "' . $env['shared_vhosts_path'] . '"';
$usedEndpoints = [];
foreach ($existingVhosts as $vh) {
    $usedEndpoints[] = $vh['ip'] . ':' . (int)($vh['port'] ?? 80);
}
$originalEndpoint = $editVhost ? ($editVhost['ip'] . ':' . (int)$editVhost['port']) : '';
?>

<div class="settings-container">
    <div class="settings-grid">
        <div class="card settings-card">
            <h2><?= $icon('dns') ?><?= $editVhost ? 'Éditer le VirtualHost' : 'Créer un VirtualHost' ?></h2>
            <p class="settings-hint">
                Fichier partagé : <code><?= $e($env['shared_vhosts_path']) ?></code>
                <span class="settings-badge <?= $env['shared_vhosts_writable'] ? 'ok' : 'ko' ?>">
                    <?= $env['shared_vhosts_writable'] ? 'écriture OK' : 'non modifiable' ?>
                </span>
            </p>

            <form method="post" action="<?= BASE_URL ?>/vhosts/store" class="settings-fields" id="vhost-create-form">
                <?= Csrf::field() ?>

                <?php if (!$editVhost && !empty($projectOptions)): ?>
                    <label class="settings-field">
                        <span><strong>Pré-remplir depuis un projet</strong> (détecte automatiquement <code>/public</code>)</span>
                        <select id="vh-project-picker" class="input-full">
                            <option value="">-- Choisir un projet --</option>
                            <?php foreach ($projectOptions as $opt): ?>
                                <option value="<?= $e($opt['docroot']) ?>"
                                        data-name="<?= $e($opt['name']) ?>"
                                        data-base="<?= $e($opt['path']) ?>"
                                        data-public="<?= $opt['has_public'] ? '1' : '0' ?>">
                                    <?= $e($opt['name']) ?><?= $opt['has_public'] ? ' (public/)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>

                <label class="settings-field">
                    <span><strong>ServerName*</strong></span>
                    <input type="text"
                           id="vh-servername"
                           name="servername"
                           required
                           placeholder="ex: monprojet.local ou 127.0.0.11"
                           class="input-full"
                           value="<?= $editVhost ? $e($editVhost['servername']) : '' ?>">
                </label>

                <label class="settings-field">
                    <span><strong>ServerAlias</strong> (optionnel)</span>
                    <input type="text"
                           id="vh-serveralias"
                           name="serveralias"
                           placeholder="ex: www.monprojet.local"
                           class="input-full"
                           value="<?= $editVhost ? $e($editVhost['serveralias']) : '' ?>">
                </label>

                <label class="settings-field">
                    <span><strong>DocumentRoot*</strong></span>
                    <input type="text"
                           id="vh-docroot"
                           name="documentroot"
                           list="project-docroots"
                           required
                           placeholder="ex: <?= $e($env['htdocs_path']) ?>/monprojet/public"
                           class="input-full"
                           value="<?= $editVhost ? $e($editVhost['documentroot']) : '' ?>">
                    <datalist id="project-docroots">
                        <?php foreach ($projectOptions ?? [] as $opt): ?>
                            <option value="<?= $e($opt['docroot']) ?>"></option>
                            <?php if ($opt['has_public']): ?>
                                <option value="<?= $e($opt['path']) ?>"></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </datalist>
                </label>

                <div style="display:grid;grid-template-columns:2fr 1fr;gap:10px;">
                    <label class="settings-field">
                        <span><strong>Adresse IP (127.0.0.X)*</strong></span>
                        <input type="text"
                               id="vh-ip"
                               name="ip"
                               value="<?= $editVhost ? $e($editVhost['ip']) : $e($defaultIp) ?>"
                               required
                               placeholder="ex: 127.0.0.11"
                               class="input-full">
                    </label>
                    <label class="settings-field">
                        <span><strong>Port*</strong></span>
                        <input type="number"
                               id="vh-port"
                               name="port"
                               min="1"
                               max="65535"
                               value="<?= $editVhost ? (int)$editVhost['port'] : 80 ?>"
                               required
                               class="input-full">
                    </label>
                </div>

                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <small style="opacity:0.7;">Ports rapides :</small>
                    <?php foreach ([80, 8080, 8081, 8000] as $p): ?>
                        <button type="button" class="filter-chip" data-port-preset="<?= $p ?>"><?= $p ?></button>
                    <?php endforeach; ?>
                    <?php if (!$editVhost): ?>
                        <button type="button" class="filter-chip" id="vh-next-ip">IP libre (<?= $e($defaultIp) ?>)</button>
                    <?php endif; ?>
                </div>

                <div id="vh-conflict-warn" class="message-box error" style="display:none;margin:0;padding:8px 12px;font-size:0.9em;"></div>

                <label class="settings-field">
                    <span><strong>SetEnv APP_ENV</strong> (optionnel)</span>
                    <input type="text"
                           id="vh-appenv"
                           name="app_env"
                           placeholder="ex: local, xampp, wamp"
                           class="input-full"
                           value="<?= $editVhost ? $e($editVhost['app_env']) : '' ?>">
                </label>

                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <small style="opacity:0.7;">APP_ENV :</small>
                    <button type="button" class="filter-chip" data-env-preset="">Aucun</button>
                    <button type="button" class="filter-chip" data-env-preset="local">local</button>
                    <button type="button" class="filter-chip" data-env-preset="xampp">xampp</button>
                    <button type="button" class="filter-chip" data-env-preset="wamp">wamp</button>
                </div>

                <div id="vh-hosts-tip" class="settings-hint" style="display:none;margin:4px 0;padding:8px 10px;border-radius:6px;background:rgba(2,67,120,0.06);">
                    Ligne à ajouter dans <code>C:\Windows\System32\drivers\etc\hosts</code> :
                    <div style="display:flex;gap:8px;align-items:center;margin-top:4px;flex-wrap:wrap;">
                        <code id="vh-hosts-line"></code>
                        <button type="button" class="filter-chip" id="vh-copy-hosts"><?= $icon('content_copy') ?> Copier</button>
                    </div>
                </div>

                <div class="settings-field">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <strong>Aperçu du bloc Apache</strong>
                        <button type="button" class="filter-chip" id="vh-copy-preview"><?= $icon('content_copy') ?> Copier</button>
                    </div>
                    <pre id="vh-preview" style="margin:0;padding:10px;border-radius:6px;overflow-x:auto;font-size:0.86em;background:rgba(0,0,0,0.06);"></pre>
                </div>

                <?php if ($editVhost): ?>
                    <input type="hidden" name="edit_mode" value="1">
                    <input type="hidden" name="original_ip" value="<?= $e($editVhost['ip']) ?>">
                    <input type="hidden" name="original_port" value="<?= (int)$editVhost['port'] ?>">
                <?php endif; ?>
                <button type="submit" id="vh-submit" class="btn-large settings-save-btn" style="max-width:none;">
                    <?= $icon($editVhost ? 'save' : 'add') ?> <?= $editVhost ? 'Mettre à jour le Vhost' : 'Créer le Vhost' ?>
                </button>
                <?php if ($editVhost): ?>
                    <a href="<?= BASE_URL ?>/vhosts" style="text-align:center;">Annuler l'édition</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card settings-card">
            <h2><?= $icon('list') ?>Vhosts existants <small class="count-badge"><?= count($existingVhosts) ?></small></h2>
            <div class="settings-modules">
                <?php foreach ($existingVhosts as $vh): ?>
                    <?php
                        $host = $vh['ip'] === '_default_' ? 'localhost' : $vh['ip'];
                        $port = (int)($vh['port'] ?? 80);
                        $url = 'http://' . $host . ($port !== 80 ? ':' . $port : '') . '/';
                        $label = $vh['servername'] !== '' ? $vh['servername'] : $vh['addr'];
                    ?>
                    <div class="settings-module-item" style="justify-content:space-between;cursor:default;">
                        <div class="settings-module-body">
                            <span class="settings-module-title">
                                <a href="<?= $e($url) ?>" target="_blank"><?= $e($label) ?></a>
                                <code class="settings-module-id"><?= $e($vh['addr']) ?></code>
                                <?php if (!empty($vh['app_env'])): ?>
                                    <code class="settings-module-id">APP_ENV=<?= $e($vh['app_env']) ?></code>
                                <?php endif; ?>
                            </span>
                            <span class="settings-module-desc" style="word-break:break-all;"><?= $e($vh['documentroot']) ?></span>
                            <?php if (empty($vh['editable'])): ?>
                                <small style="opacity:0.6;">Bloc système (préservé automatiquement)</small>
                            <?php endif; ?>
                        </div>
                        <div class="vhost-actions" style="white-space:nowrap;">
                            <button type="button" class="vhost-action-btn" title="Copier l'URL" onclick="copyText(<?= htmlspecialchars(json_encode($url), ENT_QUOTES, 'UTF-8') ?>, 'URL')">
                                <?= $icon('content_copy') ?>
                            </button>
                            <?php if (!empty($vh['editable'])): ?>
                                <a href="<?= BASE_URL ?>/vhosts?edit=<?= $e($vh['ip']) ?>&port=<?= $port ?>" class="vhost-action-btn" title="Éditer">
                                    <?= $icon('edit') ?>
                                </a>
                                <form method="post" action="<?= BASE_URL ?>/vhosts/delete" style="display:inline;" onsubmit="return confirm('Supprimer ce vhost ?');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="ip" value="<?= $e($vh['ip']) ?>">
                                    <input type="hidden" name="port" value="<?= $port ?>">
                                    <input type="hidden" name="redirect" value="/vhosts">
                                    <button type="submit" class="vhost-action-btn vhost-delete" title="Supprimer">
                                        <?= $icon('delete') ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card settings-card">
        <h2><?= $icon('link') ?>Branchement XAMPP &amp; WAMP</h2>
        <p class="settings-hint">Ligne d'inclusion partagée dans les fichiers <code>httpd-vhosts.conf</code> natifs :</p>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px;">
            <code class="settings-diag-path"><?= $e($includeLine) ?></code>
            <button type="button" class="filter-chip active" onclick="copyText(<?= htmlspecialchars(json_encode($includeLine), ENT_QUOTES, 'UTF-8') ?>, 'Include')">
                <?= $icon('content_copy') ?> Copier
            </button>
        </div>
        <div class="settings-diag-list">
            <div class="settings-diag-row">
                <span class="settings-diag-label">XAMPP</span>
                <code class="settings-diag-path"><?= $e($env['native_vhosts_xampp']) ?></code>
            </div>
            <div class="settings-diag-row">
                <span class="settings-diag-label">WAMP</span>
                <code class="settings-diag-path"><?= $e($env['native_vhosts_wamp']) ?></code>
            </div>
        </div>
    </div>

    <div class="btn-card">
        <button type="button" onclick="window.location.href='<?= BASE_URL ?>/'" class="btn-large btn-fullwidth">
            &larr; Retour à l'accueil
        </button>
    </div>
</div>

<script>
(function() {
    const picker = document.getElementById('vh-project-picker');
    const serverName = document.getElementById('vh-servername');
    const serverAlias = document.getElementById('vh-serveralias');
    const docRoot = document.getElementById('vh-docroot');
    const ip = document.getElementById('vh-ip');
    const port = document.getElementById('vh-port');
    const appEnv = document.getElementById('vh-appenv');
    const preview = document.getElementById('vh-preview');
    const warn = document.getElementById('vh-conflict-warn');
    const hostsTip = document.getElementById('vh-hosts-tip');
    const hostsLine = document.getElementById('vh-hosts-line');
    const submitBtn = document.getElementById('vh-submit');
    const nextIpBtn = document.getElementById('vh-next-ip');

    const usedEndpoints = <?= json_encode($usedEndpoints) ?>;
    const originalEndpoint = <?= json_encode($originalEndpoint) ?>;
    const defaultIp = <?= json_encode($defaultIp) ?>;

    function slugify(name) {
        return name.toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-+|-+$/g, '') || 'projet';
    }

    function updatePreview() {
        const sn = serverName.value.trim() || 'monprojet.local';
        const sa = serverAlias.value.trim();
        const dr = (docRoot.value.trim() || 'D:/audri/Documents/AudricDev/monprojet').replace(/\\/g, '/').replace(/\/+$/, '');
        const ipVal = ip.value.trim() || defaultIp;
        const portVal = parseInt(port.value, 10) || 80;
        const envVal = appEnv.value.trim();

        const lines = [];
        lines.push(`<VirtualHost ${ipVal}:${portVal}>`);
        lines.push(`  ServerName ${sn}`);
        if (sa) lines.push(`  ServerAlias ${sa}`);
        lines.push(`  DocumentRoot "${dr}"`);
        if (envVal) lines.push(`  SetEnv APP_ENV ${envVal}`);
        lines.push(`  <Directory "${dr}">`);
        lines.push(`    Options +FollowSymLinks`);
        lines.push(`    AllowOverride All`);
        lines.push(`    Require local`);
        lines.push(`  </Directory>`);
        lines.push(`</VirtualHost>`);
        preview.textContent = lines.join('\n');

        // Détection conflit IP:Port
        const endpoint = `${ipVal}:${portVal}`;
        const conflict = usedEndpoints.includes(endpoint) && endpoint !== originalEndpoint;
        if (conflict) {
            warn.textContent = `Attention : un VirtualHost existe déjà sur ${endpoint}. Change l'IP ou le port.`;
            warn.style.display = 'flex';
            submitBtn.disabled = true;
        } else {
            warn.style.display = 'none';
            submitBtn.disabled = false;
        }

        // Aide fichier hosts si ServerName est un domaine (pas une IP)
        const isIpName = /^\d{1,3}(\.\d{1,3}){3}$/.test(sn);
        if (!isIpName && serverName.value.trim() !== '') {
            hostsLine.textContent = `${ipVal} ${sn}`;
            hostsTip.style.display = 'block';
        } else {
            hostsTip.style.display = 'none';
        }
    }

    if (picker) {
        picker.addEventListener('change', () => {
            const opt = picker.selectedOptions[0];
            if (!opt || !opt.value) return;
            docRoot.value = opt.value;
            if (!serverName.value.trim()) {
                serverName.value = slugify(opt.dataset.name) + '.local';
            }
            updatePreview();
        });
    }

    document.querySelectorAll('[data-port-preset]').forEach(btn => {
        btn.addEventListener('click', () => {
            port.value = btn.dataset.portPreset;
            updatePreview();
        });
    });

    document.querySelectorAll('[data-env-preset]').forEach(btn => {
        btn.addEventListener('click', () => {
            appEnv.value = btn.dataset.envPreset;
            updatePreview();
        });
    });

    if (nextIpBtn) {
        nextIpBtn.addEventListener('click', () => {
            ip.value = defaultIp;
            updatePreview();
        });
    }

    document.getElementById('vh-copy-preview')?.addEventListener('click', () => {
        copyText(preview.textContent, 'Bloc Apache');
    });
    document.getElementById('vh-copy-hosts')?.addEventListener('click', () => {
        copyText(hostsLine.textContent, 'Ligne hosts');
    });

    [serverName, serverAlias, docRoot, ip, port, appEnv].forEach(el => {
        el.addEventListener('input', updatePreview);
    });

    updatePreview();
})();
</script>

<?php if (!empty($message)): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        showToast(<?= json_encode($message) ?>, <?= $messageType === 'error' ? 'true' : 'false' ?>);
    });
</script>
<?php endif; ?>

<?php require __DIR__ . '/../../Public/assets/html/footer.php'; ?>

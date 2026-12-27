<?php

use App\Core\Csrf;

$pageTitle = 'Paramètres & Modules';
require __DIR__ . '/../../Public/assets/html/header.php';
?>

<div class="settings-container">
    <form method="post" action="<?= BASE_URL ?>/settings/store" class="settings-form">
        <?= Csrf::field() ?>

        <div class="settings-grid">
            <!-- Colonne gauche : Environnement -->
            <div class="card settings-card">
                <h2><?= $icon('tune') ?>Environnement XAMPP / WAMP</h2>

                <p class="settings-hint">
                    Stack actuellement détecté : <strong><?= $e($env['stack_label']) ?></strong><br>
                    Racine partagée : <code><?= $e($env['htdocs_path']) ?></code>
                </p>

                <div class="settings-fields">
                    <label class="settings-field">
                        <span><strong>Stack actif</strong></span>
                        <select name="stack_override" class="input-full">
                            <option value="auto" <?= ($prefs['stack_override'] ?? 'auto') === 'auto' ? 'selected' : '' ?>>Automatique (XAMPP par défaut)</option>
                            <option value="xampp" <?= ($prefs['stack_override'] ?? '') === 'xampp' ? 'selected' : '' ?>>Forcer XAMPP</option>
                            <option value="wamp" <?= ($prefs['stack_override'] ?? '') === 'wamp' ? 'selected' : '' ?>>Forcer WAMP</option>
                        </select>
                    </label>

                    <label class="settings-field">
                        <span><strong>Racine XAMPP</strong></span>
                        <input type="text" name="xampp_root" class="input-full" value="<?= $e($prefs['xampp_root'] ?? '') ?>">
                    </label>

                    <label class="settings-field">
                        <span><strong>Racine WAMP</strong></span>
                        <input type="text" name="wamp_root" class="input-full" value="<?= $e($prefs['wamp_root'] ?? '') ?>">
                    </label>

                    <label class="settings-field">
                        <span><strong>Fichier httpd-vhosts.conf partagé</strong></span>
                        <input type="text" name="shared_vhosts_path" class="input-full" value="<?= $e($prefs['shared_vhosts_path'] ?? '') ?>">
                    </label>
                </div>
            </div>

            <!-- Colonne droite : Modules -->
            <div class="card settings-card">
                <h2><?= $icon('extension') ?>Modules du Dashboard</h2>
                <p class="settings-hint">
                    Coche ou décoche les modules à activer. Pour ajouter un module, crée <code>App/Modules/&lt;Nom&gt;/Module.php</code>.
                </p>

                <div class="settings-modules">
                    <?php foreach ($modules as $id => $module): ?>
                        <?php $checked = !in_array($id, $disabledIds, true); ?>
                        <label class="settings-module-item">
                            <input type="checkbox" name="modules[]" value="<?= $e($id) ?>" <?= $checked ? 'checked' : '' ?>>
                            <span class="settings-module-body">
                                <span class="settings-module-title">
                                    <?= $icon($module->icon()) ?>
                                    <strong><?= $e($module->name()) ?></strong>
                                    <code class="settings-module-id"><?= $e($id) ?></code>
                                </span>
                                <span class="settings-module-desc"><?= $e($module->description()) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="settings-actions">
            <button type="submit" class="btn-large settings-save-btn">
                <?= $icon('save') ?> Enregistrer les paramètres
            </button>
        </div>
    </form>

    <!-- Diagnostic pleine largeur -->
    <div class="card settings-card">
        <h2><?= $icon('bug_report') ?>Diagnostic des chemins &amp; fichiers partagés</h2>
        <div class="settings-diag-list">
            <div class="settings-diag-row">
                <span class="settings-diag-label">Vhosts partagés</span>
                <code class="settings-diag-path"><?= $e($env['shared_vhosts_path']) ?></code>
                <span class="settings-badge <?= $env['shared_vhosts_exists'] ? 'ok' : 'ko' ?>"><?= $env['shared_vhosts_exists'] ? 'OK' : 'absent' ?></span>
                <span class="settings-badge <?= $env['shared_vhosts_writable'] ? 'ok' : 'ko' ?>"><?= $env['shared_vhosts_writable'] ? 'écriture OK' : 'non modifiable' ?></span>
            </div>
            <div class="settings-diag-row">
                <span class="settings-diag-label">Apache partagé</span>
                <code class="settings-diag-path"><?= $e($env['shared_apache_conf']) ?></code>
                <span class="settings-badge <?= $env['shared_apache_conf_exists'] ? 'ok' : 'ko' ?>"><?= $env['shared_apache_conf_exists'] ? 'OK' : 'absent' ?></span>
            </div>
            <div class="settings-diag-row">
                <span class="settings-diag-label">PHP partagé</span>
                <code class="settings-diag-path"><?= $e($env['shared_php_ini']) ?></code>
                <span class="settings-badge <?= $env['shared_php_ini_exists'] ? 'ok' : 'ko' ?>"><?= $env['shared_php_ini_exists'] ? 'OK' : 'absent' ?></span>
            </div>
            <div class="settings-diag-row">
                <span class="settings-diag-label">Certificats SSL</span>
                <code class="settings-diag-path"><?= $e($env['shared_crt_path']) ?></code>
            </div>
            <div class="settings-diag-row">
                <span class="settings-diag-label">Logs Apache</span>
                <code class="settings-diag-path"><?= $e($env['apache_logs_path']) ?></code>
            </div>
            <div class="settings-diag-row">
                <span class="settings-diag-label">Error log Apache</span>
                <code class="settings-diag-path"><?= $e($env['apache_error_log']) ?></code>
            </div>
            <div class="settings-diag-row">
                <span class="settings-diag-label">Access log Apache</span>
                <code class="settings-diag-path"><?= $e($env['apache_access_log']) ?></code>
            </div>
            <div class="settings-diag-row">
                <span class="settings-diag-label">PHP error log</span>
                <code class="settings-diag-path"><?= $e($env['php_error_log']) ?></code>
            </div>
        </div>
    </div>

    <div class="btn-card">
        <button type="button" onclick="window.location.href='<?= BASE_URL ?>/'" class="btn-large btn-fullwidth">
            &larr; Retour à l'accueil
        </button>
    </div>
</div>

<?php if (!empty($message)): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof showToast === 'function') {
            showToast(<?= json_encode($message) ?>, <?= $messageType === 'error' ? 'true' : 'false' ?>);
        }
    });
</script>
<?php endif; ?>

<?php require __DIR__ . '/../../Public/assets/html/footer.php'; ?>

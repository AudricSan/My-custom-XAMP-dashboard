<?php
use App\Core\Csrf;
use App\Helpers\Functions;
$e = [Functions::class, 'escape'];
$icon = [Functions::class, 'icon'];
?>
<?php if (!empty($virtualhosts)): ?>
    <div class='vhosts card'>
        <h2><?= $icon('dns') ?>Virtual Hosts <small class="count-badge"><?= count($virtualhosts) ?></small></h2>
        <ul class='vhosts-list'>
            <?php foreach ($virtualhosts as $vh): ?>
                <?php
                    $host = $vh['ip'] === '_default_' ? 'localhost' : $vh['ip'];
                    $port = (int)($vh['port'] ?? 80);
                    $url = 'http://' . $host . ($port !== 80 ? ':' . $port : '') . '/';
                    $label = $vh['servername'] !== '' ? $vh['servername'] : $vh['addr'];
                ?>
                <li class="vhost-row">
                    <div class="vhost-main">
                        <?= $icon('fiber_manual_record') ?>
                        <a href='<?= $e($url) ?>' target='_blank'><?= $e($label) ?></a>
                        <small style="opacity:0.65;">(<?= $e($vh['addr']) ?>)</small>
                    </div>
                    <span class="vhost-actions">
                        <button type="button"
                                class="vhost-action-btn"
                                title="Copier l'URL"
                                onclick="copyText(<?= htmlspecialchars(json_encode($url), ENT_QUOTES, 'UTF-8') ?>, 'URL')">
                            <?= $icon('content_copy') ?>
                        </button>
                        <?php if (!empty($vh['editable'])): ?>
                            <a href='<?= BASE_URL ?>/vhosts?edit=<?= $e($vh['ip']) ?>&port=<?= $port ?>' class="vhost-action-btn" title="Éditer">
                                <?= $icon('edit') ?>
                            </a>
                            <form method="post" action="<?= BASE_URL ?>/vhosts/delete" style="display:inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce VirtualHost ?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="ip" value="<?= $e($vh['ip']) ?>">
                                <input type="hidden" name="port" value="<?= $port ?>">
                                <input type="hidden" name="redirect" value="/">
                                <button type="submit" class="vhost-action-btn vhost-delete" title="Supprimer">
                                    <?= $icon('delete') ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

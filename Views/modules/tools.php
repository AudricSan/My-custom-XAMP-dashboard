<?php
use App\Helpers\Functions;
$e = [Functions::class, 'escape'];
$icon = [Functions::class, 'icon'];
?>
<div class='tools card'>
    <h2><?= $icon('build') ?>Outils</h2>
    <ul class='tools-list'>
        <li><?= $icon('fiber_manual_record') ?> <a href='<?= BASE_URL ?>/?phpinfo=-1'>phpinfo()</a></li>
        <li><?= $icon('fiber_manual_record') ?> <a href='/phpmyadmin/' target='_blank'>phpMyAdmin</a></li>
        <?php foreach ($moduleLinks as $link): ?>
            <li>
                <?= $icon('fiber_manual_record') ?>
                <a href='<?= BASE_URL . $e($link['url']) ?>'<?= !empty($link['external']) ? " target='_blank'" : '' ?>><?= $e($link['label']) ?></a>
            </li>
        <?php endforeach; ?>
        <li><?= $icon('tune') ?> <a href='<?= BASE_URL ?>/settings'>Paramètres & Modules</a></li>
    </ul>
</div>

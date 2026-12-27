<?php
$pageTitle = 'Home';
require __DIR__ . '/../Public/assets/html/header.php';
?>

<div class='container'>
    <?php foreach ($widgets as $widgetHtml): ?>
        <?= $widgetHtml ?>
    <?php endforeach; ?>

    <?php if (empty($widgets)): ?>
        <div class='card'>
            <h2>Aucun module actif</h2>
            <p>Active des modules depuis <a href='<?= BASE_URL ?>/settings'>Paramètres &amp; Modules</a>.</p>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../Public/assets/html/footer.php'; ?>

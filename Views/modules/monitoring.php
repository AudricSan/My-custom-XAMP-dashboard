<?php
use App\Helpers\Functions;
$icon = [Functions::class, 'icon'];
?>
<div class='monitoring card'>
    <h2><?= $icon('monitoring') ?>Monitoring Temps Réel</h2>

    <div class="monitoring-gauges">
        <div class="gauge-container">
            <canvas id="gauge-cpu"></canvas>
            <p class="gauge-label">CPU</p>
        </div>
        <div class="gauge-container">
            <canvas id="gauge-ram"></canvas>
            <p class="gauge-label">RAM</p>
        </div>
    </div>

    <div class="monitoring-realtime">
        <h3>Évolution (30 dernières minutes)</h3>
        <canvas id="chart-realtime"></canvas>
    </div>

    <div class="monitoring-history">
        <h3>Historique (1 heure)</h3>
        <canvas id="chart-history"></canvas>
    </div>
</div>

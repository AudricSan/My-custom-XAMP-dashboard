<?php
use App\Helpers\Functions;
$e = [Functions::class, 'escape'];
$icon = [Functions::class, 'icon'];
?>
<div class='config card server-config'>
    <h2><?= $icon('settings') ?>Server Configuration <span style="font-size:0.65em;opacity:0.75;">(<?= $e($stackLabel) ?>)</span></h2>
    <div class="config-columns">
        <ul class='config-list' id="sysinfo-list-1">
            <li><strong>Stack actif:</strong> <span id="activeStack"><?= $e($stackLabel) ?></span> <small style="opacity:0.7;">(<?= $e($stackRoot) ?>)</small></li>
            <li><strong>Nom de la machine:</strong> <span id="hostname"><?= $e($sysInfo['hostname']) ?></span></li>
            <li><strong>Système d'exploitation:</strong> <span id="os"><?= $e($sysInfo['os']) ?></span></li>
            <br>
            <li><strong>Espace disque utilisé:</strong> <span id="disk_used_gb"><?= $sysInfo['disk_used_gb'] ?></span> Go / <span id="disk_total_gb"><?= $sysInfo['disk_total_gb'] ?></span> Go (<span id="disk_percent"><?= $sysInfo['disk_percent'] ?></span>%)</li>
            <li><strong>Espace disque libre:</strong> <span id="disk_free_gb"><?= $sysInfo['disk_free_gb'] ?></span> Go</li>
            <li><strong>Mémoire totale:</strong> <span id="mem_total"><?= $sysInfo['mem_total'] ? $e($sysInfo['mem_total']) : 'Indisponible' ?></span></li>
            <li><strong>Mémoire libre:</strong> <span id="mem_free"><?= $sysInfo['mem_free'] ? $e($sysInfo['mem_free']) : 'Indisponible' ?></span></li>
        </ul>

        <ul class='config-list' id="sysinfo-list-2">
            <li><strong>Apache Version:</strong> <span id="apacheVersion"><?= $e($sysInfo['apacheVersion']) ?></span> <a href='http://httpd.apache.org/docs/2.4/en/' target='_blank'>Documentation</a></li>
            <li><strong>PHP Version:</strong> <span id="phpVersion"><?= $e($sysInfo['phpVersion']) ?></span> <a href='http://www.php.net/manual/en/' target='_blank'>Documentation</a></li>
            <li><strong>Server Software:</strong> <span id="serverSoftware"><?= $e($sysInfo['serverSoftware']) ?></span></li>
            <li><strong>MySQL Version:</strong> <span id="mysqlVersion"><?= $sysInfo['mysqlVersion'] ? $e($sysInfo['mysqlVersion']) . ' (port: ' . $e($sysInfo['mysqlPort']) . ') <a href="http://dev.mysql.com/doc/index.html" target="_blank">Documentation</a>' : 'Non détecté' ?></span></li>
            <li><strong>MariaDB Version:</strong> <span id="mariadbVersion"><?= $sysInfo['mariadbVersion'] ? $e($sysInfo['mariadbVersion']) . ' (port: ' . $e($sysInfo['mariadbPort']) . ') <a href="https://mariadb.com/kb/en/documentation/" target="_blank">Documentation</a>' : 'Non détecté' ?></span></li>
        </ul>
    </div>
</div>

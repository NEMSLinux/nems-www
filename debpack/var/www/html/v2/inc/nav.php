<?php
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$user = $_SESSION['user'] ?? 'Unknown';
?>
<nav class="nems-top-nav">
    <a href="/v2/" class="nems-brand">NEMS <span>Central Command</span></a>
    
    <div class="nems-nav-menu">
        
        <!-- LAB -->
        <div class="nems-nav-item">
            Lab <i class="fa-solid fa-chevron-down" style="margin-left: 6px; font-size: 0.8em;"></i>
            <div class="nems-dropdown">
                <a href="/ncc/" target="_blank"><i class="fa-solid fa-display"></i> Tactical Display</a>
            </div>
        </div>

        <!-- SETUP -->
        <?php if (nems_has_role('operator')): ?>
        <div class="nems-nav-item">
            Setup <i class="fa-solid fa-chevron-down" style="margin-left: 6px; font-size: 0.8em;"></i>
            <div class="nems-dropdown">
                <a href="/v2/configurator.php"><i class="fa-solid fa-cogs"></i> Configurator</a>
                <?php if (nems_has_role('admin')): ?>
                    <a href="/v2/admin/users.php"><i class="fa-solid fa-users"></i> User Manager</a>
                    <a href="/config/"><i class="fa-solid fa-sliders"></i> System Settings Tool</a>
                <?php endif; ?>
                <?php if (nems_has_role('superadmin')): ?>
                    <a href="/init.php" class="danger"><i class="fa-solid fa-triangle-exclamation"></i> Re-Initialize NEMS</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- REPORT -->
        <div class="nems-nav-item">
            Report <i class="fa-solid fa-chevron-down" style="margin-left: 6px; font-size: 0.8em;"></i>
            <div class="nems-dropdown">
                <?php if (nems_has_role('reporter')): ?>
                    <a href="/ncc/digest/"><i class="fa-solid fa-chart-pie"></i> Executive Digest</a>
                <?php endif; ?>
                <?php if (nems_has_role('operator')): ?>
                    <a href="/info/"><i class="fa-solid fa-server"></i> Server Overview</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- SYSTEM -->
        <?php if (nems_has_role('viewer')): ?>
        <div class="nems-nav-item">
            System <i class="fa-solid fa-chevron-down" style="margin-left: 6px; font-size: 0.8em;"></i>
            <div class="nems-dropdown">
                <?php if (nems_has_role('operator')): ?>
                    <a href="/backup/nems-migrator/"><i class="fa-solid fa-floppy-disk"></i> NEMS Migrator Backups</a>
                <?php endif; ?>
                <a href="/monitorix/"><i class="fa-solid fa-chart-line"></i> Monitorix</a>
                <?php if (nems_has_role('admin')): ?>
                    <a href="/cockpit/" target="_blank"><i class="fa-solid fa-gauge"></i> Cockpit</a>
                <?php endif; ?>
                <?php if (nems_has_role('operator')): ?>
                    <a href="/power/"><i class="fa-solid fa-power-off"></i> Power Controller</a>
                <?php endif; ?>
                <a href="http://<?= $host ?>:8888" target="_blank"><i class="fa-solid fa-microchip"></i> RPi-Monitor</a>
                <?php if (nems_has_role('operator')): ?>
                    <a href="/monit/" target="_blank"><i class="fa-solid fa-heart-pulse"></i> monit Service Monitor</a>
                    <a href="http://<?= $host ?>:61208" target="_blank"><i class="fa-solid fa-eye"></i> Glances</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ORPHANS -->
        <div class="nems-nav-item">
            Orphans <i class="fa-solid fa-chevron-down" style="margin-left: 6px; font-size: 0.8em;"></i>
            <div class="nems-dropdown">
                <a href="/nagios/" target="_blank">Nagios Core</a>
                <a href="/pnp4nagios/" target="_blank">PNP4Nagios Graphs</a>
                <a href="/nagvis/" target="_blank">NagVis</a>
                <a href="/tv/" target="_blank">TV Dashboard</a>
                <a href="/nagiostv/" target="_blank">Tactical Overview</a>
                <a href="/cloud/" target="_blank">NEMS Cloud Services</a>
                <a href="https://patreon.com/nems" target="_blank"><i class="fa-solid fa-heart text-danger"></i> Support Us Links</a>
                <a href="https://docs.nemslinux.com/" target="_blank"><i class="fa-solid fa-life-ring"></i> Get Help Links</a>
            </div>
        </div>

    </div>

    <!-- User Account -->
    <div class="nems-user-menu">
        <span><i class="fa-solid fa-user"></i> <?= htmlspecialchars($user) ?></span>
        <a href="/logout/"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</nav>

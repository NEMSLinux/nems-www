<?php
/**
 * NEMS Configurator - SPA Shell
 */
require_once('/var/www/html/v2/inc/header.php');

if (!nems_has_role('operator')) {
    http_response_code(403);
    die('<div style="padding:40px; color:white;">Configurator requires operator-level access or higher.</div>');
}

$username = $_SESSION['user'];
$apiToken = '';

// Securely fetch API token via sudo
$cmd = ['/usr/bin/sudo', '/usr/local/sbin/nems-userctl', 'info', '--user', $username, '--json'];
$proc = proc_open($cmd, [1 => ['pipe', 'w']], $pipes);
if (is_resource($proc)) {
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    proc_close($proc);
    
    $j = json_decode($out, true);
    if (isset($j['api_token']) && !empty($j['api_token'])) {
        $apiToken = $j['api_token'];
    }
}

if (empty($apiToken)) {
    die("<div style='padding:40px; color:white;'>Error: No API token provisioned for this user. Please use the User Manager to regenerate it.</div>");
}
?>

<style>
    /* Configurator Tool-Specific Styles */
    .nems-main-content { flex-grow: 1; display: flex; flex-direction: row; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px); }
    .nems-tool-sidebar { width: var(--sidebar-width); background: rgba(30, 41, 59, 0.95); color: white; overflow-y: auto; flex-shrink: 0; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; }
    .nems-tool-sidebar a { color: var(--text-muted); text-decoration: none; padding: 12px 20px; display: block; border-left: 3px solid transparent; font-size: 0.95rem; }
    .nems-tool-sidebar a:hover, .nems-tool-sidebar a.active { background: #334155; border-left-color: var(--accent); color: white; }
    
    .config-workspace { flex-grow: 1; display: flex; flex-direction: column; }
    .config-topbar { background: rgba(30, 41, 59, 0.95); padding: 15px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-shrink: 0; }
    .compile-btn { background: #10b981; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: bold; transition: background 0.2s; }
    .compile-btn:hover { background: #059669; }
    
    #app-view { padding: 20px; flex-grow: 1; overflow-y: auto; }
</style>

<div class="nems-main-content">
    <div class="nems-tool-sidebar">
        <div style="padding: 20px; font-size: 1.1rem; font-weight: bold; border-bottom: 1px solid var(--border-color); color: white;">
            <i class="fa fa-cogs" style="margin-right: 8px;"></i> Configurator
        </div>
        <a href="#" data-route="endpoints" class="active">Endpoints</a>
        <a href="#" data-route="endpoint-groups">Endpoint Groups</a>
        <a href="#" data-route="contacts">Contacts</a>
        <a href="#" data-route="advanced">Advanced (Legacy)</a>
    </div>

    <div class="config-workspace">
        <header class="config-topbar">
            <h2 id="view-title" style="margin: 0; font-size: 1.5rem; color: white;">Hosts</h2>
            <button id="btn-compile" class="compile-btn"><i class="fa-solid fa-code-merge"></i> Compile & Deploy</button>
        </header>
        
        <main id="app-view">
            <div id="loading" style="color: var(--text-muted);">Loading configuration data...</div>
        </main>

    </div>
</div>

        <script>
          window.NEMS_API_TOKEN = <?= json_encode($apiToken) ?>;
          window.NEMS_API_BASE = '/v2/api/v2/configurator';
        </script>
        <script type="module" src="/v2/js/app.js"></script>

        <?php require_once('/var/www/html/v2/inc/footer.php'); ?>


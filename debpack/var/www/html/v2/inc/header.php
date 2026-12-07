<?php
/**
 * NEMS Central Command - Global Header
 */
require_once('/var/www/html/inc/functions.php');
if (!initialized()) { 
    header('Location: /init.php'); 
    exit; 
}

require_once('/var/www/html/v2/inc/auth.php');
nems_secure_session_start();
nems_require_login();

// Branding
$nems_logo = file_exists('/var/www/html/img/nems_logo.png') ? '/img/nems_logo.png' : '';
$nems_alias = trim(shell_exec('/usr/local/bin/nems-info alias'));
$page_title = (!empty($nems_alias) && strtoupper($nems_alias) != 'NEMS') ? "NEMS: {$nems_alias}" : "NEMS Central Command";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    
    <!-- Local Font Awesome 6 and jQuery -->
    <link rel="stylesheet" href="/v2/css/font-awesome.min.css">
    <script src="/v2/js/jquery.min.js"></script>
    
    <style>
        :root {
            --topbar-height: 60px;
            --sidebar-width: 250px;
            --bg-dark: rgba(30, 41, 59, 0.95);
            --bg-darker: rgba(15, 23, 42, 0.98);
            --text-light: #f8fafc;
            --text-muted: #cbd5e1;
            --accent: #38bdf8;
            --danger: #ef4444;
            --success: #10b981;
            --border-color: rgba(51, 65, 85, 0.6);
        }
        
        body, html { 
            margin: 0; padding: 0; height: 100%; 
            font-family: system-ui, -apple-system, sans-serif; 
            color: var(--text-light); overflow: hidden; 
            background-color: #121212;
        }
        
        /* Global Navigation */
        .nems-top-nav { height: var(--topbar-height); background-color: var(--bg-darker); display: flex; align-items: center; padding: 0 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.8); position: fixed; top: 0; left: 0; right: 0; z-index: 1000; }
        .nems-brand { color: white; font-size: 1.3rem; font-weight: bold; text-decoration: none; margin-right: 40px; letter-spacing: 0.5px; display: flex; align-items: center; gap: 10px; }
        .nems-brand img { height: 32px; max-width: 150px; object-fit: contain; }
        .nems-brand span { color: var(--accent); }
        
        .nems-nav-menu { display: flex; height: 100%; margin-right: auto; }
        .nems-nav-item { position: relative; color: var(--text-muted); text-decoration: none; padding: 0 15px; display: flex; align-items: center; cursor: pointer; font-size: 0.95rem; font-weight: 500; }
        .nems-nav-item:hover, .nems-nav-item.active { color: white; background-color: rgba(255,255,255,0.05); }
        
        .nems-dropdown { position: absolute; top: var(--topbar-height); left: 0; background: var(--bg-dark); min-width: 220px; display: none; flex-direction: column; box-shadow: 0 8px 16px rgba(0,0,0,0.6); border-radius: 0 0 4px 4px; overflow: hidden; border: 1px solid var(--border-color); border-top: none; }
        .nems-nav-item:hover .nems-dropdown { display: flex; }
        .nems-dropdown a { color: var(--text-muted); text-decoration: none; padding: 12px 16px; font-size: 0.9rem; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; gap: 10px; }
        .nems-dropdown a:hover { background: #334155; color: white; }
        .nems-dropdown a:last-child { border-bottom: none; }
        
        .nems-user-menu { color: var(--text-muted); font-size: 0.9rem; display: flex; align-items: center; gap: 15px; }
        .nems-user-menu a { color: var(--text-light); text-decoration: none; padding: 6px 12px; background-color: #334155; border-radius: 4px; transition: background 0.2s; }
        .nems-user-menu a:hover { background-color: var(--danger); }

        .nems-app-container { display: flex; height: 100vh; padding-top: var(--topbar-height); box-sizing: border-box; position: relative; z-index: 10; }
    </style>
</head>
<body class="fullscreen-static-image">

    <!-- Load NEMS dynamic wallpaper securely -->
    <?php 
      $backgroundElem = '.fullscreen-static-image';
      @include('/var/www/html/inc/wallpaper.php'); 
    ?>

    <nav class="nems-top-nav">
        <a href="/v2/" class="nems-brand">
            <?php if ($nems_logo): ?>
                <img src="<?= htmlspecialchars($nems_logo) ?>" alt="NEMS Linux">
            <?php else: ?>
                NEMS <span>Central Command</span>
            <?php endif; ?>
        </a>
        
        <?php include('/var/www/html/v2/inc/nav.php'); ?>
        
        <div class="nems-user-menu">
            <span><i class="fa-solid fa-user"></i> <?= htmlspecialchars($_SESSION['user'] ?? 'Unknown') ?></span>
            <a href="/logout/"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </nav>
    
    <div class="nems-app-container">

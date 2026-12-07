<?php
/**
 * NEMS Central Command - Global Footer
 */
?>
    </div> <!-- /nems-main-content (Opened in individual pages) -->
</div> <!-- /nems-app-container (Opened in header.php) -->

<footer style="position: fixed; bottom: 0; right: 25px; padding: 6px 15px; background: rgba(15, 23, 42, 0.9); border-top-left-radius: 6px; border-top-right-radius: 6px; border: 1px solid var(--border-color); border-bottom: none; color: var(--text-muted); font-size: 0.8rem; z-index: 2000; backdrop-filter: blur(5px);">
    NEMS Linux Version <?= function_exists('ver') ? ver() : '2.0' ?> | <a href="/credits/" style="color: var(--accent); text-decoration: none;">Credits</a>
</footer>

</body>
</html>

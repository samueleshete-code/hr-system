<?php
/**
 * Clears PHP OPcache so updated bootstrap.php takes effect.
 * DELETE THIS FILE after running.
 */
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo '<p style="font-family:monospace;padding:20px;">✅ OPcache cleared successfully. <a href="members-list.php">Go to Members List</a></p>';
} else {
    echo '<p style="font-family:monospace;padding:20px;">ℹ️ OPcache not enabled — no action needed. <a href="members-list.php">Go to Members List</a></p>';
}
// Also touch bootstrap to force reload
touch(__DIR__ . '/../app/config/bootstrap.php');
touch(__DIR__ . '/../app/helpers/Lang.php');
echo '<p style="font-family:monospace;padding:0 20px;">✅ File timestamps updated. Bootstrap will reload on next request.</p>';
echo '<p style="font-family:monospace;padding:0 20px;color:#c00;">Delete clear-cache.php now.</p>';

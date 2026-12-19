<?php
/**
 * Uninstall script.
 */

// Exit if accessed directly or not uninstalling.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once __DIR__ . '/includes/class-cache-manager.php';

/**
 * Clean up plugin data on uninstall, across every site on multisite.
 */
function drpepper_ipsum_uninstall() {
    (new DrPepperIpsum\Cache_Manager())->flush_network();
}

drpepper_ipsum_uninstall();

<?php
/**
 * Plugin Name: Dr Pepper Ipsum Block
 * Plugin URI:  https://github.com/chrismccoy/drpepper-ipsum-block
 * Description: A WordPress block that generates Dr Pepper ipsum text via the drpepperipsum.com API.
 * Version:     1.0.0
 * Author:      Chris McCoy
 * Author URI:  https://github.com/chrismccoy
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: drpepper-ipsum
 * Domain Path: /languages
 */

namespace DrPepperIpsum;

// Prevent direct file access.
defined('ABSPATH') || exit;

define('DRPEPPER_IPSUM_VERSION', '1.0.0');
define('DRPEPPER_IPSUM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DRPEPPER_IPSUM_MIN_PHP', '7.4');
define('DRPEPPER_IPSUM_MIN_WP', '6.0');

require_once DRPEPPER_IPSUM_PLUGIN_DIR . 'includes/class-api-handler.php';
require_once DRPEPPER_IPSUM_PLUGIN_DIR . 'includes/class-cache-manager.php';
require_once DRPEPPER_IPSUM_PLUGIN_DIR . 'includes/class-block-registration.php';
require_once DRPEPPER_IPSUM_PLUGIN_DIR . 'includes/class-plugin.php';

/**
 * Initialize the plugin.
 */
function init_plugin() {
    if (version_compare(PHP_VERSION, DRPEPPER_IPSUM_MIN_PHP, '<')) {
        add_action('admin_notices', __NAMESPACE__ . '\\php_version_notice');
        return;
    }

    if (version_compare(get_bloginfo('version'), DRPEPPER_IPSUM_MIN_WP, '<')) {
        add_action('admin_notices', __NAMESPACE__ . '\\wp_version_notice');
        return;
    }

    Plugin::get_instance();
}

add_action('plugins_loaded', __NAMESPACE__ . '\\init_plugin');

/**
 * Drop cached API responses when the plugin is deactivated.
 */
function flush_cache($network_wide = false) {
    $cache_manager = new Cache_Manager();

    if ($network_wide) {
        $cache_manager->flush_network();
        return;
    }

    $cache_manager->flush();
}

register_deactivation_hook(__FILE__, __NAMESPACE__ . '\\flush_cache');

/**
 * Display PHP version notice.
 */
function php_version_notice() {
    printf(
        '<div class="notice notice-error"><p>%s</p></div>',
        sprintf(
            esc_html__(
                'Dr Pepper Ipsum Block requires PHP %s or higher.',
                'drpepper-ipsum'
            ),
            esc_html(DRPEPPER_IPSUM_MIN_PHP)
        )
    );
}

/**
 * Display WordPress version notice.
 */
function wp_version_notice() {
    printf(
        '<div class="notice notice-error"><p>%s</p></div>',
        sprintf(
            esc_html__(
                'Dr Pepper Ipsum Block requires WordPress %s or higher.',
                'drpepper-ipsum'
            ),
            esc_html(DRPEPPER_IPSUM_MIN_WP)
        )
    );
}

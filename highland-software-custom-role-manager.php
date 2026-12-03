<?php
/**
 * Plugin Name: Highland Software Custom Role Manager
 * Plugin URI:  https://highland-software.com/highland-software-custom-roles-manager
 * Description: Extend WordPress role management by allowing administrators to create custom roles and assign multiple roles to users. Includes a visual builder interface with drag-and-drop ordering and capability controls.
 * Version:     1.0.7
 * Author:      James Rodgers
 * Author URI:  https://highland-software.com
 * Text Domain: highland-software-custom-role-manager
 * Domain Path: /languages
 * Requires at least: 5.4
 * Requires PHP: 7.2
 * Tested up to: 7.1
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

/**
 * Prevent direct access to this file.
 * Ensures the plugin only runs within the WordPress environment.
 */
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin constants
 *
 * HSCRM_PATH: Absolute filesystem path to plugin directory
 * HSCRM_URL:  Public URL to plugin directory
 *
 * These are used throughout the plugin for includes and asset loading.
 */
define( 'HSCRM_PATH', plugin_dir_path(__FILE__) );
define( 'HSCRM_URL', plugin_dir_url(__FILE__) );
define( 'HSCRM_VERSION', '1.0.8' );
define( 'HSCRM_MANAGE_CAP', 'hscrm_manage_roles' );
/**
 * Plugin activation hook
 *
 * Stores install timestamp for potential future use
 * (e.g., migrations, analytics, version upgrades)
 *
 * SECURITY:
 * - No user input involved
 *
 * IMPORTANT:
 * - Must reference the correct main plugin file
 */
register_activation_hook(__FILE__, 'hscrm_activate');

function hscrm_activate() {
    if (!get_option('hscrm_install_time')) {
        update_option('hscrm_install_time', time());
    }

    $admin_role = get_role( 'administrator' );

    if ( $admin_role && ! $admin_role->has_cap( HSCRM_MANAGE_CAP ) ) {
        $admin_role->add_cap( HSCRM_MANAGE_CAP );
    }

    global $wpdb;

    $table = $wpdb->prefix . 'hscrm_logs';
    $charset = $wpdb->get_charset_collate();

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $sql = "CREATE TABLE $table (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        time DATETIME NOT NULL,
        user_id BIGINT UNSIGNED DEFAULT NULL,
        user_name VARCHAR(60) DEFAULT '',
        action VARCHAR(50) NOT NULL,
        target_user_id BIGINT UNSIGNED DEFAULT NULL,
        role VARCHAR(100) DEFAULT '',
        capability VARCHAR(100) DEFAULT '',
        ip_address VARCHAR(45) DEFAULT '',
        screen VARCHAR(100) DEFAULT '',
        source VARCHAR(100) DEFAULT '',
        meta LONGTEXT NULL,
        PRIMARY KEY (id),
        KEY action (action),
        KEY user_id (user_id),
        KEY target_user_id (target_user_id)
    ) $charset;";

    dbDelta($sql);
}

function hscrm_ensure_manage_capability() {
    $admin_role = get_role( 'administrator' );

    if ( $admin_role && ! $admin_role->has_cap( HSCRM_MANAGE_CAP ) ) {
        $admin_role->add_cap( HSCRM_MANAGE_CAP );
    }
}

add_action( 'admin_init', 'hscrm_ensure_manage_capability' );

/**
 * Load core plugin modules
 *
 * Each file is responsible for a specific part of the plugin:
 *
 * init.php         - bootstrapping and core hooks
 * assets.php       - script and style registration/enqueue
 * ajax.php         - AJAX handlers for builder UI
 * roles.php        - role creation and management logic
 * capabilities.php - capability definitions and mapping
 * user-ui.php      - user profile UI (multi-role selection)
 * admin-page.php   - admin interface for role builder
 *
 * Security note:
 * Using require_once ensures files are only included once and prevents redeclaration errors.
 */

require_once HSCRM_PATH . 'includes/upgrades.php';
require_once HSCRM_PATH . 'includes/logger.php';
require_once HSCRM_PATH . 'includes/helpers.php';
require_once HSCRM_PATH . 'includes/init.php';
require_once HSCRM_PATH . 'includes/assets.php';
require_once HSCRM_PATH . 'includes/ajax.php';
require_once HSCRM_PATH . 'includes/roles.php';
require_once HSCRM_PATH . 'includes/capabilities.php';
require_once HSCRM_PATH . 'includes/user-ui.php';
require_once HSCRM_PATH . 'includes/admin-page.php';

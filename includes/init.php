<?php

/**
 * File: init.php
 *
 * Purpose:
 * Handles plugin initialization, default settings, activation logic,
 * translation loading, and admin menu registration.
 *
 * Responsibilities:
 * - Set default plugin options
 * - Handle activation-time setup
 * - Load translation files
 * - Register admin menu page
 *
 * Notes:
 * - Runs early in plugin lifecycle
 * - Should not contain heavy logic
 * - All hooks are scoped to WordPress lifecycle events
 */

if (!defined('ABSPATH')) {
    exit;
}

$hscrm_current_db_version = get_option('hscrm_db_version', '1.0.0');

if (version_compare($hscrm_current_db_version, HSCRM_VERSION, '<')) {
    hscrm_upgrade($hscrm_current_db_version);
}

/**
 * Set default options on first admin load
 *
 * Ensures uninstall behavior is defined.
 *
 * Edge Case:
 * - Only adds option if it does not exist
 * - Does not overwrite user-defined value
 */
add_action('admin_init', function () {

    if (get_option('hscrm_preserve_roles_on_uninstall') === false) {
        add_option('hscrm_preserve_roles_on_uninstall', true);
    }

});

/**
 * Register admin menu page
 *
 * Adds top-level menu item in WordPress admin.
 *
 * SECURITY:
 * - Restricted to users with 'manage_options' capability
 *
 * I18N:
 * - Strings are translatable
 */
add_action('admin_menu', function () {

    add_menu_page(
        esc_html__('HS Roles', 'highland-software-custom-role-manager'),
        esc_html__('HS Roles', 'highland-software-custom-role-manager'),
        HSCRM_MANAGE_CAP,
        'hscrm_options',
        'hscrm_page'
    );

    add_submenu_page(
        'hscrm_options',
        esc_html__('Role Manager Logs', 'highland-software-custom-role-manager'),
        esc_html__('Role Logs', 'highland-software-custom-role-manager'),
        HSCRM_MANAGE_CAP,
        'hscrm-logs',
        'hscrm_render_logs_page'
    );


});





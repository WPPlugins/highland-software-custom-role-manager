<?php

/**
 * File: assets.php
 *
 * Purpose:
 * Handles enqueueing of JavaScript and CSS assets for admin pages,
 * and passes dynamic PHP data to JavaScript.
 *
 * Responsibilities:
 * - Conditionally load scripts/styles on relevant admin pages
 * - Provide role and capability data to frontend scripts
 * - Expose AJAX endpoint and nonce for secure requests
 *
 * Notes:
 * - Only loads on user/profile pages and plugin admin pages
 * - Avoids unnecessary asset loading for performance
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue admin scripts and styles
 */
add_action('admin_enqueue_scripts', function ($hook) {

    /**
     * Determine whether to load assets
     *
     * Loads on:
     * - User edit/profile/create pages
     * - Plugin admin pages (identified by 'hscrm' in hook)
     */

    if (!hscrm_user_can_manage_roles()) {
        return;
    }

    $load_assets = false;

    if (in_array($hook, ['user-edit.php', 'profile.php', 'user-new.php'], true)) {
        $load_assets = true;
    }

    if (strpos($hook, 'hscrm') !== false) {
        $load_assets = true;
    }

    // Bail early if not needed
    if (!$load_assets) {
        return;
    }

    /**
     * Enqueue required scripts
     *
     * Dependency chain ensures proper load order:
     * ajax → data → ui → events → core
     */
    wp_enqueue_script('jquery-ui-sortable');

    wp_enqueue_script(
        'hscrm-ajax',
        HSCRM_URL . 'assets/js/hscrm-ajax.js',
        ['jquery'],
        HSCRM_VERSION,
        true
    );

    wp_enqueue_script(
        'hscrm-data',
        HSCRM_URL . 'assets/js/hscrm-data.js',
        ['jquery', 'hscrm-ajax'],
        HSCRM_VERSION,
        true
    );

    wp_enqueue_script(
        'hscrm-ui',
        HSCRM_URL . 'assets/js/hscrm-ui.js',
        ['jquery', 'hscrm-data'],
        HSCRM_VERSION,
        true
    );

    wp_enqueue_script(
        'hscrm-events',
        HSCRM_URL . 'assets/js/hscrm-events.js',
        ['jquery', 'hscrm-ui'],
        HSCRM_VERSION,
        true
    );

    wp_enqueue_script(
        'hscrm-core',
        HSCRM_URL . 'assets/js/hscrm-core.js',
        ['jquery', 'hscrm-events'],
        HSCRM_VERSION,
        true
    );

    /**
     * Enqueue plugin stylesheet
     */
    wp_enqueue_style(
        'hscrm-style',
        HSCRM_URL . 'assets/css/style.css',
        [],
        HSCRM_VERSION
    );

    /**
     * Build role → capabilities map
     *
     * SECURITY:
     * - Only exposes enabled capabilities
     * - Excludes restricted high-privilege capabilities
     *
     * EDGE CASE:
     * - Ensures roles exist before iterating
     */
    $roles_array = [];

    $restricted_caps = function_exists( 'hscrm_get_restricted_capabilities' )
        ? hscrm_get_restricted_capabilities()
        : [ 'manage_options', 'hscrm_managed' ];

    $wp_roles = wp_roles();

    if (!empty($wp_roles->roles)) {

        foreach ($wp_roles->roles as $key => $role) {

            $caps = [];

            if (!empty($role['capabilities']) && is_array($role['capabilities'])) {

                foreach ($role['capabilities'] as $cap => $enabled) {

                    $cap = sanitize_key( $cap );

                    if ($enabled && ! in_array( $cap, $restricted_caps, true )) {
                        $caps[] = $cap;
                    }
                }
            }

            // Normalize role key to lowercase for consistency in JS
            $roles_array[strtolower($key)] = $caps;
        }
    }

    /**
     * Pass role capability data to JavaScript
     *
     * Accessible as: window.hscrmRoles
     */
    wp_localize_script('hscrm-core', 'hscrmRoles', $roles_array);

    /**
     * Inject capabilities HTML into JS
     *
     * NOTE:
     * - Uses wp_add_inline_script instead of wp_localize_script for non-array data
     * - JSON encoded for safe JS usage
     *
     * SECURITY:
     * - Ensure hscrm_get_capabilities_html() returns safe HTML (escaped where needed)
     */
    $cap_html = hscrm_get_capabilities_html();

    wp_add_inline_script(
        'hscrm-core',
        'window.hscrmCapabilitiesHTML = ' . wp_json_encode($cap_html) . ';',
        'before'
    );

    $handles = ['hscrm-ajax','hscrm-data','hscrm-ui','hscrm-events','hscrm-core'];

    foreach ($handles as $handle) {
        wp_set_script_translations(
            $handle,
            'highland-software-custom-role-manager',
            plugin_dir_path(__FILE__) . '../languages'
        );
    }

    /**
     * Provide AJAX configuration to JavaScript
     *
     * SECURITY:
     * - Nonce used to validate requests server-side
     */
    wp_localize_script('hscrm-core', 'hscrm_ajax_object', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('hscrm_ajax_nonce')
    ]);

});

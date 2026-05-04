<?php

/**
 * File: roles.php
 *
 * Purpose:
 * Synchronizes custom roles defined in the builder UI with WordPress roles.
 *
 * Responsibilities:
 * - Create new roles
 * - Update role names and capabilities
 * - Remove stale roles previously managed by the plugin
 *
 * Notes:
 * - Uses a custom capability flag 'hscrm_managed' to track plugin-managed roles
 * - Avoids modifying core WordPress roles
 * - Must be called after saving builder data
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Sync roles with WordPress
 *
 * @param array $saved_roles Builder configuration data
 */
function hscrm_sync_roles($saved_roles){

    /**
     * Validate input
     *
     * EDGE CASE:
     * - Prevents fatal errors if invalid data passed
     */
    if (!is_array($saved_roles)) {
        return;
    }

    /**
     * Ensure global roles object exists
     */
    global $wp_roles;

    if (!isset($wp_roles)) {
        $wp_roles = wp_roles();
    }

    $existing_roles = $wp_roles->roles;

    /**
     * Core roles that must never be modified or removed
     */
    $core_roles = ['administrator','editor','author','contributor','subscriber'];

    /**
     * Extract valid builder roles
     *
     * Structure:
     * [
     *   'slug' => string,
     *   'name' => string,
     *   'caps' => array
     * ]
     */
    $builder_roles = [];

    foreach ($saved_roles as $item) {

        if (($item['type'] ?? '') === 'role') {

            $slug = sanitize_key($item['roleSlug'] ?? '');
            // Block core roles from ever entering pipeline
            if (in_array($slug, $core_roles, true)) {
                continue;
            }
            $name = sanitize_text_field($item['roleName'] ?? '');
            $caps = $item['capabilities'] ?? [];

            /**
             * EDGE CASE:
             * - Skip invalid or incomplete role definitions
             */
            if ($slug && $name && is_array($caps)) {
                $builder_roles[] = [
                    'slug' => $slug,
                    'name' => $name,
                    'caps' => $caps
                ];
            }
        }
    }

    /**
     * =====================================================
     * ADD / UPDATE ROLES + CAPABILITIES
     * =====================================================
     */
    foreach ($builder_roles as $role_data) {

        $slug = $role_data['slug'];

        // HARD BLOCK: never allow core roles to be modified
        if (in_array($slug, $core_roles, true)) {
            continue;
        }

        $name = $role_data['name'];
        $caps = $role_data['caps'];

        $role_obj = get_role($slug);

        /**
         * Create role if it does not exist
         */
        if (!$role_obj) {

            $cap_array = [
                'read' => true,              // minimum required capability
                'hscrm_managed' => true     // internal tracking flag
            ];

            /**
             * Add capabilities
             *
             * SECURITY NOTE:
             * - Capabilities come from UI, must be trusted or validated upstream
             */
            foreach ($caps as $cap) {
                $cap = sanitize_key($cap);

                if ($cap === 'manage_options') {
                    continue;
                }

                $cap_array[$cap] = true;
            }

            add_role($slug, $name, $cap_array);
            continue;
        }

        /**
         * Ensure role is marked as plugin-managed
         */
        if (!in_array($slug, $core_roles, true) && !$role_obj->has_cap('hscrm_managed')) {
            $role_obj->add_cap('hscrm_managed');
        }

        /**
         * Update role name if changed
         *
         * WordPress does not support renaming roles directly,
         * so role is recreated with existing capabilities.
         */
        $existing = $existing_roles[$slug]['name'] ?? '';

        if ($existing !== $name) {

            $existing_caps = $role_obj->capabilities;

            remove_role($slug);
            add_role($slug, $name, $existing_caps);

            $role_obj = get_role($slug);
        }


        // FINAL DEFENSE: never touch core roles
        if (in_array($slug, $core_roles, true)) {
            continue;
        }
        /**
         * Sync capabilities
         */
        $current_caps = array_keys(array_filter($role_obj->capabilities));

        /**
         * Add new capabilities
         */
        foreach ($caps as $cap) {
            $cap = sanitize_key($cap);

            if (!$role_obj->has_cap($cap)) {
                $role_obj->add_cap($cap);

                hscrm_log_event('cap_added', [
                    'role' => $slug,
                    'capability' => $cap,
                ]);
            }
        }

        /**
         * Remove capabilities not present in builder
         *
         * Preserves:
         * - 'read' (required)
         * - 'hscrm_managed' (internal flag)
         */
        foreach ($current_caps as $cap) {

            if ($cap === 'hscrm_managed' || $cap === 'read') {
                continue;
            }

            if (!in_array($cap, $caps, true)) {
                $role_obj->remove_cap($cap);

                hscrm_log_event('cap_removed', [
                    'role' => $slug,
                    'capability' => $cap,
                ]);
            }
        }
    }

    /**
     * =====================================================
     * REMOVE STALE ROLES
     * =====================================================
     *
     * Removes roles that:
     * - Were previously managed by plugin
     * - No longer exist in builder config
     */
    $builder_slugs = array_column($builder_roles, 'slug');

    foreach ($existing_roles as $slug => $role) {

        if (in_array($slug, $core_roles, true)) {
            continue;
        }

        $caps = $role['capabilities'] ?? [];
        $is_managed = !empty($caps['hscrm_managed']);

        /**
         * FIXED LOGIC:
         * - Previously used isset($builder_roles[$slug]) which is incorrect
         */
        if ($is_managed && !in_array($slug, $builder_slugs, true)) {

            /**
             * Reassign users to default role before removal
             *
             * EDGE CASE:
             * - Prevents users from having no valid role
             */
            $default_role = get_option('default_role', 'subscriber');

            $users = get_users(['role' => $slug]);

            foreach ($users as $user) {
                $user->set_role($default_role);
            }

            remove_role($slug);
        }
    }
}
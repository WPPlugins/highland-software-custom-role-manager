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
function hscrm_sync_roles($saved_roles) {

    $result = [
        'created' => 0,
        'updated' => 0,
        'removed' => 0,
        'warnings' => [],
        'errors' => [],
    ];

    /**
     * Validate input
     *
     * EDGE CASE:
     * - Prevents fatal errors if invalid data passed
     */
    if (!is_array($saved_roles)) {
        return $result;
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
        $caps = hscrm_sanitize_role_capabilities( $role_data['caps'] );

        $role_obj = get_role($slug);
        $role_changed = false;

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


                $cap_array[$cap] = true;
            }

            $created_role = add_role($slug, $name, $cap_array);

            if ($created_role) {
                $result['created']++;
            } else {
                $result['errors'][] = sprintf('Unable to create role "%s".', $slug);
            }

            continue;
        }

        /**
         * Ensure role is marked as plugin-managed
         */
        if (!in_array($slug, $core_roles, true) && !$role_obj->has_cap('hscrm_managed')) {
            $role_obj->add_cap('hscrm_managed');
            $role_changed = true;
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
            $renamed_role = add_role($slug, $name, $existing_caps);

            if (!$renamed_role) {
                $result['errors'][] = sprintf('Unable to update role "%s".', $slug);
                continue;
            }

            $role_obj = get_role($slug);
            $role_changed = true;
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
                $role_changed = true;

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
                $role_changed = true;

                hscrm_log_event('cap_removed', [
                    'role' => $slug,
                    'capability' => $cap,
                ]);
            }
        }

        if ($role_changed) {
            $result['updated']++;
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
            $result['removed']++;
        }
    }

    return $result;
}

/**
 * Create a recoverable snapshot before a destructive role save.
 *
 * @param array $config Saved builder configuration.
 * @param bool  $preserve_roles_on_uninstall Current uninstall preference.
 * @param array $role_slugs Role slugs that may be removed.
 * @return string|false Snapshot ID or false on failure.
 */
function hscrm_create_role_snapshot($config, $preserve_roles_on_uninstall, $role_slugs) {

    $role_slugs = array_values(array_unique(array_filter(array_map('sanitize_key', (array) $role_slugs))));
    $role_data = [];
    $user_roles = [];
    $wp_roles = wp_roles();

    foreach ($role_slugs as $slug) {
        $role = get_role($slug);

        if (!$role) {
            continue;
        }

        $role_data[$slug] = [
            'name' => $wp_roles->roles[$slug]['name'] ?? $slug,
            'capabilities' => (array) $role->capabilities,
        ];

        $user_ids = get_users([
            'role' => $slug,
            'fields' => 'ids',
            'number' => -1,
        ]);

        foreach ((array) $user_ids as $user_id) {
            $user = get_userdata($user_id);

            if ($user) {
                $user_roles[(string) $user_id] = array_values((array) $user->roles);
            }
        }
    }

    $snapshot_id = wp_generate_uuid4();
    $snapshots = get_option('hscrm_role_snapshots', []);

    if (!is_array($snapshots)) {
        $snapshots = [];
    }

    $snapshots[] = [
        'id' => $snapshot_id,
        'created_at' => current_time('mysql'),
        'created_by' => get_current_user_id(),
        'config' => is_array($config) ? $config : [],
        'preserve_roles_on_uninstall' => (bool) $preserve_roles_on_uninstall,
        'roles' => $role_data,
        'user_roles' => $user_roles,
    ];

    $snapshots = array_slice($snapshots, -10);

    if (!update_option('hscrm_role_snapshots', $snapshots)) {
        $stored = get_option('hscrm_role_snapshots', []);

        if (!is_array($stored) || !array_filter($stored, function ($snapshot) use ($snapshot_id) {
            return is_array($snapshot) && ($snapshot['id'] ?? '') === $snapshot_id;
        })) {
            return false;
        }
    }

    return $snapshot_id;
}

/**
 * Restore the most recent role snapshot.
 *
 * @return array|WP_Error Restore result or error.
 */
function hscrm_restore_last_role_snapshot() {

    $snapshots = get_option('hscrm_role_snapshots', []);

    if (!is_array($snapshots) || empty($snapshots)) {
        return new WP_Error(
            'hscrm_no_snapshot',
            __('No role snapshot is available to restore.', 'highland-software-custom-role-manager')
        );
    }

    $snapshot = array_pop($snapshots);
    $config = is_array($snapshot['config'] ?? null) ? $snapshot['config'] : [];

    if (!update_option('hscrm_roles', $config) && get_option('hscrm_roles', []) !== $config) {
        return new WP_Error(
            'hscrm_restore_roles_failed',
            __('Unable to restore the saved role configuration.', 'highland-software-custom-role-manager')
        );
    }

    $preserve_value = !empty($snapshot['preserve_roles_on_uninstall']);

    if (
        !update_option('hscrm_preserve_roles_on_uninstall', $preserve_value) &&
        (bool) get_option('hscrm_preserve_roles_on_uninstall', true) !== $preserve_value
    ) {
        return new WP_Error(
            'hscrm_restore_preference_failed',
            __('Unable to restore the uninstall preference.', 'highland-software-custom-role-manager')
        );
    }

    $sync = hscrm_sync_roles($config);

    foreach ((array) ($snapshot['user_roles'] ?? []) as $user_id => $roles) {
        $user = new WP_User(absint($user_id));
        $roles = array_values(array_unique(array_filter(array_map('sanitize_key', (array) $roles))));
        $roles = array_values(array_filter($roles, function ($role) {
            return get_role($role) !== null;
        }));

        if (!$user->exists() || empty($roles)) {
            continue;
        }

        $user->set_role($roles[0]);

        foreach (array_slice($roles, 1) as $role) {
            $user->add_role($role);
        }
    }

    update_option('hscrm_role_snapshots', $snapshots);

    return [
        'sync' => $sync,
        'snapshot_id' => $snapshot['id'] ?? '',
    ];
}

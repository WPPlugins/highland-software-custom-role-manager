<?php

/**
 * File: uninstall.php
 *
 * Purpose:
 * Handles cleanup when the plugin is deleted via WordPress admin.
 *
 * Responsibilities:
 * - Optionally remove custom roles created by the plugin
 * - Remove plugin-specific options from the database
 * - Clean up user role assignments if roles are deleted
 *
 * Notes:
 * - This file is executed directly by WordPress during uninstall
 * - Plugin environment is NOT fully loaded here
 * - Only use WordPress core functions that are safe in uninstall context
 */

/**
 * Prevent direct access
 *
 * Ensures this file only runs during WordPress uninstall process.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Determine whether roles should be preserved
 *
 * Default: true (safer for production environments)
 */
$hscrm_preserve = get_option('hscrm_preserve_roles_on_uninstall', true);

/**
 * Remove custom roles and clean up user assignments
 */
if (!$hscrm_preserve) {

    /**
     * Default WordPress roles that must NEVER be removed
     */
    $hscrm_default_roles = ['administrator', 'editor', 'author', 'contributor', 'subscriber'];

    /**
     * Retrieve saved role definitions
     *
     * Expected structure:
     * [
     *   [ 'type' => 'role', 'roleSlug' => 'custom_role' ],
     *   ...
     * ]
     */
    $hscrm_saved = get_option('hscrm_roles', []);

    if (is_array($hscrm_saved)) {

        /**
         * Collect custom role slugs first
         *
         * This avoids repeated user loops for each role
         */
        $hscrm_custom_roles = [];

        foreach ($hscrm_saved as $hscrm_row) {

            // Skip non-role entries (e.g., groupings)
            if (($hscrm_row['type'] ?? '') !== 'role') {
                continue;
            }

            $hscrm_slug = sanitize_key($hscrm_row['roleSlug'] ?? '');

            // Skip invalid or default roles
            if (!$hscrm_slug || in_array($hscrm_slug, $default_roles, true)) {
                continue;
            }

            $hscrm_custom_roles[] = $hscrm_slug;
        }

        /**
         * Remove custom roles from all users
         *
         * Edge case:
         * - Users may still have roles assigned that are about to be removed
         * - We remove them first to prevent orphaned role assignments
         */
        if (!empty($hscrm_custom_roles)) {

            $hscrm_users = get_users();

            foreach ($hscrm_users as $hscrm_user) {

                $hscrm_user_obj = new WP_User($hscrm_user->ID);
                $hscrm_user_roles = $hscrm_user_obj->roles;

                foreach ($hscrm_user_roles as $hscrm_role) {

                    if (in_array($hscrm_role, $hscrm_custom_roles, true)) {
                        $hscrm_user_obj->remove_role($hscrm_role);
                    }
                }
            }

            /**
             * Remove roles from WordPress
             *
             * Important:
             * - Only remove roles AFTER user cleanup
             */
            foreach ($hscrm_custom_roles as $hscrm_role_slug) {
                remove_role($hscrm_role_slug);
            }
        }
    }
}

/**
 * Always remove plugin options
 *
 * These are safe to delete regardless of preservation setting
 */
delete_option('hscrm_roles');
delete_option('hscrm_preserve_roles_on_uninstall');
<?php

/**
 * File: user-ui.php
 *
 * Purpose:
 * Replaces the default WordPress role dropdown with a multi-role checkbox UI.
 *
 * Responsibilities:
 * - Render role selection UI on user/profile screens
 * - Load both default and custom roles
 * - Persist selected roles to user meta
 * - Optionally assign primary role for WordPress compatibility
 *
 * Notes:
 * - Uses 'hscrm_custom_roles' user meta for storage
 * - Maintains compatibility with WordPress single-role system
 * - Requires proper nonce verification for security
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render role checkbox UI
 */
add_action('show_user_profile', 'hscrm_render_role_checkboxes', 100);
add_action('edit_user_profile', 'hscrm_render_role_checkboxes', 100);
add_action('user_new_form', 'hscrm_render_role_checkboxes', 100);

function hscrm_render_role_checkboxes($user){

    $can_promote = current_user_can('promote_users');

    /**
     * Validate permissions
     */
    if (is_object($user) && isset($user->ID)) {

        if (!current_user_can('edit_user', $user->ID)) {
            return;
        }
    }

    /**
     * =====================================================
     * USER ROLES
     * =====================================================
     */

    $user_roles = [];

    if (is_object($user) && isset($user->ID)) {

        /**
         * Real WP roles
         */
        $user_roles = (array) $user->roles;

        /**
         * Merge legacy/custom meta
         */
        $meta_roles = get_user_meta($user->ID, 'hscrm_custom_roles', true);

        if (is_array($meta_roles)) {
            $user_roles = array_merge($user_roles, $meta_roles);
        }

        $user_roles = array_values(
            array_unique(
                array_filter($user_roles)
            )
        );

    } else {

        $default_role = get_option('default_role', 'subscriber');

        $user_roles = [$default_role];
    }

    /**
     * =====================================================
     * LOAD ALL ROLES
     * =====================================================
     */

    $wp_roles = get_editable_roles();

    /**
     * =====================================================
     * LOAD SAVED UI CONFIG
     * =====================================================
     */

    $saved = get_option('hscrm_roles', []);

    if (!is_array($saved)) {
        $saved = [];
    }

    /**
     * =====================================================
     * TRACK RENDERED ROLES
     * =====================================================
     */

    $rendered_roles = [];

    /**
     * =====================================================
     * CORE WORDPRESS ROLES
     * =====================================================
     */

    $core_roles = [
        'administrator',
        'editor',
        'author',
        'contributor',
        'subscriber'
    ];

    /**
     * =====================================================
     * UI START
     * =====================================================
     */

    echo '<table class="hscrm-role-table">';

    echo '<tr class="hscrm-role-row">';

    echo '<th scope="row">';
    echo '<label>' . esc_html__('Roles','highland-software-custom-role-manager') . '</label>';
    echo '</th>';

    echo '<td>';

    /**
     * =====================================================
     * RENDER CORE ROLES FIRST
     * =====================================================
     */

    echo '<div style="
        font-weight:bold;
        margin-bottom:6px;
    ">';

    echo esc_html__(
        'WP Default Roles',
        'highland-software-custom-role-manager'
    );

    echo '</div>';

    foreach ($core_roles as $role_slug) {

        if (!isset($wp_roles[$role_slug])) {
            continue;
        }

        $rendered_roles[] = $role_slug;

        $label = $wp_roles[$role_slug]['name'];

        $is_checked = in_array(
            $role_slug,
            $user_roles,
            true
        );

        echo '<label style="
            display:block;
            margin-bottom:6px;
        ">';

        echo '<input type="checkbox"
            name="hscrm_roles[]"
            value="' . esc_attr($role_slug) . '" ';

        checked($is_checked, true);

        disabled(!$can_promote);

        echo '>';

        echo ' ' . esc_html(
            translate_user_role($label)
        );

        echo '</label>';
    }

    /**
     * =====================================================
     * RENDER SAVED CUSTOM STRUCTURE
     * =====================================================
     */

    $printed_custom_heading = false;

    foreach ($saved as $item) {

        $type = sanitize_key($item['type'] ?? '');

        /**
         * GROUPING
         */
        if ($type === 'grouping') {

            if (!$printed_custom_heading) {

                echo '<div style="
                    margin-top:14px;
                    margin-bottom:6px;
                    font-weight:bold;
                ">';

                echo esc_html__(
                    'Custom Roles',
                    'highland-software-custom-role-manager'
                );

                echo '</div>';

                $printed_custom_heading = true;
            }

            $group_name = sanitize_text_field(
                $item['groupName'] ?? ''
            );

            if ($group_name) {

                echo '<div style="
                    margin-top:10px;
                    margin-bottom:6px;
                    font-weight:bold;
                ">';

                echo esc_html($group_name);

                echo '</div>';
            }

            continue;
        }

        /**
         * SEPARATOR
         */
        if ($type === 'separator') {

            if (!$printed_custom_heading) {

                echo '<div style="
                    margin-top:14px;
                    margin-bottom:6px;
                    font-weight:bold;
                ">';

                echo esc_html__(
                    'Custom Roles',
                    'highland-software-custom-role-manager'
                );

                echo '</div>';

                $printed_custom_heading = true;
            }

            echo '<div style="margin:10px 0;">';
            echo '<hr>';
            echo '</div>';

            continue;
        }

        /**
         * ROLE
         */
        if ($type === 'role') {

            $slug = sanitize_key(
                $item['roleSlug'] ?? ''
            );

            if (!$slug) {
                continue;
            }

            /**
             * Skip core roles
             */
            if (in_array($slug, $core_roles, true)) {
                continue;
            }

            /**
             * Skip invalid roles
             */
            if (!isset($wp_roles[$slug])) {
                continue;
            }

            if (!$printed_custom_heading) {

                echo '<div style="
                    margin-top:14px;
                    margin-bottom:6px;
                    font-weight:bold;
                ">';

                echo esc_html__(
                    'Custom Roles',
                    'highland-software-custom-role-manager'
                );

                echo '</div>';

                $printed_custom_heading = true;
            }

            $rendered_roles[] = $slug;

            $label = sanitize_text_field(
                $item['roleName']
                ?? $wp_roles[$slug]['name']
            );

            $is_checked = in_array(
                $slug,
                $user_roles,
                true
            );

            echo '<label style="
                display:block;
                margin-bottom:6px;
            ">';

            echo '<input type="checkbox"
                name="hscrm_roles[]"
                value="' . esc_attr($slug) . '" ';

            checked($is_checked, true);

            disabled(!$can_promote);

            echo '>';

            echo ' ' . esc_html(
                translate_user_role($label)
            );

            echo '</label>';
        }
    }

    /**
     * =====================================================
     * AUTO-RENDER MISSING ROLES
     * =====================================================
     */

    $missing_roles = array_diff(
        array_keys($wp_roles),
        $rendered_roles
    );

    if (!empty($missing_roles)) {

        if (!$printed_custom_heading) {

            echo '<div style="
                margin-top:14px;
                margin-bottom:6px;
                font-weight:bold;
            ">';

            echo esc_html__(
                'Custom Roles',
                'highland-software-custom-role-manager'
            );

            echo '</div>';

            $printed_custom_heading = true;
        }

        foreach ($missing_roles as $role_slug) {

            /**
             * Skip core duplicates
             */
            if (in_array($role_slug, $core_roles, true)) {
                continue;
            }

            $role_data = $wp_roles[$role_slug];

            $label = $role_data['name'];

            $is_checked = in_array(
                $role_slug,
                $user_roles,
                true
            );

            echo '<label style="
                display:block;
                margin-bottom:6px;
            ">';

            echo '<input type="checkbox"
                name="hscrm_roles[]"
                value="' . esc_attr($role_slug) . '" ';

            checked($is_checked, true);

            disabled(!$can_promote);

            echo '>';

            echo ' ' . esc_html(
                translate_user_role($label)
            );

            echo '</label>';
        }
    }

    /**
     * Security nonce
     */
    wp_nonce_field(
        'hscrm_save_user_roles',
        'hscrm_roles_nonce'
    );

    echo '</td>';

    echo '</tr>';

    echo '</table>';
}

/**
 * Save user roles
 */
add_action('personal_options_update', 'hscrm_save_user_roles');
add_action('edit_user_profile_update', 'hscrm_save_user_roles');
add_action('user_register', 'hscrm_save_user_roles');

function hscrm_save_user_roles($user_id) {

    $user_id = intval($user_id);
    if ($user_id <= 0) {
        return;
    }

    $user = get_userdata($user_id);
    

    if (!$user) {
        return;
    }

    if ( ! current_user_can( 'edit_user', $user_id ) ) {
        return;
    }

    if ( ! current_user_can( 'promote_user', $user_id ) ) {
        return;
    }

    if (
        !isset($_POST['hscrm_roles_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['hscrm_roles_nonce'])),
            'hscrm_save_user_roles'
        )
    ) {
        return;
    }

    $raw_roles = [];

    if (isset($_POST['hscrm_roles']) && is_array($_POST['hscrm_roles'])) {
        $raw_roles = array_map(
            'sanitize_key',
            wp_unslash($_POST['hscrm_roles'])
        );
    }

    if (!is_array($raw_roles)) {
        return;
    }

    $roles = array_values(array_unique(array_filter($raw_roles)));

    $editable_roles = get_editable_roles();

    $roles = array_values(array_filter($roles, function ($role) use ($editable_roles) {
        return isset($editable_roles[$role]);
    }));

    $roles = array_values(
        array_filter(
            $roles,
            function ( $role ) use ( $editable_roles ) {
                if ( ! isset( $editable_roles[ $role ] ) ) {
                    return false;
                }

                if ( 'administrator' === $role && ! current_user_can( 'manage_options' ) ) {
                    return false;
                }

                $role_obj = get_role( $role );

                if (
                    $role_obj
                    && $role_obj->has_cap( HSCRM_MANAGE_CAP )
                    && ! current_user_can( HSCRM_MANAGE_CAP )
                ) {
                    return false;
                }

                return true;
            }
        )
    );

    $default_role = get_option('default_role', 'subscriber');

    $core_roles = ['administrator','editor','author','contributor','subscriber'];

    if (empty($roles)) {
        if (in_array('administrator', (array) $user->roles, true)) {
            $roles = ['administrator'];
        } else {
            $roles = [$default_role];
        }
    }

    $has_core = array_intersect($roles, $core_roles);

    if (empty($has_core)) {
        $roles[] = $default_role;
    }

    $roles = array_values(array_unique(array_filter($roles, function ($role) {
        return is_string($role) && get_role($role) !== null;
    })));

    if (empty($roles)) {
        return;
    }

    $primary_role = $roles[0];

    if (!get_role($primary_role)) {
        $primary_role = $default_role;
    }

    $final_roles = array_values(array_unique(array_filter($roles)));

    // Capture previous roles BEFORE mutation
    $previous_roles = (array) $user->roles;

    // Detect changes
    $added_roles   = array_diff($final_roles, $previous_roles);
    $removed_roles = array_diff($previous_roles, $final_roles);

    // Fire per-role actions
    foreach ($added_roles as $role) {
        do_action('hscrm_role_added_to_user', $user_id, $role, $previous_roles, $final_roles);
    }

    foreach ($removed_roles as $role) {
        do_action('hscrm_role_removed_from_user', $user_id, $role, $previous_roles, $final_roles);
    }

    // Optional: summary hook
    do_action(
        'hscrm_user_roles_updated',
        $user_id,
        $added_roles,
        $removed_roles,
        $previous_roles,
        $final_roles
    );

    if (!in_array($primary_role, $final_roles, true)) {
        array_unshift($final_roles, $primary_role);
    }

    update_user_meta($user_id, 'hscrm_custom_roles', $final_roles);

    $user->set_role($primary_role);

    foreach ($final_roles as $role) {
        if ($role !== $primary_role && get_role($role)) {
            $user->add_role($role);
        }
    }
}
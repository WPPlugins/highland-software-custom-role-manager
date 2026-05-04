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
     * Determine user roles context
     *
     * EDGE CASE:
     * - New user screen has no user object
     */
    if (is_object($user) && isset($user->ID)) {

        if (!current_user_can('edit_user', $user->ID)) {
            return;
        }

    } else {
        $default_role = get_option('default_role', 'subscriber');
        $user_roles = [$default_role];
    }

    /**
     * Load saved custom roles
     */
    $saved = get_option('hscrm_roles', []);

    if (!is_array($saved)) {
        $saved = [];
    }

    /**
     * Load user roles from custom meta
     */
    $user_roles = is_object($user) && isset($user->ID)
        ? get_user_meta($user->ID, 'hscrm_custom_roles', true)
        : [];

    if (!is_array($user_roles)) {
        $user_roles = [];
    }

    echo '<table class="hscrm-role-table" style="display:none;">';
    echo '<tr class="hscrm-role-row">';
    echo '<th scope="row"><label>' . esc_html__('Roles','highland-software-custom-role-manager') . '</label></th>';
    echo '<td>';

    /**
     * =====================================================
     * 1. DEFAULT WORDPRESS ROLES
     * =====================================================
     */
    echo '<div style="font-weight:bold; margin-bottom:6px;">' . esc_html__('WP Default Roles','highland-software-custom-role-manager') . '</div>';

    $wp_roles = get_editable_roles();

    $default_role_slugs = ['administrator','editor','author','contributor','subscriber'];

    $wp_roles = array_intersect_key(
        $wp_roles,
        array_flip($default_role_slugs)
    );

    foreach ($wp_roles as $role_slug => $role_data) {

        $is_checked = in_array($role_slug, $user_roles, true);

        echo '<label style="display:block; margin-bottom:6px;">';

        echo '<input type="checkbox"
            name="hscrm_roles[]"
            value="' . esc_attr($role_slug) . '" ';

        checked($is_checked, true);
        disabled(!$can_promote);

        echo '>';

        echo ' ' . esc_html(translate_user_role($role_data['name']));

        echo '</label>';
    }

    /**
     * =====================================================
     * 2. CUSTOM ROLES + GROUPINGS
     * =====================================================
     */
    $has_custom_roles = false;

    foreach ($saved as $item) {
        if (($item['type'] ?? '') === 'role') {
            $has_custom_roles = true;
            break;
        }
    }

    if ($has_custom_roles) {

        echo '<div style="font-weight:bold; margin-top:12px; margin-bottom:6px;">' . esc_html__('Custom Roles','highland-software-custom-role-manager') . '</div>';

        foreach ($saved as $item) {

            if (($item['type'] ?? '') === 'grouping' && !empty($item['groupName'])) {
                echo '<div style="margin-top:10px; font-weight:bold;">'
                    . esc_html($item['groupName']) .
                '</div>';
                continue;
            }

            if (($item['type'] ?? '') === 'separator') {
                echo '<div style="margin-top:10px;"><hr></div>';
                continue;
            }

            if (($item['type'] ?? '') === 'role') {
                $slug  = sanitize_key($item['roleSlug'] ?? '');
                $label = sanitize_text_field($item['roleName'] ?? '');

                if (!$slug) {
                    continue;
                }

                $is_checked = in_array($slug, $user_roles, true);

                echo '<label style="display:block; margin-bottom:6px;">';

                echo '<input type="checkbox"
                    name="hscrm_roles[]"
                    value="' . esc_attr($slug) . '" ';

                checked($is_checked, true);
                disabled(!$can_promote);

                echo '>';

                echo ' ' . esc_html($label);

                echo '</label>';
            }
        }
    }

    /**
     * Nonce for secure form submission
     */
    wp_nonce_field('hscrm_save_user_roles', 'hscrm_roles_nonce');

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

    if (!current_user_can('promote_users')) {
        return;
    }

    if (!current_user_can('edit_user', $user_id)) {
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
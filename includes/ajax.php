<?php

/**
 * File: ajax.php
 *
 * Purpose:
 * Handles all AJAX requests for the plugin, including:
 * - Rendering builder rows
 * - Loading saved roles
 * - Saving roles
 * - Validating Role Slugs
 * - Returning capability HTML
 *
 * Responsibilities:
 * - Secure AJAX endpoints using nonces and capability checks
 * - Sanitize all incoming data
 * - Return structured JSON responses
 *
 * Notes:
 * - All endpoints are restricted to authenticated users (wp_ajax_*)
 * - No public (nopriv) endpoints are exposed
 */

if (!defined('ABSPATH')) {
    exit;
}

/* =========================
   HELPER: RATE LIMIT
========================= */
function hscrm_rate_limit($action) {
    $key = 'hscrm_rate_' . get_current_user_id() . '_' . $action;

    $last = (int) get_transient($key);

    if ($last && (time() - $last) < 1) {
        wp_send_json_error(['message' => 'Too many requests'], 429);
        wp_die();
    }

    set_transient($key, time(), 2);
}

/**
 * Returns HTML for a new builder row
 *
 * SECURITY:
 * - Nonce verified
 * - Index sanitized
 *
 * EDGE CASE:
 * - Ensures idx always resolves to integer
 */
add_action('wp_ajax_hscrm_add_row', function(){

    check_ajax_referer('hscrm_ajax_nonce', 'nonce');

    if (!hscrm_user_can_manage_roles()) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
        wp_die();
    }

    // hscrm_rate_limit('add_row');

    $idx = isset($_POST['idx']) ? intval($_POST['idx']) : 0;

    if ($idx < 0) {
        wp_send_json_error(['message' => 'Invalid index'], 400);
        wp_die();
    }

    ob_start(); ?>

<div class="hscrm-card draggable-item p-3 mb-3"
	 id="row_<?php echo esc_attr($idx); ?>"
	 tabindex="0"
	 role="group"
	 aria-describedby="hscrm-drag-instructions">

	<!-- Header -->
	<div class="d-flex align-items-center hscrm-flex mb-2 hscrm-header-row">

		<span class="hscrm-drag-handle me-2"
			  tabindex="0"
			  role="button"
			  aria-describedby="hscrm-drag-instructions">
			☰
		</span>

		<strong><?php esc_html_e('Role Item','highland-software-custom-role-manager'); ?></strong>

		<div class="hscrm-remove-wrap ms-auto">
			<button class="button button-secondary remove-row">
				<?php esc_html_e('Remove','highland-software-custom-role-manager'); ?>
			</button>
		</div>

	</div>

	<!-- Inputs -->
	<div class="hscrm-row hscrm-row-header">

		<div class="hscrm-col hscrm-col-type">
			<select class="option-type hscrm-select">
				<option value=""><?php esc_html_e('Select','highland-software-custom-role-manager'); ?></option>
				<option value="role"><?php esc_html_e('Role','highland-software-custom-role-manager'); ?></option>
				<option value="grouping"><?php esc_html_e('Grouping','highland-software-custom-role-manager'); ?></option>
				<option value="separator"><?php esc_html_e('Separator','highland-software-custom-role-manager'); ?></option>
			</select>
		</div>

		<div class="hscrm-col role-name-col">
            <input class="hscrm-input role-name d-none"
                maxlength="35"
                placeholder="<?php esc_attr_e('Role Name','highland-software-custom-role-manager'); ?>">
        </div>

        <div class="hscrm-col group-name-col">
            <input class="hscrm-input group-name d-none"
                placeholder="<?php esc_attr_e('Group Name','highland-software-custom-role-manager'); ?>">
        </div>

        <div class="hscrm-col role-slug-col">
            <input class="hscrm-input role-slug d-none"
                pattern="[a-z0-9_]+"
                placeholder="<?php esc_attr_e('Role Slug','highland-software-custom-role-manager'); ?>"
                title="<?php esc_attr_e('Lowercase letters, numbers, underscores only','highland-software-custom-role-manager'); ?>">
                <input type="hidden" class="role-id" value="">
        </div>

        <!-- NEW -->
        <div class="hscrm-role-user-count d-none">
            <?php esc_html_e(
                'Users in role: 0',
                'highland-software-custom-role-manager'
            ); ?>
        </div>

	</div>
    

	<!-- Capability Presets -->
	<div class="hscrm-cap-presets mb-2 d-none">

        <div class="hscrm-cap-presets-left">
            <?php foreach(['administrator','editor','author','contributor','subscriber'] as $r): ?>
                <button class="button button-secondary hscrm-cap-btn"
                        data-role="<?php echo esc_attr($r); ?>"
                        data-idx="<?php echo esc_attr($idx); ?>">
                    
                    <?php
                        $count = hscrm_get_role_user_count($r);

                        echo esc_html(
                        ucfirst($r)
                        . ' ('
                        . $count
                        . ')'
                        );
                    ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="hscrm-cap-controls">

            <div class="hscrm-cap-search-wrap">
                <input 
                    type="text"
                    id="hscrm-cap-search-<?php echo esc_attr($idx); ?>"
                    class="hscrm-cap-search"
                    placeholder="<?php esc_html_e('Search capabilities...','highland-software-custom-role-manager'); ?>"
                    aria-label="Search capabilities">
            </div>

            <button class="button hscrm-toggle-caps"
                    data-idx="<?php echo esc_attr($idx); ?>">
                <?php esc_html_e('Show Capabilities','highland-software-custom-role-manager'); ?>
            </button>

        </div>

    </div>

	<!-- Capabilities Grid -->
	<?php
	    echo '<div id="caps_'.esc_attr($idx).'" class="hscrm-cap-grid" style="display:none;">';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo hscrm_get_capabilities_html();
        echo '</div>';
    ?>
</div>

<?php
	wp_send_json_success(['idx'=>$idx,'html'=>ob_get_clean()]);
	wp_die();
});


/* =========================
   LOAD ROLES
========================= */
add_action('wp_ajax_hscrm_load_roles', function () {

    check_ajax_referer('hscrm_ajax_nonce', 'nonce');

    if (!hscrm_user_can_manage_roles()) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
        wp_die();
    }

    // Core roles to exclude
    $core_roles = ['administrator','editor','author','contributor','subscriber'];

    // 1. Get real WP roles
    $wp_roles = wp_roles();
    $all_roles = is_object($wp_roles) ? $wp_roles->roles : [];

    // 2. Filter out core roles
    $all_roles = array_filter($all_roles, function ($role, $key) use ($core_roles) {
        return !in_array($key, $core_roles, true);
    }, ARRAY_FILTER_USE_BOTH);

    // 3. Get saved config (layout structure)
    $config = get_option('hscrm_roles', []);

    if (!is_array($config)) {
        $config = [];
    }

    /*
    |--------------------------------------------------------------------------
    | Backwards compatibility
    |--------------------------------------------------------------------------
    |
    | Versions prior to x.x.x did not store a UUID with each custom role.
    | Assign one now and immediately persist the updated configuration.
    |
    */

    $config_updated = false;

    foreach ($config as &$item) {

        if (
            isset($item['type']) &&
            $item['type'] === 'role' &&
            empty($item['id'])
        ) {

            $item['id'] = wp_generate_uuid4();
            $config_updated = true;
        }
    }

    unset($item);

    if ($config_updated) {
        update_option('hscrm_roles', $config);
    }

    // 4. Loop config (preserve structure)
    foreach ($config as $item) {

        // ROLE ITEM
        if (($item['type'] ?? '') === 'role') {

            $role_key = $item['roleSlug'] ?? '';

            if (isset($all_roles[$role_key])) {

                $caps = array_keys(array_filter($all_roles[$role_key]['capabilities'] ?? []));
                $caps = array_values(array_filter($caps, function($cap) {
                    return $cap !== 'hscrm_managed';
                }));

                $output[] = [
                    'type' => 'role',
                    'key'  => $role_key,
                    'name' => $all_roles[$role_key]['name'],
                    'capabilities' => $caps,
                    'settings' => $item
                ];

                $used_roles[] = $role_key;
            }

        } else {
            // ✅ KEEP grouping / separator EXACTLY as saved
            $output[] = $item;
        }
    }

    // 5. Append roles not in config
    foreach ($all_roles as $role_key => $role) {

        if (in_array($role_key, $used_roles, true)) {
            continue;
        }

        $caps = array_keys(array_filter($role['capabilities'] ?? []));
        $caps = array_values(array_filter($caps, function($cap) {
            return $cap !== 'hscrm_managed';
        }));

        $output[] = [
            'type' => 'role',
            'key'  => $role_key,
            'name' => $role['name'],
            'capabilities' => $caps,
            'settings' => [
                'id'      => wp_generate_uuid4(),
                'order'   => 999,
                'hidden'  => false,
                'roleSlug'=> $role_key,
                'roleName'=> $role['name']
            ]
        ];
    }

    // 6. OPTIONAL: Only sort roles if you want — BUT
    // ⚠️ DO NOT uasort full structure (it breaks groupings)

    wp_send_json_success($output);
    wp_die();
});


/* =========================
   SAVE ROLES
========================= */
add_action('wp_ajax_hscrm_save_roles', function () {

    check_ajax_referer('hscrm_ajax_nonce', 'nonce');

    if (!hscrm_user_can_manage_roles()) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
        wp_die();
    }

    // hscrm_rate_limit('save_roles');

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $raw_rows = isset($_POST['rows']) ? wp_unslash($_POST['rows']) : [];

    if (is_string($raw_rows)) {
        $decoded = json_decode($raw_rows, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            $raw_rows = $decoded;
        }
    }

    // Ensure array (allow empty)
    if (!is_array($raw_rows)) {
        wp_send_json_error(['message' => 'Invalid data format'], 400);
        wp_die();
    }

    // Deep sanitize
    array_walk_recursive($raw_rows, function (&$value) {

        if (is_string($value)) {
            $value = sanitize_text_field($value);
        }

    });

    $core_roles = [
        'administrator',
        'editor',
        'author',
        'contributor',
        'subscriber'
    ];

    /*
    |--------------------------------------------------------------------------
    | Existing Roles
    |--------------------------------------------------------------------------
    |
    | Build:
    |  - a whitelist of valid IDs
    |  - a lookup table for slug validation
    |
    */

    $current_rows   = get_option('hscrm_roles', []);
    $valid_role_ids = [];
    $current_lookup = [];

    foreach ($current_rows as $current_row) {

        if (
            isset($current_row['type']) &&
            $current_row['type'] === 'role' &&
            !empty($current_row['id'])
        ) {

            $valid_role_ids[$current_row['id']] = true;
            $current_lookup[$current_row['id']] = $current_row;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Rows
    |--------------------------------------------------------------------------
    */

    $rows = [];

    if (!empty($raw_rows)) {

        $rows = array_values(array_filter(array_map(function ($row) use ($core_roles, $valid_role_ids) {

            if (!is_array($row)) {
                return null;
            }

            $type = sanitize_text_field($row['type'] ?? '');

            /*
            |--------------------------------------------------------------------------
            | ROLE
            |--------------------------------------------------------------------------
            */

            if ($type === 'role') {

                $slug = sanitize_key($row['roleSlug'] ?? '');

                if (
                    !$slug ||
                    in_array($slug, $core_roles, true)
                ) {
                    return null;
                }

                /*
                |--------------------------------------------------------------------------
                | Role ID
                |--------------------------------------------------------------------------
                |
                | Existing roles keep their ID.
                | New roles receive a new UUID.
                | Unknown IDs are ignored.
                |
                */

                $id = '';

                if (!empty($row['id'])) {

                    $submitted_id = sanitize_text_field($row['id']);

                    if (isset($valid_role_ids[$submitted_id])) {
                        $id = $submitted_id;
                    }

                }

                if (empty($id)) {
                    $id = wp_generate_uuid4();
                }

                return [

                    'id' => $id,

                    'type' => 'role',

                    'roleName' => sanitize_text_field($row['roleName'] ?? ''),

                    'roleSlug' => $slug,

                    'capabilities' => isset($row['capabilities']) && is_array($row['capabilities'])
                        ? array_map('sanitize_key', $row['capabilities'])
                        : []

                ];
            }

            /*
            |--------------------------------------------------------------------------
            | GROUPING
            |--------------------------------------------------------------------------
            */

            if ($type === 'grouping') {

                $group = sanitize_text_field($row['groupName'] ?? '');

                return $group
                    ? [
                        'type'      => 'grouping',
                        'groupName' => $group
                    ]
                    : null;
            }

            /*
            |--------------------------------------------------------------------------
            | SEPARATOR
            |--------------------------------------------------------------------------
            */

            if ($type === 'separator') {
                return [
                    'type' => 'separator'
                ];
            }

            return null;

        }, $raw_rows)));

    }

    if (!is_array($rows)) {
        $rows = [];
    }

    /*
    |--------------------------------------------------------------------------
    | Prevent changing the slug of a role with assigned users
    |--------------------------------------------------------------------------
    */

    foreach ($rows as $row) {

        if ($row['type'] !== 'role') {
            continue;
        }

        /*
         * New role.
         */

        if (!isset($current_lookup[$row['id']])) {
            continue;
        }

        $existing = $current_lookup[$row['id']];

        if (
            $existing['roleSlug'] !== $row['roleSlug'] &&
            hscrm_role_has_assigned_users($existing['roleSlug'])
        ) {

            wp_send_json_error([
                'message' => sprintf(
                    /* translators: %s: Role name. */
                    __('The role "%s" has assigned users. Its slug cannot be changed.', 'highland-software-custom-role-manager'),
                    $existing['roleName']
                )
            ], 400);

            wp_die();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Prevent duplicate role slugs
    |--------------------------------------------------------------------------
    */

    $seen = [];

    foreach ($rows as $row) {

        if ($row['type'] !== 'role') {
            continue;
        }

        if (isset($seen[$row['roleSlug']])) {

            wp_send_json_error([
                'message' => __(
                    'Duplicate role slug.',
                    'highland-software-custom-role-manager'
                )
            ], 400);

            wp_die();
        }

        $seen[$row['roleSlug']] = true;
    }

    /*
    |--------------------------------------------------------------------------
    | Save
    |--------------------------------------------------------------------------
    */

    update_option('hscrm_roles', $rows);

    // Always sync (even empty → removes all custom roles)
    hscrm_sync_roles($rows);

    wp_send_json_success([
        'message' => __('Roles saved successfully.', 'highland-software-custom-role-manager')
    ]);

    wp_die();
});


/* =========================
   CHECK ROLE SLUG
========================= */
add_action('wp_ajax_hscrm_check_role_slug', function(){

    check_ajax_referer('hscrm_ajax_nonce','nonce');

    if (!hscrm_user_can_manage_roles()) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
        wp_die();
    }

    $slug = isset($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '';

    $default_roles = ['administrator','editor','author','contributor','subscriber'];

    wp_send_json_success([
        'is_default' => in_array($slug, $default_roles, true),
        'exists'     => $slug ? (get_role($slug) !== null) : false,
    ]);

    wp_die();
});


/* =========================
   GET CAPABILITIES HTML
========================= */
add_action('wp_ajax_hscrm_get_capabilities', function(){

    check_ajax_referer('hscrm_ajax_nonce','nonce');

    if (!hscrm_user_can_manage_roles()) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
        wp_die();
    }

    // hscrm_rate_limit('get_caps');

    wp_send_json_success([
        'html' => hscrm_get_capabilities_html()
    ]);

    wp_die();
});

add_action('wp_ajax_hscrm_get_role_count', function () {

    check_ajax_referer(
        'hscrm_ajax_nonce',
        'nonce'
    );

    if ( ! hscrm_user_can_manage_roles() ) {

        wp_send_json_error(
            [ 'message' => 'Unauthorized' ],
            403
        );

        wp_die();
    }

    $role = isset($_POST['role'])
        ? sanitize_key(
            wp_unslash($_POST['role'])
        )
        : '';

    $count = 0;

    if ( $role ) {
        $count = hscrm_get_role_user_count(
            $role
        );
    }

    wp_send_json_success([
        'count' => $count
    ]);

    wp_die();
});
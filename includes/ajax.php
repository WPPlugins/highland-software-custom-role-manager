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

    // Initialize response collections before processing an empty configuration.
    $output = [];
    $used_roles = [];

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

        // Persist auto-discovered roles so their IDs are available during the
        // first save on a new site. Without this, the UI displays a temporary
        // ID while the save handler sees an empty configuration and treats
        // every discovered role as an unowned/new role.
        $role_id = wp_generate_uuid4();
        $imported_role = [
            'id'           => $role_id,
            'type'         => 'role',
            'roleName'     => sanitize_text_field($role['name']),
            'roleSlug'     => sanitize_key($role_key),
            'capabilities' => $caps,
        ];

        $config[] = $imported_role;
        $config_updated = true;

        $output[] = [
            'type' => 'role',
            'key'  => $role_key,
            'name' => $role['name'],
            'capabilities' => $caps,
            'settings' => [
                'id'      => $role_id,
                'order'   => 999,
                'hidden'  => false,
                'roleSlug'=> $role_key,
                'roleName'=> $role['name']
            ]
        ];
    }

    if ($config_updated) {
        update_option('hscrm_roles', $config);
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

    if (!is_array($current_rows)) {
        $current_rows = [];
    }

    $confirm_destructive = !empty($_POST['confirm_destructive']);
    $preserve_roles_on_uninstall = isset($_POST['preserve_roles_on_uninstall'])
        ? !empty($_POST['preserve_roles_on_uninstall'])
        : (bool) get_option('hscrm_preserve_roles_on_uninstall', true);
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
    $validation_errors = [];

    foreach (array_values($raw_rows) as $index => $row) {

        if (!is_array($row)) {
            $validation_errors[] = [
                'index' => $index,
                'message' => __('Invalid role row.', 'highland-software-custom-role-manager'),
            ];
            continue;
        }

        $type = sanitize_key($row['type'] ?? '');

        if ($type === 'role') {
            $name = trim(sanitize_text_field($row['roleName'] ?? ''));
            $slug_input = trim((string) ($row['roleSlug'] ?? ''));
            $slug = sanitize_key($slug_input);

            if ($name === '') {
                $validation_errors[] = [
                    'index' => $index,
                    'field' => 'roleName',
                    'message' => __('Role name is required.', 'highland-software-custom-role-manager'),
                ];
            } elseif (strlen($name) > 100) {
                $validation_errors[] = [
                    'index' => $index,
                    'field' => 'roleName',
                    'message' => __('Role name must be 100 characters or fewer.', 'highland-software-custom-role-manager'),
                ];
            }

            if ($slug === '' || !preg_match('/^[a-z0-9_]+$/', $slug_input) || strlen($slug) > 60) {
                $validation_errors[] = [
                    'index' => $index,
                    'field' => 'roleSlug',
                    'message' => __('Role slug must contain only lowercase letters, numbers, and underscores.', 'highland-software-custom-role-manager'),
                ];
            }

            if (in_array($slug, $core_roles, true)) {
                $validation_errors[] = [
                    'index' => $index,
                    'field' => 'roleSlug',
                    'message' => __('Default roles cannot be modified.', 'highland-software-custom-role-manager'),
                ];
            }

            $id = '';

            if (!empty($row['id'])) {
                $submitted_id = sanitize_text_field($row['id']);

                if (isset($valid_role_ids[$submitted_id])) {
                    $id = $submitted_id;
                }
            }

            if ($id === '') {
                $id = wp_generate_uuid4();
            }

            $existing_config = $current_lookup[$id] ?? null;
            $existing_role = get_role($slug);

            if (
                $existing_role &&
                (!$existing_config || ($existing_config['roleSlug'] ?? '') !== $slug) &&
                !$existing_role->has_cap('hscrm_managed')
            ) {
                $validation_errors[] = [
                    'index' => $index,
                    'field' => 'roleSlug',
                    'message' => __('That role slug is already owned by another role or plugin.', 'highland-software-custom-role-manager'),
                ];
            }

            $rows[] = [
                'id' => $id,
                'type' => 'role',
                'roleName' => $name,
                'roleSlug' => $slug,
                'capabilities' => isset($row['capabilities']) && is_array($row['capabilities'])
                    ? hscrm_sanitize_role_capabilities($row['capabilities'])
                    : [],
            ];
            continue;
        }

        if ($type === 'grouping') {
            $group = trim(sanitize_text_field($row['groupName'] ?? ''));

            if ($group === '') {
                $validation_errors[] = [
                    'index' => $index,
                    'field' => 'groupName',
                    'message' => __('Group name is required.', 'highland-software-custom-role-manager'),
                ];
            } else {
                $rows[] = [
                    'type' => 'grouping',
                    'groupName' => $group,
                ];
            }
            continue;
        }

        if ($type === 'separator') {
            $rows[] = ['type' => 'separator'];
            continue;
        }

        $validation_errors[] = [
            'index' => $index,
            'message' => __('Unknown role row type.', 'highland-software-custom-role-manager'),
        ];
    }

    if (!empty($validation_errors)) {
        wp_send_json_error([
            'message' => __('Please correct the highlighted role settings.', 'highland-software-custom-role-manager'),
            'errors' => $validation_errors,
        ], 400);
        wp_die();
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
    $seen_names = [];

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

        $name_key = strtolower($row['roleName']);

        if (isset($seen_names[$name_key])) {
            wp_send_json_error([
                'message' => __('Duplicate role name.', 'highland-software-custom-role-manager'),
            ], 400);
            wp_die();
        }

        $seen_names[$name_key] = true;
    }

    /*
    |--------------------------------------------------------------------------
    | Destructive change confirmation and snapshot
    |--------------------------------------------------------------------------
    */

    $new_role_slugs = [];

    foreach ($rows as $row) {
        if (($row['type'] ?? '') === 'role') {
            $new_role_slugs[] = $row['roleSlug'];
        }
    }

    $previous_role_slugs = [];

    foreach ($current_rows as $row) {
        if (($row['type'] ?? '') === 'role' && !empty($row['roleSlug'])) {
            $previous_role_slugs[] = sanitize_key($row['roleSlug']);
        }
    }

    // Include any plugin-managed roles missing from the saved layout so they
    // cannot be removed without the same confirmation and snapshot protection.
    foreach ((array) wp_roles()->roles as $slug => $role_data) {
        if (!empty($role_data['capabilities']['hscrm_managed'])) {
            $previous_role_slugs[] = sanitize_key($slug);
        }
    }

    $removed_role_slugs = array_values(array_diff(
        array_unique($previous_role_slugs),
        array_unique($new_role_slugs)
    ));

    $removed_roles = [];

    foreach ($removed_role_slugs as $slug) {
        $removed_roles[] = [
            'slug' => $slug,
            'name' => wp_roles()->roles[$slug]['name'] ?? $slug,
            'user_count' => hscrm_get_role_user_count($slug),
        ];
    }

    if (!empty($removed_roles) && !$confirm_destructive) {
        wp_send_json_error([
            'message' => __('This save will remove one or more roles. Confirmation is required.', 'highland-software-custom-role-manager'),
            'requires_confirmation' => true,
            'removed_roles' => $removed_roles,
        ], 409);
        wp_die();
    }

    $snapshot_id = '';

    if (!empty($removed_role_slugs)) {
        $snapshot_id = hscrm_create_role_snapshot(
            $current_rows,
            get_option('hscrm_preserve_roles_on_uninstall', true),
            $removed_role_slugs
        );

        if (!$snapshot_id) {
            wp_send_json_error([
                'message' => __('Unable to create a recovery snapshot. Nothing was changed.', 'highland-software-custom-role-manager'),
            ], 500);
            wp_die();
        }
    }

    $roles_changed = $current_rows !== $rows;

    if ($roles_changed && !update_option('hscrm_roles', $rows)) {
        wp_send_json_error([
            'message' => __('Unable to persist the role configuration.', 'highland-software-custom-role-manager'),
        ], 500);
        wp_die();
    }

    $preserve_changed = (bool) get_option('hscrm_preserve_roles_on_uninstall', true)
        !== $preserve_roles_on_uninstall;

    if ($preserve_changed && !update_option('hscrm_preserve_roles_on_uninstall', $preserve_roles_on_uninstall)) {
        if ($roles_changed) {
            update_option('hscrm_roles', $current_rows);
        }

        wp_send_json_error([
            'message' => __('Unable to persist the uninstall preference.', 'highland-software-custom-role-manager'),
        ], 500);
        wp_die();
    }

    $sync = hscrm_sync_roles($rows);

    if (!empty($sync['errors'])) {
        if ($snapshot_id) {
            hscrm_restore_last_role_snapshot();
        } else {
            update_option('hscrm_roles', $current_rows);
            hscrm_sync_roles($current_rows);
        }

        wp_send_json_error([
            'message' => __('The role configuration could not be synchronized. Previous settings were restored.', 'highland-software-custom-role-manager'),
            'errors' => $sync['errors'],
        ], 500);
        wp_die();
    }

    wp_send_json_success([
        'message' => __('Roles saved successfully.', 'highland-software-custom-role-manager'),
        'created' => $sync['created'],
        'updated' => $sync['updated'],
        'removed' => $sync['removed'],
        'removed_roles' => $removed_roles,
        'snapshot_id' => $snapshot_id,
        'preserve_roles_on_uninstall' => $preserve_roles_on_uninstall,
    ]);

    wp_die();
});

/* =========================
   RESTORE LAST SNAPSHOT
========================= */
add_action('wp_ajax_hscrm_restore_last_snapshot', function () {

    check_ajax_referer('hscrm_ajax_nonce', 'nonce');

    if (!hscrm_user_can_manage_roles()) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
        wp_die();
    }

    $result = hscrm_restore_last_role_snapshot();

    if (is_wp_error($result)) {
        wp_send_json_error([
            'message' => $result->get_error_message(),
        ], 404);
        wp_die();
    }

    wp_send_json_success([
        'message' => __('The previous role configuration was restored.', 'highland-software-custom-role-manager'),
        'sync' => $result['sync'] ?? [],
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

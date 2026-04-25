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
   ADD ROW (FULL UI RESTORED)
========================= */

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

	check_ajax_referer('hscrm_ajax_nonce','nonce');

	$idx = intval($_POST['idx'] ?? 0);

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
            <p class="hscrm-slug-risk-warning d-none" style="margin-top:4px; color:#b32d2e;">
                ⚠ <?php esc_html_e('Changing this slug after users are assigned will break their role assignment.','highland-software-custom-role-manager'); ?>
            </p>
        </div>

	</div>

	<!-- Capability Presets -->
	<div class="hscrm-cap-presets mb-2 d-none">

        <div class="hscrm-cap-presets-left">
            <?php foreach(['administrator','editor','author','contributor','subscriber'] as $r): ?>
                <button class="button button-secondary hscrm-cap-btn"
                        data-role="<?php echo esc_attr($r); ?>"
                        data-idx="<?php echo esc_attr($idx); ?>">
                    <?php echo esc_html(ucfirst($r)); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <button class="button hscrm-toggle-caps" data-idx="<?php echo esc_attr($idx); ?>">
            <?php esc_html_e('Show Capabilities','highland-software-custom-role-manager'); ?>
        </button>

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
	wp_send_json_success(['idx'=>$idx,'message'=>ob_get_clean()]);
});


/* =========================
   LOAD ROLES
========================= */

/**
 * Returns saved role builder data
 *
 * SECURITY:
 * - Nonce verified
 * - Capability restricted
 */
add_action('wp_ajax_hscrm_load_roles', 'hscrm_load_roles');

function hscrm_load_roles() {

    check_ajax_referer('hscrm_ajax_nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error([
			'message' => __('Permission denied', 'highland-software-custom-role-manager')
		]);
    }

    $data = get_option('hscrm_roles', []);

    if (!is_array($data)) {
        $data = [];
    }

    wp_send_json_success($data);
}


/* =========================
   SAVE ROLES
========================= */

/**
 * Saves builder configuration and syncs roles
 *
 * SECURITY:
 * - Nonce verified
 * - Capability restricted
 * - JSON sanitized via wp_unslash + json_decode
 *
 * EDGE CASES:
 * - Empty payload
 * - Invalid JSON
 */
add_action('wp_ajax_hscrm_save_roles', 'hscrm_save_roles');

function hscrm_save_roles() {
         
    /**
     * Security: nonce + capability check
     */
    check_ajax_referer('hscrm_ajax_nonce', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error([
            'message' => __('Unauthorized', 'highland-software-custom-role-manager')
        ]);
    }
    
    $core_roles = ['administrator','editor','author','contributor','subscriber'];
    
    /**
     * Get submitted rows safely
     */
    $raw_rows = [];

    if (isset($_POST['rows'])) {

        $raw_rows = wp_unslash($_POST['rows']);

        // Handle JSON string case
        if (is_string($raw_rows)) {
            $decoded = json_decode($raw_rows, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $raw_rows = $decoded;
            }
        }

        // Final validation
        if (!is_array($raw_rows)) {
            wp_send_json_error([
                'message' => __('Invalid data format', 'highland-software-custom-role-manager')
            ]);
        }

        // Safe recursive sanitize
        array_walk_recursive($raw_rows, function (&$value) {
            if (is_string($value)) {
                $value = wp_kses_post($value);
            }
        });
    }



    /**
     * Sanitize rows safely
     */
    $rows = array_map(function ($row) use ($core_roles) {

        // Ensure row is array
        if (!is_array($row)) {
            return null;
        }

        // Extract and sanitize type early
        $type = sanitize_text_field($row['type'] ?? '');

        // Safely handle capabilities
        $caps = [];
        if (isset($row['capabilities']) && is_array($row['capabilities'])) {
            $caps = array_map('sanitize_key', $row['capabilities']);
        }

        // =====================
        // ROLE
        // =====================
        if ($type === 'role') {

            $slug = sanitize_key($row['roleSlug'] ?? '');

            // Skip invalid slug
            if (!$slug) {
                return null;
            }

            // BLOCK core roles
            if (in_array($slug, $core_roles, true)) {
                return null;
            }

            return [
                'type' => 'role',
                'roleName' => sanitize_text_field($row['roleName'] ?? ''),
                'roleSlug' => $slug,
                'capabilities' => $caps
            ];
        }

        // =====================
        // GROUPING
        // =====================
        if ($type === 'grouping') {

            $group = sanitize_text_field($row['groupName'] ?? '');

            if (!$group) {
                return null;
            }

            return [
                'type' => 'grouping',
                'groupName' => $group
            ];
        }

        // =====================
        // SEPARATOR
        // =====================
        if ($type === 'separator') {
            return ['type' => 'separator'];
        }

        return null;

    }, $raw_rows);
    $rows = array_values(array_filter($rows));
    /**
     * Validation setup
     */
    $errors = [];
    $seen_slugs = [];
    $seen_names = [];

    $default_roles = ['administrator','editor','author','contributor','subscriber'];

    /**
     * Validate each row
     */
    foreach ($rows as $index => $row) {

        $type = $row['type'] ?? '';

        // Only validate role rows
        if ($type !== 'role') {
            continue;
        }

        $name = sanitize_text_field($row['roleName'] ?? '');
        $slug = sanitize_key($row['roleSlug'] ?? '');

        /**
         * 1. Empty Role Name
         */
        if ($name === '') {
            $errors[] = [
                'index' => $index,
                'field' => 'roleName',
                'message' => __('Role name is required', 'highland-software-custom-role-manager')
            ];
        }

        /**
         * 2. Invalid slug
         * Must be lowercase letters, numbers, underscores
         */
        if ($slug === '' || !preg_match('/^[a-z0-9_]+$/', $slug)) {
            $errors[] = [
                'index' => $index,
                'field' => 'roleSlug',
                'message' => __('Invalid role slug', 'highland-software-custom-role-manager') /* translators: Error shown when role slug format is invalid */
            ];
        }

        /**
         * 3. Duplicate slug (within builder)
         */
        if ($slug !== '') {
            if (isset($seen_slugs[$slug])) {
                $errors[] = [
                    'index' => $index,
                    'field' => 'roleSlug',
                    'message' => __('Duplicate role slug', 'highland-software-custom-role-manager')
                ];
            }
            $seen_slugs[$slug] = true;
        }

        /**
         * 4. Duplicate Role Name (case-insensitive)
         */
        if ($name !== '') {
            $name_key = strtolower($name);

            if (isset($seen_names[$name_key])) {
                $errors[] = [
                    'index' => $index,
                    'field' => 'roleName',
                    'message' => __('Duplicate role name', 'highland-software-custom-role-manager')
                ];
            }
            $seen_names[$name_key] = true;
        }

        /**
         * 5. Prevent modifying default roles
         */
        if ($slug !== '' && in_array($slug, $default_roles, true)) {
            $errors[] = [
                'index' => $index,
                'field' => 'roleSlug',
                'message' => __('Default role cannot be modified', 'highland-software-custom-role-manager')
            ];
        }
    }

    /**
     * If validation fails, return errors
     */
    if (!empty($errors)) {
        wp_send_json_error([
            'errors' => $errors
        ]);
    }

    /**
     * Save data
     */
    update_option('hscrm_roles', $rows);

    /**
     * Sync roles with WordPress
     */
    hscrm_sync_roles($rows);

    /**
     * Success response
     */
    wp_send_json_success([
        'message' => __('Roles saved successfully', 'highland-software-custom-role-manager')
    ]);
}


/* =========================
   CHECK Role Slug
========================= */

/**
 * Validates Role Slug against existing roles
 */
add_action('wp_ajax_hscrm_check_role_slug', function(){

	check_ajax_referer('hscrm_ajax_nonce','nonce');

	$default_roles = ['administrator','editor','author','contributor','subscriber'];

    $slug = sanitize_key($_POST['slug'] ?? '');

    if ($slug === '') {
        wp_send_json_success([
            'is_default' => false,
            'exists'     => false,
        ]);
    }

    $is_default = in_array($slug, $default_roles, true);
    $exists     = get_role($slug) !== null;

    wp_send_json_success([
        'is_default' => $is_default,
        'exists'     => $exists,
    ]);
});


/* =========================
   GET CAPABILITIES HTML
========================= */

/**
 * Returns capability UI HTML
 */
add_action('wp_ajax_hscrm_get_capabilities', function(){

	check_ajax_referer('hscrm_ajax_nonce','nonce');

	if (!current_user_can('manage_options')) {
		wp_send_json_error(['message'=>__('Unauthorized', 'highland-software-custom-role-manager')]);
	}

	wp_send_json_success([
		'html' => hscrm_get_capabilities_html()
	]);
});
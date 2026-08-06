<?php

/**
 * File: capabilities.php
 *
 * Purpose:
 * Generates HTML for the capability selection grid used in the role builder UI.
 *
 * Responsibilities:
 * - Collect all available WordPress capabilities
 * - Render them as checkbox inputs
 * - Highlight high-risk and locked capabilities
 *
 * Notes:
 * - Output is returned as HTML string (used in AJAX + inline scripts)
 * - All output must be properly escaped to prevent XSS
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Returns HTML for capability grid.
 *
 * All output is escaped internally.
 *
 * @return string Safe HTML
 */
function hscrm_get_capabilities_html(){

	global $wp_roles;

	/**
	 * Collect all unique capabilities across all roles
	 *
	 * EDGE CASE:
	 * - Some roles may not have capabilities defined
	 */
	$all_caps = [];

	if (!empty($wp_roles->roles)) {
		foreach ($wp_roles->roles as $role) {

			if (!empty($role['capabilities']) && is_array($role['capabilities'])) {

				foreach ($role['capabilities'] as $cap => $val) {

					$cap = sanitize_key($cap);

					// ❌ Skip internal/system capabilities
					if ($cap === 'hscrm_managed') {
						continue;
					}

					$all_caps[$cap] = true;
				}
			}
		}
	}

	/**
	 * Sort capabilities alphabetically for consistent UI
	 */
	ksort($all_caps);

	/**
	 * High-risk capabilities
	 *
	 * These are flagged in UI with warning indicator
	 */
	$high_risk = [
		'activate_plugins','delete_plugins','edit_plugins','install_plugins',
		'update_plugins','delete_themes','edit_themes','install_themes',
		'update_themes','switch_themes','edit_users','delete_users',
		'create_users','promote_users','edit_files','manage_options'
	];

	$restricted_caps = function_exists( 'hscrm_get_restricted_capabilities' )
		? hscrm_get_restricted_capabilities()
		: [ 'manage_options', 'hscrm_managed' ];

	$high_risk = array_values(
		array_unique(
			array_merge( $high_risk, $restricted_caps )
		)
	);

	ob_start();

	echo '<div class="hscrm-cap-grid">';

	foreach ($all_caps as $cap => $v){

		$is_risk   = in_array($cap, $high_risk, true);
		$is_locked = in_array( $cap, $restricted_caps, true );

		/**
		 * Build CSS classes
		 */
		$classes = 'hscrm-cap-item';

		if ($is_risk) {
			$classes .= ' hscrm-cap-risk';
		}

		if ($is_locked) {
			$classes .= ' hscrm-cap-locked';
		}

		echo '<div class="' . esc_attr($classes) . '">';

			echo '<label>';

				/**
				 * Toggle control
				 *
				 * SECURITY:
				 * - Capability value escaped
				 */
				echo '<span class="hscrm-toggle">';

					echo '<input type="checkbox"
						value="' . esc_attr($cap) . '"
						name="caps[' . esc_attr($cap) . ']" '
						. disabled($is_locked, true, false) .
					'>';

					echo '<span class="hscrm-toggle-slider"></span>';

				echo '</span>';

				/**
				 * Capability label
				 */
				echo '<span class="hscrm-cap-label">';

					echo esc_html($cap);

					/**
					 * High-risk warning tooltip
					 */
					if ($is_risk) {

						echo '<span class="hscrm-tooltip-trigger" tabindex="0">⚠';

						echo '<span class="hscrm-tooltip" role="tooltip">'
							. esc_html__('This capability grants elevated permissions and should be used with caution.', 'highland-software-custom-role-manager')
						. '</span>';

						echo '</span>';
					}

					/**
					 * Locked capability tooltip
					 */
					if ($is_locked) {

						echo '<span class="hscrm-tooltip-trigger hscrm-lock-tooltip" tabindex="0">🔒';

						echo '<span class="hscrm-tooltip">'
							. esc_html__('This capability is locked and cannot be modified.', 'highland-software-custom-role-manager')
						. '</span>';

						echo '</span>';
					}

				echo '</span>';

			echo '</label>';

		echo '</div>';
	}

	echo '</div>';

	/**
	 * Return buffered HTML
	 */
	return ob_get_clean();
}
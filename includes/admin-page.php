<?php
/**
 * File: admin-page.php
 *
 * Purpose:
 * Renders the main admin interface for the HS Multiple Custom Roles plugin.
 *
 * Responsibilities:
 * - Display the role builder UI container
 * - Provide controls for adding, ordering, and saving role configurations
 * - Output accessibility helpers (ARIA regions, skip links, live status)
 * - Surface validation errors and system notices
 *
 * Features:
 * - Drag-and-drop role ordering
 * - Multi-role builder interface (role, grouping, separator)
 * - AJAX-driven save/load workflow
 * - Optional settings (e.g., preserve roles on uninstall)
 *
 * Accessibility:
 * - Includes skip links and screen reader instructions
 * - Uses ARIA roles and live regions for dynamic updates
 *
 * Notes:
 * - UI is rendered empty; content is populated via JavaScript (AJAX)
 * - All user-facing strings must be internationalized
 * - Output must be properly escaped to prevent XSS
 */
/* =========================
   PAGE (ACCESSIBLE)
========================= */

if (!defined('ABSPATH')) {
    exit;
}

function hscrm_page(){ ?>

<a href="#hscrm-options-container" class="screen-reader-text skip-link">
	<?php esc_html_e('Skip to roles','highland-software-custom-role-manager'); ?>
</a>

<div id="hscrm-risk-desc" class="screen-reader-text">
	<?php esc_html_e('This capability grants elevated permissions usually reserved for an administrator and should be used with caution.','highland-software-custom-role-manager'); ?>
</div>
<div id="hscrm-save-overlay" aria-hidden="true">
    <div class="hscrm-save-modal" role="status" aria-live="polite">
        <span class="hscrm-save-text"><?php esc_html_e('Saving...', "highland-software-custom-role-manager") ?></span>
    </div>
</div>
<div class="wrap" role="main">

	<div id="hscrm-error-summary"
		 class="notice notice-error"
		 role="alert"
		 aria-live="assertive"
		 tabindex="-1"
		 style="display:none;">
		<strong><?php esc_html_e('Please fix the following errors:','highland-software-custom-role-manager'); ?></strong>
		<ul></ul>
	</div>

	<div class="hscrm-header" role="region" aria-labelledby="hscrm-title">

		<h1 id="hscrm-title">
			<?php esc_html_e('HS Multiple Custom Roles','highland-software-custom-role-manager'); ?>
		</h1>

		<div id="hscrm-bmc" class="hscrm-support-wrap">
			<a href="https://www.buymeacoffee.com/highlandsoftware"
			target="_blank"
			rel="noopener noreferrer"
			class="hscrm-support-button">
				<?php esc_html_e('☕ Support development', 'highland-software-custom-role-manager'); ?>
			</a>
		</div>

	</div>

	<div class="screen-reader-text" id="hscrm-drag-instructions">
		<?php esc_html_e('Use arrow keys to reorder items. Press up or down to move.','highland-software-custom-role-manager'); ?>
	</div>

	<div id="hscrm-support-notice"
		 class="notice notice-info is-dismissible"
		 style="display:none;"
		 role="alert">
		<p>
			<strong><?php esc_html_e('Enjoying HS Multiple Custom Roles?','highland-software-custom-role-manager'); ?></strong>
			<?php esc_html_e('Support development:','highland-software-custom-role-manager'); ?>
		</p>
	</div>

	<div id="hscrm-locked-desc" class="screen-reader-text" role="note">
        <?php esc_html_e('This capability is restricted and cannot be changed.','highland-software-custom-role-manager'); ?>
    </div>

    <div id="hscrm-risk-desc" class="screen-reader-text" role="note">
        <?php esc_html_e('This capability grants elevated permissions and should be used with caution.','highland-software-custom-role-manager'); ?>
    </div>

	<?php
    
	/**
	 * =====================================================
	 *  GLOBAL WARNING (OPTION 2)
	 * =====================================================
	 */
	?>
	<div class="notice notice-warning" style="padding:12px; margin:15px 0;">
		<p>
			<strong>⚠ <?php esc_html_e('Warning:','highland-software-custom-role-manager'); ?></strong>
			<?php esc_html_e('Changing an existing role slug will create a new role. Users assigned to the original role will lose access unless reassigned.','highland-software-custom-role-manager'); ?>
		</p>
	</div>

	<div id="hscrm-options-container"
		 class="hscrm-full-width hscrm-role-list"
		 role="region"
		 aria-describedby="hscrm-drag-instructions">
	</div>

	<div class="hscrm-actions" role="group">

        <div class="hscrm-uninstall-setting">

            <label class="hscrm-toggle-wrap">

                <span class="hscrm-toggle">
                    <input type="checkbox"
                        id="hscrm-preserve-roles"
                        <?php checked(get_option('hscrm_preserve_roles_on_uninstall', true)); ?>>

                    <span class="hscrm-toggle-slider"></span>
                </span>

                <span class="hscrm-toggle-label">
                    <?php esc_html_e('Preserve custom roles on uninstall','highland-software-custom-role-manager'); ?>
                </span>

            </label>

        </div>

		<button type="button" id="hscrm-add-first-row" class="button button-secondary">
			<?php esc_html_e('Add Role','highland-software-custom-role-manager'); ?>
		</button>

		<button type="button" id="hscrm-save" class="button button-primary">
			<?php esc_html_e('Save','highland-software-custom-role-manager'); ?>
		</button>

		<button type="button" id="hscrm-undo-save" class="button" style="display:none;">
			<?php esc_html_e('Undo last destructive save','highland-software-custom-role-manager'); ?>
		</button>
    <?php 
	/*	
        <button id="hscrm-show-versions" class="button">
			<?php esc_html_e('History','highland-software-custom-role-manager'); ?>
		</button>
    */
    ?>
		<span id="hscrm-save-status"
			  role="status"
			  aria-live="polite"></span>

	</div>
    <?php 
	//<div id="hscrm-versions" role="region"></div>
     ?>
    
</div>

<?php }

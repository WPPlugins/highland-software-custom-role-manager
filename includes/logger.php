<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function hscrm_log_event($action, $data = []) {
    global $wpdb;

    $table = $wpdb->prefix . 'hscrm_logs';

    $user_id = get_current_user_id();
    $user = $user_id ? get_userdata($user_id) : null;

    // Context
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $ip = isset( $_SERVER['REMOTE_ADDR'] )
        ? sanitize_text_field(
            wp_unslash( $_SERVER['REMOTE_ADDR'] )
        )
        : '';
    $screen = function_exists('get_current_screen') && get_current_screen()
        ? get_current_screen()->id
        : '';
    
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin page parameter only.
    $source = isset( $_REQUEST['action'] )
        ? sanitize_key(
            wp_unslash( $_REQUEST['action'] )
        )
        : '';

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
    $wpdb->insert($table, [
        'time'           => current_time('mysql'),
        'user_id'        => $user_id,
        'user_name'      => $user ? $user->user_login : 'system',
        'action'         => sanitize_text_field($action),
        'target_user_id' => isset( $data['target_user_id'] ) ? absint( $data['target_user_id'] ) : null,
        'role'           => isset( $data['role'] ) ? sanitize_key( $data['role'] ) : '',
        'capability'     => isset( $data['capability'] ) ? sanitize_key( $data['capability'] ) : '',
        'ip_address'     => sanitize_text_field($ip),
        'screen'         => sanitize_text_field($screen),
        'source'         => sanitize_text_field($source),
        'meta'           => !empty($data) ? wp_json_encode($data) : null,
    ]);
}

add_action('hscrm_role_added_to_user', function($user_id, $role) {

    hscrm_log_event('role_added', [
        'target_user_id' => $user_id,
        'role' => $role,
    ]);

}, 10, 2);

add_action('hscrm_role_removed_from_user', function($user_id, $role) {

    hscrm_log_event('role_removed', [
        'target_user_id' => $user_id,
        'role' => $role,
    ]);

}, 10, 2);


function hscrm_render_logs_page() {
    if ( ! current_user_can( HSCRM_MANAGE_CAP ) ) {
        return;
    }

    global $wpdb;
    $table = $wpdb->prefix . 'hscrm_logs';

    /*
    * phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is generated internally.,
    * WordPress.DB.DirectDatabaseQuery.DirectQuery,
    * WordPress.DB.DirectDatabaseQuery.NoCaching,
    * PluginCheck.Security.DirectDB.UnescapedDBParameter
    */
    $logs = $wpdb->get_results("SELECT * FROM $table ORDER BY time DESC LIMIT 200");

    echo '<div class="wrap">';
    echo '<h1>' .
        esc_html__(
            'Role Manager Logs',
            'highland-software-custom-role-manager'
        ) .
    '</h1>';

    // Clear button
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('hscrm_clear_logs');
    echo '<input type="hidden" name="action" value="hscrm_clear_logs">';
    echo '<button class="button button-danger">Clear Logs</button>';
    echo '</form><br>';

    if (empty($logs)) {
        echo '<p>' .
            esc_html__(
                'No logs found.',
                'highland-software-custom-role-manager'
            ) .
            '</p></div>';

        return;
    }

    

    echo '<table class="widefat striped">';
    echo '<thead>';
	echo '<tr>';
    echo '<th>' . esc_html__(
        'Time',
        'highland-software-custom-role-manager'
    ) . '</th>';

    echo '<th>' . esc_html__(
        'User',
        'highland-software-custom-role-manager'
    ) . '</th>';

    echo '<th>' . esc_html__(
        'Action',
        'highland-software-custom-role-manager'
    ) . '</th>';

    echo '<th>' . esc_html__(
        'Role',
        'highland-software-custom-role-manager'
    ) . '</th>';

    echo '<th>' . esc_html__(
        'Capability',
        'highland-software-custom-role-manager'
    ) . '</th>';

    echo '<th>' . esc_html__(
        'Target',
        'highland-software-custom-role-manager'
    ) . '</th>';

    echo '<th>' . esc_html__(
        'IP',
        'highland-software-custom-role-manager'
    ) . '</th>';

    echo '<th>' . esc_html__(
        'Screen',
        'highland-software-custom-role-manager'
    ) . '</th>';

    echo '<th>' . esc_html__(
        'Source',
        'highland-software-custom-role-manager'
    ) . '</th>';

	echo '</tr>';
    echo '</thead>';

    echo '<tbody>';

    foreach ($logs as $log) {
        echo '<tr>';
        echo '<td>' . esc_html($log->time) . '</td>';
        echo '<td>' . esc_html($log->user_name) . '</td>';
        echo '<td>' . esc_html($log->action) . '</td>';
        echo '<td>' . esc_html($log->role) . '</td>';
        echo '<td>' . esc_html($log->capability) . '</td>';
        echo '<td>' . esc_html($log->target_user_id) . '</td>';
        echo '<td>' . esc_html($log->ip_address) . '</td>';
        echo '<td>' . esc_html($log->screen) . '</td>';
        echo '<td>' . esc_html($log->source) . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table></div>';
}

add_action('admin_post_hscrm_clear_logs', function () {

    if ( ! current_user_can( HSCRM_MANAGE_CAP ) ) {
        wp_die( esc_html__( 'Unauthorized', 'highland-software-custom-role-manager' ) );
    }

    check_admin_referer('hscrm_clear_logs');

    global $wpdb;
    $table = $wpdb->prefix . 'hscrm_logs';

    /*
    * phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is generated internally,
    * PluginCheck.Security.DirectDB.UnescapedDBParameter,
    * WordPress.DB.DirectDatabaseQuery.DirectQuery
    */
    $wpdb->query("TRUNCATE TABLE $table");

    wp_safe_redirect(
        admin_url(
            'admin.php?page=hscrm-logs&cleared=1'
        )
    );

exit;
});
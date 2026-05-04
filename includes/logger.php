<?php
if (!defined('ABSPATH')) exit;

function hscrm_log_event($action, $data = []) {
    global $wpdb;

    $table = $wpdb->prefix . 'hscrm_logs';

    $user_id = get_current_user_id();
    $user = $user_id ? get_userdata($user_id) : null;

    // Context
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $screen = function_exists('get_current_screen') && get_current_screen()
        ? get_current_screen()->id
        : '';
    $source = $_REQUEST['action'] ?? '';

    $wpdb->insert($table, [
        'time'           => current_time('mysql'),
        'user_id'        => $user_id,
        'user_name'      => $user ? $user->user_login : 'system',
        'action'         => sanitize_text_field($action),
        'target_user_id' => $data['target_user_id'] ?? null,
        'role'           => $data['role'] ?? '',
        'capability'     => $data['capability'] ?? '',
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
    if (!current_user_can('manage_options')) return;

    global $wpdb;
    $table = $wpdb->prefix . 'hscrm_logs';

    $logs = $wpdb->get_results("SELECT * FROM $table ORDER BY time DESC LIMIT 200");

    echo '<div class="wrap">';
    echo '<h1>Role Manager Logs</h1>';

    // Clear button
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('hscrm_clear_logs');
    echo '<input type="hidden" name="action" value="hscrm_clear_logs">';
    echo '<button class="button button-danger">Clear Logs</button>';
    echo '</form><br>';

    if (empty($logs)) {
        echo '<p>No logs found.</p></div>';
        return;
    }

    echo '<table class="widefat striped">';
    echo '<thead>
        <tr>
            <th>Time</th>
            <th>User</th>
            <th>Action</th>
            <th>Role</th>
            <th>Capability</th>
            <th>Target</th>
            <th>IP</th>
            <th>Screen</th>
            <th>Source</th>
        </tr>
    </thead><tbody>';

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

    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    check_admin_referer('hscrm_clear_logs');

    global $wpdb;
    $table = $wpdb->prefix . 'hscrm_logs';

    $wpdb->query("TRUNCATE TABLE $table");

    wp_redirect(admin_url('admin.php?page=hscrm-logs&cleared=1'));
    exit;
});
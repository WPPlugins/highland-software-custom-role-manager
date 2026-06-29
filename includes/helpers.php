<?php

if (!defined('ABSPATH')) {
    exit;
}

function hscrm_user_can_manage_roles() {
    return current_user_can('promote_users') && current_user_can('list_users');
}

function hscrm_get_role_user_count( $role_slug ) {

    $counts = count_users();

    return isset( $counts['avail_roles'][ $role_slug ] )
        ? intval( $counts['avail_roles'][ $role_slug ] )
        : 0;
}
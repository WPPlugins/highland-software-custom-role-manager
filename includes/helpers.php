<?php

if (!defined('ABSPATH')) {
    exit;
}

function hscrm_user_can_manage_roles() {
    return current_user_can('promote_users') && current_user_can('list_users');
}
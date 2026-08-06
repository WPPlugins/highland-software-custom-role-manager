<?php

if (!defined('ABSPATH')) {
    exit;
}

function hscrm_user_can_manage_roles() {
    return current_user_can( HSCRM_MANAGE_CAP );
}

function hscrm_get_role_user_count( $role_slug ) {

    $counts = count_users();

    return isset( $counts['avail_roles'][ $role_slug ] )
        ? intval( $counts['avail_roles'][ $role_slug ] )
        : 0;
}

/**
 * Determine whether a role currently has assigned users.
 *
 * @param string $role_slug
 * @return bool
 */
function hscrm_role_has_assigned_users(string $role_slug): bool
{
    $users = get_users([
        'role'   => $role_slug,
        'fields' => 'ids',
        'number' => 1,
    ]);

    return !empty($users);
}

function hscrm_current_user_can_assign_role( $role ) {
      $role = sanitize_key( $role );

      if ( ! current_user_can( 'promote_users' ) ) {
          return false;
      }

      if ( 'administrator' === $role && ! current_user_can( 'manage_options' ) ) {
          return false;
      }

      $role_obj = get_role( $role );

      if (
          $role_obj
          && defined( 'HSCRM_MANAGE_CAP' )
          && $role_obj->has_cap( HSCRM_MANAGE_CAP )
          && ! current_user_can( HSCRM_MANAGE_CAP )
      ) {
          return false;
      }

      return true;
}

function hscrm_get_restricted_capabilities() {
    $restricted_caps = [
        'manage_options',
        'hscrm_managed',
    ];

    if ( defined( 'HSCRM_MANAGE_CAP' ) ) {
        $restricted_caps[] = HSCRM_MANAGE_CAP;
    }

    return array_values(
        array_unique(
            array_map( 'sanitize_key', $restricted_caps )
        )
    );
}

function hscrm_sanitize_role_capabilities( $capabilities ) {
    if ( ! is_array( $capabilities ) ) {
        return [];
    }

    $restricted_caps = hscrm_get_restricted_capabilities();
    $clean_caps      = [];

    foreach ( $capabilities as $capability ) {
        $capability = sanitize_key( $capability );

        if ( '' === $capability || in_array( $capability, $restricted_caps, true ) ) {
            continue;
        }

        $clean_caps[] = $capability;
    }

    return array_values(
        array_unique( $clean_caps )
    );
}

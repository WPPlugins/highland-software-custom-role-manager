<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Upgrade plugin data between versions.
 *
 * @param string $from_version Previous installed version.
 */
function hscrm_upgrade( $from_version ) {

    // 1.0.4
    if ( version_compare( $from_version, '1.0.4', '<' ) ) {

        $admin = get_role( 'administrator' );

        if ( $admin && defined( 'HSCRM_MANAGE_CAP' ) ) {
            $admin->add_cap( HSCRM_MANAGE_CAP );
        }

        update_option(
            'hscrm_db_version',
            HSCRM_VERSION
        );
    }
}
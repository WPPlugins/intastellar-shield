<?php
/**
 * Removes the plugin's data. Keys set in wp-config.php stay there.
 *
 * @package IntastellarShield
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete the options of one site.
 */
function intashield_uninstall_site() {
	delete_option( 'intashield_settings' );
	delete_option( 'intashield_log' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $intashield_site_id ) {
		switch_to_blog( $intashield_site_id );
		intashield_uninstall_site();
		restore_current_blog();
	}
} else {
	intashield_uninstall_site();
}

delete_metadata( 'user', 0, 'intashield_notice_dismissed', '', true );

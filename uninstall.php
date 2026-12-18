<?php
/**
 * @package   clicksyncr-for-drip
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

function syncr_dr_uninstall(): void {

	$syncr_uploads = wp_upload_dir( null, false );
	$syncr_drg_dir = is_array( $syncr_uploads ) && empty( $syncr_uploads['error'] ) && '' !== (string) ( $syncr_uploads['basedir'] ?? '' )
		? rtrim( (string) $syncr_uploads['basedir'], '/' ) . '/clicksyncr'
		: '';
	if ( '' !== $syncr_drg_dir ) {
		foreach ( (array) glob( $syncr_drg_dir . '/clicksyncr-for-drip-*.log*' ) as $syncr_drg ) {
			if ( is_string( $syncr_drg ) && is_file( $syncr_drg ) ) {
				wp_delete_file( $syncr_drg );
			}
		}
	}
	delete_option( 'syncr_dr_log_token' );
	delete_option( 'syncr_dr_current' );
	delete_site_option( 'syncr_dr_current_default' );
}

syncr_dr_uninstall();

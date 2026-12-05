<?php
/**
 * Uninstall cleanup, run via the Freemius `after_uninstall` action.
 *
 * @package TaxExemptionCertificates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Removes plugin data when the shop opted in via the settings.
 */
class LDTE_Uninstall {

	/**
	 * Delete records, files and options if `ldte_delete_on_uninstall` is set.
	 */
	public static function cleanup() {
		if ( 'yes' !== get_option( 'ldte_delete_on_uninstall', 'no' ) ) {
			return;
		}
		$dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'ldte-certificates';
		if ( is_dir( $dir ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			if ( WP_Filesystem() ) {
				global $wp_filesystem;
				$wp_filesystem->delete( $dir, true );
			}
		}
		delete_metadata( 'user', 0, '_ldte_exemption', '', true );
		foreach ( array( '_ldte_status', '_ldte_expires', '_ldte_reminded', '_ldte_states', '_ldte_log' ) as $key ) {
			delete_metadata( 'user', 0, $key, '', true );
		}
		foreach ( array( 'ldte_types', 'ldte_instructions', 'ldte_require_file', 'ldte_notify_email', 'ldte_delete_on_uninstall', 'ldte_reminder_days', 'ldte_role' ) as $option ) {
			delete_option( $option );
		}
	}
}

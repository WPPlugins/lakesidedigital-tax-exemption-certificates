<?php
/**
 * Private storage and protected download of certificate files.
 *
 * @package TaxExemptionCertificates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Certificate files.
 */
class LDTE_Files {

	const DIR      = 'ldte-certificates';
	const ACTION   = 'ldte_download';
	const MAX_SIZE = 5242880;

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'download' ) );
	}

	/**
	 * Absolute storage path.
	 *
	 * @return string
	 */
	public static function path() {
		return trailingslashit( wp_upload_dir()['basedir'] ) . self::DIR;
	}

	/**
	 * Point uploads at the private folder.
	 *
	 * @param array $dirs Upload dir data.
	 * @return array
	 */
	public static function upload_dir( $dirs ) {
		$dirs['subdir'] = '/' . self::DIR;
		$dirs['path']   = $dirs['basedir'] . $dirs['subdir'];
		$dirs['url']    = $dirs['baseurl'] . $dirs['subdir'];
		return $dirs;
	}

	/**
	 * Random, unguessable file name.
	 *
	 * @param string $dir  Directory.
	 * @param string $name Original name.
	 * @param string $ext  Extension including the dot.
	 * @return string
	 */
	public static function random_name( $dir, $name, $ext ) {
		return strtolower( wp_generate_password( 32, false ) . $ext );
	}

	/**
	 * Store an uploaded certificate.
	 *
	 * @param array $file Entry of $_FILES.
	 * @return string|WP_Error Stored file name.
	 */
	public static function store( array $file ) {
		if ( ! empty( $file['error'] ) || empty( $file['size'] ) || $file['size'] > self::MAX_SIZE ) {
			return new WP_Error( 'ldte_file', __( 'The file could not be uploaded. It must be at most 5 MB.', 'lakesidedigital-tax-exemption-certificates' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		self::protect();
		add_filter( 'upload_dir', array( __CLASS__, 'upload_dir' ) );
		$result = wp_handle_upload(
			$file,
			array(
				'test_form'                => false,
				'unique_filename_callback' => array( __CLASS__, 'random_name' ),
				'mimes'                    => array(
					'pdf'      => 'application/pdf',
					'jpg|jpeg' => 'image/jpeg',
					'png'      => 'image/png',
				),
			)
		);
		remove_filter( 'upload_dir', array( __CLASS__, 'upload_dir' ) );
		if ( isset( $result['error'] ) ) {
			return new WP_Error( 'ldte_file', $result['error'] );
		}
		return wp_basename( $result['file'] );
	}

	/**
	 * Create the folder and block direct web access.
	 */
	private static function protect() {
		$dir = self::path();
		if ( file_exists( $dir . '/.htaccess' ) || ! wp_mkdir_p( $dir ) ) {
			return;
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $dir . '/.htaccess', "Require all denied\n" );
		file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
		// phpcs:enable
	}

	/**
	 * Delete a stored file.
	 *
	 * @param string $name File name.
	 */
	public static function delete( $name ) {
		if ( $name ) {
			wp_delete_file( self::path() . '/' . wp_basename( $name ) );
		}
	}

	/**
	 * Download link for a user's certificate.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function url( $user_id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . '&user=' . absint( $user_id ) ), self::ACTION . $user_id );
	}

	/**
	 * Send the file to the shop manager or its owner.
	 */
	public static function download() {
		$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
		check_admin_referer( self::ACTION . $user_id );
		if ( ! current_user_can( 'manage_woocommerce' ) && get_current_user_id() !== $user_id ) {
			wp_die( esc_html__( 'You are not allowed to view this file.', 'lakesidedigital-tax-exemption-certificates' ), '', array( 'response' => 403 ) );
		}
		$data = LDTE_Exemptions::get( $user_id );
		$path = $data && $data['file'] ? self::path() . '/' . wp_basename( $data['file'] ) : '';
		if ( ! $path || ! is_readable( $path ) ) {
			wp_die( esc_html__( 'File not found.', 'lakesidedigital-tax-exemption-certificates' ), '', array( 'response' => 404 ) );
		}
		$type = wp_check_filetype( $path );
		nocache_headers();
		header( 'Content-Type: ' . ( $type['type'] ? $type['type'] : 'application/octet-stream' ) );
		header( 'Content-Disposition: attachment; filename="certificate-' . $user_id . '.' . $type['ext'] . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}
}

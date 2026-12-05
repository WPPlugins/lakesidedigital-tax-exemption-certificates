<?php
/**
 * Settings section in WooCommerce > Settings > Tax.
 *
 * @package TaxExemptionCertificates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings.
 */
class LDTE_Settings {

	const SECTION = 'ldte';

	/**
	 * Hook into WooCommerce.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_sections_tax', array( __CLASS__, 'section' ) );
		add_filter( 'woocommerce_get_settings_tax', array( __CLASS__, 'fields' ), 10, 2 );
	}

	/**
	 * Add the section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function section( $sections ) {
		$sections[ self::SECTION ] = __( 'Exemption certificates', 'lakesidedigital-tax-exemption-certificates' );
		return $sections;
	}

	/**
	 * Settings fields of the section.
	 *
	 * @param array  $settings Settings.
	 * @param string $section  Current section.
	 * @return array
	 */
	public static function fields( $settings, $section ) {
		if ( self::SECTION !== $section ) {
			return $settings;
		}
		$fields   = array(
			array(
				'type'  => 'title',
				'id'    => 'ldte_options',
				'title' => __( 'Tax exemption certificates', 'lakesidedigital-tax-exemption-certificates' ),
				'desc'  => __( 'Customers submit a certificate in My account. After your approval no tax is charged on their orders. You are responsible for checking that each certificate is valid.', 'lakesidedigital-tax-exemption-certificates' ),
			),
			array(
				'type'    => 'textarea',
				'id'      => 'ldte_types',
				'title'   => __( 'Exemption types', 'lakesidedigital-tax-exemption-certificates' ),
				'desc'    => __( 'One per line.', 'lakesidedigital-tax-exemption-certificates' ),
				'default' => implode( "\n", self::default_types() ),
				'css'     => 'min-height:110px;',
			),
			array(
				'type'    => 'textarea',
				'id'      => 'ldte_instructions',
				'title'   => __( 'Instructions for customers', 'lakesidedigital-tax-exemption-certificates' ),
				'desc'    => __( 'Shown above the form in My account.', 'lakesidedigital-tax-exemption-certificates' ),
				'default' => '',
				'css'     => 'min-height:80px;',
			),
			array(
				'type'    => 'checkbox',
				'id'      => 'ldte_require_file',
				'title'   => __( 'Certificate file', 'lakesidedigital-tax-exemption-certificates' ),
				'desc'    => __( 'Require a file upload (PDF, JPG or PNG, up to 5 MB)', 'lakesidedigital-tax-exemption-certificates' ),
				'default' => 'yes',
			),
			array(
				'type'    => 'email',
				'id'      => 'ldte_notify_email',
				'title'   => __( 'Notify this address', 'lakesidedigital-tax-exemption-certificates' ),
				'desc'    => __( 'Receives an email for every new request. Empty: the site admin email.', 'lakesidedigital-tax-exemption-certificates' ),
				'default' => '',
			),
			array(
				'type'    => 'checkbox',
				'id'      => 'ldte_delete_on_uninstall',
				'title'   => __( 'Uninstall', 'lakesidedigital-tax-exemption-certificates' ),
				'desc'    => __( 'Delete all requests, certificate files and settings when the plugin is deleted', 'lakesidedigital-tax-exemption-certificates' ),
				'default' => 'no',
			),
		);
		$fields   = apply_filters( 'ldte_settings_fields', $fields );
		$fields[] = array(
			'type' => 'sectionend',
			'id'   => 'ldte_options',
		);
		return $fields;
	}

	/**
	 * Default exemption types.
	 *
	 * @return string[]
	 */
	private static function default_types() {
		return array(
			__( 'Resale', 'lakesidedigital-tax-exemption-certificates' ),
			__( 'Non-profit organization', 'lakesidedigital-tax-exemption-certificates' ),
			__( 'Government', 'lakesidedigital-tax-exemption-certificates' ),
			__( 'Other', 'lakesidedigital-tax-exemption-certificates' ),
		);
	}

	/**
	 * Configured exemption types.
	 *
	 * @return string[]
	 */
	public static function types() {
		$raw   = (string) get_option( 'ldte_types', '' );
		$types = array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
		return $types ? $types : self::default_types();
	}

	/**
	 * Whether a file is mandatory.
	 *
	 * @return bool
	 */
	public static function require_file() {
		return 'yes' === get_option( 'ldte_require_file', 'yes' );
	}
}

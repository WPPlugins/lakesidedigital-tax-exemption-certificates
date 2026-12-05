<?php
/**
 * Exemption records (user meta) and their effect on cart, checkout and orders.
 *
 * @package TaxExemptionCertificates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Data model and tax handling.
 */
class LDTE_Exemptions {

	const META        = '_ldte_exemption';
	const STATUS_META = '_ldte_status';
	const SESSION_KEY = 'ldte_applied';

	/**
	 * Hook into WooCommerce.
	 */
	public static function init() {
		add_action( 'wp_loaded', array( __CLASS__, 'apply' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply' ), 5 );
		add_action( 'woocommerce_checkout_update_order_review', array( __CLASS__, 'apply' ), 20 );
		add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'stamp_order' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'stamp_order' ) );
	}

	/**
	 * Status labels.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'pending'  => __( 'Pending review', 'lakesidedigital-tax-exemption-certificates' ),
			'approved' => __( 'Approved', 'lakesidedigital-tax-exemption-certificates' ),
			'rejected' => __( 'Rejected', 'lakesidedigital-tax-exemption-certificates' ),
			'revoked'  => __( 'Revoked', 'lakesidedigital-tax-exemption-certificates' ),
		);
	}

	/**
	 * Record of a user.
	 *
	 * @param int $user_id User ID.
	 * @return array Empty if the user never had a record.
	 */
	public static function get( $user_id ) {
		$data = get_user_meta( $user_id, self::META, true );
		if ( ! is_array( $data ) || empty( $data ) ) {
			return array();
		}
		return wp_parse_args(
			$data,
			array(
				'type'      => '',
				'number'    => '',
				'region'    => '',
				'file'      => '',
				'message'   => '',
				'submitted' => 0,
				'reviewed'  => 0,
			)
		) + array( 'status' => (string) get_user_meta( $user_id, self::STATUS_META, true ) );
	}

	/**
	 * Store a record.
	 *
	 * @param int    $user_id User ID.
	 * @param array  $data    Record without status.
	 * @param string $status  Status key.
	 */
	public static function save( $user_id, array $data, $status ) {
		unset( $data['status'] );
		update_user_meta( $user_id, self::META, wp_slash( $data ) );
		update_user_meta( $user_id, self::STATUS_META, $status );
	}

	/**
	 * Review decision.
	 *
	 * @param int    $user_id User ID.
	 * @param string $status  New status.
	 * @param string $message Message to the customer.
	 * @return bool Whether the status changed.
	 */
	public static function set_status( $user_id, $status, $message = '' ) {
		$data = self::get( $user_id );
		if ( ! $data || ! isset( self::statuses()[ $status ] ) || $data['status'] === $status ) {
			return false;
		}
		$data['message']  = $message;
		$data['reviewed'] = time();
		self::save( $user_id, $data, $status );
		do_action( 'ldte_status_changed', $user_id, $status, $message );
		return true;
	}

	/**
	 * Whether the user is approved.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_exempt( $user_id ) {
		$exempt = $user_id && 'approved' === get_user_meta( $user_id, self::STATUS_META, true );
		return (bool) apply_filters( 'ldte_is_exempt', $exempt, $user_id );
	}

	/**
	 * Mark the current WooCommerce customer as tax exempt, and undo only what this plugin set.
	 */
	public static function apply() {
		if ( ! function_exists( 'WC' ) || ! WC()->customer || ! WC()->session ) {
			return;
		}
		if ( self::is_exempt( get_current_user_id() ) ) {
			WC()->customer->set_is_vat_exempt( true );
			WC()->session->set( self::SESSION_KEY, 'yes' );
		} elseif ( 'yes' === WC()->session->get( self::SESSION_KEY ) ) {
			WC()->customer->set_is_vat_exempt( false );
			WC()->session->set( self::SESSION_KEY, null );
		}
	}

	/**
	 * Keep proof of the exemption on the order.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function stamp_order( $order ) {
		$user_id = (int) $order->get_customer_id();
		if ( ! self::is_exempt( $user_id ) || $order->get_meta( '_ldte_certificate' ) ) {
			return;
		}
		$data = self::get( $user_id );
		if ( ! $data ) {
			return;
		}
		$label = trim( $data['type'] . ' ' . $data['number'] . ' ' . $data['region'] );
		$order->update_meta_data( '_ldte_certificate', $label );
		$order->save();
		/* translators: %s: exemption type, certificate number and region. */
		$order->add_order_note( sprintf( __( 'Tax exempt order. Certificate: %s', 'lakesidedigital-tax-exemption-certificates' ), $label ) );
	}
}

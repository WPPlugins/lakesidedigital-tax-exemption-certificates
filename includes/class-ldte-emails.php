<?php
/**
 * Notifications, sent with the WooCommerce email template.
 *
 * @package TaxExemptionCertificates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Emails.
 */
class LDTE_Emails {

	/**
	 * Hook into the plugin events.
	 */
	public static function init() {
		add_action( 'ldte_submitted', array( __CLASS__, 'notify_shop' ) );
		add_action( 'ldte_status_changed', array( __CLASS__, 'notify_customer' ), 10, 3 );
	}

	/**
	 * New request.
	 *
	 * @param int $user_id User ID.
	 */
	public static function notify_shop( $user_id ) {
		$user = get_userdata( $user_id );
		$to   = get_option( 'ldte_notify_email' );
		$url  = admin_url( 'admin.php?page=' . LDTE_Admin::PAGE . '&status=pending' );
		self::send(
			$to ? $to : get_option( 'admin_email' ),
			__( 'New tax exemption request', 'lakesidedigital-tax-exemption-certificates' ),
			/* translators: %s: customer name and email. */
			'<p>' . esc_html( sprintf( __( '%s submitted a tax exemption certificate.', 'lakesidedigital-tax-exemption-certificates' ), $user->display_name . ' (' . $user->user_email . ')' ) ) . '</p><p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Review requests', 'lakesidedigital-tax-exemption-certificates' ) . '</a></p>'
		);
	}

	/**
	 * Decision.
	 *
	 * @param int    $user_id User ID.
	 * @param string $status  Status.
	 * @param string $message Message.
	 */
	public static function notify_customer( $user_id, $status, $message ) {
		$user  = get_userdata( $user_id );
		$label = LDTE_Exemptions::statuses()[ $status ];
		/* translators: %s: status. */
		$body = '<p>' . esc_html( sprintf( __( 'The status of your tax exemption is now: %s', 'lakesidedigital-tax-exemption-certificates' ), $label ) ) . '</p>';
		if ( $message ) {
			$body .= '<p>' . nl2br( esc_html( $message ) ) . '</p>';
		}
		$body .= '<p><a href="' . esc_url( wc_get_account_endpoint_url( LDTE_Account::ENDPOINT ) ) . '">' . esc_html__( 'View your tax exemption', 'lakesidedigital-tax-exemption-certificates' ) . '</a></p>';
		self::send( $user->user_email, __( 'Your tax exemption request', 'lakesidedigital-tax-exemption-certificates' ), $body );
	}

	/**
	 * Wrap and send.
	 *
	 * @param string $to      Recipient.
	 * @param string $subject Subject and heading.
	 * @param string $body    HTML body.
	 */
	private static function send( $to, $subject, $body ) {
		$mailer = WC()->mailer();
		$mailer->send( $to, $subject, $mailer->wrap_message( $subject, $body ) );
	}
}

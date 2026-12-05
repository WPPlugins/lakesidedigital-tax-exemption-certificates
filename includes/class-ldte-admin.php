<?php
/**
 * Review screen: WooCommerce > Tax Exemptions.
 *
 * @package TaxExemptionCertificates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shop manager part.
 */
class LDTE_Admin {

	const PAGE     = 'ldte-exemptions';
	const ACTION   = 'ldte_review';
	const PER_PAGE = 30;

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LDTE_FILE ), array( __CLASS__, 'links' ) );
	}

	/**
	 * Submenu below WooCommerce.
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Tax Exemptions', 'lakesidedigital-tax-exemption-certificates' ),
			__( 'Tax Exemptions', 'lakesidedigital-tax-exemption-certificates' ),
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Plugin list links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=tax&section=' . LDTE_Settings::SECTION );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'lakesidedigital-tax-exemption-certificates' ) . '</a>' );
		return $links;
	}

	/**
	 * List of requests.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		$filter = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$done   = ! empty( $_GET['updated'] );
		// phpcs:enable
		$statuses = LDTE_Exemptions::statuses();
		$args     = array(
			'meta_key' => LDTE_Exemptions::STATUS_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			'number'   => self::PER_PAGE,
			'paged'    => $paged,
			'orderby'  => 'ID',
			'order'    => 'DESC',
		);
		if ( isset( $statuses[ $filter ] ) ) {
			$args['meta_value'] = $filter; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$query = new WP_User_Query( $args );
		$base  = admin_url( 'admin.php?page=' . self::PAGE );

		echo '<div class="wrap"><h1>' . esc_html__( 'Tax Exemptions', 'lakesidedigital-tax-exemption-certificates' ) . '</h1>';
		do_action( 'ldte_admin_header' );
		if ( $done ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'lakesidedigital-tax-exemption-certificates' ) . '</p></div>';
		}
		echo '<ul class="subsubsub"><li><a href="' . esc_url( $base ) . '"' . ( '' === $filter ? ' class="current"' : '' ) . '>' . esc_html__( 'All', 'lakesidedigital-tax-exemption-certificates' ) . '</a></li>';
		foreach ( $statuses as $key => $label ) {
			echo '<li> | <a href="' . esc_url( add_query_arg( 'status', $key, $base ) ) . '"' . ( $key === $filter ? ' class="current"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul><table class="wp-list-table widefat striped"><thead><tr>';
		foreach ( array( __( 'Customer', 'lakesidedigital-tax-exemption-certificates' ), __( 'Certificate', 'lakesidedigital-tax-exemption-certificates' ), __( 'Submitted', 'lakesidedigital-tax-exemption-certificates' ), __( 'Status', 'lakesidedigital-tax-exemption-certificates' ), __( 'Review', 'lakesidedigital-tax-exemption-certificates' ) ) as $head ) {
			echo '<th>' . esc_html( $head ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		if ( ! $query->get_results() ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No requests yet. Customers apply in My account > Tax exemption.', 'lakesidedigital-tax-exemption-certificates' ) . '</td></tr>';
		}
		foreach ( $query->get_results() as $user ) {
			self::row( $user );
		}
		echo '</tbody></table>';
		$pages = (int) ceil( $query->get_total() / self::PER_PAGE );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			);
			echo '</div></div>';
		}
		echo '</div>';
	}

	/**
	 * One request.
	 *
	 * @param WP_User $user User.
	 */
	private static function row( $user ) {
		$data = LDTE_Exemptions::get( $user->ID );
		if ( ! $data ) {
			return;
		}
		echo '<tr><td><a href="' . esc_url( get_edit_user_link( $user->ID ) ) . '">' . esc_html( $user->display_name ) . '</a><br />' . esc_html( $user->user_email ) . '</td>';
		echo '<td>' . esc_html( $data['type'] ) . '<br />' . esc_html( trim( $data['number'] . ' · ' . $data['region'], ' ·' ) );
		if ( $data['file'] ) {
			echo '<br /><a href="' . esc_url( LDTE_Files::url( $user->ID ) ) . '">' . esc_html__( 'Download file', 'lakesidedigital-tax-exemption-certificates' ) . '</a>';
		}
		echo '</td><td>' . esc_html( $data['submitted'] ? wp_date( get_option( 'date_format' ), $data['submitted'] ) : '' ) . '</td>';
		echo '<td>' . esc_html( LDTE_Exemptions::statuses()[ $data['status'] ] ?? $data['status'] ) . '</td><td>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '" /><input type="hidden" name="user" value="' . esc_attr( $user->ID ) . '" />';
		wp_nonce_field( self::ACTION . $user->ID );
		do_action( 'ldte_review_fields', $user->ID );
		echo '<textarea name="message" rows="2" cols="30" placeholder="' . esc_attr__( 'Message to the customer (optional)', 'lakesidedigital-tax-exemption-certificates' ) . '"></textarea><br />';
		$buttons = 'approved' === $data['status']
			? array( 'revoked' => __( 'Revoke', 'lakesidedigital-tax-exemption-certificates' ) )
			: array(
				'approved' => __( 'Approve', 'lakesidedigital-tax-exemption-certificates' ),
				'rejected' => __( 'Reject', 'lakesidedigital-tax-exemption-certificates' ),
			);
		$buttons = apply_filters( 'ldte_review_buttons', $buttons, $data['status'] );
		foreach ( $buttons as $status => $label ) {
			echo '<button type="submit" class="button" name="status" value="' . esc_attr( $status ) . '">' . esc_html( $label ) . '</button> ';
		}
		echo '</form></td></tr>';
	}

	/**
	 * Save a decision.
	 */
	public static function handle() {
		$user_id = isset( $_POST['user'] ) ? absint( $_POST['user'] ) : 0;
		check_admin_referer( self::ACTION . $user_id );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'lakesidedigital-tax-exemption-certificates' ), '', array( 'response' => 403 ) );
		}
		$status  = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		do_action( 'ldte_before_review', $user_id );
		LDTE_Exemptions::set_status( $user_id, $status, $message );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&updated=1' ) );
		exit;
	}
}

<?php
/**
 * "Tax exemption" page in My account.
 *
 * @package TaxExemptionCertificates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer-facing part.
 */
class LDTE_Account {

	const ENDPOINT = 'tax-exemption';
	const ACTION   = 'ldte_submit';

	/**
	 * Hook into WooCommerce.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'endpoint' ) );
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( __CLASS__, 'title' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_submit' ), 30 );
	}

	/**
	 * Register the rewrite endpoint.
	 */
	public static function endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
	}

	/**
	 * Register the query var.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[ self::ENDPOINT ] = self::ENDPOINT;
		return $vars;
	}

	/**
	 * Page title.
	 *
	 * @return string
	 */
	public static function title() {
		return __( 'Tax exemption', 'lakesidedigital-tax-exemption-certificates' );
	}

	/**
	 * Menu entry before "Log out".
	 *
	 * @param array $items Items.
	 * @return array
	 */
	public static function menu( $items ) {
		$logout = isset( $items['customer-logout'] ) ? array( 'customer-logout' => $items['customer-logout'] ) : array();
		unset( $items['customer-logout'] );
		$items[ self::ENDPOINT ] = self::title();
		return $items + $logout;
	}

	/**
	 * Status and form.
	 */
	public static function render() {
		$user_id = get_current_user_id();
		$data    = LDTE_Exemptions::get( $user_id );
		if ( $data ) {
			echo '<p><strong>' . esc_html__( 'Status:', 'lakesidedigital-tax-exemption-certificates' ) . '</strong> ' . esc_html( LDTE_Exemptions::statuses()[ $data['status'] ] ?? $data['status'] ) . '<br />';
			echo esc_html( trim( $data['type'] . ' · ' . $data['number'] . ' · ' . $data['region'], ' ·' ) );
			if ( $data['file'] ) {
				echo '<br /><a href="' . esc_url( LDTE_Files::url( $user_id ) ) . '">' . esc_html__( 'Download your certificate', 'lakesidedigital-tax-exemption-certificates' ) . '</a>';
			}
			echo '</p>';
			do_action( 'ldte_account_status', $user_id, $data );
			if ( $data['message'] ) {
				echo '<p>' . nl2br( esc_html( $data['message'] ) ) . '</p>';
			}
			if ( 'approved' === $data['status'] ) {
				echo '<p>' . esc_html__( 'No tax is charged on your orders. Submitting a new certificate puts your account back into review.', 'lakesidedigital-tax-exemption-certificates' ) . '</p>';
			}
		}

		$instructions = (string) get_option( 'ldte_instructions', '' );
		if ( $instructions ) {
			echo wp_kses_post( wpautop( $instructions ) );
		}
		?>
		<form method="post" enctype="multipart/form-data" class="woocommerce-form ldte-form">
			<h3><?php echo esc_html( $data ? __( 'Submit a new certificate', 'lakesidedigital-tax-exemption-certificates' ) : __( 'Apply for tax exemption', 'lakesidedigital-tax-exemption-certificates' ) ); ?></h3>
			<p class="form-row form-row-wide">
				<label for="ldte_type"><?php esc_html_e( 'Exemption type', 'lakesidedigital-tax-exemption-certificates' ); ?> <abbr class="required">*</abbr></label>
				<select name="ldte_type" id="ldte_type" required>
					<?php foreach ( LDTE_Settings::types() as $type ) : ?>
						<option value="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $type ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="form-row form-row-wide">
				<label for="ldte_number"><?php esc_html_e( 'Certificate number', 'lakesidedigital-tax-exemption-certificates' ); ?> <abbr class="required">*</abbr></label>
				<input type="text" class="input-text" name="ldte_number" id="ldte_number" maxlength="100" required />
			</p>
			<p class="form-row form-row-wide">
				<label for="ldte_region"><?php esc_html_e( 'Issuing state or country', 'lakesidedigital-tax-exemption-certificates' ); ?></label>
				<input type="text" class="input-text" name="ldte_region" id="ldte_region" maxlength="100" />
			</p>
			<p class="form-row form-row-wide">
				<label for="ldte_file"><?php esc_html_e( 'Certificate file (PDF, JPG or PNG, up to 5 MB)', 'lakesidedigital-tax-exemption-certificates' ); ?><?php echo LDTE_Settings::require_file() ? ' <abbr class="required">*</abbr>' : ''; ?></label>
				<input type="file" name="ldte_file" id="ldte_file" accept=".pdf,.jpg,.jpeg,.png" <?php echo LDTE_Settings::require_file() ? 'required' : ''; ?> />
			</p>
			<?php wp_nonce_field( self::ACTION, 'ldte_nonce' ); ?>
			<p><button type="submit" class="woocommerce-Button button wp-element-button" name="<?php echo esc_attr( self::ACTION ); ?>" value="1"><?php esc_html_e( 'Submit for review', 'lakesidedigital-tax-exemption-certificates' ); ?></button></p>
		</form>
		<?php
	}

	/**
	 * Process the form.
	 */
	public static function handle_submit() {
		if ( empty( $_POST[ self::ACTION ] ) || ! is_user_logged_in() ) {
			return;
		}
		if ( ! isset( $_POST['ldte_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ldte_nonce'] ) ), self::ACTION ) ) {
			wc_add_notice( __( 'Your session has expired. Please try again.', 'lakesidedigital-tax-exemption-certificates' ), 'error' );
			return;
		}
		$user_id = get_current_user_id();
		$type    = isset( $_POST['ldte_type'] ) ? sanitize_text_field( wp_unslash( $_POST['ldte_type'] ) ) : '';
		$number  = isset( $_POST['ldte_number'] ) ? sanitize_text_field( wp_unslash( $_POST['ldte_number'] ) ) : '';
		$region  = isset( $_POST['ldte_region'] ) ? sanitize_text_field( wp_unslash( $_POST['ldte_region'] ) ) : '';
		if ( ! in_array( $type, LDTE_Settings::types(), true ) || '' === $number ) {
			wc_add_notice( __( 'Please choose an exemption type and enter your certificate number.', 'lakesidedigital-tax-exemption-certificates' ), 'error' );
			return;
		}

		$file     = '';
		$has_file = ! empty( $_FILES['ldte_file']['name'] );
		if ( $has_file ) {
			$file = LDTE_Files::store( $_FILES['ldte_file'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Validated by wp_handle_upload().
			if ( is_wp_error( $file ) ) {
				wc_add_notice( $file->get_error_message(), 'error' );
				return;
			}
		} elseif ( LDTE_Settings::require_file() ) {
			wc_add_notice( __( 'Please attach your certificate file.', 'lakesidedigital-tax-exemption-certificates' ), 'error' );
			return;
		}

		$old = LDTE_Exemptions::get( $user_id );
		if ( $old ) {
			LDTE_Files::delete( $old['file'] );
		}
		LDTE_Exemptions::save(
			$user_id,
			array(
				'type'      => $type,
				'number'    => $number,
				'region'    => $region,
				'file'      => $file,
				'message'   => '',
				'submitted' => time(),
				'reviewed'  => 0,
			),
			'pending'
		);
		LDTE_Exemptions::apply();
		do_action( 'ldte_submitted', $user_id );
		wc_add_notice( __( 'Thank you. Your certificate has been submitted for review.', 'lakesidedigital-tax-exemption-certificates' ) );
		wp_safe_redirect( wc_get_account_endpoint_url( self::ENDPOINT ) );
		exit;
	}
}

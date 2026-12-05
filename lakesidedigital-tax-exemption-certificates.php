<?php

/**
 * Plugin Name:       LakesideDigital Tax Exemption Certificates for Online Shops
 * Plugin URI:        https://wordpress.org/plugins/lakesidedigital-tax-exemption-certificates/
 * Description:       Let customers upload a tax exemption certificate in My account, review it, and remove tax at checkout for approved customers.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Lakeside Digital
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lakesidedigital-tax-exemption-certificates
 * WC requires at least: 8.0
 * WC tested up to:   11.2
 *
 * @package TaxExemptionCertificates
 */
defined( 'ABSPATH' ) || exit;
define( 'LDTE_VERSION', '1.0.0' );
define( 'LDTE_FILE', __FILE__ );
define( 'LDTE_DIR', plugin_dir_path( __FILE__ ) );
if ( !function_exists( 'ldte_fs' ) ) {
    /**
     * Freemius SDK instance.
     *
     * @return Freemius
     */
    function ldte_fs() {
        global $ldte_fs;
        if ( !isset( $ldte_fs ) ) {
            require_once LDTE_DIR . 'vendor/freemius/start.php';
            $ldte_fs = fs_dynamic_init( array(
                'id'               => '47512',
                'public_key'       => 'pk_0e1049f3ae80d6d224f20e5162359',
                'slug'             => 'lakesidedigital-tax-exemption-certificates',
                'premium_slug'     => 'lakesidedigital-tax-exemption-certificates-premium',
                'type'             => 'plugin',
                'is_premium'       => false,
                'premium_suffix'   => 'Pro',
                'has_addons'       => false,
                'has_paid_plans'   => true,
                'is_org_compliant' => true,
                'menu'             => array(
                    'slug'    => 'ldte-exemptions',
                    'support' => false,
                    'parent'  => array(
                        'slug' => 'woocommerce',
                    ),
                ),
                'is_live'          => true,
            ) );
        }
        return $ldte_fs;
    }

    ldte_fs();
    do_action( 'ldte_fs_loaded' );
}
require_once LDTE_DIR . 'includes/class-ldte-settings.php';
require_once LDTE_DIR . 'includes/class-ldte-exemptions.php';
require_once LDTE_DIR . 'includes/class-ldte-files.php';
require_once LDTE_DIR . 'includes/class-ldte-account.php';
require_once LDTE_DIR . 'includes/class-ldte-admin.php';
require_once LDTE_DIR . 'includes/class-ldte-emails.php';
require_once LDTE_DIR . 'includes/class-ldte-uninstall.php';
ldte_fs()->add_action( 'after_uninstall', array('LDTE_Uninstall', 'cleanup') );
/**
 * Declare compatibility with WooCommerce features (HPOS, cart/checkout blocks).
 */
function ldte_declare_wc_compatibility() {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
}

add_action( 'before_woocommerce_init', 'ldte_declare_wc_compatibility' );
/**
 * Register the account endpoint on activation.
 */
function ldte_activate() {
    add_rewrite_endpoint( LDTE_Account::ENDPOINT, EP_ROOT | EP_PAGES );
    flush_rewrite_rules();
}

register_activation_hook( __FILE__, 'ldte_activate' );
/**
 * Remove scheduled events.
 */
function ldte_deactivate() {
    wp_clear_scheduled_hook( 'ldte_daily' );
}

register_deactivation_hook( __FILE__, 'ldte_deactivate' );
/**
 * Boot the plugin once all plugins are loaded and WooCommerce is available.
 */
function ldte_init() {
    if ( !class_exists( 'WooCommerce' ) ) {
        return;
    }
    LDTE_Settings::init();
    LDTE_Exemptions::init();
    LDTE_Files::init();
    LDTE_Account::init();
    LDTE_Admin::init();
    LDTE_Emails::init();
    // ldte-premium-end.
}

add_action( 'plugins_loaded', 'ldte_init' );
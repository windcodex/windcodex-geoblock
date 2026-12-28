<?php
/**
 * @wordpress-plugin
 * Plugin Name:       WindCodex GeoBlock
 * Plugin URI:        https://windcodex.com/product/woocommerce-country-restriction-plugin/
 * Tagline:           Country Restrictions for WooCommerce
 * Description:       Restrict WooCommerce products by country using geolocation. Hide products, block purchases, or show a custom message per product. No API key required.
 * Version:           1.2.3
 * Author:            WindCodex
 * Author URI:        https://www.windcodex.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       windcodex-geoblock
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   11.3
 *
 * @package GeoBlock_Country_Restrictions
 */

defined( 'ABSPATH' ) || exit;

// --- Constants ----------------------------------------------------------------

define( 'GEOBLOCK_VERSION',     '1.2.3' );
define( 'GEOBLOCK_PLUGIN_FILE', __FILE__ );
define( 'GEOBLOCK_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'GEOBLOCK_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'GEOBLOCK_PLUGIN_BASE', plugin_basename( __FILE__ ) );

// --- Translations ---------------------------------------------------------------

function geoblock_load_textdomain(): void {
	load_plugin_textdomain( 'windcodex-geoblock', false, dirname( GEOBLOCK_PLUGIN_BASE ) . '/languages' );
}
add_action( 'init', 'geoblock_load_textdomain' );

function geoblock_has_woocommerce(): bool {
	if ( class_exists( 'WooCommerce', false ) ) {
		return true;
	}

	$active_plugins = (array) get_option( 'active_plugins', array() );
	if ( in_array( 'woocommerce/woocommerce.php', $active_plugins, true ) ) {
		return true;
	}

	if ( is_multisite() ) {
		$network_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );
		if ( isset( $network_plugins['woocommerce/woocommerce.php'] ) ) {
			return true;
		}
	}

	return false;
}

// --- WooCommerce dependency check ---------------------------------------------

function geoblock_check_woocommerce() {
	if ( ! geoblock_has_woocommerce() ) {
		add_action( 'admin_notices', 'geoblock_missing_wc_notice' );
		if ( function_exists( 'deactivate_plugins' ) ) {
			deactivate_plugins( GEOBLOCK_PLUGIN_BASE );
		}
	}
}
add_action( 'plugins_loaded', 'geoblock_check_woocommerce' );

function geoblock_missing_wc_notice() {
	echo '<div class="notice notice-error"><p>';
	echo wp_kses_post(
		sprintf(
			/* translators: %s: WooCommerce plugin URL */
			__( '<strong>GeoBlock Country Restrictions</strong> requires <a href="%s">WooCommerce</a> to be installed and active.', 'windcodex-geoblock' ),
			'https://wordpress.org/plugins/woocommerce/'
		)
	);
	echo '</p></div>';
}

// --- Pro Active check ---------------------------------------------

function geoblock_check_pro_active() {

	if ( defined( 'GEOBLOCK_PRO_VERSION' ) ) {
		add_action( 'admin_notices', 'geoblock_pro_active_notice' );
		if ( function_exists( 'deactivate_plugins' ) ) {
			deactivate_plugins( GEOBLOCK_PLUGIN_BASE );
		}
	}
}
add_action( 'plugins_loaded', 'geoblock_check_pro_active' );

function geoblock_pro_active_notice() {
	echo '<div class="notice notice-error"><p>';
	echo wp_kses_post(
		sprintf(
			/* translators: %s: GeoBlock Pro plugin URL */
			__( '<strong>WindCodex GeoBlock</strong> cannot be activated while <strong>GeoBlock Pro</strong> is active.', 'windcodex-geoblock' ),
			'https://www.windcodex.com/geoblock/'
		)
	);
	echo '</p></div>';
}

// --- Declare WooCommerce HPOS compatibility ------------------------------------

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			__FILE__,
			true
		);
	}
} );

// --- Boot the plugin ----------------------------------------------------------

function geoblock_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	// Load all classes.
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-loader.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-geolocation.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-regions.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-health.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-restrictions.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-product.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-frontend.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-listings.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-shortcodes.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'includes/class-geoblock-compatibility.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'admin/class-geoblock-admin.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'admin/class-geoblock-notices.php';
	require_once GEOBLOCK_PLUGIN_DIR . 'public/class-geoblock-public.php';

	// Boot loader (registers all hooks).
	GeoBlock_Loader::instance();


}
add_action( 'plugins_loaded', 'geoblock_init', 20 );

// --- Activation / Deactivation ------------------------------------------------

register_activation_hook( __FILE__, 'geoblock_activate' );
function geoblock_activate() {
	if ( defined( 'GEOBLOCK_PRO_VERSION' ) ) {
		deactivate_plugins( GEOBLOCK_PLUGIN_BASE );
		set_transient( 'geoblock_free_activation_blocked', 1, 30 );
		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}

	if ( ! geoblock_has_woocommerce() ) {
		if ( function_exists( 'deactivate_plugins' ) ) {
			deactivate_plugins( GEOBLOCK_PLUGIN_BASE );
		}
		wp_die(
			esc_html__( 'WindCodex GeoBlock requires WooCommerce to be installed and active before activation.', 'windcodex-geoblock' ),
			esc_html__( 'Plugin activation failed', 'windcodex-geoblock' ),
			array( 'response' => 200, 'back_link' => true )
		);
	}

	// Store plugin version for future upgrade routines.
	update_option( 'geoblock_version', GEOBLOCK_VERSION );

	// Track first activation time for the review request notice.
	if ( ! get_option( 'geoblock_activated_time' ) ) {
		update_option( 'geoblock_activated_time', time() );
	}

	// Set default options on first activation.
	if ( false === get_option( 'geoblock_settings' ) ) {
		update_option( 'geoblock_settings', array(
			'restriction_mode'          => 'hide',
			'message_position'          => 'after_title',
			'force_geolocation'         => 'no',
			'redirect_enabled'          => 'no',
			'redirect_url'              => '',
			'custom_message'            => __( 'Sorry, this product is not available in your country.', 'windcodex-geoblock' ),
			'catalog_purchasable'       => 'no',
			'debug_mode'                => 'no',
		) );
	}
}

register_deactivation_hook( __FILE__, 'geoblock_deactivate' );
function geoblock_deactivate() {
	// Flush rewrite rules, clear transients.
	delete_transient( 'geoblock_ip_cache' );
}

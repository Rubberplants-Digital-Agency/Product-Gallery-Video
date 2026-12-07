<?php
/**
 * Plugin Name:          Product Gallery Video
 * Plugin URI:           https://github.com/Rubberplants-Digital-Agency/Product-Gallery-Video
 * Description:          Shows a video (an uploaded MP4, or a YouTube or Vimeo link) as the first slide of the WooCommerce product gallery.
 * Version:              1.0.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Rubberplants
 * Author URI:           https://rubberplants.nl/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          product-gallery-video
 * Domain Path:          /languages
 * Update URI:           https://github.com/Rubberplants-Digital-Agency/Product-Gallery-Video
 * WC requires at least: 8.0
 *
 * @package Product_Gallery_Video
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PGV_VERSION', '1.0.0' );
define( 'PGV_SLUG', 'product-gallery-video' );
define( 'PGV_PLUGIN_FILE', __FILE__ );
define( 'PGV_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGV_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once PGV_PLUGIN_DIR . 'includes/class-pgv-video.php';
require_once PGV_PLUGIN_DIR . 'includes/class-pgv-frontend.php';
require_once PGV_PLUGIN_DIR . 'includes/class-pgv-admin.php';
require_once PGV_PLUGIN_DIR . 'includes/class-pgv-updater.php';
require_once PGV_PLUGIN_DIR . 'includes/functions.php';

/**
 * Declare compatibility with WooCommerce's order tables (HPOS). The plugin
 * only stores product meta and never touches orders.
 */
function pgv_declare_wc_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'pgv_declare_wc_compatibility' );

/**
 * Load the translations shipped in languages/.
 */
function pgv_load_textdomain() {
	load_plugin_textdomain( 'product-gallery-video', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'pgv_load_textdomain' );

/**
 * Boot the plugin once WooCommerce is loaded.
 */
function pgv_boot() {
	( new PGV_Updater() )->register();

	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	PGV_Frontend::instance()->register();

	if ( is_admin() ) {
		( new PGV_Admin() )->register();
	}
}
add_action( 'plugins_loaded', 'pgv_boot' );

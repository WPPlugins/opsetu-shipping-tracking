<?php
/**
 * Plugin Name:       Opsetu Shipping & Tracking
 * Plugin URI:        https://apps.opsetu.in/wordpress/shipping-tracking
 * Description:       Courier and tracking number on WooCommerce orders with tracking links for Indian couriers, an order tracking page, and a pincode check on product pages.
 * Version:           1.0.6
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Opsetu
 * Author URI:        https://opsetu.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       opsetu-shipping-tracking
 * WC Requires at least: 9.0
 *
 * @package OpsetuShippingTracking
 */

namespace OpsetuShippingTracking;

defined( 'ABSPATH' ) || exit;

// Pro contains everything in this plugin; when Pro is active this one stays idle.
if ( in_array( 'opsetu-shipping-tracking-pro/opsetu-shipping-tracking-pro.php', (array) get_option( 'active_plugins', array() ), true ) ) {
	return;
}

require_once __DIR__ . '/includes/core/load.php';
require_once __DIR__ . '/includes/class-shipment.php';
require_once __DIR__ . '/includes/class-track-page.php';
require_once __DIR__ . '/includes/class-pincode.php';
require_once __DIR__ . '/includes/setup.php';

/**
 * The plugin instance.
 *
 * @return Core\Plugin
 */
function plugin() {
	static $p = null;
	if ( null === $p ) {
		$p = new Core\Plugin(
			array(
				'slug'    => 'opsetu-shipping-tracking',
				'name'    => 'Opsetu Shipping & Tracking', // Product names are not translated.
				'version' => '1.0.6',
				'file'    => __FILE__,
				'parent'  => 'woocommerce',
				'woo'     => true,
			)
		);
	}
	return $p;
}

plugin();
add_action( 'init', __NAMESPACE__ . '\\setup', 1 );
add_action(
	'woocommerce_loaded',
	static function () {
		Shipment::init();
		Track_Page::init();
		Pincode::init();
	}
);

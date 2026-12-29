<?php
/**
 * Settings tabs (shared by Free and Pro).
 *
 * @package OpsetuShippingTracking
 */

namespace OpsetuShippingTracking;

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
function setup() {
	if ( ! did_action( 'woocommerce_loaded' ) ) {
		return; // WooCommerce is switched off: stay idle.
	}
	$p = plugin();
	$p->settings->tab(
		'tracking',
		__( 'Tracking', 'opsetu-shipping-tracking' ),
		array(
			array(
				'id'      => 'complete_on_ship',
				'type'    => 'checkbox',
				'label'   => __( 'Order status', 'opsetu-shipping-tracking' ),
				'text'    => __( 'Mark the order completed when a tracking number is added', 'opsetu-shipping-tracking' ),
				'default' => true,
				'help'    => __( 'The "order completed" email then tells the shopper the courier and tracking number. Tracking page: add the shortcode <code>[opsetu_track_order]</code> to any page.', 'opsetu-shipping-tracking' ),
			),
		)
	);
	$p->settings->tab(
		'pincode',
		__( 'Pincode check', 'opsetu-shipping-tracking' ),
		array(
			array(
				'id'      => 'product_check',
				'type'    => 'checkbox',
				'label'   => __( 'Product page', 'opsetu-shipping-tracking' ),
				'text'    => __( 'Show "Check delivery" under Add to cart', 'opsetu-shipping-tracking' ),
				'default' => true,
				'help'    => __( 'Or place it anywhere with <code>[opsetu_pincode_check]</code>.', 'opsetu-shipping-tracking' ),
			),
			array(
				'id'    => 'pins',
				'type'  => 'textarea',
				'label' => __( 'Pincodes you deliver to', 'opsetu-shipping-tracking' ),
				'help'  => __( 'Empty = all of India. One per line or comma separated; end with * for a range, for example <code>1100*</code>.', 'opsetu-shipping-tracking' ),
			),
			array(
				'id'    => 'blocked_pins',
				'type'  => 'textarea',
				'label' => __( 'Pincodes you do not deliver to', 'opsetu-shipping-tracking' ),
			),
			array(
				'id'      => 'days',
				'type'    => 'text',
				'label'   => __( 'Delivery time', 'opsetu-shipping-tracking' ),
				'default' => '3-5 days',
			),
			array(
				'id'    => 'no_message',
				'type'  => 'text',
				'label' => __( 'Message when you do not deliver', 'opsetu-shipping-tracking' ),
			),
			array(
				'id'    => 'show_cod',
				'type'  => 'checkbox',
				'label' => __( 'Cash on delivery', 'opsetu-shipping-tracking' ),
				'text'  => __( 'Say whether cash on delivery is available', 'opsetu-shipping-tracking' ),
			),
			array(
				'id'    => 'cod_pins',
				'type'  => 'textarea',
				'label' => __( 'COD pincodes', 'opsetu-shipping-tracking' ),
				'help'  => __( 'Empty = COD everywhere you deliver.', 'opsetu-shipping-tracking' ),
			),
		)
	);
	do_action( 'opsetu_shipping_tracking__tabs', $p );
	$p->settings->tab( 'log', __( 'Log', 'opsetu-shipping-tracking' ), array(), array( $p->log, 'render' ) );
}

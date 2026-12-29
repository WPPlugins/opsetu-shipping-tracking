<?php
/**
 * Shipments on orders: courier and AWB, shown to shoppers with a tracking link.
 *
 * @package OpsetuShippingTracking
 */

namespace OpsetuShippingTracking;

defined( 'ABSPATH' ) || exit;

/**
 * Courier list, the admin box, and where the tracking number shows.
 */
class Shipment {

	/**
	 * Couriers and their tracking pages ({awb} is replaced).
	 *
	 * @return array id => [ name, url ].
	 */
	public static function couriers() {
		return (array) apply_filters(
			'opsetu_shipping_tracking__couriers',
			array(
				'delhivery'  => array( 'Delhivery', 'https://www.delhivery.com/track-v2/package/{awb}' ),
				'bluedart'   => array( 'Blue Dart', 'https://www.bluedart.com/web/guest/trackdartresultthirdparty?trackFor=0&trackNo={awb}' ),
				'dtdc'       => array( 'DTDC', 'https://www.dtdc.in/trace.asp?strCnno={awb}' ),
				'xpressbees' => array( 'Xpressbees', 'https://www.xpressbees.com/shipment/tracking?awbNo={awb}' ),
				'ecom'       => array( 'Ecom Express', 'https://ecomexpress.in/tracking/?awb_field={awb}' ),
				'shadowfax'  => array( 'Shadowfax', 'https://tracker.shadowfax.in/#/track/{awb}' ),
				'ekart'      => array( 'Ekart', 'https://ekartlogistics.com/shipmenttrack/{awb}' ),
				'indiapost'  => array( 'India Post', 'https://www.indiapost.gov.in/_layouts/15/dop.portal.tracking/trackconsignment.aspx' ),
				'dhl'        => array( 'DHL', 'https://www.dhl.com/in-en/home/tracking.html?tracking-id={awb}' ),
				'fedex'      => array( 'FedEx', 'https://www.fedex.com/fedextrack/?trknbr={awb}' ),
				'other'      => array( __( 'Other courier', 'opsetu-shipping-tracking' ), '' ),
			)
		);
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'box' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save' ), 60 ); // After WooCommerce saves the status from the form (40).
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'customer_view' ), 5 );
		add_action( 'woocommerce_email_before_order_table', array( __CLASS__, 'email' ), 10, 3 );
	}

	/**
	 * Shipment of an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return array{courier: string, name: string, awb: string, url: string, date: int}
	 */
	public static function get( $order ) {
		$c   = (string) $order->get_meta( '_opsetu_courier' );
		$awb = (string) $order->get_meta( '_opsetu_awb' );
		$all = self::couriers();
		$url = (string) $order->get_meta( '_opsetu_track_url' );
		if ( '' === $url && $awb && isset( $all[ $c ] ) && $all[ $c ][1] ) {
			$url = str_replace( '{awb}', rawurlencode( $awb ), $all[ $c ][1] );
		}
		$name = isset( $all[ $c ] ) ? $all[ $c ][0] : $c;
		if ( 'other' === $c && $order->get_meta( '_opsetu_courier_name' ) ) {
			$name = (string) $order->get_meta( '_opsetu_courier_name' );
		}
		return array(
			'courier' => $c,
			'name'    => $name,
			'awb'     => $awb,
			'url'     => $url,
			'date'    => (int) $order->get_meta( '_opsetu_shipped' ),
		);
	}

	/**
	 * Save a shipment (used by the box and by Pro's courier booking).
	 *
	 * @param \WC_Order $order   Order.
	 * @param string    $courier Courier id.
	 * @param string    $awb     AWB / tracking number.
	 * @param string    $name    Courier name for "other".
	 * @param string    $url     Tracking address for "other".
	 */
	public static function set( $order, $courier, $awb, $name = '', $url = '' ) {
		$before = (string) $order->get_meta( '_opsetu_awb' );
		$order->update_meta_data( '_opsetu_courier', sanitize_key( $courier ) );
		$order->update_meta_data( '_opsetu_awb', preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $awb ) );
		$order->update_meta_data( '_opsetu_courier_name', sanitize_text_field( $name ) );
		$order->update_meta_data( '_opsetu_track_url', esc_url_raw( $url ) );
		if ( $awb && ! $order->get_meta( '_opsetu_shipped' ) ) {
			$order->update_meta_data( '_opsetu_shipped', time() );
		}
		$order->save();
		if ( $awb && $awb !== $before ) {
			$s = self::get( $order );
			/* translators: 1: courier, 2: tracking number */
			$order->add_order_note( sprintf( __( 'Shipped with %1$s, tracking number %2$s.', 'opsetu-shipping-tracking' ), $s['name'], $s['awb'] ), false );
			do_action( 'opsetu_shipping_tracking__shipped', $order, $s );
			if ( plugin()->settings->get( 'complete_on_ship' ) && $order->has_status( array( 'processing', 'on-hold' ) ) ) {
				$order->update_status( 'completed', __( 'Marked completed: shipment added.', 'opsetu-shipping-tracking' ) );
			}
		}
	}

	/**
	 * Box on the admin order screen.
	 */
	public static function box() {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box( 'opsetu-shipment', __( 'Shipment', 'opsetu-shipping-tracking' ), array( __CLASS__, 'render_box' ), $screen, 'side', 'high' );
	}

	/**
	 * The box (inside the order form; saved with the order).
	 *
	 * @param mixed $post_or_order Order or post.
	 */
	public static function render_box( $post_or_order ) {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}
		$s = self::get( $order );
		echo '<p><label for="opsetu-courier">' . esc_html__( 'Courier', 'opsetu-shipping-tracking' ) . '</label><br><select id="opsetu-courier" name="opsetu_courier" style="width:100%"><option value="">' . esc_html__( 'Choose', 'opsetu-shipping-tracking' ) . '</option>';
		foreach ( self::couriers() as $id => $c ) {
			echo '<option value="' . esc_attr( $id ) . '"' . selected( $s['courier'], $id, false ) . '>' . esc_html( $c[0] ) . '</option>';
		}
		echo '</select></p>';
		echo '<p><label for="opsetu-awb">' . esc_html__( 'Tracking number (AWB)', 'opsetu-shipping-tracking' ) . '</label><br><input type="text" id="opsetu-awb" name="opsetu_awb" value="' . esc_attr( $s['awb'] ) . '" style="width:100%" autocomplete="off"></p>';
		echo '<p><label for="opsetu-courier-name">' . esc_html__( 'Courier name and tracking address (other couriers)', 'opsetu-shipping-tracking' ) . '</label><br><input type="text" id="opsetu-courier-name" name="opsetu_courier_name" value="' . esc_attr( (string) $order->get_meta( '_opsetu_courier_name' ) ) . '" style="width:100%" placeholder="' . esc_attr__( 'Courier name', 'opsetu-shipping-tracking' ) . '"><input type="url" name="opsetu_track_url" value="' . esc_attr( (string) $order->get_meta( '_opsetu_track_url' ) ) . '" style="width:100%;margin-top:4px" placeholder="https://" aria-label="' . esc_attr__( 'Tracking address', 'opsetu-shipping-tracking' ) . '"></p>';
		if ( $s['url'] ) {
			echo '<p><a href="' . esc_url( $s['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open tracking', 'opsetu-shipping-tracking' ) . '</a></p>';
		}
		do_action( 'opsetu_shipping_tracking__box', $order );
	}

	/**
	 * Save from the order screen (WooCommerce checked its nonce and the user's rights).
	 *
	 * @param int $order_id Order id.
	 */
	public static function save( $order_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the order form.
		if ( ! isset( $_POST['opsetu_awb'] ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( $order ) {
			self::set(
				$order,
				isset( $_POST['opsetu_courier'] ) ? sanitize_key( wp_unslash( $_POST['opsetu_courier'] ) ) : '',
				sanitize_text_field( wp_unslash( $_POST['opsetu_awb'] ) ),
				isset( $_POST['opsetu_courier_name'] ) ? sanitize_text_field( wp_unslash( $_POST['opsetu_courier_name'] ) ) : '',
				isset( $_POST['opsetu_track_url'] ) ? esc_url_raw( wp_unslash( $_POST['opsetu_track_url'] ) ) : ''
			);
		}
		// phpcs:enable
	}

	/**
	 * Shipment block for shoppers.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function html( $order ) {
		$s = self::get( $order );
		if ( ! $s['awb'] ) {
			return '';
		}
		$h  = '<section class="opsetu-shipment" aria-labelledby="opsetu-shipment-h"><h2 id="opsetu-shipment-h">' . esc_html__( 'Shipment', 'opsetu-shipping-tracking' ) . '</h2><p>';
		$h .= esc_html( $s['name'] ) . ' &middot; ' . esc_html__( 'Tracking number', 'opsetu-shipping-tracking' ) . ': <strong>' . esc_html( $s['awb'] ) . '</strong>';
		if ( $s['url'] ) {
			$h .= '<br><a href="' . esc_url( $s['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Track your parcel', 'opsetu-shipping-tracking' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'opsetu-shipping-tracking' ) . '</span></a>';
		}
		$h .= Core\Html::kses( apply_filters( 'opsetu_shipping_tracking__customer_extra', '', $order ) ) . '</p></section>';
		return $h;
	}

	/**
	 * My Account order view and order-received page.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function customer_view( $order ) {
		echo wp_kses( self::html( $order ), Core\Html::allowed() );
	}

	/**
	 * Tracking in customer emails.
	 *
	 * @param \WC_Order $order         Order.
	 * @param bool      $sent_to_admin To admin.
	 * @param bool      $plain_text    Plain text email.
	 */
	public static function email( $order, $sent_to_admin, $plain_text ) {
		if ( $sent_to_admin || ! $order instanceof \WC_Order ) {
			return;
		}
		$s = self::get( $order );
		if ( ! $s['awb'] ) {
			return;
		}
		if ( $plain_text ) {
			echo esc_html( $s['name'] . ' - ' . $s['awb'] . ( $s['url'] ? ' - ' . $s['url'] : '' ) ) . "\n\n";
			return;
		}
		echo wp_kses( self::html( $order ), Core\Html::allowed() );
	}
}

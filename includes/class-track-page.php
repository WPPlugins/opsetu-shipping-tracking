<?php
/**
 * Order tracking page: [opsetu_track_order].
 *
 * @package OpsetuShippingTracking
 */

namespace OpsetuShippingTracking;

defined( 'ABSPATH' ) || exit;

/**
 * Shoppers look up an order with its number and their email or phone (no account needed).
 */
class Track_Page {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'opsetu_track_order', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Find an order by number and email or phone (last 10 digits).
	 *
	 * @param string $number  Order number.
	 * @param string $contact Email or phone.
	 * @return \WC_Order|null
	 */
	public static function find( $number, $contact ) {
		$id    = absint( preg_replace( '/\D/', '', (string) apply_filters( 'opsetu_shipping_tracking__order_id', $number ) ) );
		$order = $id ? wc_get_order( $id ) : null;
		if ( ! $order instanceof \WC_Order ) {
			return null;
		}
		$contact = trim( (string) $contact );
		if ( is_email( $contact ) ) {
			return hash_equals( strtolower( $order->get_billing_email() ), strtolower( $contact ) ) ? $order : null;
		}
		$a = substr( preg_replace( '/\D/', '', $order->get_billing_phone() ), -10 );
		$b = substr( preg_replace( '/\D/', '', $contact ), -10 );
		return strlen( $b ) === 10 && hash_equals( $a, $b ) ? $order : null;
	}

	/**
	 * Allow 10 lookups per 10 minutes per visitor.
	 *
	 * @return bool
	 */
	private static function allowed() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = plugin()->hook( 'rl_' . md5( $ip ) );
		$n   = (int) get_transient( $key );
		if ( $n >= 10 ) {
			return false;
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * The form and the result.
	 *
	 * @return string
	 */
	public static function shortcode() {
		wp_enqueue_style( 'opsetu-pincode' );
		$out = '';
		$num = '';
		$con = '';
		if ( isset( $_POST['opsetu_track_nonce'] ) ) {
			$num = isset( $_POST['order_number'] ) ? sanitize_text_field( wp_unslash( $_POST['order_number'] ) ) : '';
			$con = isset( $_POST['contact'] ) ? sanitize_text_field( wp_unslash( $_POST['contact'] ) ) : '';
			if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['opsetu_track_nonce'] ) ), 'opsetu_track' ) ) {
				$out = '<p class="opsetu-track__err" role="alert">' . esc_html__( 'The page was open too long. Please try again.', 'opsetu-shipping-tracking' ) . '</p>';
			} elseif ( ! self::allowed() ) {
				$out = '<p class="opsetu-track__err" role="alert">' . esc_html__( 'Too many tries. Please wait a few minutes.', 'opsetu-shipping-tracking' ) . '</p>';
			} else {
				$order = self::find( $num, $con );
				$out   = $order ? self::result( $order ) : '<p class="opsetu-track__err" role="alert">' . esc_html__( 'We could not find an order with these details. Check the order number and use the email or phone from the order.', 'opsetu-shipping-tracking' ) . '</p>';
			}
		}
		$f  = '<form method="post" class="opsetu-track" novalidate>' . wp_nonce_field( 'opsetu_track', 'opsetu_track_nonce', false, false );
		$f .= '<p><label for="opsetu-track-no">' . esc_html__( 'Order number', 'opsetu-shipping-tracking' ) . '</label><input type="text" id="opsetu-track-no" name="order_number" inputmode="numeric" autocomplete="off" required value="' . esc_attr( $num ) . '"></p>';
		$f .= '<p><label for="opsetu-track-contact">' . esc_html__( 'Email or phone used for the order', 'opsetu-shipping-tracking' ) . '</label><input type="text" id="opsetu-track-contact" name="contact" autocomplete="email" required value="' . esc_attr( $con ) . '"></p>';
		$f .= '<p><button type="submit" class="wp-element-button">' . esc_html__( 'Track order', 'opsetu-shipping-tracking' ) . '</button></p></form>';
		return Core\Html::kses( '<div class="opsetu-track-wrap">' . $f . '<div aria-live="polite">' . $out . '</div></div>' );
	}

	/**
	 * Order status and shipment.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function result( $order ) {
		$items = array();
		foreach ( $order->get_items() as $i ) {
			$items[] = esc_html( $i->get_name() . ' × ' . $i->get_quantity() );
		}
		/* translators: 1: order number, 2: status */
		$h  = '<div class="opsetu-track__result" role="status"><h2>' . esc_html( sprintf( __( 'Order %1$s: %2$s', 'opsetu-shipping-tracking' ), $order->get_order_number(), wc_get_order_status_name( $order->get_status() ) ) ) . '</h2>';
		$h .= '<p>' . esc_html__( 'Placed on', 'opsetu-shipping-tracking' ) . ' ' . esc_html( $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) ) : '' ) . '<br>' . implode( '<br>', $items ) . '</p>';
		$h .= Shipment::html( $order );
		if ( ! Shipment::get( $order )['awb'] ) {
			$h .= '<p>' . esc_html__( 'Not shipped yet. You will get the tracking number when it ships.', 'opsetu-shipping-tracking' ) . '</p>';
		}
		return $h . '</div>';
	}
}

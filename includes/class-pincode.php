<?php
/**
 * Pincode check on the product page: can we deliver here, how long it takes, is COD available.
 *
 * @package OpsetuShippingTracking
 */

namespace OpsetuShippingTracking;

defined( 'ABSPATH' ) || exit;

/**
 * Lists with ranges ("1100*"), a REST answer, and the small form under Add to cart.
 */
class Pincode {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'route' ) );
		add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'form' ) );
		add_shortcode( 'opsetu_pincode_check', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Pincodes from text (one per line or comma separated; "1100*" = every pincode starting 1100).
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	public static function parse( $text ) {
		$out = array();
		foreach ( preg_split( '/[\s,;]+/', (string) $text ) as $p ) {
			$p = preg_replace( '/[^0-9*]/', '', $p );
			if ( '' !== $p && '*' !== $p ) {
				$out[] = $p;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Whether a pincode is in a list.
	 *
	 * @param string   $pin   Pincode.
	 * @param string[] $codes List.
	 * @return bool
	 */
	public static function in( $pin, array $codes ) {
		foreach ( $codes as $c ) {
			if ( '*' === substr( $c, -1 ) ? 0 === strpos( $pin, substr( $c, 0, -1 ) ) : $pin === $c ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The answer for a pincode.
	 *
	 * @param string $pin Pincode.
	 * @return array{ok: bool, message: string, cod: bool|null, days: string}
	 */
	public static function check( $pin ) {
		$s   = plugin()->settings;
		$pin = preg_replace( '/\D/', '', (string) $pin );
		if ( ! preg_match( '/^[1-9]\d{5}$/', $pin ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Enter a 6-digit pincode.', 'opsetu-shipping-tracking' ),
				'cod'     => null,
				'days'    => '',
			);
		}
		$list = self::parse( $s->get( 'pins' ) );
		$ok   = ! $list || self::in( $pin, $list );
		if ( $ok && self::in( $pin, self::parse( $s->get( 'blocked_pins' ) ) ) ) {
			$ok = false;
		}
		if ( ! $ok ) {
			$msg = (string) $s->get( 'no_message' );
			return array(
				'ok'      => false,
				'message' => $msg ? $msg : __( 'Sorry, we do not deliver to this pincode yet.', 'opsetu-shipping-tracking' ),
				'cod'     => null,
				'days'    => '',
			);
		}
		$cod_list = self::parse( $s->get( 'cod_pins' ) );
		$cod      = $s->get( 'show_cod' ) ? ( ! $cod_list || self::in( $pin, $cod_list ) ) : null;
		$days     = (string) apply_filters( 'opsetu_shipping_tracking__days', (string) $s->get( 'days' ), $pin );
		/* translators: %s: delivery time, for example "3-5 days" */
		$msg = $days ? sprintf( __( 'Delivery to %1$s in %2$s.', 'opsetu-shipping-tracking' ), $pin, $days ) : sprintf( /* translators: %s: pincode */ __( 'We deliver to %s.', 'opsetu-shipping-tracking' ), $pin );
		return array(
			'ok'      => true,
			'message' => (string) apply_filters( 'opsetu_shipping_tracking__ok_message', $msg, $pin ),
			'cod'     => $cod,
			'days'    => $days,
		);
	}

	/**
	 * REST: GET /wp-json/<slug>/v1/pincode?pin=110017 (public; 30 checks per 10 minutes per visitor).
	 */
	public static function route() {
		register_rest_route(
			plugin()->slug . '/v1',
			'/pincode',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array( 'pin' => array( 'sanitize_callback' => 'sanitize_text_field' ) ),
				'callback'            => static function ( $req ) {
					$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
					$key = plugin()->hook( 'pc_' . md5( $ip ) );
					$n   = (int) get_transient( $key );
					if ( $n >= 30 ) {
						return new \WP_REST_Response(
							array(
								'ok'      => false,
								'message' => __( 'Too many checks. Please wait a few minutes.', 'opsetu-shipping-tracking' ),
							),
							429
						);
					}
					set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
					return Pincode::check( (string) $req['pin'] );
				},
			)
		);
	}

	/**
	 * Script on product pages (and pages with the shortcode).
	 */
	public static function assets() {
		wp_register_script( 'opsetu-pincode', plugin()->url( 'assets/pincode.js' ), array(), plugin()->version, array( 'strategy' => 'defer' ) );
		wp_register_style( 'opsetu-pincode', plugin()->url( 'assets/pincode.css' ), array(), plugin()->version );
		wp_add_inline_script( 'opsetu-pincode', 'window.opsetuPincode = ' . wp_json_encode( array( 'url' => rest_url( plugin()->slug . '/v1/pincode' ) ) ) . ';', 'before' );
		if ( function_exists( 'is_product' ) && is_product() && plugin()->settings->get( 'product_check' ) ) {
			wp_enqueue_script( 'opsetu-pincode' );
			wp_enqueue_style( 'opsetu-pincode' );
		}
	}

	/**
	 * The form.
	 *
	 * @return string
	 */
	public static function html() {
		wp_enqueue_script( 'opsetu-pincode' );
		wp_enqueue_style( 'opsetu-pincode' );
		$id = 'opsetu-pin-' . wp_rand( 1000, 9999 );
		return '<form class="opsetu-pin" data-opsetu-pin novalidate data-bad="' . esc_attr__( 'Enter a 6-digit pincode.', 'opsetu-shipping-tracking' ) . '" data-cod="' . esc_attr__( 'Cash on delivery available.', 'opsetu-shipping-tracking' ) . '" data-nocod="' . esc_attr__( 'Pay online for this pincode.', 'opsetu-shipping-tracking' ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html__( 'Check delivery', 'opsetu-shipping-tracking' ) . '</label><div class="opsetu-pin__row"><input type="text" id="' . esc_attr( $id ) . '" name="pin" inputmode="numeric" maxlength="6" autocomplete="postal-code" placeholder="' . esc_attr__( 'Pincode', 'opsetu-shipping-tracking' ) . '"><button type="submit" class="wp-element-button">' . esc_html__( 'Check', 'opsetu-shipping-tracking' ) . '</button></div><p class="opsetu-pin__out" role="status" aria-live="polite"></p></form>';
	}

	/**
	 * Under Add to cart.
	 */
	public static function form() {
		if ( plugin()->settings->get( 'product_check' ) ) {
			echo wp_kses( self::html(), Core\Html::allowed() );
		}
	}

	/**
	 * Shortcode [opsetu_pincode_check].
	 *
	 * @return string
	 */
	public static function shortcode() {
		return Core\Html::kses( self::html() );
	}
}

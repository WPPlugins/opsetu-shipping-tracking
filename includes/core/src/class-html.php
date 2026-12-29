<?php
/**
 * Allowed HTML for the storefront and admin widgets the plugins build, so every echo is escaped with wp_kses() at output.
 *
 * @package OpsetuShippingTracking\Core
 */

namespace OpsetuShippingTracking\Core;

defined( 'ABSPATH' ) || exit;

/**
 * The tags and attributes our own markup uses: everything wp_kses_post() allows, plus forms, buttons, small SVG icons and ARIA states.
 */
class Html {

	/**
	 * Cached list.
	 *
	 * @var array|null
	 */
	private static $allowed = null;

	/**
	 * Allowed tags for wp_kses().
	 *
	 * @return array
	 */
	public static function allowed() {
		if ( null !== self::$allowed ) {
			return self::$allowed;
		}
		$global = array(
			'id'               => true,
			'class'            => true,
			'style'            => true,
			'title'            => true,
			'role'             => true,
			'hidden'           => true,
			'tabindex'         => true,
			'lang'             => true,
			'dir'              => true,
			'data-*'           => true,
			'aria-label'       => true,
			'aria-labelledby'  => true,
			'aria-describedby' => true,
			'aria-hidden'      => true,
			'aria-live'        => true,
			'aria-atomic'      => true,
			'aria-busy'        => true,
			'aria-pressed'     => true,
			'aria-expanded'    => true,
			'aria-controls'    => true,
			'aria-current'     => true,
			'aria-invalid'     => true,
			'aria-required'    => true,
			'aria-checked'     => true,
			'aria-selected'    => true,
			'aria-valuenow'    => true,
			'aria-valuemin'    => true,
			'aria-valuemax'    => true,
			'aria-modal'       => true,
		);
		$field  = array(
			'name'         => true,
			'value'        => true,
			'disabled'     => true,
			'required'     => true,
			'readonly'     => true,
			'placeholder'  => true,
			'autocomplete' => true,
			'form'         => true,
		);
		$tags   = array(
			'form'     => array(
				'action'     => true,
				'method'     => true,
				'novalidate' => true,
			),
			'input'    => $field + array(
				'type'      => true,
				'checked'   => true,
				'min'       => true,
				'max'       => true,
				'step'      => true,
				'pattern'   => true,
				'maxlength' => true,
				'minlength' => true,
				'inputmode' => true,
				'size'      => true,
				'accept'    => true,
				'multiple'  => true,
			),
			'select'   => $field + array( 'multiple' => true ),
			'option'   => array(
				'value'    => true,
				'selected' => true,
				'disabled' => true,
			),
			'optgroup' => array( 'label' => true ),
			'textarea' => $field + array(
				'rows'      => true,
				'cols'      => true,
				'maxlength' => true,
			),
			'label'    => array( 'for' => true ),
			'fieldset' => array(),
			'legend'   => array(),
			'button'   => $field + array( 'type' => true ),
			'output'   => array( 'for' => true ),
			'svg'      => array(
				'xmlns'     => true,
				'viewbox'   => true,
				'width'     => true,
				'height'    => true,
				'fill'      => true,
				'focusable' => true,
			),
			'path'     => array(
				'd'               => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'fill-rule'       => true,
				'clip-rule'       => true,
			),
			'circle'   => array(
				'cx'           => true,
				'cy'           => true,
				'r'            => true,
				'fill'         => true,
				'stroke'       => true,
				'stroke-width' => true,
			),
			'g'        => array( 'fill' => true ),
			'bdi'      => array(),
		);
		$all    = wp_kses_allowed_html( 'post' );
		foreach ( $tags as $tag => $attrs ) {
			$all[ $tag ] = isset( $all[ $tag ] ) ? array_merge( $all[ $tag ], $attrs ) : $attrs;
		}
		foreach ( $all as $tag => $attrs ) {
			$all[ $tag ] = array_merge( is_array( $attrs ) ? $attrs : array(), $global );
		}
		self::$allowed = $all;
		return $all;
	}

	/**
	 * Escape HTML that the plugin built or a filter returned, keeping only the allowed tags above.
	 * Use it on every shortcode and filter return value, and on filter output added to our own markup.
	 *
	 * @param mixed $html      HTML.
	 * @param array $protocols Extra URL protocols, for example array( 'data' ) for images inside a PDF.
	 * @return string
	 */
	public static function kses( $html, array $protocols = array() ) {
		return wp_kses( (string) $html, self::allowed(), $protocols ? array_merge( wp_allowed_protocols(), $protocols ) : array() );
	}
}

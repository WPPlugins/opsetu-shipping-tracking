<?php
/**
 * Opsetu shared core: settings screen built from a field list.
 *
 * @package OpsetuShippingTracking\Core
 */

namespace OpsetuShippingTracking\Core;

defined( 'ABSPATH' ) || exit;

/**
 * One settings page with tabs. Fields are declared as arrays; values are kept in one option.
 * Secrets are never printed back into the page.
 */
class Settings {

	/**
	 * Owning plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Admin menu parent.
	 *
	 * @var string
	 */
	private $parent;

	/**
	 * Tabs: id => [ 'label' => string, 'fields' => array, 'render' => callable|null ].
	 *
	 * @var array
	 */
	private $tabs = array();

	/**
	 * Set up.
	 *
	 * @param Plugin $plugin Owning plugin.
	 * @param string $menu_parent Menu parent slug.
	 */
	public function __construct( Plugin $plugin, $menu_parent ) {
		$this->plugin = $plugin;
		$this->parent = $menu_parent;
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Add a tab.
	 *
	 * @param string        $id     Tab id.
	 * @param string        $label  Tab label.
	 * @param array         $fields Field definitions: id, type (text, email, url, number, textarea, checkbox, select, secret), label, help, default, options, min, max.
	 * @param callable|null $render Optional custom renderer for the tab (no form).
	 */
	public function tab( $id, $label, array $fields = array(), $render = null ) {
		$this->tabs[ $id ] = array(
			'label'  => $label,
			'fields' => $fields,
			'render' => $render,
		);
	}

	/**
	 * Option name that holds all values.
	 *
	 * @return string
	 */
	public function option() {
		return $this->plugin->hook( 'settings' );
	}

	/**
	 * Page slug.
	 *
	 * @return string
	 */
	public function page() {
		return $this->plugin->slug;
	}

	/**
	 * Settings page URL.
	 *
	 * @param string $tab Tab id.
	 * @return string
	 */
	public function url( $tab = '' ) {
		$base = 'woocommerce' === $this->parent ? admin_url( 'admin.php' ) : admin_url( $this->parent );
		return add_query_arg(
			array_filter(
				array(
					'page' => $this->page(),
					'tab'  => $tab,
				)
			),
			$base
		);
	}

	/**
	 * A saved value, or its default.
	 *
	 * @param string $key Field id.
	 * @return mixed
	 */
	public function get( $key ) {
		$all = get_option( $this->option(), array() );
		if ( is_array( $all ) && array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		foreach ( $this->tabs as $tab ) {
			foreach ( $tab['fields'] as $f ) {
				if ( $f['id'] === $key ) {
					return isset( $f['default'] ) ? $f['default'] : '';
				}
			}
		}
		return '';
	}

	/**
	 * Admin menu entry.
	 */
	public function menu() {
		if ( 'woocommerce' === $this->parent && ! class_exists( 'WooCommerce' ) ) {
			$this->parent = 'options-general.php';
		}
		add_submenu_page( $this->parent, $this->plugin->name, $this->plugin->name, 'manage_options', $this->page(), array( $this, 'render' ) );
	}

	/**
	 * Register the option with its sanitizer.
	 */
	public function register() {
		register_setting(
			$this->page(),
			$this->option(),
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Styles for our own screen only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, $this->page() ) ) {
			return;
		}
		wp_enqueue_style( $this->page() . '-core', $this->plugin->url( 'includes/core/assets/admin.css' ), array(), $this->plugin->version );
	}

	/**
	 * Current tab id.
	 *
	 * @return string
	 */
	private function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		return isset( $this->tabs[ $tab ] ) ? $tab : (string) array_key_first( $this->tabs );
	}

	/**
	 * Clean submitted values. A save from the settings screen carries a tab marker and only that tab's fields change.
	 * Any other save (a second pass when WordPress first adds the option, update_option() calls, the REST API, WP-CLI)
	 * cleans every known field it contains and drops keys no field defines. Running this twice gives the same result.
	 *
	 * @param mixed $input Submitted values.
	 * @return array
	 */
	public function sanitize( $input ) {
		$old   = get_option( $this->option(), array() );
		$old   = is_array( $old ) ? $old : array();
		$input = is_array( $input ) ? $input : array();
		if ( ! isset( $input['_tab'] ) ) {
			$clean = array();
			foreach ( $this->tabs as $tab ) {
				foreach ( $tab['fields'] as $f ) {
					if ( array_key_exists( $f['id'], $old ) ) {
						$clean[ $f['id'] ] = $old[ $f['id'] ];
					}
					if ( array_key_exists( $f['id'], $input ) ) {
						$this->clean_field( $f, $input[ $f['id'] ], $input, $clean );
					}
				}
			}
			return $clean;
		}
		$tab = sanitize_key( $input['_tab'] );
		if ( ! isset( $this->tabs[ $tab ] ) ) {
			return $old;
		}
		set_transient( $this->plugin->hook( 'saved_' . get_current_user_id() ), 1, 60 );
		foreach ( $this->tabs[ $tab ]['fields'] as $f ) {
			$raw = isset( $input[ $f['id'] ] ) ? wp_unslash( $input[ $f['id'] ] ) : null;
			$this->clean_field( $f, $raw, $input, $old );
		}
		return $old;
	}

	/**
	 * Clean one field's value into $out.
	 *
	 * @param array $f     Field definition.
	 * @param mixed $raw   Submitted value (null when the field was not sent).
	 * @param array $input All submitted values (for a secret's clear box).
	 * @param array $out   Values being built.
	 */
	private function clean_field( array $f, $raw, array $input, array &$out ) {
		$id  = $f['id'];
		$raw = is_scalar( $raw ) || null === $raw ? $raw : '';
		switch ( $f['type'] ) {
			case 'checkbox':
				$out[ $id ] = ! empty( $raw );
				break;
			case 'number':
				$n = is_numeric( $raw ) ? 0 + $raw : ( isset( $f['default'] ) ? $f['default'] : 0 );
				if ( isset( $f['min'] ) ) {
					$n = max( $f['min'], $n );
				}
				if ( isset( $f['max'] ) ) {
					$n = min( $f['max'], $n );
				}
				$out[ $id ] = $n;
				break;
			case 'email':
				$out[ $id ] = sanitize_email( (string) $raw );
				break;
			case 'url':
				$out[ $id ] = esc_url_raw( (string) $raw );
				break;
			case 'textarea':
				$out[ $id ] = sanitize_textarea_field( (string) $raw );
				break;
			case 'select':
				$out[ $id ] = isset( $f['options'][ (string) $raw ] ) ? (string) $raw : ( isset( $f['default'] ) ? $f['default'] : '' );
				break;
			case 'secret':
				if ( null !== $raw && '' !== trim( (string) $raw ) ) {
					$out[ $id ] = empty( $f['multiline'] ) ? sanitize_text_field( (string) $raw ) : sanitize_textarea_field( (string) $raw );
				} elseif ( ! empty( $input[ $id . '__clear' ] ) ) {
					$out[ $id ] = '';
				}
				break;
			default:
				$out[ $id ] = sanitize_text_field( (string) $raw );
		}
	}

	/**
	 * The settings page.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$current = $this->current_tab();
		echo '<div class="wrap opsetu-wrap"><h1>' . esc_html( $this->plugin->name ) . '</h1>';
		if ( count( $this->tabs ) > 1 ) {
			echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Settings sections', 'opsetu-shipping-tracking' ) . '">';
			foreach ( $this->tabs as $id => $tab ) {
				printf(
					'<a href="%1$s" class="nav-tab%2$s"%3$s>%4$s</a>',
					esc_url( $this->url( $id ) ),
					$id === $current ? ' nav-tab-active' : '',
					$id === $current ? ' aria-current="page"' : '',
					esc_html( $tab['label'] )
				);
			}
			echo '</nav>';
		}
		// WordPress prints "Settings saved." itself on pages under the Settings menu.
		$saved_now = (bool) get_transient( $this->plugin->hook( 'saved_' . get_current_user_id() ) );
		if ( $saved_now ) {
			delete_transient( $this->plugin->hook( 'saved_' . get_current_user_id() ) );
		}
		if ( $saved_now && 'options-general.php' !== $this->parent ) {
			add_settings_error( $this->option(), 'saved', __( 'Settings saved.', 'opsetu-shipping-tracking' ), 'success' );
		}
		settings_errors( $this->option() );
		$tab = $this->tabs[ $current ];
		if ( $tab['render'] ) {
			call_user_func( $tab['render'] );
		}
		if ( $tab['fields'] ) {
			echo '<form method="post" action="options.php" class="opsetu-form">';
			settings_fields( $this->page() );
			printf( '<input type="hidden" name="%s[_tab]" value="%s">', esc_attr( $this->option() ), esc_attr( $current ) );
			echo '<table class="form-table" role="presentation"><tbody>';
			foreach ( $tab['fields'] as $f ) {
				$this->field( $f );
			}
			echo '</tbody></table>';
			submit_button();
			echo '</form>';
		}
		echo '</div>';
	}

	/**
	 * Form tags and attributes the settings fields may print, for wp_kses().
	 *
	 * @return array
	 */
	private static function form_html() {
		$common = array(
			'id'               => true,
			'name'             => true,
			'class'            => true,
			'aria-describedby' => true,
			'placeholder'      => true,
			'autocomplete'     => true,
			'spellcheck'       => true,
		);
		return array(
			'label'    => array( 'for' => true ),
			'br'       => array(),
			'input'    => $common + array(
				'type'    => true,
				'value'   => true,
				'checked' => true,
				'min'     => true,
				'max'     => true,
				'step'    => true,
			),
			'textarea' => $common + array( 'rows' => true ),
			'select'   => $common,
			'option'   => array(
				'value'    => true,
				'selected' => true,
			),
		);
	}

	/**
	 * One field row.
	 *
	 * @param array $f Field definition.
	 */
	private function field( array $f ) {
		$id    = $this->page() . '-' . $f['id'];
		$name  = $this->option() . '[' . $f['id'] . ']';
		$value = $this->get( $f['id'] );
		$help  = isset( $f['help'] ) ? $f['help'] : '';
		$desc  = $help ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '';
		echo '<tr><th scope="row">';
		if ( 'checkbox' !== $f['type'] ) {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label>';
		} else {
			echo esc_html( $f['label'] );
		}
		echo '</th><td>';
		$html = '';
		switch ( $f['type'] ) {
			case 'checkbox':
				$html = sprintf( '<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s%4$s> %5$s</label>', esc_attr( $id ), esc_attr( $name ), checked( ! empty( $value ), true, false ), $desc, esc_html( isset( $f['text'] ) ? $f['text'] : $f['label'] ) );
				break;
			case 'textarea':
				$html = sprintf( '<textarea id="%1$s" name="%2$s" rows="5" class="large-text"%3$s>%4$s</textarea>', esc_attr( $id ), esc_attr( $name ), $desc, esc_textarea( (string) $value ) );
				break;
			case 'select':
				$html = sprintf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $name ), $desc );
				foreach ( $f['options'] as $k => $label ) {
					$html .= sprintf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $k ), selected( (string) $value, (string) $k, false ), esc_html( $label ) );
				}
				$html .= '</select>';
				break;
			case 'secret':
				if ( ! empty( $f['multiline'] ) ) {
					$html = sprintf( '<textarea id="%1$s" name="%2$s" rows="5" class="large-text code" autocomplete="off" spellcheck="false" placeholder="%3$s"%4$s></textarea>', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ? __( 'Saved. Paste a new value to replace it.', 'opsetu-shipping-tracking' ) : '' ), $desc );
				} else {
					$html = sprintf( '<input type="password" id="%1$s" name="%2$s" value="" autocomplete="new-password" class="regular-text" placeholder="%3$s"%4$s>', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ? __( 'Saved. Type a new value to replace it.', 'opsetu-shipping-tracking' ) : '' ), $desc );
				}
				if ( $value ) {
					$html .= sprintf( '<br><label><input type="checkbox" name="%1$s" value="1"> %2$s</label>', esc_attr( $this->option() . '[' . $f['id'] . '__clear]' ), esc_html__( 'Remove the saved value', 'opsetu-shipping-tracking' ) );
				}
				break;
			default:
				$type = in_array( $f['type'], array( 'email', 'url', 'number' ), true ) ? $f['type'] : 'text';
				$more = '';
				foreach ( array( 'min', 'max', 'step' ) as $a ) {
					if ( isset( $f[ $a ] ) ) {
						$more .= ' ' . $a . '="' . esc_attr( $f[ $a ] ) . '"';
					}
				}
				$html = sprintf( '<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="%5$s"%6$s%7$s>', esc_attr( $type ), esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), 'number' === $type ? 'small-text' : 'regular-text', $more, $desc );
		}
		echo wp_kses( $html, self::form_html() );
		if ( $help ) {
			echo '<p class="description" id="' . esc_attr( $id . '-help' ) . '">' . wp_kses(
				$help,
				array(
					'a'    => array( 'href' => true ),
					'code' => array(),
				)
			) . '</p>';
		}
		echo '</td></tr>';
	}
}

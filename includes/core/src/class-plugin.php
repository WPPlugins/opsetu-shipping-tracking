<?php
/**
 * Opsetu shared core: plugin bootstrap.
 *
 * Copied into every Opsetu plugin under its own namespace by tools/build.py, so two Opsetu
 * plugins with different core versions never clash.
 *
 * @package OpsetuShippingTracking\Core
 */

namespace OpsetuShippingTracking\Core;

defined( 'ABSPATH' ) || exit;

/**
 * One plugin: its identity, settings screen, background jobs, log and privacy tools.
 */
class Plugin {

	/**
	 * Plugin slug, also the text domain and the prefix of options, hooks and tables.
	 *
	 * @var string
	 */
	public $slug;

	/**
	 * Plugin name shown to merchants.
	 *
	 * @var string
	 */
	public $name;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	public $version;

	/**
	 * Main plugin file.
	 *
	 * @var string
	 */
	public $file;

	/**
	 * Settings screen.
	 *
	 * @var Settings
	 */
	public $settings;

	/**
	 * Background jobs.
	 *
	 * @var Jobs
	 */
	public $jobs;

	/**
	 * Activity log.
	 *
	 * @var Log
	 */
	public $log;

	/**
	 * Personal data exporter and eraser.
	 *
	 * @var Privacy
	 */
	public $privacy;

	/**
	 * Licence and updates (Pro builds only; null in Free builds).
	 *
	 * @var Licence|null
	 */
	public $licence = null;

	/**
	 * Set up a plugin.
	 *
	 * Arguments: slug (also the text domain and prefix), name (product name, not translated), version,
	 * file (__FILE__), parent ('woocommerce' or 'options-general.php'), woo (declares HPOS and blocks support),
	 * product (licence server product slug, Pro builds).
	 *
	 * @param array $args Plugin arguments.
	 */
	public function __construct( array $args ) {
		$this->slug    = $args['slug'];
		$this->name    = $args['name'];
		$this->version = $args['version'];
		$this->file    = $args['file'];

		$this->log      = new Log( $this );
		$this->jobs     = new Jobs( $this );
		$this->settings = new Settings( $this, isset( $args['parent'] ) ? $args['parent'] : 'options-general.php' );
		$this->privacy  = new Privacy( $this );
		if ( class_exists( __NAMESPACE__ . '\\Licence' ) && ! empty( $args['product'] ) ) {
			$this->licence = new Licence( $this, $args['product'] );
		}

		register_activation_hook( $this->file, array( $this, 'activate' ) );
		register_deactivation_hook( $this->file, array( $this, 'deactivate' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( $this->file ), array( $this, 'action_links' ) );

		if ( ! empty( $args['woo'] ) ) {
			add_action( 'before_woocommerce_init', array( $this, 'declare_woo_support' ) );
		}
	}

	/**
	 * On activation: tables and scheduled jobs.
	 */
	public function activate() {
		$this->log->install();
		do_action( $this->hook( 'activated' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- the name starts with this plugin's prefix.
	}

	/**
	 * On deactivation: stop scheduled jobs (data stays until uninstall).
	 */
	public function deactivate() {
		$this->jobs->unschedule_all();
	}

	/**
	 * WooCommerce: works with order storage in custom tables (HPOS) and the Cart and Checkout blocks.
	 */
	public function declare_woo_support() {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $this->file, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', $this->file, true );
		}
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( $this->settings->url() ) . '">' . esc_html__( 'Settings', 'opsetu-shipping-tracking' ) . '</a>' );
		return $links;
	}

	/**
	 * A hook, option or table name with this plugin's prefix.
	 *
	 * @param string $name Short name.
	 * @return string
	 */
	public function hook( $name ) {
		// Double underscore: "x__" never matches the names of a plugin "x-pro" ("x_pro__").
		return str_replace( '-', '_', $this->slug ) . '__' . $name;
	}

	/**
	 * URL of a file inside the plugin.
	 *
	 * @param string $path Path inside the plugin folder.
	 * @return string
	 */
	public function url( $path ) {
		return plugins_url( $path, $this->file );
	}

	/**
	 * Remove everything this plugin stored. Call from uninstall.php.
	 *
	 * @param string[] $extra_options More option names to delete.
	 */
	public function uninstall( array $extra_options = array() ) {
		global $wpdb;
		$this->jobs->unschedule_all();
		$this->log->uninstall();
		delete_option( $this->settings->option() );
		foreach ( $extra_options as $name ) {
			delete_option( $name );
		}
		if ( $this->licence ) {
			$this->licence->forget();
		}
		$like = $wpdb->esc_like( $this->hook( '' ) ) . '%';
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", '_transient_' . $like, '_transient_timeout_' . $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

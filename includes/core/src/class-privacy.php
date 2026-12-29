<?php
/**
 * Opsetu shared core: personal data exporter and eraser.
 *
 * @package OpsetuShippingTracking\Core
 */

namespace OpsetuShippingTracking\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks a plugin's own personal data into Tools > Export / Erase Personal Data,
 * and adds its text to the privacy policy guide.
 */
class Privacy {

	/**
	 * Owning plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Callable( string $email, int $page ): array{data: array, done: bool }.
	 *
	 * @var callable|null
	 */
	private $exporter = null;

	/**
	 * Callable( string $email, int $page ): array{items_removed: int, items_retained: int, messages: array, done: bool }.
	 *
	 * @var callable|null
	 */
	private $eraser = null;

	/**
	 * Suggested privacy policy text.
	 *
	 * @var string
	 */
	private $policy = '';

	/**
	 * Set up.
	 *
	 * @param Plugin $plugin Owning plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'add_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'add_eraser' ) );
		add_action( 'admin_init', array( $this, 'add_policy' ) );
	}

	/**
	 * Declare what the plugin stores about a person.
	 *
	 * @param callable|null $exporter Exporter callback.
	 * @param callable|null $eraser   Eraser callback.
	 * @param string        $policy   Privacy policy text (HTML allowed: p, strong, em, a).
	 */
	public function register( $exporter, $eraser, $policy = '' ) {
		$this->exporter = $exporter;
		$this->eraser   = $eraser;
		$this->policy   = $policy;
	}

	/**
	 * Add our exporter.
	 *
	 * @param array $items Exporters.
	 * @return array
	 */
	public function add_exporter( $items ) {
		if ( $this->exporter ) {
			$items[ $this->plugin->slug ] = array(
				'exporter_friendly_name' => $this->plugin->name,
				'callback'               => $this->exporter,
			);
		}
		return $items;
	}

	/**
	 * Add our eraser.
	 *
	 * @param array $items Erasers.
	 * @return array
	 */
	public function add_eraser( $items ) {
		if ( $this->eraser ) {
			$items[ $this->plugin->slug ] = array(
				'eraser_friendly_name' => $this->plugin->name,
				'callback'             => $this->eraser,
			);
		}
		return $items;
	}

	/**
	 * Suggested text in Settings > Privacy > Policy guide.
	 */
	public function add_policy() {
		if ( $this->policy && function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( $this->plugin->name, wp_kses_post( $this->policy ) );
		}
	}
}

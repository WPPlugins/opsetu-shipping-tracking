<?php
/**
 * Opsetu shared core: background jobs.
 *
 * @package OpsetuShippingTracking\Core
 */

namespace OpsetuShippingTracking\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Background work through Action Scheduler (bundled with WooCommerce), or WP-Cron when it is not there.
 * Jobs run on the merchant's own server.
 */
class Jobs {

	/**
	 * Owning plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Set up.
	 *
	 * @param Plugin $plugin Owning plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Action Scheduler group for this plugin.
	 *
	 * @return string
	 */
	public function group() {
		return $this->plugin->slug;
	}

	/**
	 * Whether Action Scheduler is loaded.
	 *
	 * @return bool
	 */
	public function has_scheduler() {
		return function_exists( 'as_enqueue_async_action' ) && function_exists( 'as_schedule_recurring_action' );
	}

	/**
	 * Run a hook soon, in the background.
	 *
	 * @param string $hook Short hook name (prefixed with the plugin's prefix).
	 * @param array  $args Arguments (must be JSON-safe).
	 */
	public function soon( $hook, array $args = array() ) {
		$full = $this->plugin->hook( $hook );
		if ( $this->has_scheduler() ) {
			as_enqueue_async_action( $full, $args, $this->group() );
		} else {
			wp_schedule_single_event( time() + 5, $full, $args );
		}
	}

	/**
	 * Run a hook every $seconds, from now. Does nothing when it is already scheduled.
	 *
	 * @param string $hook    Short hook name.
	 * @param int    $seconds Interval (at least 60).
	 */
	public function every( $hook, $seconds ) {
		$full    = $this->plugin->hook( $hook );
		$seconds = max( 60, (int) $seconds );
		if ( $this->has_scheduler() ) {
			if ( ! as_has_scheduled_action( $full, array(), $this->group() ) ) {
				as_schedule_recurring_action( time() + 60, $seconds, $full, array(), $this->group() );
			}
			return;
		}
		$schedule = $this->cron_schedule( $seconds );
		if ( ! wp_next_scheduled( $full ) ) {
			wp_schedule_event( time() + 60, $schedule, $full );
		}
	}

	/**
	 * A WP-Cron schedule for an interval.
	 *
	 * @param int $seconds Interval.
	 * @return string Schedule name.
	 */
	private function cron_schedule( $seconds ) {
		$name = 'opsetu_every_' . $seconds;
		add_filter(
			'cron_schedules', // phpcs:ignore WordPress.WP.CronInterval -- interval is at least 60 seconds.
			static function ( $s ) use ( $name, $seconds ) {
				$s[ $name ] = array(
					'interval' => $seconds,
					/* translators: %d: number of seconds */
					'display'  => sprintf( __( 'Every %d seconds', 'opsetu-shipping-tracking' ), $seconds ),
				);
				return $s;
			}
		);
		return $name;
	}

	/**
	 * Stop every scheduled job of this plugin.
	 */
	public function unschedule_all() {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( '', array(), $this->group() );
		}
		$prefix = $this->plugin->hook( '' );
		foreach ( (array) _get_cron_array() as $events ) {
			foreach ( array_keys( (array) $events ) as $hook ) {
				if ( 0 === strpos( $hook, $prefix ) ) {
					wp_clear_scheduled_hook( $hook );
				}
			}
		}
	}
}

<?php
/**
 * Opsetu shared core: activity log.
 *
 * @package OpsetuShippingTracking\Core
 */

namespace OpsetuShippingTracking\Core;

defined( 'ABSPATH' ) || exit;

/**
 * A small log table per plugin (what happened, never personal data), kept for 30 days,
 * with a "Log" tab the merchant can read.
 */
class Log {

	const KEEP_DAYS = 30;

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
		add_action( $plugin->hook( 'log_cleanup' ), array( $this, 'cleanup' ) );
		add_action( 'init', array( $this, 'maybe_install' ) );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public function table() {
		global $wpdb;
		return $wpdb->prefix . $this->plugin->hook( 'log' );
	}

	/**
	 * Create or update the table, and the daily clean-up.
	 */
	public function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$this->table()} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			level varchar(10) NOT NULL,
			message text NOT NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) $charset;"
		);
		update_option( $this->plugin->hook( 'log_db' ), $this->plugin->version, false );
		$this->plugin->jobs->every( 'log_cleanup', DAY_IN_SECONDS );
	}

	/**
	 * Install after an update (activation hooks do not run on updates).
	 */
	public function maybe_install() {
		if ( get_option( $this->plugin->hook( 'log_db' ) ) !== $this->plugin->version ) {
			$this->install();
		}
	}

	/**
	 * Add a line. Keep personal data out of messages.
	 *
	 * @param string $message What happened.
	 * @param string $level   info, warning or error.
	 */
	public function add( $message, $level = 'info' ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- own table.
			$this->table(),
			array(
				'created_at' => current_time( 'mysql', true ),
				'level'      => in_array( $level, array( 'info', 'warning', 'error' ), true ) ? $level : 'info',
				'message'    => substr( wp_strip_all_tags( (string) $message ), 0, 2000 ),
			),
			array( '%s', '%s', '%s' )
		);
	}

	/**
	 * Latest lines.
	 *
	 * @param int $limit Number of lines.
	 * @return array
	 */
	public function latest( $limit = 100 ) {
		global $wpdb;
		$table = esc_sql( $this->table() );
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT created_at, level, message FROM {$table} ORDER BY id DESC LIMIT %d", absint( $limit ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
	}

	/**
	 * Delete lines older than KEEP_DAYS.
	 */
	public function cleanup() {
		global $wpdb;
		$table = esc_sql( $this->table() );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", gmdate( 'Y-m-d H:i:s', time() - self::KEEP_DAYS * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
	}

	/**
	 * Drop the table (uninstall).
	 */
	public function uninstall() {
		global $wpdb;
		$wpdb->query( "DROP TABLE IF EXISTS {$this->table()}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- own table.
		delete_option( $this->plugin->hook( 'log_db' ) );
	}

	/**
	 * The "Log" tab.
	 */
	public function render() {
		$rows = $this->latest();
		/* translators: %d: number of days */
		echo '<p>' . esc_html( sprintf( __( 'What this plugin did, newest first. Lines are kept for %d days.', 'opsetu-shipping-tracking' ), self::KEEP_DAYS ) ) . '</p>';
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'Nothing yet.', 'opsetu-shipping-tracking' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><caption class="screen-reader-text">' . esc_html__( 'Log', 'opsetu-shipping-tracking' ) . '</caption><thead><tr><th scope="col">' . esc_html__( 'Time (UTC)', 'opsetu-shipping-tracking' ) . '</th><th scope="col">' . esc_html__( 'Level', 'opsetu-shipping-tracking' ) . '</th><th scope="col">' . esc_html__( 'Message', 'opsetu-shipping-tracking' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			printf( '<tr><td>%1$s</td><td>%2$s</td><td>%3$s</td></tr>', esc_html( $r['created_at'] ), esc_html( $r['level'] ), esc_html( $r['message'] ) );
		}
		echo '</tbody></table>';
	}
}

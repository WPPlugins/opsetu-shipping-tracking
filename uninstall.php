<?php
/**
 * Uninstall: remove settings and log. Tracking numbers stay on the orders.
 *
 * @package OpsetuShippingTracking
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/opsetu-shipping-tracking.php';
if ( function_exists( '\OpsetuShippingTracking\plugin' ) ) {
	\OpsetuShippingTracking\plugin()->uninstall();
}

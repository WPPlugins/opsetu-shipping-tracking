<?php
/**
 * Opsetu shared core loader. Built into each plugin at includes/core/ under the plugin's own namespace.
 *
 * @package OpsetuShippingTracking\Core
 */

namespace OpsetuShippingTracking\Core;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/src/class-html.php';
require_once __DIR__ . '/src/class-log.php';
require_once __DIR__ . '/src/class-jobs.php';
require_once __DIR__ . '/src/class-settings.php';
require_once __DIR__ . '/src/class-privacy.php';
require_once __DIR__ . '/src/class-plugin.php';
if ( file_exists( __DIR__ . '/pro/class-licence.php' ) ) {
	require_once __DIR__ . '/pro/class-licence.php';
}

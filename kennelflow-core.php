<?php
/**
 * Plugin Name:       KennelFlow Core
 * Plugin URI:         https://wordpress.org/plugins/kennelflow-core/
 * Description:        Hub foundation for KennelFlow: shared pets and locations, and contracts for add-ons. This is the minimal first WordPress.org release; future updates will expand features.
 * Version:            0.1.0
 * Requires at least:  6.0
 * Requires PHP:       7.4
 * Author:             Brelandr
 * Author URI:         https://profiles.wordpress.org/brelandr/
 * License:            GPL-2.0-or-later
 * License URI:        https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:        kennelflow-core
 *
 * @package KennelFlow
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inbound data handling (KennelFlow Core shell, WP.org build):
 * This release does not read $_GET, $_POST, or $_REQUEST, register wp_ajax_ handlers, or run custom
 * $wpdb SQL. The Hub screen is a read-only GET; authorization is `current_user_can( 'manage_options' )` only
 * (no form POST, so no nonce; nonces are not a substitute for capability checks on future write paths).
 * CPT REST routes use WordPress core permissions for the built-in post types API.
 *
 * Outbound / output: no inline JavaScript or enqueued scripts in this build; admin markup uses late escaping
 * (esc_html, esc_url, esc_html_e) at output. There is no `public/class-*-public.php` in the shell.
 *
 * Performance: no remote API calls, no custom $wpdb queries, and no work suitable for get_transient()
 * in this build. If future code adds rate-limited HTTP or heavy aggregates, use transient keys prefixed with
 * `ltkf_` (plugin identifier) and a clear TTL (e.g. DAY_IN_SECONDS).
 */
define( 'LTKF_CORE_VERSION', '0.1.0' );
define( 'LTKF_PLUGIN_FILE', __FILE__ );
define( 'LTKF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LTKF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LTKF_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once LTKF_PLUGIN_DIR . 'includes/hub-api.php';
require_once LTKF_PLUGIN_DIR . 'includes/class-ltkf-post-types-shell.php';
require_once LTKF_PLUGIN_DIR . 'includes/class-ltkf-admin-hub-shell.php';
require_once LTKF_PLUGIN_DIR . 'includes/class-ltkf-activator-shell.php';
require_once LTKF_PLUGIN_DIR . 'includes/class-ltkf-deactivator-shell.php';
require_once LTKF_PLUGIN_DIR . 'includes/class-ltkf-plugin-shell.php';

/**
 * Bootstrap KennelFlow Core.
 *
 * @return void
 */
function ltkf_bootstrap() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	$plugin = new \Landtech\KennelFlow\Core\PluginShell();
	$plugin->init();
}
add_action( 'init', 'ltkf_bootstrap', 1 );

register_activation_hook( LTKF_PLUGIN_FILE, array( \Landtech\KennelFlow\Core\ActivatorShell::class, 'activate' ) );
register_deactivation_hook( LTKF_PLUGIN_FILE, array( \Landtech\KennelFlow\Core\DeactivatorShell::class, 'deactivate' ) );

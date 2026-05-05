<?php
/**
 * Deactivation: flush rewrite rules.
 *
 * @package KennelFlow
 */

namespace Landtech\KennelFlow\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Class DeactivatorShell
 */
class DeactivatorShell {

	/**
	 * Run on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();

		/**
		 * Fires after KennelFlow Core shell deactivation.
		 *
		 * @since 0.1.0
		 */
		do_action( 'ltkf_core_deactivated' );
	}
}

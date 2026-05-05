<?php
/**
 * Activation: rewrite flush, version option, CPTs.
 *
 * @package KennelFlow
 */

namespace Landtech\KennelFlow\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Class ActivatorShell
 */
class ActivatorShell {

	/**
	 * Run on plugin activation.
	 *
	 * No transient caching: activation flushes rewrites and sets one option; that must run on each
	 * activation, not be served from a transient.
	 *
	 * @return void
	 */
	public static function activate() {
		self::migrate_legacy_data();

		PostTypesShell::register();
		flush_rewrite_rules();

		if ( false === get_option( 'ltkf_core_db_version', false ) ) {
			add_option( 'ltkf_core_db_version', \LTKF_CORE_VERSION, '', false );
		} else {
			update_option( 'ltkf_core_db_version', \LTKF_CORE_VERSION, false );
		}

		/**
		 * Fires after KennelFlow Core shell activation.
		 *
		 * @since 0.1.0
		 */
		do_action( 'ltkf_core_activated' );
	}

	/**
	 * One-time migration from pre- prefixed identifiers (kf_* / kf_core_* option).
	 *
	 * @return void
	 */
	protected static function migrate_legacy_data() {
		global $wpdb;

		$legacy_version = get_option( 'kf_core_db_version', false );
		if ( false !== $legacy_version && false === get_option( 'ltkf_core_db_version', false ) ) {
			add_option( 'ltkf_core_db_version', $legacy_version, '', false );
			delete_option( 'kf_core_db_version' );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- upgrade routine.
		$wpdb->update( $wpdb->posts, array( 'post_type' => 'ltkf_pet' ), array( 'post_type' => 'kf_pet' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- upgrade routine.
		$wpdb->update( $wpdb->posts, array( 'post_type' => 'ltkf_location' ), array( 'post_type' => 'kf_location' ) );
	}
}

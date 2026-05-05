<?php
/**
 * KennelFlow Core plugin shell (WordPress.org submission build).
 *
 * @package KennelFlow
 */

namespace Landtech\KennelFlow\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Class PluginShell
 */
class PluginShell {

	/**
	 * Register primary hooks; fires ltkf_core_init. CPTs run at init:3 and fire ltkf_core_registered_content.
	 *
	 * @return void
	 */
	public function init() {
		if ( is_admin() ) {
			AdminHubShell::init();
		}

		add_action( 'init', array( $this, 'register_content' ), 3 );

		/**
		 * Fires after KennelFlow Core shell registers primary hooks.
		 *
		 * @since 0.1.0
		 */
		do_action( 'ltkf_core_init' );
	}

	/**
	 * CPT registration.
	 *
	 * @return void
	 */
	public function register_content() {
		PostTypesShell::register();

		/**
		 * Fires after Hub registers pets and locations in the shell.
		 *
		 * @since 0.1.0
		 */
		do_action( 'ltkf_core_registered_content' );
	}
}

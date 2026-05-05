<?php
/**
 * KennelFlow Hub: top-level admin menu (shell).
 *
 * Outbound data: all dynamic values are escaped at the point of output (esc_html, esc_url, esc_html_e).
 * This shell has no public-facing class files, no inline JavaScript, and no enqueued front-end or admin JS.
 *
 * @package KennelFlow
 */

namespace Landtech\KennelFlow\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Class AdminHubShell
 */
class AdminHubShell {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 5 );
	}

	/**
	 * Top-level menu before CPT submenus.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'KennelFlow Hub', 'kennelflow-core' ),
			__( 'KennelFlow', 'kennelflow-core' ),
			'manage_options',
			ltkf_get_hub_menu_slug(),
			array( __CLASS__, 'render_page' ),
			'dashicons-pets',
			54
		);
	}

	/**
	 * Hub landing (read-only; no form POST, no $_GET/$_POST processing in the shell).
	 * Authorization: capability check; nonce is not used here because this callback performs no state change.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! is_admin() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'kennelflow-core' ), '', array( 'response' => 403 ) );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'kennelflow-core' ), '', array( 'response' => 403 ) );
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'This release registers shared pet and location post types and REST bases for KennelFlow add-ons. Use the links below to manage content.', 'kennelflow-core' ); ?>
			</p>
			<ul class="ul-disc">
				<li>
					<a href="<?php echo esc_url( add_query_arg( 'post_type', ltkf_get_pet_post_type(), admin_url( 'edit.php' ) ) ); ?>"><?php esc_html_e( 'Pets', 'kennelflow-core' ); ?></a>
				</li>
				<li>
					<a href="<?php echo esc_url( add_query_arg( 'post_type', ltkf_get_location_post_type(), admin_url( 'edit.php' ) ) ); ?>"><?php esc_html_e( 'Locations', 'kennelflow-core' ); ?></a>
				</li>
			</ul>
		</div>
		<?php
	}
}

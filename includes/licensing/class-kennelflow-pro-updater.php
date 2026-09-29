<?php
/**
 * GitHub + LandTech updater for KennelFlow Pro plugins (shared suite license key).
 *
 * @package KennelFlow
 *
 * phpcs:disable PluginCheck.PluginUpdater -- Premium KennelFlow Pro plugins; GitHub updates required.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'KennelFlow_Pro_Updater', false ) ) {

	/**
	 * Class KennelFlow_Pro_Updater
	 */
	class KennelFlow_Pro_Updater {

		/**
		 * @var string
		 */
		private $plugin_file;

		/**
		 * @var string
		 */
		private $plugin_slug;

		/**
		 * @var string
		 */
		private $current_version;

		/**
		 * @var string
		 */
		private $github_username;

		/**
		 * @var string
		 */
		private $github_repo;

		/**
		 * @var string
		 */
		private $github_token;

		/**
		 * @var int|string
		 */
		private $product_id;

		/**
		 * @var string
		 */
		private $notice_transient;

		/**
		 * @var KennelFlow_Landtech_License_Client_SDK|null
		 */
		private $entitlement_client = null;

		/**
		 * @param array<string,mixed> $args Config.
		 */
		public function __construct( $args ) {
			$this->plugin_file        = isset( $args['plugin_file'] ) ? (string) $args['plugin_file'] : '';
			$this->current_version    = isset( $args['version'] ) ? sanitize_text_field( (string) $args['version'] ) : '';
			$this->github_username    = isset( $args['github_username'] ) ? sanitize_text_field( (string) $args['github_username'] ) : '';
			$this->github_repo        = isset( $args['github_repo'] ) ? sanitize_text_field( (string) $args['github_repo'] ) : '';
			$this->github_token       = isset( $args['github_token'] ) ? sanitize_text_field( (string) $args['github_token'] ) : '';
			$this->product_id         = isset( $args['product_id'] ) ? $args['product_id'] : '';
			$this->notice_transient   = isset( $args['notice_transient'] ) ? sanitize_key( (string) $args['notice_transient'] ) : 'ltkf_pro_update_notice';

			if ( '' === $this->plugin_file || '' === $this->github_username || '' === $this->github_repo ) {
				return;
			}

			$this->plugin_slug = basename( $this->plugin_file, '.php' );
			$this->init_entitlement_client();

			add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_updates' ) );
			add_filter( 'plugins_api', array( $this, 'plugin_api_call' ), 10, 3 );
			add_filter( 'upgrader_post_install', array( $this, 'post_install' ), 10, 3 );
			add_action( 'admin_notices', array( $this, 'render_entitlement_notice' ) );

			if ( '' !== $this->github_token ) {
				add_filter( 'http_request_args', array( $this, 'add_auth_header' ), 10, 2 );
			}
		}

		/**
		 * @return void
		 */
		protected function init_entitlement_client() {
			if ( ! class_exists( 'KennelFlow_Landtech_License_Client_SDK', false ) ) {
				return;
			}

			$store_url = ltkf_get_suite_license_store_url();
			$secret    = ltkf_get_suite_license_shared_secret();
			if ( '' === $store_url || '' === $this->product_id ) {
				return;
			}

			$this->entitlement_client = new KennelFlow_Landtech_License_Client_SDK( $store_url, $this->product_id, $secret );
		}

		/**
		 * @param object $transient Update transient.
		 * @return object
		 */
		public function check_for_updates( $transient ) {
			if ( ! $this->entitlement_client instanceof KennelFlow_Landtech_License_Client_SDK ) {
				delete_transient( $this->notice_transient );
				return $transient;
			}

			if ( ! function_exists( 'ltkf_suite_license_is_valid' ) || ! ltkf_suite_license_is_valid() ) {
				delete_transient( $this->notice_transient );
				return $transient;
			}

			if ( ! is_object( $transient ) ) {
				$transient = new stdClass();
			}

			$plugin_basename = plugin_basename( $this->plugin_file );
			if ( ! isset( $transient->checked ) || ! is_array( $transient->checked ) ) {
				$transient->checked = array();
			}
			if ( ! isset( $transient->checked[ $plugin_basename ] ) && function_exists( 'get_plugins' ) ) {
				$plugins = get_plugins();
				if ( isset( $plugins[ $plugin_basename ]['Version'] ) ) {
					$transient->checked[ $plugin_basename ] = $plugins[ $plugin_basename ]['Version'];
				}
			}
			if ( ! isset( $transient->checked[ $plugin_basename ] ) ) {
				return $transient;
			}

			$license_key = ltkf_get_suite_license_key();
			if ( '' === $license_key || ! class_exists( 'Landtech_Premium_Update_Offer', false ) ) {
				return $transient;
			}

			$installed_version = sanitize_text_field( (string) $transient->checked[ $plugin_basename ] );
			$release_obj       = $this->get_latest_release_object();

			$offer = Landtech_Premium_Update_Offer::query_landtech_update_offer(
				$this->entitlement_client,
				$license_key,
				$installed_version,
				$release_obj
			);

			if ( ! empty( $offer['package_url'] ) && ! empty( $offer['latest_version'] ) ) {
				delete_transient( $this->notice_transient );
				if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
					$transient->response = array();
				}
				$transient->response[ $plugin_basename ] = (object) array(
					'slug'        => $this->plugin_slug,
					'plugin'      => $plugin_basename,
					'new_version' => $offer['latest_version'],
					'url'         => 'https://github.com/' . $this->github_username . '/' . $this->github_repo,
					'package'     => $offer['package_url'],
					'tested'      => get_bloginfo( 'version' ),
				);
				return $transient;
			}

			delete_transient( $this->notice_transient );
			if ( ! empty( $offer['error'] ) && $offer['error'] instanceof WP_Error ) {
				set_transient(
					$this->notice_transient,
					array(
						'message' => $offer['error']->get_error_message(),
						'code'    => $offer['error']->get_error_code(),
					),
					HOUR_IN_SECONDS
				);
			}

			return $transient;
		}

		/**
		 * @return object|null
		 */
		protected function get_latest_release_object() {
			$cache_key = 'ltkf_gh_rel_' . md5( $this->github_username . '/' . $this->github_repo );
			$cached    = get_transient( $cache_key );
			if ( is_object( $cached ) ) {
				return $cached;
			}

			$url = 'https://api.github.com/repos/' . rawurlencode( $this->github_username ) . '/' . rawurlencode( $this->github_repo ) . '/releases/latest';
			$args = array(
				'timeout' => 15,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'KennelFlow-Pro-Updater',
				),
			);
			if ( '' !== $this->github_token ) {
				$args['headers']['Authorization'] = 'Bearer ' . $this->github_token;
			}

			$response = wp_remote_get( $url, $args );
			if ( is_wp_error( $response ) ) {
				return null;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 !== $code ) {
				return null;
			}

			$data = json_decode( wp_remote_retrieve_body( $response ) );
			if ( ! is_object( $data ) ) {
				return null;
			}

			set_transient( $cache_key, $data, 15 * MINUTE_IN_SECONDS );
			return $data;
		}

		/**
		 * @param false|object|array<string,mixed> $result Plugin info.
		 * @param string                           $action Action.
		 * @param object                           $args   Args.
		 * @return false|object|array<string,mixed>
		 */
		public function plugin_api_call( $result, $action, $args ) {
			if ( 'plugin_information' !== $action || ! isset( $args->slug ) || $args->slug !== $this->plugin_slug ) {
				return $result;
			}

			$release = $this->get_latest_release_object();
			if ( ! is_object( $release ) ) {
				return $result;
			}

			$info               = new stdClass();
			$info->name         = $this->plugin_slug;
			$info->slug         = $this->plugin_slug;
			$info->version      = isset( $release->tag_name ) ? ltrim( (string) $release->tag_name, 'v' ) : $this->current_version;
			$info->author       = '<a href="https://landtechwebdesigns.com">LandTech Web Designs</a>';
			$info->homepage     = 'https://github.com/' . $this->github_username . '/' . $this->github_repo;
			$info->requires     = '6.0';
			$info->tested       = get_bloginfo( 'version' );
			$info->download_link = '';
			$info->sections     = array(
				'description' => isset( $release->body ) ? wp_kses_post( (string) $release->body ) : '',
			);

			return $info;
		}

		/**
		 * @param bool  $response   Install response.
		 * @param array $hook_extra Extra.
		 * @param array $result     Result.
		 * @return bool
		 */
		public function post_install( $response, $hook_extra, $result ) {
			if ( ! isset( $hook_extra['plugin'] ) || plugin_basename( $this->plugin_file ) !== $hook_extra['plugin'] ) {
				return $response;
			}
			if ( isset( $result['destination'] ) ) {
				$activate = activate_plugin( plugin_basename( $this->plugin_file ) );
				if ( is_wp_error( $activate ) ) {
					return $response;
				}
			}
			return $response;
		}

		/**
		 * @return void
		 */
		public function render_entitlement_notice() {
			if ( ! current_user_can( 'update_plugins' ) ) {
				return;
			}
			$stored = get_transient( $this->notice_transient );
			if ( ! is_array( $stored ) || empty( $stored['message'] ) ) {
				return;
			}
			printf(
				'<div class="notice notice-warning is-dismissible"><p><strong>%1$s:</strong> %2$s</p></div>',
				esc_html( $this->plugin_slug ),
				esc_html( (string) $stored['message'] )
			);
		}

		/**
		 * @param array<string,mixed> $args Request args.
		 * @param string              $url  URL.
		 * @return array<string,mixed>
		 */
		public function add_auth_header( $args, $url ) {
			if ( ! is_string( $url ) || false === strpos( $url, 'api.github.com' ) ) {
				return $args;
			}
			if ( ! isset( $args['headers'] ) || ! is_array( $args['headers'] ) ) {
				$args['headers'] = array();
			}
			$args['headers']['Authorization'] = 'Bearer ' . $this->github_token;
			return $args;
		}
	}
}

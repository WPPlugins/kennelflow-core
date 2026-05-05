<?php
/**
 * Uninstall: remove options added by the shell.
 *
 * @package KennelFlow
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$ltkf_prefix = $wpdb->esc_like( 'ltkf_' ) . '%';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall removes all plugin options by prefix.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $ltkf_prefix ) );

delete_option( 'kf_core_db_version' );

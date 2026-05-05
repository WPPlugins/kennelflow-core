<?php
/**
 * KennelFlow Core (WP.org shell) — minimal public `ltkf_*` API.
 *
 * @package KennelFlow
 */

namespace Landtech\KennelFlow\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Whether KennelFlow Core is active (always true when this file is loaded from the plugin).
 *
 * @return bool
 */
function ltkf_is_core_active() {
	return defined( 'LTKF_CORE_VERSION' );
}

/**
 * Post type slug for shared pets.
 *
 * @return string
 */
function ltkf_get_pet_post_type() {
	return 'ltkf_pet';
}

/**
 * Post type slug for shared locations.
 *
 * @return string
 */
function ltkf_get_location_post_type() {
	return 'ltkf_location';
}

/**
 * Top-level KennelFlow Hub admin menu slug.
 *
 * @return string
 */
function ltkf_get_hub_menu_slug() {
	return apply_filters( 'ltkf_hub_menu_slug', 'kennelflow-hub' );
}

/**
 * Admin screen hook fragment for a Hub submenu page.
 *
 * @param string $page_slug Submenu slug passed to add_submenu_page.
 * @return string
 */
function ltkf_get_hub_page_hook_suffix( $page_slug ) {
	$slug = is_string( $page_slug ) ? sanitize_key( wp_unslash( $page_slug ) ) : '';

	return ltkf_get_hub_menu_slug() . '_page_' . $slug;
}

<?php
/**
 * Uninstall: remove the products' gallery video meta, the cached stills from
 * the video hosts and the cached release.
 *
 * @package Product_Gallery_Video
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's data from the current site.
 */
function pgv_uninstall_site() {
	global $wpdb;

	foreach ( array( '_pgv_type', '_pgv_url', '_pgv_file', '_pgv_autoplay', '_pgv_poster' ) as $pgv_key ) {
		delete_post_meta_by_key( $pgv_key );
	}

	// Transients are named per video, so they are found by prefix. With a
	// persistent object cache they live there and expire on their own.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_pgv_still_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_pgv_still_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	// number => 0 removes the default 100-site limit.
	$pgv_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $pgv_site_ids as $pgv_site_id ) {
		switch_to_blog( $pgv_site_id );
		pgv_uninstall_site();
		restore_current_blog();
	}
} else {
	pgv_uninstall_site();
}

delete_site_transient( 'pgv_latest_release' );

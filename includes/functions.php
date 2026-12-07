<?php
/**
 * Public functions for themes and other code.
 *
 * @package Product_Gallery_Video
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'pgv_has_video' ) ) {
	/**
	 * Whether a product has a usable gallery video.
	 *
	 * Validated the same way as the gallery slide: a missing file or a link
	 * to a host other than YouTube or Vimeo counts as no video.
	 *
	 * @param int|null $product_id Product ID; without one, the product
	 *                             rendering now (else the current post).
	 * @return bool
	 */
	function pgv_has_video( $product_id = null ) {
		if ( ! class_exists( 'PGV_Video' ) || ! class_exists( 'PGV_Frontend' ) ) {
			return false;
		}

		if ( null === $product_id ) {
			return PGV_Frontend::instance()->current_has_video();
		}

		return null !== PGV_Video::source( (int) $product_id );
	}
}

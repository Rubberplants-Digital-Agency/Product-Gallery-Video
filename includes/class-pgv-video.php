<?php
/**
 * A product's gallery video: its source, embed URL and poster.
 *
 * @package Product_Gallery_Video
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and validates the gallery video of a product.
 *
 * The meta holds what the editor entered; source() turns it into something
 * that can be rendered, or null. Everything that asks whether a product has
 * a video (the gallery, pgv_has_video(), the asset loader) goes through
 * source(), so a missing file or a link to another host counts as no video
 * everywhere.
 */
final class PGV_Video {

	/**
	 * Meta keys.
	 */
	const META_TYPE     = '_pgv_type';
	const META_URL      = '_pgv_url';
	const META_FILE     = '_pgv_file';
	const META_AUTOPLAY = '_pgv_autoplay';
	const META_POSTER   = '_pgv_poster';

	/**
	 * Transient prefix for stills from the video hosts.
	 */
	const STILL_PREFIX = 'pgv_still_';

	/**
	 * Resolved sources per product ID, for this request.
	 *
	 * @var array<int,array|null>
	 */
	private static $sources = array();

	/**
	 * The usable video of a product, or null when it has none.
	 *
	 * @param int $product_id Product ID.
	 * @return array|null { type: file|youtube|vimeo, src: file URL or video ID, autoplay: bool }
	 */
	public static function source( $product_id ) {
		$product_id = (int) $product_id;

		if ( $product_id <= 0 ) {
			return null;
		}

		if ( ! array_key_exists( $product_id, self::$sources ) ) {
			self::$sources[ $product_id ] = self::read_source( $product_id );
		}

		return self::$sources[ $product_id ];
	}

	/**
	 * Forget the resolved sources, after a product is saved.
	 */
	public static function flush() {
		self::$sources = array();
	}

	/**
	 * Build the source from the product's meta.
	 *
	 * @param int $product_id Product ID.
	 * @return array|null
	 */
	private static function read_source( $product_id ) {
		$type = (string) get_post_meta( $product_id, self::META_TYPE, true );

		if ( 'file' !== $type && 'url' !== $type ) {
			return null;
		}

		// Missing counts as on: a product saved before the field existed, or
		// filled in by code, autoplays like a new one.
		$autoplay = '0' !== (string) get_post_meta( $product_id, self::META_AUTOPLAY, true );

		if ( 'file' === $type ) {
			$file_id = (int) get_post_meta( $product_id, self::META_FILE, true );
			$src     = ( $file_id > 0 && wp_attachment_is( 'video', $file_id ) ) ? (string) wp_get_attachment_url( $file_id ) : '';

			if ( '' === $src ) {
				return null;
			}

			return array(
				'type'     => 'file',
				'src'      => $src,
				'autoplay' => $autoplay,
			);
		}

		$url = (string) get_post_meta( $product_id, self::META_URL, true );
		$id  = self::youtube_id( $url );

		if ( '' !== $id ) {
			return array(
				'type'     => 'youtube',
				'src'      => $id,
				'autoplay' => $autoplay,
			);
		}

		$id = self::vimeo_id( $url );

		if ( '' !== $id ) {
			return array(
				'type'     => 'vimeo',
				'src'      => $id,
				'autoplay' => $autoplay,
			);
		}

		// Another host: no video, and the raw URL is never printed.
		return null;
	}

	/**
	 * The YouTube video ID in a watch, share, embed or Shorts URL.
	 *
	 * @param string $url The URL.
	 * @return string The ID, or ''.
	 */
	public static function youtube_id( $url ) {
		if ( preg_match( '~^https?://(?:(?:www|m|music)\.)?(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~i', (string) $url, $matches ) ) {
			return $matches[1];
		}

		return '';
	}

	/**
	 * The Vimeo video ID in a page, share or player URL.
	 *
	 * @param string $url The URL.
	 * @return string The ID, or ''.
	 */
	public static function vimeo_id( $url ) {
		if ( preg_match( '~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/|channels/[^/?#]+/|groups/[^/?#]+/videos/)?(\d+)(?!\d)~i', (string) $url, $matches ) ) {
			return $matches[1];
		}

		return '';
	}

	/**
	 * The embed URL for the slide: muted, inline, and for YouTube without
	 * related videos from other channels.
	 *
	 * @param string $type     youtube|vimeo.
	 * @param string $id       Validated video ID.
	 * @param bool   $autoplay Whether to start on load.
	 * @return string
	 */
	public static function embed_url( $type, $id, $autoplay ) {
		if ( 'youtube' === $type ) {
			return add_query_arg(
				array(
					'enablejsapi' => 1,
					'mute'        => 1,
					'playsinline' => 1,
					'rel'         => 0,
					'autoplay'    => $autoplay ? 1 : 0,
				),
				'https://www.youtube-nocookie.com/embed/' . rawurlencode( $id )
			);
		}

		return add_query_arg(
			array(
				'muted'       => 1,
				'playsinline' => 1,
				'api'         => 1,
				'autoplay'    => $autoplay ? 1 : 0,
			),
			'https://player.vimeo.com/video/' . rawurlencode( $id )
		);
	}

	/**
	 * The poster, in order: the product's Poster image, a still from the
	 * video host, the featured image, WooCommerce's placeholder.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $source     The product's source().
	 * @return array { full: URL, w: int, h: int, thumb: URL }
	 */
	public static function poster( $product_id, array $source ) {
		$image_id = (int) get_post_meta( $product_id, self::META_POSTER, true );

		if ( $image_id > 0 && ! wp_attachment_is_image( $image_id ) ) {
			$image_id = 0;
		}

		if ( $image_id <= 0 ) {
			$still = self::remote_still( $source['type'], $source['src'] );

			if ( null !== $still ) {
				return $still;
			}

			$image_id = (int) get_post_thumbnail_id( $product_id );
		}

		// The size WooCommerce gives the gallery's other thumbnails, so the
		// video thumb is not the only blurry one.
		$thumb_size = self::thumbnail_size();

		$full  = $image_id > 0 ? wp_get_attachment_image_src( $image_id, 'large' ) : false;
		$thumb = $image_id > 0 ? wp_get_attachment_image_src( $image_id, $thumb_size ) : false;

		if ( ! $full ) {
			return array(
				'full'  => wc_placeholder_img_src( 'large' ),
				'w'     => 600,
				'h'     => 600,
				'thumb' => wc_placeholder_img_src( $thumb_size ),
			);
		}

		return array(
			'full'  => (string) $full[0],
			'w'     => (int) $full[1],
			'h'     => (int) $full[2],
			'thumb' => $thumb ? (string) $thumb[0] : (string) $full[0],
		);
	}

	/**
	 * The thumbnail size of the gallery nav, as WooCommerce asks for it.
	 *
	 * @return string|int[]
	 */
	public static function thumbnail_size() {
		$size = wc_get_image_size( 'gallery_thumbnail' );

		return apply_filters( 'woocommerce_gallery_thumbnail_size', array( $size['width'], $size['height'] ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
	}

	/**
	 * The width / height of the gallery's main images, taken from the
	 * featured image (else the first gallery image) in the gallery size.
	 *
	 * @param WC_Product $product The product.
	 * @return string Such as "1 / 1", or '' when the gallery has no images.
	 */
	public static function gallery_ratio( $product ) {
		$image_id = (int) $product->get_image_id();

		if ( $image_id <= 0 ) {
			$gallery  = $product->get_gallery_image_ids();
			$image_id = $gallery ? (int) reset( $gallery ) : 0;
		}

		if ( $image_id <= 0 ) {
			return '';
		}

		$size  = apply_filters( 'woocommerce_gallery_image_size', 'woocommerce_single' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
		$image = wp_get_attachment_image_src( $image_id, $size );

		if ( ! $image || (int) $image[1] <= 0 || (int) $image[2] <= 0 ) {
			return '';
		}

		return (int) $image[1] . ' / ' . (int) $image[2];
	}

	/**
	 * A still from the video host, cached per video: a month when found, 6
	 * hours when not, so a page makes at most one outbound request per video
	 * and none once warm. An uploaded MP4 has no still to fetch.
	 *
	 * @param string $type file|youtube|vimeo.
	 * @param string $id   Video ID.
	 * @return array|null { full, w, h, thumb }, or null.
	 */
	private static function remote_still( $type, $id ) {
		if ( 'youtube' !== $type && 'vimeo' !== $type ) {
			return null;
		}

		$key    = self::STILL_PREFIX . $type . '_' . md5( $id );
		$cached = get_transient( $key );

		if ( is_array( $cached ) && isset( $cached['full'] ) ) {
			// An empty URL is a cached "the host had nothing".
			return '' !== $cached['full'] ? $cached : null;
		}

		$still = 'youtube' === $type ? self::youtube_still( $id ) : self::vimeo_still( $id );

		set_transient(
			$key,
			null === $still ? array( 'full' => '' ) : $still,
			null === $still ? 6 * HOUR_IN_SECONDS : MONTH_IN_SECONDS
		);

		return $still;
	}

	/**
	 * YouTube stills live on predictable URLs; only maxresdefault needs a
	 * probe, as it exists only for videos uploaded in HD.
	 *
	 * @param string $id Video ID.
	 * @return array
	 */
	private static function youtube_still( $id ) {
		$url      = sprintf( 'https://i.ytimg.com/vi/%s/maxresdefault.jpg', rawurlencode( $id ) );
		$response = wp_remote_head( $url, array( 'timeout' => 3 ) );

		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			return self::still( $url, 1280, 720 );
		}

		// mqdefault is the largest still that is always there and 16:9;
		// hqdefault and sddefault are 4:3 with black bars.
		return self::still( sprintf( 'https://i.ytimg.com/vi/%s/mqdefault.jpg', rawurlencode( $id ) ), 320, 180 );
	}

	/**
	 * Vimeo has no predictable still URL; its oEmbed endpoint names one.
	 *
	 * @param string $id Video ID.
	 * @return array|null
	 */
	private static function vimeo_still( $id ) {
		$endpoint = add_query_arg(
			array(
				// add_query_arg() does not encode, so the URL is encoded here.
				'url'   => rawurlencode( 'https://vimeo.com/' . rawurlencode( $id ) ),
				'width' => 1280,
			),
			'https://vimeo.com/api/oembed.json'
		);

		$response = wp_remote_get( $endpoint, array( 'timeout' => 3 ) );

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) || empty( $data['thumbnail_url'] ) || ! is_string( $data['thumbnail_url'] ) ) {
			return null;
		}

		$url = esc_url_raw( $data['thumbnail_url'], array( 'https' ) );

		if ( '' === $url ) {
			return null;
		}

		return self::still(
			$url,
			isset( $data['thumbnail_width'] ) ? (int) $data['thumbnail_width'] : 1280,
			isset( $data['thumbnail_height'] ) ? (int) $data['thumbnail_height'] : 720
		);
	}

	/**
	 * One remote still serves as both poster and nav thumbnail: one URL, one
	 * download.
	 *
	 * @param string $url Still URL.
	 * @param int    $w   Width.
	 * @param int    $h   Height.
	 * @return array
	 */
	private static function still( $url, $w, $h ) {
		return array(
			'full'  => $url,
			'w'     => max( 1, $w ),
			'h'     => max( 1, $h ),
			'thumb' => $url,
		);
	}
}

<?php
/**
 * Front end: the video slide, its nav thumbnail and the assets.
 *
 * @package Product_Gallery_Video
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts the video in front of the featured image, in both gallery engines:
 *
 * - Flatsome's own Flickity gallery (Flatsome active, its "use WooCommerce
 *   gallery" option off), which also calls the image filter for its nav
 *   thumbnails, with the product ID as third argument;
 * - the native WooCommerce flexslider / PhotoSwipe gallery, which builds its
 *   nav from the slides' data-thumb; the script marks the video's nav item.
 *
 * Enlarging opens the plugin's own overlay (assets/js/pgv-frontend.js), so
 * nothing depends on a theme's lightbox.
 */
final class PGV_Frontend {

	/**
	 * The one instance.
	 *
	 * @var PGV_Frontend|null
	 */
	private static $instance = null;

	/**
	 * Product IDs whose slide was injected in this render.
	 *
	 * @var array<int,bool>
	 */
	private $slide_done = array();

	/**
	 * Product IDs whose nav thumbnail was injected in this render.
	 *
	 * @var array<int,bool>
	 */
	private $thumb_done = array();

	/**
	 * Slide data (source and poster) per product ID.
	 *
	 * @var array<int,array>
	 */
	private $videos = array();

	/**
	 * The one instance.
	 *
	 * @return PGV_Frontend
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Hook in.
	 */
	public function register() {
		add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'inject' ), 10, 4 );
		add_action( 'woocommerce_before_single_product', array( $this, 'reset' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Start afresh when a single product renders.
	 */
	public function reset() {
		$this->slide_done = array();
		$this->thumb_done = array();
	}

	/**
	 * Styles and script, on a single product page whose product has a video.
	 */
	public function enqueue() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || null === PGV_Video::source( get_queried_object_id() ) ) {
			return;
		}

		wp_enqueue_style( 'pgv-frontend', PGV_PLUGIN_URL . 'assets/css/pgv-frontend.css', array(), PGV_VERSION );
		wp_enqueue_script( 'pgv-frontend', PGV_PLUGIN_URL . 'assets/js/pgv-frontend.js', array( 'jquery' ), PGV_VERSION, true );
		wp_localize_script(
			'pgv-frontend',
			'pgvParams',
			array(
				'i18n' => array(
					'close' => __( 'Close', 'product-gallery-video' ),
					'video' => __( 'Product video', 'product-gallery-video' ),
				),
			)
		);
	}

	/**
	 * Whether the product rendering now (else the queried one) has a video.
	 *
	 * @return bool
	 */
	public function current_has_video() {
		return null !== PGV_Video::source( $this->current_product_id() );
	}

	/**
	 * Put the slide in front of the first gallery image, and on Flatsome's
	 * nav call the thumbnail in front of the first nav thumbnail.
	 *
	 * @param string   $html          The image's markup.
	 * @param int      $attachment_id The image's attachment ID.
	 * @param int|null $post_id       Only passed by Flatsome's nav thumbnails.
	 * @param string   $image_class   Only passed by Flatsome's nav thumbnails.
	 * @return string
	 */
	public function inject( $html, $attachment_id = 0, $post_id = null, $image_class = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- the filter's signature.
		$html       = (string) $html;
		$product_id = $this->current_product_id();

		// Only the product of the page: assets load there and nowhere else.
		if ( $product_id <= 0 || ! is_product() || get_queried_object_id() !== $product_id ) {
			return $html;
		}

		$video = $this->video( $product_id );

		if ( null === $video ) {
			return $html;
		}

		if ( null !== $post_id ) {
			if ( isset( $this->thumb_done[ $product_id ] ) ) {
				return $html;
			}

			$this->thumb_done[ $product_id ] = true;

			return $this->thumb_html( $video ) . $html;
		}

		if ( isset( $this->slide_done[ $product_id ] ) ) {
			return $html;
		}

		$this->slide_done[ $product_id ] = true;

		$flatsome = $this->is_flatsome_gallery();

		if ( $flatsome ) {
			// The video slide becomes the first one.
			$html = preg_replace( '/\bslide first\b/', 'slide', $html, 1 );
		}

		return $this->slide_html( $video, $flatsome ) . $html;
	}

	/**
	 * The product rendering now: WooCommerce's global, else the post.
	 *
	 * @return int
	 */
	private function current_product_id() {
		global $product;

		if ( $product instanceof WC_Product ) {
			return (int) $product->get_id();
		}

		return (int) get_the_ID();
	}

	/**
	 * Source, poster and gallery ratio of a product, or null.
	 *
	 * @param int $product_id Product ID.
	 * @return array|null
	 */
	private function video( $product_id ) {
		if ( array_key_exists( $product_id, $this->videos ) ) {
			return $this->videos[ $product_id ];
		}

		$source  = PGV_Video::source( $product_id );
		$product = wc_get_product( $product_id );

		if ( null === $source || ! $product ) {
			$this->videos[ $product_id ] = null;
			return null;
		}

		$this->videos[ $product_id ] = array_merge(
			$source,
			array(
				'poster' => PGV_Video::poster( $product_id, $source ),
				'ratio'  => PGV_Video::gallery_ratio( $product ),
			)
		);

		return $this->videos[ $product_id ];
	}

	/**
	 * The slide.
	 *
	 * @param array $video    The video().
	 * @param bool  $flatsome Whether Flatsome's gallery renders it.
	 * @return string
	 */
	private function slide_html( array $video, $flatsome ) {
		$class = 'woocommerce-product-gallery__image pgv-slide' . ( $flatsome ? ' slide first' : '' );
		$media = 'file' === $video['type'] ? $this->file_html( $video ) : $this->embed_html( $video );
		$style = '' !== $video['ratio'] ? sprintf( ' style="--pgv-gallery-ratio: %s"', esc_attr( $video['ratio'] ) ) : '';

		return sprintf(
			'<div class="%1$s" data-thumb="%2$s" data-thumb-alt="%3$s" data-pgv-type="%4$s" data-pgv-src="%5$s" data-pgv-autoplay="%6$d"%7$s>%8$s<div class="pgv-media">%9$s</div>%10$s</div>',
			esc_attr( $class ),
			esc_url( $video['poster']['thumb'] ),
			esc_attr__( 'Play video', 'product-gallery-video' ),
			esc_attr( $video['type'] ),
			'file' === $video['type'] ? esc_url( $video['src'] ) : esc_attr( $video['src'] ),
			$video['autoplay'] ? 1 : 0,
			$style,
			$this->poster_html( $video['poster'] ),
			$media,
			sprintf(
				'<button type="button" class="pgv-enlarge" aria-label="%s"><span class="pgv-enlarge__icon" aria-hidden="true"></span></button>',
				esc_attr__( 'Enlarge video', 'product-gallery-video' )
			)
		);
	}

	/**
	 * The poster <img>, with the attributes the native gallery reads, so its
	 * slide and PhotoSwipe indexes stay aligned.
	 *
	 * @param array $poster The poster.
	 * @return string
	 */
	private function poster_html( array $poster ) {
		return sprintf(
			'<img class="pgv-poster wp-post-image" src="%1$s" data-large_image="%1$s" data-large_image_width="%2$d" data-large_image_height="%3$d" data-caption="" width="%2$d" height="%3$d" alt="" />',
			esc_url( $poster['full'] ),
			(int) $poster['w'],
			(int) $poster['h']
		);
	}

	/**
	 * An uploaded MP4.
	 *
	 * @param array $video The video().
	 * @return string
	 */
	private function file_html( array $video ) {
		return sprintf(
			'<video class="pgv-video" muted playsinline loop preload="metadata" poster="%1$s"%2$s><source src="%3$s" type="video/mp4"></video>',
			esc_url( $video['poster']['full'] ),
			$video['autoplay'] ? ' autoplay' : '',
			esc_url( $video['src'] )
		);
	}

	/**
	 * A YouTube or Vimeo player.
	 *
	 * @param array $video The video().
	 * @return string
	 */
	private function embed_html( array $video ) {
		return sprintf(
			'<div class="pgv-embed"><iframe src="%1$s" title="%2$s" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>',
			esc_url( PGV_Video::embed_url( $video['type'], $video['src'], $video['autoplay'] ) ),
			esc_attr__( 'Product video', 'product-gallery-video' )
		);
	}

	/**
	 * Flatsome's nav thumbnail.
	 *
	 * @param array $video The video().
	 * @return string
	 */
	private function thumb_html( array $video ) {
		return sprintf(
			'<div class="col pgv-thumb"><a><img src="%1$s" alt="%2$s" /><span class="pgv-thumb__play" aria-hidden="true"></span></a></div>',
			esc_url( $video['poster']['thumb'] ),
			esc_attr__( 'Play video', 'product-gallery-video' )
		);
	}

	/**
	 * Whether Flatsome's own gallery renders (not the WooCommerce one).
	 *
	 * @return bool
	 */
	private function is_flatsome_gallery() {
		return function_exists( 'flatsome_wc_get_gallery_image_html' ) && ! get_theme_mod( 'product_gallery_woocommerce' );
	}
}

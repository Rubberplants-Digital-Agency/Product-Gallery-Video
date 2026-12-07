<?php
/**
 * Admin: the Gallery video tab in the product data box.
 *
 * @package Product_Gallery_Video
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a "Gallery video" tab to the Product data box (next to General,
 * Inventory and so on) and saves its fields as ordinary post meta.
 */
final class PGV_Admin {

	/**
	 * The panel's element ID.
	 */
	const PANEL = 'pgv_gallery_video_data';

	/**
	 * Hook in.
	 */
	public function register() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs The product data tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs['pgv_gallery_video'] = array(
			'label'    => __( 'Gallery video', 'product-gallery-video' ),
			'target'   => self::PANEL,
			'class'    => array(),
			'priority' => 65,
		);

		return $tabs;
	}

	/**
	 * Media pickers and the show/hide script, on the product edit screen only.
	 *
	 * @param string $hook_suffix The admin page.
	 */
	public function enqueue( $hook_suffix ) {
		if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
			return;
		}

		$screen = get_current_screen();

		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'pgv-admin', PGV_PLUGIN_URL . 'assets/css/pgv-admin.css', array(), PGV_VERSION );
		wp_enqueue_script( 'pgv-admin', PGV_PLUGIN_URL . 'assets/js/pgv-admin.js', array( 'jquery' ), PGV_VERSION, true );
		wp_localize_script(
			'pgv-admin',
			'pgvAdmin',
			array(
				'selectVideo' => __( 'Select video', 'product-gallery-video' ),
				'selectImage' => __( 'Select image', 'product-gallery-video' ),
				'use'         => __( 'Use this file', 'product-gallery-video' ),
			)
		);
	}

	/**
	 * Render the panel.
	 */
	public function render_panel() {
		global $post;

		$post_id = $post instanceof WP_Post ? (int) $post->ID : 0;
		$type    = (string) get_post_meta( $post_id, PGV_Video::META_TYPE, true );

		echo '<div id="' . esc_attr( self::PANEL ) . '" class="panel woocommerce_options_panel">';
		echo '<div class="options_group">';

		woocommerce_wp_select(
			array(
				'id'      => PGV_Video::META_TYPE,
				'label'   => __( 'Gallery video', 'product-gallery-video' ),
				'options' => array(
					'none' => __( 'No video', 'product-gallery-video' ),
					'file' => __( 'Uploaded MP4', 'product-gallery-video' ),
					'url'  => __( 'YouTube / Vimeo link', 'product-gallery-video' ),
				),
				'value'   => in_array( $type, array( 'file', 'url' ), true ) ? $type : 'none',
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => PGV_Video::META_URL,
				'label'       => __( 'YouTube / Vimeo URL', 'product-gallery-video' ),
				'description' => __( 'Paste the full watch/share URL, e.g. https://youtu.be/xxxx or https://vimeo.com/xxxx', 'product-gallery-video' ),
				'desc_tip'    => true,
				'type'        => 'url',
				'value'       => (string) get_post_meta( $post_id, PGV_Video::META_URL, true ),
			)
		);

		$this->media_field(
			PGV_Video::META_FILE,
			__( 'MP4 file', 'product-gallery-video' ),
			(int) get_post_meta( $post_id, PGV_Video::META_FILE, true ),
			'video'
		);

		// On for a product that has never been saved.
		$autoplay = (string) get_post_meta( $post_id, PGV_Video::META_AUTOPLAY, true );

		woocommerce_wp_checkbox(
			array(
				'id'          => PGV_Video::META_AUTOPLAY,
				'label'       => __( 'Autoplay (muted)', 'product-gallery-video' ),
				'description' => __( 'Plays automatically (muted) when the video slide is shown. Enlarging plays with sound.', 'product-gallery-video' ),
				'cbvalue'     => '1',
				'value'       => '0' === $autoplay ? '0' : '1',
			)
		);

		$this->media_field(
			PGV_Video::META_POSTER,
			__( 'Poster image', 'product-gallery-video' ),
			(int) get_post_meta( $post_id, PGV_Video::META_POSTER, true ),
			'image',
			__( 'Optional. Leave empty to use a still from the video itself; only when YouTube/Vimeo has none (or the video is an uploaded MP4) does the featured image step in.', 'product-gallery-video' )
		);

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Save the fields.
	 *
	 * WooCommerce checks its nonce and the capability before this action
	 * fires; both are checked here again, so the meta is never written from
	 * another path that fires it.
	 *
	 * @param int $post_id The product's ID.
	 */
	public function save( $post_id ) {
		$post_id = (int) $post_id;
		$nonce   = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'woocommerce_save_data' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ PGV_Video::META_TYPE ] ) ) {
			return;
		}

		$type = sanitize_key( wp_unslash( $_POST[ PGV_Video::META_TYPE ] ) );
		$type = in_array( $type, array( 'none', 'file', 'url' ), true ) ? $type : 'none';
		$url  = isset( $_POST[ PGV_Video::META_URL ] ) ? esc_url_raw( trim( wp_unslash( $_POST[ PGV_Video::META_URL ] ) ), array( 'http', 'https' ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- esc_url_raw() sanitizes.
		$file = isset( $_POST[ PGV_Video::META_FILE ] ) ? absint( wp_unslash( $_POST[ PGV_Video::META_FILE ] ) ) : 0;
		$img  = isset( $_POST[ PGV_Video::META_POSTER ] ) ? absint( wp_unslash( $_POST[ PGV_Video::META_POSTER ] ) ) : 0;

		// Only attachments of the right kind.
		if ( $file > 0 && ! wp_attachment_is( 'video', $file ) ) {
			$file = 0;
		}

		if ( $img > 0 && ! wp_attachment_is_image( $img ) ) {
			$img = 0;
		}

		update_post_meta( $post_id, PGV_Video::META_TYPE, $type );
		update_post_meta( $post_id, PGV_Video::META_URL, $url );
		update_post_meta( $post_id, PGV_Video::META_FILE, $file > 0 ? (string) $file : '' );
		update_post_meta( $post_id, PGV_Video::META_POSTER, $img > 0 ? (string) $img : '' );
		update_post_meta( $post_id, PGV_Video::META_AUTOPLAY, empty( $_POST[ PGV_Video::META_AUTOPLAY ] ) ? '0' : '1' );

		PGV_Video::flush();
	}

	/**
	 * A media library picker: a hidden attachment ID, a preview and buttons.
	 *
	 * @param string $id            Field ID and name.
	 * @param string $label         Label.
	 * @param int    $attachment_id Current attachment ID.
	 * @param string $type          video|image.
	 * @param string $description   Optional help text.
	 */
	private function media_field( $id, $label, $attachment_id, $type, $description = '' ) {
		$preview = '';

		if ( $attachment_id > 0 ) {
			if ( 'image' === $type ) {
				$src = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );

				if ( $src ) {
					$preview = '<img src="' . esc_url( $src ) . '" alt="" />';
				}
			} else {
				$preview = esc_html( (string) get_the_title( $attachment_id ) );
			}
		}

		printf(
			'<p class="form-field %1$s_field pgv-media-field pgv-media-field--%2$s" data-pgv-media data-type="%2$s">',
			esc_attr( $id ),
			esc_attr( $type )
		);
		printf( '<label for="%1$s">%2$s</label>', esc_attr( $id ), esc_html( $label ) );
		printf(
			'<input type="hidden" id="%1$s" name="%1$s" value="%2$s" />',
			esc_attr( $id ),
			esc_attr( $attachment_id > 0 ? (string) $attachment_id : '' )
		);
		echo '<span class="pgv-media-preview">' . $preview . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
		printf( '<button type="button" class="button pgv-media-select">%s</button> ', esc_html__( 'Select', 'product-gallery-video' ) );
		printf(
			'<button type="button" class="button pgv-media-remove"%1$s>%2$s</button>',
			$attachment_id > 0 ? '' : ' hidden',
			esc_html__( 'Remove', 'product-gallery-video' )
		);

		if ( '' !== $description ) {
			echo '<span class="description">' . esc_html( $description ) . '</span>';
		}

		echo '</p>';
	}
}

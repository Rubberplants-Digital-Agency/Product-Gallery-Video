=== Product Gallery Video ===
Contributors: rubberplants
Tags: woocommerce, product gallery, video, youtube, vimeo
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows a video (an uploaded MP4, or a YouTube or Vimeo link) as the first slide of the WooCommerce product gallery.

== Description ==

A product gets one gallery video. It is shown as the first slide of the product gallery, in front of the featured image, which stays in the gallery.

* Source: an MP4 from the media library, or a YouTube or Vimeo link (watch, share, embed and Shorts URLs). A link to any other host shows no video.
* YouTube plays from `youtube-nocookie.com`, Vimeo from `player.vimeo.com`; both muted and inline.
* Autoplay (muted) while the video slide is shown, on by default; it can be switched off per product.
* An enlarge button opens a lightweight overlay of the plugin's own, which plays with sound. No theme lightbox needed.
* A play icon on the video's thumbnail in the gallery nav.
* Works in both gallery engines: Flatsome's own gallery, and the WooCommerce gallery (flexslider and PhotoSwipe) in any theme that uses it.

Themes with a fully custom product gallery (one that does not render WooCommerce's `single-product/product-image.php` and its `woocommerce_single_product_image_thumbnail_html` filter, or Flatsome's gallery) are not supported.

= Poster =

The slide shows a poster until the video plays, and the nav thumbnail uses it. In this order:

1. the product's Poster image;
2. a still from YouTube or Vimeo, cached for a month per video;
3. the featured image;
4. WooCommerce's placeholder.

= Settings =

Edit a product and open the **Gallery video** tab in the Product data box: choose the source (No video, Uploaded MP4, YouTube / Vimeo link), then the file or the URL, autoplay and the optional poster image.

= For themes =

* `pgv_has_video( $product_id = null )` returns whether a product has a usable video (a missing file or an unknown host counts as none). Without an ID it asks about the product rendering now.
* The slide has the class `pgv-slide`, the nav thumbnail `pgv-thumb`.
* Restyle with custom properties rather than selectors: `--pgv-accent` (button hover colour, default Flatsome's `--primary-color` or `#111`), `--pgv-placeholder` (slide background while loading, default `#f2f2f2`), `--pgv-radius` (default `0`) and `--pgv-ratio` (slide width / height, default the ratio of the gallery's main image).

= Privacy =

Product pages with a YouTube or Vimeo video load the player from that host. To find a still for the poster, the server asks YouTube (`i.ytimg.com`) or Vimeo (its oEmbed endpoint) once per video per month; no visitor data is sent.

== Installation ==

1. Download `product-gallery-video.zip` from the latest release (https://github.com/Rubberplants-Digital-Agency/Product-Gallery-Video/releases/latest).
2. Upload it under Plugins → Add New → Upload Plugin and activate it. WooCommerce must be active.
3. Edit a product and fill in the **Gallery video** tab.

Updates come from the GitHub releases and show under Dashboard → Updates like any other plugin's, auto-updates included. Install only from the `product-gallery-video.zip` release asset, so the plugin sits in a folder named `product-gallery-video`: GitHub's "Source code" zips unpack to another folder name and do not get updates.

== Frequently Asked Questions ==

= Which links work? =

YouTube watch, share (`youtu.be`), embed, Shorts and live links, and Vimeo page, player, channel and group links. Anything else shows no video, and the link itself is never printed on the page.

= Why does my video not autoplay? =

Browsers only autoplay muted video, which the slide is. A visitor's browser or data saver can still block it; the video then plays when the visitor presses play. Autoplay is off when the product's Autoplay box is unticked.

= How do updates work? =

The plugin header names the GitHub repository as its Update URI, so WordPress asks the plugin, not wordpress.org, whether a new version exists. The plugin looks up the latest release (cached for 12 hours; "Check again" under Dashboard → Updates skips the cache) and offers its `product-gallery-video.zip`. A release without a valid `info.json`, or with files not uploaded by the release workflow, is not offered. To check for updates the plugin sends GitHub nothing but the user agent `Product-Gallery-Video/<version>`.

= What does uninstalling remove? =

Deleting the plugin removes the gallery video fields of all products (`_pgv_*` post meta), the cached stills and the cached release. The media files stay in the media library.

== Changelog ==

= 1.0.0 =
* First release: a gallery video per product (uploaded MP4, YouTube or Vimeo) as the first gallery slide, with muted autoplay, an enlarge overlay with sound and a play icon on the nav thumbnail, in Flatsome's gallery and the WooCommerce gallery.
* Poster from the product's Poster image, a still from the video host, the featured image or WooCommerce's placeholder.
* `pgv_has_video()` for themes, and `--pgv-*` custom properties for styling.
* Updates from the GitHub releases.

/**
 * Product Gallery Video: plays the video slide while it is the active slide
 * (Flickity or flexslider), pauses it otherwise, marks its thumbnail in the
 * WooCommerce nav and opens the enlarge overlay. No theme lightbox needed.
 */
( function ( $ ) {
  'use strict';

  var params = window.pgvParams || {};
  var i18n = params.i18n || {};

  function postToFrame( iframe, message ) {
    try {
      iframe.contentWindow.postMessage( JSON.stringify( message ), '*' );
    } catch ( e ) {}
  }

  function command( slide, play ) {
    var type = slide.getAttribute( 'data-pgv-type' );
    var video;
    var iframe;

    if ( 'file' === type ) {
      video = slide.querySelector( 'video.pgv-video' );
      if ( ! video ) {
        return;
      }
      if ( play ) {
        var promise = video.play();
        if ( promise && promise.catch ) {
          promise.catch( function () {} );
        }
      } else {
        video.pause();
      }
      return;
    }

    iframe = slide.querySelector( 'iframe' );
    if ( ! iframe ) {
      return;
    }

    if ( 'youtube' === type ) {
      postToFrame( iframe, { event: 'command', func: play ? 'playVideo' : 'pauseVideo', args: '' } );
    } else if ( 'vimeo' === type ) {
      postToFrame( iframe, { method: play ? 'play' : 'pause' } );
    }
  }

  function isActive( slide ) {
    return slide.classList.contains( 'is-selected' ) || slide.classList.contains( 'flex-active-slide' );
  }

  function overlayMedia( slide ) {
    var type = slide.getAttribute( 'data-pgv-type' );
    var src = slide.getAttribute( 'data-pgv-src' ) || '';
    var media;

    if ( 'file' === type ) {
      media = document.createElement( 'video' );
      media.controls = true;
      media.autoplay = true;
      media.playsInline = true;
      media.src = src;
    } else {
      media = document.createElement( 'iframe' );
      media.src = 'youtube' === type
        ? 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( src ) + '?autoplay=1&rel=0&playsinline=1'
        : 'https://player.vimeo.com/video/' + encodeURIComponent( src ) + '?autoplay=1&playsinline=1';
      media.title = i18n.video || 'Product video';
      media.setAttribute( 'allow', 'autoplay; fullscreen; picture-in-picture' );
      media.setAttribute( 'allowfullscreen', '' );
    }

    media.className = 'pgv-overlay__media';

    return media;
  }

  function openOverlay( slide, opener ) {
    var overlay = document.createElement( 'div' );
    var frame = document.createElement( 'div' );
    var close = document.createElement( 'button' );

    overlay.className = 'pgv-overlay';
    overlay.setAttribute( 'role', 'dialog' );
    overlay.setAttribute( 'aria-modal', 'true' );
    overlay.setAttribute( 'aria-label', i18n.video || 'Product video' );

    close.type = 'button';
    close.className = 'pgv-overlay__close';
    close.setAttribute( 'aria-label', i18n.close || 'Close' );
    close.innerHTML = '<span aria-hidden="true">&times;</span>';

    frame.className = 'pgv-overlay__frame';
    frame.appendChild( overlayMedia( slide ) );

    overlay.appendChild( close );
    overlay.appendChild( frame );

    function onKey( e ) {
      if ( 'Escape' === e.key || 27 === e.keyCode ) {
        shut();
      } else if ( 'Tab' === e.key ) {
        // The close button is the only focusable control outside the player.
        e.preventDefault();
        close.focus();
      }
    }

    function shut() {
      document.removeEventListener( 'keydown', onKey );
      document.body.classList.remove( 'pgv-overlay-open' );
      if ( overlay.parentNode ) {
        overlay.parentNode.removeChild( overlay );
      }
      if ( opener && opener.focus ) {
        opener.focus();
      }
    }

    overlay.addEventListener( 'click', function ( e ) {
      if ( e.target === overlay || close.contains( e.target ) ) {
        shut();
      }
    } );
    document.addEventListener( 'keydown', onKey );

    document.body.classList.add( 'pgv-overlay-open' );
    document.body.appendChild( overlay );
    close.focus();
  }

  /**
   * The WooCommerce gallery builds its thumbnail nav from the slides'
   * data-thumb, after this script may have run: mark the video's item
   * whenever the nav appears.
   */
  function markThumb( gallery, slide ) {
    var list = gallery.querySelector( '.flex-control-thumbs, .flex-control-nav' );
    var slides;
    var index;

    if ( ! list ) {
      return;
    }

    slides = Array.prototype.slice.call( slide.parentNode.children ).filter( function ( el ) {
      return el.classList.contains( 'woocommerce-product-gallery__image' );
    } );
    index = slides.indexOf( slide );

    if ( index >= 0 && list.children[ index ] && ! list.children[ index ].classList.contains( 'pgv-thumb' ) ) {
      list.children[ index ].classList.add( 'pgv-thumb' );
    }
  }

  function setup( slide ) {
    var gallery = slide.closest( '.woocommerce-product-gallery, .product-gallery' ) || slide.parentNode;
    var autoplay = '1' === slide.getAttribute( 'data-pgv-autoplay' );
    var wasActive = false;
    var queued = false;

    function sync() {
      var active = isActive( slide );

      queued = false;
      markThumb( gallery, slide );

      if ( active === wasActive ) {
        return;
      }

      wasActive = active;
      command( slide, active );
    }

    function queue() {
      if ( ! queued ) {
        queued = true;
        window.requestAnimationFrame( sync );
      }
    }

    if ( window.MutationObserver ) {
      new MutationObserver( queue ).observe( gallery, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: [ 'class' ]
      } );
    }

    // Flickity also emits jQuery events.
    $( gallery ).on( 'select.flickity ready.flickity', function () {
      window.setTimeout( sync, 30 );
    } );

    // Before a slider marks a slide active, the first slide counts as
    // active; an autoplaying video starts there by itself.
    window.setTimeout( function () {
      markThumb( gallery, slide );
      if ( isActive( slide ) ) {
        wasActive = true;
        if ( autoplay ) {
          command( slide, true );
        }
      }
    }, 300 );

    slide.addEventListener( 'click', function ( e ) {
      var button = e.target.closest( '.pgv-enlarge' );

      if ( ! button ) {
        return;
      }

      e.preventDefault();
      e.stopPropagation();
      // Paused until the slide is shown again.
      command( slide, false );
      openOverlay( slide, button );
    } );
  }

  $( function () {
    Array.prototype.forEach.call( document.querySelectorAll( '.pgv-slide' ), setup );
  } );
} )( jQuery );

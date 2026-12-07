/**
 * Product Gallery Video, product editor: media pickers and showing only the
 * fields the chosen source needs.
 */
( function ( $ ) {
  'use strict';

  var L = window.pgvAdmin || {};
  var PANEL = '#pgv_gallery_video_data';

  $( document ).on( 'click', PANEL + ' .pgv-media-select', function ( e ) {
    var $field = $( this ).closest( '[data-pgv-media]' );
    var type = 'video' === $field.data( 'type' ) ? 'video' : 'image';
    var frame;

    e.preventDefault();

    frame = wp.media( {
      title: 'video' === type ? L.selectVideo || 'Select video' : L.selectImage || 'Select image',
      button: { text: L.use || 'Use this file' },
      library: { type: type },
      multiple: false
    } );

    frame.on( 'select', function () {
      var att = frame.state().get( 'selection' ).first().toJSON();
      var $preview = $field.find( '.pgv-media-preview' ).empty();

      $field.find( 'input[type="hidden"]' ).val( att.id );

      if ( 'image' === type ) {
        $( '<img alt="" />' )
          .attr( 'src', att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url )
          .appendTo( $preview );
      } else {
        $preview.text( att.title || att.filename || '' );
      }

      $field.find( '.pgv-media-remove' ).prop( 'hidden', false );
    } );

    frame.open();
  } );

  $( document ).on( 'click', PANEL + ' .pgv-media-remove', function ( e ) {
    var $field = $( this ).closest( '[data-pgv-media]' );

    e.preventDefault();
    $field.find( 'input[type="hidden"]' ).val( '' );
    $field.find( '.pgv-media-preview' ).empty();
    $( this ).prop( 'hidden', true );
  } );

  function toggleFields() {
    var $panel = $( PANEL );
    var type = $( '#_pgv_type' ).val();
    var hasVideo = 'file' === type || 'url' === type;

    $panel.find( '._pgv_url_field' ).toggle( 'url' === type );
    $panel.find( '._pgv_file_field' ).toggle( 'file' === type );
    $panel.find( '._pgv_autoplay_field, ._pgv_poster_field' ).toggle( hasVideo );
  }

  $( function () {
    $( '#_pgv_type' ).on( 'change', toggleFields );
    toggleFields();
  } );
} )( jQuery );

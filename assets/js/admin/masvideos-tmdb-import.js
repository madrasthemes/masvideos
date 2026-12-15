;(function ( $ ) {
	'use strict';

	$( function () {
		var $form = $( '.masvideos-tmdb-import-data' );
		if ( ! $form.length ) {
			return;
		}

		var $cards         = $form.find( '.masvideos-tmdb-preview-card' );
		var $checkboxes    = $form.find( '.masvideos-tmdb-item-checkbox' );
		var $selectedCount = $form.find( '.masvideos-tmdb-selected-count' );
		var $submitButtons = $form.find( '.masvideos-tmdb-submit-btn' );
		var $searchInput   = $form.find( '.masvideos-tmdb-search-input' );

		function updateCounts() {
			var checked = $checkboxes.filter( ':checked' ).length;
			var total   = $checkboxes.length;

			$selectedCount.text( checked + ' / ' + total );
			$submitButtons.prop( 'disabled', 0 === checked );

			$checkboxes.each( function () {
				var $cb   = $( this );
				var $card = $cb.closest( '.masvideos-tmdb-preview-card' );
				$card.toggleClass( 'is-deselected', ! $cb.is( ':checked' ) );
			} );
		}

		$checkboxes.on( 'change', updateCounts );

		$form.on( 'click', '.masvideos-tmdb-select-all', function ( e ) {
			e.preventDefault();
			$checkboxes.filter( ':visible' ).prop( 'checked', true );
			updateCounts();
		} );

		$form.on( 'click', '.masvideos-tmdb-deselect-all', function ( e ) {
			e.preventDefault();
			$checkboxes.filter( ':visible' ).prop( 'checked', false );
			updateCounts();
		} );

		$form.on( 'click', '.masvideos-tmdb-select-new', function ( e ) {
			e.preventDefault();
			$cards.each( function () {
				var $card = $( this );
				var isNew = ! $card.data( 'existing' );
				$card.find( '.masvideos-tmdb-item-checkbox' ).prop( 'checked', isNew );
			} );
			updateCounts();
		} );

		$searchInput.on( 'input', function () {
			var query = $.trim( $( this ).val() ).toLowerCase();

			$cards.each( function () {
				var $card    = $( this );
				var title    = ( $card.find( '.masvideos-tmdb-field-title' ).val() || '' ).toLowerCase();
				var genres   = ( $card.find( '.masvideos-tmdb-field-genres' ).val() || '' ).toLowerCase();
				var tmdbId   = String( $card.data( 'tmdb-id' ) || '' ).toLowerCase();
				var matches  = ! query || title.indexOf( query ) !== -1 || genres.indexOf( query ) !== -1 || tmdbId.indexOf( query ) !== -1;

				$card.toggle( matches );
			} );
		} );

		$form.on( 'input', '.masvideos-tmdb-field-title', function () {
			var val = $( this ).val();
			$( this ).closest( '.masvideos-tmdb-preview-card' ).find( '.masvideos-tmdb-card-title-text' ).text( val );
		} );

		$form.on( 'input', '.masvideos-tmdb-field-image', function () {
			var url     = $.trim( $( this ).val() );
			var $card   = $( this ).closest( '.masvideos-tmdb-preview-card' );
			var $poster = $card.find( '.masvideos-tmdb-poster-img' );
			var $empty  = $card.find( '.masvideos-tmdb-poster-empty' );

			if ( url ) {
				$poster.attr( 'src', url ).show();
				$empty.hide();
			} else {
				$poster.attr( 'src', '' ).hide();
				$empty.show();
			}
		} );

		$form.find( '.masvideos-tmdb-poster-img' ).on( 'error', function () {
			$( this ).hide().siblings( '.masvideos-tmdb-poster-empty' ).show();
		} );

		updateCounts();
	} );
}( jQuery ) );

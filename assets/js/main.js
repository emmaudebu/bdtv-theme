/**
 * BDTV front end: mobile nav, and video cards that play in the page's player.
 */
( function () {
	'use strict';

	var toggle = document.querySelector( '[data-bdtv-nav-toggle]' );
	if ( toggle ) {
		toggle.addEventListener( 'click', function () {
			var open = toggle.getAttribute( 'aria-expanded' ) !== 'true';
			toggle.setAttribute( 'aria-expanded', String( open ) );
			document.body.classList.toggle( 'nav-open', open );
		} );
	}

	var player = document.querySelector( '[data-bdtv-player]' );
	if ( ! player ) {
		return; // Cards fall back to opening on YouTube.
	}
	var frame = player.querySelector( 'iframe' );
	var title = player.querySelector( '[data-bdtv-player-title]' );

	document.addEventListener( 'click', function ( event ) {
		var card = event.target.closest( '[data-bdtv-embed]' );
		if ( ! card || event.metaKey || event.ctrlKey || event.shiftKey ) {
			return;
		}
		event.preventDefault();
		frame.src = card.getAttribute( 'data-bdtv-embed' );
		var cardTitle = card.querySelector( '.video-card__title' );
		if ( cardTitle ) {
			title.textContent = cardTitle.textContent;
			frame.title = cardTitle.textContent;
		}
		var badge = player.querySelector( '.badge--live' );
		if ( badge ) {
			badge.remove();
		}
		player.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	} );
}() );

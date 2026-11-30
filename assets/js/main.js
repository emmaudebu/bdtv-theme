/**
 * BDTV front end: mobile menu, the broadcast player, channel video
 * switching, tabs and sharing.
 */
( function () {
	'use strict';

	var l10n = window.bdtvL10n || { copied: 'Link copied', nowPlaying: 'Now Playing' };

	/* Mobile menu */

	var toggle = document.querySelector( '[data-bdtv-menu]' );
	if ( toggle ) {
		var drawer = document.getElementById( toggle.getAttribute( 'aria-controls' ) );
		toggle.addEventListener( 'click', function () {
			var open = toggle.getAttribute( 'aria-expanded' ) !== 'true';
			toggle.setAttribute( 'aria-expanded', String( open ) );
			drawer.hidden = ! open;
		} );
	}

	/* Player: swap the poster for the YouTube embed on demand */

	function play( player, embed, title ) {
		var media = player.querySelector( '[data-bdtv-media]' );
		var frame = media.querySelector( 'iframe' );
		if ( ! frame ) {
			frame = document.createElement( 'iframe' );
			frame.setAttribute( 'allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share' );
			frame.setAttribute( 'allowfullscreen', '' );
			Array.prototype.forEach.call( media.children, function ( child ) {
				child.hidden = true;
			} );
			media.appendChild( frame );
		}
		frame.title = title || '';
		frame.src = embed;
		player.classList.add( 'is-playing' );
	}

	// Start the homepage player muted on load (browsers block sound until a
	// click), unless the visitor asked for reduced motion.
	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	document.querySelectorAll( '[data-bdtv-player][data-autoplay]' ).forEach( function ( stage ) {
		if ( ! reduceMotion ) {
			var heading = stage.querySelector( '[data-bdtv-title]' );
			play( stage, stage.getAttribute( 'data-autoplay' ), heading ? heading.textContent : '' );
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-bdtv-play]' );
		if ( ! button ) {
			return;
		}
		var player = button.closest( '[data-bdtv-player]' ) || document.querySelector( '[data-bdtv-player]' );
		if ( player ) {
			var heading = player.querySelector( '[data-bdtv-title]' );
			play( player, player.getAttribute( 'data-embed' ), heading ? heading.textContent : '' );
		}
	} );

	/* Channel: cards and queue items play in the page's player */

	var player = document.querySelector( '[data-bdtv-player]' );

	function setText( selector, value ) {
		var el = player.querySelector( selector );
		if ( el ) {
			el.textContent = value;
			el.hidden = ! value;
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var item = event.target.closest( '[data-bdtv-select]' );
		if ( ! item || ! player ) {
			return;
		}
		var id = item.getAttribute( 'data-bdtv-select' );
		var title = item.getAttribute( 'data-title' );

		player.setAttribute( 'data-video-id', id );
		player.setAttribute( 'data-embed', item.getAttribute( 'data-embed' ) );
		setText( '[data-bdtv-title]', title );
		setText( '[data-bdtv-desc]', item.getAttribute( 'data-desc' ) );
		setText( '[data-bdtv-meta]', item.getAttribute( 'data-meta' ) );
		var poster = player.querySelector( '[data-bdtv-poster]' );
		if ( poster ) {
			poster.src = item.getAttribute( 'data-thumb' );
		}
		play( player, item.getAttribute( 'data-embed' ), title );

		// Mark the matching queue item as now playing.
		document.querySelectorAll( '.queue__item' ).forEach( function ( row ) {
			var current = row.getAttribute( 'data-bdtv-select' ) === id;
			var label = row.querySelector( '[data-bdtv-queue-label]' );
			row.classList.toggle( 'is-current', current );
			if ( current ) {
				row.setAttribute( 'aria-current', 'true' );
			} else {
				row.removeAttribute( 'aria-current' );
			}
			if ( label ) {
				label.textContent = current ? l10n.nowPlaying : row.getAttribute( 'data-duration' );
			}
		} );

		if ( window.history && window.history.replaceState ) {
			var url = new URL( window.location.href );
			url.searchParams.set( 'v', id );
			window.history.replaceState( null, '', url );
		}
		player.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	} );

	/* Share the current video */

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-bdtv-share]' );
		if ( ! button ) {
			return;
		}
		var heading = document.querySelector( '[data-bdtv-title]' );
		var data = { title: heading ? heading.textContent : document.title, url: window.location.href };
		if ( navigator.share ) {
			navigator.share( data ).catch( function () {} );
		} else if ( navigator.clipboard ) {
			navigator.clipboard.writeText( data.url ).then( function () {
				var label = button.querySelector( '[data-bdtv-share-label]' );
				var original = label.textContent;
				label.textContent = l10n.copied;
				setTimeout( function () {
					label.textContent = original;
				}, 2000 );
			} );
		}
	} );

	/* Tabs (WAI-ARIA pattern with arrow keys) */

	document.querySelectorAll( '[data-bdtv-tabs]' ).forEach( function ( group ) {
		var tabs = Array.prototype.slice.call( group.querySelectorAll( '[role="tab"]' ) );

		function select( tab, focus ) {
			tabs.forEach( function ( other ) {
				var on = other === tab;
				other.setAttribute( 'aria-selected', String( on ) );
				other.tabIndex = on ? 0 : -1;
				document.getElementById( other.getAttribute( 'aria-controls' ) ).hidden = ! on;
			} );
			if ( focus ) {
				tab.focus();
			}
		}

		tabs.forEach( function ( tab, index ) {
			tab.addEventListener( 'click', function () {
				select( tab, false );
			} );
			tab.addEventListener( 'keydown', function ( event ) {
				var next = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[ event.key ];
				if ( next === undefined ) {
					return;
				}
				event.preventDefault();
				select( tabs[ ( next + tabs.length ) % tabs.length ], true );
			} );
		} );
	} );
}() );

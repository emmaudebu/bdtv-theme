/**
 * BDTV Control Room: section tabs, schedule day tabs, unsaved-changes
 * state, API key reveal and live market previews.
 */
( function () {
	'use strict';

	var l10n = window.bdtvAdmin || {};
	var root = document.querySelector( '.bx' );
	if ( ! root ) {
		return;
	}
	root.classList.add( 'bx-js' );

	function store( key, value ) {
		try {
			if ( undefined === value ) {
				return sessionStorage.getItem( key );
			}
			sessionStorage.setItem( key, value );
		} catch ( e ) {}
		return null;
	}

	/* Sections: the hash, else the last one used (so saving returns to it) */

	var tabs = root.querySelectorAll( '[data-bx-tab]' );
	var panels = root.querySelectorAll( '[data-bx-panel]' );

	function showSection( id, focus ) {
		var known = Array.prototype.some.call( panels, function ( panel ) {
			return panel.id === id;
		} );
		if ( ! known ) {
			id = panels[ 0 ].id;
		}
		panels.forEach( function ( panel ) {
			panel.classList.toggle( 'is-active', panel.id === id );
		} );
		tabs.forEach( function ( tab ) {
			var on = tab.getAttribute( 'data-bx-tab' ) === id;
			tab.classList.toggle( 'is-active', on );
			if ( on ) {
				tab.setAttribute( 'aria-current', 'page' );
				// Narrow screens: keep the chosen section visible in the scrolling strip.
				tab.parentNode.scrollLeft = tab.offsetLeft - 8;
			} else {
				tab.removeAttribute( 'aria-current' );
			}
		} );
		store( 'bdtv-admin-section', id );
		if ( focus && window.innerWidth < 1024 ) {
			root.querySelector( '.bx-panels' ).scrollIntoView( { block: 'start' } );
		}
	}

	tabs.forEach( function ( tab ) {
		tab.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			var id = tab.getAttribute( 'data-bx-tab' );
			history.replaceState( null, '', '#' + id );
			showSection( id, true );
		} );
	} );
	window.addEventListener( 'hashchange', function () {
		showSection( location.hash.slice( 1 ) );
	} );
	showSection( location.hash.slice( 1 ) || store( 'bdtv-admin-section' ) || '' );

	/* Schedule: one day at a time, with a live programme count */

	var days = root.querySelectorAll( '[data-bx-day]' );

	function showDay( day ) {
		days.forEach( function ( button ) {
			button.setAttribute( 'aria-selected', String( button.getAttribute( 'data-bx-day' ) === day ) );
			button.tabIndex = button.getAttribute( 'data-bx-day' ) === day ? 0 : -1;
		} );
		root.querySelectorAll( '[data-bx-day-panel]' ).forEach( function ( panel ) {
			panel.classList.toggle( 'is-active', panel.getAttribute( 'data-bx-day-panel' ) === day );
		} );
	}

	days.forEach( function ( button, index ) {
		button.addEventListener( 'click', function () {
			showDay( button.getAttribute( 'data-bx-day' ) );
		} );
		button.addEventListener( 'keydown', function ( event ) {
			var step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[ event.key ];
			if ( ! step ) {
				return;
			}
			event.preventDefault();
			var next = days[ ( index + step + days.length ) % days.length ];
			next.focus();
			showDay( next.getAttribute( 'data-bx-day' ) );
		} );
	} );
	var today = root.querySelector( '[data-bx-day][aria-selected="true"]' ) || days[ 0 ];
	if ( today ) {
		showDay( today.getAttribute( 'data-bx-day' ) );
	}

	root.querySelectorAll( '[data-bx-day-panel] textarea' ).forEach( function ( area ) {
		var panel = area.closest( '[data-bx-day-panel]' );
		var count = root.querySelector( '[data-bx-day="' + panel.getAttribute( 'data-bx-day-panel' ) + '"] [data-bx-day-count]' );
		area.addEventListener( 'input', function () {
			var n = area.value.split( /\n/ ).filter( function ( line ) {
				return line.trim();
			} ).length;
			count.textContent = n ? ( 1 === n ? l10n.entry : l10n.entries.replace( '%d', n ) ) : l10n.empty;
		} );
	} );

	/* API key: show or hide */

	root.querySelectorAll( '[data-bx-reveal]' ).forEach( function ( button ) {
		var input = document.getElementById( button.getAttribute( 'data-bx-reveal' ) );
		button.addEventListener( 'click', function () {
			var hidden = 'password' === input.type;
			input.type = hidden ? 'text' : 'password';
			button.textContent = hidden ? l10n.hide : l10n.show;
		} );
	} );

	/* Market strip: preview each figure as the ticker will show it */

	root.querySelectorAll( '[data-bx-ticker]' ).forEach( function ( card ) {
		var value = card.querySelector( '[data-bx-ticker-value]' );
		var change = card.querySelector( '[data-bx-ticker-change]' );
		function update() {
			var v = card.querySelector( '[data-bx-ticker-input="value"]' ).value.trim();
			var c = card.querySelector( '[data-bx-ticker-input="change"]' ).value.trim();
			value.textContent = v || '—';
			change.textContent = c;
			change.classList.toggle( 'is-up', '+' === c.charAt( 0 ) );
			change.classList.toggle( 'is-down', '-' === c.charAt( 0 ) );
		}
		card.addEventListener( 'input', update );
		update();
	} );

	/* Unsaved changes */

	var form = root.querySelector( '[data-bx-form]' );
	var bar = root.querySelector( '[data-bx-savebar]' );
	var stateText = root.querySelector( '[data-bx-state-text]' );
	var dirty = false;

	function markDirty() {
		if ( dirty ) {
			return;
		}
		dirty = true;
		bar.classList.add( 'is-dirty' );
		stateText.textContent = l10n.unsaved;
	}
	form.addEventListener( 'input', markDirty );
	form.addEventListener( 'change', markDirty );
	form.addEventListener( 'submit', function () {
		dirty = false;
	} );
	window.addEventListener( 'beforeunload', function ( event ) {
		if ( dirty ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );

	/* Saved / cache-cleared toast */

	var toast = root.querySelector( '[data-bx-toast]' );
	if ( toast ) {
		setTimeout( function () {
			toast.remove();
		}, 5000 );
		var url = new URL( location.href );
		url.searchParams.delete( 'settings-updated' );
		url.searchParams.delete( 'cache-cleared' );
		history.replaceState( null, '', url );
	}
}() );

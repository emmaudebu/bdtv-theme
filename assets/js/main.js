/**
 * BDTV front end: mobile menu, the broadcast player, channel video
 * switching, tabs and sharing.
 */
( function () {
	'use strict';

	var l10n = window.bdtvL10n || {};
	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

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

	/* Colour mode: light, warm or dark, remembered per visitor */

	function showMode( mode ) {
		document.querySelectorAll( '[data-bdtv-mode]' ).forEach( function ( button ) {
			var on = button.getAttribute( 'data-bdtv-mode' ) === mode;
			button.setAttribute( 'aria-pressed', String( on ) );
			button.classList.toggle( 'btn-neutral', on );
		} );
	}
	// Themes are named {design prefix}-{mode}, e.g. stream-dark.
	var root = document.documentElement;
	var prefix = root.getAttribute( 'data-design' ) || 'stream';
	showMode( ( root.getAttribute( 'data-theme' ) || '' ).replace( prefix + '-', '' ) );

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-bdtv-mode]' );
		if ( ! button ) {
			return;
		}
		var mode = button.getAttribute( 'data-bdtv-mode' );
		root.setAttribute( 'data-theme', prefix + '-' + mode );
		showMode( mode );
		try {
			localStorage.setItem( 'bdtv-colour-mode', mode );
		} catch ( e ) {}
	} );

	/* Homepage player layout: chosen by the visitor, default from Settings */

	function showHero( layout ) {
		document.querySelectorAll( '[data-bdtv-hero]' ).forEach( function ( button ) {
			button.setAttribute( 'aria-pressed', String( button.getAttribute( 'data-bdtv-hero' ) === layout ) );
		} );
	}
	showHero( root.getAttribute( 'data-hero' ) );

	// Phones have no switch and always use the phone layout (Settings → BDTV);
	// crossing the breakpoint (rotating a tablet, resizing) re-applies the right one.
	var phone = window.matchMedia ? window.matchMedia( '(max-width: 767px)' ) : null;
	function applyHero() {
		var layout = root.getAttribute( 'data-hero-default' );
		if ( phone && phone.matches ) {
			layout = root.getAttribute( 'data-hero-phone' );
		} else {
			try {
				layout = localStorage.getItem( 'bdtv-hero-layout' ) || layout;
			} catch ( e ) {}
		}
		if ( layout ) {
			root.setAttribute( 'data-hero', layout );
			showHero( layout );
		}
	}
	/* Footer: link columns fold away on phones and stay open elsewhere */

	var folds = document.querySelectorAll( '[data-bdtv-fold]' );
	function applyFolds() {
		folds.forEach( function ( fold ) {
			fold.open = ! ( phone && phone.matches );
		} );
	}
	applyFolds();

	if ( phone && phone.addEventListener ) {
		phone.addEventListener( 'change', function () {
			applyHero();
			applyFolds();
		} );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-bdtv-hero]' );
		if ( ! button ) {
			return;
		}
		var layout = button.getAttribute( 'data-bdtv-hero' );
		root.setAttribute( 'data-hero', layout );
		showHero( layout );
		try {
			localStorage.setItem( 'bdtv-hero-layout', layout );
		} catch ( e ) {}
	} );

	/* Streaming rows: arrow buttons scroll by most of a screen */

	document.querySelectorAll( '[data-bdtv-row]' ).forEach( function ( row ) {
		var track = row.querySelector( '[data-bdtv-row-track]' );
		var prev = row.querySelector( '[data-bdtv-row-prev]' );
		var next = row.querySelector( '[data-bdtv-row-next]' );
		if ( ! track || ! prev || ! next ) {
			return;
		}
		function update() {
			prev.disabled = track.scrollLeft < 8;
			next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
			// Edge fades follow the scroll position (streaming.css).
			row.classList.toggle( 'is-scrolled', ! prev.disabled );
			row.classList.toggle( 'is-end', next.disabled );
		}
		function go( direction ) {
			track.scrollBy( { left: direction * track.clientWidth * 0.85, behavior: reduceMotion ? 'auto' : 'smooth' } );
		}
		prev.addEventListener( 'click', function () {
			go( -1 );
		} );
		next.addEventListener( 'click', function () {
			go( 1 );
		} );
		track.addEventListener( 'scroll', update, { passive: true } );
		update();
	} );

	/* Chip bars: arrow buttons, edge fades, selected chip kept in view */

	document.querySelectorAll( '[data-bdtv-chipbar]' ).forEach( function ( bar ) {
		var track = bar.querySelector( '[data-bdtv-chip-track]' );
		var prev = bar.querySelector( '[data-bdtv-chip-prev]' );
		var next = bar.querySelector( '[data-bdtv-chip-next]' );
		function update() {
			var atStart = track.scrollLeft < 4;
			var atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
			bar.classList.toggle( 'is-scrolled', ! atStart );
			bar.classList.toggle( 'is-end', atEnd );
			prev.disabled = atStart;
			next.disabled = atEnd;
		}
		function go( direction ) {
			track.scrollBy( { left: direction * track.clientWidth * 0.7, behavior: reduceMotion ? 'auto' : 'smooth' } );
		}
		prev.addEventListener( 'click', function () {
			go( -1 );
		} );
		next.addEventListener( 'click', function () {
			go( 1 );
		} );
		track.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		track.addEventListener( 'click', function ( event ) {
			var chip = event.target.closest( '[role="tab"]' );
			if ( chip ) {
				track.scrollTo( { left: chip.offsetLeft - track.clientWidth / 2 + chip.offsetWidth / 2, behavior: reduceMotion ? 'auto' : 'smooth' } );
			}
		} );
		update();
	} );

	/* Live progress on the programme on air (Today on BDTV) */

	var progress = document.querySelectorAll( '[data-bdtv-progress]' );
	function tick() {
		var now = Date.now() / 1000;
		progress.forEach( function ( bar ) {
			var start = Number( bar.getAttribute( 'data-start' ) );
			var end = Number( bar.getAttribute( 'data-end' ) );
			var pct = Math.min( 100, Math.max( 0, ( ( now - start ) / ( end - start ) ) * 100 ) );
			bar.firstElementChild.style.width = pct.toFixed( 1 ) + '%';
			bar.setAttribute( 'aria-valuenow', String( Math.round( pct ) ) );
			var left = bar.parentNode.querySelector( '[data-bdtv-progress-left]' );
			if ( left ) {
				left.textContent = ( l10n.minLeft || '%d min left' ).replace( '%d', Math.max( 0, Math.ceil( ( end - now ) / 60 ) ) );
			}
		} );
	}
	if ( progress.length ) {
		setInterval( tick, 30000 );
	}

	/* YouTube IFrame API, loaded the first time a video plays */

	var apiReady = null;
	function loadApi() {
		if ( ! apiReady ) {
			apiReady = new Promise( function ( resolve ) {
				if ( window.YT && window.YT.Player ) {
					resolve();
					return;
				}
				var previous = window.onYouTubeIframeAPIReady;
				window.onYouTubeIframeAPIReady = function () {
					if ( previous ) {
						previous();
					}
					resolve();
				};
				var script = document.createElement( 'script' );
				script.src = 'https://www.youtube.com/iframe_api';
				script.async = true;
				document.head.appendChild( script );
			} );
		}
		return apiReady;
	}

	function clock( seconds ) {
		seconds = Math.max( 0, Math.floor( seconds || 0 ) );
		var h = Math.floor( seconds / 3600 );
		var m = Math.floor( ( seconds % 3600 ) / 60 );
		var s = String( seconds % 60 ).padStart( 2, '0' );
		return h ? h + ':' + String( m ).padStart( 2, '0' ) + ':' + s : m + ':' + s;
	}

	/**
	 * One player stage: poster until played, then a chromeless YouTube
	 * player driven by the BDTV control bar underneath it.
	 */
	function Stage( el ) {
		this.el = el;
		this.screen = el.querySelector( '[data-bdtv-screen]' );
		this.media = el.querySelector( '[data-bdtv-media]' );
		this.controls = el.querySelector( '[data-bdtv-controls]' );
		this.seek = el.querySelector( '[data-bdtv-seek]' );
		this.volume = el.querySelector( '[data-bdtv-volume]' );
		this.time = el.querySelector( '[data-bdtv-time]' );
		this.player = null;
		this.starting = false;
		this.seeking = false;
		this.bind();
		this.setupFloat();
	}

	Stage.prototype.$ = function ( selector ) {
		return this.el.querySelector( selector );
	};

	Stage.prototype.start = function ( muted ) {
		var self = this;
		if ( this.player ) {
			if ( ! muted ) {
				this.unmute();
			}
			this.player.playVideo();
			return;
		}
		if ( this.starting ) {
			this.wantSound = this.wantSound || ! muted;
			return;
		}
		this.starting = true;
		this.wantSound = ! muted;

		loadApi().then( function () {
			var mount = document.createElement( 'div' );
			self.poster = Array.prototype.slice.call( self.media.children );
			self.poster.forEach( function ( child ) {
				child.hidden = true;
			} );
			self.media.appendChild( mount );
			self.player = new window.YT.Player( mount, {
				host: 'https://www.youtube-nocookie.com',
				videoId: self.el.getAttribute( 'data-video-id' ),
				playerVars: {
					autoplay: 1,
					mute: self.wantSound ? 0 : 1,
					controls: 0,
					disablekb: 1,
					fs: 0,
					rel: 0,
					iv_load_policy: 3,
					playsinline: 1,
					cc_load_policy: 0,
					start: self.startAt || 0,
				},
				events: {
					onReady: function () {
						self.ready();
					},
					onStateChange: function ( event ) {
						if ( 1 === event.data ) {
							self.tidy();
						}
						self.changed( event.data );
						self.checkFloat();
					},
				},
			} );
		} );
	};

	/**
	 * Phones: YouTube draws auto-captions over muted video; switch them off.
	 * Called on ready and on each new video, since the module reloads.
	 */
	Stage.prototype.tidy = function () {
		if ( phone && phone.matches && this.player && this.player.unloadModule ) {
			try {
				this.player.unloadModule( 'captions' );
				this.player.unloadModule( 'cc' );
			} catch ( e ) {}
		}
	};

	Stage.prototype.ready = function () {
		var self = this;
		var heading = this.$( '[data-bdtv-title]' );
		this.starting = false;
		this.tidy();
		this.player.getIframe().title = heading ? heading.textContent : '';
		this.el.classList.add( 'has-player' );
		this.controls.hidden = false;
		if ( this.wantSound ) {
			this.unmute();
		}
		this.player.playVideo();
		// Browsers may refuse sound after a page change: carry on muted instead.
		if ( this.mini && this.wantSound ) {
			setTimeout( function () {
				var state = self.player ? self.player.getPlayerState() : 1;
				if ( 1 !== state && 3 !== state ) {
					self.player.mute();
					self.player.playVideo();
				}
			}, 2500 );
		}
		this.sync();
		this.timer = setInterval( function () {
			self.sync();
		}, 250 );
		this.audience();
	};

	Stage.prototype.changed = function ( state ) {
		var YTState = window.YT.PlayerState;
		var playing = state === YTState.PLAYING || state === YTState.BUFFERING;
		this.el.classList.toggle( 'is-paused', ! playing );
		if ( state === YTState.PAUSED && this.el.classList.contains( 'is-live' ) ) {
			this.behind = true;
		}
		var button = this.$( '[data-bdtv-toggle]' );
		button.setAttribute( 'aria-label', button.getAttribute( playing ? 'data-label-pause' : 'data-label-play' ) );
		// Back to the BDTV poster instead of YouTube's end screen.
		if ( state === YTState.ENDED && this.mini ) {
			this.closeMini();
			return;
		}
		if ( state === YTState.ENDED ) {
			var next = nextInPlaylist();
			if ( next ) {
				select( next, false );
				return;
			}
			this.reset();
		}
	};

	Stage.prototype.reset = function () {
		clearInterval( this.timer );
		if ( this.player ) {
			this.player.destroy();
			this.player = null;
		}
		var poster = this.poster || [];
		Array.prototype.slice.call( this.media.children ).forEach( function ( child ) {
			if ( poster.indexOf( child ) === -1 ) {
				child.remove();
			} else {
				child.hidden = false;
			}
		} );
		this.el.classList.remove( 'has-player', 'is-paused', 'is-muted' );
		this.controls.hidden = true;
		if ( document.fullscreenElement === this.screen ) {
			document.exitFullscreen();
		}
	};

	Stage.prototype.sync = function () {
		var p = this.player;
		if ( ! p || ! p.getDuration ) {
			return;
		}
		var duration = p.getDuration() || 0;
		var current = p.getCurrentTime() || 0;
		var live = this.el.classList.contains( 'is-live' );

		if ( live ) {
			// getDuration() is stale for live streams, so "behind" means the
			// viewer paused or skipped back since joining the live edge.
			this.$( '[data-bdtv-live-label]' ).textContent = this.behind ? ( l10n.goLive || 'Go Live' ) : ( l10n.live || 'Live' );
			this.el.classList.toggle( 'is-behind', !! this.behind );
			this.$( '[data-bdtv-golive]' ).classList.toggle( 'btn-primary', ! this.behind );
			this.$( '[data-bdtv-golive]' ).classList.toggle( 'btn-ghost', !! this.behind );
		} else if ( duration && ! this.seeking ) {
			this.seek.value = Math.round( ( current / duration ) * 1000 );
			this.showTime( clock( current ), clock( duration ) );
		}

		var muted = p.isMuted();
		this.el.classList.toggle( 'is-muted', muted );
		var mute = this.$( '[data-bdtv-mute]' );
		mute.setAttribute( 'aria-label', mute.getAttribute( muted ? 'data-label-unmute' : 'data-label-mute' ) );
		mute.classList.toggle( 'btn-primary', muted );
		mute.classList.toggle( 'btn-circle', ! muted );
		mute.classList.toggle( 'btn-ghost', ! muted );
		if ( document.activeElement !== this.volume ) {
			this.volume.value = muted ? 0 : p.getVolume();
		}
	};

	/**
	 * The time beside the controls; phones drop the length when the row is
	 * tight (src/css/theme.css).
	 *
	 * @param {string} now    Time played.
	 * @param {string} length Video length.
	 */
	Stage.prototype.showTime = function ( now, length ) {
		this.time.firstChild.textContent = now;
		this.time.lastChild.textContent = ' / ' + length;
	};

	Stage.prototype.unmute = function () {
		this.player.unMute();
		if ( this.player.getVolume() < 10 ) {
			this.player.setVolume( 70 );
		}
	};

	Stage.prototype.togglePlay = function () {
		if ( ! this.player ) {
			this.start( false );
			return;
		}
		if ( this.player.getPlayerState() === window.YT.PlayerState.PLAYING ) {
			this.player.pauseVideo();
		} else {
			this.player.playVideo();
		}
	};

	Stage.prototype.toggleMute = function () {
		if ( this.player.isMuted() ) {
			this.unmute();
		} else {
			this.player.mute();
		}
		this.sync();
	};

	Stage.prototype.toggleFullscreen = function () {
		if ( document.fullscreenElement ) {
			document.exitFullscreen();
		} else if ( this.screen.requestFullscreen ) {
			this.screen.requestFullscreen();
		}
	};

	Stage.prototype.skip = function ( seconds ) {
		if ( this.player ) {
			this.player.seekTo( Math.max( 0, this.player.getCurrentTime() + seconds ), true );
			if ( seconds < 0 && this.el.classList.contains( 'is-live' ) ) {
				this.behind = true;
			}
		}
	};

	/** Switch to another video (Channel page). */
	Stage.prototype.load = function ( item, keepMute ) {
		var id = item.getAttribute( 'data-bdtv-select' );
		var self = this;
		this.behind = false;
		this.el.setAttribute( 'data-video-id', id );
		this.el.classList.toggle( 'is-live', item.getAttribute( 'data-live' ) === '1' );
		[ [ '[data-bdtv-title]', 'data-title' ], [ '[data-bdtv-desc]', 'data-desc' ], [ '[data-bdtv-meta]', 'data-meta' ] ].forEach( function ( pair ) {
			var el = self.$( pair[ 0 ] );
			if ( el ) {
				el.textContent = item.getAttribute( pair[ 1 ] );
				el.hidden = ! el.textContent;
			}
		} );
		var poster = this.$( '[data-bdtv-poster]' );
		if ( poster ) {
			poster.src = item.getAttribute( 'data-thumb' );
		}
		this.$( '[data-bdtv-mini-title]' ).textContent = item.getAttribute( 'data-title' );
		this.showTime( '0:00', item.getAttribute( 'data-duration' ) || '0:00' );
		this.seek.value = 0;

		if ( this.player ) {
			this.player.loadVideoById( id );
			if ( ! keepMute ) {
				this.unmute();
			}
			this.player.getIframe().title = item.getAttribute( 'data-title' );
			this.audience();
		} else {
			this.start( false );
		}
	};

	/*
	 * Audience in the control bar (inc/viewers.php): people watching a live
	 * stream now, refreshed every minute while the page is in view, or a
	 * video's total views. The number counts up to each new figure. The
	 * mini player leaves it out.
	 */
	Stage.prototype.audience = function () {
		var self = this;
		var box = this.$( '[data-bdtv-viewers]' );
		var id = this.el.getAttribute( 'data-video-id' );
		clearTimeout( this.audienceTimer );
		if ( ! box || ! l10n.audience || this.mini || ! window.fetch ) {
			return;
		}
		if ( document.hidden ) {
			this.audienceTimer = setTimeout( function () {
				self.audience();
			}, 60000 );
			return;
		}
		fetch( l10n.audience + encodeURIComponent( id ) )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( data ) {
				// Another video may have been chosen meanwhile.
				if ( id !== self.el.getAttribute( 'data-video-id' ) ) {
					return;
				}
				var live = !! ( data && data.live && null !== data.watching );
				var value = data ? ( live ? data.watching : data.views ) : 0;
				if ( ! data || ( ! live && ! value ) ) {
					box.hidden = true;
					return;
				}
				box.classList.toggle( 'is-live', live );
				box.querySelector( '[data-bdtv-viewers-label]' ).textContent = live ? l10n.watching : ( 1 === value ? l10n.view : l10n.views );
				box.hidden = false;
				self.countTo( box, value, live );
				if ( live ) {
					self.audienceTimer = setTimeout( function () {
						self.audience();
					}, 60000 );
				}
			} )
			.catch( function () {} );
	};

	Stage.prototype.countTo = function ( box, value, live ) {
		var count = box.querySelector( '[data-bdtv-viewers-count]' );
		var from = parseInt( box.getAttribute( 'data-value' ), 10 ) || 0;
		// Live: every viewer counts (1,245). Views: short form (12K).
		var format = live || ! window.Intl ? function ( n ) {
			return Math.round( n ).toLocaleString();
		} : function ( n ) {
			return new Intl.NumberFormat( undefined, { notation: 'compact', maximumFractionDigits: 1 } ).format( Math.round( n ) );
		};
		var started = null;
		box.setAttribute( 'data-value', value );
		box.title = format( value ) + ' ' + box.querySelector( '[data-bdtv-viewers-label]' ).textContent;
		box.classList.remove( 'is-up', 'is-down' );
		if ( from && from !== value ) {
			box.classList.add( value > from ? 'is-up' : 'is-down' );
			setTimeout( function () {
				box.classList.remove( 'is-up', 'is-down' );
			}, 1600 );
		}
		if ( reduceMotion || from === value ) {
			count.textContent = format( value );
			return;
		}
		cancelAnimationFrame( this.countFrame );
		var step = function ( now ) {
			started = started || now;
			var t = Math.min( 1, ( now - started ) / 900 );
			count.textContent = format( from + ( value - from ) * ( 1 - Math.pow( 1 - t, 3 ) ) );
			if ( t < 1 ) {
				this.countFrame = requestAnimationFrame( step );
			}
		}.bind( this );
		this.countFrame = requestAnimationFrame( step );
	};

	/*
	 * Mini player: while a video plays out of view, the screen (video and
	 * controls) is pinned to a corner. The same element moves, so the video
	 * never reloads; a spacer of the same height holds its place on the page.
	 */
	Stage.prototype.setupFloat = function () {
		var self = this;
		this.floatSide = l10n.floating;
		if ( this.mini ) {
			return;
		}
		if ( ! this.floatSide || 'off' === this.floatSide || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		this.observer = new window.IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					self.offView = entry.intersectionRatio < 0.35;
					if ( ! self.offView ) {
						self.floatDismissed = false;
					}
				} );
				self.checkFloat();
			},
			{ threshold: [ 0, 0.35, 1 ] }
		);
		this.observer.observe( this.screen );

		this.$( '[data-bdtv-float-back]' ).addEventListener( 'click', function () {
			( self.spacer || self.screen ).scrollIntoView( { behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' } );
		} );
		this.$( '[data-bdtv-float-close]' ).addEventListener( 'click', function () {
			self.floatDismissed = true;
			if ( self.player ) {
				self.player.pauseVideo();
			}
			self.checkFloat();
		} );
	};

	Stage.prototype.checkFloat = function () {
		if ( ! this.observer ) {
			return;
		}
		var state = this.player && this.player.getPlayerState ? this.player.getPlayerState() : -1;
		var playing = 1 === state || 3 === state;
		// Once floating, a pause keeps it docked so the visitor can resume.
		var want = this.offView && ! this.floatDismissed && ! document.fullscreenElement && ( this.floating || playing );
		if ( want && ! this.floating ) {
			this.float();
		} else if ( ! want && this.floating ) {
			this.unfloat();
		}
	};

	Stage.prototype.float = function () {
		this.spacer = document.createElement( 'div' );
		this.spacer.className = 'stage__spacer';
		this.spacer.style.height = this.screen.offsetHeight + 'px';
		this.screen.parentNode.insertBefore( this.spacer, this.screen );
		this.observer.unobserve( this.screen );
		this.observer.observe( this.spacer );
		this.screen.classList.add( 'is-floating', 'is-float-' + this.floatSide );
		// A fixed element cannot rise above a stacking context it sits in (e.g.
		// the hero's isolation), so lift each such ancestor while docked.
		this.hosts = [];
		for ( var node = this.screen.parentElement; node && node !== document.body; node = node.parentElement ) {
			var css = window.getComputedStyle( node );
			if ( 'isolate' === css.isolation || ( 'static' !== css.position && 'auto' !== css.zIndex ) || 'none' !== css.transform || 'none' !== css.filter ) {
				this.hosts.push( { node: node, zIndex: node.style.zIndex, position: node.style.position } );
				node.style.zIndex = '80';
				if ( 'static' === css.position ) {
					node.style.position = 'relative';
				}
			}
		}
		this.floating = true;
	};

	/**
	 * Close the carried-over player and forget the video.
	 */
	Stage.prototype.closeMini = function () {
		clearInterval( this.timer );
		if ( this.player ) {
			this.player.destroy();
			this.player = null;
		}
		this.el.remove();
		forgetMini();
	};

	Stage.prototype.unfloat = function () {
		this.screen.classList.remove( 'is-floating', 'is-float-left', 'is-float-right' );
		( this.hosts || [] ).forEach( function ( host ) {
			host.node.style.zIndex = host.zIndex;
			host.node.style.position = host.position;
		} );
		this.observer.unobserve( this.spacer );
		this.spacer.remove();
		this.spacer = null;
		this.observer.observe( this.screen );
		this.floating = false;
	};

	Stage.prototype.bind = function () {
		var self = this;

		this.$( '[data-bdtv-toggle]' ).addEventListener( 'click', function () {
			self.togglePlay();
		} );
		this.$( '[data-bdtv-mute]' ).addEventListener( 'click', function () {
			self.toggleMute();
		} );
		// Reloading a live stream joins it at the live edge.
		this.$( '[data-bdtv-golive]' ).addEventListener( 'click', function () {
			if ( self.player && self.behind ) {
				self.behind = false;
				self.player.loadVideoById( self.el.getAttribute( 'data-video-id' ) );
				self.sync();
			}
		} );

		var fullscreen = this.$( '[data-bdtv-fullscreen]' );
		if ( ! document.fullscreenEnabled ) {
			fullscreen.hidden = true; // iPhone Safari only allows native video fullscreen.
		}
		fullscreen.addEventListener( 'click', function () {
			self.toggleFullscreen();
		} );
		document.addEventListener( 'fullscreenchange', function () {
			var on = document.fullscreenElement === self.screen;
			self.el.classList.toggle( 'is-fullscreen', on );
			fullscreen.setAttribute( 'aria-label', fullscreen.getAttribute( on ? 'data-label-exit' : 'data-label-enter' ) );
		} );

		this.seek.addEventListener( 'input', function () {
			self.seeking = true;
			if ( self.player ) {
				var target = ( self.seek.value / 1000 ) * self.player.getDuration();
				self.time.textContent = clock( target ) + ' / ' + clock( self.player.getDuration() );
				self.player.seekTo( target, true );
			}
		} );
		this.seek.addEventListener( 'change', function () {
			self.seeking = false;
		} );

		this.volume.addEventListener( 'input', function () {
			if ( ! self.player ) {
				return;
			}
			var value = Number( self.volume.value );
			self.player.setVolume( value );
			if ( value > 0 ) {
				self.player.unMute();
			} else {
				self.player.mute();
			}
		} );

		// Keyboard shortcuts while focus is in the player (not on a slider).
		this.screen.addEventListener( 'keydown', function ( event ) {
			if ( ! self.player || event.target.type === 'range' || event.altKey || event.ctrlKey || event.metaKey ) {
				return;
			}
			var actions = {
				' ': function () {
					self.togglePlay();
				},
				k: function () {
					self.togglePlay();
				},
				m: function () {
					self.toggleMute();
				},
				f: function () {
					self.toggleFullscreen();
				},
				ArrowLeft: function () {
					self.skip( -5 );
				},
				ArrowRight: function () {
					self.skip( 5 );
				},
			};
			var action = actions[ event.key.length === 1 ? event.key.toLowerCase() : event.key ];
			if ( action && ( event.key !== ' ' || event.target.tagName !== 'BUTTON' ) ) {
				event.preventDefault();
				action();
			}
		} );
	};

	var stages = Array.prototype.map.call( document.querySelectorAll( '[data-bdtv-player]' ), function ( el ) {
		return new Stage( el );
	} );
	var mainStage = stages[ 0 ];

	/*
	 * Keep playing on other pages (Settings → BDTV → Mini player): leaving a
	 * page while a video plays remembers it and the moment it reached; the
	 * next page resumes it in the mini player, or in its own player when it
	 * shows the same video.
	 */
	var MINI_KEY = 'bdtv-mini';
	var miniStage = null;

	function forgetMini() {
		try {
			sessionStorage.removeItem( MINI_KEY );
		} catch ( e ) {}
	}

	function rememberMini() {
		var playing = ( miniStage ? [ miniStage ] : [] ).concat( stages ).filter( function ( stage ) {
			var state = stage.player && stage.player.getPlayerState ? stage.player.getPlayerState() : -1;
			return 1 === state || 3 === state;
		} )[ 0 ];
		if ( ! playing ) {
			forgetMini();
			return;
		}
		var title = playing.$( '[data-bdtv-mini-title]' );
		try {
			sessionStorage.setItem(
				MINI_KEY,
				JSON.stringify( {
					id: playing.el.getAttribute( 'data-video-id' ),
					title: title ? title.textContent : '',
					time: Math.floor( playing.player.getCurrentTime() || 0 ),
					live: playing.el.classList.contains( 'is-live' ),
					muted: playing.player.isMuted(),
					at: Date.now(),
				} )
			);
		} catch ( e ) {}
	}

	function storedMini() {
		try {
			var saved = JSON.parse( sessionStorage.getItem( MINI_KEY ) || 'null' );
			// Only a fresh hand-over: an old one would surprise the visitor.
			return saved && saved.id && Date.now() - saved.at < 30 * 60 * 1000 ? saved : null;
		} catch ( e ) {
			return null;
		}
	}

	if ( l10n.persist ) {
		window.addEventListener( 'pagehide', rememberMini );

		var saved = storedMini();
		var template = document.getElementById( 'bdtv-mini' );
		var same = saved && stages.filter( function ( stage ) {
			return stage.el.getAttribute( 'data-video-id' ) === saved.id;
		} )[ 0 ];

		if ( same && ! saved.live ) {
			// This page plays the same video: pick up where it left off.
			same.startAt = saved.time;
		} else if ( saved && template && ! stages.length ) {
			var el = template.content.firstElementChild.cloneNode( true );
			el.setAttribute( 'data-video-id', saved.id );
			el.classList.toggle( 'is-live', !! saved.live );
			el.querySelector( '[data-bdtv-mini-title]' ).textContent = saved.title;
			el.querySelector( '[data-bdtv-title]' ).textContent = saved.title;
			el.querySelector( '[data-bdtv-poster]' ).src = 'https://i.ytimg.com/vi/' + encodeURIComponent( saved.id ) + '/hqdefault.jpg';
			document.body.appendChild( el );

			miniStage = Object.create( Stage.prototype );
			miniStage.mini = true;
			Stage.call( miniStage, el );
			miniStage.startAt = saved.live ? 0 : saved.time;
			var side = l10n.floating && 'off' !== l10n.floating ? l10n.floating : 'right';
			miniStage.screen.classList.add( 'is-floating', 'is-float-' + side );
			miniStage.floating = true;

			el.querySelector( '[data-bdtv-float-back]' ).addEventListener( 'click', function () {
				rememberMini();
				window.location.href = l10n.channel + ( l10n.channel.indexOf( '?' ) > -1 ? '&' : '?' ) + 'v=' + encodeURIComponent( saved.id );
			} );
			el.querySelector( '[data-bdtv-float-close]' ).addEventListener( 'click', function () {
				miniStage.closeMini();
				miniStage = null;
			} );
			miniStage.start( !! saved.muted );
		}
	}

	// Every player starts muted on load (browsers block sound until a click),
	// unless the visitor prefers reduced motion.
	stages.forEach( function ( stage ) {
		if ( stage.el.hasAttribute( 'data-autoplay' ) && ! reduceMotion ) {
			stage.start( true );
		}
	} );

	// Big play button and "Watch with Sound" start with sound.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-bdtv-play]' );
		if ( ! button || ! mainStage ) {
			return;
		}
		var host = button.closest( '[data-bdtv-player]' );
		var stage = stages.filter( function ( s ) {
			return s.el === host;
		} )[ 0 ] || mainStage;
		stage.start( false );
	} );

	/* Channel: cards and queue items play in the page's player */

	/**
	 * Play a card or queue item in the main player.
	 *
	 * @param {Element} item     Element with data-bdtv-select.
	 * @param {boolean} fromUser A click (unmute and scroll to the player).
	 */
	function select( item, fromUser ) {
		var id = item.getAttribute( 'data-bdtv-select' );
		mainStage.load( item, ! fromUser );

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
				label.textContent = current ? ( l10n.nowPlaying || 'Now Playing' ) : row.getAttribute( 'data-duration' );
			}
		} );

		// Keep the current episode in view inside a scrolling playlist.
		var list = item.closest( '[data-bdtv-playlist]' );
		if ( list ) {
			list.scrollTop = item.offsetTop - 8; // The list is the offset parent.
		}

		if ( window.history && window.history.replaceState ) {
			var url = new URL( window.location.href );
			url.searchParams.set( 'v', id );
			window.history.replaceState( null, '', url );
		}
		if ( fromUser ) {
			mainStage.el.scrollIntoView( { behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' } );
		}
	}

	/**
	 * The queue item after the one now playing; the first item if the
	 * video playing is not in the queue (a playlist was just chosen).
	 */
	function nextInPlaylist() {
		// Only a queue on screen plays through (the homepage hides Up Next in some layouts).
		var items = Array.prototype.slice.call( document.querySelectorAll( '[data-bdtv-playlist] .queue__item' ) ).filter( function ( row ) {
			return row.getClientRects().length > 0;
		} );
		var index = items.findIndex( function ( row ) {
			return row.classList.contains( 'is-current' );
		} );
		return index > -1 ? items[ index + 1 ] || null : items[ 0 ] || null;
	}

	/**
	 * Channel: fill Up Next with the episodes of the archive tab shown.
	 *
	 * @param {Element} panel Archive panel with data-queue-title.
	 */
	function fillQueue( panel ) {
		var queue = document.querySelector( '[data-bdtv-queue]' );
		var cards = panel ? panel.querySelectorAll( '[data-bdtv-select]' ) : [];
		if ( ! queue || ! panel.hasAttribute( 'data-queue-title' ) || ! cards.length ) {
			return;
		}
		var playing = mainStage ? mainStage.el.getAttribute( 'data-video-id' ) : '';
		var items = document.createDocumentFragment();

		Array.prototype.forEach.call( cards, function ( card ) {
			var item = document.createElement( 'button' );
			var current = card.getAttribute( 'data-bdtv-select' ) === playing;
			item.type = 'button';
			item.className = 'queue__item' + ( current ? ' is-current' : '' );
			Array.prototype.forEach.call( card.attributes, function ( attr ) {
				if ( 0 === attr.name.indexOf( 'data-' ) ) {
					item.setAttribute( attr.name, attr.value );
				}
			} );
			if ( current ) {
				item.setAttribute( 'aria-current', 'true' );
			}

			var thumb = card.querySelector( 'img' );
			var img = document.createElement( 'img' );
			img.src = thumb ? thumb.currentSrc || thumb.src : card.getAttribute( 'data-thumb' );
			img.alt = '';
			img.width = 96;
			img.height = 54;
			img.loading = 'lazy';

			var label = document.createElement( 'span' );
			label.className = 'queue__label';
			label.setAttribute( 'data-bdtv-queue-label', '' );
			label.textContent = current ? ( l10n.nowPlaying || 'Now Playing' ) : ( '1' === card.getAttribute( 'data-live' ) ? ( l10n.live || 'Live' ) : card.getAttribute( 'data-duration' ) );

			var title = document.createElement( 'span' );
			title.className = 'queue__title';
			title.textContent = card.getAttribute( 'data-title' );

			var text = document.createElement( 'span' );
			text.className = 'queue__text';
			text.append( label, title );
			item.append( img, text );
			items.appendChild( item );
		} );

		queue.replaceChildren( items );
		queue.scrollTop = 0;

		var source = document.querySelector( '[data-bdtv-queue-source]' );
		var count = document.querySelector( '[data-bdtv-queue-count]' );
		if ( source ) {
			source.textContent = panel.getAttribute( 'data-queue-title' );
		}
		if ( count ) {
			count.textContent = panel.getAttribute( 'data-queue-count' );
			count.hidden = ! count.textContent;
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var item = event.target.closest( '[data-bdtv-select]' );
		if ( item && mainStage ) {
			select( item, true );
		}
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
				label.textContent = l10n.copied || 'Link copied';
				setTimeout( function () {
					label.textContent = original;
				}, 2000 );
			} );
		}
	} );

	/*
	 * Insights hero: the lead story as a large card, the next ones as
	 * portraits either side (blog-hero.css). A side story comes to the
	 * middle when picked; arrows, dots, swipes and the arrow keys move
	 * along, and it moves on every six seconds until a visitor takes over.
	 */
	document.querySelectorAll( '[data-bdtv-storyflow]' ).forEach( function ( hero ) {
		var deck = hero.querySelector( '[data-sf-deck]' );
		var slides = Array.prototype.slice.call( deck.querySelectorAll( '[data-sf-item]' ) );
		var dots = Array.prototype.slice.call( hero.querySelectorAll( '[data-sf-dot]' ) );
		var total = slides.length;
		var active = 0;
		var timer = null;
		var held = false;
		var start = null;
		var swiped = false;

		function place() {
			slides.forEach( function ( slide, i ) {
				var d = i - active;
				if ( d > total / 2 ) {
					d -= total;
				} else if ( d < -total / 2 ) {
					d += total;
				}
				var away = Math.abs( d );
				slide.setAttribute( 'data-slot', String( Math.min( away, 3 ) ) );
				slide.style.setProperty( '--side', d < 0 ? -1 : 1 );
				slide.style.setProperty( '--z', 10 - away );
				slide.style.setProperty( '--away', away );
				// Only the middle story's links are in the tab order.
				slide.querySelectorAll( 'a' ).forEach( function ( link ) {
					link.tabIndex = 0 === d ? 0 : -1;
				} );
				slide.setAttribute( 'aria-hidden', String( 0 !== d ) );
			} );
			dots.forEach( function ( dot, i ) {
				dot.classList.toggle( 'is-active', i === active );
				dot.setAttribute( 'aria-current', String( i === active ) );
			} );
		}

		function restart() {
			clearInterval( timer );
			hero.classList.toggle( 'is-held', held );
			if ( held || reduceMotion || total < 2 ) {
				return;
			}
			var dot = dots[ active ];
			if ( dot ) {
				dot.classList.remove( 'is-active' );
				void dot.offsetWidth;
				dot.classList.add( 'is-active' );
			}
			timer = setInterval( function () {
				active = ( active + 1 ) % total;
				place();
				restart();
			}, 6000 );
		}

		function go( to ) {
			active = ( to + total ) % total;
			place();
			restart();
		}

		function hold( on ) {
			if ( held !== on ) {
				held = on;
				restart();
			}
		}

		hero.querySelector( '[data-sf-prev]' ).addEventListener( 'click', function () {
			go( active - 1 );
		} );
		hero.querySelector( '[data-sf-next]' ).addEventListener( 'click', function () {
			go( active + 1 );
		} );
		dots.forEach( function ( dot, i ) {
			dot.addEventListener( 'click', function () {
				go( i );
			} );
		} );

		// A side story comes to the middle instead of opening.
		deck.addEventListener(
			'click',
			function ( event ) {
				var slide = event.target.closest( '[data-sf-item]' );
				if ( ! slide ) {
					return;
				}
				var side = '0' !== slide.getAttribute( 'data-slot' );
				if ( swiped || side ) {
					event.preventDefault();
					event.stopPropagation();
				}
				if ( side && ! swiped ) {
					go( slides.indexOf( slide ) );
				}
				swiped = false;
			},
			true
		);

		deck.addEventListener( 'pointerdown', function ( event ) {
			start = { x: event.clientX, y: event.clientY };
			swiped = false;
		} );
		deck.addEventListener( 'pointerup', function ( event ) {
			if ( ! start ) {
				return;
			}
			var dx = event.clientX - start.x;
			var dy = event.clientY - start.y;
			start = null;
			if ( Math.abs( dx ) > 40 && Math.abs( dx ) > Math.abs( dy ) ) {
				swiped = true;
				go( active + ( dx < 0 ? 1 : -1 ) );
			}
		} );
		deck.addEventListener( 'dragstart', function ( event ) {
			event.preventDefault();
		} );

		hero.addEventListener( 'keydown', function ( event ) {
			var step = { ArrowRight: 1, ArrowLeft: -1 }[ event.key ];
			if ( step && ! event.target.closest( '[data-sf-dot]' ) ) {
				event.preventDefault();
				go( active + step );
			}
		} );

		deck.addEventListener( 'mouseenter', function () {
			hold( true );
		} );
		deck.addEventListener( 'mouseleave', function () {
			hold( false );
		} );
		hero.addEventListener( 'focusin', function () {
			hold( true );
		} );
		hero.addEventListener( 'focusout', function ( event ) {
			if ( ! hero.contains( event.relatedTarget ) ) {
				hold( false );
			}
		} );

		hero.classList.toggle( 'is-still', reduceMotion );
		place();
		requestAnimationFrame( function () {
			requestAnimationFrame( function () {
				hero.classList.add( 'is-ready', 'is-intro' );
				setTimeout( function () {
					hero.classList.remove( 'is-intro' );
				}, 1600 );
			} );
		} );
		restart();
	} );

	/* Articles: reading progress, and Copy link in the share buttons */

	var article = document.querySelector( '[data-bdtv-article]' );
	var readBar = document.querySelector( '[data-bdtv-read-progress]' );
	if ( article && readBar ) {
		var reading = false;
		var measureRead = function () {
			reading = false;
			var box = article.querySelector( '.prose' ) || article;
			var rect = box.getBoundingClientRect();
			var done = ( window.innerHeight - rect.top ) / ( rect.height + window.innerHeight * 0.4 );
			readBar.style.width = Math.max( 0, Math.min( 1, done ) ) * 100 + '%';
		};
		window.addEventListener(
			'scroll',
			function () {
				if ( ! reading ) {
					reading = true;
					requestAnimationFrame( measureRead );
				}
			},
			{ passive: true }
		);
		measureRead();
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-bdtv-copy]' );
		if ( ! button || ! navigator.clipboard ) {
			return;
		}
		navigator.clipboard.writeText( button.getAttribute( 'data-bdtv-copy' ) ).then( function () {
			var label = button.getAttribute( 'aria-label' );
			button.classList.add( 'is-copied' );
			button.setAttribute( 'aria-label', l10n.copied || 'Link copied' );
			setTimeout( function () {
				button.classList.remove( 'is-copied' );
				button.setAttribute( 'aria-label', label );
			}, 2000 );
		} );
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
			fillQueue( document.getElementById( tab.getAttribute( 'aria-controls' ) ) );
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

	/*
	 * Shorts viewer: one vertical player over the page. Swipe (phones),
	 * scroll, the arrow keys or the side arrows step through the Shorts of
	 * the row or page it was opened from; the next one starts when one ends.
	 * The page's players pause while it is open and resume when it closes,
	 * and the back button closes it.
	 */
	var shortsTemplate = document.getElementById( 'bdtv-shorts-viewer' );
	var viewer = null;

	function ShortsViewer( cards, index, opener, fromUrl ) {
		var self = this;
		this.items = cards.map( function ( card ) {
			var img = card.querySelector( 'img' );
			return {
				id: card.getAttribute( 'data-bdtv-short' ),
				title: card.getAttribute( 'data-title' ),
				views: card.getAttribute( 'data-views' ),
				thumb: img ? img.currentSrc || img.src : '',
			};
		} );
		this.opener = opener;
		this.player = null;
		this.muted = true;
		this.last = 0;
		this.el = shortsTemplate.content.firstElementChild.cloneNode( true );
		this.page = this.el.getAttribute( 'data-sv-page' );

		this.resume = ( miniStage ? [ miniStage ] : [] ).concat( stages ).filter( function ( stage ) {
			var playing = stage.player && stage.player.getPlayerState && 1 === stage.player.getPlayerState();
			if ( playing ) {
				stage.player.pauseVideo();
			}
			return playing;
		} );

		document.body.appendChild( this.el );
		document.documentElement.classList.add( 'has-shorts-viewer' );
		// Back closes the viewer rather than leaving the page.
		if ( ! fromUrl ) {
			history.pushState( { bdtvShorts: true }, '' );
		}
		this.fromUrl = fromUrl;
		this.bind();
		this.show( index, 0 );
		this.$( '[data-sv-close]' ).focus();
	}

	ShortsViewer.prototype.$ = function ( selector ) {
		return this.el.querySelector( selector );
	};

	ShortsViewer.prototype.show = function ( index, direction ) {
		var self = this;
		var item = this.items[ index ];
		this.index = index;
		this.$( '[data-sv-title]' ).textContent = item.title;
		this.$( '[data-sv-views]' ).textContent = item.views;
		this.$( '[data-sv-count]' ).textContent = ( index + 1 ) + ' / ' + this.items.length;
		this.$( '[data-sv-youtube]' ).href = 'https://www.youtube.com/shorts/' + encodeURIComponent( item.id );
		this.$( '[data-sv-poster]' ).src = item.thumb;
		this.el.style.setProperty( '--sv-backdrop', 'url("' + item.thumb + '")' );
		this.$( '[data-sv-prev]' ).disabled = 0 === index;
		this.$( '[data-sv-next]' ).disabled = index === this.items.length - 1;
		this.$( '[data-sv-progress]' ).style.width = '0';
		this.el.classList.remove( 'is-playing' );

		var frame = this.$( '[data-sv-frame]' );
		frame.classList.remove( 'is-from-below', 'is-from-above' );
		if ( direction && ! reduceMotion ) {
			void frame.offsetWidth;
			frame.classList.add( direction > 0 ? 'is-from-below' : 'is-from-above' );
		}

		if ( this.player && this.player.loadVideoById ) {
			this.player.loadVideoById( item.id );
			return;
		}
		if ( this.starting ) {
			return;
		}
		this.starting = true;
		loadApi().then( function () {
			if ( self.closed ) {
				return;
			}
			self.player = new window.YT.Player( self.$( '[data-sv-player]' ), {
				host: 'https://www.youtube-nocookie.com',
				videoId: self.items[ self.index ].id,
				playerVars: {
					autoplay: 1,
					mute: 1,
					controls: 0,
					disablekb: 1,
					fs: 0,
					rel: 0,
					iv_load_policy: 3,
					playsinline: 1,
					cc_load_policy: 0,
				},
				events: {
					onReady: function () {
						// Stepped on while the player was loading.
						if ( self.player.getVideoData().video_id !== self.items[ self.index ].id ) {
							self.player.loadVideoById( self.items[ self.index ].id );
						}
						self.player.playVideo();
						self.timer = setInterval( function () {
							self.progress();
						}, 250 );
					},
					onStateChange: function ( event ) {
						self.el.classList.toggle( 'is-playing', 1 === event.data || 3 === event.data );
						// As on the page's players: no YouTube captions on phones.
						if ( 1 === event.data && phone && phone.matches && self.player.unloadModule ) {
							self.player.unloadModule( 'captions' );
						}
						if ( 0 === event.data ) {
							if ( self.index < self.items.length - 1 ) {
								self.go( 1 );
							} else {
								self.player.seekTo( 0 );
							}
						}
					},
				},
			} );
		} );
	};

	ShortsViewer.prototype.progress = function () {
		var duration = this.player && this.player.getDuration ? this.player.getDuration() : 0;
		if ( duration ) {
			this.$( '[data-sv-progress]' ).style.width = Math.min( 100, ( this.player.getCurrentTime() / duration ) * 100 ) + '%';
		}
	};

	ShortsViewer.prototype.go = function ( step ) {
		var next = this.index + step;
		// One step per gesture, however long the scroll.
		if ( next < 0 || next >= this.items.length || Date.now() - this.last < 450 ) {
			return;
		}
		this.last = Date.now();
		this.show( next, step );
	};

	ShortsViewer.prototype.togglePlay = function () {
		if ( ! this.player || ! this.player.getPlayerState ) {
			return;
		}
		// Buffering counts as playing: a tap while a Short loads pauses it.
		var state = this.player.getPlayerState();
		if ( 1 === state || 3 === state ) {
			this.player.pauseVideo();
		} else {
			this.player.playVideo();
		}
	};

	ShortsViewer.prototype.toggleMute = function () {
		if ( ! this.player || ! this.player.unMute ) {
			return;
		}
		this.muted = ! this.muted;
		if ( this.muted ) {
			this.player.mute();
		} else {
			this.player.unMute();
			if ( this.player.getVolume() < 10 ) {
				this.player.setVolume( 70 );
			}
		}
		this.$( '[data-sv-mute]' ).setAttribute( 'aria-pressed', String( ! this.muted ) );
	};

	ShortsViewer.prototype.share = function () {
		var item = this.items[ this.index ];
		var url = this.page + ( this.page.indexOf( '?' ) > -1 ? '&' : '?' ) + 'v=' + encodeURIComponent( item.id );
		var label = this.$( '[data-sv-share-label]' );
		if ( navigator.share ) {
			navigator.share( { title: item.title, url: url } ).catch( function () {} );
		} else if ( navigator.clipboard ) {
			navigator.clipboard.writeText( url ).then( function () {
				var original = label.textContent;
				label.textContent = l10n.copied || 'Link copied';
				setTimeout( function () {
					label.textContent = original;
				}, 2000 );
			} );
		}
	};

	ShortsViewer.prototype.bind = function () {
		var self = this;
		var start = null;

		this.$( '[data-sv-close]' ).addEventListener( 'click', function () {
			self.requestClose();
		} );
		this.$( '[data-sv-prev]' ).addEventListener( 'click', function () {
			self.go( -1 );
		} );
		this.$( '[data-sv-next]' ).addEventListener( 'click', function () {
			self.go( 1 );
		} );
		this.$( '[data-sv-play]' ).addEventListener( 'click', function () {
			self.togglePlay();
		} );
		this.$( '[data-sv-mute]' ).addEventListener( 'click', function () {
			self.toggleMute();
		} );
		this.$( '[data-sv-share]' ).addEventListener( 'click', function () {
			self.share();
		} );

		// The picture: a tap pauses, a vertical swipe moves on.
		var tap = this.$( '[data-sv-tap]' );
		this.el.addEventListener( 'pointerdown', function ( event ) {
			start = { x: event.clientX, y: event.clientY };
		} );
		this.el.addEventListener( 'pointerup', function ( event ) {
			if ( ! start ) {
				return;
			}
			var dx = event.clientX - start.x;
			var dy = event.clientY - start.y;
			start = null;
			if ( Math.abs( dy ) > 50 && Math.abs( dy ) > Math.abs( dx ) ) {
				self.swiped = true;
				self.go( dy < 0 ? 1 : -1 );
			}
		} );
		tap.addEventListener( 'click', function () {
			if ( self.swiped ) {
				self.swiped = false;
				return;
			}
			self.togglePlay();
		} );
		this.el.addEventListener(
			'wheel',
			function ( event ) {
				event.preventDefault();
				if ( Math.abs( event.deltaY ) > 20 ) {
					self.go( event.deltaY > 0 ? 1 : -1 );
				}
			},
			{ passive: false }
		);

		this.onKey = function ( event ) {
			var onButton = event.target.closest && event.target.closest( 'button, a' ) && event.target !== tap;
			var actions = {
				Escape: function () {
					self.requestClose();
				},
				ArrowDown: function () {
					self.go( 1 );
				},
				ArrowUp: function () {
					self.go( -1 );
				},
				m: function () {
					self.toggleMute();
				},
				k: function () {
					self.togglePlay();
				},
				' ': onButton ? null : function () {
					self.togglePlay();
				},
			};
			if ( 'Tab' === event.key ) {
				// Keep focus inside the dialog.
				var focusable = Array.prototype.filter.call( self.el.querySelectorAll( 'button, a[href]' ), function ( el ) {
					return el.offsetParent && ! el.disabled;
				} );
				var first = focusable[ 0 ];
				var last = focusable[ focusable.length - 1 ];
				if ( event.shiftKey && document.activeElement === first ) {
					event.preventDefault();
					last.focus();
				} else if ( ! event.shiftKey && document.activeElement === last ) {
					event.preventDefault();
					first.focus();
				}
				return;
			}
			if ( actions[ event.key ] ) {
				event.preventDefault();
				actions[ event.key ]();
			}
		};
		document.addEventListener( 'keydown', this.onKey );
	};

	ShortsViewer.prototype.requestClose = function () {
		if ( history.state && history.state.bdtvShorts ) {
			history.back();
		} else {
			this.close();
		}
	};

	ShortsViewer.prototype.close = function () {
		this.closed = true;
		clearInterval( this.timer );
		document.removeEventListener( 'keydown', this.onKey );
		if ( this.player && this.player.destroy ) {
			this.player.destroy();
		}
		this.el.remove();
		document.documentElement.classList.remove( 'has-shorts-viewer' );
		this.resume.forEach( function ( stage ) {
			stage.player.playVideo();
		} );
		if ( this.fromUrl ) {
			var url = new URL( window.location.href );
			url.searchParams.delete( 'v' );
			history.replaceState( null, '', url );
		}
		if ( this.opener ) {
			this.opener.focus( { preventScroll: true } );
		}
		viewer = null;
	};

	function openShort( card, fromUrl ) {
		var cards = Array.prototype.slice.call( card.closest( '[data-bdtv-shorts]' ).querySelectorAll( '[data-bdtv-short]' ) );
		viewer = new ShortsViewer( cards, cards.indexOf( card ), card, fromUrl );
	}

	if ( shortsTemplate ) {
		document.addEventListener( 'click', function ( event ) {
			var card = event.target.closest( '[data-bdtv-short]' );
			if ( ! card || viewer || event.metaKey || event.ctrlKey || event.shiftKey ) {
				return;
			}
			event.preventDefault();
			openShort( card, false );
		} );
		window.addEventListener( 'popstate', function () {
			if ( viewer && ! viewer.fromUrl ) {
				viewer.close();
			}
		} );

		// Shorts page: ?v=ID (a shared link) opens that Short.
		var linked = document.querySelector( '[data-bdtv-shorts-open]' );
		if ( linked ) {
			var target = linked.querySelector( '[data-bdtv-short="' + linked.getAttribute( 'data-bdtv-shorts-open' ) + '"]' );
			if ( target ) {
				openShort( target, true );
			}
		}
	}

	/*
	 * Shorts page hero: the most-watched Shorts fanned out in 3D
	 * (shorts.css). They fan out from the middle on arrival, then move on
	 * every five seconds (the current dot fills meanwhile) until a visitor
	 * takes over. A side card comes to the middle when picked; the middle
	 * one, or Watch now, opens the viewer.
	 */
	document.querySelectorAll( '[data-bdtv-coverflow]' ).forEach( function ( hero ) {
		var deck = hero.querySelector( '[data-cf-deck]' );
		var items = Array.prototype.slice.call( deck.querySelectorAll( '[data-cf-item]' ) );
		var dots = Array.prototype.slice.call( hero.querySelectorAll( '[data-cf-dot]' ) );
		var glows = Array.prototype.slice.call( hero.querySelectorAll( '[data-cf-glow]' ) );
		var caption = hero.querySelector( '.shorts-hero__caption' );
		var total = items.length;
		var active = 0;
		var timer = null;
		var held = false;
		var start = null;
		var swiped = false;
		// Steps from the middle: offset (card widths), scale, opacity, brightness, turn (degrees).
		var spots = [
			[ 0, 1, 1, 1, 0 ],
			[ 0.66, 0.84, 1, 0.55, 16 ],
			[ 1.12, 0.7, 1, 0.38, 26 ],
			[ 1.46, 0.58, 0, 0.3, 32 ],
		];

		function place( changed ) {
			items.forEach( function ( item, i ) {
				var d = i - active;
				if ( d > total / 2 ) {
					d -= total;
				} else if ( d < -total / 2 ) {
					d += total;
				}
				var away = Math.abs( d );
				var side = d < 0 ? -1 : 1;
				var spot = spots[ Math.min( away, 3 ) ];
				item.style.setProperty( '--x', side * spot[ 0 ] );
				item.style.setProperty( '--s', spot[ 1 ] );
				item.style.setProperty( '--o', spot[ 2 ] );
				item.style.setProperty( '--b', spot[ 3 ] );
				// Side cards turn to face the middle.
				item.style.setProperty( '--r', -side * spot[ 4 ] );
				item.style.setProperty( '--z', 10 - away );
				item.classList.toggle( 'is-active', 0 === d );
				item.classList.toggle( 'is-hidden', away >= 3 );
				item.querySelector( 'a' ).tabIndex = 0 === d ? 0 : -1;
			} );
			dots.forEach( function ( dot, i ) {
				dot.classList.toggle( 'is-active', i === active );
				dot.setAttribute( 'aria-current', String( i === active ) );
			} );

			var current = items[ active ];
			var link = current.querySelector( 'a' );
			var meta = current.getAttribute( 'data-meta' ).split( '|' );
			hero.querySelector( '[data-cf-index]' ).textContent = String( active + 1 ).padStart( 2, '0' );
			if ( ! changed ) {
				return;
			}
			hero.querySelector( '[data-cf-title]' ).textContent = link.getAttribute( 'data-title' );
			hero.querySelector( '[data-cf-views]' ).textContent = meta[ 0 ];
			hero.querySelector( '[data-cf-when]' ).textContent = meta[ 1 ];
			caption.classList.remove( 'is-in' );
			void caption.offsetWidth;
			caption.classList.add( 'is-in' );

			// Cross-fade the band's glow to the new card's colours.
			var next = glows[ 0 ].classList.contains( 'is-on' ) ? glows[ 1 ] : glows[ 0 ];
			next.style.backgroundImage = 'url("' + current.querySelector( 'img' ).src + '")';
			glows.forEach( function ( glow ) {
				glow.classList.toggle( 'is-on', glow === next );
			} );
		}

		function go( to ) {
			active = ( to + total ) % total;
			place( true );
			restart();
		}

		function restart() {
			clearInterval( timer );
			hero.classList.toggle( 'is-held', held );
			if ( held || reduceMotion ) {
				return;
			}
			// Start the current dot filling again.
			var dot = dots[ active ];
			if ( dot ) {
				dot.classList.remove( 'is-active' );
				void dot.offsetWidth;
				dot.classList.add( 'is-active' );
			}
			timer = setInterval( function () {
				// Not while the viewer is open over it.
				if ( ! viewer ) {
					active = ( active + 1 ) % total;
					place( true );
					restart();
				}
			}, 5000 );
		}

		function hold( on ) {
			if ( held !== on ) {
				held = on;
				restart();
			}
		}

		hero.querySelector( '[data-cf-prev]' ).addEventListener( 'click', function () {
			go( active - 1 );
		} );
		hero.querySelector( '[data-cf-next]' ).addEventListener( 'click', function () {
			go( active + 1 );
		} );
		dots.forEach( function ( dot, i ) {
			dot.addEventListener( 'click', function () {
				go( i );
			} );
		} );
		hero.querySelector( '[data-cf-watch]' ).addEventListener( 'click', function () {
			items[ active ].querySelector( 'a' ).click();
		} );

		// A side card comes to the middle instead of opening (capture runs
		// before the viewer's click handler on the document).
		deck.addEventListener(
			'click',
			function ( event ) {
				var item = event.target.closest( '[data-cf-item]' );
				if ( ! item ) {
					return;
				}
				var side = ! item.classList.contains( 'is-active' );
				if ( swiped || side ) {
					event.preventDefault();
					event.stopPropagation();
				}
				if ( side && ! swiped ) {
					go( items.indexOf( item ) );
				}
				swiped = false;
			},
			true
		);

		deck.addEventListener( 'pointerdown', function ( event ) {
			start = { x: event.clientX, y: event.clientY };
			// A touch swipe has no click to clear the flag.
			swiped = false;
		} );
		deck.addEventListener( 'pointerup', function ( event ) {
			if ( ! start ) {
				return;
			}
			var dx = event.clientX - start.x;
			var dy = event.clientY - start.y;
			start = null;
			if ( Math.abs( dx ) > 40 && Math.abs( dx ) > Math.abs( dy ) ) {
				swiped = true;
				go( active + ( dx < 0 ? 1 : -1 ) );
			}
		} );
		deck.addEventListener( 'dragstart', function ( event ) {
			event.preventDefault();
		} );

		hero.addEventListener( 'keydown', function ( event ) {
			var step = { ArrowRight: 1, ArrowLeft: -1 }[ event.key ];
			if ( step && ! event.target.closest( '[data-cf-dot]' ) ) {
				event.preventDefault();
				go( active + step );
				items[ active ].querySelector( 'a' ).focus( { preventScroll: true } );
			}
		} );

		deck.addEventListener( 'mouseenter', function () {
			hold( true );
		} );
		deck.addEventListener( 'mouseleave', function () {
			hold( false );
		} );
		hero.addEventListener( 'focusin', function () {
			hold( true );
		} );
		hero.addEventListener( 'focusout', function ( event ) {
			if ( ! hero.contains( event.relatedTarget ) ) {
				hold( false );
			}
		} );

		// The hero fills the screen below the header (shorts.css).
		function measure() {
			hero.style.setProperty( '--hero-top', Math.round( hero.getBoundingClientRect().top + window.scrollY ) + 'px' );
		}
		measure();
		window.addEventListener( 'resize', measure );

		hero.classList.toggle( 'is-still', reduceMotion );
		place( false );
		// Fan out from the middle once the cards are in place.
		requestAnimationFrame( function () {
			requestAnimationFrame( function () {
				hero.classList.add( 'is-ready', 'is-intro' );
				setTimeout( function () {
					hero.classList.remove( 'is-intro' );
				}, 1800 );
			} );
		} );
		restart();
	} );

	/* Shorts page: twelve more Shorts at a time */

	document.querySelectorAll( '[data-bdtv-more]' ).forEach( function ( more ) {
		var step = parseInt( more.getAttribute( 'data-bdtv-more' ), 10 ) || 12;
		var grid = more.parentNode.querySelector( '.shorts-grid' );
		var all = grid.children.length;
		var button = more.querySelector( '[data-more-btn]' );

		button.addEventListener( 'click', function ( event ) {
			var next = Array.prototype.slice.call( grid.querySelectorAll( ':scope > li[hidden]' ), 0, step );
			next.forEach( function ( li, i ) {
				li.hidden = false;
				li.style.setProperty( '--i', i );
				li.classList.add( 'is-new' );
			} );
			var shown = all - grid.querySelectorAll( ':scope > li[hidden]' ).length;
			more.querySelector( '[data-more-shown]' ).textContent = shown.toLocaleString();
			more.querySelector( '[data-more-bar]' ).style.width = ( shown / all ) * 100 + '%';
			if ( shown >= all ) {
				button.hidden = true;
			}
			// From the keyboard, carry on from the first new Short.
			if ( 0 === event.detail && next[ 0 ] ) {
				next[ 0 ].querySelector( 'a' ).focus();
			}
		} );
	} );
}() );

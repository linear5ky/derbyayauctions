/* Derby Auctions — Property page: gallery, photo viewer, floorplans, countdown, sticky sidebar, map, carousel. */
( function () {
	'use strict';

	var $ = function ( sel, el ) { return ( el || document ).querySelector( sel ); };
	var $$ = function ( sel, el ) { return Array.prototype.slice.call( ( el || document ).querySelectorAll( sel ) ); };

	/* ---------- Gallery + photo viewer ---------- */
	var gallery = $( '.da-gallery' );
	var slides = $$( '.da-gallery__slide' );
	var thumbs = $$( '.da-thumb' );
	var full = [], alts = [];
	try { full = JSON.parse( gallery.getAttribute( 'data-full' ) ); alts = JSON.parse( gallery.getAttribute( 'data-alts' ) ); } catch ( e ) {}
	var n = full.length, cur = 0;
	var viewer = $( '.da-lightbox' );
	var lastFocus = null;

	function show( i ) {
		if ( ! n ) { return; }
		cur = ( i + n ) % n;
		slides.forEach( function ( s, k ) {
			var on = k === cur;
			s.classList.toggle( 'is-active', on );
			s.setAttribute( 'aria-hidden', on ? 'false' : 'true' );
			s.tabIndex = on ? 0 : -1;
		} );
		thumbs.forEach( function ( t, k ) { t.classList.toggle( 'is-current', k === cur ); t.setAttribute( 'aria-current', k === cur ? 'true' : 'false' ); } );
		var c = $( '.da-gallery__count' );
		if ( c ) { c.textContent = ( cur + 1 ) + ' / ' + n; }
		if ( viewer ) {
			$( '.da-viewer__img', viewer ).style.backgroundImage = "url('" + full[ cur ] + "')";
			$( '.da-viewer__img', viewer ).setAttribute( 'aria-label', alts[ cur ] || '' );
			$( '.da-viewer__count', viewer ).textContent = ( cur + 1 ) + ' / ' + n + ' · ' + ( document.querySelector( '.da-lot__title' ) || {} ).textContent;
			$$( '.da-viewer__thumb', viewer ).forEach( function ( t, k ) { t.classList.toggle( 'is-current', k === cur ); } );
		}
	}

	function openDialog( d ) {
		lastFocus = document.activeElement;
		d.hidden = false;
		document.documentElement.style.overflow = 'hidden';
		var c = $( '.da-viewer__close', d );
		if ( c ) { c.focus(); }
	}
	function closeDialog( d ) {
		d.hidden = true;
		document.documentElement.style.overflow = '';
		if ( lastFocus ) { lastFocus.focus(); }
	}

	if ( gallery ) {
		$$( '.da-gallery__arrow' ).forEach( function ( b ) { b.addEventListener( 'click', function () { show( cur + +b.getAttribute( 'data-dir' ) ); } ); } );
		thumbs.forEach( function ( t ) { t.addEventListener( 'click', function () { show( +t.getAttribute( 'data-i' ) ); } ); } );
		slides.concat( $$( '.da-open-lightbox' ) ).forEach( function ( s ) {
			s.addEventListener( 'click', function () { if ( viewer ) { show( cur ); openDialog( viewer ); } } );
		} );
	}
	if ( viewer ) {
		$( '.da-viewer__close', viewer ).addEventListener( 'click', function () { closeDialog( viewer ); } );
		$$( '.da-viewer__arrow', viewer ).forEach( function ( b ) { b.addEventListener( 'click', function () { show( cur + +b.getAttribute( 'data-dir' ) ); } ); } );
		$$( '.da-viewer__thumb', viewer ).forEach( function ( t ) { t.addEventListener( 'click', function () { show( +t.getAttribute( 'data-i' ) ); } ); } );
	}

	/* ---------- Floorplans ---------- */
	var plansBox = $( '.da-plans' );
	var plans = [], plan = 0;
	if ( plansBox ) {
		try { plans = JSON.parse( plansBox.getAttribute( 'data-plans' ) ); } catch ( e ) {}
		var showPlan = function ( i ) {
			plan = ( i + plans.length ) % plans.length;
			var img = $( '.da-plans__img', plansBox );
			img.src = plans[ plan ].src;
			img.alt = 'Floorplan — ' + plans[ plan ].label;
			$$( '.da-plans__tabs button', plansBox ).forEach( function ( b, k ) { b.setAttribute( 'aria-selected', k === plan ? 'true' : 'false' ); } );
		};
		$$( '.da-open-plans' ).forEach( function ( b ) { b.addEventListener( 'click', function () { showPlan( 0 ); openDialog( plansBox ); } ); } );
		$( '.da-viewer__close', plansBox ).addEventListener( 'click', function () { closeDialog( plansBox ); } );
		$$( '.da-plans__tabs button', plansBox ).forEach( function ( b ) { b.addEventListener( 'click', function () { showPlan( +b.getAttribute( 'data-i' ) ); } ); } );
		$$( '.da-viewer__arrow', plansBox ).forEach( function ( b ) { b.addEventListener( 'click', function () { showPlan( plan + +b.getAttribute( 'data-dir' ) ); } ); } );
		plansBox.showPlan = showPlan;
	}

	document.addEventListener( 'keydown', function ( e ) {
		var open = viewer && ! viewer.hidden ? viewer : plansBox && ! plansBox.hidden ? plansBox : null;
		if ( ! open ) { return; }
		if ( e.key === 'Escape' ) { closeDialog( open ); }
		var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
		if ( d && open === viewer ) { show( cur + d ); }
		if ( d && open === plansBox ) { plansBox.showPlan( plan + d ); }
	} );

	/* ---------- Countdown ---------- */
	var timer = $( '.da-timer' );
	if ( timer ) {
		var ts = +timer.getAttribute( 'data-ts' ) * 1000;
		var tick = function () {
			var left = Math.max( 0, ts - Date.now() );
			var pad = function ( v ) { return String( v ).padStart( 2, '0' ); };
			$( '[data-u="d"]', timer ).textContent = pad( Math.floor( left / 864e5 ) );
			$( '[data-u="h"]', timer ).textContent = pad( Math.floor( left / 36e5 ) % 24 );
			$( '[data-u="m"]', timer ).textContent = pad( Math.floor( left / 6e4 ) % 60 );
		};
		tick();
		setInterval( tick, 30000 );
	}

	/* ---------- Sticky sidebar: pin to the top when it fits, otherwise scroll until its foot shows ---------- */
	var side = $( '.da-side' );
	if ( side ) {
		var place = function () { side.style.top = Math.min( 24, window.innerHeight - side.offsetHeight - 24 ) + 'px'; };
		place();
		window.addEventListener( 'resize', place );
		if ( window.ResizeObserver ) { new ResizeObserver( place ).observe( side ); }
	}

	/* ---------- Favourites + share ---------- */
	var KEY = 'da-favourites';
	var read = function () { try { return JSON.parse( localStorage.getItem( KEY ) || '[]' ); } catch ( e ) { return []; } };
	var write = function ( l ) { try { localStorage.setItem( KEY, JSON.stringify( l ) ); } catch ( e ) {} };
	var save = $( '.da-save' );
	if ( save ) {
		var id = save.getAttribute( 'data-lot' );
		var paintSave = function ( on ) {
			save.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			$( 'span', save ).textContent = on ? 'Added to favourites' : 'Add to favourites';
		};
		paintSave( read().indexOf( id ) > -1 );
		save.addEventListener( 'click', function () {
			var l = read(), at = l.indexOf( id );
			if ( at > -1 ) { l.splice( at, 1 ); } else { l.push( id ); }
			write( l );
			paintSave( at === -1 );
		} );
	}
	var share = $( '.da-share' );
	if ( share ) {
		share.addEventListener( 'click', function () {
			var label = $( 'span', share );
			var done = function () { label.textContent = 'Link copied'; setTimeout( function () { label.textContent = 'Share'; }, 2500 ); };
			if ( navigator.share ) {
				navigator.share( { title: document.title, url: location.href } ).catch( function () {} );
			} else if ( navigator.clipboard ) {
				navigator.clipboard.writeText( location.href ).then( done, done );
			} else { done(); }
		} );
	}

	/* ---------- Location map ---------- */
	var mapBox = $( '.da-lot-map' );
	if ( mapBox ) {
		var el = $( '.da-map', mapBox );
		var lat = +el.getAttribute( 'data-lat' ), lng = +el.getAttribute( 'data-lng' );
		var loading = $( '.da-map__loading', mapBox ), fb = $( '.da-map__fallback', mapBox );
		var ready = false;
		var fail = function () { if ( ready ) { return; } loading.hidden = true; fb.hidden = false; };
		var failTimer = setTimeout( fail, 9000 );
		var tries = 0;
		( function wait() {
			if ( ! window.maplibregl ) { if ( ++tries > 90 ) { return fail(); } return setTimeout( wait, 100 ); }
			try {
				var ml = window.maplibregl;
				var map = new ml.Map( { container: el, style: 'https://tiles.openfreemap.org/styles/positron', center: [ lng, lat ], zoom: 14, scrollZoom: false, attributionControl: false } );
				map.addControl( new ml.AttributionControl( { compact: false } ), 'bottom-right' );
				map.addControl( new ml.NavigationControl( { showCompass: false } ), 'top-right' );
				map.on( 'load', function () {
					ready = true;
					clearTimeout( failTimer );
					loading.hidden = true;
					fb.hidden = true;
					var pin = document.createElement( 'div' );
					pin.className = 'da-pin is-active';
					pin.textContent = el.getAttribute( 'data-label' );
					new ml.Marker( { element: pin, anchor: 'bottom' } ).setLngLat( [ lng, lat ] ).addTo( map );
				} );
			} catch ( e ) { fail(); }
		}() );
	}

	/* ---------- You may also like ---------- */
	var track = $( '.da-similar__track' );
	if ( track ) {
		var btns = $$( '.da-similar__btn' );
		var update = function () {
			btns[ 0 ].disabled = track.scrollLeft <= 4;
			btns[ 1 ].disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
		};
		btns.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var card = track.firstElementChild;
				var step = card ? card.getBoundingClientRect().width + 27 : track.clientWidth;
				track.scrollBy( { left: +b.getAttribute( 'data-dir' ) * step, behavior: 'smooth' } );
			} );
		} );
		track.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	}
}() );

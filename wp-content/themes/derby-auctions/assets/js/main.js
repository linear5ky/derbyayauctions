/* Derby Auctions — front-end behaviour. No dependencies. */
( function () {
	'use strict';

	var $ = function ( sel, root ) { return ( root || document ).querySelector( sel ); };
	var $$ = function ( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); };

	/* ---------------- Header: mega menu, sign-in, mobile menu ---------------- */
	function setOpen( btn, panel, open ) {
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		panel.hidden = ! open;
	}

	function initHeader() {
		$$( '.da-nav__mega-toggle' ).forEach( function ( btn ) {
			var panel = document.getElementById( btn.getAttribute( 'aria-controls' ) );
			if ( ! panel ) { return; }
			var timer;
			var open = function () { clearTimeout( timer ); setOpen( btn, panel, true ); };
			var close = function () { clearTimeout( timer ); timer = setTimeout( function () { setOpen( btn, panel, false ); }, 180 ); };
			btn.addEventListener( 'click', function () { setOpen( btn, panel, panel.hidden ); } );
			[ btn, panel ].forEach( function ( el ) {
				el.addEventListener( 'mouseenter', open );
				el.addEventListener( 'mouseleave', close );
			} );
		} );

		var signBtn = $( '.da-signin__toggle' );
		var signMenu = $( '#da-signin-menu' );
		if ( signBtn && signMenu ) {
			signBtn.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				setOpen( signBtn, signMenu, signMenu.hidden );
			} );
			document.addEventListener( 'click', function ( e ) {
				if ( ! signMenu.hidden && ! signMenu.contains( e.target ) ) { setOpen( signBtn, signMenu, false ); }
			} );
		}

		var burger = $( '.da-burger' );
		var mobile = $( '#da-mobile' );
		if ( burger && mobile ) {
			var toggle = function ( open ) {
				setOpen( burger, mobile, open );
				document.documentElement.style.overflow = open ? 'hidden' : '';
				if ( open ) { $( '.da-mobile__close', mobile ).focus(); } else { burger.focus(); }
			};
			burger.addEventListener( 'click', function () { toggle( true ); } );
			$( '.da-mobile__close', mobile ).addEventListener( 'click', function () { toggle( false ); } );
		}

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' !== e.key ) { return; }
			$$( '.da-nav__mega-toggle' ).forEach( function ( btn ) {
				var p = document.getElementById( btn.getAttribute( 'aria-controls' ) );
				if ( p ) { setOpen( btn, p, false ); }
			} );
			if ( signBtn && signMenu ) { setOpen( signBtn, signMenu, false ); }
			if ( burger && mobile && ! mobile.hidden ) { setOpen( burger, mobile, false ); document.documentElement.style.overflow = ''; }
		} );
	}

	/* ---------------- Hero slider ---------------- */
	function initHero( hero ) {
		var slides = $$( '.da-hero__slide', hero );
		if ( slides.length < 2 ) { return; }
		var bar = $( '.da-hero__bar', hero );
		var navEl = $( '.da-row__nav', hero );
		var interval = parseInt( hero.getAttribute( 'data-interval' ) || ( navEl && navEl.getAttribute( 'data-interval' ) ), 10 ) || 6500;
		var current = 0;
		var timer;
		hero.style.setProperty( '--da-interval', ( interval / 1000 ) + 's' );

		function restartBar() {
			if ( ! bar ) { return; }
			bar.classList.remove( 'is-running' );
			void bar.offsetWidth; // restart the CSS animation
			bar.classList.add( 'is-running' );
		}
		function show( i ) {
			slides[ current ].classList.remove( 'is-active' );
			current = ( i + slides.length ) % slides.length;
			slides[ current ].classList.add( 'is-active' );
			restartBar();
		}
		function start() {
			clearInterval( timer );
			timer = setInterval( function () { show( current + 1 ); }, interval );
			restartBar();
		}
		$$( '.da-hero__arrow', hero ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				show( current + parseInt( btn.getAttribute( 'data-dir' ), 10 ) );
				start();
			} );
		} );
		start();
	}

	/* ---------------- Buy / sell tabs ---------------- */
	function initSearch( el ) {
		var tabs = $$( '.da-search__tab', el );
		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function () {
				tabs.forEach( function ( t ) {
					var on = t === tab;
					t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
					var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
					if ( panel ) { panel.hidden = ! on; }
				} );
			} );
		} );
	}

	/* ---------------- Lot cards: photo stepping + favourites ---------------- */
	var FAV_KEY = 'da-favourites';
	function readFavs() {
		try { return JSON.parse( window.localStorage.getItem( FAV_KEY ) || '[]' ); } catch ( e ) { return []; }
	}
	function writeFavs( list ) {
		try { window.localStorage.setItem( FAV_KEY, JSON.stringify( list ) ); } catch ( e ) { /* private mode */ }
	}

	function initCard( card ) {
		var media = $( '.da-card__media', card );
		if ( ! media ) { return; }
		var photos = [];
		try { photos = JSON.parse( media.getAttribute( 'data-photos' ) || '[]' ); } catch ( e ) { photos = []; }
		var i = 0;
		var count = $( '.da-card__count', card );
		$$( '.da-card__step', card ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				if ( ! photos.length ) { return; }
				i = ( i + parseInt( btn.getAttribute( 'data-dir' ), 10 ) + photos.length ) % photos.length;
				media.style.backgroundImage = "url('" + photos[ i ] + "')";
				if ( count ) { count.textContent = ( i + 1 ) + '/' + photos.length; }
			} );
		} );

		var fav = $( '.da-card__fav', card );
		var id = card.getAttribute( 'data-lot' );
		if ( fav && id ) {
			fav.setAttribute( 'aria-pressed', readFavs().indexOf( id ) > -1 ? 'true' : 'false' );
			fav.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				var list = readFavs();
				var at = list.indexOf( id );
				if ( at > -1 ) { list.splice( at, 1 ); } else { list.push( id ); }
				writeFavs( list );
				fav.setAttribute( 'aria-pressed', at > -1 ? 'false' : 'true' );
			} );
		}
	}

	/* ---------------- Stamp duty calculator ---------------- */
	function bands( price, list, add ) {
		var lower = 0, total = 0;
		for ( var k = 0; k < list.length; k++ ) {
			var upper = null === list[ k ][ 0 ] ? Infinity : list[ k ][ 0 ];
			if ( price <= lower ) { break; }
			total += ( Math.min( price, upper ) - lower ) * ( list[ k ][ 1 ] + ( add || 0 ) );
			lower = upper;
		}
		return total;
	}
	function money( n ) { return '£' + Math.round( n ).toLocaleString( 'en-GB' ); }

	function initStampDuty( box ) {
		var rates;
		try { rates = JSON.parse( box.getAttribute( 'data-rates' ) ); } catch ( e ) { return; }
		var region = $( '.da-sd__region', box );
		var input = $( '.da-sd__price', box );
		var out = {};
		$$( '[data-k]', box ).forEach( function ( el ) { out[ el.getAttribute( 'data-k' ) ] = el; } );

		function calc() {
			var price = parseInt( String( input.value ).replace( /[^0-9]/g, '' ), 10 ) || 0;
			var reg = region.value;
			var r = rates[ reg ] || rates.england;
			var cap = null === r.ftbCap || undefined === r.ftbCap ? Infinity : r.ftbCap;
			var move = bands( price, r.std );
			var ftb = move, note = '';
			if ( r.ftb && price <= cap ) { ftb = bands( price, r.ftb ); }
			else if ( r.ftb ) { note = 'No relief above ' + money( cap ); }
			else { note = 'No first-time buyer relief in Wales'; }
			var add = move;
			if ( price >= 40000 ) {
				add = 'wales' === reg ? bands( price, r.higher ) : 'scotland' === reg ? move + price * r.ads : bands( price, r.std, r.extra );
			}
			out.ftb.textContent = money( ftb );
			out.move.textContent = money( move );
			out.add.textContent = money( add );
			out.ftbNote.textContent = note;
			out.ftbNote.hidden = ! note;
		}
		input.addEventListener( 'input', calc );
		input.addEventListener( 'blur', function () {
			var n = parseInt( String( input.value ).replace( /[^0-9]/g, '' ), 10 );
			input.value = isNaN( n ) ? '' : n.toLocaleString( 'en-GB' );
		} );
		region.addEventListener( 'change', calc );
		calc();
	}

	/* ---------------- Email alerts (placeholder until a form action is set) ---------------- */
	function initAlerts( form ) {
		if ( ! form.hasAttribute( 'data-demo' ) ) { return; }
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var p = document.createElement( 'p' );
			p.className = 'da-alerts__done';
			p.setAttribute( 'role', 'status' );
			p.textContent = 'Thanks — you’re on the list.';
			form.replaceWith( p );
		} );
	}

	function init() {
		initHeader();
		$$( '.da-hero, .da-row--media' ).forEach( initHero );
		$$( '.da-search' ).forEach( initSearch );
		$$( '.da-card, .da-row' ).forEach( initCard );
		$$( '.da-sd__box' ).forEach( initStampDuty );
		$$( '.da-alerts__form' ).forEach( initAlerts );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );

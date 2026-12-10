/* Derby Auctions — Buy page: filters, sort, list/map view, map pins and popup. */
( function () {
	'use strict';

	var root = document.querySelector( '.da-buy' );
	if ( ! root ) { return; }

	var $ = function ( sel, el ) { return ( el || root ).querySelector( sel ); };
	var $$ = function ( sel, el ) { return Array.prototype.slice.call( ( el || root ).querySelectorAll( sel ) ); };

	var form = $( '.da-filters__form' );
	var grid = $( '.da-results__grid' );
	var rows = $$( '.da-row' );
	var empty = $( '.da-results__empty' );
	var count = $( '.da-toolbar__count' );
	var sortSel = $( '.da-toolbar__sort select' );
	var mapEl = $( '.da-map' );
	var pop = $( '.da-pop' );
	var lots = [];
	try { lots = JSON.parse( mapEl.getAttribute( 'data-lots' ) || '[]' ); } catch ( e ) { lots = []; }
	var byId = {};
	lots.forEach( function ( l ) { byId[ l.id ] = l; } );

	var steps = JSON.parse( $( '.da-price__slider' ).getAttribute( 'data-steps' ) );
	var last = steps.length - 1;
	var pmin = $( 'input[name="pmin"]' );
	var pmax = $( 'input[name="pmax"]' );
	var state = { active: null, hover: null, pop: null };

	/* ---------- Formatting ---------- */
	function money( n ) { return '£' + Math.round( n ).toLocaleString( 'en-GB' ); }
	function short( n ) { return n >= 1000000 ? '£' + ( +( n / 1000000 ).toFixed( 2 ) ) + 'm' : '£' + Math.round( n / 1000 ) + 'k'; }
	function val( name ) { var el = form.elements[ name ]; return el ? el.value : ''; }

	/* ---------- Distance (radius filter) ---------- */
	function miles( a, b ) {
		var R = 3958.8, toR = Math.PI / 180;
		var dLat = ( b.lat - a.lat ) * toR, dLng = ( b.lng - a.lng ) * toR;
		var h = Math.sin( dLat / 2 ) * Math.sin( dLat / 2 ) + Math.cos( a.lat * toR ) * Math.cos( b.lat * toR ) * Math.sin( dLng / 2 ) * Math.sin( dLng / 2 );
		return 2 * R * Math.asin( Math.sqrt( h ) );
	}

	/* ---------- Filtering + sorting ---------- */
	function apply( refit ) {
		var q = val( 'q' ).trim().toLowerCase();
		var radius = val( 'radius' );
		var type = val( 'type' ), status = val( 'status' ), tenure = val( 'tenure' ), sale = val( 'sale' ), added = val( 'added' );
		var lo = +pmin.value, hi = +pmax.value;
		var now = Date.now() / 1000;

		// Radius: centre on the lots whose location matches the search text.
		var centre = null;
		if ( q && radius !== 'any' && radius !== 'area' ) {
			var hits = rows.filter( function ( r ) { return r.dataset.search.indexOf( q ) > -1 && r.dataset.lat; } );
			if ( hits.length ) {
				centre = { lat: 0, lng: 0 };
				hits.forEach( function ( r ) { centre.lat += +r.dataset.lat; centre.lng += +r.dataset.lng; } );
				centre.lat /= hits.length; centre.lng /= hits.length;
			}
		}

		var shown = rows.filter( function ( r ) {
			var d = r.dataset;
			if ( q ) {
				if ( centre && d.lat ) {
					if ( miles( centre, { lat: +d.lat, lng: +d.lng } ) > +radius ) { return false; }
				} else if ( d.search.indexOf( q ) === -1 ) { return false; }
			}
			if ( type !== 'all' && d.group !== type ) { return false; }
			if ( status !== 'any' ) {
				if ( status === 'unsold' ? ( d.status !== 'unsold' && d.status !== 'withdrawn' ) : d.status !== status ) { return false; }
			}
			if ( lo > 0 && +d.price < steps[ lo ] ) { return false; }
			if ( hi < last && +d.price > steps[ hi ] ) { return false; }
			if ( tenure !== 'any' && d.tenure !== tenure ) { return false; }
			if ( sale !== 'any' && d.sale !== sale ) { return false; }
			if ( added !== 'any' && ( now - +d.listed ) / 86400 > +added ) { return false; }
			return true;
		} );

		var rank = { live: 0, upcoming: 1, sold: 2, unsold: 3, withdrawn: 3 };
		var lotNum = function ( r ) { return parseFloat( String( r.dataset.lot ).replace( /[^0-9.]/g, '' ) ); };
		var sorts = {
			ending: function ( a, b ) {
				var ra = rank[ a.dataset.status ] || 1, rb = rank[ b.dataset.status ] || 1;
				return ra - rb || ( ra < 2 ? a.dataset.ts - b.dataset.ts : b.dataset.ts - a.dataset.ts );
			},
			high: function ( a, b ) { return b.dataset.price - a.dataset.price; },
			low: function ( a, b ) { return a.dataset.price - b.dataset.price; },
			recent: function ( a, b ) { return b.dataset.listed - a.dataset.listed; },
			lot: function ( a, b ) {
				var x = lotNum( a ), y = lotNum( b );
				if ( isNaN( x ) && isNaN( y ) ) { return b.dataset.listed - a.dataset.listed; }
				if ( isNaN( x ) ) { return 1; }
				if ( isNaN( y ) ) { return -1; }
				return x - y;
			},
		};
		shown.sort( sorts[ sortSel.value ] || sorts.lot );

		rows.forEach( function ( r ) { r.hidden = true; } );
		shown.forEach( function ( r ) { r.hidden = false; grid.appendChild( r ); } );
		empty.hidden = shown.length > 0 || ! rows.length;
		count.textContent = shown.length + ( shown.length === 1 ? ' property' : ' properties' );

		// Filter UI states.
		$$( '.da-select select' ).forEach( function ( s ) { s.parentNode.classList.toggle( 'is-set', s.value !== s.getAttribute( 'data-blank' ) ); } );
		var hidden = [ status !== 'any', tenure !== 'any', sale !== 'any', added !== 'any' ].filter( Boolean ).length;
		var more = $( '.da-more-toggle' );
		var open = more.getAttribute( 'aria-expanded' ) === 'true';
		$( 'span', more ).textContent = ( open ? 'Hide advanced filters' : 'Advanced filters' ) + ( hidden ? ' (' + hidden + ')' : '' );
		more.classList.toggle( 'has-hidden', !! hidden && ! open );
		var any = q || radius !== 'any' || type !== 'all' || lo > 0 || hi < last || hidden;
		$( '.da-clear' ).disabled = ! any;

		// Keep the address bar in step so a filtered view can be shared.
		var params = new URLSearchParams();
		[ 'q', 'radius', 'type', 'status', 'tenure', 'sale', 'added' ].forEach( function ( k ) {
			var v = val( k ), blank = { q: '', radius: 'any', type: 'all' }[ k ];
			if ( v && v !== ( blank === undefined ? 'any' : blank ) ) { params.set( k, v ); }
		} );
		if ( lo > 0 ) { params.set( 'pmin', lo ); }
		if ( hi < last ) { params.set( 'pmax', hi ); }
		if ( sortSel.value !== 'lot' ) { params.set( 'sort', sortSel.value ); }
		if ( root.getAttribute( 'data-view' ) === 'list' ) { params.set( 'view', 'list' ); }
		try { history.replaceState( null, '', location.pathname + ( params.toString() ? '?' + params : '' ) ); } catch ( e ) {}

		var ids = shown.map( function ( r ) { return +r.dataset.id; } );
		syncPins( ids, refit );
		if ( state.pop && ids.indexOf( state.pop ) === -1 ) { closePop(); }
	}

	/* ---------- Price slider ---------- */
	function priceUI() {
		var lo = +pmin.value, hi = +pmax.value, active = lo > 0 || hi < last;
		$( '.da-price__fill' ).style.left = 'calc(10px + (100% - 20px) * ' + ( lo / last ) + ')';
		$( '.da-price__fill' ).style.width = 'calc((100% - 20px) * ' + ( ( hi - lo ) / last ) + ')';
		$( '.da-price__range' ).textContent = ( lo > 0 ? money( steps[ lo ] ) : 'No minimum' ) + ' – ' + ( hi < last ? money( steps[ hi ] ) : 'No maximum' );
		$( '.da-price__text' ).textContent = ! active ? 'Any price' : lo === 0 ? 'Up to ' + short( steps[ hi ] ) : hi === last ? short( steps[ lo ] ) + '+' : short( steps[ lo ] ) + ' – ' + short( steps[ hi ] );
		pmin.setAttribute( 'aria-valuetext', lo > 0 ? short( steps[ lo ] ) : 'No min' );
		pmax.setAttribute( 'aria-valuetext', hi < last ? short( steps[ hi ] ) : '£1m+' );
		$( '.da-price' ).classList.toggle( 'is-set', active );
	}
	pmin.addEventListener( 'input', function () { if ( +pmin.value >= +pmax.value ) { pmin.value = +pmax.value - 1; } priceUI(); apply( true ); } );
	pmax.addEventListener( 'input', function () { if ( +pmax.value <= +pmin.value ) { pmax.value = +pmin.value + 1; } priceUI(); apply( true ); } );

	var priceBtn = $( '.da-price__toggle' ), pricePanel = $( '.da-price__panel' );
	function setPrice( open ) { priceBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' ); pricePanel.hidden = ! open; }
	priceBtn.addEventListener( 'click', function ( e ) { e.stopPropagation(); setPrice( pricePanel.hidden ); } );
	$( '.da-price__done' ).addEventListener( 'click', function () { setPrice( false ); } );
	$( '.da-price__reset' ).addEventListener( 'click', function () { pmin.value = 0; pmax.value = last; priceUI(); apply( true ); } );
	document.addEventListener( 'click', function ( e ) { if ( ! pricePanel.hidden && ! $( '.da-price' ).contains( e.target ) ) { setPrice( false ); } } );

	/* ---------- Other controls ---------- */
	$$( '.da-filters select' ).forEach( function ( s ) { s.addEventListener( 'change', function () { apply( true ); } ); } );
	sortSel.addEventListener( 'change', function () { apply( false ); } );
	var qTimer;
	form.elements.q.addEventListener( 'input', function () { clearTimeout( qTimer ); qTimer = setTimeout( function () { apply( true ); }, 250 ); } );
	form.addEventListener( 'submit', function ( e ) { e.preventDefault(); apply( true ); } );

	var more = $( '.da-more-toggle' ), moreRow = $( '#da-more' );
	more.addEventListener( 'click', function () {
		var open = more.getAttribute( 'aria-expanded' ) !== 'true';
		more.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		moreRow.hidden = ! open;
		setPrice( false );
		apply( false );
	} );

	function clearAll() {
		form.elements.q.value = '';
		$$( '.da-filters select' ).forEach( function ( s ) { s.value = s.getAttribute( 'data-blank' ); } );
		pmin.value = 0; pmax.value = last;
		priceUI();
		apply( true );
	}
	$( '.da-clear' ).addEventListener( 'click', clearAll );
	$( '.da-clear-all' ).addEventListener( 'click', clearAll );

	$$( '.da-seg button' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () { setView( b.getAttribute( 'data-view' ) ); } );
	} );
	function setView( v ) {
		root.setAttribute( 'data-view', v );
		$$( '.da-seg button' ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', b.getAttribute( 'data-view' ) === v ? 'true' : 'false' ); } );
		if ( v === 'map' && map ) { setTimeout( function () { map.resize(); fitAll( visibleIds() ); }, 0 ); }
		apply( false );
	}
	function visibleIds() { return rows.filter( function ( r ) { return ! r.hidden; } ).map( function ( r ) { return +r.dataset.id; } ); }

	/* ---------- Rows: select, hover ---------- */
	rows.forEach( function ( r ) {
		var id = +r.dataset.id;
		r.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a, button' ) ) { return; }
			select( id, false );
		} );
		r.addEventListener( 'mouseenter', function () { state.hover = id; paint(); } );
		r.addEventListener( 'mouseleave', function () { state.hover = null; paint(); } );
	} );

	/* ---------- Map ---------- */
	var map = null, markers = {}, fallback = false;
	var loading = $( '.da-map__loading' ), fbBox = $( '.da-map__fallback' );

	function pinEl( l ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'da-pin' + ( l.past ? ' is-past' : '' );
		b.textContent = l.short;
		b.setAttribute( 'aria-label', l.aria );
		b.addEventListener( 'click', function ( e ) { e.stopPropagation(); select( l.id, true ); } );
		return b;
	}

	// Static fallback: place pins inside the bounds of all lots.
	var bounds = ( function () {
		if ( ! lots.length ) { return null; }
		var la = lots.map( function ( l ) { return l.lat; } ), ln = lots.map( function ( l ) { return l.lng; } );
		return { la0: Math.min.apply( null, la ), la1: Math.max.apply( null, la ), ln0: Math.min.apply( null, ln ), ln1: Math.max.apply( null, ln ) };
	}() );
	function fbPos( l ) {
		var x = bounds.ln1 === bounds.ln0 ? 50 : 8 + 84 * ( l.lng - bounds.ln0 ) / ( bounds.ln1 - bounds.ln0 );
		var y = bounds.la1 === bounds.la0 ? 50 : 12 + 78 * ( 1 - ( l.lat - bounds.la0 ) / ( bounds.la1 - bounds.la0 ) );
		return { x: x, y: y };
	}

	function syncPins( ids, refit ) {
		Object.keys( markers ).forEach( function ( id ) {
			if ( markers[ id ].marker ) { markers[ id ].marker.remove(); } else { markers[ id ].el.remove(); }
		} );
		markers = {};
		ids.forEach( function ( id ) {
			var l = byId[ id ];
			if ( ! l ) { return; }
			var el = pinEl( l );
			if ( map ) {
				markers[ id ] = { el: el, marker: new window.maplibregl.Marker( { element: el, anchor: 'bottom' } ).setLngLat( [ l.lng, l.lat ] ).addTo( map ) };
			} else if ( fallback && bounds ) {
				var p = fbPos( l );
				el.style.left = p.x + '%';
				el.style.top = p.y + '%';
				fbBox.appendChild( el );
				markers[ id ] = { el: el };
			}
		} );
		paint();
		if ( refit ) { fitAll( ids ); }
	}

	function fitAll( ids ) {
		if ( ! map || ! ids.length ) { return; }
		var b = new window.maplibregl.LngLatBounds();
		ids.forEach( function ( id ) { if ( byId[ id ] ) { b.extend( [ byId[ id ].lng, byId[ id ].lat ] ); } } );
		if ( b.isEmpty() ) { return; }
		var cam = map.cameraForBounds( b, { padding: 60 } );
		if ( ! cam || ! isFinite( cam.zoom ) ) { return; }
		map.jumpTo( { center: cam.center, zoom: Math.min( cam.zoom, 12.5 ) - 0.9 } );
	}

	function paint() {
		Object.keys( markers ).forEach( function ( id ) {
			var on = +id === state.active || +id === state.hover;
			markers[ id ].el.classList.toggle( 'is-active', on );
			var host = markers[ id ].marker ? markers[ id ].marker.getElement() : markers[ id ].el;
			host.style.zIndex = on ? '5' : '';
		} );
		rows.forEach( function ( r ) { r.classList.toggle( 'is-active', +r.dataset.id === state.active ); } );
	}

	function select( id, fromMap ) {
		state.active = id;
		paint();
		var l = byId[ id ];
		if ( l ) { openPop( l ); }
		if ( map && l && ! fromMap ) { map.easeTo( { center: [ l.lng, l.lat ], duration: 500 } ); }
		if ( fromMap ) {
			var row = document.getElementById( 'lot-' + id );
			if ( row && root.getAttribute( 'data-view' ) === 'map' && window.innerWidth >= 960 ) { row.scrollIntoView( { behavior: 'smooth', block: 'center' } ); }
		}
	}

	/* Popup card, positioned over the map at the pin */
	function openPop( l ) {
		state.pop = l.id;
		$( '.da-pop__img', pop ).style.backgroundImage = l.img ? "url('" + l.img + "')" : '';
		$( '.da-pop__meta', pop ).textContent = l.meta;
		$( '.da-pop__title', pop ).textContent = l.title;
		$( '.da-pop__price', pop ).textContent = l.price;
		$( '.da-pop__link', pop ).href = l.url;
		pop.setAttribute( 'aria-label', l.title );
		pop.hidden = false;
		placePop();
	}
	function closePop() { state.pop = null; pop.hidden = true; }
	function placePop() {
		if ( ! state.pop ) { return; }
		var l = byId[ state.pop ];
		var W = mapEl.clientWidth || 600, H = mapEl.clientHeight || 600, x, y;
		if ( map ) { var pt = map.project( [ l.lng, l.lat ] ); x = pt.x; y = pt.y; } else if ( bounds ) { var p = fbPos( l ); x = W * p.x / 100; y = H * p.y / 100; } else { return; }
		if ( x < -20 || x > W + 20 || y < -20 || y > H + 20 ) { pop.hidden = true; return; }
		pop.hidden = false;
		pop.style.left = Math.max( 140, Math.min( W - 140, x ) ) + 'px';
		pop.style.top = y + 'px';
		pop.style.transform = y < 300 ? 'translate(-50%, 14px)' : 'translate(-50%, calc(-100% - 40px))';
	}
	$( '.da-pop__close', pop ).addEventListener( 'click', closePop );

	function useFallback() {
		if ( map ) { return; }
		fallback = true;
		loading.hidden = true;
		fbBox.hidden = false;
		apply( false );
	}

	function boot() {
		if ( ! mapEl || ! lots.length ) { loading.hidden = true; return; }
		var failTimer = setTimeout( useFallback, 9000 );
		var tries = 0;
		( function wait() {
			if ( window.maplibregl ) { return start(); }
			if ( ++tries > 90 ) { return useFallback(); }
			setTimeout( wait, 100 );
		}() );
		function start() {
			try {
				var m = new window.maplibregl.Map( { container: mapEl, style: 'https://tiles.openfreemap.org/styles/positron', center: [ -1.52, 52.94 ], zoom: 8.6 } );
				m.addControl( new window.maplibregl.NavigationControl( { showCompass: false } ), 'top-right' );
				m.on( 'load', function () {
					clearTimeout( failTimer );
					if ( fallback ) { fbBox.hidden = true; $$( '.da-pin', fbBox ).forEach( function ( p ) { p.remove(); } ); fallback = false; }
					map = m;
					loading.hidden = true;
					apply( true );
				} );
				m.on( 'move', placePop );
				m.on( 'click', closePop );
			} catch ( e ) { useFallback(); }
		}
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) { closePop(); setPrice( false ); }
	} );
	window.addEventListener( 'resize', placePop );

	// Initial state from the URL (e.g. the home page search sends ?q=).
	if ( [ 'status', 'tenure', 'sale', 'added' ].some( function ( k ) { return val( k ) && val( k ) !== 'any'; } ) ) {
		more.setAttribute( 'aria-expanded', 'true' );
		moreRow.hidden = false;
	}
	setView( root.getAttribute( 'data-view' ) || 'map' );
	priceUI();
	apply( false );
	boot();
}() );

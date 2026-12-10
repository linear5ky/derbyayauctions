<?php
/**
 * Property page building blocks.
 *
 * Every lot page is drawn from one shared WPBakery page, "Property page layout"
 * (Pages > Property page layout, or the page chosen in Customize > Lot page defaults).
 * That page is built from normal rows/columns/text blocks plus the "Lot ..." elements
 * below, which fill themselves in from whichever lot is being viewed. While editing the
 * layout page itself, the elements show the first published lot as a preview.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The lot the elements should describe.
 */
function da_lot_context_id() {
	if ( is_singular( 'lot' ) ) {
		return (int) get_queried_object_id();
	}
	if ( 'lot' === get_post_type() ) {
		return (int) get_the_ID();
	}
	static $preview = null;
	if ( null === $preview ) {
		$ids     = get_posts( array( 'post_type' => 'lot', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ) ) );
		$preview = $ids ? (int) $ids[0] : 0;
	}
	return $preview;
}

/**
 * Assets for lot pages (also needed when previewing the layout page).
 */
function da_lot_assets() {
	wp_enqueue_style( 'maplibre', 'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css', array(), null );
	wp_enqueue_script( 'maplibre', 'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js', array(), null, array( 'in_footer' => true ) );
	wp_enqueue_script( 'da-property', DA_URI . '/assets/js/property.js', array(), DA_VERSION, array( 'in_footer' => true ) );
}

/**
 * Everything the Property page needs about one lot, worked out once.
 */
function da_lot_view( $id = 0 ) {
	static $cache = array();
	$id = $id ? (int) $id : da_lot_context_id();
	if ( ! $id ) {
		return null;
	}
	if ( isset( $cache[ $id ] ) ) {
		return $cache[ $id ];
	}
	$l = da_lot( $id );
	$f = function ( $k ) use ( $id ) {
		return da_lot_field( $k, $id );
	};

	$title = $l['title'];
	$comma = strrpos( $title, ',' );
	$h1    = false !== $comma
		? esc_html( substr( $title, 0, $comma + 1 ) ) . ' <em>' . esc_html( trim( substr( $title, $comma + 1 ) ) ) . '</em>'
		: esc_html( $title );

	$photos = $l['photos'];
	$plans  = array();
	foreach ( da_lot_ids( 'floorplans', $id ) as $pid ) {
		$plans[] = array( 'src' => da_img( $pid, 'full' ), 'label' => get_the_title( $pid ) ? get_the_title( $pid ) : __( 'Floorplan', 'derby-auctions' ) );
	}

	$sale_method = $f( 'sale_method' ) ? $f( 'sale_method' ) : ( 'online' === $l['sale'] ? 'Online timed, unconditional' : 'Live-stream, unconditional' );
	$nearby      = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $f( 'nearby' ) ) as $line ) {
		$bits = array_map( 'trim', explode( '|', $line ) );
		if ( count( $bits ) >= 3 ) {
			$nearby[] = $bits;
		}
	}
	$register = $f( 'register_url' ) ? $f( 'register_url' ) : da_opt( 'da_register_url' );
	$enquiry  = $f( 'enquiry_url' ) ? $f( 'enquiry_url' ) : 'mailto:' . da_opt( 'da_email' ) . '?subject=' . rawurlencode( 'Enquiry: ' . trim( $l['lot'] . ' ' . $title ) );

	$cache[ $id ] = array(
		'id'       => $id,
		'l'        => $l,
		'f'        => $f,
		'title'    => $title,
		'h1'       => $h1,
		'n'        => count( $photos ),
		'full'     => array_map( function ( $p ) { return da_img( $p, 'da-hero' ); }, $photos ),
		'small'    => array_map( function ( $p ) { return da_img( $p, 'medium_large' ); }, $photos ),
		'alts'     => array_map( function ( $p ) use ( $title ) { return da_img_alt( $p, $title ); }, $photos ),
		'plans'    => $plans,
		'key_info' => array_filter( array(
			__( 'Sale method', 'derby-auctions' )        => $sale_method,
			__( 'Deposit on the day', 'derby-auctions' ) => $f( 'deposit' ) ? $f( 'deposit' ) : da_opt( 'da_lot_deposit' ),
			__( 'Completion', 'derby-auctions' )         => $f( 'completion' ) ? $f( 'completion' ) : da_opt( 'da_lot_completion' ),
			__( 'Buyer’s fee', 'derby-auctions' )        => $f( 'buyers_fee' ) ? $f( 'buyers_fee' ) : da_opt( 'da_lot_fee' ),
			__( 'Occupancy', 'derby-auctions' )          => $f( 'occupancy' ),
			__( 'EPC rating', 'derby-auctions' )         => $f( 'epc' ),
			__( 'Council tax band', 'derby-auctions' )   => $f( 'council_tax' ),
		) ),
		'features' => array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $f( 'key_features' ) ) ) ),
		'nearby'   => $nearby,
		'register' => $register,
		'legal'    => $f( 'legal_pack' ) ? $f( 'legal_pack' ) : '#legal',
		'enquiry'  => $enquiry,
		'upcoming' => ! $l['past'] && $l['auction_ts'] > time(),
		'maps_url' => null !== $l['lat'] ? 'https://www.google.com/maps/search/?api=1&query=' . $l['lat'] . ',' . $l['lng'] : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $l['address'] ),
	);
	return $cache[ $id ];
}

/** Headline helper: "Before you" + italic "bid". */
function da_lot_h( $one, $two ) {
	return esc_html( $one ) . ( '' !== (string) $two ? ' <em>' . esc_html( $two ) . '</em>' : '' );
}

/** Shared registration: every lot element loads the page assets and bails without a lot. */
function da_lot_shortcode( $tag, $defaults, $render ) {
	add_shortcode( $tag, function ( $atts ) use ( $tag, $defaults, $render ) {
		$v = da_lot_view();
		if ( ! $v ) {
			return '';
		}
		da_lot_assets();
		$a = shortcode_atts( $defaults, $atts, $tag );
		ob_start();
		$render( $v, $a );
		return ob_get_clean();
	} );
}

function da_lot_element_defaults() {
	return array(
		'da_lot_header'      => array( 'back' => 'Back to properties' ),
		'da_lot_gallery'     => array( 'show_thumbs' => 'yes', 'show_facts' => 'yes' ),
		'da_lot_sidebar'     => array( 'bid_1' => 'Before you', 'bid_2' => 'bid', 'show_bid' => 'yes' ),
		'da_lot_about'       => array( 'eyebrow' => 'About this lot' ),
		'da_lot_legal'       => array( 'title_1' => 'Read the documents', 'title_2' => 'before you bid', 'text' => '', 'button' => 'View legal pack' ),
		'da_lot_location'    => array( 'title' => 'Location', 'nearby' => 'What’s nearby', 'maps' => 'View on Google Maps' ),
		'da_lot_stamp_duty'  => array( 'title_1' => 'Stamp duty', 'title_2' => 'calculator', 'intro' => 'Set to this lot’s guide price. Change the value to see what you might pay at a different price.' ),
		'da_lot_terms'       => array( 'title_1' => 'Terms of', 'title_2' => 'sale', 'intro' => 'Please read these carefully. By bidding you agree to the terms below and the Common Auction Conditions.' ),
		'da_lot_similar'     => array( 'title_1' => 'You may', 'title_2' => 'also like', 'count' => '6', 'button' => 'View all lots' ),
	);
}
$GLOBALS['da_lot_defaults'] = da_lot_element_defaults();

/* ---------------- Title, tags and back link ---------------- */
da_lot_shortcode( 'da_lot_header', $GLOBALS['da_lot_defaults']['da_lot_header'], function ( $v, $a ) {
	$l = $v['l'];
	?>
	<div class="da-lot-el da-lot-head da-lot__top">
		<?php if ( $a['back'] ) : ?><div class="da-lot__back"><a href="<?php echo esc_url( da_buy_url() ); ?>"><span aria-hidden="true">←</span> <?php echo esc_html( $a['back'] ); ?></a></div><?php endif; ?>
		<div class="da-lot__tags">
			<?php if ( $l['lot'] ) : ?><span class="da-tag"><?php echo esc_html( $l['lot'] ); ?></span><?php endif; ?>
			<?php echo da_status_badge( $l ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="da-lot__sale"><?php echo esc_html( $l['sale_label'] ); ?></span>
		</div>
		<h1 class="da-lot__title"><?php echo $v['h1']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in da_lot_view ?></h1>
		<?php if ( $l['address'] ) : ?><p class="da-lot__address"><?php echo esc_html( $l['address'] ); ?></p><?php endif; ?>
	</div>
	<?php
} );

/* ---------------- Gallery, thumbnails, key facts (+ photo and floorplan viewers) ---------------- */
da_lot_shortcode( 'da_lot_gallery', $GLOBALS['da_lot_defaults']['da_lot_gallery'], function ( $v, $a ) {
	$l = $v['l'];
	$n = $v['n'];
	?>
	<div class="da-lot-el da-lot-gallery">
		<div class="da-gallery" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Property photos', 'derby-auctions' ); ?>" data-full="<?php echo esc_attr( wp_json_encode( $v['full'] ) ); ?>" data-alts="<?php echo esc_attr( wp_json_encode( $v['alts'] ) ); ?>">
			<?php foreach ( $v['full'] as $i => $src ) : ?>
				<button type="button" class="da-gallery__slide<?php echo 0 === $i ? ' is-active' : ''; ?>" aria-label="<?php echo esc_attr( $v['alts'][ $i ] . ' — photo ' . ( $i + 1 ) . ' of ' . $n ); ?>" <?php echo 0 === $i ? '' : 'tabindex="-1" aria-hidden="true"'; ?> style="background-image:url('<?php echo esc_url( $src ); ?>')"></button>
			<?php endforeach; ?>
			<div class="da-gallery__shade" aria-hidden="true"></div>
			<?php if ( $n > 1 ) : ?>
				<button type="button" class="da-gallery__arrow da-gallery__arrow--prev" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous photo', 'derby-auctions' ); ?>"><?php echo da_chevron( 'left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" class="da-gallery__arrow da-gallery__arrow--next" data-dir="1" aria-label="<?php esc_attr_e( 'Next photo', 'derby-auctions' ); ?>"><?php echo da_chevron( 'right', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php endif; ?>
			<div class="da-gallery__bar">
				<div class="da-gallery__btns">
					<?php if ( $n ) : ?><button type="button" class="da-ghost da-open-lightbox"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg><?php esc_html_e( 'View all photos', 'derby-auctions' ); ?></button><?php endif; ?>
					<a class="da-ghost da-ghost--map" href="#location"><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 017 7c0 5-7 13-7 13S5 14 5 9a7 7 0 017-7zm0 4.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5z"/></svg><?php esc_html_e( 'Map', 'derby-auctions' ); ?></a>
					<?php if ( $v['plans'] ) : ?><button type="button" class="da-ghost da-open-plans" aria-haspopup="dialog"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18"/><path d="M3 12h7M10 12v4M14 3v6M14 13h7M17 13v8"/></svg><?php echo esc_html( sprintf( __( 'Floorplans (%d)', 'derby-auctions' ), count( $v['plans'] ) ) ); ?></button><?php endif; ?>
				</div>
				<?php if ( $n ) : ?><span class="da-gallery__count" aria-live="polite">1 / <?php echo (int) $n; ?></span><?php endif; ?>
			</div>
		</div>
		<?php if ( $n > 1 && 'yes' === $a['show_thumbs'] ) : ?>
			<div class="da-thumbs" style="--da-thumbs:<?php echo (int) min( $n, 8 ); ?>">
				<?php foreach ( $v['small'] as $i => $src ) : ?>
					<button type="button" class="da-thumb<?php echo 0 === $i ? ' is-current' : ''; ?>" data-i="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( 'Show photo ' . ( $i + 1 ) . ': ' . $v['alts'][ $i ] ); ?>" style="background-image:url('<?php echo esc_url( $src ); ?>')"></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php if ( $l['specs'] && 'yes' === $a['show_facts'] ) : ?>
			<ul class="da-facts" aria-label="<?php esc_attr_e( 'Key facts', 'derby-auctions' ); ?>">
				<?php foreach ( $l['specs'] as $s ) : ?>
					<li><?php echo da_icon( $s['icon'], '#7a6a52' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $s['text'] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

	<?php if ( $n ) : ?>
		<div class="da-viewer da-lightbox" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Photo viewer', 'derby-auctions' ); ?>" hidden>
			<div class="da-viewer__top"><span class="da-viewer__count">1 / <?php echo (int) $n; ?> · <?php echo esc_html( $v['title'] ); ?></span><button type="button" class="da-viewer__close" aria-label="<?php esc_attr_e( 'Close photo viewer', 'derby-auctions' ); ?>"><?php esc_html_e( 'Close', 'derby-auctions' ); ?> <span aria-hidden="true">×</span></button></div>
			<div class="da-viewer__stage">
				<div class="da-viewer__img" role="img"></div>
				<button type="button" class="da-viewer__arrow da-viewer__arrow--prev" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous photo', 'derby-auctions' ); ?>"><?php echo da_chevron( 'left', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" class="da-viewer__arrow da-viewer__arrow--next" data-dir="1" aria-label="<?php esc_attr_e( 'Next photo', 'derby-auctions' ); ?>"><?php echo da_chevron( 'right', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
			<div class="da-viewer__thumbs">
				<?php foreach ( $v['small'] as $i => $src ) : ?>
					<button type="button" class="da-viewer__thumb" data-i="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( 'Show photo ' . ( $i + 1 ) ); ?>" style="background-image:url('<?php echo esc_url( $src ); ?>')"></button>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $v['plans'] ) : $plans = $v['plans']; ?>
		<div class="da-viewer da-plans" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Floorplans', 'derby-auctions' ); ?>" data-plans="<?php echo esc_attr( wp_json_encode( $plans ) ); ?>" hidden>
			<div class="da-viewer__top">
				<span><?php echo esc_html( __( 'Floorplans', 'derby-auctions' ) . ' · ' . $v['title'] ); ?></span>
				<div class="da-plans__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Floors', 'derby-auctions' ); ?>">
					<?php foreach ( $plans as $i => $p ) : ?>
						<button type="button" role="tab" data-i="<?php echo (int) $i; ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>"><?php echo esc_html( $p['label'] ); ?></button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="da-viewer__close" aria-label="<?php esc_attr_e( 'Close floorplans', 'derby-auctions' ); ?>"><?php esc_html_e( 'Close', 'derby-auctions' ); ?> <span aria-hidden="true">×</span></button>
			</div>
			<div class="da-viewer__stage da-plans__stage">
				<img class="da-plans__img" src="<?php echo esc_url( $plans[0]['src'] ); ?>" alt="<?php echo esc_attr( 'Floorplan — ' . $plans[0]['label'] ); ?>">
				<?php if ( count( $plans ) > 1 ) : ?>
					<button type="button" class="da-viewer__arrow da-viewer__arrow--prev" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous floor', 'derby-auctions' ); ?>"><?php echo da_chevron( 'left', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<button type="button" class="da-viewer__arrow da-viewer__arrow--next" data-dir="1" aria-label="<?php esc_attr_e( 'Next floor', 'derby-auctions' ); ?>"><?php echo da_chevron( 'right', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
	</div>
	<?php
} );

/* ---------------- Dark sidebar: guide price, countdown, buttons, Before you bid ---------------- */
da_lot_shortcode( 'da_lot_sidebar', $GLOBALS['da_lot_defaults']['da_lot_sidebar'], function ( $v, $a ) {
	$l = $v['l'];
	$f = $v['f'];
	?>
	<aside class="da-lot-el da-side" aria-label="<?php esc_attr_e( 'Auction and enquiries', 'derby-auctions' ); ?>">
		<p class="da-side__label"><?php echo esc_html( $l['price_label'] ); ?></p>
		<p class="da-side__price"><?php echo esc_html( $l['guide'] ); ?></p>

		<?php if ( $v['upcoming'] ) : ?>
			<p class="da-side__label da-side__label--gap"><?php esc_html_e( 'Auction starts in', 'derby-auctions' ); ?></p>
			<div class="da-timer" data-ts="<?php echo (int) $l['auction_ts']; ?>">
				<div><span data-u="d">00</span><span><?php esc_html_e( 'Days', 'derby-auctions' ); ?></span></div>
				<div><span data-u="h">00</span><span><?php esc_html_e( 'Hours', 'derby-auctions' ); ?></span></div>
				<div><span data-u="m">00</span><span><?php esc_html_e( 'Mins', 'derby-auctions' ); ?></span></div>
			</div>
		<?php endif; ?>
		<?php if ( $l['date_long'] ) : ?>
			<p class="da-side__date"><?php echo da_cal_icon( '#d8cab5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php echo esc_html( $l['date_long'] ); ?></b> · <?php echo esc_html( $l['time'] ); ?></span></p>
			<?php if ( ! $l['past'] ) : ?><p class="da-side__text da-side__text--gap"><?php echo esc_html( 'online' === $l['sale'] ? __( 'Online timed auction · bid online from anywhere', 'derby-auctions' ) : __( 'Live-stream auction · bid online, by phone or by proxy', 'derby-auctions' ) ); ?></p><?php endif; ?>
		<?php endif; ?>

		<?php if ( ! $l['past'] ) : ?>
			<a class="da-side__btn da-side__btn--sand" href="<?php echo esc_url( $v['register'] ); ?>"><?php echo da_person_plus(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Register to bid', 'derby-auctions' ); ?></a>
		<?php endif; ?>
		<a class="da-side__btn" href="<?php echo esc_url( $v['legal'] ); ?>"><?php esc_html_e( 'Legal pack', 'derby-auctions' ); ?> <span aria-hidden="true">→</span></a>
		<?php if ( 'sold' !== $l['status'] ) : ?>
			<a class="da-side__btn" href="<?php echo esc_url( $f( 'offer_url' ) ? $f( 'offer_url' ) : $v['enquiry'] ); ?>"><?php esc_html_e( 'Make an offer', 'derby-auctions' ); ?> <span aria-hidden="true">→</span></a>
			<p class="da-side__text"><?php echo esc_html( $l['past'] ? __( 'This lot is available after auction. Make an offer to the team.', 'derby-auctions' ) : __( 'Secure this lot before auction with an acceptable pre-auction offer.', 'derby-auctions' ) ); ?></p>
		<?php endif; ?>
		<a class="da-side__btn da-side__btn--gap" href="<?php echo esc_url( $f( 'viewing_url' ) ? $f( 'viewing_url' ) : $v['enquiry'] ); ?>"><?php esc_html_e( 'Request a viewing', 'derby-auctions' ); ?> <span aria-hidden="true">→</span></a>
		<a class="da-side__btn" href="<?php echo esc_url( $v['enquiry'] ); ?>"><?php esc_html_e( 'Send an enquiry', 'derby-auctions' ); ?> <span aria-hidden="true">→</span></a>

		<div class="da-side__links">
			<button type="button" class="da-side__link da-save" aria-pressed="false" data-lot="<?php echo (int) $v['id']; ?>"><?php echo da_heart(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Add to favourites', 'derby-auctions' ); ?></span></button>
			<button type="button" class="da-side__link da-share"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.9l7.6-4.3M8.2 13.1l7.6 4.3"/></svg><span><?php esc_html_e( 'Share', 'derby-auctions' ); ?></span></button>
		</div>

		<?php if ( $v['key_info'] && 'yes' === $a['show_bid'] ) : ?>
			<div class="da-side__bid">
				<h2><?php echo da_lot_h( $a['bid_1'], $a['bid_2'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
				<dl>
					<?php foreach ( $v['key_info'] as $k => $val ) : ?>
						<div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $val ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</div>
		<?php endif; ?>
	</aside>
	<?php
} );

/* ---------------- About this lot ---------------- */
da_lot_shortcode( 'da_lot_about', $GLOBALS['da_lot_defaults']['da_lot_about'], function ( $v, $a ) {
	$f    = $v['f'];
	$post = get_post( $v['id'] );
	?>
	<div class="da-lot-el da-panel da-lot-about">
		<?php if ( $a['eyebrow'] ) : ?><p class="da-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
		<?php if ( $f( 'headline' ) || $f( 'headline_em' ) ) : ?>
			<h2 class="da-panel__h"><?php echo da_lot_h( $f( 'headline' ), $f( 'headline_em' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
		<?php endif; ?>
		<div class="da-panel__prose"><?php echo wp_kses_post( wpautop( wptexturize( $post ? $post->post_content : '' ) ) ); ?></div>
		<?php if ( $v['features'] ) : ?>
			<ul class="da-panel__features">
				<?php foreach ( $v['features'] as $feat ) : ?><li><?php echo esc_html( $feat ); ?></li><?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
} );

/* ---------------- Legal pack panel ---------------- */
da_lot_shortcode( 'da_lot_legal', $GLOBALS['da_lot_defaults']['da_lot_legal'], function ( $v, $a ) {
	$f    = $v['f'];
	$text = '' !== trim( $a['text'] ) ? $a['text'] : da_opt( 'da_legal_intro' );
	?>
	<div class="da-lot-el da-panel da-panel--dark" id="legal">
		<div>
			<h2 class="da-panel__h"><?php echo da_lot_h( $a['title_1'], $a['title_2'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
			<?php if ( $text ) : ?><p><?php echo esc_html( $text ); ?></p><?php endif; ?>
		</div>
		<a class="da-btn da-btn--sand" href="<?php echo esc_url( $f( 'legal_pack' ) ? $f( 'legal_pack' ) : $v['register'] ); ?>"><?php echo esc_html( $a['button'] ); ?> <span aria-hidden="true">→</span></a>
	</div>
	<?php
} );

/* ---------------- Location map and nearby ---------------- */
da_lot_shortcode( 'da_lot_location', $GLOBALS['da_lot_defaults']['da_lot_location'], function ( $v, $a ) {
	$l = $v['l'];
	?>
	<div class="da-lot-el da-panel" id="location">
		<div class="da-panel__head">
			<div>
				<h2 class="da-panel__h"><?php echo esc_html( $a['title'] ); ?></h2>
				<?php if ( $l['address'] ) : ?><p class="da-chip"><?php echo da_icon( 'pin', '#15181d', 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $l['address'] ); ?></p><?php endif; ?>
			</div>
			<?php if ( $a['maps'] ) : ?><a class="da-textlink" href="<?php echo esc_url( $v['maps_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $a['maps'] ); ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
		</div>
		<?php if ( null !== $l['lat'] ) : ?>
			<div class="da-lot-map">
				<div class="da-map" role="region" aria-label="<?php esc_attr_e( 'Map showing the lot’s location', 'derby-auctions' ); ?>" data-lat="<?php echo esc_attr( $l['lat'] ); ?>" data-lng="<?php echo esc_attr( $l['lng'] ); ?>" data-label="<?php echo esc_attr( $l['lot'] ? $l['lot'] : $v['title'] ); ?>"></div>
				<div class="da-map__loading"><?php esc_html_e( 'Loading map…', 'derby-auctions' ); ?></div>
				<div class="da-map__fallback" hidden><span class="da-pin is-active"><?php echo esc_html( $l['lot'] ? $l['lot'] : $v['title'] ); ?></span><p><?php esc_html_e( 'Map preview · the live map could not load', 'derby-auctions' ); ?></p></div>
			</div>
		<?php endif; ?>
		<?php if ( $v['nearby'] ) : ?>
			<h3 class="da-label da-nearby__h"><?php echo esc_html( $a['nearby'] ); ?></h3>
			<ul class="da-nearby">
				<?php foreach ( $v['nearby'] as $nb ) : ?>
					<li><span><span class="da-nearby__kind"><?php echo esc_html( $nb[0] ); ?></span><span><?php echo esc_html( $nb[1] ); ?></span></span><span class="da-nearby__dist"><?php echo esc_html( $nb[2] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
} );

/* ---------------- Stamp duty, preset to the lot's guide price ---------------- */
da_lot_shortcode( 'da_lot_stamp_duty', $GLOBALS['da_lot_defaults']['da_lot_stamp_duty'], function ( $v, $a ) {
	$l = $v['l'];
	echo '<div class="da-lot-el da-lot-sd">';
	echo do_shortcode( sprintf(
		'[da_stamp_duty title_1="%s" title_2="%s" intro="%s" price="%d" link="%s" variant="panel"]',
		esc_attr( $a['title_1'] ),
		esc_attr( $a['title_2'] ),
		esc_attr( $a['intro'] ),
		(int) ( $l['price'] ? $l['price'] : 250000 ),
		esc_attr( $v['enquiry'] )
	) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '</div>';
} );

/* ---------------- Terms of sale (from Customize > Lot page defaults) ---------------- */
da_lot_shortcode( 'da_lot_terms', $GLOBALS['da_lot_defaults']['da_lot_terms'], function ( $v, $a ) {
	$terms = da_terms();
	if ( ! $terms ) {
		return;
	}
	?>
	<div class="da-lot-el da-panel">
		<h2 class="da-panel__h"><?php echo da_lot_h( $a['title_1'], $a['title_2'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
		<?php if ( $a['intro'] ) : ?><p class="da-panel__intro"><?php echo esc_html( $a['intro'] ); ?></p><?php endif; ?>
		<?php foreach ( $terms as $t ) : ?>
			<details class="da-acc"><summary><?php echo esc_html( $t['title'] ); ?><span class="da-acc__icon" aria-hidden="true">+</span></summary><p><?php echo esc_html( $t['body'] ); ?></p></details>
		<?php endforeach; ?>
	</div>
	<?php
} );

/* ---------------- Similar lots carousel ---------------- */
da_lot_shortcode( 'da_lot_similar', $GLOBALS['da_lot_defaults']['da_lot_similar'], function ( $v, $a ) {
	$l       = $v['l'];
	$others  = get_posts( array( 'post_type' => 'lot', 'post_status' => 'publish', 'posts_per_page' => 40, 'post__not_in' => array( $v['id'] ), 'fields' => 'ids', 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ) ) );
	$similar = array_map( 'da_lot', $others );
	usort( $similar, function ( $x, $y ) use ( $l ) {
		return ( $y['group'] === $l['group'] ) <=> ( $x['group'] === $l['group'] ) ?: ( $x['past'] <=> $y['past'] );
	} );
	$similar = array_slice( $similar, 0, max( 1, (int) $a['count'] ) );
	if ( ! $similar ) {
		return;
	}
	?>
	<section class="da-el da-lot-el da-similar">
		<div class="da-wrap da-similar__inner">
			<div class="da-head da-head--split">
				<h2 class="da-h2"><?php echo da_lot_h( $a['title_1'], $a['title_2'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
				<div class="da-similar__ctrl">
					<button type="button" class="da-similar__btn" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous lots', 'derby-auctions' ); ?>" aria-controls="da-similar-track" disabled><?php echo da_chevron( 'left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<button type="button" class="da-similar__btn" data-dir="1" aria-label="<?php esc_attr_e( 'Next lots', 'derby-auctions' ); ?>" aria-controls="da-similar-track"><?php echo da_chevron( 'right', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<?php if ( $a['button'] ) : ?><a class="da-btn da-btn--outline" href="<?php echo esc_url( da_buy_url() ); ?>"><?php echo esc_html( $a['button'] ); ?></a><?php endif; ?>
				</div>
			</div>
			<div class="da-similar__track" id="da-similar-track">
				<?php foreach ( $similar as $s ) : ?>
					<article class="da-card da-card--similar">
						<div class="da-card__media" style="background-image:url('<?php echo esc_url( $s['photos'] ? da_img( $s['photos'][0], 'da-card' ) : '' ); ?>')">
							<?php if ( $s['lot'] ) : ?><span class="da-card__lot"><?php echo esc_html( $s['lot'] ); ?></span><?php endif; ?>
						</div>
						<div class="da-card__body">
							<h3 class="da-card__title"><a href="<?php echo esc_url( $s['url'] ); ?>"><?php echo esc_html( $s['title'] ); ?></a></h3>
							<?php echo da_specs_list( $s['specs'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<div class="da-card__price-row">
								<div class="da-card__price"><span class="da-label"><?php echo esc_html( $s['price_label'] ); ?></span><span class="da-card__guide"><?php echo esc_html( $s['guide'] ); ?></span></div>
								<?php if ( $s['when'] ) : ?><p class="da-card__date"><?php echo da_cal_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $s['when'] ); ?></span></p><?php endif; ?>
							</div>
							<div class="da-card__cta"><a class="da-btn da-btn--dark" href="<?php echo esc_url( $s['url'] ); ?>"><?php esc_html_e( 'More details', 'derby-auctions' ); ?> <span aria-hidden="true">→</span></a></div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
} );

/* ------------------------------------------------------------------ */
/* The shared layout page                                              */
/* ------------------------------------------------------------------ */

/** The starting layout (also used if no layout page exists). */
function da_lot_default_layout() {
	return '[vc_row da_pt="s" da_pb="l" equal_height="yes" el_class="da-lot-layout"]'
		. '[vc_column width="2/3"][da_lot_header][da_lot_gallery][da_lot_about][da_lot_legal][da_lot_location][da_lot_stamp_duty][da_lot_terms][/vc_column]'
		. '[vc_column width="1/3" el_class="da-lot-sidecol"][da_lot_sidebar][/vc_column]'
		. '[/vc_row]'
		. '[vc_row da_width="full"][vc_column][da_lot_similar][/vc_column][/vc_row]';
}

/** The page holding the Property layout, if there is one. */
function da_lot_layout_page() {
	$id = (int) get_theme_mod( 'da_lot_layout_page', 0 );
	if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
		return get_post( $id );
	}
	$page = get_page_by_path( 'property-layout' );
	return ( $page && 'trash' !== $page->post_status ) ? $page : null;
}

/** Customizer: choose the layout page. */
add_action( 'customize_register', function ( $wp ) {
	$wp->add_setting( 'da_lot_layout_page', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
	$wp->add_control( 'da_lot_layout_page', array(
		'type'        => 'dropdown-pages',
		'section'     => 'da_lotdefs',
		'label'       => __( 'Property page layout', 'derby-auctions' ),
		'description' => __( 'The WPBakery page every lot is drawn from. Leave unset to use the page called “Property page layout”.', 'derby-auctions' ),
	) );
}, 20 );

/** Lot pages: load assets early and print the layout page's WPBakery custom CSS. */
add_action( 'wp', function () {
	if ( is_singular( 'lot' ) ) {
		add_action( 'wp_enqueue_scripts', 'da_lot_assets', 20 );
	}
} );
add_action( 'wp_head', function () {
	if ( ! is_singular( 'lot' ) ) {
		return;
	}
	$page = da_lot_layout_page();
	if ( ! $page ) {
		return;
	}
	$css = (string) get_post_meta( $page->ID, '_wpb_shortcodes_custom_css', true ) . (string) get_post_meta( $page->ID, '_wpb_post_custom_css', true );
	if ( '' !== trim( $css ) ) {
		echo '<style id="da-lot-layout-css">' . wp_strip_all_tags( $css ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}, 1000 );

/** Hide the layout page from search and the front end for visitors. */
add_action( 'template_redirect', function () {
	$page = da_lot_layout_page();
	if ( $page && is_page( $page->ID ) && ! current_user_can( 'edit_post', $page->ID ) ) {
		wp_safe_redirect( da_buy_url() );
		exit;
	}
} );

/** Note on the layout page in the editor list. */
add_filter( 'display_post_states', function ( $states, $post ) {
	$page = da_lot_layout_page();
	if ( $page && (int) $page->ID === (int) $post->ID ) {
		$states['da_lot_layout'] = __( 'Property page layout', 'derby-auctions' );
	}
	return $states;
}, 10, 2 );

/* WPBakery: Add Element > "Derby Auctions: Property" tab. */
add_action( 'vc_before_init', function () {
	if ( ! function_exists( 'vc_map' ) ) {
		return;
	}
	$d   = da_lot_element_defaults();
	$cat = __( 'Derby Auctions: Property', 'derby-auctions' );
	$yes = array( __( 'Yes', 'derby-auctions' ) => 'yes', __( 'No', 'derby-auctions' ) => 'no' );
	$t   = function ( $tag, $name, $heading, $type = 'textfield' ) use ( $d ) {
		return array( 'type' => $type, 'param_name' => $name, 'heading' => $heading, 'value' => $d[ $tag ][ $name ], 'admin_label' => 'title_1' === $name || 'title' === $name );
	};
	$note = __( 'Filled in from the lot being viewed. Use on the Property page layout.', 'derby-auctions' );
	$els  = array(
		'da_lot_header'     => array( __( 'Lot title and tags', 'derby-auctions' ), array( $t( 'da_lot_header', 'back', __( 'Back link text (blank to hide)', 'derby-auctions' ) ) ) ),
		'da_lot_gallery'    => array( __( 'Lot photos', 'derby-auctions' ), array(
			array( 'type' => 'dropdown', 'param_name' => 'show_thumbs', 'heading' => __( 'Show thumbnails', 'derby-auctions' ), 'value' => $yes, 'std' => 'yes' ),
			array( 'type' => 'dropdown', 'param_name' => 'show_facts', 'heading' => __( 'Show key facts (beds, baths…)', 'derby-auctions' ), 'value' => $yes, 'std' => 'yes' ),
		) ),
		'da_lot_sidebar'    => array( __( 'Lot price and bidding sidebar', 'derby-auctions' ), array(
			$t( 'da_lot_sidebar', 'bid_1', __( '“Before you bid” heading', 'derby-auctions' ) ),
			$t( 'da_lot_sidebar', 'bid_2', __( 'Heading (italic part)', 'derby-auctions' ) ),
			array( 'type' => 'dropdown', 'param_name' => 'show_bid', 'heading' => __( 'Show “Before you bid” details', 'derby-auctions' ), 'value' => $yes, 'std' => 'yes' ),
		) ),
		'da_lot_about'      => array( __( 'About this lot', 'derby-auctions' ), array( $t( 'da_lot_about', 'eyebrow', __( 'Small heading', 'derby-auctions' ) ) ) ),
		'da_lot_legal'      => array( __( 'Lot legal pack panel', 'derby-auctions' ), array(
			$t( 'da_lot_legal', 'title_1', __( 'Headline', 'derby-auctions' ) ),
			$t( 'da_lot_legal', 'title_2', __( 'Headline (italic part)', 'derby-auctions' ) ),
			array( 'type' => 'textarea', 'param_name' => 'text', 'heading' => __( 'Text (blank uses Customize › Lot page defaults)', 'derby-auctions' ), 'value' => '' ),
			$t( 'da_lot_legal', 'button', __( 'Button text', 'derby-auctions' ) ),
		) ),
		'da_lot_location'   => array( __( 'Lot location map', 'derby-auctions' ), array(
			$t( 'da_lot_location', 'title', __( 'Heading', 'derby-auctions' ) ),
			$t( 'da_lot_location', 'nearby', __( 'Nearby heading', 'derby-auctions' ) ),
			$t( 'da_lot_location', 'maps', __( 'Google Maps link text (blank to hide)', 'derby-auctions' ) ),
		) ),
		'da_lot_stamp_duty' => array( __( 'Lot stamp duty calculator', 'derby-auctions' ), array(
			$t( 'da_lot_stamp_duty', 'title_1', __( 'Headline', 'derby-auctions' ) ),
			$t( 'da_lot_stamp_duty', 'title_2', __( 'Headline (italic part)', 'derby-auctions' ) ),
			$t( 'da_lot_stamp_duty', 'intro', __( 'Intro', 'derby-auctions' ), 'textarea' ),
		) ),
		'da_lot_terms'      => array( __( 'Lot terms of sale', 'derby-auctions' ), array(
			$t( 'da_lot_terms', 'title_1', __( 'Headline', 'derby-auctions' ) ),
			$t( 'da_lot_terms', 'title_2', __( 'Headline (italic part)', 'derby-auctions' ) ),
			$t( 'da_lot_terms', 'intro', __( 'Intro', 'derby-auctions' ), 'textarea' ),
		) ),
		'da_lot_similar'    => array( __( 'Similar lots carousel', 'derby-auctions' ), array(
			$t( 'da_lot_similar', 'title_1', __( 'Headline', 'derby-auctions' ) ),
			$t( 'da_lot_similar', 'title_2', __( 'Headline (italic part)', 'derby-auctions' ) ),
			$t( 'da_lot_similar', 'count', __( 'How many lots', 'derby-auctions' ) ),
			$t( 'da_lot_similar', 'button', __( 'Button text (blank to hide)', 'derby-auctions' ) ),
		) ),
	);
	foreach ( $els as $base => $e ) {
		vc_map( array(
			'name'        => $e[0],
			'base'        => $base,
			'category'    => $cat,
			'description' => $note,
			'params'      => $e[1],
		) );
	}
} );

<?php
/**
 * "Lots search and map" — the Buy page listing as a WPBakery element ([da_lot_search]).
 *
 * Every published lot is rendered server-side (works without JavaScript and for search
 * engines); assets/js/buy.js then filters, sorts and plots them on the map in place.
 * Filters also work as a plain GET form, e.g. /buy/?q=derby (used by the home page search).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function da_lot_search_defaults() {
	return array(
		'placeholder'   => 'Search town, postcode or lot number',
		'default_view'  => 'map',
		'default_sort'  => 'lot',
		'show_past'     => 'yes',
		'show_radius'   => 'yes',
		'empty_title_1' => 'No lots match',
		'empty_title_2' => 'those filters',
		'empty_text'    => 'Try widening your price range or searching a nearby town.',
		'none_text'     => 'New lots are added as each catalogue is published. Check back soon.',
	);
}

add_shortcode( 'da_lot_search', function ( $atts ) {
	$a = shortcode_atts( da_lot_search_defaults(), $atts, 'da_lot_search' );

	// Map library and page script, printed in the footer.
	wp_enqueue_style( 'maplibre', 'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css', array(), null );
	wp_enqueue_script( 'maplibre', 'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js', array(), null, array( 'in_footer' => true ) );
	wp_enqueue_script( 'da-buy', DA_URI . '/assets/js/buy.js', array(), DA_VERSION, array( 'in_footer' => true ) );

	$da_q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$da_get = function ( $key, $default ) {
		return isset( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	};

	$da_lots = array_map( 'da_lot', get_posts( array(
		'post_type'      => 'lot',
		'post_status'    => 'publish',
		'posts_per_page' => 500,
		'fields'         => 'ids',
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
	) ) );
	if ( 'yes' !== $a['show_past'] ) {
		$da_lots = array_values( array_filter( $da_lots, function ( $l ) {
			return ! $l['past'];
		} ) );
	}

	// Data for the map pins and popup.
	$da_map = array();
	foreach ( $da_lots as $l ) {
		if ( null === $l['lat'] || null === $l['lng'] ) {
			continue;
		}
		$da_map[] = array(
			'id'     => $l['id'],
			'lat'    => $l['lat'],
			'lng'    => $l['lng'],
			'short'  => $l['short'],
			'title'  => $l['title'],
			'meta'   => trim( $l['lot'] . ' · ' . $l['status_info']['label'], ' ·' ),
			'price'  => ( 'sold' === $l['status'] ? 'Sold · ' : 'Guide ' ) . $l['guide'],
			'img'    => $l['photos'] ? da_img( $l['photos'][0], 'medium_large' ) : '',
			'url'    => $l['url'],
			'past'   => $l['past'],
			'aria'   => trim( $l['lot'] . ', ' . $l['title'] . ', guide ' . $l['guide'], ', ' ),
		);
	}

	$da_price_steps = array( 0, 50000, 75000, 100000, 125000, 150000, 200000, 250000, 300000, 350000, 400000, 450000, 500000, 600000, 700000, 800000, 900000, 1000000 );

	ob_start();
	?>
<div class="da-el da-buy" data-view="<?php echo esc_attr( 'list' === $da_get( 'view', $a['default_view'] ) ? 'list' : 'map' ); ?>">
	<section class="da-filters" aria-label="<?php esc_attr_e( 'Search and filter properties', 'derby-auctions' ); ?>">
		<form class="da-wrap da-filters__form" role="search" method="get" action="<?php echo esc_url( get_permalink() ); ?>">
			<div class="da-filters__row">
				<div class="da-filters__search">
					<label class="screen-reader-text" for="da-q"><?php esc_html_e( 'Search location, postcode or lot', 'derby-auctions' ); ?></label>
					<input id="da-q" type="search" name="q" value="<?php echo esc_attr( $da_q ); ?>" placeholder="<?php echo esc_attr( $a['placeholder'] ); ?>">
					<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'derby-auctions' ); ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></button>
				</div>
				<?php
				$radius = array( 'any' => 'Any radius', 'area' => 'This area only' );
				foreach ( array( 5, 10, 15, 20, 25, 30, 40, 50, 75, 100 ) as $m ) {
					$radius[ (string) $m ] = $m . ' miles';
				}
				if ( 'yes' === $a['show_radius'] ) echo da_filter_select( 'radius', __( 'Search radius', 'derby-auctions' ), 'radius', $radius, $da_get( 'radius', 'any' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo da_filter_select( 'type', __( 'Property type', 'derby-auctions' ), 'house', array( 'all' => 'All property types', 'houses' => 'Houses', 'bungalows' => 'Bungalows', 'apartments' => 'Apartments', 'land' => 'Land', 'garages' => 'Garages', 'commercial' => 'Commercial' ), $da_get( 'type', 'all' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
				<div class="da-price">
					<button type="button" class="da-price__toggle" aria-expanded="false" aria-controls="da-price-panel"><?php echo da_icon( 'price', '#15181d', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="da-price__text"><?php esc_html_e( 'Any price', 'derby-auctions' ); ?></span><?php echo da_select_chevron(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<div class="da-price__panel" id="da-price-panel" role="group" aria-label="<?php esc_attr_e( 'Guide price range', 'derby-auctions' ); ?>" hidden>
						<p class="da-label"><?php esc_html_e( 'Guide price', 'derby-auctions' ); ?></p>
						<p class="da-price__range" aria-live="polite"><?php esc_html_e( 'No minimum – No maximum', 'derby-auctions' ); ?></p>
						<div class="da-price__slider" data-steps="<?php echo esc_attr( wp_json_encode( $da_price_steps ) ); ?>">
							<span class="da-price__track"></span><span class="da-price__fill"></span>
							<input class="da-range" type="range" name="pmin" min="0" max="<?php echo count( $da_price_steps ) - 1; ?>" step="1" value="<?php echo (int) $da_get( 'pmin', 0 ); ?>" aria-label="<?php esc_attr_e( 'Minimum guide price', 'derby-auctions' ); ?>">
							<input class="da-range" type="range" name="pmax" min="0" max="<?php echo count( $da_price_steps ) - 1; ?>" step="1" value="<?php echo (int) $da_get( 'pmax', count( $da_price_steps ) - 1 ); ?>" aria-label="<?php esc_attr_e( 'Maximum guide price', 'derby-auctions' ); ?>">
						</div>
						<div class="da-price__ends"><span><?php esc_html_e( 'No min', 'derby-auctions' ); ?></span><span>£1m+</span></div>
						<div class="da-price__foot">
							<button type="button" class="da-price__reset"><?php esc_html_e( 'Reset', 'derby-auctions' ); ?></button>
							<button type="button" class="da-price__done"><?php esc_html_e( 'Done', 'derby-auctions' ); ?></button>
						</div>
					</div>
				</div>
				<button type="button" class="da-more-toggle" aria-expanded="false" aria-controls="da-more"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg><span><?php esc_html_e( 'Advanced filters', 'derby-auctions' ); ?></span></button>
			</div>
			<div class="da-filters__row da-filters__more" id="da-more" hidden>
				<?php
				echo da_filter_select( 'status', __( 'Status', 'derby-auctions' ), 'status', array( 'any' => 'Any status', 'upcoming' => 'Upcoming', 'live' => 'Live', 'sold' => 'Sold', 'unsold' => 'Unsold / withdrawn' ), $da_get( 'status', 'any' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo da_filter_select( 'tenure', __( 'Tenure', 'derby-auctions' ), 'tenure', array( 'any' => 'Any tenure', 'freehold' => 'Freehold', 'leasehold' => 'Leasehold' ), $da_get( 'tenure', 'any' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo da_filter_select( 'sale', __( 'Sale type', 'derby-auctions' ), 'broadcast', array( 'any' => 'Any sale type', 'live' => 'Live stream', 'online' => 'Online timed' ), $da_get( 'sale', 'any' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo da_filter_select( 'added', __( 'Date added', 'derby-auctions' ), 'cal', array( 'any' => 'Added anytime', '1' => 'Last 24 hours', '7' => 'Last 7 days', '30' => 'Last 30 days', '60' => 'Last 60 days' ), $da_get( 'added', 'any' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
				<button type="button" class="da-clear" disabled><span><?php esc_html_e( 'Clear filters', 'derby-auctions' ); ?></span></button>
			</div>
		</form>
		<div class="da-toolbar">
			<div class="da-wrap da-toolbar__inner">
				<div class="da-toolbar__view" role="group" aria-label="<?php esc_attr_e( 'View', 'derby-auctions' ); ?>">
					<span><?php esc_html_e( 'View', 'derby-auctions' ); ?></span>
					<div class="da-seg">
						<button type="button" data-view="list" aria-pressed="false"><?php esc_html_e( 'List', 'derby-auctions' ); ?></button>
						<button type="button" data-view="map" aria-pressed="true"><?php esc_html_e( 'Map', 'derby-auctions' ); ?></button>
					</div>
				</div>
				<label class="da-toolbar__sort">
					<span><?php esc_html_e( 'Sort', 'derby-auctions' ); ?></span>
					<span class="da-toolbar__sort-box">
						<select name="sort" form="da-none">
							<?php
							$sort = $da_get( 'sort', $a['default_sort'] );
							foreach ( array( 'lot' => 'Lot number order', 'ending' => 'Ending first', 'high' => 'Highest price', 'low' => 'Lowest price', 'recent' => 'Newest listed' ) as $v => $t ) {
								echo '<option value="' . esc_attr( $v ) . '"' . selected( $sort, $v, false ) . '>' . esc_html( $t ) . '</option>';
							}
							?>
						</select>
						<?php echo da_select_chevron( 11 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
				</label>
				<p class="da-toolbar__count" aria-live="polite"><?php echo esc_html( sprintf( _n( '%d property', '%d properties', count( $da_lots ), 'derby-auctions' ), count( $da_lots ) ) ); ?></p>
			</div>
		</div>
	</section>

	<section class="da-results">
		<div class="da-results__list">
			<div class="da-results__empty" hidden>
				<h2><?php echo esc_html( $a['empty_title_1'] ); ?> <em><?php echo esc_html( $a['empty_title_2'] ); ?></em></h2>
				<p><?php echo esc_html( $a['empty_text'] ); ?></p>
				<button type="button" class="da-btn da-btn--dark da-clear-all"><?php esc_html_e( 'Clear filters', 'derby-auctions' ); ?></button>
			</div>
			<?php if ( ! $da_lots ) : ?>
				<p class="da-empty"><?php echo esc_html( $a['none_text'] ); ?></p>
			<?php endif; ?>
			<div class="da-results__grid">
				<?php
				foreach ( $da_lots as $l ) {
					echo da_lot_row( $l ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		</div>
		<div class="da-results__map">
			<div class="da-map" role="region" aria-label="<?php esc_attr_e( 'Map of lots', 'derby-auctions' ); ?>" data-lots="<?php echo esc_attr( wp_json_encode( $da_map ) ); ?>"></div>
			<div class="da-map__loading"><?php esc_html_e( 'Loading map…', 'derby-auctions' ); ?></div>
			<div class="da-map__fallback" hidden><p><?php esc_html_e( 'Map preview · the live map could not load', 'derby-auctions' ); ?></p></div>
			<div class="da-pop" role="dialog" hidden>
				<div class="da-pop__img"></div>
				<button type="button" class="da-pop__close" aria-label="<?php esc_attr_e( 'Close', 'derby-auctions' ); ?>">×</button>
				<div class="da-pop__body">
					<p class="da-pop__meta"></p>
					<p class="da-pop__title"></p>
					<p class="da-pop__price"></p>
					<a class="da-btn da-btn--dark da-pop__link" href="#"><?php esc_html_e( 'Go to listing', 'derby-auctions' ); ?> <span aria-hidden="true">→</span></a>
				</div>
			</div>
		</div>
	</section>
</div>
	<?php
	return ob_get_clean();
} );

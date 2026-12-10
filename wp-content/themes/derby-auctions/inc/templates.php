<?php
/**
 * Shared pieces for the Buy page and the Property (single lot) template.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is the current request the Buy page template?
 */
function da_is_buy_page() {
	return is_page_template( 'page-buy.php' );
}

/**
 * Find the Buy page: the first page containing the Lots search and map element,
 * or one still using the old Buy template.
 */
function da_find_buy_page() {
	global $wpdb;
	$id = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[da_lot_search%' ORDER BY menu_order, ID LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $id ) {
		return $id;
	}
	$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 1, 'meta_key' => '_wp_page_template', 'meta_value' => 'page-buy.php', 'fields' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	return $pages ? (int) $pages[0] : 0;
}

/**
 * URL of the page using the Buy template (first one found), for "Back to properties" etc.
 */
function da_buy_url() {
	static $url = null;
	if ( null === $url ) {
		$id  = da_find_buy_page();
		$url = $id ? get_permalink( $id ) : home_url( '/' );
	}
	return $url;
}

// Property page assets are loaded by inc/lot-elements.php (da_lot_assets).

/**
 * Status badge.
 */
function da_status_badge( $l ) {
	$s = $l['status_info'];
	return sprintf(
		'<span class="da-badge da-badge--%1$s">%2$s%3$s</span>',
		esc_attr( $s['class'] ),
		'live' === $s['class'] ? '<span class="da-pulse-dot" aria-hidden="true"></span>' : '',
		esc_html( $s['label'] )
	);
}

/**
 * Lot specs list.
 */
function da_specs_list( $specs ) {
	if ( ! $specs ) {
		return '';
	}
	$out = '<ul class="da-specs" aria-label="' . esc_attr__( 'Property details', 'derby-auctions' ) . '">';
	foreach ( $specs as $s ) {
		$out .= '<li>' . da_icon( $s['icon'] ) . '<span>' . esc_html( $s['text'] ) . '</span></li>';
	}
	return $out . '</ul>';
}

/**
 * Horizontal result card used on the Buy page. Carries data-* used by the filters.
 */
function da_lot_row( $l ) {
	$photos = array_map( function ( $id ) {
		return da_img( $id, 'da-card' );
	}, $l['photos'] );
	$n      = count( $photos );
	$search = strtolower( implode( ' ', array( $l['title'], $l['address'], $l['town'], $l['postcode'], $l['lot'] ) ) );
	ob_start();
	?>
	<article class="da-row" id="lot-<?php echo (int) $l['id']; ?>" tabindex="-1"
		data-id="<?php echo (int) $l['id']; ?>"
		data-lot="<?php echo esc_attr( $l['lot'] ); ?>"
		data-price="<?php echo esc_attr( $l['price'] ); ?>"
		data-status="<?php echo esc_attr( $l['status'] ); ?>"
		data-group="<?php echo esc_attr( $l['group'] ); ?>"
		data-tenure="<?php echo esc_attr( $l['tenure'] ); ?>"
		data-sale="<?php echo esc_attr( $l['sale'] ); ?>"
		data-beds="<?php echo (int) $l['beds']; ?>"
		data-listed="<?php echo (int) $l['listed']; ?>"
		data-ts="<?php echo (int) $l['auction_ts']; ?>"
		data-lat="<?php echo esc_attr( (string) $l['lat'] ); ?>"
		data-lng="<?php echo esc_attr( (string) $l['lng'] ); ?>"
		data-search="<?php echo esc_attr( $search ); ?>">
		<div class="da-row__media da-card__media" data-photos="<?php echo esc_attr( wp_json_encode( $photos ) ); ?>" style="background-image:url('<?php echo esc_url( $n ? $photos[0] : '' ); ?>')">
			<?php if ( $l['lot'] ) : ?><span class="da-card__lot"><?php echo esc_html( $l['lot'] ); ?></span><?php endif; ?>
			<button type="button" class="da-card__fav" aria-pressed="false" aria-label="<?php esc_attr_e( 'Save lot', 'derby-auctions' ); ?>"><?php echo da_heart(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php if ( $n > 1 ) : ?>
				<button type="button" class="da-card__step da-card__step--prev" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous photo', 'derby-auctions' ); ?>">‹</button>
				<button type="button" class="da-card__step da-card__step--next" data-dir="1" aria-label="<?php esc_attr_e( 'Next photo', 'derby-auctions' ); ?>">›</button>
				<span class="da-card__count">1/<?php echo (int) $n; ?></span>
			<?php endif; ?>
		</div>
		<div class="da-row__body">
			<?php echo da_status_badge( $l ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<h3 class="da-row__title"><a href="<?php echo esc_url( $l['url'] ); ?>"><?php echo esc_html( $l['title'] ); ?></a></h3>
			<?php if ( $l['address'] ) : ?><p class="da-row__address"><?php echo esc_html( $l['address'] ); ?></p><?php endif; ?>
			<?php echo da_specs_list( $l['specs'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $l['excerpt'] ) : ?><p class="da-row__desc"><?php echo esc_html( $l['excerpt'] ); ?></p><?php endif; ?>
			<div class="da-card__price-row">
				<div class="da-card__price"><span class="da-label"><?php echo esc_html( $l['price_label'] ); ?></span><span class="da-card__guide"><?php echo esc_html( $l['guide'] ); ?></span></div>
				<?php if ( $l['when'] ) : ?><p class="da-card__date"><?php echo da_cal_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $l['when'] ); ?></span></p><?php endif; ?>
			</div>
			<div class="da-card__cta"><a class="da-btn da-btn--dark" href="<?php echo esc_url( $l['url'] ); ?>"><?php esc_html_e( 'More details', 'derby-auctions' ); ?> <span aria-hidden="true">→</span></a></div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * A filter <select> with a leading icon.
 */
function da_filter_select( $name, $label, $icon, $options, $current ) {
	$blank = array_key_first( $options );
	$out   = '<div class="da-select' . ( (string) $current !== (string) $blank ? ' is-set' : '' ) . '">';
	$out  .= $icon ? '<span class="da-select__icon" aria-hidden="true">' . da_icon( $icon, '#15181d', 14 ) . '</span>' : '';
	$out  .= '<select name="' . esc_attr( $name ) . '" aria-label="' . esc_attr( $label ) . '" data-blank="' . esc_attr( $blank ) . '"' . ( $icon ? '' : ' class="no-icon"' ) . '>';
	foreach ( $options as $v => $t ) {
		$out .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $current, (string) $v, false ) . '>' . esc_html( $t ) . '</option>';
	}
	return $out . '</select>' . da_select_chevron() . '</div>';
}

/**
 * Terms of sale rows from the Customizer ("Title | text" per line).
 */
function da_terms() {
	$rows = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) da_opt( 'da_terms' ) ) as $line ) {
		$bits = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( 2 === count( $bits ) && '' !== $bits[0] ) {
			$rows[] = array( 'title' => $bits[0], 'body' => $bits[1] );
		}
	}
	return $rows;
}

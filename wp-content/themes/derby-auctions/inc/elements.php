<?php
/**
 * Page sections as shortcodes. inc/vc-map.php exposes each one in WPBakery
 * (Add Element > Derby Auctions) with fields for every piece of text, image and link.
 *
 * Defaults reproduce the approved home page design, so a freshly added element
 * already looks right and the client just edits the words.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default values for every element (also used as WPBakery field defaults).
 */
function da_element_defaults( $tag ) {
	$defaults = array(
		'da_hero'        => array(
			'images'     => '',
			'positions'  => "center 40%\ncenter top\ncenter 40%\ncenter",
			'eyebrow'    => 'Property auctions across the Midlands',
			'title_1'    => 'Local auctions,',
			'title_2'    => 'better results.',
			'intro'      => 'A modern auction house rooted in the county. Transparent guide prices, monthly online sales and completion in 28 days.',
			'btn1_text'  => 'Browse auction lots',
			'btn1_link'  => '',
			'btn2_text'  => 'Sell at auction',
			'btn2_link'  => '',
			'next_label' => 'Next auction',
			'next_date'  => '27 January 2027 at 10am',
			'next_link'  => '',
			'overlay'    => '0.4',
			'shadow'     => '0.5',
			'interval'   => '6.5',
		),
		'da_search'      => array(
			'buy_tab'         => 'Buy property',
			'buy_lead'        => 'Looking to',
			'buy_em'          => 'buy a property?',
			'buy_placeholder' => 'Enter location',
			'buy_cta'         => 'Search',
			'buy_action'      => '',
			'buy_more_text'   => 'View all properties',
			'buy_more_link'   => '',
			'sell_tab'        => 'Sell property',
			'sell_lead'       => 'Looking to',
			'sell_em'         => 'sell a property?',
			'sell_placeholder'=> 'Enter your postcode',
			'sell_cta'        => 'Get a valuation',
			'sell_action'     => '',
			'sell_more_text'  => 'Book a free appraisal',
			'sell_more_link'  => '',
			'overlap'         => 'yes',
		),
		'da_lots'        => array(
			'eyebrow'   => 'January sale · 28.01.27',
			'title'     => 'Current lots',
			'btn_text'  => 'View all lots',
			'btn_link'  => '',
			'count'     => '3',
			'orderby'   => 'menu_order',
			'ids'       => '',
			'show_head' => 'yes',
		),
		'da_steps'       => array(
			'eyebrow'         => 'How it works',
			'title_1'         => 'Buying at auction,',
			'title_2'         => 'made simple.',
			'intro'           => 'Every lot comes with a full legal pack and clear guide price. Register once, bid from anywhere and exchange the moment the hammer falls.',
			'steps'           => rawurlencode( wp_json_encode( array(
				array( 'title' => 'Find your lot', 'text' => 'Browse the catalogue, book a viewing and download the legal pack.' ),
				array( 'title' => 'Register to bid', 'text' => 'Verify your ID and funds online in minutes, ahead of auction day.' ),
				array( 'title' => 'Bid live', 'text' => 'Bid online, by phone or by proxy. Contracts exchange on the fall of the hammer.' ),
				array( 'title' => 'Complete', 'text' => 'Completion typically follows within 28 days. The keys are yours.' ),
			) ) ),
			'btn1_text'       => 'Register to bid',
			'btn1_link'       => '',
			'btn2_text'       => 'Buyer’s guide',
			'btn2_link'       => '',
			'pattern'         => '',
			'pattern_opacity' => '0.04',
		),
		'da_services'    => array(
			'eyebrow' => 'How can we help?',
			'title'   => 'Everything under one roof',
			'items'   => rawurlencode( wp_json_encode( array(
				array( 'title' => 'Buyers', 'cta' => 'Find out more' ),
				array( 'title' => 'Sellers', 'cta' => 'Find out more' ),
				array( 'title' => 'Mortgages', 'cta' => 'Find out more' ),
				array( 'title' => 'Auctions', 'cta' => 'Find out more' ),
				array( 'title' => 'Conveyancing', 'cta' => 'Find out more' ),
				array( 'title' => 'About us', 'cta' => 'Find out more' ),
			) ) ),
		),
		'da_stamp_duty'  => array(
			'title_1'   => 'Stamp duty',
			'title_2'   => 'calculator',
			'intro'     => 'See how much you might need to pay when buying your next property.',
			'price'     => '350000',
			'note'      => 'An estimate for residential purchases only. Your solicitor will confirm the exact amount.',
			'link_text' => 'Get in touch',
			'link'      => '',
			'image'     => '',
			'image_alt' => 'A family home on a residential street',
			'variant'   => '',
		),
		'da_split'       => array(
			'image'      => '',
			'image_side' => 'left',
			'eyebrow'    => 'Selling with us',
			'title_1'    => 'Thinking of selling',
			'title_2'    => 'at auction?',
			'text'       => 'Speed, certainty and a fair price set by the market. Our local team will advise on a guide and reserve, and handle everything through to completion.',
			'btn1_text'  => 'Book a free appraisal',
			'btn1_link'  => '',
			'btn2_text'  => 'Seller’s guide',
			'btn2_link'  => '',
		),
		'da_page_head'   => array(
			'eyebrow'    => '',
			'title_1'    => 'Page title',
			'title_2'    => '',
			'intro'      => '',
			'background' => 'white',
			'align'      => 'left',
			'size'       => 'compact',
		),
		'da_alerts'      => array(
			'title'       => 'Never miss a lot',
			'text'        => 'Catalogue alerts, new instructions and results straight to your inbox',
			'placeholder' => 'Your email address',
			'button'      => 'Subscribe',
			'action'      => '',
		),
	);
	return isset( $defaults[ $tag ] ) ? $defaults[ $tag ] : array();
}

function da_atts( $tag, $atts ) {
	return shortcode_atts( da_element_defaults( $tag ), $atts, $tag );
}

/* ------------------------------------------------------------------ */
/* Hero slider                                                         */
/* ------------------------------------------------------------------ */
add_shortcode( 'da_hero', function ( $atts ) {
	$a      = da_atts( 'da_hero', $atts );
	$ids    = array_filter( array_map( 'intval', explode( ',', (string) $a['images'] ) ) );
	$pos    = array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $a['positions'] ) );
	$slides = '';
	$i      = 0;
	foreach ( $ids as $id ) {
		$src = da_img( $id, 'da-hero' );
		if ( ! $src ) {
			continue;
		}
		$p       = ! empty( $pos[ $i ] ) ? $pos[ $i ] : 'center';
		$slides .= sprintf(
			'<div class="da-hero__slide%1$s" role="img" aria-label="%2$s" style="background-image:url(\'%3$s\');background-position:%4$s"></div>',
			0 === $i ? ' is-active' : '',
			esc_attr( da_img_alt( $id ) ),
			esc_url( $src ),
			esc_attr( $p )
		);
		$i++;
	}
	$count = $i;

	ob_start();
	?>
	<section class="da-el da-hero" data-interval="<?php echo esc_attr( (float) $a['interval'] * 1000 ); ?>" style="--da-overlay:<?php echo esc_attr( (float) $a['overlay'] ); ?>;--da-shadow:<?php echo esc_attr( (float) $a['shadow'] ); ?>">
		<div class="da-hero__media" aria-hidden="<?php echo $count ? 'false' : 'true'; ?>">
			<?php echo $slides; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?>
			<div class="da-hero__overlay"></div>
			<div class="da-hero__shadow"></div>
		</div>
		<div class="da-wrap da-hero__content">
			<?php if ( $a['eyebrow'] ) : ?><p class="da-hero__eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
			<h1 class="da-hero__title"><?php echo da_headline( $a['title_1'], $a['title_2'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
			<?php if ( $a['intro'] ) : ?><p class="da-hero__intro"><?php echo esc_html( $a['intro'] ); ?></p><?php endif; ?>
			<div class="da-hero__actions">
				<?php
				echo da_button( $a['btn1_text'], $a['btn1_link'], 'sand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo da_button( $a['btn2_text'], $a['btn2_link'], 'outline-light' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				if ( $a['next_date'] ) :
					$nl = da_link( $a['next_link'] );
					?>
					<a class="da-hero__next" href="<?php echo esc_url( $nl['url'] ? $nl['url'] : '#' ); ?>">
						<?php echo da_cal_icon( '#d8cab5', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><span class="da-hero__next-label"><?php echo esc_html( $a['next_label'] ); ?></span><span class="da-hero__next-date"><?php echo esc_html( $a['next_date'] ); ?></span></span>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $count > 1 ) : ?>
			<div class="da-wrap da-hero__nav-wrap">
				<div class="da-hero__nav" role="group" aria-label="<?php esc_attr_e( 'Hero images', 'derby-auctions' ); ?>">
					<span class="da-hero__arrows">
						<button type="button" class="da-hero__arrow" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous image', 'derby-auctions' ); ?>"><?php echo da_chevron( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
						<button type="button" class="da-hero__arrow" data-dir="1" aria-label="<?php esc_attr_e( 'Next image', 'derby-auctions' ); ?>"><?php echo da_chevron( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					</span>
					<span class="da-hero__progress" aria-hidden="true"><span class="da-hero__bar"></span></span>
				</div>
			</div>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
} );

/* ------------------------------------------------------------------ */
/* Buy / sell search tabs                                              */
/* ------------------------------------------------------------------ */
add_shortcode( 'da_search', function ( $atts ) {
	$a    = da_atts( 'da_search', $atts );
	$uid  = wp_unique_id( 'da-search-' );
	$tabs = array(
		'buy'  => array( 'tab' => $a['buy_tab'], 'lead' => $a['buy_lead'], 'em' => $a['buy_em'], 'ph' => $a['buy_placeholder'], 'cta' => $a['buy_cta'], 'action' => da_link( $a['buy_action'] )['url'], 'name' => 'q', 'more' => $a['buy_more_text'], 'more_link' => $a['buy_more_link'] ),
		'sell' => array( 'tab' => $a['sell_tab'], 'lead' => $a['sell_lead'], 'em' => $a['sell_em'], 'ph' => $a['sell_placeholder'], 'cta' => $a['sell_cta'], 'action' => da_link( $a['sell_action'] )['url'], 'name' => 'postcode', 'more' => $a['sell_more_text'], 'more_link' => $a['sell_more_link'] ),
	);
	ob_start();
	?>
	<section class="da-el da-search<?php echo 'yes' === $a['overlap'] ? ' da-search--overlap' : ''; ?>">
		<div class="da-wrap da-search__inner">
			<div class="da-search__tabs" role="tablist">
				<?php $first = true; foreach ( $tabs as $key => $t ) : ?>
					<button type="button" role="tab" class="da-search__tab" id="<?php echo esc_attr( $uid . '-tab-' . $key ); ?>" aria-controls="<?php echo esc_attr( $uid . '-' . $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><?php echo esc_html( $t['tab'] ); ?></button>
				<?php $first = false; endforeach; ?>
			</div>
			<?php $first = true; foreach ( $tabs as $key => $t ) : ?>
				<div class="da-search__panel" role="tabpanel" id="<?php echo esc_attr( $uid . '-' . $key ); ?>" aria-labelledby="<?php echo esc_attr( $uid . '-tab-' . $key ); ?>"<?php echo $first ? '' : ' hidden'; ?>>
					<h2 class="da-search__title"><?php echo esc_html( $t['lead'] ); ?> <em><?php echo esc_html( $t['em'] ); ?></em></h2>
					<form class="da-search__form" method="get" action="<?php echo esc_url( $t['action'] ? $t['action'] : home_url( '/' ) ); ?>">
						<label class="screen-reader-text" for="<?php echo esc_attr( $uid . '-in-' . $key ); ?>"><?php echo esc_html( $t['ph'] ); ?></label>
						<input id="<?php echo esc_attr( $uid . '-in-' . $key ); ?>" type="text" name="<?php echo esc_attr( $t['name'] ); ?>" placeholder="<?php echo esc_attr( $t['ph'] ); ?>">
						<button type="submit" class="da-btn da-btn--dark"><?php echo esc_html( $t['cta'] ); ?> <span aria-hidden="true">→</span></button>
					</form>
					<?php if ( $t['more'] ) : $ml = da_link( $t['more_link'] ); ?>
						<div class="da-search__more"><a href="<?php echo esc_url( $ml['url'] ? $ml['url'] : '#' ); ?>"><?php echo esc_html( $t['more'] ); ?> →</a></div>
					<?php endif; ?>
				</div>
			<?php $first = false; endforeach; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
} );

/* ------------------------------------------------------------------ */
/* Lot card (shared by the lots grid and, later, the Buy page)         */
/* ------------------------------------------------------------------ */
function da_lot_card( $post_id ) {
	$l      = da_lot( $post_id );
	$photos = $l['photos'];
	$n      = count( $photos );
	ob_start();
	?>
	<article class="da-card" data-lot="<?php echo esc_attr( $post_id ); ?>">
		<div class="da-card__media" data-photos="<?php echo esc_attr( wp_json_encode( array_map( function ( $id ) { return da_img( $id, 'da-card' ); }, $photos ) ) ); ?>" style="background-image:url('<?php echo esc_url( $n ? da_img( $photos[0], 'da-card' ) : '' ); ?>')">
			<?php if ( $l['lot'] ) : ?><span class="da-card__lot"><?php echo esc_html( $l['lot'] ); ?></span><?php endif; ?>
			<button type="button" class="da-card__fav" aria-pressed="false" aria-label="<?php esc_attr_e( 'Save lot', 'derby-auctions' ); ?>"><?php echo da_heart(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php if ( $n > 1 ) : ?>
				<button type="button" class="da-card__step da-card__step--prev" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous photo', 'derby-auctions' ); ?>">‹</button>
				<button type="button" class="da-card__step da-card__step--next" data-dir="1" aria-label="<?php esc_attr_e( 'Next photo', 'derby-auctions' ); ?>">›</button>
				<span class="da-card__count">1/<?php echo (int) $n; ?></span>
			<?php endif; ?>
		</div>
		<div class="da-card__body">
			<h3 class="da-card__title"><a href="<?php echo esc_url( $l['url'] ); ?>"><?php echo esc_html( $l['title'] ); ?></a></h3>
			<?php if ( $l['specs'] ) : ?>
				<ul class="da-specs" aria-label="<?php esc_attr_e( 'Property details', 'derby-auctions' ); ?>">
					<?php foreach ( $l['specs'] as $s ) : ?>
						<li><?php echo da_icon( $s['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $s['text'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="da-card__price-row">
				<div class="da-card__price"><span class="da-label"><?php esc_html_e( 'Guide price', 'derby-auctions' ); ?></span><span class="da-card__guide"><?php echo esc_html( $l['guide'] ); ?></span></div>
				<?php if ( $l['auction'] ) : ?><p class="da-card__date"><?php echo da_cal_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $l['auction'] ); ?></span></p><?php endif; ?>
			</div>
			<div class="da-card__cta"><a class="da-btn da-btn--dark" href="<?php echo esc_url( $l['url'] ); ?>"><?php esc_html_e( 'More details', 'derby-auctions' ); ?> <span aria-hidden="true">→</span></a></div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/* ------------------------------------------------------------------ */
/* Current lots grid                                                   */
/* ------------------------------------------------------------------ */
add_shortcode( 'da_lots', function ( $atts ) {
	$a    = da_atts( 'da_lots', $atts );
	$args = array(
		'post_type'      => 'lot',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, (int) $a['count'] ),
		'no_found_rows'  => true,
	);
	$ids = array_filter( array_map( 'intval', explode( ',', (string) $a['ids'] ) ) );
	if ( $ids ) {
		$args['post__in'] = $ids;
		$args['orderby']  = 'post__in';
	} elseif ( 'guide_price' === $a['orderby'] ) {
		$args['meta_key'] = 'guide_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
		$args['orderby']  = 'meta_value_num';
		$args['order']    = 'DESC';
	} elseif ( 'date' === $a['orderby'] ) {
		$args['orderby'] = 'date';
		$args['order']   = 'DESC';
	} else {
		$args['orderby'] = array( 'menu_order' => 'ASC', 'date' => 'DESC' );
	}
	$q = new WP_Query( $args );

	ob_start();
	?>
	<section class="da-el da-lots">
		<div class="da-wrap da-lots__inner">
<?php if ( 'no' !== $a['show_head'] ) : ?>
			<div class="da-head da-head--split">
				<div>
					<?php if ( $a['eyebrow'] ) : ?><p class="da-eyebrow da-eyebrow--grey"><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
					<h2 class="da-h2"><?php echo esc_html( $a['title'] ); ?></h2>
				</div>
				<?php echo da_button( $a['btn_text'], $a['btn_link'], 'outline', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<?php endif; ?>
			<?php if ( $q->have_posts() ) : ?>
				<div class="da-grid">
					<?php
					foreach ( $q->posts as $p ) {
						echo da_lot_card( $p->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			<?php else : ?>
				<p class="da-empty"><?php esc_html_e( 'New lots are added as each catalogue is published. Check back soon.', 'derby-auctions' ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<?php
	wp_reset_postdata();
	return ob_get_clean();
} );

/* ------------------------------------------------------------------ */
/* How it works (dark band with numbered steps)                        */
/* ------------------------------------------------------------------ */
add_shortcode( 'da_steps', function ( $atts ) {
	$a       = da_atts( 'da_steps', $atts );
	$steps   = da_group( $a['steps'] );
	$pattern = $a['pattern'] ? da_img( $a['pattern'], 'full' ) : DA_URI . '/assets/img/pattern.png';
	ob_start();
	?>
	<section class="da-el da-steps">
		<div class="da-steps__pattern" style="background-image:url('<?php echo esc_url( $pattern ); ?>');opacity:<?php echo esc_attr( (float) $a['pattern_opacity'] ); ?>"></div>
		<div class="da-wrap da-steps__inner">
			<div class="da-steps__head">
				<div>
					<?php if ( $a['eyebrow'] ) : ?><p class="da-eyebrow da-eyebrow--sand"><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
					<h2 class="da-h2"><?php echo da_headline( $a['title_1'], $a['title_2'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
				</div>
				<?php if ( $a['intro'] ) : ?><p class="da-steps__intro"><?php echo esc_html( $a['intro'] ); ?></p><?php endif; ?>
			</div>
			<ol class="da-steps__list">
				<?php foreach ( $steps as $k => $s ) : ?>
					<li class="da-step">
						<span class="da-step__num" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $k + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<h3 class="da-step__title"><?php echo esc_html( isset( $s['title'] ) ? $s['title'] : '' ); ?></h3>
						<p class="da-step__text"><?php echo esc_html( isset( $s['text'] ) ? $s['text'] : '' ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
			<div class="da-actions">
				<?php
				echo da_button( $a['btn1_text'], $a['btn1_link'], 'sand', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo da_button( $a['btn2_text'], $a['btn2_link'], 'outline-light', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
} );

/* ------------------------------------------------------------------ */
/* Services tiles                                                      */
/* ------------------------------------------------------------------ */
add_shortcode( 'da_services', function ( $atts ) {
	$a     = da_atts( 'da_services', $atts );
	$items = da_group( $a['items'] );
	ob_start();
	?>
	<section class="da-el da-services da-wrap">
		<div class="da-head da-head--center">
			<?php if ( $a['eyebrow'] ) : ?><p class="da-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
			<h2 class="da-h2"><?php echo esc_html( $a['title'] ); ?></h2>
		</div>
		<div class="da-services__grid">
			<?php
			foreach ( $items as $it ) :
				$l   = da_link( isset( $it['link'] ) ? $it['link'] : '' );
				$img = ! empty( $it['image'] ) ? da_img( $it['image'], 'large' ) : '';
				$pos = ! empty( $it['position'] ) ? $it['position'] : 'center';
				?>
				<a class="da-tile" href="<?php echo esc_url( $l['url'] ? $l['url'] : '#' ); ?>"<?php echo $l['target'] ? ' target="' . esc_attr( $l['target'] ) . '" rel="noopener"' : ''; ?> style="<?php echo $img ? esc_attr( "background-image:url('" . esc_url( $img ) . "');background-position:" . $pos ) : ''; ?>">
					<span class="da-tile__shade" aria-hidden="true"></span>
					<h3 class="da-tile__title"><?php echo esc_html( isset( $it['title'] ) ? $it['title'] : '' ); ?></h3>
					<span class="da-tile__cta"><?php echo esc_html( ! empty( $it['cta'] ) ? $it['cta'] : __( 'Find out more', 'derby-auctions' ) ); ?> →</span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
} );

/* ------------------------------------------------------------------ */
/* Stamp duty calculator                                               */
/* ------------------------------------------------------------------ */

/**
 * Residential SDLT / LBTT / LTT bands: [upper limit, rate]. Upper limit null = no limit.
 * Replace via the 'da_stamp_duty_rates' filter (e.g. from a rates plugin or options page).
 */
function da_stamp_duty_rates() {
	return apply_filters( 'da_stamp_duty_rates', array(
		'england'  => array( 'std' => array( array( 125000, 0 ), array( 250000, 0.02 ), array( 925000, 0.05 ), array( 1500000, 0.10 ), array( null, 0.12 ) ), 'ftb' => array( array( 300000, 0 ), array( 500000, 0.05 ) ), 'ftbCap' => 500000, 'extra' => 0.05 ),
		'scotland' => array( 'std' => array( array( 145000, 0 ), array( 250000, 0.02 ), array( 325000, 0.05 ), array( 750000, 0.10 ), array( null, 0.12 ) ), 'ftb' => array( array( 175000, 0 ), array( 250000, 0.02 ), array( 325000, 0.05 ), array( 750000, 0.10 ), array( null, 0.12 ) ), 'ftbCap' => null, 'ads' => 0.08 ),
		'wales'    => array( 'std' => array( array( 225000, 0 ), array( 400000, 0.06 ), array( 750000, 0.075 ), array( 1500000, 0.10 ), array( null, 0.12 ) ), 'higher' => array( array( 180000, 0.05 ), array( 250000, 0.085 ), array( 400000, 0.10 ), array( 750000, 0.125 ), array( 1500000, 0.15 ), array( null, 0.17 ) ) ),
	) );
}

add_shortcode( 'da_stamp_duty', function ( $atts ) {
	$a   = da_atts( 'da_stamp_duty', $atts );
	$uid = wp_unique_id( 'da-sd-' );
	$img = $a['image'] ? da_img( $a['image'], 'large' ) : '';
	ob_start();
	?>
	<?php $panel = 'panel' === $a['variant']; $plain = 'plain' === $a['variant']; ?>
	<section class="<?php echo $panel ? 'da-panel da-sd da-sd--panel' : ( $plain ? 'da-el da-sd da-sd--plain' : 'da-el da-sd da-wrap' ); ?>" aria-labelledby="<?php echo esc_attr( $uid ); ?>-title">
		<div class="da-sd__box" data-rates="<?php echo esc_attr( wp_json_encode( da_stamp_duty_rates() ) ); ?>">
			<div class="da-sd__main">
				<h2 class="<?php echo $panel ? 'da-panel__h' : 'da-h2'; ?>" id="<?php echo esc_attr( $uid ); ?>-title"><?php echo da_headline( $a['title_1'], $a['title_2'], false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
				<?php if ( $a['intro'] ) : ?><p class="da-sd__intro"><?php echo esc_html( $a['intro'] ); ?></p><?php endif; ?>
				<div class="da-sd__inputs">
					<div>
						<label class="da-label da-label--ink" for="<?php echo esc_attr( $uid ); ?>-region"><?php esc_html_e( 'Location of property', 'derby-auctions' ); ?></label>
						<div class="da-field da-field--select">
							<select id="<?php echo esc_attr( $uid ); ?>-region" class="da-sd__region">
								<option value="england"><?php esc_html_e( 'England & Northern Ireland', 'derby-auctions' ); ?></option>
								<option value="scotland"><?php esc_html_e( 'Scotland', 'derby-auctions' ); ?></option>
								<option value="wales"><?php esc_html_e( 'Wales', 'derby-auctions' ); ?></option>
							</select>
						</div>
					</div>
					<div>
						<label class="da-label da-label--ink" for="<?php echo esc_attr( $uid ); ?>-price"><?php esc_html_e( 'Property value', 'derby-auctions' ); ?></label>
						<div class="da-field da-field--money"><span aria-hidden="true">£</span><input id="<?php echo esc_attr( $uid ); ?>-price" class="da-sd__price" type="text" inputmode="numeric" autocomplete="off" value="<?php echo esc_attr( number_format( (float) $a['price'] ) ); ?>"></div>
					</div>
				</div>
				<dl class="da-sd__results" aria-live="polite">
					<div><dt class="da-label"><?php esc_html_e( 'First-time buyer', 'derby-auctions' ); ?></dt><dd class="da-sd__value" data-k="ftb">£0</dd><dd class="da-sd__note" data-k="ftbNote" hidden></dd></div>
					<div><dt class="da-label"><?php esc_html_e( 'Moving home', 'derby-auctions' ); ?></dt><dd class="da-sd__value" data-k="move">£0</dd></div>
					<div><dt class="da-label"><?php esc_html_e( 'Additional home', 'derby-auctions' ); ?></dt><dd class="da-sd__value" data-k="add">£0</dd></div>
				</dl>
				<div class="da-sd__foot">
					<?php if ( $a['note'] ) : ?><p><?php echo esc_html( $a['note'] ); ?></p><?php endif; ?>
					<?php if ( $a['link_text'] ) : $l = da_link( $a['link'] ); ?><a class="da-textlink" href="<?php echo esc_url( $l['url'] ? $l['url'] : '#' ); ?>"><?php echo esc_html( $a['link_text'] ); ?> <span aria-hidden="true">→</span></a><?php endif; ?>
				</div>
			</div>
			<?php if ( $img && ! $panel && ! $plain ) : ?><div class="da-sd__img" role="img" aria-label="<?php echo esc_attr( $a['image_alt'] ); ?>" style="background-image:url('<?php echo esc_url( $img ); ?>')"></div><?php endif; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
} );

/* ------------------------------------------------------------------ */
/* Image + text split (Sell)                                           */
/* ------------------------------------------------------------------ */
add_shortcode( 'da_split', function ( $atts ) {
	$a   = da_atts( 'da_split', $atts );
	$img = $a['image'] ? da_img( $a['image'], 'large' ) : '';
	ob_start();
	?>
	<section class="da-el da-split<?php echo 'right' === $a['image_side'] ? ' da-split--right' : ''; ?>">
		<div class="da-split__img" style="<?php echo $img ? esc_attr( "background-image:url('" . esc_url( $img ) . "')" ) : ''; ?>"></div>
		<div class="da-split__body">
			<?php if ( $a['eyebrow'] ) : ?><p class="da-eyebrow da-eyebrow--grey"><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
			<h2 class="da-h2"><?php echo da_headline( $a['title_1'], $a['title_2'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
			<?php if ( $a['text'] ) : ?><p class="da-split__text"><?php echo esc_html( $a['text'] ); ?></p><?php endif; ?>
			<div class="da-actions">
				<?php
				echo da_button( $a['btn1_text'], $a['btn1_link'], 'dark', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo da_button( $a['btn2_text'], $a['btn2_link'], 'outline', false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
} );

/* ------------------------------------------------------------------ */
/* Email alerts                                                        */
/* ------------------------------------------------------------------ */
add_shortcode( 'da_alerts', function ( $atts ) {
	$a      = da_atts( 'da_alerts', $atts );
	$uid    = wp_unique_id( 'da-alerts-' );
	$action = da_link( $a['action'] )['url'];
	ob_start();
	?>
	<section class="da-el da-alerts da-wrap">
		<div>
			<h2 class="da-h2"><?php echo esc_html( $a['title'] ); ?></h2>
			<?php if ( $a['text'] ) : ?><p class="da-alerts__text"><?php echo esc_html( $a['text'] ); ?></p><?php endif; ?>
		</div>
		<form class="da-alerts__form" method="post" action="<?php echo esc_url( $action ? $action : '#' ); ?>"<?php echo $action ? '' : ' data-demo="1"'; ?>>
			<label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( $a['placeholder'] ); ?></label>
			<input id="<?php echo esc_attr( $uid ); ?>" type="email" name="EMAIL" required placeholder="<?php echo esc_attr( $a['placeholder'] ); ?>">
			<button type="submit"><?php echo esc_html( $a['button'] ); ?> →</button>
		</form>
	</section>
	<?php
	return ob_get_clean();
} );

/* ------------------------------------------------------------------ */
/* Page heading                                                        */
/* ------------------------------------------------------------------ */
add_shortcode( 'da_page_head', function ( $atts ) {
	$a   = da_atts( 'da_page_head', $atts );
	$cls = 'da-el da-phead da-phead--' . sanitize_html_class( $a['background'] ) . ' da-phead--' . sanitize_html_class( $a['align'] ) . ' da-phead--' . sanitize_html_class( $a['size'] );
	ob_start();
	?>
	<section class="<?php echo esc_attr( $cls ); ?>">
		<div class="da-wrap da-phead__inner">
			<?php if ( $a['eyebrow'] ) : ?><p class="da-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
			<h1 class="da-h2"><?php echo da_headline( $a['title_1'], $a['title_2'], false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
			<?php if ( $a['intro'] ) : ?><p class="da-phead__intro"><?php echo esc_html( $a['intro'] ); ?></p><?php endif; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
} );

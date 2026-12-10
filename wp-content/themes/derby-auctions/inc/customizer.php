<?php
/**
 * Site-wide settings in Appearance > Customize > Derby Auctions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defaults for every setting, so templates work before anything is saved.
 */
function da_defaults() {
	return array(
		'da_email'             => 'info@derbyauctions.co.uk',
		'da_copyright'         => '©' . gmdate( 'Y' ) . ' Derby Auctions. All rights reserved',
		'da_signin_buyers'     => '#',
		'da_signin_sellers'    => '#',
		'da_signin_partners'   => '#',
		'da_register_url'      => '#',
		'da_auction_mode'      => 'auto',
		'da_auction_start'     => '2027-01-27 09:00',
		'da_auction_end'       => '2027-01-27 18:00',
		'da_auction_label'     => 'January sale · Bidding open now',
		'da_auction_link'      => '#',
		'da_lot_deposit'       => '10% (min. £5,000)',
		'da_lot_completion'    => '28 days after auction',
		'da_lot_fee'           => '£1,500 inc. VAT',
		'da_legal_intro'       => 'The legal pack is prepared by the seller’s solicitor and includes the title, searches and special conditions of sale. Sign in to view and download it.',
		'da_terms'             => "Timescale | Contracts exchange on the fall of the hammer. Completion takes place 28 days after the auction unless the special conditions in the legal pack say otherwise.\nBidding terms | You must register and complete ID and proof-of-funds checks before the auction. Bids can be placed online, by phone or by proxy. The highest bid at or above the reserve when the lot closes is legally binding.\nDeposit | The successful bidder pays a 10% deposit (minimum £5,000) on the day, which goes towards the purchase price.\nBuyer fees | A buyer’s administration fee of £1,500 including VAT is payable on exchange. Further costs, such as searches or seller’s legal fees, may be set out in the special conditions.\nGuide and reserve prices | The guide price indicates where the reserve is expected to be set; the reserve may be up to 10% above a single-figure guide. Both can change up to the day of the auction.",
	);
}

function da_opt( $key ) {
	$d = da_defaults();
	return get_theme_mod( $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

add_action( 'customize_register', function ( WP_Customize_Manager $c ) {
	$d = da_defaults();

	$c->add_panel( 'da_panel', array( 'title' => __( 'Derby Auctions', 'derby-auctions' ), 'priority' => 30 ) );

	$sections = array(
		'da_contact'  => __( 'Contact & footer', 'derby-auctions' ),
		'da_signin'   => __( 'Sign in / Register links', 'derby-auctions' ),
		'da_auction'  => __( 'Live auction banner', 'derby-auctions' ),
		'da_lotdefs'  => __( 'Lot page defaults', 'derby-auctions' ),
	);
	foreach ( $sections as $id => $title ) {
		$c->add_section( $id, array( 'title' => $title, 'panel' => 'da_panel' ) );
	}

	$fields = array(
		array( 'da_email', 'da_contact', __( 'Enquiries email', 'derby-auctions' ), 'email', 'sanitize_email' ),
		array( 'da_copyright', 'da_contact', __( 'Copyright line', 'derby-auctions' ), 'text', 'sanitize_text_field' ),
		array( 'da_signin_buyers', 'da_signin', __( 'Buyers: Auction Passport URL', 'derby-auctions' ), 'url', 'esc_url_raw' ),
		array( 'da_signin_sellers', 'da_signin', __( 'Sellers: portal URL', 'derby-auctions' ), 'url', 'esc_url_raw' ),
		array( 'da_signin_partners', 'da_signin', __( 'Partner agents: portal URL', 'derby-auctions' ), 'url', 'esc_url_raw' ),
		array( 'da_register_url', 'da_signin', __( 'Register with Auction Passport URL', 'derby-auctions' ), 'url', 'esc_url_raw' ),
		array( 'da_auction_start', 'da_auction', __( 'Banner shows from (YYYY-MM-DD HH:MM, site time)', 'derby-auctions' ), 'text', 'sanitize_text_field' ),
		array( 'da_auction_end', 'da_auction', __( 'Banner hides at (YYYY-MM-DD HH:MM, site time)', 'derby-auctions' ), 'text', 'sanitize_text_field' ),
		array( 'da_auction_label', 'da_auction', __( 'Sale line', 'derby-auctions' ), 'text', 'sanitize_text_field' ),
		array( 'da_auction_link', 'da_auction', __( '"Watch now" link', 'derby-auctions' ), 'url', 'esc_url_raw' ),
		array( 'da_lot_deposit', 'da_lotdefs', __( 'Deposit on the day', 'derby-auctions' ), 'text', 'sanitize_text_field' ),
		array( 'da_lot_completion', 'da_lotdefs', __( 'Completion', 'derby-auctions' ), 'text', 'sanitize_text_field' ),
		array( 'da_lot_fee', 'da_lotdefs', __( 'Buyer’s fee', 'derby-auctions' ), 'text', 'sanitize_text_field' ),
		array( 'da_legal_intro', 'da_lotdefs', __( 'Legal pack text', 'derby-auctions' ), 'textarea', 'sanitize_textarea_field' ),
		array( 'da_terms', 'da_lotdefs', __( 'Terms of sale (one per line: Title | text)', 'derby-auctions' ), 'textarea', 'sanitize_textarea_field' ),
	);
	foreach ( $fields as $f ) {
		list( $id, $section, $label, $type, $sanitize ) = $f;
		$c->add_setting( $id, array( 'default' => $d[ $id ], 'sanitize_callback' => $sanitize ) );
		$c->add_control( $id, array( 'label' => $label, 'section' => $section, 'type' => $type ) );
	}

	$c->add_setting( 'da_auction_mode', array(
		'default'           => $d['da_auction_mode'],
		'sanitize_callback' => function ( $v ) {
			return in_array( $v, array( 'auto', 'on', 'off' ), true ) ? $v : 'auto';
		},
	) );
	$c->add_control( 'da_auction_mode', array(
		'label'       => __( 'Show the banner', 'derby-auctions' ),
		'description' => __( 'Automatic shows it between the two times below. Preview any time by adding ?auction=live to a page address.', 'derby-auctions' ),
		'section'     => 'da_auction',
		'type'        => 'select',
		'choices'     => array(
			'auto' => __( 'Automatic (by date and time)', 'derby-auctions' ),
			'on'   => __( 'Always on', 'derby-auctions' ),
			'off'  => __( 'Off', 'derby-auctions' ),
		),
	) );
} );

/**
 * Is the live-auction banner showing right now?
 */
function da_auction_live() {
	if ( isset( $_GET['auction'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$q = sanitize_key( wp_unslash( $_GET['auction'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'live' === $q ) {
			return true;
		}
		if ( 'off' === $q ) {
			return false;
		}
	}
	$mode = da_opt( 'da_auction_mode' );
	if ( 'on' === $mode ) {
		return true;
	}
	if ( 'off' === $mode ) {
		return false;
	}
	$tz    = wp_timezone();
	$start = date_create_immutable( (string) da_opt( 'da_auction_start' ), $tz );
	$end   = date_create_immutable( (string) da_opt( 'da_auction_end' ), $tz );
	if ( ! $start || ! $end ) {
		return false;
	}
	$now = new DateTimeImmutable( 'now', $tz );
	return $now >= $start && $now < $end;
}

/**
 * Sign-in portals shown in the header dropdown and mobile menu.
 */
function da_portals() {
	return apply_filters( 'da_portals', array(
		array( 'who' => 'Buyers', 'name' => 'Auction Passport', 'desc' => 'View legal packs, register to bid and bid live on auction day.', 'url' => da_opt( 'da_signin_buyers' ) ),
		array( 'who' => 'Sellers', 'name' => 'Seller portal', 'desc' => 'Follow your sale from instruction through to completion.', 'url' => da_opt( 'da_signin_sellers' ) ),
		array( 'who' => 'Partner agents', 'name' => 'Partner portal', 'desc' => 'Refer clients and keep track of your instructed lots.', 'url' => da_opt( 'da_signin_partners' ) ),
	) );
}

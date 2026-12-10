<?php
/**
 * Lots: custom post type, ACF field group and a normalised data helper.
 *
 * The EIG import (to be built once EIG supply their API docs) should create/update
 * 'lot' posts and write the meta keys listed in da_lot_fields(). The templates only
 * read through da_lot(), so the import and the templates stay independent.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'lot', array(
		'labels'        => array(
			'name'          => __( 'Lots', 'derby-auctions' ),
			'singular_name' => __( 'Lot', 'derby-auctions' ),
			'add_new_item'  => __( 'Add new lot', 'derby-auctions' ),
			'edit_item'     => __( 'Edit lot', 'derby-auctions' ),
			'all_items'     => __( 'All lots', 'derby-auctions' ),
		),
		'public'        => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-building',
		'menu_position' => 21,
		'has_archive'   => false,
		'rewrite'       => array( 'slug' => 'property', 'with_front' => false ),
		'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields' ),
	) );
} );

/**
 * Field definitions: meta key => [label, ACF type, extra ACF args].
 * Keys match what the EIG import should write.
 */
function da_lot_fields() {
	$tab = function ( $label ) {
		return array( $label, 'tab', array() );
	};
	return array(
		'tab_main'      => $tab( 'Lot' ),
		'eig_id'        => array( 'EIG lot ID', 'text', array( 'instructions' => 'Set by the EIG import. Used to match updates.' ) ),
		'lot_number'    => array( 'Lot number', 'text', array( 'placeholder' => 'Lot 2' ) ),
		'status'        => array( 'Status', 'select', array( 'choices' => array( 'upcoming' => 'Upcoming', 'live' => 'Live auction', 'sold' => 'Sold', 'unsold' => 'Unsold', 'withdrawn' => 'Withdrawn' ), 'default_value' => 'upcoming' ) ),
		'sale_type'     => array( 'Sale type', 'select', array( 'choices' => array( 'live' => 'Live stream', 'online' => 'Online timed' ), 'default_value' => 'live' ) ),
		'guide_price'   => array( 'Guide price (£)', 'number', array( 'instructions' => 'Numbers only, e.g. 425000. For sold lots, the sold price.' ) ),
		'guide_suffix'  => array( 'Guide price suffix', 'text', array( 'default_value' => '+', 'instructions' => 'Shown after the price, e.g. +' ) ),
		'auction_date'  => array( 'Auction date and time', 'date_time_picker', array( 'display_format' => 'd/m/Y H:i', 'return_format' => 'Y-m-d H:i:s' ) ),
		'tab_property'  => $tab( 'Property' ),
		'category'      => array( 'Category', 'select', array( 'choices' => array( 'residential' => 'Residential', 'land' => 'Land', 'commercial' => 'Commercial', 'garage' => 'Garage' ), 'default_value' => 'residential' ) ),
		'property_group'=> array( 'Property type filter', 'select', array( 'choices' => array( 'houses' => 'Houses', 'bungalows' => 'Bungalows', 'apartments' => 'Apartments', 'land' => 'Land', 'garages' => 'Garages', 'commercial' => 'Commercial' ), 'default_value' => 'houses', 'instructions' => 'Which "Property type" filter on the Buy page this lot falls under.' ) ),
		'property_type' => array( 'Property type (shown)', 'text', array( 'placeholder' => 'Detached' ) ),
		'beds'          => array( 'Bedrooms', 'number', array() ),
		'baths'         => array( 'Bathrooms', 'number', array() ),
		'tenure'        => array( 'Tenure', 'select', array( 'choices' => array( '' => '—', 'Freehold' => 'Freehold', 'Leasehold' => 'Leasehold', 'Share of freehold' => 'Share of freehold' ), 'allow_null' => 1 ) ),
		'sqft'          => array( 'Floor area (sq ft)', 'number', array() ),
		'area_text'     => array( 'Size (text)', 'text', array( 'instructions' => 'Use instead of floor area for land or garages, e.g. "1.2 acres" or "8 garages".' ) ),
		'headline'      => array( 'Description heading', 'text', array( 'placeholder' => 'A Georgian townhouse with a', 'instructions' => 'Shown above the description. The italic part goes in the next field.' ) ),
		'headline_em'   => array( 'Description heading (italic part)', 'text', array( 'placeholder' => 'walled garden' ) ),
		'key_features'  => array( 'Key features', 'textarea', array( 'instructions' => 'One per line. Shown as bullets after the description.', 'rows' => 6 ) ),
		'tab_location'  => $tab( 'Location' ),
		'address'       => array( 'Address', 'text', array( 'placeholder' => 'St John Street, Wirksworth, Derbyshire' ) ),
		'town'          => array( 'Town', 'text', array() ),
		'postcode'      => array( 'Postcode', 'text', array() ),
		'lat'           => array( 'Latitude', 'number', array( 'step' => 'any' ) ),
		'lng'           => array( 'Longitude', 'number', array( 'step' => 'any' ) ),
		'nearby'        => array( 'What\'s nearby', 'textarea', array( 'instructions' => 'One per line: Type | Place | Distance, e.g. Rail | Ecclesbourne Valley Railway | 0.4 mi', 'rows' => 6 ) ),
		'tab_media'     => $tab( 'Photos & plans' ),
		'gallery'       => array( 'Photos', 'gallery', array( 'return_format' => 'id' ) ),
		'floorplans'    => array( 'Floorplans', 'gallery', array( 'return_format' => 'id', 'instructions' => 'Each image\'s title (e.g. "Ground floor") is used as its tab label.' ) ),
		'tab_terms'     => $tab( 'Before you bid' ),
		'sale_method'   => array( 'Sale method', 'text', array( 'placeholder' => 'Live-stream, unconditional' ) ),
		'deposit'       => array( 'Deposit on the day', 'text', array( 'instructions' => 'Leave empty to use the default in Appearance > Customize > Derby Auctions > Lot defaults.' ) ),
		'completion'    => array( 'Completion', 'text', array( 'instructions' => 'Leave empty to use the default.' ) ),
		'buyers_fee'    => array( 'Buyer\'s fee', 'text', array( 'instructions' => 'Leave empty to use the default.' ) ),
		'occupancy'     => array( 'Occupancy', 'text', array( 'placeholder' => 'Vacant possession' ) ),
		'epc'           => array( 'EPC rating', 'text', array() ),
		'council_tax'   => array( 'Council tax band', 'text', array() ),
		'tab_links'     => $tab( 'Links' ),
		'legal_pack'    => array( 'Legal pack link (EIG)', 'url', array() ),
		'register_url'  => array( 'Register to bid link (EIG)', 'url', array( 'instructions' => 'Leave empty to use the site-wide Auction Passport link.' ) ),
		'offer_url'     => array( 'Make an offer link', 'url', array() ),
		'viewing_url'   => array( 'Request a viewing link', 'url', array() ),
		'enquiry_url'   => array( 'Send an enquiry link', 'url', array( 'instructions' => 'Leave empty to email the enquiries address.' ) ),
	);
}

/**
 * Register the ACF field group in code (works with free ACF; the Photos field uses
 * ACF Pro's gallery when available, otherwise a comma-separated list of image IDs).
 */
add_action( 'acf/init', function () {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	$has_gallery = function_exists( 'acf_get_field_type' ) && acf_get_field_type( 'gallery' );
	$fields      = array();
	foreach ( da_lot_fields() as $key => $def ) {
		list( $label, $type, $extra ) = $def;
		if ( 'gallery' === $type && ! $has_gallery ) {
			$type  = 'text';
			$extra = array( 'instructions' => 'Image IDs from the Media Library, comma-separated (install ACF Pro for a drag-and-drop gallery).' . ( 'gallery' === $key ? ' The featured image is used if this is empty.' : '' ) );
		}
		$fields[] = array_merge( array(
			'key'   => 'field_da_' . $key,
			'name'  => $key,
			'label' => $label,
			'type'  => $type,
		), $extra );
	}
	acf_add_local_field_group( array(
		'key'      => 'group_da_lot',
		'title'    => 'Lot details',
		'fields'   => $fields,
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'lot' ) ) ),
		'position' => 'acf_after_title',
	) );
} );

add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && 'lot' === $screen->post_type && ! function_exists( 'acf_add_local_field_group' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Install and activate Advanced Custom Fields to edit lot details (guide price, beds, photos...).', 'derby-auctions' ) . '</p></div>';
	}
} );

/**
 * Raw field read: ACF when present, post meta otherwise.
 */
function da_lot_field( $key, $post_id ) {
	if ( function_exists( 'get_field' ) ) {
		$v = get_field( $key, $post_id );
		if ( null !== $v && false !== $v && '' !== $v ) {
			return $v;
		}
	}
	return get_post_meta( $post_id, $key, true );
}

/**
 * Attachment IDs from a gallery field (ACF Pro array, or comma-separated IDs).
 */
function da_lot_ids( $key, $post_id ) {
	$g   = da_lot_field( $key, $post_id );
	$ids = array();
	if ( is_array( $g ) ) {
		foreach ( $g as $item ) {
			$ids[] = is_array( $item ) && isset( $item['ID'] ) ? (int) $item['ID'] : (int) $item;
		}
	} elseif ( is_string( $g ) && '' !== trim( $g ) ) {
		$ids = array_map( 'intval', array_filter( array_map( 'trim', explode( ',', $g ) ) ) );
	}
	return array_values( array_filter( $ids ) );
}

/**
 * Photo attachment IDs for a lot: gallery field, then featured image.
 */
function da_lot_photos( $post_id ) {
	$ids = da_lot_ids( 'gallery', $post_id );
	if ( ! $ids && has_post_thumbnail( $post_id ) ) {
		$ids = array( (int) get_post_thumbnail_id( $post_id ) );
	}
	return $ids;
}

/**
 * Status label and badge style.
 */
function da_status_info( $status ) {
	$map = array(
		'live'      => array( 'label' => __( 'Live auction', 'derby-auctions' ), 'class' => 'live' ),
		'upcoming'  => array( 'label' => __( 'Upcoming', 'derby-auctions' ), 'class' => 'upcoming' ),
		'sold'      => array( 'label' => __( 'Sold', 'derby-auctions' ), 'class' => 'sold' ),
		'unsold'    => array( 'label' => __( 'Unsold', 'derby-auctions' ), 'class' => 'unsold' ),
		'withdrawn' => array( 'label' => __( 'Withdrawn', 'derby-auctions' ), 'class' => 'unsold' ),
	);
	return isset( $map[ $status ] ) ? $map[ $status ] : $map['upcoming'];
}

/**
 * Short price for map pins: £425k, £1.2m.
 */
function da_short_price( $n ) {
	$n = (float) $n;
	if ( $n >= 1000000 ) {
		return '£' . rtrim( rtrim( number_format( $n / 1000000, 2 ), '0' ), '.' ) . 'm';
	}
	return '£' . round( $n / 1000 ) . 'k';
}

/**
 * Everything a template needs about one lot, already formatted.
 */
function da_lot( $post_id ) {
	$f      = function ( $k ) use ( $post_id ) {
		return da_lot_field( $k, $post_id );
	};
	$price  = (float) $f( 'guide_price' );
	$suffix = (string) $f( 'guide_suffix' );
	$status = (string) $f( 'status' );
	$status = $status ? $status : 'upcoming';
	$past   = in_array( $status, array( 'sold', 'unsold', 'withdrawn' ), true );
	$date   = (string) $f( 'auction_date' );
	$ts     = $date ? date_create_immutable( $date, wp_timezone() ) : false;
	$cat    = (string) $f( 'category' );
	$icon   = in_array( $cat, array( 'land', 'commercial', 'garage' ), true ) ? $cat : 'house';
	$sale   = (string) $f( 'sale_type' );
	$sale   = $sale ? $sale : 'live';

	$specs = array();
	if ( $f( 'property_type' ) ) {
		$specs[] = array( 'icon' => $icon, 'text' => $f( 'property_type' ) );
	}
	if ( $f( 'beds' ) ) {
		$specs[] = array( 'icon' => 'bed', 'text' => $f( 'beds' ) . ' bed' );
	}
	if ( $f( 'baths' ) ) {
		$specs[] = array( 'icon' => 'bath', 'text' => $f( 'baths' ) . ' bath' );
	}
	if ( $f( 'tenure' ) ) {
		$specs[] = array( 'icon' => 'tenure', 'text' => $f( 'tenure' ) );
	}
	if ( $f( 'sqft' ) ) {
		$specs[] = array( 'icon' => 'sqft', 'text' => number_format_i18n( (float) $f( 'sqft' ) ) . ' sq ft' );
	} elseif ( $f( 'area_text' ) ) {
		$specs[] = array( 'icon' => 'sqft', 'text' => $f( 'area_text' ) );
	}

	$when = '';
	if ( $ts ) {
		$d = $ts->format( 'j M Y' );
		if ( 'sold' === $status ) {
			$when = 'Sold · ' . $d;
		} elseif ( $past ) {
			$when = 'Offered · ' . $d;
		} else {
			$when = 'Auction · ' . $d . ' · ' . $ts->format( 'H:i' );
		}
	}

	$address = (string) $f( 'address' );
	$pc      = (string) $f( 'postcode' );
	$excerpt = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ), 32 );

	return array(
		'id'          => (int) $post_id,
		'title'       => get_the_title( $post_id ),
		'url'         => get_permalink( $post_id ),
		'lot'         => (string) $f( 'lot_number' ),
		'status'      => $status,
		'status_info' => da_status_info( $status ),
		'past'        => $past,
		'sale'        => $sale,
		'sale_label'  => ( 'online' === $sale ? 'Online timed sale' : 'Live-stream sale' ) . ( $ts ? ' · ' . $ts->format( 'F Y' ) : '' ),
		'price'       => $price,
		'guide'       => $price ? '£' . number_format( $price ) . ( 'sold' === $status ? '' : $suffix ) : __( 'Guide on request', 'derby-auctions' ),
		'price_label' => 'sold' === $status ? __( 'Sold price', 'derby-auctions' ) : __( 'Guide price', 'derby-auctions' ),
		'short'       => $price ? da_short_price( $price ) : '—',
		'auction_ts'  => $ts ? $ts->getTimestamp() : 0,
		'auction_iso' => $ts ? $ts->format( DATE_ATOM ) : '',
		'auction'     => $ts ? sprintf( 'Auction · %s · %s', $ts->format( 'M j Y' ), $ts->format( 'H:i' ) ) : '',
		'when'        => $when,
		'date_long'   => $ts ? $ts->format( 'D j M Y' ) : '',
		'time'        => $ts ? $ts->format( 'H:i' ) : '',
		'listed'      => get_post_time( 'U', true, $post_id ),
		'specs'       => $specs,
		'group'       => (string) $f( 'property_group' ),
		'tenure'      => strtolower( (string) $f( 'tenure' ) ),
		'beds'        => (int) $f( 'beds' ),
		'town'        => (string) $f( 'town' ),
		'address'     => trim( $address . ( $pc ? ', ' . $pc : '' ), ', ' ),
		'postcode'    => $pc,
		'lat'         => '' !== (string) $f( 'lat' ) ? (float) $f( 'lat' ) : null,
		'lng'         => '' !== (string) $f( 'lng' ) ? (float) $f( 'lng' ) : null,
		'excerpt'     => $excerpt,
		'photos'      => da_lot_photos( $post_id ),
	);
}

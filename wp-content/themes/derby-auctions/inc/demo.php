<?php
/**
 * One-click starter content: Appearance > Derby Auctions setup.
 *
 * Imports the design's photos into the Media Library, creates three sample lots,
 * the menus, and a Home page built from the Derby Auctions WPBakery elements,
 * then sets it as the front page. Safe to run more than once: it reuses what
 * it already created instead of duplicating it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_theme_page(
		__( 'Derby Auctions setup', 'derby-auctions' ),
		__( 'Derby Auctions setup', 'derby-auctions' ),
		'manage_options',
		'da-setup',
		'da_setup_screen'
	);
} );

function da_setup_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$done = null;
	if ( isset( $_POST['da_run_demo'] ) && check_admin_referer( 'da_run_demo' ) ) {
		$done = da_run_demo();
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Derby Auctions setup', 'derby-auctions' ); ?></h1>
		<?php if ( $done ) : ?>
			<div class="notice notice-success"><p>
				<?php esc_html_e( 'Done. The Home page is built and set as the front page.', 'derby-auctions' ); ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View site', 'derby-auctions' ); ?></a> ·
				<a href="<?php echo esc_url( get_edit_post_link( $done ) ); ?>"><?php esc_html_e( 'Edit Home in WPBakery', 'derby-auctions' ); ?></a>
			</p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Creates starter content from the approved design so you can see and edit it straight away:', 'derby-auctions' ); ?></p>
		<ul style="list-style:disc;padding-left:20px">
			<li><?php esc_html_e( 'Imports the design photos into the Media Library', 'derby-auctions' ); ?></li>
			<li><?php esc_html_e( 'Three sample lots (replace with the EIG feed later)', 'derby-auctions' ); ?></li>
			<li><?php esc_html_e( 'Main menu with the About Us mega menu, and the footer menus', 'derby-auctions' ); ?></li>
			<li><?php esc_html_e( 'A Home page built from the Derby Auctions WPBakery elements, set as the front page', 'derby-auctions' ); ?></li>
		</ul>
		<p><?php esc_html_e( 'Running it again reuses what it made before, so nothing is duplicated. An existing page called Home is overwritten.', 'derby-auctions' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'da_run_demo' ); ?>
			<?php submit_button( __( 'Create starter content', 'derby-auctions' ), 'primary', 'da_run_demo' ); ?>
		</form>
	</div>
	<?php
}

/**
 * Import one bundled image (once). Returns the attachment ID.
 */
function da_demo_image( $file, $alt = '', $title = '' ) {
	$map = get_option( 'da_demo_images', array() );
	if ( ! empty( $map[ $file ] ) && get_post( $map[ $file ] ) ) {
		return (int) $map[ $file ];
	}
	$src = DA_DIR . '/demo/' . $file;
	if ( ! file_exists( $src ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = wp_tempnam( $file );
	copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0 );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return 0;
	}
	if ( $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	if ( $title ) {
		wp_update_post( array( 'ID' => $id, 'post_title' => $title ) );
	}
	$map[ $file ] = $id;
	update_option( 'da_demo_images', $map, false );
	return (int) $id;
}

/**
 * Create or update a post by slug.
 */
function da_demo_post( $type, $slug, $title, $content = '', $extra = array() ) {
	$existing = get_page_by_path( $slug, OBJECT, $type );
	$data     = array_merge( array(
		'post_type'    => $type,
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => $content,
		'post_status'  => 'publish',
	), $extra );
	if ( $existing ) {
		$data['ID'] = $existing->ID;
		$id         = (int) wp_update_post( wp_slash( $data ) );
		// A page previously built with another builder (e.g. the Elementor test home page)
		// keeps rendering that builder's saved layout instead of this content. Clear it.
		foreach ( array( '_elementor_edit_mode', '_elementor_data', '_elementor_page_settings', '_elementor_css', '_elementor_template_type', '_elementor_version', '_wp_page_template' ) as $key ) {
			delete_post_meta( $id, $key );
		}
		return $id;
	}
	return (int) wp_insert_post( wp_slash( $data ) );
}

/**
 * Create a menu (or empty an existing one) and assign it to a location.
 */
function da_demo_menu( $name, $location, $items ) {
	$menu = wp_get_nav_menu_object( $name );
	$id   = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( $name );
	foreach ( (array) wp_get_nav_menu_items( $id ) as $old ) {
		wp_delete_post( $old->ID, true );
	}
	foreach ( $items as $it ) {
		$parent = wp_update_nav_menu_item( $id, 0, array(
			'menu-item-title'       => $it[0],
			'menu-item-url'         => $it[1],
			'menu-item-status'      => 'publish',
			'menu-item-description' => isset( $it[3] ) ? $it[3] : '',
			'menu-item-attr-title'  => isset( $it[4] ) ? $it[4] : '',
			'menu-item-target'      => isset( $it[5] ) ? $it[5] : '',
		) );
		if ( ! empty( $it[2] ) ) {
			foreach ( $it[2] as $child ) {
				wp_update_nav_menu_item( $id, 0, array(
					'menu-item-title'       => $child[0],
					'menu-item-url'         => $child[1],
					'menu-item-status'      => 'publish',
					'menu-item-parent-id'   => $parent,
					'menu-item-description' => isset( $child[2] ) ? $child[2] : '',
					'menu-item-attr-title'  => isset( $child[3] ) ? $child[3] : '',
				) );
			}
		}
	}
	$locations              = get_theme_mod( 'nav_menu_locations', array() );
	$locations[ $location ] = $id;
	set_theme_mod( 'nav_menu_locations', $locations );
	return $id;
}

/**
 * WPBakery link value.
 */
function da_vc_link( $url ) {
	return 'url:' . rawurlencode( $url ) . '|title:|target:|rel:';
}

function da_run_demo() {
	// Photos.
	$img = array();
	$alts = array(
		'hero-auction-room.jpg'             => 'Bidders in the room at a Derby Auctions sale',
		'hero-team.jpg'                     => 'The Derby Auctions team',
		'hero-derby-cathedral.jpg'          => 'Aerial view of Derby city centre and the cathedral',
		'david-walker-hw67huisctu.jpg'      => 'Russell House, Wirksworth',
		'modunite-ltd-hjwqyomgvny.jpg'      => 'New build detached house',
		'james-feaver-8i_ycoli340.jpg'      => 'A family home on a residential street',
		'phil-hearing-vl0qaolmhne.jpg'      => 'Terraced houses',
		'kirsten-drew-v-wkjz4dbac.jpg'      => 'Front door of a period home',
		'ben-elliott-wah1llsrric.jpg'       => 'Interior of a home',
		'andri-aeschlimann-z911t1lwyg4.jpg' => 'Modern living space',
		'james-feaver-o4ywu_ynj5a.jpg'      => 'House exterior',
		'david-walker-hldbbwwxon8.jpg'      => 'Street of homes',
		'derby-aerial.jpg'                  => 'Aerial view of Derby',
	);
	foreach ( $alts as $file => $alt ) {
		$img[ $file ] = da_demo_image( $file, $alt );
	}

	// Pages the menus and buttons point at (simple placeholders for now).
	$pages = array();
	foreach ( array(
		'buy'                 => 'Buy',
		'sell'                => 'Sell',
		'auction-introducers' => 'Auction Introducers',
		'about-us'            => 'About Us',
	) as $slug => $title ) {
		$existing       = get_page_by_path( $slug );
		$pages[ $slug ] = $existing ? (int) $existing->ID : da_demo_post( 'page', $slug, $title, '<p>' . esc_html( $title ) . ' page — content to follow.</p>' );
	}
	$url = function ( $slug ) use ( $pages ) {
		return isset( $pages[ $slug ] ) ? get_permalink( $pages[ $slug ] ) : home_url( '/' );
	};

	// Sample lots (the same twelve as the approved Buy page design).
	$plan_ids = array_filter( array(
		da_demo_image( 'russell-house-ground-floor.png', 'Ground floor plan, Russell House', 'Ground floor' ),
		da_demo_image( 'russell-house-first-floor.png', 'First floor plan, Russell House', 'First floor' ),
	) );
	$pool = array( 'david-walker-hw67huisctu.jpg', 'modunite-ltd-hjwqyomgvny.jpg', 'james-feaver-8i_ycoli340.jpg', 'phil-hearing-vl0qaolmhne.jpg', 'kirsten-drew-v-wkjz4dbac.jpg', 'ben-elliott-wah1llsrric.jpg' );
	// slug, title, lot, status, sale, guide, category, group, type, beds, baths, tenure, sqft, area_text, address, town, postcode, lat, lng, auction, days since listed, summary
	$lots = array(
		array( 'russell-house-wirksworth', 'Russell House, Wirksworth', 'Lot 2', 'live', 'live', 425000, 'residential', 'houses', 'Detached', 4, 2, 'Freehold', 2150, '', 'St John Street, Wirksworth, Derbyshire', 'Wirksworth', 'DE4 4DS', 53.0826, -1.5741, '2027-01-27 10:00:00', 16, 'A handsome Georgian townhouse in the heart of Wirksworth, with a walled garden and far-reaching views over the Ecclesbourne Valley.' ),
		array( 'plot-3-duffield-road', 'Plot 3, Duffield Road', 'Lot 18', 'live', 'live', 575000, 'residential', 'houses', 'Detached', 5, 3, 'Freehold', 2600, '', 'Duffield Road, Darley Abbey, Derby', 'Derby', 'DE22 1AW', 52.9446, -1.4866, '2027-01-27 11:40:00', 8, 'A newly built five-bedroom family home with a double garage, finished to a high specification and offered with a 10-year warranty.' ),
		array( 'meadow-close-mickleover', 'Meadow Close, Mickleover', 'Lot 23', 'live', 'live', 235000, 'residential', 'houses', 'Detached', 3, 1, 'Freehold', 1050, '', 'Meadow Close, Mickleover, Derby', 'Mickleover', 'DE3 0QN', 52.9019, -1.5530, '2027-01-27 12:25:00', 21, 'A detached family home on a quiet cul-de-sac, ready for light modernisation, with a generous rear garden and driveway parking.' ),
		array( 'normanton-road-derby', 'Normanton Road, Derby', 'Lot 5', 'upcoming', 'online', 165000, 'commercial', 'commercial', 'Retail & flat', 0, 1, 'Freehold', 1800, '', 'Normanton Road, Derby', 'Derby', 'DE23 6UQ', 52.9105, -1.4830, '2027-02-24 10:40:00', 4, 'A ground-floor retail unit with a self-contained flat above, currently let and producing £14,400 per annum.' ),
		array( 'land-at-moor-lane', 'Land at Moor Lane, Kirk Langley', 'Lot 7', 'upcoming', 'online', 95000, 'land', 'land', 'Paddock land', 0, 0, 'Freehold', 0, '1.2 acres', 'Moor Lane, Kirk Langley', 'Kirk Langley', 'DE6 4LQ', 52.9532, -1.5850, '2027-02-24 11:05:00', 6, 'A level paddock with road frontage and a mains water supply, offering amenity or long-term potential, subject to planning.' ),
		array( 'station-road-long-eaton', 'Station Road, Long Eaton', 'Lot 9', 'live', 'live', 110000, 'residential', 'houses', 'Terraced', 2, 1, 'Freehold', 760, '', 'Station Road, Long Eaton', 'Long Eaton', 'NG10 2DD', 52.8990, -1.2710, '2027-01-27 10:55:00', 29, 'A vacant two-bedroom Victorian terrace close to the town centre, ideal for first-time buyers or investors.' ),
		array( 'flat-4-friar-gate', 'Flat 4, Friar Gate, Derby', 'Lot 11', 'upcoming', 'online', 125000, 'residential', 'apartments', 'Apartment', 2, 1, 'Leasehold', 690, '', 'Friar Gate, Derby', 'Derby', 'DE1 1DA', 52.9240, -1.4850, '2027-02-24 12:10:00', 2, 'A second-floor apartment in a converted Georgian building on one of Derby’s most sought-after streets.' ),
		array( 'the-old-chapel-belper', 'The Old Chapel, Belper', 'Lot 14', 'upcoming', 'live', 295000, 'commercial', 'commercial', 'Former chapel', 0, 1, 'Freehold', 3400, '', 'Field Lane, Belper', 'Belper', 'DE56 1DD', 53.0240, -1.4820, '2027-02-24 13:00:00', 10, 'A Grade II listed former chapel with consent for conversion to four apartments, in the UNESCO World Heritage town of Belper.' ),
		array( 'church-street-ashbourne', 'Church Street, Ashbourne', 'Lot 16', 'live', 'live', 260000, 'residential', 'houses', 'Semi-detached', 3, 1, 'Freehold', 1100, '', 'Church Street, Ashbourne', 'Ashbourne', 'DE6 1AE', 53.0168, -1.7310, '2027-01-27 11:15:00', 19, 'A characterful three-bedroom semi a short walk from the market place, with off-road parking and a south-facing garden.' ),
		array( 'garages-at-oak-road', 'Garages at Oak Road, Chaddesden', 'Lot 20', 'live', 'online', 60000, 'garage', 'garages', 'Garage block', 0, 0, 'Freehold', 0, '8 garages', 'Oak Road, Chaddesden, Derby', 'Chaddesden', 'DE21 4FQ', 52.9330, -1.4300, '2027-01-27 12:45:00', 13, 'A block of eight lock-up garages, six currently let, offering a simple income investment with scope to improve.' ),
		array( 'willowcroft-road-spondon', 'Willowcroft Road, Spondon', 'Lot 25', 'sold', 'live', 180000, 'residential', 'bungalows', 'Bungalow', 2, 1, 'Freehold', 850, '', 'Willowcroft Road, Spondon, Derby', 'Spondon', 'DE21 7AB', 52.9218, -1.4040, '2026-11-11 10:30:00', 64, 'A detached two-bedroom bungalow with a large plot, sold under the hammer at our November sale.' ),
		array( 'horninglow-street-burton', 'Horninglow Street, Burton upon Trent', 'Lot 27', 'unsold', 'online', 140000, 'residential', 'houses', 'Terraced', 3, 1, 'Freehold', 980, '', 'Horninglow Street, Burton upon Trent', 'Burton upon Trent', 'DE14 1NG', 52.8105, -1.6375, '2026-11-11 11:50:00', 59, 'A three-bedroom end terrace requiring full refurbishment. Available post-auction — contact the team to make an offer.' ),
	);
	$russell = array(
		'content'      => "<p>Russell House is a handsome Grade II listed Georgian townhouse set back from St John Street in the heart of Wirksworth. Arranged over three floors, it combines generous period proportions with original sash windows, fireplaces and a sweeping staircase.</p>\n<p>The ground floor offers a sitting room, dining room and a breakfast kitchen opening onto the garden. Upstairs are four double bedrooms, the principal with an en suite, and a family bathroom. A cellar provides useful storage.</p>\n<p>To the rear, a walled south-facing garden enjoys far-reaching views across the Ecclesbourne Valley. The market place, independent shops and the Ecclesbourne Valley Railway are a short walk away, with Matlock and Derby within easy reach.</p>",
		'headline'     => 'A Georgian townhouse with a',
		'headline_em'  => 'walled garden',
		'key_features' => "Grade II listed Georgian townhouse\nFour double bedrooms, principal with en suite\nTwo reception rooms and breakfast kitchen\nWalled south-facing garden with valley views\nCellar and period features throughout\nVacant possession on completion",
		'nearby'       => "Town centre | Wirksworth Market Place | 0.2 mi\nRail | Ecclesbourne Valley Railway | 0.4 mi\nSchool | Anthony Gell School | 0.6 mi\nTown | Matlock | 4.8 mi\nCity | Derby city centre | 13 mi\nMotorway | M1, junction 28 | 15 mi",
		'occupancy'    => 'Vacant possession',
		'epc'          => 'D',
		'council_tax'  => 'F',
	);
	// ACF Pro's gallery field stores an array of IDs; without it the field is a comma-separated list.
	$as_list = function_exists( 'acf_get_field_type' ) && acf_get_field_type( 'gallery' );
	foreach ( $lots as $order => $l ) {
		$is_russell = 'russell-house-wirksworth' === $l[0];
		$content    = $is_russell ? $russell['content'] : '<p>' . $l[21] . '</p>';
		$id         = da_demo_post( 'lot', $l[0], $l[1], $content, array(
			'menu_order'   => $order,
			'post_excerpt' => $l[21],
			'post_date'    => gmdate( 'Y-m-d H:i:s', time() - $l[20] * DAY_IN_SECONDS ),
		) );
		$gallery = array();
		foreach ( $pool as $k => $unused ) {
			$gallery[] = $img[ $pool[ ( $order + $k ) % count( $pool ) ] ];
		}
		$meta = array(
			'lot_number'     => $l[2],
			'status'         => $l[3],
			'sale_type'      => $l[4],
			'guide_price'    => $l[5],
			'guide_suffix'   => '+',
			'category'       => $l[6],
			'property_group' => $l[7],
			'property_type'  => $l[8],
			'beds'           => $l[9] ? $l[9] : '',
			'baths'          => $l[10] ? $l[10] : '',
			'tenure'         => $l[11],
			'sqft'           => $l[12] ? $l[12] : '',
			'area_text'      => $l[13],
			'address'        => $l[14],
			'town'           => $l[15],
			'postcode'       => $l[16],
			'lat'            => $l[17],
			'lng'            => $l[18],
			'auction_date'   => $l[19],
			'gallery'        => $as_list ? array_values( array_filter( $gallery ) ) : implode( ',', array_filter( $gallery ) ),
			'floorplans'     => $is_russell ? ( $as_list ? array_values( $plan_ids ) : implode( ',', $plan_ids ) ) : '',
		);
		if ( $is_russell ) {
			$meta = array_merge( $meta, array_diff_key( $russell, array( 'content' => 1 ) ) );
		}
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		if ( $gallery && $gallery[0] ) {
			set_post_thumbnail( $id, $gallery[0] );
		}
	}

	// The Buy page is a normal WPBakery page holding the Lots search and map element.
	wp_update_post( array( 'ID' => $pages['buy'], 'post_content' => '[vc_row da_width="full"][vc_column][da_lot_search][/vc_column][/vc_row]' ) );
	update_post_meta( $pages['buy'], '_wpb_vc_js_status', 'true' );
	delete_post_meta( $pages['buy'], '_wp_page_template' );

	// Menus.
	da_demo_menu( 'Main navigation', 'primary', array(
		array( 'Buy', $url( 'buy' ) ),
		array( 'Sell', $url( 'sell' ) ),
		array( 'Auction Introducers', $url( 'auction-introducers' ) ),
		array( 'About Us', $url( 'about-us' ), array(
			array( 'About us', $url( 'about-us' ), 'A modern auction house rooted in Derbyshire. Transparent guide prices, monthly sales and a local team who handle every lot from instruction to completion.', 'More about us' ),
			array( 'Our offices', '#', 'Visit us in Derby city centre or speak to our county team about a free appraisal.', 'Find an office' ),
			array( 'Insights', '#', 'Market updates, sale results and practical guides to buying and selling at auction.', 'Read the latest' ),
			array( 'Our people', '#', 'Meet the auctioneers, valuers and sales team behind every Derby Auctions sale.', 'Meet the team' ),
			array( 'Auction partners', '#', 'Estate agents, solicitors and lenders we work alongside to bring lots to auction.', 'Become a partner' ),
		) ),
	) );
	da_demo_menu( 'Auctions', 'footer_1', array( array( 'Upcoming lots', $url( 'buy' ) ), array( 'Auction calendar', '#' ), array( 'Sold results', '#' ), array( 'Legal packs', '#' ) ) );
	da_demo_menu( 'Services', 'footer_2', array( array( 'Buyers', '#' ), array( 'Sellers', $url( 'sell' ) ), array( 'Mortgages', '#' ), array( 'Conveyancing', '#' ) ) );
	da_demo_menu( 'Company', 'footer_3', array( array( 'About us', $url( 'about-us' ) ), array( 'Meet the team', '#' ), array( 'News', '#' ), array( 'Contact', '#' ) ) );
	da_demo_menu( 'Legislation', 'footer_4', array(
		array( 'Auctions (Bidding Agreements) Act 1927', 'https://www.legislation.gov.uk/ukpga/Geo5/17-18/12', array(), '', '', '_blank' ),
		array( 'Auctions (Bidding Agreements) Act 1969', 'https://www.legislation.gov.uk/ukpga/1969/56/contents', array(), '', '', '_blank' ),
	) );
	da_demo_menu( 'Footer legal', 'footer_legal', array( array( 'Privacy', '#' ), array( 'Terms', '#' ), array( 'Cookies', '#' ) ) );

	// Home page, built from WPBakery's own rows, columns and text blocks (with the brand
	// options in each row/column's "Derby Auctions" tab), plus data elements where the
	// content comes from lots or forms.
	$hero_ids = implode( ',', array_filter( array( $img['hero-auction-room.jpg'], $img['hero-team.jpg'], $img['hero-derby-cathedral.jpg'], $img['david-walker-hw67huisctu.jpg'] ) ) );
	$buy      = da_vc_link( $url( 'buy' ) );
	$sell     = da_vc_link( $url( 'sell' ) );
	$about    = da_vc_link( $url( 'about-us' ) );
	$hash     = da_vc_link( '#' );
	$tile     = function ( $title, $file, $link, $pos = 'center' ) use ( $img ) {
		return sprintf( '[vc_column_inner width="1/3"][da_tile title="%s" image="%d" link="%s" position="%s"][/vc_column_inner]', $title, $img[ $file ], $link, $pos );
	};
	$step     = function ( $n, $title, $text ) {
		return sprintf( '[vc_column_inner width="1/4" da_rule="yes"][vc_column_text]<p class="da-t-number">%s</p><h3 class="da-t-label">%s</h3><p>%s</p>[/vc_column_text][/vc_column_inner]', $n, $title, $text );
	};

	$content  = '';
	// Hero.
	$content .= sprintf( '[vc_row da_height="hero" da_scheme="light" da_slides="%s" da_slide_pos="center 40%%|center top|center 40%%|center"][vc_column]', $hero_ids );
	$content .= '[vc_column_text]<p class="da-eyebrow da-eyebrow--grey">Property auctions across the Midlands</p><h1 class="da-t-hero">Local auctions,<br /><em>better results.</em></h1><p class="da-t-intro">A modern auction house rooted in the county. Transparent guide prices, monthly online sales and completion in 28 days.</p>[/vc_column_text]';
	$content .= sprintf( '[da_btn text="Browse auction lots" style="sand" link="%s"][da_btn text="Sell at auction" style="outline-light" link="%s"][da_next label="Next auction" date="27 January 2027 at 10am" link="%s"]', $buy, $sell, $hash );
	$content .= '[/vc_column][/vc_row]';
	// Search box over the bottom of the hero.
	$content .= sprintf( '[vc_row da_overlap="yes" da_bg="cream"][vc_column][da_search overlap="no" buy_action="%1$s" buy_more_link="%1$s" sell_action="%2$s" sell_more_link="%2$s"][/vc_column][/vc_row]', $buy, $sell );
	// Current lots.
	$content .= '[vc_row da_bg="cream" da_pt="m" da_pb="m"][vc_column][vc_row_inner equal_height="yes"][vc_column_inner width="2/3"][vc_column_text]<p class="da-eyebrow da-eyebrow--grey">January sale · 28.01.27</p><h2>Current lots</h2>[/vc_column_text][/vc_column_inner]';
	$content .= sprintf( '[vc_column_inner width="1/3" da_valign="bottom" el_class="da-right"][da_btn text="View all lots" style="outline" arrow="no" link="%s"][/vc_column_inner][/vc_row_inner][da_lots show_head="no" count="3"][/vc_column][/vc_row]', $buy );
	// How it works.
	$content .= '[vc_row da_bg="ink-gradient" da_scheme="light" da_pattern="yes" da_pt="l" da_pb="l"][vc_column][vc_row_inner equal_height="yes"][vc_column_inner width="1/2"][vc_column_text]<p class="da-eyebrow da-eyebrow--sand">How it works</p><h2>Buying at auction,<br /><em>made simple.</em></h2>[/vc_column_text][/vc_column_inner][vc_column_inner width="1/2" da_valign="middle"][vc_column_text]<p>Every lot comes with a full legal pack and clear guide price. Register once, bid from anywhere and exchange the moment the hammer falls.</p>[/vc_column_text][/vc_column_inner][/vc_row_inner]';
	$content .= '[vc_row_inner]' . $step( '01', 'Find your lot', 'Browse the catalogue, book a viewing and download the legal pack.' ) . $step( '02', 'Register to bid', 'Verify your ID and funds online in minutes, ahead of auction day.' ) . $step( '03', 'Bid live', 'Bid online, by phone or by proxy. Contracts exchange on the fall of the hammer.' ) . $step( '04', 'Complete', 'Completion typically follows within 28 days. The keys are yours.' ) . '[/vc_row_inner]';
	$content .= sprintf( '[da_btn text="Register to bid" style="sand" arrow="no" link="%s"][da_btn text="Buyer’s guide" style="outline-light" arrow="no" link="%s"][/vc_column][/vc_row]', $hash, $hash );
	// Services.
	$content .= '[vc_row da_pt="l" da_pb="m"][vc_column][vc_column_text]<p class="da-eyebrow" style="text-align: center;">How can we help?</p><h2 style="text-align: center;">Everything under one roof</h2>[/vc_column_text]';
	$content .= '[vc_row_inner gap="13" el_class="da-tiles"]' . $tile( 'Buyers', 'andri-aeschlimann-z911t1lwyg4.jpg', $hash ) . $tile( 'Sellers', 'phil-hearing-vl0qaolmhne.jpg', $sell ) . $tile( 'Mortgages', 'james-feaver-o4ywu_ynj5a.jpg', $hash ) . '[/vc_row_inner]';
	$content .= '[vc_row_inner gap="13" el_class="da-tiles"]' . $tile( 'Auctions', 'david-walker-hldbbwwxon8.jpg', $buy ) . $tile( 'Conveyancing', 'kirsten-drew-v-wkjz4dbac.jpg', $hash ) . $tile( 'About us', 'ben-elliott-wah1llsrric.jpg', $about, 'center 65%' ) . '[/vc_row_inner][/vc_column][/vc_row]';
	// Stamp duty calculator.
	$content .= sprintf( '[vc_row da_pb="l"][vc_column][vc_row_inner da_bg="cream" equal_height="yes" gap="0"][vc_column_inner width="1/2" da_pad="m" da_valign="middle"][da_stamp_duty variant="plain" link="%s"][/vc_column_inner][vc_column_inner width="1/2" da_bg_image="%d" da_minh="s"][/vc_column_inner][/vc_row_inner][/vc_column][/vc_row]', $hash, $img['james-feaver-8i_ycoli340.jpg'] );
	// Selling with us.
	$content .= sprintf( '[vc_row da_width="full" da_bg="stone" equal_height="yes"][vc_column width="1/2" da_bg_image="%d" da_minh="l"][/vc_column][vc_column width="1/2" da_pad="l" da_valign="middle"][vc_column_text]<p class="da-eyebrow da-eyebrow--grey">Selling with us</p><h2>Thinking of selling<br /><em>at auction?</em></h2><p style="max-width: 420px;">Speed, certainty and a fair price set by the market. Our local team will advise on a guide and reserve, and handle everything through to completion.</p>[/vc_column_text][da_btn text="Book a free appraisal" style="dark" arrow="no" link="%s"][da_btn text="Seller’s guide" style="outline" arrow="no" link="%s"][/vc_column][/vc_row]', $img['derby-aerial.jpg'], $sell, $hash );
	// Email alerts.
	$content .= '[vc_row da_pt="m" da_pb="m" equal_height="yes"][vc_column width="1/2"][vc_column_text]<h2>Never miss a lot</h2><p class="da-t-small">Catalogue alerts, new instructions and results straight to your inbox</p>[/vc_column_text][/vc_column][vc_column width="1/2" da_valign="middle"][da_email_form][/vc_column][/vc_row]';

	$home = da_demo_post( 'page', 'home', 'Home', $content );
	if ( did_action( 'elementor/loaded' ) && class_exists( '\\Elementor\\Plugin' ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
	update_post_meta( $home, '_wpb_vc_js_status', 'true' );

	// ---------- Inner pages, built the same way as Home ----------
	$banner = function ( $image, $pos, $eyebrow, $h1, $intro, $buttons ) use ( $img ) {
		return sprintf( '[vc_row da_height="banner" da_scheme="light" da_slides="%d" da_slide_pos="%s" da_overlay="0.45"][vc_column width="3/4"][vc_column_text]<p class="da-eyebrow da-eyebrow--grey">%s</p><h1 class="da-t-hero">%s</h1><p class="da-t-intro">%s</p>[/vc_column_text]%s[/vc_column][/vc_row]', $img[ $image ], $pos, $eyebrow, $h1, $intro, $buttons );
	};
	$two_col = function ( $bg, $eyebrow, $h2, $body ) {
		return sprintf( '[vc_row%s da_pt="l" da_pb="m"][vc_column width="5/12"][vc_column_text]<p class="da-eyebrow da-eyebrow--grey">%s</p><h2>%s</h2>[/vc_column_text][/vc_column][vc_column width="1/12"][/vc_column][vc_column width="1/2"][vc_column_text]%s[/vc_column_text][/vc_column][/vc_row]', $bg ? ' da_bg="' . $bg . '"' : '', $eyebrow, $h2, $body );
	};
	$steps_row = function ( $eyebrow, $h2, $intro, $steps, $buttons ) use ( $step ) {
		$out  = sprintf( '[vc_row da_bg="ink-gradient" da_scheme="light" da_pattern="yes" da_pt="l" da_pb="l"][vc_column][vc_row_inner equal_height="yes"][vc_column_inner width="1/2"][vc_column_text]<p class="da-eyebrow da-eyebrow--sand">%s</p><h2>%s</h2>[/vc_column_text][/vc_column_inner][vc_column_inner width="1/2" da_valign="middle"][vc_column_text]<p>%s</p>[/vc_column_text][/vc_column_inner][/vc_row_inner][vc_row_inner]', $eyebrow, $h2, $intro );
		foreach ( $steps as $s ) {
			$out .= $step( $s[0], $s[1], $s[2] );
		}
		return $out . '[/vc_row_inner]' . $buttons . '[/vc_column][/vc_row]';
	};
	$split = function ( $image, $eyebrow, $h2, $text, $buttons, $bg = 'stone', $flip = false ) use ( $img ) {
		$pic  = sprintf( '[vc_column width="1/2" da_bg_image="%d" da_minh="l"][/vc_column]', $img[ $image ] );
		$copy = sprintf( '[vc_column width="1/2" da_pad="l" da_valign="middle"][vc_column_text]<p class="da-eyebrow da-eyebrow--grey">%s</p><h2>%s</h2><p style="max-width: 440px;">%s</p>[/vc_column_text]%s[/vc_column]', $eyebrow, $h2, $text, $buttons );
		return sprintf( '[vc_row da_width="full" da_bg="%s" equal_height="yes"]%s[/vc_row]', $bg, $flip ? $copy . $pic : $pic . $copy );
	};
	$cards = function ( $items ) {
		$out = '[vc_row_inner equal_height="yes" gap="20"]';
		foreach ( $items as $c ) {
			$out .= sprintf( '[vc_column_inner width="1/%d" da_bg="cream" da_pad="m"][vc_column_text]<p class="da-t-number">%s</p><h3 class="da-t-card">%s</h3><p>%s</p>[/vc_column_text][/vc_column_inner]', count( $items ), $c[0], $c[1], $c[2] );
		}
		return $out . '[/vc_row_inner]';
	};
	$alerts = '[vc_row da_pt="m" da_pb="m" equal_height="yes"][vc_column width="1/2"][vc_column_text]<h2>Never miss a lot</h2><p class="da-t-small">Catalogue alerts, new instructions and results straight to your inbox</p>[/vc_column_text][/vc_column][vc_column width="1/2" da_valign="middle"][da_email_form][/vc_column][/vc_row]';
	$next   = sprintf( '[vc_row da_bg="cream" da_pt="m" da_pb="m" equal_height="yes"][vc_column width="2/3"][vc_column_text]<p class="da-eyebrow da-eyebrow--grey">Next auction</p><h2>27 January 2027 <em>at 10am</em></h2>[/vc_column_text][/vc_column][vc_column width="1/3" da_valign="bottom" el_class="da-right"][da_btn text="View the catalogue" style="dark" link="%s"][/vc_column][/vc_row]', $buy );

	// Sell.
	$c  = $banner( 'derby-aerial.jpg', 'center', 'Selling at auction', 'Sell with certainty,<br /><em>sell with speed.</em>', 'A local team, a fair price set by the market and contracts exchanged the moment the hammer falls.', sprintf( '[da_btn text="Book a free appraisal" style="sand" arrow="no" link="%s"][da_btn text="Seller’s guide" style="outline-light" arrow="no" link="%s"]', $hash, $hash ) );
	$c .= $two_col( '', 'Why auction?', 'Speed, certainty<br /><em>and transparency.</em>', '<p class="da-t-intro">Auction suits almost any property, from family homes and flats to land, commercial units and properties needing work.</p><ul class="da-ticks"><li>Contracts exchange on the fall of the hammer</li><li>Completion typically within 28 days</li><li>Competitive bidding sets a fair market price</li><li>A fixed timetable from instruction to sale</li></ul>' );
	$c .= $steps_row( 'How it works', 'Selling at auction,<br /><em>step by step.</em>', 'We handle everything from the first appraisal to completion, keeping you informed at every stage.', array(
		array( '01', 'Free appraisal', 'We visit, advise on a guide price and talk you through the process.' ),
		array( '02', 'Instruct us', 'Agree a reserve and we prepare the legal pack with your solicitor.' ),
		array( '03', 'Marketing', 'Your lot goes into the catalogue, online and in front of our buyers.' ),
		array( '04', 'Auction day', 'Buyers bid, the hammer falls and contracts exchange there and then.' ),
	), sprintf( '[da_btn text="Book a free appraisal" style="sand" arrow="no" link="%s"]', $hash ) );
	$c .= sprintf( '[vc_row da_pt="l" da_pb="l"][vc_column][vc_column_text]<p class="da-eyebrow" style="text-align: center;">What we sell</p><h2 style="text-align: center;">Every kind of <em>property</em></h2>[/vc_column_text][vc_row_inner gap="13" el_class="da-tiles"]%s%s%s[/vc_row_inner][/vc_column][/vc_row]',
		$tile( 'Residential', 'james-feaver-8i_ycoli340.jpg', $hash ), $tile( 'Commercial', 'david-walker-hldbbwwxon8.jpg', $hash ), $tile( 'Land', 'derby-aerial.jpg', $hash ) );
	$c .= $split( 'hero-team.jpg', 'Talk to the team', 'Not sure auction<br /><em>is right for you?</em>', 'Our auctioneers will give you honest advice on whether your property suits auction, with no obligation.', sprintf( '[da_btn text="Get in touch" style="dark" arrow="no" link="%s"]', $hash ) );
	$c .= $next;
	$sell_id = da_demo_post( 'page', 'sell', 'Sell', $c );

	// Auction Introducers.
	$c  = $banner( 'hero-team.jpg', 'center top', 'Auction Introducers', 'Partner with<br /><em>Derby Auctions.</em>', 'For estate agents, solicitors and property professionals who want to offer their clients a fast, certain route to sale.', sprintf( '[da_btn text="Become a partner" style="sand" arrow="no" link="%s"]', $hash ) );
	$c .= $two_col( '', 'The partnership', 'Add auction to<br /><em>your services.</em>', '<p class="da-t-intro">Some properties suit auction better than the open market. Introduce them to us and we handle the sale, while you keep the client relationship.</p><p>We work alongside agents across the Midlands, with clear introducer terms, regular updates and your branding on the lots you bring us.</p>' );
	$c .= '[vc_row da_pb="l"][vc_column]' . $cards( array(
		array( '01', 'Refer a client', 'Send us the property details and we arrange a free appraisal with your client.' ),
		array( '02', 'We run the sale', 'Legal pack, marketing, viewings and auction day are all handled by our team.' ),
		array( '03', 'You are rewarded', 'Receive an introducer fee when the lot sells, with your client kept informed throughout.' ),
	) ) . '[/vc_column][/vc_row]';
	$c .= $split( 'hero-auction-room.jpg', 'Partner portal', 'Track every lot<br /><em>you introduce.</em>', 'Log in to see appraisal dates, marketing activity, bids and results for your referrals in one place.', sprintf( '[da_btn text="Partner sign in" style="dark" arrow="no" link="%s"][da_btn text="Become a partner" style="outline" arrow="no" link="%s"]', $hash, $hash ), 'stone', true );
	$c .= $alerts;
	da_demo_post( 'page', 'auction-introducers', 'Auction Introducers', $c );

	// About Us.
	$c  = $banner( 'hero-derby-cathedral.jpg', 'center 40%', 'About us', 'A modern auction house,<br /><em>rooted in Derbyshire.</em>', 'Transparent guide prices, monthly sales and a local team who handle every lot from instruction to completion.', '' );
	$c .= sprintf( '[vc_row da_pt="l" da_pb="l" equal_height="yes"][vc_column width="1/2" da_valign="middle"][vc_column_text]<p class="da-eyebrow da-eyebrow--grey">Our story</p><h2>Local knowledge,<br /><em>modern auctions.</em></h2><p>Derby Auctions was set up to bring a clearer, more modern way of buying and selling property at auction to the county. We combine live-stream and online timed sales with the local knowledge of a team who live and work here.</p><p>Every lot is handled in-house, from the first appraisal to the legal pack, marketing and completion.</p>[/vc_column_text][da_btn text="Meet the team" style="outline" arrow="no" link="%s"][/vc_column][vc_column width="1/2" da_bg_image="%d" da_minh="l"][/vc_column][/vc_row]', $hash, $img['hero-auction-room.jpg'] );
	$c .= '[vc_row da_bg="cream" da_pt="l" da_pb="l"][vc_column][vc_column_text]<p class="da-eyebrow da-eyebrow--grey">What we stand for</p><h2>How we <em>work</em></h2>[/vc_column_text][vc_row_inner]'
		. $step( '01', 'Transparency', 'Clear guide prices, full legal packs and no surprises on auction day.' )
		. $step( '02', 'Local expertise', 'Auctioneers and valuers who know Derbyshire street by street.' )
		. $step( '03', 'Pace', 'Monthly sales and completion typically within 28 days.' )
		. $step( '04', 'Service', 'One team handling every lot, from instruction to completion.' )
		. '[/vc_row_inner][/vc_column][/vc_row]';
	$c .= $split( 'hero-team.jpg', 'Our people', 'The team behind<br /><em>every sale.</em>', 'Auctioneers, valuers and a sales team who will guide you through buying or selling at auction.', sprintf( '[da_btn text="Meet the team" style="dark" arrow="no" link="%s"][da_btn text="Contact us" style="outline" arrow="no" link="%s"]', $hash, $hash ), 'stone', true );
	$c .= $next . $alerts;
	da_demo_post( 'page', 'about-us', 'About Us', $c );

	foreach ( array( 'sell', 'auction-introducers', 'about-us' ) as $slug ) {
		$p = get_page_by_path( $slug );
		if ( $p ) {
			update_post_meta( $p->ID, '_wpb_vc_js_status', 'true' );
		}
	}

	// Property page layout: one WPBakery page every lot is drawn from.
	$layout = da_demo_post( 'page', 'property-layout', 'Property page layout', da_lot_default_layout(), array( 'post_status' => 'private' ) );
	update_post_meta( $layout, '_wpb_vc_js_status', 'true' );

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	flush_rewrite_rules();

	return $home;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'da demo', function () {
		$id = da_run_demo();
		WP_CLI::success( 'Starter content created. Home page ID ' . $id );
	} );
}

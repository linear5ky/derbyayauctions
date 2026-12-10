<?php
/**
 * Registers the section shortcodes as WPBakery elements.
 * In the page editor: Add Element > "Derby Auctions" tab.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'vc_before_init', function () {
	if ( ! function_exists( 'vc_map' ) ) {
		return;
	}

	// Small builders so each element definition stays readable.
	$text = function ( $name, $heading, $tag, $group = '', $desc = '' ) {
		$d = da_element_defaults( $tag );
		return array( 'type' => 'textfield', 'param_name' => $name, 'heading' => $heading, 'value' => isset( $d[ $name ] ) ? $d[ $name ] : '', 'group' => $group, 'description' => $desc, 'admin_label' => in_array( $name, array( 'title', 'title_1' ), true ) );
	};
	$area = function ( $name, $heading, $tag, $group = '', $desc = '' ) {
		$d = da_element_defaults( $tag );
		return array( 'type' => 'textarea', 'param_name' => $name, 'heading' => $heading, 'value' => isset( $d[ $name ] ) ? $d[ $name ] : '', 'group' => $group, 'description' => $desc );
	};
	$link = function ( $name, $heading, $group = '' ) {
		return array( 'type' => 'vc_link', 'param_name' => $name, 'heading' => $heading, 'group' => $group, 'description' => __( 'The button text above is used; the link title is ignored.', 'derby-auctions' ) );
	};
	$image = function ( $name, $heading, $group = '' ) {
		return array( 'type' => 'attach_image', 'param_name' => $name, 'heading' => $heading, 'group' => $group );
	};
	$cat  = __( 'Derby Auctions', 'derby-auctions' );
	$btns = __( 'Buttons', 'derby-auctions' );

	vc_map( array(
		'name'        => __( 'Hero slider', 'derby-auctions' ),
		'base'        => 'da_hero',
		'category'    => $cat,
		'description' => __( 'Full-height image slider with headline, buttons and next auction date', 'derby-auctions' ),
		'params'      => array(
			array( 'type' => 'attach_images', 'param_name' => 'images', 'heading' => __( 'Slider images', 'derby-auctions' ), 'description' => __( 'Drag to reorder. 2000px wide or more works best. The text stays the same on every image.', 'derby-auctions' ) ),
			$area( 'positions', __( 'Image focus (one line per image)', 'derby-auctions' ), 'da_hero', '', __( 'CSS position for each image in order, e.g. "center top" to show more of the top. Leave as is if unsure.', 'derby-auctions' ) ),
			$text( 'eyebrow', __( 'Small heading', 'derby-auctions' ), 'da_hero' ),
			$text( 'title_1', __( 'Headline line 1', 'derby-auctions' ), 'da_hero' ),
			$text( 'title_2', __( 'Headline line 2 (italic, sand)', 'derby-auctions' ), 'da_hero' ),
			$area( 'intro', __( 'Intro', 'derby-auctions' ), 'da_hero' ),
			$text( 'btn1_text', __( 'Button 1 text', 'derby-auctions' ), 'da_hero', $btns ),
			$link( 'btn1_link', __( 'Button 1 link', 'derby-auctions' ), $btns ),
			$text( 'btn2_text', __( 'Button 2 text', 'derby-auctions' ), 'da_hero', $btns ),
			$link( 'btn2_link', __( 'Button 2 link', 'derby-auctions' ), $btns ),
			$text( 'next_label', __( 'Next auction label', 'derby-auctions' ), 'da_hero', $btns ),
			$text( 'next_date', __( 'Next auction date', 'derby-auctions' ), 'da_hero', $btns, __( 'Leave empty to hide.', 'derby-auctions' ) ),
			$link( 'next_link', __( 'Next auction link (calendar)', 'derby-auctions' ), $btns ),
			$text( 'overlay', __( 'Dark overlay (0–1)', 'derby-auctions' ), 'da_hero', __( 'Look', 'derby-auctions' ) ),
			$text( 'shadow', __( 'Edge shadow (0–1)', 'derby-auctions' ), 'da_hero', __( 'Look', 'derby-auctions' ) ),
			$text( 'interval', __( 'Seconds per image', 'derby-auctions' ), 'da_hero', __( 'Look', 'derby-auctions' ) ),
		),
	) );

	$buy  = __( 'Buy tab', 'derby-auctions' );
	$sell = __( 'Sell tab', 'derby-auctions' );
	vc_map( array(
		'name'        => __( 'Buy / sell search', 'derby-auctions' ),
		'base'        => 'da_search',
		'category'    => $cat,
		'description' => __( 'Tabbed search box that overlaps the hero', 'derby-auctions' ),
		'params'      => array(
			$text( 'buy_tab', __( 'Tab label', 'derby-auctions' ), 'da_search', $buy ),
			$text( 'buy_lead', __( 'Heading', 'derby-auctions' ), 'da_search', $buy ),
			$text( 'buy_em', __( 'Heading (italic part)', 'derby-auctions' ), 'da_search', $buy ),
			$text( 'buy_placeholder', __( 'Field placeholder', 'derby-auctions' ), 'da_search', $buy ),
			$text( 'buy_cta', __( 'Button text', 'derby-auctions' ), 'da_search', $buy ),
			$link( 'buy_action', __( 'Search results page (the Buy page)', 'derby-auctions' ), $buy ),
			$text( 'buy_more_text', __( 'Link text', 'derby-auctions' ), 'da_search', $buy ),
			$link( 'buy_more_link', __( 'Link', 'derby-auctions' ), $buy ),
			$text( 'sell_tab', __( 'Tab label', 'derby-auctions' ), 'da_search', $sell ),
			$text( 'sell_lead', __( 'Heading', 'derby-auctions' ), 'da_search', $sell ),
			$text( 'sell_em', __( 'Heading (italic part)', 'derby-auctions' ), 'da_search', $sell ),
			$text( 'sell_placeholder', __( 'Field placeholder', 'derby-auctions' ), 'da_search', $sell ),
			$text( 'sell_cta', __( 'Button text', 'derby-auctions' ), 'da_search', $sell ),
			$link( 'sell_action', __( 'Valuation page', 'derby-auctions' ), $sell ),
			$text( 'sell_more_text', __( 'Link text', 'derby-auctions' ), 'da_search', $sell ),
			$link( 'sell_more_link', __( 'Link', 'derby-auctions' ), $sell ),
			array( 'type' => 'dropdown', 'param_name' => 'overlap', 'heading' => __( 'Overlap the section above', 'derby-auctions' ), 'value' => array( __( 'Yes', 'derby-auctions' ) => 'yes', __( 'No', 'derby-auctions' ) => 'no' ), 'std' => 'yes' ),
		),
	) );

	vc_map( array(
		'name'        => __( 'Lots grid', 'derby-auctions' ),
		'base'        => 'da_lots',
		'category'    => $cat,
		'description' => __( 'Lot cards pulled from Lots (fed by EIG)', 'derby-auctions' ),
		'params'      => array(
			$text( 'eyebrow', __( 'Small heading', 'derby-auctions' ), 'da_lots' ),
			$text( 'title', __( 'Heading', 'derby-auctions' ), 'da_lots' ),
			$text( 'btn_text', __( 'Button text', 'derby-auctions' ), 'da_lots' ),
			$link( 'btn_link', __( 'Button link', 'derby-auctions' ) ),
			$text( 'count', __( 'Number of lots', 'derby-auctions' ), 'da_lots' ),
			array( 'type' => 'dropdown', 'param_name' => 'orderby', 'heading' => __( 'Order', 'derby-auctions' ), 'value' => array( __( 'Lot order (Order field)', 'derby-auctions' ) => 'menu_order', __( 'Newest first', 'derby-auctions' ) => 'date', __( 'Highest guide price', 'derby-auctions' ) => 'guide_price' ), 'std' => 'menu_order' ),
			$text( 'ids', __( 'Pick specific lots (post IDs, comma-separated)', 'derby-auctions' ), 'da_lots', '', __( 'Optional. Overrides the order above.', 'derby-auctions' ) ),
			array( 'type' => 'dropdown', 'param_name' => 'show_head', 'heading' => __( 'Show heading and button', 'derby-auctions' ), 'value' => array( __( 'Yes', 'derby-auctions' ) => 'yes', __( 'No (cards only — build the heading yourself above)', 'derby-auctions' ) => 'no' ), 'std' => 'yes' ),
		),
	) );

	vc_map( array(
		'name'        => __( 'How it works', 'derby-auctions' ),
		'base'        => 'da_steps',
		'category'    => $cat,
		'description' => __( 'Dark band with numbered steps', 'derby-auctions' ),
		'params'      => array(
			$text( 'eyebrow', __( 'Small heading', 'derby-auctions' ), 'da_steps' ),
			$text( 'title_1', __( 'Headline line 1', 'derby-auctions' ), 'da_steps' ),
			$text( 'title_2', __( 'Headline line 2 (italic)', 'derby-auctions' ), 'da_steps' ),
			$area( 'intro', __( 'Intro', 'derby-auctions' ), 'da_steps' ),
			array(
				'type'       => 'param_group',
				'param_name' => 'steps',
				'heading'    => __( 'Steps (numbered automatically)', 'derby-auctions' ),
				'value'      => da_element_defaults( 'da_steps' )['steps'],
				'params'     => array(
					array( 'type' => 'textfield', 'param_name' => 'title', 'heading' => __( 'Title', 'derby-auctions' ), 'admin_label' => true ),
					array( 'type' => 'textarea', 'param_name' => 'text', 'heading' => __( 'Text', 'derby-auctions' ) ),
				),
			),
			$text( 'btn1_text', __( 'Button 1 text', 'derby-auctions' ), 'da_steps', $btns ),
			$link( 'btn1_link', __( 'Button 1 link', 'derby-auctions' ), $btns ),
			$text( 'btn2_text', __( 'Button 2 text', 'derby-auctions' ), 'da_steps', $btns ),
			$link( 'btn2_link', __( 'Button 2 link', 'derby-auctions' ), $btns ),
			$image( 'pattern', __( 'Background pattern (optional)', 'derby-auctions' ), __( 'Look', 'derby-auctions' ) ),
			$text( 'pattern_opacity', __( 'Pattern strength (0–0.3)', 'derby-auctions' ), 'da_steps', __( 'Look', 'derby-auctions' ) ),
		),
	) );

	vc_map( array(
		'name'        => __( 'Service tiles', 'derby-auctions' ),
		'base'        => 'da_services',
		'category'    => $cat,
		'description' => __( 'Image tiles linking to each service', 'derby-auctions' ),
		'params'      => array(
			$text( 'eyebrow', __( 'Small heading', 'derby-auctions' ), 'da_services' ),
			$text( 'title', __( 'Heading', 'derby-auctions' ), 'da_services' ),
			array(
				'type'       => 'param_group',
				'param_name' => 'items',
				'heading'    => __( 'Tiles', 'derby-auctions' ),
				'value'      => da_element_defaults( 'da_services' )['items'],
				'params'     => array(
					array( 'type' => 'textfield', 'param_name' => 'title', 'heading' => __( 'Title', 'derby-auctions' ), 'admin_label' => true ),
					array( 'type' => 'attach_image', 'param_name' => 'image', 'heading' => __( 'Image', 'derby-auctions' ) ),
					array( 'type' => 'vc_link', 'param_name' => 'link', 'heading' => __( 'Link', 'derby-auctions' ) ),
					array( 'type' => 'textfield', 'param_name' => 'cta', 'heading' => __( 'Link text', 'derby-auctions' ), 'value' => 'Find out more' ),
					array( 'type' => 'textfield', 'param_name' => 'position', 'heading' => __( 'Image focus', 'derby-auctions' ), 'description' => __( 'e.g. center, center 65%', 'derby-auctions' ) ),
				),
			),
		),
	) );

	vc_map( array(
		'name'        => __( 'Stamp duty calculator', 'derby-auctions' ),
		'base'        => 'da_stamp_duty',
		'category'    => $cat,
		'description' => __( 'England, Scotland and Wales residential calculator', 'derby-auctions' ),
		'params'      => array(
			$text( 'title_1', __( 'Heading', 'derby-auctions' ), 'da_stamp_duty' ),
			$text( 'title_2', __( 'Heading (italic part)', 'derby-auctions' ), 'da_stamp_duty' ),
			$area( 'intro', __( 'Intro', 'derby-auctions' ), 'da_stamp_duty' ),
			$text( 'price', __( 'Starting property value (£)', 'derby-auctions' ), 'da_stamp_duty' ),
			$area( 'note', __( 'Small print', 'derby-auctions' ), 'da_stamp_duty' ),
			$text( 'link_text', __( 'Link text', 'derby-auctions' ), 'da_stamp_duty' ),
			$link( 'link', __( 'Link', 'derby-auctions' ) ),
			$image( 'image', __( 'Image', 'derby-auctions' ) ),
			$text( 'image_alt', __( 'Image description', 'derby-auctions' ), 'da_stamp_duty' ),
			array( 'type' => 'dropdown', 'param_name' => 'variant', 'heading' => __( 'Layout', 'derby-auctions' ), 'value' => array( __( 'Boxed with image', 'derby-auctions' ) => '', __( 'Calculator only (place it in your own columns)', 'derby-auctions' ) => 'plain' ) ),
		),
	) );

	vc_map( array(
		'name'        => __( 'Image and text', 'derby-auctions' ),
		'base'        => 'da_split',
		'category'    => $cat,
		'description' => __( 'Half image, half text with two buttons (e.g. Selling with us)', 'derby-auctions' ),
		'params'      => array(
			$image( 'image', __( 'Image', 'derby-auctions' ) ),
			array( 'type' => 'dropdown', 'param_name' => 'image_side', 'heading' => __( 'Image side', 'derby-auctions' ), 'value' => array( __( 'Left', 'derby-auctions' ) => 'left', __( 'Right', 'derby-auctions' ) => 'right' ), 'std' => 'left' ),
			$text( 'eyebrow', __( 'Small heading', 'derby-auctions' ), 'da_split' ),
			$text( 'title_1', __( 'Headline line 1', 'derby-auctions' ), 'da_split' ),
			$text( 'title_2', __( 'Headline line 2 (italic)', 'derby-auctions' ), 'da_split' ),
			$area( 'text', __( 'Text', 'derby-auctions' ), 'da_split' ),
			$text( 'btn1_text', __( 'Button 1 text', 'derby-auctions' ), 'da_split', $btns ),
			$link( 'btn1_link', __( 'Button 1 link', 'derby-auctions' ), $btns ),
			$text( 'btn2_text', __( 'Button 2 text', 'derby-auctions' ), 'da_split', $btns ),
			$link( 'btn2_link', __( 'Button 2 link', 'derby-auctions' ), $btns ),
		),
	) );

	vc_map( array(
		'name'        => __( 'Email alerts', 'derby-auctions' ),
		'base'        => 'da_alerts',
		'category'    => $cat,
		'description' => __( 'Newsletter sign-up line', 'derby-auctions' ),
		'params'      => array(
			$text( 'title', __( 'Heading', 'derby-auctions' ), 'da_alerts' ),
			$text( 'text', __( 'Text', 'derby-auctions' ), 'da_alerts' ),
			$text( 'placeholder', __( 'Field placeholder', 'derby-auctions' ), 'da_alerts' ),
			$text( 'button', __( 'Button text', 'derby-auctions' ), 'da_alerts' ),
			$link( 'action', __( 'Form action URL (Mailchimp etc.)', 'derby-auctions' ) ),
		),
	) );

	$ls  = da_lot_search_defaults();
	$yes = array( __( 'Yes', 'derby-auctions' ) => 'yes', __( 'No', 'derby-auctions' ) => 'no' );
	vc_map( array(
		'name'        => __( 'Lots search and map', 'derby-auctions' ),
		'base'        => 'da_lot_search',
		'category'    => $cat,
		'description' => __( 'The Buy page: filters, sort, lot list and map (lots come from EIG)', 'derby-auctions' ),
		'params'      => array(
			array( 'type' => 'textfield', 'param_name' => 'placeholder', 'heading' => __( 'Search box placeholder', 'derby-auctions' ), 'value' => $ls['placeholder'], 'admin_label' => true ),
			array( 'type' => 'dropdown', 'param_name' => 'default_view', 'heading' => __( 'Opens in', 'derby-auctions' ), 'value' => array( __( 'Map view (list + map)', 'derby-auctions' ) => 'map', __( 'List view', 'derby-auctions' ) => 'list' ), 'std' => $ls['default_view'] ),
			array( 'type' => 'dropdown', 'param_name' => 'default_sort', 'heading' => __( 'Default order', 'derby-auctions' ), 'value' => array( __( 'Lot number order', 'derby-auctions' ) => 'lot', __( 'Ending first', 'derby-auctions' ) => 'ending', __( 'Highest price', 'derby-auctions' ) => 'high', __( 'Lowest price', 'derby-auctions' ) => 'low', __( 'Newest listed', 'derby-auctions' ) => 'recent' ), 'std' => $ls['default_sort'] ),
			array( 'type' => 'dropdown', 'param_name' => 'show_radius', 'heading' => __( 'Show the radius filter', 'derby-auctions' ), 'value' => $yes, 'std' => $ls['show_radius'] ),
			array( 'type' => 'dropdown', 'param_name' => 'show_past', 'heading' => __( 'Include sold and unsold lots', 'derby-auctions' ), 'value' => $yes, 'std' => $ls['show_past'] ),
			array( 'type' => 'textfield', 'param_name' => 'empty_title_1', 'heading' => __( 'No results heading', 'derby-auctions' ), 'value' => $ls['empty_title_1'], 'group' => __( 'Messages', 'derby-auctions' ) ),
			array( 'type' => 'textfield', 'param_name' => 'empty_title_2', 'heading' => __( 'No results heading (italic part)', 'derby-auctions' ), 'value' => $ls['empty_title_2'], 'group' => __( 'Messages', 'derby-auctions' ) ),
			array( 'type' => 'textarea', 'param_name' => 'empty_text', 'heading' => __( 'No results text', 'derby-auctions' ), 'value' => $ls['empty_text'], 'group' => __( 'Messages', 'derby-auctions' ) ),
			array( 'type' => 'textarea', 'param_name' => 'none_text', 'heading' => __( 'Text when there are no lots at all', 'derby-auctions' ), 'value' => $ls['none_text'], 'group' => __( 'Messages', 'derby-auctions' ) ),
		),
	) );

	vc_map( array(
		'name'        => __( 'Page heading', 'derby-auctions' ),
		'base'        => 'da_page_head',
		'category'    => $cat,
		'description' => __( 'Small heading, headline and intro to open a page or section', 'derby-auctions' ),
		'params'      => array(
			$text( 'eyebrow', __( 'Small heading', 'derby-auctions' ), 'da_page_head' ),
			$text( 'title_1', __( 'Headline', 'derby-auctions' ), 'da_page_head' ),
			$text( 'title_2', __( 'Headline (italic part)', 'derby-auctions' ), 'da_page_head' ),
			$area( 'intro', __( 'Intro', 'derby-auctions' ), 'da_page_head' ),
			array( 'type' => 'dropdown', 'param_name' => 'background', 'heading' => __( 'Background', 'derby-auctions' ), 'value' => array( __( 'White', 'derby-auctions' ) => 'white', __( 'Cream', 'derby-auctions' ) => 'cream', __( 'Dark', 'derby-auctions' ) => 'dark' ), 'std' => 'white' ),
			array( 'type' => 'dropdown', 'param_name' => 'align', 'heading' => __( 'Alignment', 'derby-auctions' ), 'value' => array( __( 'Left', 'derby-auctions' ) => 'left', __( 'Centre', 'derby-auctions' ) => 'center' ), 'std' => 'left' ),
			array( 'type' => 'dropdown', 'param_name' => 'size', 'heading' => __( 'Spacing', 'derby-auctions' ), 'value' => array( __( 'Compact', 'derby-auctions' ) => 'compact', __( 'Roomy', 'derby-auctions' ) => 'roomy' ), 'std' => 'compact' ),
		),
	) );
} );

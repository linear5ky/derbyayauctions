<?php
/**
 * Fluid WPBakery building: brand design options on WPBakery's own Rows and Columns,
 * brand text styles in the Text Block editor, and small building blocks (button,
 * next-auction link, image tile, email form) to drop into any column.
 *
 * Every Row / Inner Row / Column gets a "Derby Auctions" tab in its edit panel:
 *   Row:    content width, background preset, text colour, spacing, image slider,
 *           height, pattern, overlap the section above
 *   Column: background preset, background image, padding, minimum height, divider line
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* 1. Extra design options on Rows, Inner Rows and Columns            */
/* ------------------------------------------------------------------ */

function da_vc_bg_choices() {
	return array(
		__( 'None', 'derby-auctions' )          => '',
		__( 'White', 'derby-auctions' )         => 'white',
		__( 'Cream', 'derby-auctions' )         => 'cream',
		__( 'Off-white', 'derby-auctions' )     => 'offwhite',
		__( 'Stone', 'derby-auctions' )         => 'stone',
		__( 'Ink', 'derby-auctions' )           => 'ink',
		__( 'Ink gradient', 'derby-auctions' )  => 'ink-gradient',
		__( 'Black', 'derby-auctions' )         => 'black',
		__( 'Sand', 'derby-auctions' )          => 'sand',
	);
}

add_action( 'vc_after_init', function () {
	if ( ! function_exists( 'vc_add_params' ) ) {
		return;
	}
	$g     = __( 'Derby Auctions', 'derby-auctions' );
	$space = array(
		__( 'None', 'derby-auctions' )   => '',
		__( 'Small', 'derby-auctions' )  => 's',
		__( 'Medium', 'derby-auctions' ) => 'm',
		__( 'Large', 'derby-auctions' )  => 'l',
	);
	$scheme = array(
		'type'        => 'dropdown',
		'param_name'  => 'da_scheme',
		'heading'     => __( 'Text colour', 'derby-auctions' ),
		'value'       => array( __( 'Dark text (for light backgrounds)', 'derby-auctions' ) => '', __( 'Light text (for dark backgrounds or images)', 'derby-auctions' ) => 'light' ),
		'group'       => $g,
	);
	$bg = array( 'type' => 'dropdown', 'param_name' => 'da_bg', 'heading' => __( 'Background', 'derby-auctions' ), 'value' => da_vc_bg_choices(), 'group' => $g, 'description' => __( 'Brand colours. For anything else use the Design Options tab.', 'derby-auctions' ) );

	$row_common = array(
		$bg,
		$scheme,
		array( 'type' => 'dropdown', 'param_name' => 'da_pt', 'heading' => __( 'Space above', 'derby-auctions' ), 'value' => $space, 'group' => $g, 'edit_field_class' => 'vc_col-xs-6' ),
		array( 'type' => 'dropdown', 'param_name' => 'da_pb', 'heading' => __( 'Space below', 'derby-auctions' ), 'value' => $space, 'group' => $g, 'edit_field_class' => 'vc_col-xs-6' ),
	);

	vc_add_params( 'vc_row', array_merge(
		array(
			array(
				'type'       => 'dropdown',
				'param_name' => 'da_width',
				'heading'    => __( 'Content width', 'derby-auctions' ),
				'value'      => array( __( 'Site width (1440px, with margins)', 'derby-auctions' ) => '', __( 'Edge to edge (no margins, no gaps)', 'derby-auctions' ) => 'full' ),
				'group'      => $g,
				'description'=> __( 'The background always runs the full width of the screen.', 'derby-auctions' ),
			),
		),
		$row_common,
		array(
			array( 'type' => 'dropdown', 'param_name' => 'da_height', 'heading' => __( 'Height', 'derby-auctions' ), 'value' => array( __( 'Fit content', 'derby-auctions' ) => '', __( 'Hero (nearly full screen, content at the bottom)', 'derby-auctions' ) => 'hero', __( 'Banner (shorter, for inner pages)', 'derby-auctions' ) => 'banner' ), 'group' => $g ),
			array( 'type' => 'attach_images', 'param_name' => 'da_slides', 'heading' => __( 'Background image slider', 'derby-auctions' ), 'group' => $g, 'description' => __( 'One image = a fixed background. Two or more = a slider with arrows. Drag to reorder.', 'derby-auctions' ) ),
			array( 'type' => 'textarea', 'param_name' => 'da_slide_pos', 'heading' => __( 'Image focus (one line per image)', 'derby-auctions' ), 'group' => $g, 'description' => __( 'e.g. "center top" keeps the top of that photo in view. Leave empty for centre.', 'derby-auctions' ) ),
			array( 'type' => 'textfield', 'param_name' => 'da_overlay', 'heading' => __( 'Image darkening (0–1)', 'derby-auctions' ), 'value' => '0.4', 'group' => $g, 'edit_field_class' => 'vc_col-xs-4' ),
			array( 'type' => 'textfield', 'param_name' => 'da_shadow', 'heading' => __( 'Edge shadow (0–1)', 'derby-auctions' ), 'value' => '0.5', 'group' => $g, 'edit_field_class' => 'vc_col-xs-4' ),
			array( 'type' => 'textfield', 'param_name' => 'da_interval', 'heading' => __( 'Seconds per image', 'derby-auctions' ), 'value' => '6.5', 'group' => $g, 'edit_field_class' => 'vc_col-xs-4' ),
			array( 'type' => 'checkbox', 'param_name' => 'da_pattern', 'heading' => __( 'Brand pattern', 'derby-auctions' ), 'value' => array( __( 'Add the faint house/gavel pattern', 'derby-auctions' ) => 'yes' ), 'group' => $g ),
			array( 'type' => 'checkbox', 'param_name' => 'da_overlap', 'heading' => __( 'Overlap', 'derby-auctions' ), 'value' => array( __( 'Pull this row up over the bottom of the row above (e.g. the search box over the hero)', 'derby-auctions' ) => 'yes' ), 'group' => $g ),
		)
	) );

	vc_add_params( 'vc_row_inner', $row_common );

	$col = array(
		$bg,
		$scheme,
		array( 'type' => 'attach_image', 'param_name' => 'da_bg_image', 'heading' => __( 'Background image (fills the column)', 'derby-auctions' ), 'group' => $g ),
		array( 'type' => 'textfield', 'param_name' => 'da_bg_pos', 'heading' => __( 'Image focus', 'derby-auctions' ), 'group' => $g, 'description' => __( 'e.g. center, center top', 'derby-auctions' ) ),
		array( 'type' => 'dropdown', 'param_name' => 'da_pad', 'heading' => __( 'Inner padding', 'derby-auctions' ), 'value' => $space, 'group' => $g ),
		array( 'type' => 'dropdown', 'param_name' => 'da_minh', 'heading' => __( 'Minimum height', 'derby-auctions' ), 'value' => array( __( 'None', 'derby-auctions' ) => '', __( 'Small (280px+)', 'derby-auctions' ) => 's', __( 'Medium (400px+)', 'derby-auctions' ) => 'm', __( 'Large (500px+)', 'derby-auctions' ) => 'l' ), 'group' => $g ),
		array( 'type' => 'dropdown', 'param_name' => 'da_valign', 'heading' => __( 'Content position', 'derby-auctions' ), 'value' => array( __( 'Top', 'derby-auctions' ) => '', __( 'Middle', 'derby-auctions' ) => 'middle', __( 'Bottom', 'derby-auctions' ) => 'bottom' ), 'group' => $g ),
		array( 'type' => 'checkbox', 'param_name' => 'da_rule', 'heading' => __( 'Divider', 'derby-auctions' ), 'value' => array( __( 'Thin line down the left side', 'derby-auctions' ) => 'yes' ), 'group' => $g ),
	);
	vc_add_params( 'vc_column', $col );
	vc_add_params( 'vc_column_inner', $col );
} );

/**
 * Turn the options into classes on the element's own wrapper.
 */
add_filter( 'vc_shortcodes_css_class', function ( $classes, $base, $atts = array() ) {
	if ( ! in_array( $base, array( 'vc_row', 'vc_row_inner', 'vc_column', 'vc_column_inner' ), true ) || ! is_array( $atts ) ) {
		return $classes;
	}
	$add = array();
	$v   = function ( $k ) use ( $atts ) {
		return isset( $atts[ $k ] ) ? sanitize_html_class( (string) $atts[ $k ] ) : '';
	};
	if ( 'vc_row' === $base ) {
		$add[] = 'da-row';
		$add[] = 'full' === $v( 'da_width' ) ? 'da-row--full' : 'da-row--contained';
		if ( $v( 'da_height' ) ) {
			$add[] = 'da-row--h-' . $v( 'da_height' );
		}
		if ( ! empty( $atts['da_slides'] ) ) {
			$add[] = 'da-row--media';
		}
		if ( 'yes' === $v( 'da_pattern' ) ) {
			$add[] = 'da-row--pattern';
		}
		if ( 'yes' === $v( 'da_overlap' ) ) {
			$add[] = 'da-row--overlap';
		}
	}
	if ( 'vc_row_inner' === $base ) {
		$add[] = 'da-inner';
	}
	if ( in_array( $base, array( 'vc_row', 'vc_row_inner' ), true ) ) {
		if ( $v( 'da_pt' ) ) {
			$add[] = 'da-pt-' . $v( 'da_pt' );
		}
		if ( $v( 'da_pb' ) ) {
			$add[] = 'da-pb-' . $v( 'da_pb' );
		}
	}
	if ( in_array( $base, array( 'vc_column', 'vc_column_inner' ), true ) ) {
		$add[] = 'da-col';
		foreach ( array( 'da_pad' => 'da-pad-', 'da_minh' => 'da-minh-', 'da_valign' => 'da-valign-' ) as $k => $prefix ) {
			if ( $v( $k ) ) {
				$add[] = $prefix . $v( $k );
			}
		}
		if ( 'yes' === $v( 'da_rule' ) ) {
			$add[] = 'da-col--rule';
		}
		if ( ! empty( $atts['da_bg_image'] ) ) {
			$add[] = 'da-col--image';
		}
	}
	if ( $v( 'da_bg' ) ) {
		$add[] = 'da-bg-' . $v( 'da_bg' );
	}
	if ( 'light' === $v( 'da_scheme' ) ) {
		$add[] = 'da-light';
	}
	return trim( $classes . ' ' . implode( ' ', $add ) );
}, 10, 3 );

/**
 * Inject the slider / background image markup into rows and columns.
 */
add_filter( 'vc_shortcode_output', function ( $output, $obj, $atts, $tag ) {
	if ( 'vc_row' === $tag && ! empty( $atts['da_slides'] ) ) {
		$ids = array_filter( array_map( 'intval', explode( ',', (string) $atts['da_slides'] ) ) );
		$pos = array_map( 'trim', preg_split( '/\r\n|\r|\n|<br\s*\/?>|\|/', isset( $atts['da_slide_pos'] ) ? (string) $atts['da_slide_pos'] : '' ) );
		$media = '';
		$i     = 0;
		foreach ( $ids as $id ) {
			$src = da_img( $id, 'da-hero' );
			if ( ! $src ) {
				continue;
			}
			$media .= sprintf(
				'<div class="da-hero__slide%1$s" role="img" aria-label="%2$s" style="background-image:url(\'%3$s\');background-position:%4$s"></div>',
				0 === $i ? ' is-active' : '',
				esc_attr( da_img_alt( $id ) ),
				esc_url( $src ),
				esc_attr( ! empty( $pos[ $i ] ) ? $pos[ $i ] : 'center' )
			);
			$i++;
		}
		$overlay = isset( $atts['da_overlay'] ) && '' !== $atts['da_overlay'] ? (float) $atts['da_overlay'] : 0.4;
		$shadow  = isset( $atts['da_shadow'] ) && '' !== $atts['da_shadow'] ? (float) $atts['da_shadow'] : 0.5;
		$inject  = '<div class="da-hero__media" aria-hidden="true" style="--da-overlay:' . esc_attr( $overlay ) . ';--da-shadow:' . esc_attr( $shadow ) . '">' . $media . '<div class="da-hero__overlay"></div><div class="da-hero__shadow"></div></div>';
		if ( $i > 1 ) {
			$interval = isset( $atts['da_interval'] ) && (float) $atts['da_interval'] > 0 ? (float) $atts['da_interval'] : 6.5;
			$inject  .= '<div class="da-row__nav da-hero__nav" role="group" aria-label="' . esc_attr__( 'Background images', 'derby-auctions' ) . '" data-interval="' . esc_attr( $interval * 1000 ) . '">'
				. '<span class="da-hero__arrows"><button type="button" class="da-hero__arrow" data-dir="-1" aria-label="' . esc_attr__( 'Previous image', 'derby-auctions' ) . '">' . da_chevron( 'left' ) . '</button>'
				. '<button type="button" class="da-hero__arrow" data-dir="1" aria-label="' . esc_attr__( 'Next image', 'derby-auctions' ) . '">' . da_chevron( 'right' ) . '</button></span>'
				. '<span class="da-hero__progress" aria-hidden="true"><span class="da-hero__bar"></span></span></div>';
		}
		// Straight after the row's opening tag.
		$output = preg_replace( '/^(\s*<div\b[^>]*>)/', '$1' . str_replace( '$', '\$', $inject ), $output, 1 );
	}
	if ( in_array( $tag, array( 'vc_column', 'vc_column_inner' ), true ) && ! empty( $atts['da_bg_image'] ) ) {
		$src = da_img( (int) $atts['da_bg_image'], 'large' );
		if ( $src ) {
			$style  = 'background-image:url(\'' . esc_url( $src ) . '\');background-position:' . esc_attr( ! empty( $atts['da_bg_pos'] ) ? $atts['da_bg_pos'] : 'center' );
			$output = preg_replace( '/(<div class="vc_column-inner\b[^"]*")/', '$1 style="' . $style . '"', $output, 1 );
		}
	}
	return $output;
}, 10, 4 );

/* ------------------------------------------------------------------ */
/* 2. Brand styles in the Text Block editor (Formats menu)             */
/* ------------------------------------------------------------------ */
add_filter( 'mce_buttons_2', function ( $buttons ) {
	if ( ! in_array( 'styleselect', $buttons, true ) ) {
		array_unshift( $buttons, 'styleselect' );
	}
	return $buttons;
} );

add_filter( 'tiny_mce_before_init', function ( $init ) {
	$init['style_formats']       = wp_json_encode( array(
		array( 'title' => 'Small heading (brown)', 'block' => 'p', 'classes' => 'da-eyebrow', 'wrapper' => false ),
		array( 'title' => 'Small heading (grey)', 'block' => 'p', 'classes' => 'da-eyebrow da-eyebrow--grey' ),
		array( 'title' => 'Small heading (sand)', 'block' => 'p', 'classes' => 'da-eyebrow da-eyebrow--sand' ),
		array( 'title' => 'Hero headline', 'block' => 'h1', 'classes' => 'da-t-hero' ),
		array( 'title' => 'Section headline', 'block' => 'h2', 'classes' => 'da-t-section' ),
		array( 'title' => 'Card title', 'block' => 'h3', 'classes' => 'da-t-card' ),
		array( 'title' => 'Label (caps)', 'block' => 'h3', 'classes' => 'da-t-label' ),
		array( 'title' => 'Big number', 'block' => 'p', 'classes' => 'da-t-number' ),
		array( 'title' => 'Intro text', 'block' => 'p', 'classes' => 'da-t-intro' ),
		array( 'title' => 'Small print', 'block' => 'p', 'classes' => 'da-t-small' ),
		array( 'title' => 'Sand highlight (words)', 'inline' => 'span', 'classes' => 'da-t-sand' ),
		array( 'title' => 'Ticked list (select a bullet list)', 'selector' => 'ul', 'classes' => 'da-ticks' ),
	) );
	$init['style_formats_merge'] = false;
	return $init;
} );

add_action( 'after_setup_theme', function () {
	add_editor_style( array( 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=STIX+Two+Text:ital,wght@0,400;0,500;1,400&display=swap', 'assets/css/editor.css' ) );
} );

/* ------------------------------------------------------------------ */
/* 3. Small building blocks                                            */
/* ------------------------------------------------------------------ */

// Button: sits inline, so several in a column line up side by side.
add_shortcode( 'da_btn', function ( $atts ) {
	$a = shortcode_atts( array( 'text' => 'Find out more', 'link' => '', 'style' => 'dark', 'arrow' => 'yes', 'icon' => '' ), $atts, 'da_btn' );
	$l = da_link( $a['link'] );
	$icon = 'person' === $a['icon'] ? da_person_plus() : '';
	return sprintf(
		'<a class="da-btn da-btn--%1$s da-inline" href="%2$s"%3$s>%4$s%5$s%6$s</a>',
		esc_attr( $a['style'] ),
		esc_url( $l['url'] ? $l['url'] : '#' ),
		$l['target'] ? ' target="' . esc_attr( $l['target'] ) . '" rel="noopener"' : '',
		$icon,
		esc_html( $a['text'] ),
		'yes' === $a['arrow'] ? ' <span aria-hidden="true">→</span>' : ''
	);
} );

// Text link with an underline, e.g. "Get in touch →".
add_shortcode( 'da_textlink', function ( $atts ) {
	$a = shortcode_atts( array( 'text' => 'Find out more', 'link' => '' ), $atts, 'da_textlink' );
	$l = da_link( $a['link'] );
	return sprintf( '<a class="da-textlink da-inline" href="%1$s"%2$s>%3$s <span aria-hidden="true">→</span></a>', esc_url( $l['url'] ? $l['url'] : '#' ), $l['target'] ? ' target="' . esc_attr( $l['target'] ) . '" rel="noopener"' : '', esc_html( $a['text'] ) );
} );

// Next auction date with calendar icon (hero).
add_shortcode( 'da_next', function ( $atts ) {
	$a = shortcode_atts( array( 'label' => 'Next auction', 'date' => '27 January 2027 at 10am', 'link' => '', 'divider' => 'yes' ), $atts, 'da_next' );
	$l = da_link( $a['link'] );
	return sprintf(
		'<a class="da-hero__next da-inline%1$s" href="%2$s">%3$s<span><span class="da-hero__next-label">%4$s</span><span class="da-hero__next-date">%5$s</span></span></a>',
		'yes' === $a['divider'] ? '' : ' da-hero__next--plain',
		esc_url( $l['url'] ? $l['url'] : '#' ),
		da_cal_icon( '#d8cab5', 30 ),
		esc_html( $a['label'] ),
		esc_html( $a['date'] )
	);
} );

// Image tile with title and link (service tiles).
add_shortcode( 'da_tile', function ( $atts ) {
	$a   = shortcode_atts( array( 'title' => 'Buyers', 'cta' => 'Find out more', 'image' => '', 'link' => '', 'position' => 'center', 'height' => '' ), $atts, 'da_tile' );
	$l   = da_link( $a['link'] );
	$img = $a['image'] ? da_img( $a['image'], 'large' ) : '';
	return sprintf(
		'<a class="da-tile%1$s" href="%2$s"%3$s style="%4$s"><span class="da-tile__shade" aria-hidden="true"></span><h3 class="da-tile__title">%5$s</h3><span class="da-tile__cta">%6$s →</span></a>',
		$a['height'] ? ' da-tile--' . sanitize_html_class( $a['height'] ) : '',
		esc_url( $l['url'] ? $l['url'] : '#' ),
		$l['target'] ? ' target="' . esc_attr( $l['target'] ) . '" rel="noopener"' : '',
		$img ? esc_attr( "background-image:url('" . esc_url( $img ) . "');background-position:" . $a['position'] ) : '',
		esc_html( $a['title'] ),
		esc_html( $a['cta'] )
	);
} );

// Email sign-up line on its own (put the heading in a Text Block beside it).
add_shortcode( 'da_email_form', function ( $atts ) {
	$a      = shortcode_atts( array( 'placeholder' => 'Your email address', 'button' => 'Subscribe', 'action' => '' ), $atts, 'da_email_form' );
	$uid    = wp_unique_id( 'da-email-' );
	$action = da_link( $a['action'] )['url'];
	return sprintf(
		'<form class="da-alerts__form" method="post" action="%1$s"%2$s><label class="screen-reader-text" for="%3$s">%4$s</label><input id="%3$s" type="email" name="EMAIL" required placeholder="%4$s"><button type="submit">%5$s →</button></form>',
		esc_url( $action ? $action : '#' ),
		$action ? '' : ' data-demo="1"',
		esc_attr( $uid ),
		esc_attr( $a['placeholder'] ),
		esc_html( $a['button'] )
	);
} );

add_action( 'vc_before_init', function () {
	if ( ! function_exists( 'vc_map' ) ) {
		return;
	}
	$cat    = __( 'Derby Auctions', 'derby-auctions' );
	$styles = array(
		__( 'Dark (ink)', 'derby-auctions' )               => 'dark',
		__( 'Sand', 'derby-auctions' )                     => 'sand',
		__( 'Outline (dark)', 'derby-auctions' )           => 'outline',
		__( 'Outline (white, for dark rows)', 'derby-auctions' ) => 'outline-light',
	);
	vc_map( array(
		'name'        => __( 'Button', 'derby-auctions' ),
		'base'        => 'da_btn',
		'category'    => $cat,
		'description' => __( 'Brand button. Add several to a column and they sit side by side.', 'derby-auctions' ),
		'params'      => array(
			array( 'type' => 'textfield', 'param_name' => 'text', 'heading' => __( 'Text', 'derby-auctions' ), 'value' => 'Find out more', 'admin_label' => true ),
			array( 'type' => 'vc_link', 'param_name' => 'link', 'heading' => __( 'Link', 'derby-auctions' ) ),
			array( 'type' => 'dropdown', 'param_name' => 'style', 'heading' => __( 'Style', 'derby-auctions' ), 'value' => $styles, 'std' => 'dark', 'admin_label' => true ),
			array( 'type' => 'dropdown', 'param_name' => 'arrow', 'heading' => __( 'Arrow', 'derby-auctions' ), 'value' => array( __( 'Yes', 'derby-auctions' ) => 'yes', __( 'No', 'derby-auctions' ) => 'no' ), 'std' => 'yes' ),
			array( 'type' => 'dropdown', 'param_name' => 'icon', 'heading' => __( 'Icon', 'derby-auctions' ), 'value' => array( __( 'None', 'derby-auctions' ) => '', __( 'Person + (register)', 'derby-auctions' ) => 'person' ) ),
		),
	) );
	vc_map( array(
		'name'        => __( 'Text link', 'derby-auctions' ),
		'base'        => 'da_textlink',
		'category'    => $cat,
		'description' => __( 'Underlined caps link with an arrow', 'derby-auctions' ),
		'params'      => array(
			array( 'type' => 'textfield', 'param_name' => 'text', 'heading' => __( 'Text', 'derby-auctions' ), 'value' => 'Find out more', 'admin_label' => true ),
			array( 'type' => 'vc_link', 'param_name' => 'link', 'heading' => __( 'Link', 'derby-auctions' ) ),
		),
	) );
	vc_map( array(
		'name'        => __( 'Next auction', 'derby-auctions' ),
		'base'        => 'da_next',
		'category'    => $cat,
		'description' => __( 'Calendar icon with label and date. Sits beside buttons.', 'derby-auctions' ),
		'params'      => array(
			array( 'type' => 'textfield', 'param_name' => 'label', 'heading' => __( 'Label', 'derby-auctions' ), 'value' => 'Next auction' ),
			array( 'type' => 'textfield', 'param_name' => 'date', 'heading' => __( 'Date', 'derby-auctions' ), 'value' => '27 January 2027 at 10am', 'admin_label' => true ),
			array( 'type' => 'vc_link', 'param_name' => 'link', 'heading' => __( 'Link (calendar page)', 'derby-auctions' ) ),
			array( 'type' => 'dropdown', 'param_name' => 'divider', 'heading' => __( 'Line on the left', 'derby-auctions' ), 'value' => array( __( 'Yes', 'derby-auctions' ) => 'yes', __( 'No', 'derby-auctions' ) => 'no' ) ),
		),
	) );
	vc_map( array(
		'name'        => __( 'Image tile', 'derby-auctions' ),
		'base'        => 'da_tile',
		'category'    => $cat,
		'description' => __( 'Photo with a title and link over a dark fade', 'derby-auctions' ),
		'params'      => array(
			array( 'type' => 'textfield', 'param_name' => 'title', 'heading' => __( 'Title', 'derby-auctions' ), 'value' => 'Buyers', 'admin_label' => true ),
			array( 'type' => 'textfield', 'param_name' => 'cta', 'heading' => __( 'Link text', 'derby-auctions' ), 'value' => 'Find out more' ),
			array( 'type' => 'attach_image', 'param_name' => 'image', 'heading' => __( 'Image', 'derby-auctions' ) ),
			array( 'type' => 'vc_link', 'param_name' => 'link', 'heading' => __( 'Link', 'derby-auctions' ) ),
			array( 'type' => 'textfield', 'param_name' => 'position', 'heading' => __( 'Image focus', 'derby-auctions' ), 'value' => 'center' ),
			array( 'type' => 'dropdown', 'param_name' => 'height', 'heading' => __( 'Height', 'derby-auctions' ), 'value' => array( __( 'Standard (320–433px)', 'derby-auctions' ) => '', __( 'Short', 'derby-auctions' ) => 'short', __( 'Tall', 'derby-auctions' ) => 'tall' ) ),
		),
	) );
	vc_map( array(
		'name'        => __( 'Email sign-up', 'derby-auctions' ),
		'base'        => 'da_email_form',
		'category'    => $cat,
		'description' => __( 'Email field and subscribe button on one line', 'derby-auctions' ),
		'params'      => array(
			array( 'type' => 'textfield', 'param_name' => 'placeholder', 'heading' => __( 'Placeholder', 'derby-auctions' ), 'value' => 'Your email address' ),
			array( 'type' => 'textfield', 'param_name' => 'button', 'heading' => __( 'Button text', 'derby-auctions' ), 'value' => 'Subscribe' ),
			array( 'type' => 'vc_link', 'param_name' => 'action', 'heading' => __( 'Form action URL (Mailchimp etc.)', 'derby-auctions' ) ),
		),
	) );
} );

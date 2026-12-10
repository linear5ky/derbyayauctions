<?php
/**
 * Small template helpers shared by the header, footer and elements.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inline SVG icon (filled glyphs used in lot specs).
 */
function da_icon( $name, $color = '#15181d', $size = 15 ) {
	$paths = array(
		'house'      => array( 'M12 3l10 9h-3v9h-5v-6h-4v6H5v-9H2z' ),
		'land'       => array( 'M1 20c3-5 6-7.5 9.5-7.5 2.6 0 4.2 1.6 6.5 1.6 1.9 0 3.6-.9 6-2.1V20z', 'M17 4.5a2.5 2.5 0 110 5 2.5 2.5 0 010-5z' ),
		'commercial' => array( 'M3 21V6.5L13 3v18zm3-12h2v2H6zm0 4h2v2H6zm4-4h1.5v2H10zm0 4h1.5v2H10z', 'M14.5 21V9H21v12zm2-9.5V13H19v-1.5zm0 3.5v1.5H19V15z', 'M1 21h22v1.5H1z' ),
		'bed'        => array( 'M3 6h2v6h7V8h6a3 3 0 013 3v7h-2v-2H5v2H3z', 'M8 7.5a2 2 0 110 4 2 2 0 010-4z' ),
		'bath'       => array( 'M2.5 12h19v2a6 6 0 01-3 5.2V21h-2v-1H7.5v1h-2v-1.8a6 6 0 01-3-5.2z', 'M4.5 12V5.5a2.5 2.5 0 015 0V6h-2v-.5a.5.5 0 00-1 0V12z' ),
		'tenure'     => array( 'M7.5 7.5a4.5 4.5 0 104.3 6H15v2.5h2.5v-2.5H19v2.5h2.5v-5h-9.7a4.5 4.5 0 00-4.3-3.5zm0 2.75a1.75 1.75 0 110 3.5 1.75 1.75 0 010-3.5z' ),
		'sqft'       => array( 'M3 3h7v2H5v5H3zM14 3h7v7h-2V5h-5zM3 14h2v5h5v2H3zM19 14h2v7h-7v-2h5z' ),
		'garage'     => array( 'M2 10l10-6 10 6v11h-3v-9H5v9H2z', 'M7 14h10v1.5H7zm0 3h10v1.5H7z' ),
		'radius'     => array( 'M12 2a7 7 0 017 7c0 5-7 13-7 13S5 14 5 9a7 7 0 017-7zm0 4.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5z' ),
		'status'     => array( 'M12 2a10 10 0 110 20 10 10 0 010-20zm0 2.2a7.8 7.8 0 100 15.6 7.8 7.8 0 000-15.6zM11 7h2v5.4l3.6 2.1-1 1.7L11 13.5z' ),
		'broadcast'  => array( 'M12 9.5a2.5 2.5 0 110 5 2.5 2.5 0 010-5z', 'M7.05 7.05l1.41 1.41a5 5 0 000 7.08l-1.41 1.41a7 7 0 010-9.9zm9.9 0a7 7 0 010 9.9l-1.41-1.41a5 5 0 000-7.08z', 'M4.22 4.22l1.42 1.42a9 9 0 000 12.72l-1.42 1.42a11 11 0 010-15.56zm15.56 0a11 11 0 010 15.56l-1.42-1.42a9 9 0 000-12.72z' ),
		'cal'        => array( 'M7 2h2v2h6V2h2v2h2.5A1.5 1.5 0 0121 5.5v14a1.5 1.5 0 01-1.5 1.5h-15A1.5 1.5 0 013 19.5v-14A1.5 1.5 0 014.5 4H7zM5 9.5V19h14V9.5z' ),
		'price'      => array( 'M14.5 4a4.5 4.5 0 014.4 3.6l-2 .5A2.5 2.5 0 0014.5 6 2.5 2.5 0 0012 8.5V11h4v2h-4v3.5c0 .6-.1 1.1-.4 1.5H19v2H6v-2h1a1.5 1.5 0 001.5-1.5V13H6v-2h2.5V8.5A4.5 4.5 0 0114.5 4z' ),
		'pin'        => array( 'M12 2a7 7 0 017 7c0 5-7 13-7 13S5 14 5 9a7 7 0 017-7zm0 4.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5z' ),
	);
	if ( empty( $paths[ $name ] ) ) {
		return '';
	}
	$out = sprintf( '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="%2$s" fill-rule="evenodd" aria-hidden="true" focusable="false" class="da-icon">', (int) $size, esc_attr( $color ) );
	foreach ( $paths[ $name ] as $d ) {
		$out .= '<path d="' . esc_attr( $d ) . '"/>';
	}
	return $out . '</svg>';
}

/**
 * Calendar outline icon.
 */
function da_cal_icon( $color = '#15181d', $size = 15 ) {
	return sprintf(
		'<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="%2$s" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false" class="da-icon"><rect x="3.5" y="5" width="17" height="15.5" rx="1.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>',
		(int) $size,
		esc_attr( $color )
	);
}

/**
 * Chevron icon for sliders.
 */
function da_chevron( $dir = 'right', $size = 16 ) {
	$d = 'left' === $dir ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7';
	return sprintf( '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="%2$s"/></svg>', (int) $size, $d );
}

/**
 * Heart outline icon (favourites).
 */
function da_heart() {
	return '<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20.5s-7.5-4.6-9.3-9.2C1.5 8 3.6 4.5 7.2 4.5c2 0 3.5 1.1 4.8 2.8 1.3-1.7 2.8-2.8 4.8-2.8 3.6 0 5.7 3.5 4.5 6.8-1.8 4.6-9.3 9.2-9.3 9.2z" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
}

/**
 * Parse a WPBakery vc_link value ("url:...|title:...|target:...") or a plain URL.
 *
 * @return array{url:string,title:string,target:string}
 */
function da_link( $value ) {
	$value = (string) $value;
	if ( '' === $value ) {
		return array( 'url' => '', 'title' => '', 'target' => '' );
	}
	if ( false === strpos( $value, 'url:' ) ) {
		return array( 'url' => $value, 'title' => '', 'target' => '' );
	}
	if ( function_exists( 'vc_build_link' ) ) {
		$l = vc_build_link( $value );
		return array(
			'url'    => isset( $l['url'] ) ? $l['url'] : '',
			'title'  => isset( $l['title'] ) ? $l['title'] : '',
			'target' => isset( $l['target'] ) ? trim( $l['target'] ) : '',
		);
	}
	$out = array( 'url' => '', 'title' => '', 'target' => '' );
	foreach ( explode( '|', $value ) as $pair ) {
		$bits = explode( ':', $pair, 2 );
		if ( 2 === count( $bits ) && array_key_exists( $bits[0], $out ) ) {
			$out[ $bits[0] ] = rawurldecode( $bits[1] );
		}
	}
	return $out;
}

/**
 * A brand button. $style: dark | sand | outline | outline-light.
 * $label falls back to the link's own title. An empty label prints nothing.
 */
function da_button( $label, $link, $style = 'dark', $arrow = true, $extra_class = '' ) {
	$l     = is_array( $link ) ? $link : da_link( $link );
	$label = '' !== trim( (string) $label ) ? $label : $l['title'];
	if ( '' === trim( (string) $label ) ) {
		return '';
	}
	$url    = '' !== $l['url'] ? $l['url'] : '#';
	$target = '' !== $l['target'] ? ' target="' . esc_attr( $l['target'] ) . '" rel="noopener"' : '';
	return sprintf(
		'<a class="da-btn da-btn--%1$s %5$s" href="%2$s"%3$s>%4$s%6$s</a>',
		esc_attr( $style ),
		esc_url( $url ),
		$target,
		esc_html( $label ),
		esc_attr( $extra_class ),
		$arrow ? ' <span aria-hidden="true">→</span>' : ''
	);
}

/**
 * Parse a WPBakery param_group value into an array of rows.
 */
function da_group( $value ) {
	if ( is_array( $value ) ) {
		return $value;
	}
	if ( function_exists( 'vc_param_group_parse_atts' ) ) {
		$rows = vc_param_group_parse_atts( $value );
		return is_array( $rows ) ? $rows : array();
	}
	$rows = json_decode( urldecode( (string) $value ), true );
	return is_array( $rows ) ? $rows : array();
}

/**
 * Image URL from an attachment ID (or a URL passed straight through).
 */
function da_img( $id_or_url, $size = 'large' ) {
	if ( is_numeric( $id_or_url ) && (int) $id_or_url > 0 ) {
		$src = wp_get_attachment_image_url( (int) $id_or_url, $size );
		return $src ? $src : '';
	}
	return is_string( $id_or_url ) ? $id_or_url : '';
}

/**
 * Alt text for an attachment.
 */
function da_img_alt( $id, $fallback = '' ) {
	$alt = is_numeric( $id ) ? get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) : '';
	return '' !== $alt ? $alt : $fallback;
}

/**
 * Two-line headline: first line plain, second line in italics (the brand pattern).
 */
function da_headline( $line1, $line2 = '', $break = true ) {
	$out = esc_html( $line1 );
	if ( '' !== trim( (string) $line2 ) ) {
		$out .= ( $break ? '<br>' : ' ' ) . '<em>' . esc_html( $line2 ) . '</em>';
	}
	return $out;
}

/**
 * Chevron-down used in select boxes.
 */
function da_select_chevron( $size = 12 ) {
	return sprintf( '<svg class="da-select__chev" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="#15181d" stroke-width="2.4" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>', (int) $size );
}

/**
 * Person+ icon (Register to bid).
 */
function da_person_plus() {
	return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="9.5" cy="8" r="3.8"/><path d="M2.5 20.5c.6-3.8 3.4-6 7-6s6.4 2.2 7 6"/><path d="M19 8v6M16 11h6"/></svg>';
}

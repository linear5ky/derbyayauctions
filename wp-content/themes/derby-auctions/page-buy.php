<?php
/**
 * Template Name: Buy (lots list and map)
 *
 * Kept for pages set up with the first version of the theme. The listing is now the
 * "Lots search and map" WPBakery element, so the page is edited like any other:
 * this template shows the page content and adds the element if it isn't there yet.
 * New pages can use the Default template and just add the element.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
while ( have_posts() ) :
	the_post();
	$da_raw = get_post_field( 'post_content', get_the_ID() );
	echo '<div class="da-page">';
	if ( false === strpos( $da_raw, '[da_lot_search' ) ) {
		echo do_shortcode( '[da_lot_search]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		the_content();
	}
	echo '</div>';
endwhile;
get_footer();

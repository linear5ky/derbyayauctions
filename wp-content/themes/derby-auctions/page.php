<?php
/**
 * Pages. A page built in WPBakery (or from Derby Auctions elements) runs edge to edge;
 * an ordinary text page gets a title and a readable column.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$da_raw     = get_post_field( 'post_content', get_the_ID() );
	$da_builder = false !== strpos( $da_raw, '[vc_row' ) || false !== strpos( $da_raw, '[da_' );

	if ( $da_builder ) :
		?>
		<div class="da-page"><?php the_content(); ?></div>
		<?php
	else :
		?>
		<article class="da-wrap da-text-page">
			<h1 class="da-h2"><?php the_title(); ?></h1>
			<div class="da-prose"><?php the_content(); ?></div>
		</article>
		<?php
	endif;
endwhile;

get_footer();

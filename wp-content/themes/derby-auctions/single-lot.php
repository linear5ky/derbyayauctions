<?php
/**
 * Property page. Every lot is drawn from the shared WPBakery page "Property page layout"
 * (see inc/lot-elements.php). Edit that page to change the design for all lots; the
 * lot details themselves come from each lot's fields.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$da_page   = da_lot_layout_page();
	$da_layout = ( $da_page && '' !== trim( $da_page->post_content ) ) ? $da_page->post_content : da_lot_default_layout();

	if ( defined( 'WPB_VC_VERSION' ) ) {
		echo '<div class="da-page da-lotpage">' . do_shortcode( $da_layout ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		// Without WPBakery the row/column shortcodes don't exist, so lay the elements out directly.
		?>
		<div class="da-page da-lotpage">
			<section class="da-lot">
				<div class="da-wrap da-lot__wrap">
					<div class="da-lot__grid">
						<div class="da-lot__top"><?php echo do_shortcode( '[da_lot_header][da_lot_gallery]' ); // phpcs:ignore ?></div>
						<?php echo do_shortcode( '[da_lot_sidebar]' ); // phpcs:ignore ?>
						<div class="da-lot__rest"><?php echo do_shortcode( '[da_lot_about][da_lot_legal][da_lot_location][da_lot_stamp_duty][da_lot_terms]' ); // phpcs:ignore ?></div>
					</div>
				</div>
			</section>
			<?php echo do_shortcode( '[da_lot_similar]' ); // phpcs:ignore ?>
		</div>
		<?php
	}
endwhile;

get_footer();

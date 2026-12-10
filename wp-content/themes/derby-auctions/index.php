<?php
/**
 * Fallback template (posts, archives, search, single lots until the Property template is built).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="da-wrap da-text-page">
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'da-prose-item' ); ?>>
				<h1 class="da-h2"><?php echo is_singular() ? esc_html( get_the_title() ) : '<a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
				<?php if ( 'lot' === get_post_type() ) : $l = da_lot( get_the_ID() ); ?>
					<p class="da-label"><?php echo esc_html( trim( $l['lot'] . ' · ' . $l['guide'], ' ·' ) ); ?></p>
				<?php endif; ?>
				<div class="da-prose"><?php is_singular() ? the_content() : the_excerpt(); ?></div>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing found.', 'derby-auctions' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();

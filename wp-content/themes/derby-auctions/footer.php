<?php
/**
 * Site footer: logo + email, four menu columns (column heading = the menu's name), legal links.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$da_locations = get_nav_menu_locations();
?>
</main>

<footer class="da-footer">
	<div class="da-wrap">
		<div class="da-footer__cols">
			<div class="da-footer__brand">
				<img src="<?php echo esc_url( DA_URI . '/assets/img/derby-auctions-logo-2026-stacked.svg' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) . ' — ' . get_bloginfo( 'description' ) ); ?>" width="150" height="85">
				<p><?php esc_html_e( 'All enquiries to', 'derby-auctions' ); ?> <a href="mailto:<?php echo esc_attr( da_opt( 'da_email' ) ); ?>"><?php echo esc_html( da_opt( 'da_email' ) ); ?></a></p>
			</div>
			<?php
			foreach ( array( 'footer_1', 'footer_2', 'footer_3', 'footer_4' ) as $loc ) :
				if ( empty( $da_locations[ $loc ] ) ) {
					continue;
				}
				$menu = wp_get_nav_menu_object( $da_locations[ $loc ] );
				?>
				<div class="da-footer__col">
					<h4><?php echo esc_html( $menu ? $menu->name : '' ); ?></h4>
					<?php
					wp_nav_menu( array(
						'theme_location' => $loc,
						'container'      => false,
						'items_wrap'     => '<ul>%3$s</ul>',
						'depth'          => 1,
						'fallback_cb'    => false,
					) );
					?>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="da-footer__base">
			<span><?php echo esc_html( da_opt( 'da_copyright' ) ); ?></span>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'footer_legal',
				'container'      => false,
				'items_wrap'     => '<ul class="da-footer__legal">%3$s</ul>',
				'depth'          => 1,
				'fallback_cb'    => false,
			) );
			?>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>

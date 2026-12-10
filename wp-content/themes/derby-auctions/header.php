<?php
/**
 * Site header: live-auction banner, nav bar with mega menu, sign-in dropdown and mobile menu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Primary menu as a tree: [ ['title','url','desc','cta','children'=>[...]], ... ].
 * Menu item "Description" = mega text; "Title Attribute" = mega link text.
 */
if ( ! function_exists( 'da_primary_menu' ) ) :
function da_primary_menu() {
	$locations = get_nav_menu_locations();
	if ( empty( $locations['primary'] ) ) {
		return array(
			array( 'title' => 'Buy', 'url' => '#', 'children' => array() ),
			array( 'title' => 'Sell', 'url' => '#', 'children' => array() ),
			array( 'title' => 'Auction Introducers', 'url' => '#', 'children' => array() ),
			array( 'title' => 'About Us', 'url' => '#', 'children' => array() ),
		);
	}
	$items = wp_get_nav_menu_items( $locations['primary'] );
	$tree  = array();
	$index = array();
	foreach ( (array) $items as $it ) {
		$node = array(
			'id'       => (int) $it->ID,
			'title'    => $it->title,
			'url'      => $it->url,
			'desc'     => $it->description,
			'cta'      => $it->attr_title,
			'current'  => in_array( 'current-menu-item', (array) $it->classes, true ),
			'children' => array(),
		);
		if ( (int) $it->menu_item_parent && isset( $index[ (int) $it->menu_item_parent ] ) ) {
			$index[ (int) $it->menu_item_parent ][] = $node;
		} else {
			$tree[] = $node;
			$index[ $node['id'] ] = &$tree[ count( $tree ) - 1 ]['children'];
		}
	}
	return $tree;
}
endif;

$da_menu    = da_primary_menu();
$da_portals = da_portals();
$da_logo    = DA_URI . '/assets/img/derby-auctions-logo-2026-wide-black.svg';
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text da-skip" href="#main"><?php esc_html_e( 'Skip to content', 'derby-auctions' ); ?></a>

<?php if ( da_auction_live() ) : ?>
	<div class="da-live" role="region" aria-label="<?php esc_attr_e( 'Live auction', 'derby-auctions' ); ?>">
		<div class="da-wrap da-live__inner">
			<span class="da-live__now"><span class="da-live__dot" aria-hidden="true"><span class="da-pulse"></span><span></span></span><?php esc_html_e( 'Live auction in progress', 'derby-auctions' ); ?></span>
			<?php if ( da_opt( 'da_auction_label' ) ) : ?>
				<span class="da-live__sep" aria-hidden="true"></span><span class="da-live__label"><?php echo esc_html( da_opt( 'da_auction_label' ) ); ?></span><span class="da-live__sep" aria-hidden="true"></span>
			<?php endif; ?>
			<a class="da-live__link" href="<?php echo esc_url( da_opt( 'da_auction_link' ) ); ?>"><?php esc_html_e( 'Watch now', 'derby-auctions' ); ?> <span aria-hidden="true">→</span></a>
		</div>
	</div>
<?php endif; ?>

<header class="da-header">
	<div class="da-wrap da-header__bar">
		<a class="da-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) . ' home' ); ?>">
			<img src="<?php echo esc_url( $da_logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="290" height="40">
		</a>

		<nav class="da-nav" aria-label="<?php esc_attr_e( 'Main', 'derby-auctions' ); ?>">
			<?php foreach ( $da_menu as $i => $item ) : ?>
				<?php if ( $item['children'] ) : ?>
					<button type="button" class="da-nav__item da-nav__mega-toggle" aria-expanded="false" aria-controls="da-mega-<?php echo (int) $i; ?>"><?php echo esc_html( $item['title'] ); ?></button>
				<?php else : ?>
					<a class="da-nav__item<?php echo $item['current'] ?? false ? ' is-current' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>

		<div class="da-signin">
			<button type="button" class="da-signin__toggle" aria-expanded="false" aria-controls="da-signin-menu"><?php esc_html_e( 'Sign in / Register', 'derby-auctions' ); ?><span aria-hidden="true">▾</span></button>
			<div class="da-signin__menu" id="da-signin-menu" hidden>
				<p class="da-signin__head"><?php esc_html_e( 'Sign in as', 'derby-auctions' ); ?></p>
				<?php foreach ( $da_portals as $p ) : ?>
					<a class="da-signin__item" href="<?php echo esc_url( $p['url'] ); ?>">
						<span><span class="da-signin__who"><?php echo esc_html( $p['who'] ); ?></span><span class="da-signin__name"><?php echo esc_html( $p['name'] ); ?></span><span class="da-signin__desc"><?php echo esc_html( $p['desc'] ); ?></span></span>
						<span aria-hidden="true">→</span>
					</a>
				<?php endforeach; ?>
				<p class="da-signin__foot"><?php esc_html_e( 'New bidder?', 'derby-auctions' ); ?> <a href="<?php echo esc_url( da_opt( 'da_register_url' ) ); ?>"><?php esc_html_e( 'Register with Auction Passport', 'derby-auctions' ); ?></a></p>
			</div>
		</div>

		<button type="button" class="da-burger" aria-expanded="false" aria-controls="da-mobile" aria-label="<?php esc_attr_e( 'Open menu', 'derby-auctions' ); ?>"><span></span><span></span><span></span></button>
	</div>

	<?php foreach ( $da_menu as $i => $item ) : ?>
		<?php if ( $item['children'] ) : ?>
			<div class="da-mega" id="da-mega-<?php echo (int) $i; ?>" hidden>
				<div class="da-wrap">
					<div class="da-mega__panel">
						<?php foreach ( $item['children'] as $child ) : ?>
							<div class="da-mega__item">
								<h3 class="da-mega__title"><a href="<?php echo esc_url( $child['url'] ); ?>"><?php echo esc_html( $child['title'] ); ?></a></h3>
								<?php if ( $child['desc'] ) : ?><p class="da-mega__text"><?php echo esc_html( $child['desc'] ); ?></p><?php endif; ?>
								<a class="da-mega__cta" href="<?php echo esc_url( $child['url'] ); ?>"><?php echo esc_html( $child['cta'] ? $child['cta'] : __( 'Find out more', 'derby-auctions' ) ); ?> <span aria-hidden="true">→</span></a>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>
</header>

<div class="da-mobile" id="da-mobile" hidden>
	<div class="da-mobile__top">
		<img src="<?php echo esc_url( $da_logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="200" height="28">
		<button type="button" class="da-mobile__close" aria-label="<?php esc_attr_e( 'Close menu', 'derby-auctions' ); ?>">×</button>
	</div>
	<nav class="da-mobile__nav" aria-label="<?php esc_attr_e( 'Main', 'derby-auctions' ); ?>">
		<?php foreach ( $da_menu as $item ) : ?>
			<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
		<?php endforeach; ?>
	</nav>
	<p class="da-mobile__label"><?php esc_html_e( 'Sign in / Register', 'derby-auctions' ); ?></p>
	<div class="da-mobile__portals">
		<?php foreach ( $da_portals as $p ) : ?>
			<a href="<?php echo esc_url( $p['url'] ); ?>"><span><span class="da-signin__who"><?php echo esc_html( $p['who'] ); ?></span><span class="da-mobile__portal"><?php echo esc_html( $p['name'] ); ?></span></span><span aria-hidden="true">→</span></a>
		<?php endforeach; ?>
	</div>
	<p class="da-mobile__email"><?php esc_html_e( 'All enquiries to', 'derby-auctions' ); ?> <a href="mailto:<?php echo esc_attr( da_opt( 'da_email' ) ); ?>"><?php echo esc_html( da_opt( 'da_email' ) ); ?></a></p>
</div>

<main id="main" class="da-main">

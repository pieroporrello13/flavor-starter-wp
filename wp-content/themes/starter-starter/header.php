<?php
/**
 * The header for the theme.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#primary">
	<?php esc_html_e( 'Skip to content', 'starter-starter' ); ?>
</a>

<!-- Top Bar -->
<div class="top-bar">
	<div class="container">
		<div class="top-bar-left">
			<?php
			$phone = get_theme_mod( 'contact_phone', '+1 (555) 123-4567' );
			$email = get_theme_mod( 'contact_email', 'info@starter.dev' );
			?>
			<?php if ( $phone ) : ?>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>">
					<?php echo starter_starter_icon( 'phone', 14 ); ?>
					<?php echo esc_html( $phone ); ?>
				</a>
			<?php endif; ?>
			<?php if ( $email ) : ?>
				<a href="mailto:<?php echo esc_attr( $email ); ?>">
					<?php echo starter_starter_icon( 'mail', 14 ); ?>
					<?php echo esc_html( $email ); ?>
				</a>
			<?php endif; ?>
		</div>
		<div class="top-bar-right">
			<?php starter_starter_social_links( 'top-bar-social' ); ?>
		</div>
	</div>
</div>

<!-- Site Header -->
<header id="masthead" class="site-header" role="banner">
	<div class="container">
		<!-- Site Branding -->
		<div class="site-branding">
			<?php if ( has_custom_logo() ) : ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<?php
					$custom_logo_id = get_theme_mod( 'custom_logo' );
					$logo           = wp_get_attachment_image_src( $custom_logo_id, 'full' );
					if ( $logo ) :
						?>
						<img src="<?php echo esc_url( $logo[0] ); ?>"
							 alt="<?php bloginfo( 'name' ); ?>"
							 width="<?php echo esc_attr( $logo[1] ); ?>"
							 height="<?php echo esc_attr( $logo[2] ); ?>">
					<?php endif; ?>
				</a>
			<?php else : ?>
				<h1 class="site-title">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
						<?php bloginfo( 'name' ); ?>
					</a>
				</h1>
				<?php
				$description = get_bloginfo( 'description', 'display' );
				if ( $description ) :
					?>
					<p class="site-description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<!-- Main Navigation -->
		<nav id="site-navigation" class="main-navigation" role="navigation" aria-label="<?php esc_attr_e( 'Primary Menu', 'starter-starter' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'menu_id'        => 'primary-menu',
				'container'      => false,
				'fallback_cb'    => false,
				'depth'          => 2,
			) );
			?>
		</nav>

		<!-- Header Actions -->
		<div class="header-actions">
			<!-- Search Toggle -->
			<button class="header-action-btn search-toggle" aria-label="<?php esc_attr_e( 'Toggle search', 'starter-starter' ); ?>">
				<?php echo starter_starter_icon( 'search', 22 ); ?>
			</button>

			<!-- Account Link -->
			<?php
			$account_url = '#';
			if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
				$account_url = wc_get_page_permalink( 'myaccount' );
			}
			?>
			<a href="<?php echo esc_url( $account_url ); ?>" class="header-action-btn" aria-label="<?php esc_attr_e( 'My Account', 'starter-starter' ); ?>">
				<?php echo starter_starter_icon( 'user', 22 ); ?>
			</a>

			<!-- Cart -->
			<?php if ( function_exists( 'WC' ) ) : ?>
				<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="header-action-btn" aria-label="<?php esc_attr_e( 'View cart', 'starter-starter' ); ?>">
					<?php echo starter_starter_icon( 'cart', 22 ); ?>
					<span class="cart-count"><?php echo esc_html( WC()->cart->get_cart_contents_count() ); ?></span>
				</a>
			<?php endif; ?>

			<!-- Mobile Menu Toggle -->
			<button class="menu-toggle" aria-label="<?php esc_attr_e( 'Toggle menu', 'starter-starter' ); ?>" aria-controls="mobile-menu" aria-expanded="false">
				<span></span>
				<span></span>
				<span></span>
			</button>
		</div>
	</div>

	<!-- Search Form Overlay -->
	<div class="header-search-form" id="header-search">
		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<input type="search" name="s" placeholder="<?php esc_attr_e( 'Search products...', 'starter-starter' ); ?>" value="<?php echo get_search_query(); ?>" autocomplete="off">
			<?php if ( function_exists( 'WC' ) ) : ?>
				<input type="hidden" name="post_type" value="product">
			<?php endif; ?>
			<button type="submit"><?php esc_html_e( 'Search', 'starter-starter' ); ?></button>
		</form>
	</div>
</header>

<!-- Mobile Navigation -->
<nav id="mobile-menu" class="mobile-navigation" role="navigation" aria-label="<?php esc_attr_e( 'Mobile Menu', 'starter-starter' ); ?>">
	<?php
	wp_nav_menu( array(
		'theme_location' => 'mobile',
		'menu_id'        => 'mobile-nav-menu',
		'container'      => false,
		'fallback_cb'    => function() {
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'menu_id'        => 'mobile-nav-fallback',
				'container'      => false,
				'fallback_cb'    => false,
			) );
		},
		'depth'          => 2,
	) );
	?>
</nav>

<div id="primary" class="site-content">

<?php
/**
 * The template for displaying 404 pages.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="content-area">
	<div class="container">
		<main class="main-content" role="main">
			<div class="error-404-content">
				<div class="error-code">404</div>
				<h1><?php esc_html_e( 'Page Not Found', 'starter-starter' ); ?></h1>
				<p><?php esc_html_e( 'Sorry, the page you are looking for doesn\'t exist or has been moved. Try searching for what you need.', 'starter-starter' ); ?></p>

				<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<input type="search" name="s" placeholder="<?php esc_attr_e( 'Search...', 'starter-starter' ); ?>" value="<?php echo get_search_query(); ?>">
					<button type="submit"><?php esc_html_e( 'Search', 'starter-starter' ); ?></button>
				</form>

				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-primary">
					<?php esc_html_e( 'Back to Homepage', 'starter-starter' ); ?>
				</a>

				<?php if ( function_exists( 'WC' ) ) : ?>
					<div style="margin-top: 1rem;">
						<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="btn btn-dark">
							<?php esc_html_e( 'Visit Shop', 'starter-starter' ); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</main>
	</div>
</div>

<?php
get_footer();

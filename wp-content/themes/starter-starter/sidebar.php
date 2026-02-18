<?php
/**
 * The sidebar template.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Determine which sidebar to show.
$sidebar_id = 'sidebar-blog';

if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() || is_product() ) ) {
	$sidebar_id = 'sidebar-shop';
}
?>

<aside id="secondary" class="sidebar" role="complementary">
	<?php if ( is_active_sidebar( $sidebar_id ) ) : ?>
		<?php dynamic_sidebar( $sidebar_id ); ?>
	<?php else : ?>
		<?php if ( 'sidebar-shop' === $sidebar_id ) : ?>
			<!-- Default Shop Sidebar -->
			<div class="widget">
				<h3 class="widget-title"><?php esc_html_e( 'Product Categories', 'starter-starter' ); ?></h3>
				<ul>
					<?php
					wp_list_categories( array(
						'taxonomy'   => 'product_cat',
						'title_li'   => '',
						'show_count' => true,
						'hide_empty' => true,
					) );
					?>
				</ul>
			</div>

			<div class="widget">
				<h3 class="widget-title"><?php esc_html_e( 'Filter by Price', 'starter-starter' ); ?></h3>
				<div class="price-slider">
					<input type="range" min="0" max="500" value="250" class="price-range" id="price-range">
					<div class="price-inputs">
						<span><?php echo function_exists( 'get_woocommerce_currency_symbol' ) ? esc_html( get_woocommerce_currency_symbol() ) : '$'; ?>0</span>
						<span><?php echo function_exists( 'get_woocommerce_currency_symbol' ) ? esc_html( get_woocommerce_currency_symbol() ) : '$'; ?>500</span>
					</div>
				</div>
			</div>

		<?php else : ?>
			<!-- Default Blog Sidebar -->
			<div class="widget">
				<h3 class="widget-title"><?php esc_html_e( 'Search', 'starter-starter' ); ?></h3>
				<?php get_search_form(); ?>
			</div>

			<div class="widget">
				<h3 class="widget-title"><?php esc_html_e( 'Categories', 'starter-starter' ); ?></h3>
				<ul>
					<?php
					wp_list_categories( array(
						'title_li'   => '',
						'show_count' => true,
					) );
					?>
				</ul>
			</div>

			<div class="widget">
				<h3 class="widget-title"><?php esc_html_e( 'Recent Posts', 'starter-starter' ); ?></h3>
				<ul>
					<?php
					$recent_posts = wp_get_recent_posts( array(
						'numberposts' => 5,
						'post_status' => 'publish',
					) );
					foreach ( $recent_posts as $post ) :
						?>
						<li>
							<a href="<?php echo esc_url( get_permalink( $post['ID'] ) ); ?>">
								<?php echo esc_html( $post['post_title'] ); ?>
							</a>
						</li>
					<?php endforeach; wp_reset_postdata(); ?>
				</ul>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</aside>

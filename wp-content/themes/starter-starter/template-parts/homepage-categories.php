<?php
/**
 * Homepage featured categories section.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Only show if WooCommerce is active.
if ( ! function_exists( 'WC' ) ) {
	return;
}

$product_categories = get_terms( array(
	'taxonomy'   => 'product_cat',
	'hide_empty' => false,
	'parent'     => 0,
	'number'     => 4,
	'exclude'    => get_option( 'default_product_cat' ),
) );

if ( empty( $product_categories ) || is_wp_error( $product_categories ) ) {
	return;
}
?>

<section id="featured-categories" class="featured-categories">
	<div class="container">
		<div class="section-title">
			<h2><?php esc_html_e( 'Shop by Category', 'starter-starter' ); ?></h2>
			<p><?php esc_html_e( 'Browse our carefully curated collections', 'starter-starter' ); ?></p>
		</div>

		<div class="categories-grid">
			<?php foreach ( $product_categories as $category ) : ?>
				<?php
				$thumbnail_id = get_term_meta( $category->term_id, 'thumbnail_id', true );
				$image_url    = $thumbnail_id ? wp_get_attachment_image_url( $thumbnail_id, 'starter-category' ) : '';
				$cat_link     = get_term_link( $category );
				?>
				<a href="<?php echo esc_url( $cat_link ); ?>" class="category-card">
					<?php if ( $image_url ) : ?>
						<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $category->name ); ?>" loading="lazy">
					<?php else : ?>
						<div style="width:100%;height:100%;background:linear-gradient(135deg, var(--color-primary-light) 0%, var(--color-primary) 100%);"></div>
					<?php endif; ?>
					<div class="category-card-overlay">
						<h3><?php echo esc_html( $category->name ); ?></h3>
						<span><?php
							printf(
								/* translators: %d: product count */
								esc_html( _n( '%d Product', '%d Products', $category->count, 'starter-starter' ) ),
								$category->count
							);
						?></span>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php
/**
 * Archive Product Template (Shop Page)
 *
 * Custom shop page with grid/list toggle, advanced sorting, and product count.
 * Overrides WooCommerce templates/archive-product.php.
 *
 * @package Starter_Starter
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

/**
 * Hook: woocommerce_before_main_content.
 */
do_action( 'woocommerce_before_main_content' );
?>

<header class="shop-header">
	<?php if ( apply_filters( 'woocommerce_show_page_title', true ) ) : ?>
		<h1 class="shop-header__title"><?php woocommerce_page_title(); ?></h1>
	<?php endif; ?>

	<?php
	/**
	 * Hook: woocommerce_archive_description.
	 */
	do_action( 'woocommerce_archive_description' );
	?>
</header>

<?php if ( woocommerce_product_loop() ) : ?>

	<div class="shop-toolbar">
		<div class="shop-toolbar__left">
			<div class="shop-toolbar__count">
				<?php woocommerce_result_count(); ?>
			</div>
		</div>

		<div class="shop-toolbar__right">
			<div class="shop-toolbar__sort">
				<?php woocommerce_catalog_ordering(); ?>
			</div>

			<div class="shop-toolbar__view">
				<button type="button" class="shop-toolbar__view-btn js-view-toggle is-active" data-view="grid" aria-label="<?php esc_attr_e( 'Grid view', 'starter-starter' ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
						<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
						<rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>
					</svg>
				</button>
				<button type="button" class="shop-toolbar__view-btn js-view-toggle" data-view="list" aria-label="<?php esc_attr_e( 'List view', 'starter-starter' ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
						<rect x="3" y="4" width="18" height="3"/><rect x="3" y="10.5" width="18" height="3"/>
						<rect x="3" y="17" width="18" height="3"/>
					</svg>
				</button>
			</div>
		</div>
	</div>

	<?php
	/**
	 * Hook: woocommerce_before_shop_loop.
	 */
	do_action( 'woocommerce_before_shop_loop' );

	woocommerce_product_loop_start();

	if ( wc_get_loop_prop( 'total' ) ) {
		while ( have_posts() ) {
			the_post();

			/**
			 * Hook: woocommerce_shop_loop.
			 */
			do_action( 'woocommerce_shop_loop' );

			wc_get_template_part( 'content', 'product' );
		}
	}

	woocommerce_product_loop_end();

	/**
	 * Hook: woocommerce_after_shop_loop.
	 */
	do_action( 'woocommerce_after_shop_loop' );
	?>

<?php else : ?>

	<div class="shop-empty">
		<?php
		/**
		 * Hook: woocommerce_no_products_found.
		 */
		do_action( 'woocommerce_no_products_found' );
		?>
	</div>

<?php endif; ?>

<?php
/**
 * Hook: woocommerce_after_main_content.
 */
do_action( 'woocommerce_after_main_content' );

get_footer( 'shop' );

<?php
/**
 * Homepage promotional banner section.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<section class="promo-banner">
	<div class="container">
		<div class="promo-content">
			<span class="promo-label"><?php esc_html_e( 'Limited Time Offer', 'starter-starter' ); ?></span>
			<h2><?php esc_html_e( 'Up to 40% Off Selected Items', 'starter-starter' ); ?></h2>
			<p><?php esc_html_e( 'Don\'t miss out on our exclusive deals. Shop premium quality at unbeatable prices.', 'starter-starter' ); ?></p>
			<?php if ( function_exists( 'WC' ) ) : ?>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="btn btn-primary btn-lg">
					<?php esc_html_e( 'Shop the Sale', 'starter-starter' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
/**
 * Homepage trust bar / features section.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<section class="trust-bar">
	<div class="container">
		<div class="trust-grid">
			<div class="trust-item">
				<div class="trust-icon">
					<?php echo starter_starter_icon( 'truck', 24 ); ?>
				</div>
				<div class="trust-text">
					<h4><?php esc_html_e( 'Free Shipping', 'starter-starter' ); ?></h4>
					<p><?php esc_html_e( 'On all orders over $50', 'starter-starter' ); ?></p>
				</div>
			</div>

			<div class="trust-item">
				<div class="trust-icon">
					<?php echo starter_starter_icon( 'shield', 24 ); ?>
				</div>
				<div class="trust-text">
					<h4><?php esc_html_e( 'Secure Payment', 'starter-starter' ); ?></h4>
					<p><?php esc_html_e( '100% secure transactions', 'starter-starter' ); ?></p>
				</div>
			</div>

			<div class="trust-item">
				<div class="trust-icon">
					<?php echo starter_starter_icon( 'refresh', 24 ); ?>
				</div>
				<div class="trust-text">
					<h4><?php esc_html_e( 'Easy Returns', 'starter-starter' ); ?></h4>
					<p><?php esc_html_e( '30-day return policy', 'starter-starter' ); ?></p>
				</div>
			</div>

			<div class="trust-item">
				<div class="trust-icon">
					<?php echo starter_starter_icon( 'headphones', 24 ); ?>
				</div>
				<div class="trust-text">
					<h4><?php esc_html_e( '24/7 Support', 'starter-starter' ); ?></h4>
					<p><?php esc_html_e( 'Dedicated customer care', 'starter-starter' ); ?></p>
				</div>
			</div>
		</div>
	</div>
</section>

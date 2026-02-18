<?php
/**
 * WooCommerce Main Template
 *
 * This template replaces the default WooCommerce page template,
 * providing a custom wrapper around WooCommerce content.
 *
 * @package Starter_Starter
 */

get_header(); ?>

<div class="woocommerce-wrapper">
	<?php starter_woocommerce_breadcrumbs(); ?>

	<?php woocommerce_content(); ?>
</div>

<?php get_footer();

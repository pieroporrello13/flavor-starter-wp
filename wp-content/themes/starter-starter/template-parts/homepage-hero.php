<?php
/**
 * Homepage hero section template part.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$hero_title     = get_theme_mod( 'hero_title', __( 'Discover Our Latest Collection', 'starter-starter' ) );
$hero_highlight = get_theme_mod( 'hero_highlight', __( 'Collection', 'starter-starter' ) );
$hero_text      = get_theme_mod( 'hero_text', __( 'Explore our curated selection of premium products crafted with quality and style in mind.', 'starter-starter' ) );
$hero_btn_text  = get_theme_mod( 'hero_btn_text', __( 'Shop Now', 'starter-starter' ) );
$hero_btn_url   = get_theme_mod( 'hero_btn_url', '#' );

// Replace the highlight word in the title with an accented span.
$title_display = $hero_title;
if ( $hero_highlight && strpos( $hero_title, $hero_highlight ) !== false ) {
	$title_display = str_replace( $hero_highlight, '<span>' . esc_html( $hero_highlight ) . '</span>', $hero_title );
}
?>

<section class="hero-section">
	<div class="container">
		<div class="hero-content">
			<h1><?php echo wp_kses( $title_display, array( 'span' => array() ) ); ?></h1>
			<p><?php echo esc_html( $hero_text ); ?></p>
			<div class="hero-buttons">
				<?php if ( $hero_btn_text ) : ?>
					<a href="<?php echo esc_url( $hero_btn_url ); ?>" class="btn btn-primary btn-lg">
						<?php echo esc_html( $hero_btn_text ); ?>
					</a>
				<?php endif; ?>
				<a href="#featured-categories" class="btn btn-outline btn-lg">
					<?php esc_html_e( 'Explore', 'starter-starter' ); ?>
				</a>
			</div>
		</div>
	</div>
</section>

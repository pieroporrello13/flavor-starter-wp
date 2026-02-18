<?php
/**
 * Template part for displaying posts in archive/blog layouts.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<article id="post-<?php the_ID(); ?>" <?php post_class( 'post-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="post-card-image">
			<a href="<?php the_permalink(); ?>">
				<?php the_post_thumbnail( 'medium_large' ); ?>
			</a>
		</div>
	<?php endif; ?>

	<div class="post-card-content">
		<div class="post-card-meta">
			<span><?php echo esc_html( get_the_date() ); ?></span>
			<?php
			$categories = get_the_category();
			if ( ! empty( $categories ) ) :
				?>
				<span><?php echo esc_html( $categories[0]->name ); ?></span>
			<?php endif; ?>
		</div>

		<h3 class="post-card-title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>

		<p class="post-card-excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>

		<a href="<?php the_permalink(); ?>" class="read-more">
			<?php esc_html_e( 'Read More', 'starter-starter' ); ?> &rarr;
		</a>
	</div>
</article>

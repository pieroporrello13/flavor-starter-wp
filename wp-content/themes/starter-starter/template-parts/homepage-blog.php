<?php
/**
 * Homepage latest blog posts section.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$recent_posts = new WP_Query( array(
	'posts_per_page'      => 3,
	'post_status'         => 'publish',
	'ignore_sticky_posts' => true,
) );

if ( ! $recent_posts->have_posts() ) {
	return;
}
?>

<section class="latest-posts">
	<div class="container">
		<div class="section-title">
			<h2><?php esc_html_e( 'Latest from the Blog', 'starter-starter' ); ?></h2>
			<p><?php esc_html_e( 'Tips, trends, and news from our team', 'starter-starter' ); ?></p>
		</div>

		<div class="posts-grid">
			<?php
			while ( $recent_posts->have_posts() ) :
				$recent_posts->the_post();
				?>
				<article class="post-card">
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
			<?php endwhile; ?>
		</div>
	</div>
</section>
<?php
wp_reset_postdata();

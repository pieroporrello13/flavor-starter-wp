<?php
/**
 * The main template file.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( is_front_page() && ! is_paged() ) :
	// Homepage layout.
	get_template_part( 'template-parts/homepage', 'hero' );
	get_template_part( 'template-parts/homepage', 'categories' );
	get_template_part( 'template-parts/homepage', 'products' );
	get_template_part( 'template-parts/homepage', 'promo' );
	get_template_part( 'template-parts/homepage', 'trust' );
	get_template_part( 'template-parts/homepage', 'blog' );
else :
	// Blog archive layout.
	?>
	<div class="content-area has-sidebar">
		<div class="container">
			<main class="main-content" role="main">
				<?php if ( have_posts() ) : ?>

					<?php if ( is_search() ) : ?>
						<header class="page-header">
							<h1 class="entry-title">
								<?php
								printf(
									/* translators: %s: search query */
									esc_html__( 'Search Results for: %s', 'starter-starter' ),
									'<span>' . get_search_query() . '</span>'
								);
								?>
							</h1>
						</header>
					<?php elseif ( is_archive() ) : ?>
						<header class="page-header">
							<?php
							the_archive_title( '<h1 class="entry-title">', '</h1>' );
							the_archive_description( '<div class="archive-description">', '</div>' );
							?>
						</header>
					<?php endif; ?>

					<div class="posts-grid">
						<?php
						while ( have_posts() ) :
							the_post();
							get_template_part( 'template-parts/content', get_post_type() );
						endwhile;
						?>
					</div>

					<?php
					the_posts_pagination( array(
						'mid_size'  => 2,
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
					) );
					?>

				<?php else : ?>

					<div class="no-results">
						<h2><?php esc_html_e( 'Nothing Found', 'starter-starter' ); ?></h2>
						<p><?php esc_html_e( 'It seems we can&rsquo;t find what you&rsquo;re looking for. Try a search?', 'starter-starter' ); ?></p>
						<?php get_search_form(); ?>
					</div>

				<?php endif; ?>
			</main>

			<?php get_sidebar(); ?>
		</div>
	</div>
	<?php
endif;

get_footer();

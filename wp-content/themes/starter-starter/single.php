<?php
/**
 * The template for displaying single posts.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="content-area has-sidebar">
	<div class="container">
		<main class="main-content" role="main">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
					<header class="entry-header">
						<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>

						<div class="entry-meta">
							<?php starter_starter_posted_on(); ?>
							<?php starter_starter_posted_by(); ?>
							<?php starter_starter_category_list(); ?>
						</div>
					</header>

					<?php if ( has_post_thumbnail() ) : ?>
						<div class="entry-thumbnail" style="margin-bottom: 2rem; border-radius: var(--radius-lg); overflow: hidden;">
							<?php the_post_thumbnail( 'large' ); ?>
						</div>
					<?php endif; ?>

					<div class="entry-content">
						<?php
						the_content();

						wp_link_pages( array(
							'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'starter-starter' ),
							'after'  => '</div>',
						) );
						?>
					</div>

					<footer class="entry-footer">
						<?php starter_starter_entry_footer(); ?>
					</footer>
				</article>

				<?php
				// Post navigation.
				the_post_navigation( array(
					'prev_text' => '<span class="nav-subtitle">' . esc_html__( 'Previous:', 'starter-starter' ) . '</span> <span class="nav-title">%title</span>',
					'next_text' => '<span class="nav-subtitle">' . esc_html__( 'Next:', 'starter-starter' ) . '</span> <span class="nav-title">%title</span>',
				) );

				// Comments.
				if ( comments_open() || get_comments_number() ) :
					comments_template();
				endif;

			endwhile;
			?>
		</main>

		<?php get_sidebar(); ?>
	</div>
</div>

<?php
get_footer();

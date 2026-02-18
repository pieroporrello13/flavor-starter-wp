<?php
/**
 * The footer for the theme.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
</div><!-- #primary .site-content -->

<!-- Newsletter Section -->
<section class="newsletter-section">
	<div class="container">
		<div class="newsletter-inner">
			<h3><?php esc_html_e( 'Stay in the Loop', 'starter-starter' ); ?></h3>
			<p><?php esc_html_e( 'Subscribe to our newsletter and be the first to know about new arrivals, exclusive offers, and style tips.', 'starter-starter' ); ?></p>
			<form class="newsletter-form" action="#" method="post">
				<input type="email" name="newsletter_email" placeholder="<?php esc_attr_e( 'Enter your email address', 'starter-starter' ); ?>" required>
				<button type="submit"><?php esc_html_e( 'Subscribe', 'starter-starter' ); ?></button>
			</form>
		</div>
	</div>
</section>

<!-- Site Footer -->
<footer id="colophon" class="site-footer" role="contentinfo">
	<div class="footer-main">
		<div class="container">
			<div class="footer-grid">
				<!-- Footer Column 1 - About -->
				<div class="footer-column">
					<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
						<?php dynamic_sidebar( 'footer-1' ); ?>
					<?php else : ?>
						<h4><?php bloginfo( 'name' ); ?></h4>
						<p><?php echo esc_html( get_theme_mod( 'footer_about', __( 'We offer premium quality products with exceptional customer service. Your satisfaction is our priority.', 'starter-starter' ) ) ); ?></p>
						<?php starter_starter_social_links( 'footer-social' ); ?>
					<?php endif; ?>
				</div>

				<!-- Footer Column 2 -->
				<div class="footer-column">
					<?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
						<?php dynamic_sidebar( 'footer-2' ); ?>
					<?php else : ?>
						<h4><?php esc_html_e( 'Quick Links', 'starter-starter' ); ?></h4>
						<?php
						wp_nav_menu( array(
							'theme_location' => 'footer',
							'container'      => false,
							'fallback_cb'    => false,
							'depth'          => 1,
						) );
						?>
					<?php endif; ?>
				</div>

				<!-- Footer Column 3 -->
				<div class="footer-column">
					<?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
						<?php dynamic_sidebar( 'footer-3' ); ?>
					<?php else : ?>
						<h4><?php esc_html_e( 'Customer Service', 'starter-starter' ); ?></h4>
						<ul>
							<li><a href="#"><?php esc_html_e( 'Shipping & Returns', 'starter-starter' ); ?></a></li>
							<li><a href="#"><?php esc_html_e( 'FAQ', 'starter-starter' ); ?></a></li>
							<li><a href="#"><?php esc_html_e( 'Size Guide', 'starter-starter' ); ?></a></li>
							<li><a href="#"><?php esc_html_e( 'Track Your Order', 'starter-starter' ); ?></a></li>
							<li><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Privacy Policy', 'starter-starter' ); ?></a></li>
						</ul>
					<?php endif; ?>
				</div>

				<!-- Footer Column 4 - Contact -->
				<div class="footer-column">
					<?php if ( is_active_sidebar( 'footer-4' ) ) : ?>
						<?php dynamic_sidebar( 'footer-4' ); ?>
					<?php else : ?>
						<h4><?php esc_html_e( 'Contact Us', 'starter-starter' ); ?></h4>
						<?php
						$address = get_theme_mod( 'contact_address', '123 Commerce Street, New York, NY 10001' );
						$phone   = get_theme_mod( 'contact_phone', '+1 (555) 123-4567' );
						$email   = get_theme_mod( 'contact_email', 'info@starter.dev' );
						?>
						<?php if ( $address ) : ?>
							<div class="footer-contact-item">
								<?php echo starter_starter_icon( 'map-pin', 16 ); ?>
								<span><?php echo esc_html( $address ); ?></span>
							</div>
						<?php endif; ?>
						<?php if ( $phone ) : ?>
							<div class="footer-contact-item">
								<?php echo starter_starter_icon( 'phone', 16 ); ?>
								<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a>
							</div>
						<?php endif; ?>
						<?php if ( $email ) : ?>
							<div class="footer-contact-item">
								<?php echo starter_starter_icon( 'mail', 16 ); ?>
								<a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<!-- Footer Bottom -->
	<div class="footer-bottom">
		<div class="container">
			<div class="footer-copyright">
				<?php
				$copyright = get_theme_mod( 'footer_copyright', '' );
				if ( $copyright ) {
					echo esc_html( $copyright );
				} else {
					printf(
						/* translators: 1: Current year, 2: Site name */
						esc_html__( '&copy; %1$s %2$s. All rights reserved.', 'starter-starter' ),
						date_i18n( 'Y' ),
						get_bloginfo( 'name' )
					);
				}
				?>
			</div>
			<div class="footer-payment">
				<span style="font-size: 12px; color: var(--color-gray-500); margin-right: 4px;"><?php esc_html_e( 'Secure payments:', 'starter-starter' ); ?></span>
				<svg width="38" height="24" viewBox="0 0 38 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="38" height="24" rx="4" fill="#1A1F71"/><text x="19" y="15" text-anchor="middle" fill="white" font-size="8" font-weight="bold">VISA</text></svg>
				<svg width="38" height="24" viewBox="0 0 38 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="38" height="24" rx="4" fill="#252525"/><circle cx="15" cy="12" r="7" fill="#EB001B"/><circle cx="23" cy="12" r="7" fill="#F79E1B"/><path d="M19 7.13a7 7 0 0 1 0 9.74 7 7 0 0 1 0-9.74z" fill="#FF5F00"/></svg>
				<svg width="38" height="24" viewBox="0 0 38 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="38" height="24" rx="4" fill="#016FD0"/><text x="19" y="15" text-anchor="middle" fill="white" font-size="6" font-weight="bold">AMEX</text></svg>
				<svg width="38" height="24" viewBox="0 0 38 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="38" height="24" rx="4" fill="#003087"/><text x="19" y="15" text-anchor="middle" fill="#009CDE" font-size="7" font-weight="bold">PayPal</text></svg>
			</div>
		</div>
	</div>
</footer>

<!-- Back to Top Button -->
<button class="back-to-top" id="back-to-top" aria-label="<?php esc_attr_e( 'Back to top', 'starter-starter' ); ?>">
	<?php echo starter_starter_icon( 'arrow-up', 20 ); ?>
</button>

<?php wp_footer(); ?>
</body>
</html>

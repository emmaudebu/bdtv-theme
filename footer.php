<?php
/**
 * Site footer.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$tagline = get_bloginfo( 'description' ) ?: __( 'Built for the people who move money, make policy and build companies in Nigeria.', 'bdtv' );
$labels  = bdtv_social_labels();
?>
	</div>
</main>

<footer class="site-footer" data-theme="dark">
	<div class="shell site-footer__inner">
		<div class="site-footer__brand">
			<?php bdtv_logo( 'site-footer__logo' ); ?>
			<p><?php echo esc_html( $tagline ); ?></p>
		</div>

		<nav class="site-footer__links" aria-label="<?php esc_attr_e( 'Footer', 'bdtv' ); ?>">
			<?php if ( has_nav_menu( 'footer' ) ) : ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'items_wrap'     => '%3$s',
						'depth'          => 1,
						'link_class'     => 'site-footer__link',
					)
				);
				?>
			<?php else : ?>
				<?php foreach ( bdtv_footer_items() as list( $url, $label ) ) : ?>
					<a class="site-footer__link" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			<?php endif; ?>
			<span class="site-footer__divider" aria-hidden="true">|</span>
			<?php foreach ( bdtv_social_links() as $network => $url ) : ?>
				<a class="site-footer__social" href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank"><?php echo esc_html( $labels[ $network ] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</div>
	<div class="shell site-footer__legal">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>

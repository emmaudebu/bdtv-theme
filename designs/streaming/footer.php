<?php
/**
 * Premium Streaming footer.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$tagline = get_bloginfo( 'description' ) ?: __( 'Built for the people who move money, make policy and build companies in Nigeria.', 'bdtv' );
$labels  = bdtv_social_labels();
?>
<footer class="sx-footer" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>">
	<div class="shell sx-footer__inner">
		<div class="sx-footer__brand">
			<?php bdtv_logo( 'sx-footer__logo' ); ?>
			<p><?php echo esc_html( $tagline ); ?></p>
			<a class="btn btn-primary btn-sm rounded-full" href="<?php echo esc_url( home_url( '/#live-stage' ) ); ?>"><span class="sx-live__dot" aria-hidden="true"></span><?php esc_html_e( 'Watch Live', 'bdtv' ); ?></a>
		</div>

		<nav class="sx-footer__col" aria-label="<?php esc_attr_e( 'Explore', 'bdtv' ); ?>">
			<details class="fold" open data-bdtv-fold>
				<summary><h2><?php esc_html_e( 'Explore', 'bdtv' ); ?></h2></summary>
				<div class="sx-footer__links">
					<?php foreach ( bdtv_footer_items() as list( $url, $label ) ) : ?>
						<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</div>
			</details>
		</nav>

		<nav class="sx-footer__col" aria-label="<?php esc_attr_e( 'Flagship shows', 'bdtv' ); ?>">
			<details class="fold" open data-bdtv-fold>
				<summary><h2><?php esc_html_e( 'Flagship Shows', 'bdtv' ); ?></h2></summary>
				<div class="sx-footer__links">
					<?php foreach ( bdtv_get_programmes( true ) as $programme ) : ?>
						<a href="<?php echo esc_url( get_permalink( $programme ) ); ?>"><?php echo esc_html( get_the_title( $programme ) ); ?></a>
					<?php endforeach; ?>
				</div>
			</details>
		</nav>

		<nav class="sx-footer__col" aria-label="<?php esc_attr_e( 'Follow BDTV', 'bdtv' ); ?>">
			<details class="fold" open data-bdtv-fold>
				<summary><h2><?php esc_html_e( 'Follow', 'bdtv' ); ?></h2></summary>
				<div class="sx-footer__links">
					<?php foreach ( bdtv_social_links() as $network => $url ) : ?>
						<a href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank"><?php echo esc_html( $labels[ $network ] ); ?></a>
					<?php endforeach; ?>
				</div>
			</details>
		</nav>
	</div>
	<div class="shell sx-footer__legal">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></p>
	</div>
</footer>

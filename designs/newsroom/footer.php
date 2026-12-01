<?php
/**
 * Financial Newsroom footer: every programme, site links and socials.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$tagline = get_bloginfo( 'description' ) ?: __( 'Built for the people who move money, make policy and build companies in Nigeria.', 'bdtv' );
$labels  = bdtv_social_labels();
?>
<footer class="nx-footer" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>">
	<div class="shell">
		<div class="nx-footer__top">
			<?php bdtv_logo( 'nx-footer__logo' ); ?>
			<p><?php echo esc_html( $tagline ); ?></p>
		</div>

		<div class="nx-footer__grid">
			<nav class="nx-footer__col nx-footer__col--wide" aria-label="<?php esc_attr_e( 'Programmes', 'bdtv' ); ?>">
				<details class="fold" open data-bdtv-fold>
					<summary><h2><?php esc_html_e( 'Programmes', 'bdtv' ); ?></h2></summary>
					<ul>
						<?php foreach ( bdtv_get_programmes() as $programme ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $programme ) ); ?>"><?php echo esc_html( get_the_title( $programme ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</details>
			</nav>

			<nav class="nx-footer__col" aria-label="<?php esc_attr_e( 'BusinessDay TV', 'bdtv' ); ?>">
				<details class="fold" open data-bdtv-fold>
					<summary><h2><?php esc_html_e( 'BusinessDay TV', 'bdtv' ); ?></h2></summary>
					<ul>
						<?php foreach ( bdtv_footer_items() as list( $url, $label ) ) : ?>
							<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</details>
			</nav>

			<nav class="nx-footer__col" aria-label="<?php esc_attr_e( 'Follow BDTV', 'bdtv' ); ?>">
				<details class="fold" open data-bdtv-fold>
					<summary><h2><?php esc_html_e( 'Follow', 'bdtv' ); ?></h2></summary>
					<ul>
						<?php foreach ( bdtv_social_links() as $network => $url ) : ?>
							<li><a href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank"><?php echo esc_html( $labels[ $network ] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</details>
			</nav>
		</div>

		<p class="nx-footer__legal">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'All rights reserved.', 'bdtv' ); ?></p>
	</div>
</footer>

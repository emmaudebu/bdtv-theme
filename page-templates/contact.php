<?php
/**
 * Template Name: Contact
 *
 * Contact cards (email, phone, office) from Settings → BDTV, then the
 * form beside a map and social links. Page content, if any, follows.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$details = bdtv_contact_details();
	$address = trim( preg_replace( '/\s+/', ' ', $details['address'] ) );
	$labels  = bdtv_social_labels();
	?>
	<header class="page-head contact-head">
		<span class="eyebrow"><?php esc_html_e( 'Get in touch', 'bdtv' ); ?></span>
		<h1 class="t-display"><?php the_title(); ?></h1>
		<?php if ( has_excerpt() ) : ?>
			<p class="page-head__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<?php endif; ?>
	</header>

	<section class="contact-cards" aria-label="<?php esc_attr_e( 'Contact details', 'bdtv' ); ?>">
		<?php if ( $details['email'] ) : ?>
			<div class="contact-card">
				<span class="contact-card__icon"><?php echo bdtv_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="eyebrow"><?php esc_html_e( 'Email us', 'bdtv' ); ?></span>
				<a class="contact-card__value" href="<?php echo esc_url( 'mailto:' . $details['email'] ); ?>"><?php echo esc_html( $details['email'] ); ?></a>
			</div>
		<?php endif; ?>
		<?php if ( $details['phone'] ) : ?>
			<div class="contact-card">
				<span class="contact-card__icon"><?php echo bdtv_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="eyebrow"><?php esc_html_e( 'Call us', 'bdtv' ); ?></span>
				<a class="contact-card__value" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $details['phone'] ) ); ?>"><?php echo esc_html( $details['phone'] ); ?></a>
			</div>
		<?php endif; ?>
		<?php if ( $address ) : ?>
			<div class="contact-card">
				<span class="contact-card__icon"><?php echo bdtv_icon( 'place' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="eyebrow"><?php esc_html_e( 'Visit us', 'bdtv' ); ?></span>
				<address class="contact-card__value contact-card__value--address"><?php echo esc_html( $address ); ?></address>
				<a class="link-arrow" href="<?php echo esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address ) ); ?>" rel="noopener" target="_blank"><?php esc_html_e( 'Get directions', 'bdtv' ); ?><?php echo bdtv_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</div>
		<?php endif; ?>
	</section>

	<div class="contact-main">
		<section class="panel panel--roomy contact-form" aria-labelledby="form-heading">
			<div>
				<span class="eyebrow"><?php esc_html_e( 'Message the team', 'bdtv' ); ?></span>
				<h2 class="t-headline-md" id="form-heading"><?php esc_html_e( 'Send a Message', 'bdtv' ); ?></h2>
			</div>
			<?php bdtv_contact_form(); ?>
		</section>

		<aside class="contact-aside" aria-label="<?php esc_attr_e( 'Find us', 'bdtv' ); ?>">
			<?php if ( $address ) : ?>
				<figure class="contact-map">
					<iframe loading="lazy" src="<?php echo esc_url( 'https://maps.google.com/maps?q=' . rawurlencode( $address ) . '&t=m&z=15&output=embed' ); ?>" title="<?php echo esc_attr( sprintf( /* translators: %s: address. */ __( 'Map: %s', 'bdtv' ), $address ) ); ?>"></iframe>
					<figcaption><?php echo bdtv_icon( 'place' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $address ); ?></figcaption>
				</figure>
			<?php endif; ?>

			<div class="panel contact-follow">
				<span class="eyebrow"><?php esc_html_e( 'Follow BDTV', 'bdtv' ); ?></span>
				<div class="contact-follow__links">
					<?php foreach ( bdtv_social_links() as $network => $url ) : ?>
						<a class="btn btn-sm btn-outline" href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank"><?php echo esc_html( $labels[ $network ] ); ?></a>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ( '' !== trim( get_the_content() ) ) : ?>
				<div class="prose prose--aside"><?php the_content(); ?></div>
			<?php endif; ?>
		</aside>
	</div>
	<?php
endwhile;

get_footer();

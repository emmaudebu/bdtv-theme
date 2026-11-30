<?php
/**
 * Template Name: Programmes
 *
 * The lineup: flagship shows, the weekly schedule, then every programme.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

$programmes = bdtv_get_programmes();
$flagships  = array_slice(
	array_filter(
		$programmes,
		function ( $page ) {
			return (bool) get_post_meta( $page->ID, '_bdtv_featured', true );
		}
	),
	0,
	3
);
$lede = has_excerpt() ? get_the_excerpt() : __( 'From morning briefings to deep-dive documentaries, BDTV’s programming is built for the people who move money, make policy and build companies in Nigeria.', 'bdtv' );
?>

<header class="page-head">
	<span class="eyebrow"><?php esc_html_e( 'The Lineup', 'bdtv' ); ?></span>
	<h1 class="t-display"><?php esc_html_e( 'Every show. Every story.', 'bdtv' ); ?></h1>
	<p class="page-head__lede"><?php echo esc_html( $lede ); ?></p>
</header>

<?php if ( $flagships ) : ?>
	<section class="grid-3 grid-3--wide" aria-label="<?php esc_attr_e( 'Flagship programmes', 'bdtv' ); ?>">
		<?php foreach ( array_values( $flagships ) as $i => $programme ) : ?>
			<?php get_template_part( 'template-parts/programme-card', null, array( 'programme' => $programme, 'variant' => 'show', 'lead' => 0 === $i ) ); ?>
		<?php endforeach; ?>
	</section>
<?php endif; ?>

<?php if ( bdtv_has_schedule() ) : ?>
	<section class="section" aria-labelledby="schedule-heading">
		<div class="section-head section-head--plain">
			<div class="section-head__text">
				<span class="eyebrow"><?php esc_html_e( 'Broadcast Guide', 'bdtv' ); ?></span>
				<h2 class="t-headline-lg" id="schedule-heading"><?php esc_html_e( 'Daily Broadcast Schedule', 'bdtv' ); ?></h2>
			</div>
		</div>
		<?php get_template_part( 'template-parts/schedule' ); ?>
	</section>
<?php endif; ?>

<section class="section" aria-labelledby="all-shows-heading">
	<?php
	bdtv_section_head(
		array(
			'eyebrow' => __( 'Programmes', 'bdtv' ),
			'title'   => __( 'All Shows', 'bdtv' ),
			'id'      => 'all-shows-heading',
		)
	);
	?>
	<div class="grid-3">
		<?php foreach ( $programmes as $programme ) : ?>
			<?php get_template_part( 'template-parts/programme-card', null, array( 'programme' => $programme ) ); ?>
		<?php endforeach; ?>
	</div>
</section>

<?php
get_footer();

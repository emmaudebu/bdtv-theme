<?php
/**
 * The Shorts page (/shorts/): every Short, newest first, opening in the
 * Shorts viewer. ?v=ID opens that Short straight away.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

$shorts = bdtv_get_shorts();
$open   = sanitize_text_field( wp_unslash( $_GET['v'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$open   = isset( bdtv_short_ids()[ $open ] ) ? $open : '';
?>

<?php if ( $shorts ) : ?>
	<?php
	$popular = $shorts;
	usort(
		$popular,
		function ( $a, $b ) {
			return $b['views'] <=> $a['views'];
		}
	);
	get_template_part( 'template-parts/shorts-hero', null, array( 'shorts' => array_slice( $popular, 0, 9 ) ) );
	?>

	<section class="section" aria-labelledby="all-shorts-heading">
		<?php
		bdtv_section_head(
			array(
				'eyebrow' => __( 'Newest first', 'bdtv' ),
				/* translators: %s: number of Shorts. */
				'title'   => sprintf( __( 'All Shorts · %s', 'bdtv' ), number_format_i18n( count( $shorts ) ) ),
				'id'      => 'all-shorts-heading',
			)
		);
		?>
		<ul class="shorts-grid" data-bdtv-shorts<?php echo $open ? ' data-bdtv-shorts-open="' . esc_attr( $open ) . '"' : ''; ?>>
			<?php foreach ( $shorts as $short ) : ?>
				<li><?php get_template_part( 'template-parts/short-card', null, array( 'video' => $short ) ); ?></li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php else : ?>
	<header class="page-head">
		<span class="eyebrow"><?php esc_html_e( 'The news in a minute', 'bdtv' ); ?></span>
		<h1 class="t-display"><?php esc_html_e( 'BDTV Shorts', 'bdtv' ); ?></h1>
	</header>
	<p class="muted"><?php esc_html_e( 'No Shorts yet. Check back soon.', 'bdtv' ); ?></p>
<?php endif; ?>

<?php
get_footer();

<?php
/**
 * The Shorts page (/shorts/): the most-watched Shorts in the hero, then
 * every Short, newest first, twelve at a time with Load more. All open in
 * the Shorts viewer; ?v=ID opens that Short straight away.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

$shorts = bdtv_get_shorts();
$open   = sanitize_text_field( wp_unslash( $_GET['v'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$open   = isset( bdtv_short_ids()[ $open ] ) ? $open : '';
$batch  = 12;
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
	get_template_part(
		'template-parts/shorts-hero',
		null,
		array(
			'shorts' => array_slice( $popular, 0, 9 ),
			'total'  => count( $shorts ),
			'views'  => array_sum( wp_list_pluck( $shorts, 'views' ) ),
		)
	);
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
			<?php foreach ( $shorts as $i => $short ) : ?>
				<?php // Later batches wait for Load more; they still step through in the viewer. ?>
				<li<?php echo $i >= $batch ? ' hidden' : ''; ?>><?php get_template_part( 'template-parts/short-card', null, array( 'video' => $short ) ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( count( $shorts ) > $batch ) : ?>
			<noscript><style>.shorts-grid > li[hidden] { display: block; } .shorts-more { display: none; }</style></noscript>
			<div class="shorts-more" data-bdtv-more="<?php echo esc_attr( (string) $batch ); ?>">
				<p class="shorts-more__status">
					<?php
					printf(
						/* translators: 1: Shorts shown, 2: all Shorts. */
						esc_html__( 'Showing %1$s of %2$s Shorts', 'bdtv' ),
						'<b data-more-shown>' . esc_html( number_format_i18n( $batch ) ) . '</b>',
						'<b>' . esc_html( number_format_i18n( count( $shorts ) ) ) . '</b>'
					);
					?>
				</p>
				<span class="shorts-more__bar" aria-hidden="true"><span data-more-bar style="width: <?php echo esc_attr( number_format( $batch / count( $shorts ) * 100, 2, '.', '' ) ); ?>%"></span></span>
				<button class="btn rounded-full shorts-more__btn" type="button" data-more-btn>
					<?php esc_html_e( 'Load more Shorts', 'bdtv' ); ?><?php echo bdtv_icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			</div>
		<?php endif; ?>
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

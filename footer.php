<?php
/**
 * Close the page and print the current design's footer.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;
?>
<?php if ( ! is_front_page() ) : ?>
	</div>
<?php endif; ?>
</main>

<?php bdtv_design_part( 'footer' ); ?>

<?php wp_footer(); ?>
</body>
</html>

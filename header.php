<?php
/**
 * Document head and the current design's masthead.
 *
 * The homepage lays out its own full-width sections; other pages get
 * the centred content column.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="<?php echo 'newsroom' === bdtv_design() ? '#111111' : '#0c0c11'; ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'bdtv' ); ?></a>

<?php bdtv_design_part( 'masthead' ); ?>

<main id="main" class="site-main">
<?php if ( ! is_front_page() ) : ?>
	<div class="shell site-content">
<?php endif; ?>

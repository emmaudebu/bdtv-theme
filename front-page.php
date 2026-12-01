<?php
/**
 * Homepage: each design lays out its own (designs/{design}/home.php).
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();
bdtv_design_part( 'home' );
get_footer();

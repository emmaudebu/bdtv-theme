<?php
/**
 * BDTV theme bootstrap.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

define( 'BDTV_VERSION', '3.21.0' );
define( 'BDTV_DIR', get_template_directory() );
define( 'BDTV_URI', get_template_directory_uri() );

require BDTV_DIR . '/inc/cache.php';
require BDTV_DIR . '/inc/security.php';
require BDTV_DIR . '/inc/settings.php';
require BDTV_DIR . '/inc/designs.php';
require BDTV_DIR . '/inc/setup.php';
require BDTV_DIR . '/inc/icons.php';
require BDTV_DIR . '/inc/youtube.php';
require BDTV_DIR . '/inc/shorts.php';
require BDTV_DIR . '/inc/markets.php';
require BDTV_DIR . '/inc/schedule.php';
require BDTV_DIR . '/inc/festive.php';
require BDTV_DIR . '/inc/programmes.php';
require BDTV_DIR . '/inc/viewers.php';
require BDTV_DIR . '/inc/contact.php';
require BDTV_DIR . '/inc/template-tags.php';
require BDTV_DIR . '/inc/articles.php';
require BDTV_DIR . '/inc/install.php';
require BDTV_DIR . '/inc/admin.php';
require BDTV_DIR . '/inc/admin-skin.php';

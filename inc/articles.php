<?php
/**
 * Articles (Insights posts): share links, initials avatars, the comment
 * layout and the article sidebar's widget area.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

/**
 * Share links for a post.
 *
 * @param int|WP_Post|null $post Post.
 * @return array<string,array{0:string,1:string}> Network => { label, URL }.
 */
function bdtv_share_links( $post = null ) {
	$url   = rawurlencode( get_permalink( $post ) );
	$title = rawurlencode( wp_strip_all_tags( get_the_title( $post ) ) );
	return array(
		'x'        => array( 'X', "https://twitter.com/intent/tweet?url=$url&text=$title" ),
		'linkedin' => array( 'LinkedIn', "https://www.linkedin.com/sharing/share-offsite/?url=$url" ),
		'facebook' => array( 'Facebook', "https://www.facebook.com/sharer/sharer.php?u=$url" ),
		'whatsapp' => array( 'WhatsApp', "https://wa.me/?text=$title%20$url" ),
	);
}

/**
 * Print share buttons: the networks, then Copy link.
 *
 * @param string $class Extra class, e.g. share--rail.
 */
function bdtv_share_buttons( $class = '' ) {
	?>
	<div class="share <?php echo esc_attr( $class ); ?>">
		<?php foreach ( bdtv_share_links() as $network => list( $label, $url ) ) : ?>
			<?php /* translators: %s: network, e.g. LinkedIn. */ ?>
			<a class="share__btn share__btn--<?php echo esc_attr( $network ); ?>" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( __( 'Share on %s', 'bdtv' ), $label ) ); ?>"><?php echo bdtv_icon( $network ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<?php endforeach; ?>
		<button class="share__btn" type="button" data-bdtv-copy="<?php echo esc_url( get_permalink() ); ?>" aria-label="<?php esc_attr_e( 'Copy link', 'bdtv' ); ?>"><?php echo bdtv_icon( 'link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
	<?php
}

/**
 * An initials avatar, tinted by the name (no Gravatar requests).
 *
 * @param string $name  Name.
 * @param string $class Extra class.
 * @return string
 */
function bdtv_avatar( $name, $class = '' ) {
	$hue = hexdec( substr( md5( strtolower( trim( $name ) ) ), 0, 4 ) ) % 360;
	return sprintf(
		'<span class="avatar-initials %s" style="--hue: %d" aria-hidden="true">%s</span>',
		esc_attr( $class ),
		$hue,
		esc_html( bdtv_initials( $name ) ?: '?' )
	);
}

/**
 * One comment (wp_list_comments callback). WordPress closes the <li>.
 *
 * @param WP_Comment $comment Comment.
 * @param array      $args    List arguments.
 * @param int        $depth   Nesting depth.
 */
function bdtv_comment( $comment, $args, $depth ) {
	$name      = get_comment_author( $comment );
	$by_author = $comment->user_id && (int) $comment->user_id === (int) get_post_field( 'post_author', $comment->comment_post_ID );
	?>
	<li id="comment-<?php comment_ID(); ?>" <?php comment_class( $by_author ? 'is-author' : '', $comment ); ?>>
		<article class="comment__card">
			<?php echo bdtv_avatar( $name, 'comment__avatar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="comment__main">
				<header class="comment__head">
					<span class="comment__name"><?php echo esc_html( $name ); ?></span>
					<?php if ( $by_author ) : ?>
						<span class="comment__badge"><?php esc_html_e( 'Author', 'bdtv' ); ?></span>
					<?php endif; ?>
					<a class="comment__time" href="<?php echo esc_url( get_comment_link( $comment ) ); ?>">
						<time datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>"><?php echo esc_html( bdtv_time_ago( get_comment_date( 'c', $comment ) ) ); ?></time>
					</a>
				</header>
				<?php if ( '0' === $comment->comment_approved ) : ?>
					<p class="comment__pending"><?php esc_html_e( 'Your comment is awaiting moderation.', 'bdtv' ); ?></p>
				<?php endif; ?>
				<div class="comment__text"><?php comment_text( $comment ); ?></div>
				<?php
				comment_reply_link(
					array_merge(
						$args,
						array(
							'depth'      => $depth,
							'max_depth'  => $args['max_depth'],
							'reply_text' => bdtv_icon( 'reply' ) . esc_html__( 'Reply', 'bdtv' ),
							'before'     => '<div class="comment__actions">',
							'after'      => '</div>',
						)
					),
					$comment
				);
				?>
			</div>
		</article>
	<?php
}

// Threaded replies move the form under the comment being answered.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_singular( 'post' ) && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

// Extra sidebar items (Appearance → Widgets) go under the built-in ones.
add_action(
	'widgets_init',
	function () {
		register_sidebar(
			array(
				'name'          => __( 'Article sidebar', 'bdtv' ),
				'id'            => 'article',
				'description'   => __( 'Shown under the built-in panels beside every Insights article.', 'bdtv' ),
				'before_widget' => '<section id="%1$s" class="side-card widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="side-card__title">',
				'after_title'   => '</h2>',
			)
		);
	}
);

<?php
/**
 * Comments: the conversation, threaded, then the form to join it.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}

$count = (int) get_comments_number();
?>
<section class="comments" id="comments" aria-labelledby="comments-title">
	<header class="comments__head">
		<span class="comments__icon" aria-hidden="true"><?php echo bdtv_icon( 'comment' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<div>
			<h2 class="comments__title" id="comments-title">
				<?php
				echo esc_html(
					$count
						/* translators: %s: number of comments. */
						? sprintf( _n( '%s comment', '%s comments', $count, 'bdtv' ), number_format_i18n( $count ) )
						: __( 'Join the conversation', 'bdtv' )
				);
				?>
			</h2>
			<p class="comments__sub">
				<?php echo esc_html( $count ? __( 'What readers are saying about this story.', 'bdtv' ) : __( 'Be the first to share your view on this story.', 'bdtv' ) ); ?>
			</p>
		</div>
	</header>

	<?php if ( have_comments() ) : ?>
		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'    => 'ol',
					'callback' => 'bdtv_comment',
				)
			);
			?>
		</ol>
		<?php
		the_comments_navigation(
			array(
				'prev_text' => __( 'Older comments', 'bdtv' ),
				'next_text' => __( 'Newer comments', 'bdtv' ),
			)
		);
		?>
	<?php endif; ?>

	<?php if ( comments_open() ) : ?>
		<?php
		$commenter = wp_get_current_commenter();
		$required  = get_option( 'require_name_email' );
		$req       = $required ? ' required' : '';
		comment_form(
			array(
				'class_container'      => 'comment-respond',
				'class_form'           => 'comment-form',
				'title_reply'          => __( 'Leave a comment', 'bdtv' ),
				/* translators: %s: name of the person being answered. */
				'title_reply_to'       => __( 'Reply to %s', 'bdtv' ),
				'title_reply_before'   => '<h3 id="reply-title" class="comment-respond__title">',
				'title_reply_after'    => '</h3>',
				'cancel_reply_link'    => __( 'Cancel reply', 'bdtv' ),
				'comment_notes_before' => '<p class="comment-form__note">' . esc_html__( 'Your email address will not be published. Comments are reviewed before they appear.', 'bdtv' ) . '</p>',
				'label_submit'         => __( 'Post comment', 'bdtv' ),
				'class_submit'         => 'btn btn-primary rounded-full comment-form__submit',
				'submit_field'         => '<p class="form-submit">%1$s %2$s</p>',
				'comment_field'        => '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Your comment', 'bdtv' ) . '</label><textarea id="comment" name="comment" rows="5" maxlength="65525" required placeholder="' . esc_attr__( 'Share your thoughts…', 'bdtv' ) . '"></textarea></p>',
				'fields'               => array(
					'author'  => '<p class="comment-form-author"><label for="author">' . esc_html__( 'Name', 'bdtv' ) . '</label><input id="author" name="author" type="text" autocomplete="name" value="' . esc_attr( $commenter['comment_author'] ) . '" maxlength="245"' . $req . '></p>',
					'email'   => '<p class="comment-form-email"><label for="email">' . esc_html__( 'Email', 'bdtv' ) . '</label><input id="email" name="email" type="email" autocomplete="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" maxlength="100"' . $req . '></p>',
					'url'     => '',
					'cookies' => '<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"' . ( empty( $commenter['comment_author_email'] ) ? '' : ' checked' ) . '><label for="wp-comment-cookies-consent">' . esc_html__( 'Remember my name and email for next time.', 'bdtv' ) . '</label></p>',
				),
			)
		);
		?>
	<?php elseif ( $count ) : ?>
		<p class="comments__closed"><?php esc_html_e( 'Comments are closed for this story.', 'bdtv' ); ?></p>
	<?php endif; ?>
</section>

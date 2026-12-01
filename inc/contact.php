<?php
/**
 * Contact form: emails the team and keeps a copy under Messages.
 *
 * Replaces the Elementor Pro form on the Contact Us page. Spam checks:
 * a nonce, a hidden honeypot field and five messages per hour per visitor.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'bdtv_message',
			array(
				'labels'          => array(
					'name'          => __( 'Messages', 'bdtv' ),
					'singular_name' => __( 'Message', 'bdtv' ),
					'edit_item'     => __( 'Message', 'bdtv' ),
					'search_items'  => __( 'Search messages', 'bdtv' ),
					'not_found'     => __( 'No messages yet.', 'bdtv' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 26,
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}
);

/**
 * Form fields: name => [label, type, required].
 *
 * @return array<string,array>
 */
function bdtv_contact_fields() {
	return array(
		'first_name' => array( __( 'First name', 'bdtv' ), 'text', true ),
		'last_name'  => array( __( 'Last name', 'bdtv' ), 'text', false ),
		'email'      => array( __( 'Email', 'bdtv' ), 'email', true ),
		'phone'      => array( __( 'Phone number', 'bdtv' ), 'tel', false ),
		'message'    => array( __( 'Message', 'bdtv' ), 'textarea', true ),
	);
}

/**
 * Render the form.
 */
function bdtv_contact_form() {
	$status = sanitize_key( wp_unslash( $_GET['contact'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<form class="form" id="contact-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php if ( 'sent' === $status ) : ?>
			<p class="alert alert-success alert-soft" role="status"><?php esc_html_e( 'Thank you. Your message has been sent and the team will reply soon.', 'bdtv' ); ?></p>
		<?php elseif ( 'invalid' === $status ) : ?>
			<p class="alert alert-error alert-soft" role="alert"><?php esc_html_e( 'Please fill in your first name, a valid email address and a message.', 'bdtv' ); ?></p>
		<?php elseif ( 'limit' === $status ) : ?>
			<p class="alert alert-error alert-soft" role="alert"><?php esc_html_e( 'Too many messages from this connection. Please try again in an hour.', 'bdtv' ); ?></p>
		<?php elseif ( 'error' === $status ) : ?>
			<p class="alert alert-error alert-soft" role="alert"><?php esc_html_e( 'Your message could not be sent. Please try again or email us directly.', 'bdtv' ); ?></p>
		<?php endif; ?>

		<input type="hidden" name="action" value="bdtv_contact">
		<input type="hidden" name="return" value="<?php echo esc_url( get_permalink() ); ?>">
		<?php wp_nonce_field( 'bdtv_contact', 'bdtv_contact_nonce' ); ?>
		<p class="form__trap" aria-hidden="true">
			<label for="contact-website"><?php esc_html_e( 'Website', 'bdtv' ); ?></label>
			<input id="contact-website" name="website" tabindex="-1" autocomplete="off">
		</p>

		<div class="form__grid">
			<?php foreach ( bdtv_contact_fields() as $name => list( $label, $type, $required ) ) : ?>
				<p class="form__field<?php echo 'textarea' === $type ? ' form__field--wide' : ''; ?>">
					<label for="contact-<?php echo esc_attr( $name ); ?>">
						<?php echo esc_html( $label ); ?>
						<?php if ( ! $required ) : ?>
							<span class="form__optional"><?php esc_html_e( '(optional)', 'bdtv' ); ?></span>
						<?php endif; ?>
					</label>
					<?php if ( 'textarea' === $type ) : ?>
						<textarea class="textarea w-full" id="contact-<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="6" maxlength="5000"<?php echo $required ? ' required' : ''; ?>></textarea>
					<?php else : ?>
						<input class="input w-full" id="contact-<?php echo esc_attr( $name ); ?>" type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $name ); ?>" maxlength="200" autocomplete="<?php echo esc_attr( array( 'first_name' => 'given-name', 'last_name' => 'family-name', 'email' => 'email', 'phone' => 'tel' )[ $name ] ); ?>"<?php echo $required ? ' required' : ''; ?>>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
		</div>

		<button class="btn btn-primary self-start" type="submit"><?php esc_html_e( 'Send Message', 'bdtv' ); ?></button>
	</form>
	<?php
}

add_action( 'admin_post_nopriv_bdtv_contact', 'bdtv_contact_submit' );
add_action( 'admin_post_bdtv_contact', 'bdtv_contact_submit' );

/**
 * Handle a submission and redirect back with a status.
 */
function bdtv_contact_submit() {
	$return = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['return'] ?? '' ) ), home_url( '/' ) );
	$back   = function ( $status ) use ( $return ) {
		wp_safe_redirect( add_query_arg( 'contact', $status, $return ) . '#contact-form' );
		exit;
	};

	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bdtv_contact_nonce'] ?? '' ) ), 'bdtv_contact' ) ) {
		$back( 'error' );
	}
	// Bots fill the hidden field; pretend it worked.
	if ( '' !== trim( (string) wp_unslash( $_POST['website'] ?? '' ) ) ) {
		$back( 'sent' );
	}

	$data = array();
	foreach ( bdtv_contact_fields() as $name => list( , $type, $required ) ) {
		$raw           = (string) wp_unslash( $_POST[ $name ] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data[ $name ] = 'textarea' === $type ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		if ( $required && '' === $data[ $name ] ) {
			$back( 'invalid' );
		}
	}
	if ( ! is_email( $data['email'] ) ) {
		$back( 'invalid' );
	}

	$ip      = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$counter = 'bdtv_contact_' . md5( $ip . wp_salt() );
	$count   = (int) get_transient( $counter );
	if ( $count >= 5 ) {
		$back( 'limit' );
	}
	set_transient( $counter, $count + 1, HOUR_IN_SECONDS );

	$name = trim( $data['first_name'] . ' ' . $data['last_name'] );
	$body = sprintf(
		"%s: %s\n%s: %s\n%s: %s\n\n%s",
		__( 'Name', 'bdtv' ),
		$name,
		__( 'Email', 'bdtv' ),
		$data['email'],
		__( 'Phone', 'bdtv' ),
		$data['phone'] ?: '—',
		$data['message']
	);

	wp_insert_post(
		array(
			'post_type'    => 'bdtv_message',
			'post_status'  => 'private',
			'post_title'   => $name . ' (' . $data['email'] . ')',
			'post_content' => $body,
		)
	);

	/* translators: %s: sender name. */
	$subject = sprintf( __( 'New message from %s', 'bdtv' ), $name );
	wp_mail( bdtv_option( 'contact_email' ), $subject, $body, array( 'Reply-To: ' . $name . ' <' . $data['email'] . '>' ) );

	// Saved under Messages either way, so a mail failure loses nothing.
	$back( 'sent' );
}

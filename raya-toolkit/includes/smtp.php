<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function raya_smtp() {
	$d = array( 'on' => 0, 'from' => '', 'host' => 'smtp.titan.email', 'port' => 465, 'secure' => 'ssl', 'user' => '', 'pass' => '' );
	$s = get_option( 'raya_smtp', array() );
	return wp_parse_args( is_array( $s ) ? $s : array(), $d );
}

function raya_from_email() {
	$m = raya_smtp();
	$s = raya_settings();
	foreach ( array( $m['from'], $m['on'] ? $m['user'] : '', $s['public_email'] ) as $e ) {
		if ( $e && is_email( $e ) ) {
			return $e;
		}
	}
	return 'noreply@' . preg_replace( '/^www[.]/', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

/* Send all site mail through the mailbox when SMTP is on. */
add_action( 'phpmailer_init', function ( $mail ) {
	$m = raya_smtp();
	if ( empty( $m['on'] ) || ! $m['host'] || ! $m['user'] ) {
		return;
	}
	$mail->isSMTP();
	$mail->Host       = $m['host'];
	$mail->Port       = (int) $m['port'];
	$mail->SMTPAuth   = true;
	$mail->Username   = $m['user'];
	$mail->Password   = $m['pass'];
	$mail->SMTPSecure = $m['secure'];
	$mail->Timeout    = 20;
	$mail->From       = raya_from_email();
	$mail->Sender     = $mail->From;
}, 20 );

/* Use the real mailbox for WordPress' own emails too. */
add_filter( 'wp_mail_from', function ( $from ) {
	return 0 === strpos( $from, 'wordpress@' ) ? raya_from_email() : $from;
} );

/* Keep the last 20 delivery errors. */
add_action( 'wp_mail_failed', function ( $e ) {
	$d     = $e->get_error_data();
	$log   = get_option( 'raya_mail_log', array() );
	$log[] = array( current_time( 'Y-m-d H:i' ), implode( ', ', (array) ( $d['to'] ?? array() ) ), $e->get_error_message() );
	update_option( 'raya_mail_log', array_slice( $log, -20 ), false );
	set_transient( 'raya_test_error', $e->get_error_message(), 300 );
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'raya', 'Email delivery', 'Email delivery', 'manage_options', 'raya-email', 'raya_render_email_page' );
}, 20 );

add_action( 'admin_post_raya_save_smtp', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'raya_save_smtp' ) ) {
		wp_die( 'Not allowed' );
	}
	$in  = wp_unslash( $_POST['smtp'] ?? array() );
	$old = raya_smtp();
	$out = array(
		'on'     => empty( $in['on'] ) ? 0 : 1,
		'from'   => sanitize_email( $in['from'] ?? '' ),
		'host'   => sanitize_text_field( $in['host'] ?? '' ),
		'port'   => absint( $in['port'] ?? 465 ),
		'secure' => in_array( $in['secure'] ?? '', array( 'ssl', 'tls', '' ), true ) ? $in['secure'] : 'ssl',
		'user'   => sanitize_text_field( $in['user'] ?? '' ),
		'pass'   => ( isset( $in['pass'] ) && '' !== $in['pass'] ) ? (string) $in['pass'] : $old['pass'],
	);
	update_option( 'raya_smtp', $out, false );
	wp_safe_redirect( admin_url( 'admin.php?page=raya-email&saved=1' ) );
	exit;
} );

add_action( 'admin_post_raya_test_mail', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'raya_test_mail' ) ) {
		wp_die( 'Not allowed' );
	}
	$to = sanitize_email( wp_unslash( $_POST['to'] ?? '' ) );
	$ok = $to && raya_mail( $to, 'RAYA & Co. test email', raya_email_layout( 'Test email', 'If you can read this, email delivery from the website works.' ) );
	wp_safe_redirect( admin_url( 'admin.php?page=raya-email&test=' . ( $ok ? '1' : '0' ) ) );
	exit;
} );

function raya_render_email_page() {
	$m = raya_smtp();
	echo '<div class="wrap"><h1>Email delivery</h1>';
	if ( isset( $_GET['saved'] ) ) {
		echo '<div class="notice notice-success"><p>Saved.</p></div>';
	}
	if ( isset( $_GET['test'] ) ) {
		echo '1' === $_GET['test']
			? '<div class="notice notice-success"><p>Test email sent. Check the inbox and the spam folder.</p></div>'
			: '<div class="notice notice-error"><p>Sending failed: ' . esc_html( (string) get_transient( 'raya_test_error' ) ) . '</p></div>';
	}
	?>
	<p>Sends every site email (quotation and meeting emails to clients and admin) through your own mailbox, so they reach the inbox instead of spam.<br>
	For Titan email (Hostinger): host <code>smtp.titan.email</code>, port <code>465</code>, SSL, username = the full email address, password = that mailbox's password.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="raya_save_smtp"><?php wp_nonce_field( 'raya_save_smtp' ); ?>
		<table class="form-table">
			<tr><th>SMTP</th><td><label><input type="checkbox" name="smtp[on]" value="1" <?php checked( $m['on'] ); ?>> Send emails through SMTP</label></td></tr>
			<tr><th><label for="sf">Sender email</label></th><td><input class="regular-text" id="sf" name="smtp[from]" value="<?php echo esc_attr( $m['from'] ); ?>" placeholder="info@rayaco.eu"><p class="description">Use the same address as the username.</p></td></tr>
			<tr><th><label for="sh">Host</label></th><td><input class="regular-text" id="sh" name="smtp[host]" value="<?php echo esc_attr( $m['host'] ); ?>"></td></tr>
			<tr><th><label for="sp">Port / encryption</label></th><td><input type="number" id="sp" style="width:90px" name="smtp[port]" value="<?php echo esc_attr( $m['port'] ); ?>">
				<select name="smtp[secure]"><?php foreach ( array( 'ssl' => 'SSL', 'tls' => 'TLS', '' => 'None' ) as $v => $l ) : ?><option value="<?php echo esc_attr( $v ); ?>" <?php selected( $m['secure'], $v ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></td></tr>
			<tr><th><label for="su">Username</label></th><td><input class="regular-text" id="su" name="smtp[user]" value="<?php echo esc_attr( $m['user'] ); ?>" placeholder="info@rayaco.eu" autocomplete="off"></td></tr>
			<tr><th><label for="sw">Password</label></th><td><input type="password" class="regular-text" id="sw" name="smtp[pass]" value="" placeholder="<?php echo $m['pass'] ? 'Saved - leave empty to keep' : ''; ?>" autocomplete="new-password"></td></tr>
		</table>
		<?php submit_button( 'Save' ); ?>
	</form>
	<hr><h2>Send a test email</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="raya_test_mail"><?php wp_nonce_field( 'raya_test_mail' ); ?>
		<input class="regular-text" type="email" name="to" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
		<?php submit_button( 'Send test email', 'secondary', 'submit', false ); ?>
	</form>
	<?php
	$log = get_option( 'raya_mail_log', array() );
	if ( $log ) {
		echo '<h2>Recent email errors</h2><table class="widefat striped"><tbody>';
		foreach ( array_reverse( $log ) as $r ) {
			echo '<tr><td style="width:150px">' . esc_html( $r[0] ) . '</td><td>' . esc_html( $r[1] ) . '</td><td>' . esc_html( $r[2] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}

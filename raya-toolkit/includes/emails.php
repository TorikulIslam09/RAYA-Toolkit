<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function raya_mail( $to, $subject, $html, $reply_to = '', $attachments = array() ) {
	$s      = raya_settings();
	$domain = wp_parse_url( home_url(), PHP_URL_HOST );
	$domain = preg_replace( '/^www\./', '', (string) $domain );
	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: ' . wp_specialchars_decode( $s['from_name'], ENT_QUOTES ) . ' <' . raya_from_email() . '>',
	);
	if ( $reply_to && is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}
	return wp_mail( $to, $subject, $html, $headers, $attachments );
}

/**
 * Branded email body.
 *
 * @param string $title   Big heading.
 * @param string $intro   Intro paragraph (HTML allowed).
 * @param array  $rows    label => value rows.
 * @param string $extra   Extra HTML below the table.
 */
function raya_email_layout( $title, $intro, $rows = array(), $extra = '', $badge = '' ) {
	$s    = raya_settings();
	$logo = get_option( 'raya_logo_url' );
	$ink  = '#0d0f12';
	$acc  = '#1e3f8f';
	ob_start();
	?>
<!doctype html><html><body style="margin:0;padding:0;background:#f1f3f6;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f3f6;padding:24px 12px;font-family:'IBM Plex Sans','Segoe UI',Arial,sans-serif;color:<?php echo $ink; ?>;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #d9dde3;">
	<tr><td style="padding:22px 28px;border-bottom:1px solid #d9dde3;">
		<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="RAYA &amp; Co." width="160" style="display:block;height:auto;border:0;"><?php else : ?><strong style="font-size:20px;letter-spacing:2px;">RAYA &amp; CO.</strong><?php endif; ?>
	</td></tr>
	<tr><td style="background:<?php echo $ink; ?>;padding:26px 28px;color:#ffffff;">
		<?php if ( $badge ) : ?><div style="font-family:'IBM Plex Mono',Menlo,monospace;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#b8bfca;margin-bottom:8px;"><?php echo esc_html( $badge ); ?></div><?php endif; ?>
		<div style="font-family:Jost,'Century Gothic',Futura,Arial,sans-serif;font-size:24px;line-height:1.2;font-weight:600;letter-spacing:1px;text-transform:uppercase;"><?php echo esc_html( $title ); ?></div>
	</td></tr>
	<tr><td style="padding:24px 28px 8px;font-size:15px;line-height:1.6;color:#4a5260;"><?php echo wp_kses_post( $intro ); ?></td></tr>
	<?php if ( $rows ) : ?>
	<tr><td style="padding:8px 28px 8px;">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:2px solid <?php echo $ink; ?>;">
		<?php foreach ( $rows as $label => $value ) : if ( '' === trim( (string) $value ) ) { continue; } ?>
			<tr>
				<td valign="top" style="padding:11px 12px 11px 0;border-bottom:1px solid #d9dde3;width:34%;font-family:'IBM Plex Mono',Menlo,monospace;font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#4a5260;"><?php echo esc_html( $label ); ?></td>
				<td valign="top" style="padding:10px 0;border-bottom:1px solid #d9dde3;font-size:15px;color:<?php echo $ink; ?>;"><?php echo nl2br( esc_html( $value ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		</table>
	</td></tr>
	<?php endif; ?>
	<?php if ( $extra ) : ?><tr><td style="padding:16px 28px 8px;font-size:15px;line-height:1.6;"><?php echo $extra; // phpcs:ignore -- built internally ?></td></tr><?php endif; ?>
	<tr><td style="padding:24px 28px;">
		<div style="height:3px;background:<?php echo $acc; ?>;width:56px;margin-bottom:14px;"></div>
		<div style="font-size:13px;line-height:1.6;color:#4a5260;">
			<strong style="color:<?php echo $ink; ?>;"><?php echo esc_html( $s['company'] ); ?></strong> &middot; Fashion &middot; Workwear &middot; Horeca<br>
			<?php echo esc_html( $s['phone'] ); ?> &middot; WhatsApp <?php echo esc_html( $s['whatsapp'] ); ?> &middot; <a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:<?php echo $acc; ?>;"><?php echo esc_html( preg_replace( '#^https?://#', '', home_url() ) ); ?></a>
		</div>
	</td></tr>
</table>
<div style="font-size:12px;color:#8a9099;padding:14px;">Business to business only.</div>
</td></tr></table>
</body></html>
	<?php
	return ob_get_clean();
}

function raya_email_button( $url, $label ) {
	return '<a href="' . esc_url( $url ) . '" style="display:inline-block;background:#0d0f12;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:13px 22px;border-radius:2px;margin:4px 8px 4px 0;">' . esc_html( $label ) . '</a>';
}

/* ------------------------------------------------------------------ */
/* Quotation                                                           */
/* ------------------------------------------------------------------ */
function raya_quote_rows( $d, $attach_paths = array() ) {
	$rows = array(
		'Company'        => $d['company'],
		'Contact person' => $d['name'],
		'Email'          => $d['email'],
		'Phone'          => $d['phone'],
		'Styles'         => $d['styles_text'],
		'Total quantity' => $d['qty'] ? $d['qty'] . ' pieces' : '',
		'Branding'       => $d['branding'],
		'Delivery term'  => $d['delivery'],
		'Wanted by'      => $d['date'],
	);
	foreach ( (array) ( $d['extra'] ?? array() ) as $label => $value ) {
		$rows[ $label ] = $value;
	}
	$rows['Design samples'] = $attach_paths ? count( $attach_paths ) . ' picture(s) attached' : '';
	$rows['Notes']          = $d['notes'];
	return $rows;
}

function raya_send_quote_emails( $post_id, $d, $attach_paths ) {
	$s       = raya_settings();
	$rows    = raya_quote_rows( $d, $attach_paths );
	$who     = $d['company'] ? $d['company'] : $d['name'];
	$ref     = 'Q-' . $post_id;
	// Admin.
	$admin_html = raya_email_layout(
		'New quotation request',
		'<strong style="color:#0d0f12">' . esc_html( $who ) . '</strong> asked for a quotation. Reply to this email to answer the client directly.',
		$rows,
		raya_email_button( admin_url( 'post.php?post=' . $post_id . '&action=edit' ), 'Open in dashboard' ) . raya_email_button( 'mailto:' . $d['email'], 'Reply to client' ),
		'Reference ' . $ref
	);
	raya_mail( raya_notify_list(), '[' . $ref . '] Quotation request from ' . $who, $admin_html, $d['email'], $attach_paths );
	// Client.
	$client_html = raya_email_layout(
		'We received your request',
		( $d['name'] ? 'Dear ' . esc_html( $d['name'] ) . ',<br><br>' : '' ) . 'Thank you for your quotation request. We will send you a written quotation with price, delivery and payment terms within <strong style="color:#0d0f12">' . esc_html( $s['reply_time'] ) . '</strong>. Below is a copy of what you sent us.',
		$rows,
		'<p style="margin:0 0 12px;color:#4a5260">If you have a logo file, simply reply to this email and attach it.</p>',
		'Reference ' . $ref
	);
	raya_mail( $d['email'], 'Your quotation request at RAYA & Co. (' . $ref . ')', $client_html, $s['public_email'] && is_email( $s['public_email'] ) ? $s['public_email'] : raya_notify_list()[0] );
}

/* ------------------------------------------------------------------ */
/* Meeting                                                             */
/* ------------------------------------------------------------------ */
function raya_booking_ics( $post_id, $status = 'CONFIRMED' ) {
	$s     = raya_settings();
	$start = DateTime::createFromFormat( 'Y-m-d H:i', get_post_meta( $post_id, '_raya_start', true ), raya_tz() );
	if ( ! $start ) {
		return '';
	}
	$end = clone $start;
	$end->modify( '+' . (int) $s['meeting_length'] . ' minutes' );
	$utc = new DateTimeZone( 'UTC' );
	$start->setTimezone( $utc );
	$end->setTimezone( $utc );
	$esc   = function ( $t ) {
		return preg_replace( '/([,;\\\\])/', '\\\\$1', str_replace( "\n", '\\n', (string) $t ) );
	};
	$lines = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//RAYA & Co.//Booking//EN',
		'METHOD:PUBLISH',
		'BEGIN:VEVENT',
		'UID:raya-booking-' . $post_id . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
		'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
		'DTSTART:' . $start->format( 'Ymd\THis\Z' ),
		'DTEND:' . $end->format( 'Ymd\THis\Z' ),
		'SUMMARY:' . $esc( 'Meeting with RAYA & Co. (' . get_post_meta( $post_id, '_raya_format', true ) . ')' ),
		'DESCRIPTION:' . $esc( get_post_meta( $post_id, '_raya_topic', true ) ),
		'STATUS:' . $status,
		'END:VEVENT',
		'END:VCALENDAR',
	);
	$dir  = trailingslashit( get_temp_dir() );
	$file = $dir . 'raya-meeting-' . $post_id . '.ics';
	file_put_contents( $file, implode( "\r\n", $lines ) );
	return $file;
}

function raya_booking_rows( $post_id ) {
	$rows = array(
		'Date and time'  => raya_format_slot( get_post_meta( $post_id, '_raya_start', true ), true ) . ' (Amsterdam time)',
		'Format'         => get_post_meta( $post_id, '_raya_format', true ),
		'Company'        => get_post_meta( $post_id, '_raya_company', true ),
		'Contact person' => get_post_meta( $post_id, '_raya_name', true ),
		'Email'          => get_post_meta( $post_id, '_raya_email', true ),
		'Phone'          => get_post_meta( $post_id, '_raya_phone', true ),
	);
	foreach ( (array) get_post_meta( $post_id, '_raya_extra', true ) as $label => $value ) {
		if ( is_string( $label ) ) {
			$rows[ $label ] = $value;
		}
	}
	$rows['Topic'] = get_post_meta( $post_id, '_raya_topic', true );
	return $rows;
}

function raya_send_booking_emails( $post_id ) {
	$s     = raya_settings();
	$email = get_post_meta( $post_id, '_raya_email', true );
	$name  = get_post_meta( $post_id, '_raya_name', true );
	$comp  = get_post_meta( $post_id, '_raya_company', true );
	$when  = raya_format_slot( get_post_meta( $post_id, '_raya_start', true ) );
	$rows  = raya_booking_rows( $post_id );
	$auto  = 'confirmed' === get_post_meta( $post_id, '_raya_status', true );
	$ics   = raya_booking_ics( $post_id, $auto ? 'CONFIRMED' : 'TENTATIVE' );
	$ref   = 'M-' . $post_id;

	$admin_html = raya_email_layout(
		'New meeting booked',
		'<strong style="color:#0d0f12">' . esc_html( $comp ) . '</strong> booked a meeting for <strong style="color:#0d0f12">' . esc_html( $when ) . '</strong>. ' . ( $auto ? 'The meeting was confirmed automatically.' : 'The time slot is now reserved. Confirm it in the dashboard and the client is notified automatically.' ),
		$rows,
		raya_email_button( admin_url( 'post.php?post=' . $post_id . '&action=edit' ), 'Confirm or cancel' ) . raya_email_button( 'mailto:' . $email, 'Reply to client' ),
		'Reference ' . $ref
	);
	raya_mail( raya_notify_list(), '[' . $ref . '] Meeting booked: ' . $comp . ', ' . $when, $admin_html, $email, $ics ? array( $ics ) : array() );

	$client_html = raya_email_layout(
		$auto ? 'Your meeting is confirmed' : 'Your meeting is booked',
		( $name ? 'Dear ' . esc_html( $name ) . ',<br><br>' : '' ) . 'Thank you. We have reserved <strong style="color:#0d0f12">' . esc_html( $when ) . '</strong> (Amsterdam time) for you. ' . ( $auto ? 'Your meeting is confirmed.' : 'We will confirm the meeting by email shortly.' ) . ' The calendar file is attached so you can add it to your agenda.',
		$rows,
		'<p style="margin:0;color:#4a5260">Need another time? Simply reply to this email.</p>',
		'Reference ' . $ref
	);
	raya_mail( $email, 'Meeting booked with RAYA & Co.: ' . $when, $client_html, raya_notify_list()[0], $ics ? array( $ics ) : array() );
	if ( $ics ) {
		@unlink( $ics ); // phpcs:ignore
	}
}

function raya_send_booking_status_email( $post_id, $status ) {
	$email = get_post_meta( $post_id, '_raya_email', true );
	$name  = get_post_meta( $post_id, '_raya_name', true );
	$when  = raya_format_slot( get_post_meta( $post_id, '_raya_start', true ) );
	if ( ! is_email( $email ) ) {
		return;
	}
	if ( 'confirmed' === $status ) {
		$ics  = raya_booking_ics( $post_id, 'CONFIRMED' );
		$html = raya_email_layout( 'Meeting confirmed', 'Dear ' . esc_html( $name ) . ',<br><br>Your meeting on <strong style="color:#0d0f12">' . esc_html( $when ) . '</strong> (Amsterdam time) is confirmed. We look forward to speaking with you.', raya_booking_rows( $post_id ), '', 'Reference M-' . $post_id );
		raya_mail( $email, 'Confirmed: meeting with RAYA & Co., ' . $when, $html, raya_notify_list()[0], $ics ? array( $ics ) : array() );
		if ( $ics ) {
			@unlink( $ics ); // phpcs:ignore
		}
	} else {
		$html = raya_email_layout( 'Meeting cancelled', 'Dear ' . esc_html( $name ) . ',<br><br>Unfortunately the meeting on <strong style="color:#0d0f12">' . esc_html( $when ) . '</strong> cannot take place. Please choose a new time on our website or reply to this email.', array(), raya_email_button( raya_page_url( 'quote' ) . '#meeting', 'Choose a new time' ), 'Reference M-' . $post_id );
		raya_mail( $email, 'Meeting cancelled: ' . $when, $html, raya_notify_list()[0] );
	}
}

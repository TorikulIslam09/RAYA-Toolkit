<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( array( 'raya_quote', 'raya_book', 'raya_slots' ) as $raya_action ) {
	add_action( 'wp_ajax_' . $raya_action, 'raya_ajax_' . $raya_action );
	add_action( 'wp_ajax_nopriv_' . $raya_action, 'raya_ajax_' . $raya_action );
}

function raya_field( $k, $max = 200 ) {
	$v = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
	return mb_substr( $v, 0, $max );
}

function raya_guard() {
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'raya_public' ) ) {
		wp_send_json_error( array( 'message' => 'Your session expired. Please reload the page and try again.' ), 403 );
	}
	if ( ! empty( $_POST['website'] ) ) { // Honeypot.
		wp_send_json_success( array( 'ref' => 'OK' ) );
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'raya_rl_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 8 ) {
		wp_send_json_error( array( 'message' => 'Too many requests. Please wait a few minutes or contact us by phone.' ), 429 );
	}
	set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
}

function raya_required( $fields ) {
	$errors = array();
	foreach ( $fields as $k => $msg ) {
		if ( '' === raya_field( $k ) ) {
			$errors[ $k ] = $msg;
		}
	}
	return $errors;
}

/* ------------------------------------------------------------------ */
function raya_ajax_raya_slots() {
	wp_send_json_success( array( 'days' => raya_available_days() ) );
}

/* ------------------------------------------------------------------ */
function raya_ajax_raya_quote() {
	raya_guard();
	$s    = raya_settings();
	$cfg  = raya_forms()['quote'];
	list( $v, $extra, $errors ) = raya_collect_fields( 'quote' );
	$email = $v['email'] ?? '';
	$qty   = absint( $v['qty'] ?? 0 );
	$has_qty = isset( $v['qty'] );
	if ( $has_qty && empty( $errors['qty'] ) && $qty && $qty < (int) $s['min_total'] ) {
		$errors['qty'] = 'The minimum order is ' . (int) $s['min_total'] . ' pieces. You entered ' . $qty . '.';
	}
	if ( $errors ) {
		wp_send_json_error( array( 'errors' => $errors, 'message' => 'Please check the highlighted fields.' ), 422 );
	}

	// Styles from the visitor's quotation list.
	$items_raw = isset( $_POST['items'] ) ? json_decode( wp_unslash( $_POST['items'] ), true ) : array();
	$codes     = array();
	foreach ( raya_get_products() as $p ) {
		$codes[ $p['code'] ] = $p['name'];
	}
	$styles = array();
	foreach ( (array) $items_raw as $it ) {
		$code = isset( $it['code'] ) ? sanitize_text_field( $it['code'] ) : '';
		if ( ! isset( $codes[ $code ] ) ) {
			continue;
		}
		$colour   = isset( $it['colour'] ) ? sanitize_text_field( $it['colour'] ) : '';
		$n        = isset( $it['qty'] ) ? absint( $it['qty'] ) : 0;
		$styles[] = '- ' . $code . ' ' . $codes[ $code ] . ( $colour ? ', ' . $colour : '' ) . ': ' . $n . ' pieces';
	}
	$branding = array();
	if ( ! empty( $cfg['branding_enabled'] ) && ! empty( $_POST['branding'] ) ) {
		$branding = array_values( array_intersect( array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['branding'] ) ), raya_lines( $cfg['branding_options'] ) ) );
	}
	$delivery = '';
	if ( ! empty( $cfg['delivery_enabled'] ) ) {
		$titles   = wp_list_pluck( (array) $cfg['delivery_options'], 'title' );
		$delivery = raya_field( 'delivery' );
		if ( ! in_array( $delivery, $titles, true ) ) {
			$delivery = $titles ? $titles[0] : '';
		}
	}
	$d = array(
		'company'     => $v['company'] ?? '',
		'name'        => $v['name'] ?? '',
		'email'       => $email,
		'phone'       => $v['phone'] ?? '',
		'qty'         => $qty,
		'styles_text' => $styles ? implode( "\n", $styles ) : '',
		'branding'    => implode( ', ', $branding ),
		'delivery'    => $delivery,
		'date'        => $v['date'] ?? '',
		'notes'       => $v['notes'] ?? '',
		'extra'       => $extra,
	);
	$title = $d['company'] ? $d['company'] : ( $d['name'] ? $d['name'] : $email );

	$post_id = wp_insert_post( array(
		'post_type'   => 'raya_quote',
		'post_status' => 'publish',
		'post_title'  => $title . ( $qty ? ' (' . $qty . ' pcs)' : '' ),
	) );
	if ( ! $post_id || is_wp_error( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'Something went wrong. Please try again.' ), 500 );
	}

	// Design sample pictures: kept only for the email, never added to the media library.
	$file_names = array();
	$paths      = array();
	$tmp_dir    = '';
	if ( ! empty( $_FILES['design'] ) && is_array( $_FILES['design']['name'] ) ) {
		$tmp_dir = trailingslashit( get_temp_dir() ) . 'raya-' . wp_generate_password( 12, false );
		wp_mkdir_p( $tmp_dir );
		$count = min( 3, count( $_FILES['design']['name'] ) );
		for ( $i = 0; $i < $count; $i++ ) {
			if ( UPLOAD_ERR_OK !== $_FILES['design']['error'][ $i ] || $_FILES['design']['size'][ $i ] > 5 * MB_IN_BYTES ) {
				continue;
			}
			$name  = sanitize_file_name( wp_unslash( $_FILES['design']['name'][ $i ] ) );
			$tmp   = $_FILES['design']['tmp_name'][ $i ];
			$check = wp_check_filetype_and_ext( $tmp, $name, array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'heic' => 'image/heic' ) );
			if ( empty( $check['type'] ) || ! is_uploaded_file( $tmp ) ) {
				continue;
			}
			$dest = $tmp_dir . '/' . ( $i + 1 ) . '-' . $name;
			if ( move_uploaded_file( $tmp, $dest ) ) {
				$paths[]      = $dest;
				$file_names[] = $name;
			}
		}
	}

	$summary = array();
	foreach ( raya_quote_rows( $d, $paths ) as $label => $value ) {
		if ( '' !== trim( (string) $value ) ) {
			$summary[] = ( false !== strpos( (string) $value, "\n" ) ? $label . ":\n" . $value : $label . ': ' . $value );
		}
	}
	update_post_meta( $post_id, '_raya_summary', implode( "\n", $summary ) );
	foreach ( array( 'company', 'name', 'email', 'phone', 'qty' ) as $k ) {
		update_post_meta( $post_id, '_raya_' . $k, $d[ $k ] );
	}
	update_post_meta( $post_id, '_raya_file_names', $file_names );
	update_post_meta( $post_id, '_raya_status', 'new' );

	raya_send_quote_emails( $post_id, $d, $paths );

	// The pictures were sent by email; remove the temporary copies.
	foreach ( $paths as $path ) {
		wp_delete_file( $path );
	}
	if ( $tmp_dir && is_dir( $tmp_dir ) ) {
		@rmdir( $tmp_dir ); // phpcs:ignore
	}

	wp_send_json_success( array(
		'ref'     => 'Q-' . $post_id,
		'email'   => $email,
		'message' => 'We sent a copy to ' . $email . '. You receive a written quotation within ' . $s['reply_time'] . '.',
	) );
}

/* ------------------------------------------------------------------ */
function raya_ajax_raya_book() {
	raya_guard();
	$cfg = raya_forms()['meeting'];
	if ( empty( $cfg['enabled'] ) ) {
		wp_send_json_error( array( 'message' => 'Meeting booking is not available right now.' ), 403 );
	}
	list( $v, $extra, $errors ) = raya_collect_fields( 'meeting' );
	$email = $v['email'] ?? '';
	$date = raya_field( 'date', 10 );
	$time = raya_field( 'time', 5 );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
		$errors['slot'] = 'Choose a day and a time.';
	}
	if ( $errors ) {
		wp_send_json_error( array( 'errors' => $errors, 'message' => 'Please check the highlighted fields.' ), 422 );
	}

	$start = $date . ' ' . $time;
	$lock  = 'raya_lock_' . md5( $start );
	if ( ! add_option( $lock, time(), '', 'no' ) ) {
		$age = time() - (int) get_option( $lock );
		if ( $age < 30 ) {
			wp_send_json_error( array( 'errors' => array( 'slot' => 'This time was just taken. Please choose another time.' ), 'taken' => true ), 409 );
		}
		update_option( $lock, time(), 'no' );
	}
	if ( ! raya_slot_is_bookable( $date, $time ) ) {
		delete_option( $lock );
		wp_send_json_error( array( 'errors' => array( 'slot' => 'This time is no longer available. Please choose another time.' ), 'taken' => true, 'days' => raya_available_days() ), 409 );
	}

	$formats = raya_lines( $cfg['formats'] );
	$format  = raya_field( 'format' );
	if ( ! in_array( $format, $formats, true ) ) {
		$format = $formats ? $formats[0] : '';
	}
	$auto = ! empty( raya_settings()['auto_confirm'] );
	$d = array(
		'company' => $v['company'] ?? '',
		'name'    => $v['name'] ?? '',
		'email'   => $email,
		'phone'   => $v['phone'] ?? '',
		'format'  => $format,
		'topic'   => $v['topic'] ?? '',
		'start'   => $start,
		'status'  => $auto ? 'confirmed' : 'pending',
	);
	$post_id = wp_insert_post( array(
		'post_type'   => 'raya_booking',
		'post_status' => 'publish',
		'post_title'  => $d['company'] ? $d['company'] : ( $d['name'] ? $d['name'] : $email ),
	) );
	if ( ! $post_id || is_wp_error( $post_id ) ) {
		delete_option( $lock );
		wp_send_json_error( array( 'message' => 'Something went wrong. Please try again.' ), 500 );
	}
	foreach ( $d as $k => $v ) {
		update_post_meta( $post_id, '_raya_' . $k, $v );
	}
	update_post_meta( $post_id, '_raya_extra', $extra );
	$summary = array();
	foreach ( raya_booking_rows( $post_id ) as $label => $value ) {
		if ( '' !== trim( (string) $value ) ) {
			$summary[] = $label . ': ' . $value;
		}
	}
	update_post_meta( $post_id, '_raya_summary', implode( "\n", $summary ) );
	delete_option( $lock );

	raya_send_booking_emails( $post_id );

	wp_send_json_success( array(
		'ref'     => 'M-' . $post_id,
		'when'    => raya_format_slot( $start, true ),
		'format'  => $format,
		'email'   => $email,
		'confirmed' => $auto,
		'message' => 'We sent the details and a calendar invite to ' . $email . '.',
	) );
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'raya_register_request_types' );

function raya_register_request_types() {
	$common = array(
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => false,
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	);
	register_post_type( 'raya_quote', array_merge( $common, array(
		'labels' => array( 'name' => 'Quotation requests', 'singular_name' => 'Quotation request', 'edit_item' => 'Quotation request' ),
	) ) );
	register_post_type( 'raya_booking', array_merge( $common, array(
		'labels' => array( 'name' => 'Meeting bookings', 'singular_name' => 'Meeting booking', 'edit_item' => 'Meeting booking' ),
	) ) );
}

/* ------------------------------------------------------------------ */
/* Booking slots (all times Europe/Amsterdam)                          */
/* ------------------------------------------------------------------ */
function raya_tz() {
	return new DateTimeZone( 'Europe/Amsterdam' );
}

function raya_format_slot( $start, $with_year = false ) {
	if ( ! $start ) {
		return '';
	}
	$d = DateTime::createFromFormat( 'Y-m-d H:i', $start, raya_tz() );
	if ( ! $d ) {
		return $start;
	}
	return $d->format( $with_year ? 'l j F Y, H:i' : 'D j M, H:i' );
}

function raya_slot_times() {
	$s      = raya_settings();
	$times  = array();
	list( $h, $m )   = array_map( 'intval', explode( ':', $s['slot_start'] ) );
	list( $eh, $em ) = array_map( 'intval', explode( ':', $s['slot_end'] ) );
	$t      = $h * 60 + $m;
	$end    = $eh * 60 + $em;
	$step   = max( 5, (int) $s['slot_step'] );
	$breaks = array();
	foreach ( raya_lines( $s['breaks'] ?? '' ) as $line ) {
		if ( preg_match( '/^(\d{2}):(\d{2})-(\d{2}):(\d{2})$/', $line, $mm ) ) {
			$breaks[] = array( $mm[1] * 60 + $mm[2], $mm[3] * 60 + $mm[4] );
		}
	}
	while ( $t <= $end ) {
		$in_break = false;
		foreach ( $breaks as $br ) {
			if ( $t >= $br[0] && $t < $br[1] ) {
				$in_break = true;
			}
		}
		if ( ! $in_break ) {
			$times[] = sprintf( '%02d:%02d', floor( $t / 60 ), $t % 60 );
		}
		$t += $step;
	}
	return $times;
}

/** Number of active bookings per start time. */
function raya_booked_slots( $from, $to ) {
	$posts = get_posts( array(
		'post_type'      => 'raya_booking',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
		'fields'         => 'ids',
		'meta_query'     => array(
			'relation' => 'AND',
			array( 'key' => '_raya_start', 'value' => array( $from . ' 00:00', $to . ' 23:59' ), 'compare' => 'BETWEEN' ),
			array( 'key' => '_raya_status', 'value' => 'cancelled', 'compare' => '!=' ),
		),
	) );
	$out = array();
	foreach ( $posts as $id ) {
		$k         = get_post_meta( $id, '_raya_start', true );
		$out[ $k ] = ( $out[ $k ] ?? 0 ) + 1;
	}
	return $out;
}

/**
 * Bookable days: [ ['date'=>'2026-10-27','slots'=>[['t'=>'09:00','free'=>true],...]], ... ]
 */
function raya_available_days() {
	$s        = raya_settings();
	$tz       = raya_tz();
	$now      = new DateTime( 'now', $tz );
	$earliest = ( clone $now )->modify( '+' . (int) $s['min_notice'] . ' hours' )->format( 'Y-m-d H:i' );
	$blocked  = raya_lines( $s['blocked_dates'] );
	$work     = array_map( 'intval', (array) $s['work_days'] );
	$times    = raya_slot_times();
	$cap      = max( 1, (int) $s['slot_capacity'] );
	$limit    = max( 1, (int) $s['days_ahead'] );
	if ( ! $times || ! $work ) {
		return array();
	}
	$cands = array();
	$d     = new DateTime( 'today', $tz );
	for ( $i = 0; $i <= $limit * 3 + 14 && count( $cands ) < $limit; $i++ ) {
		if ( $i ) {
			$d->modify( '+1 day' );
		}
		$day = $d->format( 'Y-m-d' );
		if ( ! in_array( (int) $d->format( 'N' ), $work, true ) || in_array( $day, $blocked, true ) ) {
			continue;
		}
		if ( $day . ' ' . end( $times ) < $earliest ) {
			continue; // Every time on this day is too soon.
		}
		$cands[] = $day;
	}
	if ( ! $cands ) {
		return array();
	}
	$booked = raya_booked_slots( $cands[0], end( $cands ) );
	$out    = array();
	foreach ( $cands as $day ) {
		$slots = array();
		foreach ( $times as $t ) {
			if ( $day . ' ' . $t < $earliest ) {
				continue;
			}
			$slots[] = array( 't' => $t, 'free' => ( $booked[ $day . ' ' . $t ] ?? 0 ) < $cap );
		}
		$out[] = array( 'date' => $day, 'slots' => $slots );
	}
	return $out;
}

function raya_slot_is_bookable( $date, $time ) {
	foreach ( raya_available_days() as $day ) {
		if ( $day['date'] === $date ) {
			foreach ( $day['slots'] as $slot ) {
				if ( $slot['t'] === $time ) {
					return $slot['free'];
				}
			}
		}
	}
	return false;
}

/* ------------------------------------------------------------------ */
/* Admin screens                                                       */
/* ------------------------------------------------------------------ */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'raya_quote_view', 'Request details', 'raya_quote_view', 'raya_quote', 'normal', 'high' );
	add_meta_box( 'raya_booking_view', 'Meeting details', 'raya_booking_view', 'raya_booking', 'normal', 'high' );
	add_meta_box( 'raya_booking_status', 'Status', 'raya_booking_status_box', 'raya_booking', 'side', 'high' );
	add_meta_box( 'raya_quote_status', 'Status', 'raya_quote_status_box', 'raya_quote', 'side', 'high' );
} );

function raya_quote_view( $post ) {
	echo '<pre style="white-space:pre-wrap;font:13px/1.6 Menlo,Consolas,monospace;background:#f6f7f7;padding:16px;margin:0">' . esc_html( get_post_meta( $post->ID, '_raya_summary', true ) ) . '</pre>';
	$files = (array) get_post_meta( $post->ID, '_raya_files', true );
	$files = array_filter( $files );
	if ( $files ) {
		echo '<h3>Design sample pictures</h3><p>';
		foreach ( $files as $fid ) {
			$url = wp_get_attachment_url( $fid );
			if ( $url ) {
				echo '<a href="' . esc_url( $url ) . '" target="_blank" style="display:inline-block;margin:0 8px 8px 0">' . wp_get_attachment_image( $fid, array( 140, 140 ) ) . '</a>';
			}
		}
		echo '</p>';
	}
	$names = array_filter( (array) get_post_meta( $post->ID, '_raya_file_names', true ) );
	if ( $names ) {
		echo '<h3>Design sample pictures</h3><p>Sent as attachments in the notification email (not stored on the website): ' . esc_html( implode( ', ', $names ) ) . '</p>';
	}
	$email = get_post_meta( $post->ID, '_raya_email', true );
	if ( $email ) {
		echo '<p><a class="button button-primary" href="mailto:' . esc_attr( $email ) . '?subject=' . rawurlencode( 'Your quotation from RAYA & Co.' ) . '">Reply to ' . esc_html( $email ) . '</a></p>';
	}
}

function raya_booking_view( $post ) {
	raya_quote_view( $post );
}

function raya_status_select( $post, $options ) {
	wp_nonce_field( 'raya_status', 'raya_status_nonce' );
	$cur = get_post_meta( $post->ID, '_raya_status', true );
	echo '<select name="raya_status" style="width:100%">';
	foreach ( $options as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $cur, $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select>';
}

function raya_booking_status_box( $post ) {
	raya_status_select( $post, array( 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled' ) );
	echo '<p class="description">When you change the status to Confirmed or Cancelled, the client gets an email automatically. Click Update to save.</p>';
}

function raya_quote_status_box( $post ) {
	raya_status_select( $post, array( 'new' => 'New', 'quoted' => 'Quotation sent', 'won' => 'Order won', 'lost' => 'Closed' ) );
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( ! in_array( $post->post_type, array( 'raya_booking', 'raya_quote' ), true ) ) {
		return;
	}
	if ( ! isset( $_POST['raya_status_nonce'] ) || ! wp_verify_nonce( $_POST['raya_status_nonce'], 'raya_status' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$new = sanitize_key( wp_unslash( $_POST['raya_status'] ) );
	$old = get_post_meta( $post_id, '_raya_status', true );
	if ( $new === $old ) {
		return;
	}
	update_post_meta( $post_id, '_raya_status', $new );
	if ( 'raya_booking' === $post->post_type && in_array( $new, array( 'confirmed', 'cancelled' ), true ) ) {
		raya_send_booking_status_email( $post_id, $new );
	}
}, 10, 2 );

/* List columns */
add_filter( 'manage_raya_quote_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'Company', 'raya_contact' => 'Contact', 'raya_qty' => 'Pieces', 'raya_status' => 'Status', 'date' => 'Received' );
} );
add_filter( 'manage_raya_booking_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'Company', 'raya_when' => 'When (Amsterdam)', 'raya_contact' => 'Contact', 'raya_format' => 'Format', 'raya_status' => 'Status', 'date' => 'Booked on' );
} );
$raya_cols = function ( $col, $id ) {
	switch ( $col ) {
		case 'raya_contact':
			echo esc_html( get_post_meta( $id, '_raya_name', true ) ) . '<br><a href="mailto:' . esc_attr( get_post_meta( $id, '_raya_email', true ) ) . '">' . esc_html( get_post_meta( $id, '_raya_email', true ) ) . '</a>';
			break;
		case 'raya_qty':
			echo esc_html( get_post_meta( $id, '_raya_qty', true ) );
			break;
		case 'raya_when':
			echo '<strong>' . esc_html( raya_format_slot( get_post_meta( $id, '_raya_start', true ), true ) ) . '</strong>';
			break;
		case 'raya_format':
			echo esc_html( get_post_meta( $id, '_raya_format', true ) );
			break;
		case 'raya_status':
			$s      = get_post_meta( $id, '_raya_status', true );
			$colors = array( 'pending' => '#b26a00', 'new' => '#1e3f8f', 'confirmed' => '#127a3a', 'quoted' => '#127a3a', 'won' => '#127a3a', 'cancelled' => '#b3261e', 'lost' => '#666' );
			echo '<span style="font-weight:600;color:' . esc_attr( isset( $colors[ $s ] ) ? $colors[ $s ] : '#333' ) . '">' . esc_html( ucfirst( $s ) ) . '</span>';
			break;
	}
};
add_action( 'manage_raya_quote_posts_custom_column', $raya_cols, 10, 2 );
add_action( 'manage_raya_booking_posts_custom_column', $raya_cols, 10, 2 );

/* New-request counter bubble in the menu */
add_action( 'admin_menu', function () {
	global $menu;
	$n = count( get_posts( array( 'post_type' => 'raya_quote', 'fields' => 'ids', 'posts_per_page' => 99, 'meta_key' => '_raya_status', 'meta_value' => 'new' ) ) )
		+ count( get_posts( array( 'post_type' => 'raya_booking', 'fields' => 'ids', 'posts_per_page' => 99, 'meta_key' => '_raya_status', 'meta_value' => 'pending' ) ) );
	if ( ! $n ) {
		return;
	}
	foreach ( $menu as $i => $item ) {
		if ( isset( $item[2] ) && 'raya' === $item[2] ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $n . '</span></span>';
		}
	}
}, 99 );

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function raya_settings_defaults() {
	return array(
		'notify_emails'  => get_option( 'admin_email' ),
		'from_name'      => 'RAYA & Co.',
		'company'        => 'RAYA & Co.',
		'phone'          => '+31 00 000 0000',
		'whatsapp'       => '+31 6 39889084',
		'public_email'   => 'info@your-domain.com',
		'min_total'      => 100,
		'min_per_style'  => 25,
		'reply_time'     => '2 working days',
		'slot_start'     => '09:00',
		'slot_end'       => '16:00',
		'slot_step'      => 30,
		'days_ahead'     => 20,
		'work_days'      => array( 1, 2, 3, 4, 5 ),
		'blocked_dates'  => '',
		'meeting_length' => 30,
		'min_notice'     => 12,
		'slot_capacity'  => 1,
		'breaks'         => '12:00-13:00',
		'auto_confirm'   => 0,
	);
}

function raya_settings() {
	$saved = get_option( 'raya_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), raya_settings_defaults() );
}

function raya_notify_list() {
	$s    = raya_settings();
	$list = array_filter( array_map( 'trim', explode( ',', (string) $s['notify_emails'] ) ), 'is_email' );
	return $list ? array_values( $list ) : array( get_option( 'admin_email' ) );
}

/* ------------------------------------------------------------------ */
/* Admin menu                                                          */
/* ------------------------------------------------------------------ */
add_action( 'admin_menu', function () {
	add_menu_page( 'RAYA & Co.', 'RAYA & Co.', 'edit_posts', 'raya', 'raya_render_dashboard', 'dashicons-store', 25 );
	add_submenu_page( 'raya', 'Overview', 'Overview', 'edit_posts', 'raya', 'raya_render_dashboard' );
	add_submenu_page( 'raya', 'Products', 'Products', 'edit_posts', 'edit.php?post_type=raya_product' );
	add_submenu_page( 'raya', 'Categories', 'Categories', 'manage_categories', 'edit-tags.php?taxonomy=raya_cat&post_type=raya_product' );
	add_submenu_page( 'raya', 'Quotation requests', 'Quotation requests', 'edit_posts', 'edit.php?post_type=raya_quote' );
	add_submenu_page( 'raya', 'Meeting bookings', 'Meeting bookings', 'edit_posts', 'edit.php?post_type=raya_booking' );
	add_submenu_page( 'raya', 'Settings', 'Settings', 'manage_options', 'raya-settings', 'raya_render_settings' );
} );

/* Keep the RAYA menu open on the CPT screens. */
add_filter( 'parent_file', function ( $parent ) {
	global $current_screen;
	if ( $current_screen && in_array( $current_screen->post_type, array( 'raya_product', 'raya_quote', 'raya_booking' ), true ) ) {
		return 'raya';
	}
	return $parent;
} );

function raya_render_dashboard() {
	$q_new = (int) wp_count_posts( 'raya_quote' )->publish;
	$b     = get_posts( array(
		'post_type'      => 'raya_booking',
		'posts_per_page' => 8,
		'meta_key'       => '_raya_start',
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
		'meta_query'     => array(
			array( 'key' => '_raya_start', 'value' => ( new DateTime( 'now', new DateTimeZone( 'Europe/Amsterdam' ) ) )->format( 'Y-m-d H:i' ), 'compare' => '>=' ),
			array( 'key' => '_raya_status', 'value' => 'cancelled', 'compare' => '!=' ),
		),
	) );
	echo '<div class="wrap"><h1>RAYA &amp; Co.</h1>';
	echo '<p>Quotation requests received: <strong>' . esc_html( $q_new ) . '</strong>. <a href="' . esc_url( admin_url( 'edit.php?post_type=raya_quote' ) ) . '">View all</a></p>';
	echo '<h2>Upcoming meetings</h2>';
	if ( ! $b ) {
		echo '<p>No upcoming meetings.</p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>When (Amsterdam)</th><th>Company</th><th>Contact</th><th>Format</th><th>Status</th></tr></thead><tbody>';
		foreach ( $b as $p ) {
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( raya_format_slot( get_post_meta( $p->ID, '_raya_start', true ) ) ) . '</a></td><td>' . esc_html( get_post_meta( $p->ID, '_raya_company', true ) ) . '</td><td>' . esc_html( get_post_meta( $p->ID, '_raya_name', true ) ) . '</td><td>' . esc_html( get_post_meta( $p->ID, '_raya_format', true ) ) . '</td><td>' . esc_html( ucfirst( get_post_meta( $p->ID, '_raya_status', true ) ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '<p style="margin-top:24px">Notification emails go to: <code>' . esc_html( implode( ', ', raya_notify_list() ) ) . '</code>. <a href="' . esc_url( admin_url( 'admin.php?page=raya-settings' ) ) . '">Change</a></p>';
	echo '</div>';
}

add_action( 'admin_init', function () {
	register_setting( 'raya_settings', 'raya_settings', array( 'sanitize_callback' => 'raya_sanitize_settings' ) );
} );

function raya_sanitize_settings( $in ) {
	$d   = raya_settings_defaults();
	$out = array();
	foreach ( array( 'from_name', 'company', 'phone', 'whatsapp', 'reply_time' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : $d[ $k ];
	}
	$out['public_email']  = isset( $in['public_email'] ) ? sanitize_email( $in['public_email'] ) : $d['public_email'];
	$emails               = isset( $in['notify_emails'] ) ? explode( ',', $in['notify_emails'] ) : array();
	$out['notify_emails'] = implode( ', ', array_filter( array_map( 'sanitize_email', array_map( 'trim', $emails ) ) ) );
	foreach ( array( 'min_total', 'min_per_style', 'slot_step', 'days_ahead', 'meeting_length', 'slot_capacity' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? max( 1, absint( $in[ $k ] ) ) : $d[ $k ];
	}
	$out['min_notice']   = isset( $in['min_notice'] ) ? absint( $in['min_notice'] ) : $d['min_notice'];
	$out['auto_confirm'] = empty( $in['auto_confirm'] ) ? 0 : 1;
	$breaks = array();
	foreach ( preg_split( '/\R/', (string) ( $in['breaks'] ?? '' ) ) as $line ) {
		if ( preg_match( '/^\s*(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})\s*$/', $line, $m ) ) {
			$breaks[] = $m[1] . '-' . $m[2];
		}
	}
	$out['breaks'] = implode( "\n", $breaks );
	foreach ( array( 'slot_start', 'slot_end' ) as $k ) {
		$out[ $k ] = ( isset( $in[ $k ] ) && preg_match( '/^\d{2}:\d{2}$/', $in[ $k ] ) ) ? $in[ $k ] : $d[ $k ];
	}
	$out['work_days']     = isset( $in['work_days'] ) ? array_map( 'absint', (array) $in['work_days'] ) : array();
	$out['blocked_dates'] = isset( $in['blocked_dates'] ) ? sanitize_textarea_field( $in['blocked_dates'] ) : '';
	return $out;
}

function raya_render_settings() {
	$s    = raya_settings();
	$days = array( 1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun' );
	?>
	<div class="wrap">
		<h1>RAYA &amp; Co. settings</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'raya_settings' ); ?>
			<h2>Emails</h2>
			<table class="form-table">
				<tr><th><label for="ne">Admin notification emails</label></th><td><input class="regular-text" id="ne" name="raya_settings[notify_emails]" value="<?php echo esc_attr( $s['notify_emails'] ); ?>"><p class="description">Every quotation and meeting request is sent here. Separate several addresses with commas.</p></td></tr>
				<tr><th><label for="fn">Sender name</label></th><td><input class="regular-text" id="fn" name="raya_settings[from_name]" value="<?php echo esc_attr( $s['from_name'] ); ?>"></td></tr>
				<tr><th><label for="pe">Public email (shown to clients)</label></th><td><input class="regular-text" id="pe" name="raya_settings[public_email]" value="<?php echo esc_attr( $s['public_email'] ); ?>"></td></tr>
				<tr><th><label for="ph">Phone</label></th><td><input class="regular-text" id="ph" name="raya_settings[phone]" value="<?php echo esc_attr( $s['phone'] ); ?>"></td></tr>
				<tr><th><label for="wa">WhatsApp</label></th><td><input class="regular-text" id="wa" name="raya_settings[whatsapp]" value="<?php echo esc_attr( $s['whatsapp'] ); ?>"></td></tr>
				<tr><th><label for="rt">Reply time</label></th><td><input class="regular-text" id="rt" name="raya_settings[reply_time]" value="<?php echo esc_attr( $s['reply_time'] ); ?>"></td></tr>
			</table>
			<h2>Orders</h2>
			<table class="form-table">
				<tr><th><label for="mt">Minimum pieces per order</label></th><td><input type="number" id="mt" name="raya_settings[min_total]" value="<?php echo esc_attr( $s['min_total'] ); ?>"></td></tr>
				<tr><th><label for="mp">Minimum pieces per style</label></th><td><input type="number" id="mp" name="raya_settings[min_per_style]" value="<?php echo esc_attr( $s['min_per_style'] ); ?>"></td></tr>
			</table>
			<h2 id="booking">Meeting booking (Amsterdam time)</h2>
			<p>Fields, texts and meeting formats of the booking form are in <a href="<?php echo esc_url( admin_url( 'admin.php?page=raya-forms&tab=meeting' ) ); ?>">RAYA &amp; Co. &rarr; Forms</a>.</p>
			<table class="form-table">
				<tr><th>Open days</th><td><?php foreach ( $days as $n => $label ) : ?><label style="margin-right:12px"><input type="checkbox" name="raya_settings[work_days][]" value="<?php echo (int) $n; ?>" <?php checked( in_array( $n, array_map( 'intval', (array) $s['work_days'] ), true ) ); ?>> <?php echo esc_html( $label ); ?></label><?php endforeach; ?></td></tr>
				<tr><th>First and last start time</th><td><input type="time" name="raya_settings[slot_start]" value="<?php echo esc_attr( $s['slot_start'] ); ?>"> to <input type="time" name="raya_settings[slot_end]" value="<?php echo esc_attr( $s['slot_end'] ); ?>"></td></tr>
				<tr><th><label for="ss">Minutes between start times</label></th><td><input type="number" id="ss" name="raya_settings[slot_step]" value="<?php echo esc_attr( $s['slot_step'] ); ?>"></td></tr>
				<tr><th><label for="ml">Meeting length (minutes)</label></th><td><input type="number" id="ml" name="raya_settings[meeting_length]" value="<?php echo esc_attr( $s['meeting_length'] ); ?>"><p class="description">Used for the calendar invite and shown to the visitor.</p></td></tr>
				<tr><th><label for="br">Breaks</label></th><td><textarea id="br" rows="3" class="regular-text" name="raya_settings[breaks]" placeholder="12:00-13:00"><?php echo esc_textarea( $s['breaks'] ); ?></textarea><p class="description">One per line, like 12:00-13:00. No meetings start in a break.</p></td></tr>
				<tr><th><label for="sc">Meetings per time slot</label></th><td><input type="number" id="sc" min="1" name="raya_settings[slot_capacity]" value="<?php echo esc_attr( $s['slot_capacity'] ); ?>"><p class="description">1 = one meeting at a time. Use 2 or more if several colleagues take meetings.</p></td></tr>
				<tr><th><label for="mn">Minimum notice (hours)</label></th><td><input type="number" id="mn" min="0" name="raya_settings[min_notice]" value="<?php echo esc_attr( $s['min_notice'] ); ?>"><p class="description">How long before a meeting it can still be booked. 0 allows booking until the start time.</p></td></tr>
				<tr><th><label for="da">Bookable days ahead</label></th><td><input type="number" id="da" name="raya_settings[days_ahead]" value="<?php echo esc_attr( $s['days_ahead'] ); ?>"><p class="description">Number of open days shown to visitors.</p></td></tr>
				<tr><th>Confirmation</th><td><label><input type="checkbox" name="raya_settings[auto_confirm]" value="1" <?php checked( ! empty( $s['auto_confirm'] ) ); ?>> Confirm bookings automatically</label><p class="description">Off: new bookings are "Pending" until you confirm them in Meeting bookings. On: they are confirmed straight away.</p></td></tr>
				<tr><th><label for="bd">Closed dates</label></th><td><textarea id="bd" rows="4" class="large-text" name="raya_settings[blocked_dates]" placeholder="2026-12-25&#10;2026-12-26"><?php echo esc_textarea( $s['blocked_dates'] ); ?></textarea><p class="description">One date per line (YYYY-MM-DD). No meetings can be booked on these days.</p></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

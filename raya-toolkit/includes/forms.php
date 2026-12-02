<?php
/**
 * Form builder: every field, label and option of the quotation and meeting forms
 * is stored in the option "raya_forms" and edited in RAYA & Co. > Forms.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function raya_field_types() {
	return array(
		'text'     => 'Text',
		'email'    => 'Email',
		'tel'      => 'Phone',
		'number'   => 'Number',
		'date'     => 'Date',
		'textarea' => 'Long text',
		'select'   => 'Dropdown',
		'radio'    => 'Choice (one)',
		'checkbox' => 'Checkboxes (several)',
	);
}

function raya_forms_defaults() {
	$f = function ( $key, $type, $label, $o = array() ) {
		return array_merge( array( 'key' => $key, 'type' => $type, 'label' => $label, 'placeholder' => '', 'help' => '', 'required' => 0, 'enabled' => 1, 'width' => 'half', 'step' => 1, 'options' => '', 'core' => 1 ), $o );
	};
	return array(
		'quote'   => array(
			'tab_title'        => 'Request a quotation',
			'tab_sub'          => 'A written price for your styles, within 2 working days',
			'steps'            => array( 'Your company', 'Your styles', 'Logo and delivery', 'Design and notes' ),
			'show_styles'      => 1,
			'styles_note'      => 'Minimum 25 pieces per style',
			'branding_enabled' => 1,
			'branding_label'   => 'Logo and branding',
			'branding_options' => "Embroidery\nScreen print\nHeat transfer\nNo branding",
			'delivery_enabled' => 1,
			'delivery_label'   => 'Delivery term',
			'delivery_options' => array(
				array( 'title' => 'Not sure yet', 'desc' => 'We advise you in the quotation.', 'tag' => '' ),
				array( 'title' => 'DDP', 'desc' => 'Door to door. We handle transport and import.', 'tag' => 'Easiest' ),
				array( 'title' => 'CIF', 'desc' => 'We ship to your port of destination.', 'tag' => '' ),
				array( 'title' => 'FOB', 'desc' => 'On board at the port of shipment.', 'tag' => '' ),
			),
			'upload_enabled'   => 1,
			'upload_label'     => 'Add your logo or a design picture',
			'upload_help'      => 'Photo, sketch or screenshot. Up to 3 files, 5 MB each.',
			'fields'           => array(
				$f( 'company', 'text', 'Company name', array( 'required' => 1, 'placeholder' => 'Your company' ) ),
				$f( 'name', 'text', 'Contact person', array( 'required' => 1, 'placeholder' => 'Your full name' ) ),
				$f( 'email', 'email', 'Work email', array( 'required' => 1, 'placeholder' => 'name@company.nl' ) ),
				$f( 'phone', 'tel', 'Phone', array( 'placeholder' => '+31 6 1234 5678' ) ),
				$f( 'qty', 'number', 'Total quantity (pieces)', array( 'required' => 1, 'step' => 2 ) ),
				$f( 'date', 'date', 'Wanted by', array( 'step' => 2, 'help' => '' ) ),
				$f( 'notes', 'textarea', 'Notes', array( 'step' => 4, 'placeholder' => 'Sizes, colours, delivery address, anything else we should know.' ) ),
			),
			'submit'           => 'Send quotation request',
			'consent'          => 'By sending, you agree that we use your details to prepare your quotation, as described in our privacy policy.',
			'side_enabled'     => 1,
			'next_title'       => 'What happens next',
			'next'             => array(
				array( 'title' => 'Confirmation email', 'text' => 'You get a copy of your request straight away.' ),
				array( 'title' => 'Written quotation', 'text' => 'Price, delivery and payment terms within 2 working days.' ),
				array( 'title' => 'Sample for approval', 'text' => 'We make a sample with your logo before bulk production.' ),
			),
			'help_text'        => 'Questions first?',
			'help_link'        => 'Chat with us on WhatsApp',
		),
		'meeting' => array(
			'enabled'    => 1,
			'tab_title'  => 'Schedule a meeting',
			'tab_sub'    => '30 minutes by video, phone, at our office or at yours',
			'steps'      => array( 'Pick a day', 'Pick a time', 'How shall we meet?', 'Your details' ),
			'formats'    => "Video call\nAt our office\nAt your location\nPhone call",
			'fields'     => array(
				$f( 'company', 'text', 'Company name', array( 'required' => 1, 'step' => 4 ) ),
				$f( 'name', 'text', 'Contact person', array( 'required' => 1, 'step' => 4 ) ),
				$f( 'email', 'email', 'Work email', array( 'required' => 1, 'step' => 4 ) ),
				$f( 'phone', 'tel', 'Phone', array( 'required' => 1, 'step' => 4 ) ),
				$f( 'topic', 'textarea', 'What would you like to discuss?', array( 'step' => 4, 'width' => 'full', 'placeholder' => 'For example: uniforms for a restaurant team of 40, or workwear for a new site.' ) ),
			),
			'submit'     => 'Book this meeting',
			'next_title' => 'What happens next',
			'next'       => array(
				array( 'title' => 'Time reserved', 'text' => 'Your time is held for you straight away.' ),
				array( 'title' => 'Calendar invite', 'text' => 'You get an email with the details and a calendar file.' ),
				array( 'title' => 'We confirm', 'text' => 'We confirm the meeting by email, usually the same day.' ),
			),
		),
	);
}

function raya_forms() {
	$d = raya_forms_defaults();
	$s = get_option( 'raya_forms', array() );
	if ( ! is_array( $s ) ) {
		$s = array();
	}
	foreach ( array( 'quote', 'meeting' ) as $form ) {
		$d[ $form ] = array_merge( $d[ $form ], isset( $s[ $form ] ) && is_array( $s[ $form ] ) ? $s[ $form ] : array() );
	}
	return $d;
}

function raya_lines( $text ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) $text ) ), 'strlen' ) );
}

/** Enabled fields of a form, optionally for one step. */
function raya_form_fields( $form, $step = null ) {
	$cfg = raya_forms();
	$out = array();
	foreach ( (array) $cfg[ $form ]['fields'] as $f ) {
		if ( empty( $f['enabled'] ) ) {
			continue;
		}
		if ( null !== $step && (int) $f['step'] !== (int) $step ) {
			continue;
		}
		$out[] = $f;
	}
	return $out;
}

/** Input name used in the HTML form and in $_POST. */
function raya_field_name( $f ) {
	return ! empty( $f['core'] ) ? $f['key'] : 'cf[' . $f['key'] . ']';
}

/** Render one field. */
function raya_render_field( $f, $prefix ) {
	$name  = raya_field_name( $f );
	$id    = $prefix . '-' . $f['key'];
	$req   = ! empty( $f['required'] );
	$width = 'full' === $f['width'] ? ' full' : '';
	$attrs = ' data-name="' . esc_attr( $name ) . '" data-type="' . esc_attr( $f['type'] ) . '"' . ( $req ? ' data-required="1"' : '' ) . ' data-label="' . esc_attr( $f['label'] ) . '"';
	$label = esc_html( $f['label'] ) . ( $req ? ' <span class="req">*</span>' : ( in_array( $f['type'], array( 'date' ), true ) || 'date' === $f['key'] ? ' <span class="opt-t">(optional)</span>' : '' ) );
	$ph    = $f['placeholder'] ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '';
	$auto  = array( 'company' => 'organization', 'name' => 'name', 'email' => 'email', 'phone' => 'tel' );
	$ac    = isset( $auto[ $f['key'] ] ) && ! empty( $f['core'] ) ? ' autocomplete="' . $auto[ $f['key'] ] . '"' : '';
	$opts  = raya_lines( $f['options'] );
	$h     = '<div class="f' . $width . '"' . $attrs . '>';
	switch ( $f['type'] ) {
		case 'textarea':
			$h .= '<label for="' . esc_attr( $id ) . '">' . $label . '</label><textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $ph . '></textarea>';
			break;
		case 'select':
			$h .= '<label for="' . esc_attr( $id ) . '">' . $label . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">' . esc_html( $f['placeholder'] ? $f['placeholder'] : 'Choose…' ) . '</option>';
			foreach ( $opts as $o ) {
				$h .= '<option>' . esc_html( $o ) . '</option>';
			}
			$h .= '</select>';
			break;
		case 'radio':
		case 'checkbox':
			$h .= '<span class="lab">' . $label . '</span><div class="chips" role="group" aria-label="' . esc_attr( $f['label'] ) . '">';
			foreach ( $opts as $o ) {
				$h .= '<label class="chip ' . ( 'radio' === $f['type'] ? 'is-radio' : '' ) . '"><input type="' . $f['type'] . '" name="' . esc_attr( $name ) . ( 'checkbox' === $f['type'] ? '[]' : '' ) . '" value="' . esc_attr( $o ) . '"><span>' . esc_html( $o ) . '</span></label>';
			}
			$h .= '</div>';
			break;
		default:
			$type  = in_array( $f['type'], array( 'text', 'email', 'tel', 'number', 'date' ), true ) ? $f['type'] : 'text';
			$extra = 'number' === $type ? ' min="0" inputmode="numeric"' : '';
			$h    .= '<label for="' . esc_attr( $id ) . '">' . $label . '</label><input type="' . $type . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $ph . $ac . $extra . '>';
	}
	if ( 'qty' === $f['key'] && ! empty( $f['core'] ) ) {
		$h .= '<p class="hint" data-qty-hint>Minimum order: ' . (int) raya_settings()['min_total'] . ' pieces in total.</p>';
	} elseif ( $f['help'] ) {
		$h .= '<p class="hint">' . esc_html( $f['help'] ) . '</p>';
	}
	$h .= '<p class="err" data-err="' . esc_attr( $name ) . '"></p></div>';
	return $h;
}

/**
 * Read and validate submitted fields against the form config.
 *
 * @return array [ values(key=>value), extra(label=>value), errors(name=>msg) ]
 */
function raya_collect_fields( $form ) {
	$values = array();
	$extra  = array();
	$errors = array();
	$cf     = isset( $_POST['cf'] ) && is_array( $_POST['cf'] ) ? wp_unslash( $_POST['cf'] ) : array(); // phpcs:ignore
	foreach ( raya_form_fields( $form ) as $f ) {
		$name = raya_field_name( $f );
		$raw  = ! empty( $f['core'] ) ? ( isset( $_POST[ $f['key'] ] ) ? wp_unslash( $_POST[ $f['key'] ] ) : '' ) : ( isset( $cf[ $f['key'] ] ) ? $cf[ $f['key'] ] : '' ); // phpcs:ignore
		if ( 'checkbox' === $f['type'] ) {
			$allowed = raya_lines( $f['options'] );
			$v       = implode( ', ', array_intersect( array_map( 'sanitize_text_field', (array) $raw ), $allowed ) );
		} elseif ( 'textarea' === $f['type'] ) {
			$v = mb_substr( sanitize_textarea_field( (string) $raw ), 0, 4000 );
		} else {
			$v = mb_substr( sanitize_text_field( (string) $raw ), 0, 200 );
			if ( in_array( $f['type'], array( 'select', 'radio' ), true ) && '' !== $v && ! in_array( $v, raya_lines( $f['options'] ), true ) ) {
				$v = '';
			}
		}
		if ( 'email' === $f['type'] && '' !== $v ) {
			$v = sanitize_email( $v );
			if ( ! is_email( $v ) ) {
				$errors[ $name ] = 'Enter a valid email, like name@company.com.';
			}
		}
		if ( ! empty( $f['required'] ) && '' === $v && empty( $errors[ $name ] ) ) {
			$errors[ $name ] = 'Please fill in ' . strtolower( $f['label'] ) . '.';
		}
		$values[ $f['key'] ] = $v;
		if ( empty( $f['core'] ) ) {
			$extra[ $f['label'] ] = $v;
		}
	}
	return array( $values, $extra, $errors );
}

/* ------------------------------------------------------------------ */
/* Admin: RAYA & Co. > Forms                                           */
/* ------------------------------------------------------------------ */
add_action( 'admin_menu', function () {
	add_submenu_page( 'raya', 'Forms', 'Forms', 'manage_options', 'raya-forms', 'raya_render_forms_page' );
}, 20 );

add_action( 'admin_post_raya_save_forms', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'raya_forms' ) ) {
		wp_die( 'Not allowed.' );
	}
	if ( ! empty( $_POST['reset'] ) ) {
		delete_option( 'raya_forms' );
	} else {
		update_option( 'raya_forms', raya_sanitize_forms( wp_unslash( $_POST['raya_forms'] ?? array() ) ), false ); // phpcs:ignore
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'raya-forms', 'saved' => 1, 'tab' => sanitize_key( $_POST['tab'] ?? 'quote' ) ), admin_url( 'admin.php' ) ) );
	exit;
} );

function raya_sanitize_forms( $in ) {
	$d   = raya_forms_defaults();
	$out = array();
	$txt = function ( $v ) { return sanitize_text_field( (string) $v ); };
	foreach ( array( 'quote', 'meeting' ) as $form ) {
		$src = isset( $in[ $form ] ) && is_array( $in[ $form ] ) ? $in[ $form ] : array();
		$o   = array();
		foreach ( $d[ $form ] as $k => $def ) {
			if ( in_array( $k, array( 'fields', 'steps', 'next', 'delivery_options' ), true ) ) {
				continue;
			}
			if ( is_int( $def ) ) {
				$o[ $k ] = empty( $src[ $k ] ) ? 0 : 1;
			} elseif ( in_array( $k, array( 'branding_options', 'formats' ), true ) ) {
				$o[ $k ] = implode( "\n", array_map( $txt, raya_lines( $src[ $k ] ?? '' ) ) );
			} else {
				$o[ $k ] = isset( $src[ $k ] ) ? $txt( $src[ $k ] ) : $def;
			}
		}
		$o['steps'] = array();
		foreach ( $d[ $form ]['steps'] as $i => $def ) {
			$o['steps'][ $i ] = isset( $src['steps'][ $i ] ) && '' !== trim( $src['steps'][ $i ] ) ? $txt( $src['steps'][ $i ] ) : $def;
		}
		$o['next'] = array();
		foreach ( (array) ( $src['next'] ?? array() ) as $n ) {
			if ( '' !== trim( $n['title'] ?? '' ) ) {
				$o['next'][] = array( 'title' => $txt( $n['title'] ), 'text' => $txt( $n['text'] ?? '' ) );
			}
		}
		if ( 'quote' === $form ) {
			$o['delivery_options'] = array();
			foreach ( (array) ( $src['delivery_options'] ?? array() ) as $n ) {
				if ( '' !== trim( $n['title'] ?? '' ) ) {
					$o['delivery_options'][] = array( 'title' => $txt( $n['title'] ), 'desc' => $txt( $n['desc'] ?? '' ), 'tag' => $txt( $n['tag'] ?? '' ) );
				}
			}
		}
		// Fields.
		$core   = array();
		foreach ( $d[ $form ]['fields'] as $cf ) {
			$core[ $cf['key'] ] = $cf;
		}
		$fields = array();
		$seen   = array();
		foreach ( (array) ( $src['fields'] ?? array() ) as $f ) {
			$key = sanitize_key( $f['key'] ?? '' );
			$is_core = isset( $core[ $key ] ) && ! empty( $f['core'] );
			if ( ! $is_core ) {
				if ( '' === trim( $f['label'] ?? '' ) ) {
					continue;
				}
				if ( ! $key || isset( $core[ $key ] ) ) {
					$key = 'f_' . substr( md5( $f['label'] . microtime() ), 0, 6 );
				}
			}
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = 1;
			$type = $is_core ? $core[ $key ]['type'] : ( array_key_exists( $f['type'] ?? '', raya_field_types() ) ? $f['type'] : 'text' );
			$fields[] = array(
				'key'         => $key,
				'type'        => $type,
				'label'       => $txt( $f['label'] ?? '' ) ?: ( $is_core ? $core[ $key ]['label'] : 'Field' ),
				'placeholder' => $txt( $f['placeholder'] ?? '' ),
				'help'        => $txt( $f['help'] ?? '' ),
				'required'    => ( 'email' === $key && $is_core ) ? 1 : ( empty( $f['required'] ) ? 0 : 1 ),
				'enabled'     => ( 'email' === $key && $is_core ) ? 1 : ( empty( $f['enabled'] ) ? 0 : 1 ),
				'width'       => ( $f['width'] ?? '' ) === 'full' ? 'full' : 'half',
				'step'        => 'quote' === $form ? max( 1, min( 4, (int) ( $f['step'] ?? 1 ) ) ) : 4,
				'options'     => implode( "\n", array_map( $txt, raya_lines( $f['options'] ?? '' ) ) ),
				'core'        => $is_core ? 1 : 0,
			);
		}
		// Core fields can never disappear.
		foreach ( $core as $k => $cf ) {
			if ( ! isset( $seen[ $k ] ) ) {
				$fields[] = $cf;
			}
		}
		$o['fields'] = $fields;
		$out[ $form ] = $o;
	}
	return $out;
}

function raya_render_forms_page() {
	$cfg   = raya_forms();
	$tab   = isset( $_GET['tab'] ) && 'meeting' === $_GET['tab'] ? 'meeting' : 'quote'; // phpcs:ignore
	$types = raya_field_types();
	$in    = function ( $name, $value, $cls = 'regular-text' ) {
		return '<input type="text" class="' . $cls . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
	};
	$chk   = function ( $name, $on ) {
		return '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( $on, 1, false ) . '>';
	};
	?>
	<div class="wrap raya-forms-admin">
		<h1>Forms</h1>
		<p>Change the fields, labels and options of the quotation and meeting forms on the <a href="<?php echo esc_url( raya_page_url( 'quote' ) ); ?>" target="_blank">Quotation and meeting</a> page. Opening hours and booking rules are in <a href="<?php echo esc_url( admin_url( 'admin.php?page=raya-settings#booking' ) ); ?>">Settings</a>.</p>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore ?><div class="notice notice-success is-dismissible"><p>Saved.</p></div><?php endif; ?>
		<h2 class="nav-tab-wrapper">
			<a href="#quote" class="nav-tab <?php echo 'quote' === $tab ? 'nav-tab-active' : ''; ?>" data-t="quote">Quotation form</a>
			<a href="#meeting" class="nav-tab <?php echo 'meeting' === $tab ? 'nav-tab-active' : ''; ?>" data-t="meeting">Meeting booking form</a>
		</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="raya_save_forms">
			<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>" id="raya-tab">
			<?php wp_nonce_field( 'raya_forms' ); ?>
			<?php foreach ( array( 'quote', 'meeting' ) as $form ) : $c = $cfg[ $form ]; $p = 'raya_forms[' . $form . ']'; ?>
			<div class="raya-tabpane" data-pane="<?php echo esc_attr( $form ); ?>" <?php echo $tab === $form ? '' : 'hidden'; ?>>
				<h2>General</h2>
				<table class="form-table">
					<?php if ( 'meeting' === $form ) : ?>
					<tr><th>Show the meeting tab</th><td><label><?php echo $chk( $p . '[enabled]', $c['enabled'] ); // phpcs:ignore ?> Visitors can book a meeting</label></td></tr>
					<?php endif; ?>
					<tr><th>Tab title</th><td><?php echo $in( $p . '[tab_title]', $c['tab_title'] ); // phpcs:ignore ?></td></tr>
					<tr><th>Tab subtitle</th><td><?php echo $in( $p . '[tab_sub]', $c['tab_sub'], 'large-text' ); // phpcs:ignore ?></td></tr>
					<tr><th>Step titles</th><td><?php foreach ( $c['steps'] as $i => $st ) { echo '<p><span class="raya-n">0' . ( $i + 1 ) . '</span> ' . $in( $p . '[steps][' . $i . ']', $st ) . '</p>'; } // phpcs:ignore ?></td></tr>
					<tr><th>Send button</th><td><?php echo $in( $p . '[submit]', $c['submit'] ); // phpcs:ignore ?></td></tr>
					<?php if ( 'quote' === $form ) : ?>
					<tr><th>Text next to the button</th><td><?php echo $in( $p . '[consent]', $c['consent'], 'large-text' ); // phpcs:ignore ?></td></tr>
					<?php else : ?>
					<tr><th>Meeting formats</th><td><textarea class="large-text" rows="4" name="<?php echo esc_attr( $p . '[formats]' ); ?>"><?php echo esc_textarea( $c['formats'] ); ?></textarea><p class="description">One per line. The first one is selected by default.</p></td></tr>
					<?php endif; ?>
				</table>

				<?php if ( 'quote' === $form ) : ?>
				<h2>Styles, logo and delivery</h2>
				<table class="form-table">
					<tr><th>Styles list</th><td><label><?php echo $chk( $p . '[show_styles]', $c['show_styles'] ); // phpcs:ignore ?> Show the styles the visitor added on the Products page</label><p><?php echo $in( $p . '[styles_note]', $c['styles_note'] ); // phpcs:ignore ?> <span class="description">small note next to the step title</span></p></td></tr>
					<tr><th>Logo options</th><td><label><?php echo $chk( $p . '[branding_enabled]', $c['branding_enabled'] ); // phpcs:ignore ?> Show</label><p><?php echo $in( $p . '[branding_label]', $c['branding_label'] ); // phpcs:ignore ?></p><textarea class="regular-text" rows="4" name="<?php echo esc_attr( $p . '[branding_options]' ); ?>"><?php echo esc_textarea( $c['branding_options'] ); ?></textarea><p class="description">One option per line.</p></td></tr>
					<tr><th>Delivery options</th><td><label><?php echo $chk( $p . '[delivery_enabled]', $c['delivery_enabled'] ); // phpcs:ignore ?> Show</label><p><?php echo $in( $p . '[delivery_label]', $c['delivery_label'] ); // phpcs:ignore ?></p>
						<table class="widefat raya-rep" data-rep="delivery"><thead><tr><th>Title</th><th>Description</th><th>Tag (optional)</th><th></th></tr></thead><tbody>
						<?php foreach ( array_merge( $c['delivery_options'], array( array( 'title' => '', 'desc' => '', 'tag' => '' ) ) ) as $i => $o ) : ?>
							<tr><td><?php echo $in( $p . '[delivery_options][' . $i . '][title]', $o['title'], 'widefat' ); // phpcs:ignore ?></td><td><?php echo $in( $p . '[delivery_options][' . $i . '][desc]', $o['desc'], 'widefat' ); // phpcs:ignore ?></td><td><?php echo $in( $p . '[delivery_options][' . $i . '][tag]', $o['tag'], 'widefat' ); // phpcs:ignore ?></td><td class="raya-move"><button type="button" class="button-link" data-up>↑</button> <button type="button" class="button-link" data-down>↓</button></td></tr>
						<?php endforeach; ?>
						</tbody></table><p class="description">The first option is selected by default. Leave the title empty to remove an option. The empty row adds a new one.</p></td></tr>
					<tr><th>Upload box</th><td><label><?php echo $chk( $p . '[upload_enabled]', $c['upload_enabled'] ); // phpcs:ignore ?> Show</label><p><?php echo $in( $p . '[upload_label]', $c['upload_label'] ); // phpcs:ignore ?></p><p><?php echo $in( $p . '[upload_help]', $c['upload_help'], 'large-text' ); // phpcs:ignore ?></p></td></tr>
				</table>
				<?php endif; ?>

				<h2>Fields</h2>
				<p class="description">Turn fields on or off, make them required, change labels, or add your own fields. Built-in fields can be hidden but not deleted. <?php echo 'quote' === $form ? '"Step" sets in which part of the form the field appears.' : 'All fields appear in step 04 (Your details).'; ?></p>
				<table class="widefat raya-fields" data-form="<?php echo esc_attr( $form ); ?>">
					<thead><tr><th style="width:52px">Show</th><th>Label</th><th style="width:140px">Type</th><th>Placeholder</th><th>Help text</th><th style="width:70px">Required</th><th style="width:90px">Width</th><?php if ( 'quote' === $form ) : ?><th style="width:70px">Step</th><?php endif; ?><th>Options (one per line)</th><th style="width:90px"></th></tr></thead>
					<tbody>
					<?php foreach ( $c['fields'] as $i => $f ) { raya_admin_field_row( $form, $i, $f, $types ); } ?>
					</tbody>
				</table>
				<p><button type="button" class="button" data-add-field="<?php echo esc_attr( $form ); ?>">+ Add field</button></p>
				<script type="text/template" id="raya-row-<?php echo esc_attr( $form ); ?>"><?php raya_admin_field_row( $form, '__i__', array( 'key' => '', 'type' => 'text', 'label' => '', 'placeholder' => '', 'help' => '', 'required' => 0, 'enabled' => 1, 'width' => 'half', 'step' => 'quote' === $form ? 4 : 4, 'options' => '', 'core' => 0 ), $types ); ?></script>

				<h2>Side panel</h2>
				<table class="form-table">
					<?php if ( 'quote' === $form ) : ?>
					<tr><th>Side panel</th><td><label><?php echo $chk( $p . '[side_enabled]', $c['side_enabled'] ); // phpcs:ignore ?> Show the summary and "what happens next" next to the form</label></td></tr>
					<tr><th>Help line</th><td><?php echo $in( $p . '[help_text]', $c['help_text'] ); // phpcs:ignore ?> <?php echo $in( $p . '[help_link]', $c['help_link'] ); // phpcs:ignore ?><p class="description">Links to your WhatsApp number from Settings.</p></td></tr>
					<?php endif; ?>
					<tr><th>Title</th><td><?php echo $in( $p . '[next_title]', $c['next_title'] ); // phpcs:ignore ?></td></tr>
					<tr><th>Steps</th><td>
						<?php foreach ( array_merge( $c['next'], array( array( 'title' => '', 'text' => '' ) ) ) as $i => $n ) : ?>
						<p><?php echo $in( $p . '[next][' . $i . '][title]', $n['title'] ); // phpcs:ignore ?> <?php echo $in( $p . '[next][' . $i . '][text]', $n['text'], 'large-text' ); // phpcs:ignore ?></p>
						<?php endforeach; ?>
						<p class="description">Leave a title empty to remove a step.</p>
					</td></tr>
				</table>
			</div>
			<?php endforeach; ?>
			<p class="submit"><button class="button button-primary button-large">Save forms</button> <button class="button" name="reset" value="1" onclick="return confirm('Reset both forms to the original fields and texts?')">Reset to default</button></p>
		</form>
	</div>
	<style>
		.raya-forms-admin .raya-fields td{vertical-align:top}
		.raya-forms-admin .raya-fields input[type=text],.raya-forms-admin .raya-fields select,.raya-forms-admin .raya-fields textarea{width:100%}
		.raya-forms-admin .raya-fields textarea{min-height:34px;height:34px}
		.raya-forms-admin .raya-fields tr.off td{opacity:.55}
		.raya-forms-admin .raya-fields .core-badge{display:inline-block;font-size:11px;color:#50575e;background:#f0f0f1;border-radius:3px;padding:0 6px;margin-top:4px}
		.raya-forms-admin .raya-n{display:inline-block;width:26px;font:600 12px monospace;color:#1e3f8f}
		.raya-forms-admin .raya-move button{font-size:16px;text-decoration:none}
		.raya-forms-admin .raya-move .del{color:#b32d2e}
	</style>
	<script>
	(function(){
		document.querySelectorAll('.raya-forms-admin .nav-tab').forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();var t=a.dataset.t;document.getElementById('raya-tab').value=t;document.querySelectorAll('.raya-forms-admin .nav-tab').forEach(function(x){x.classList.toggle('nav-tab-active',x===a)});document.querySelectorAll('.raya-tabpane').forEach(function(p){p.hidden=p.dataset.pane!==t});});});
		var n=1000;
		document.querySelectorAll('[data-add-field]').forEach(function(b){b.addEventListener('click',function(){var f=b.dataset.addField;var tpl=document.getElementById('raya-row-'+f).innerHTML.replace(/__i__/g,String(n++));var tb=document.querySelector('.raya-fields[data-form="'+f+'"] tbody');tb.insertAdjacentHTML('beforeend',tpl);tb.lastElementChild.querySelector('input[type=text]').focus();});});
		document.addEventListener('click',function(e){var b=e.target.closest('[data-up],[data-down],[data-del]');if(!b)return;var tr=b.closest('tr');
			if(b.hasAttribute('data-del')){if(confirm('Delete this field?'))tr.remove();return;}
			if(b.hasAttribute('data-up')&&tr.previousElementSibling)tr.parentNode.insertBefore(tr,tr.previousElementSibling);
			if(b.hasAttribute('data-down')&&tr.nextElementSibling)tr.parentNode.insertBefore(tr.nextElementSibling,tr);
			renumber(tr.parentNode);});
		document.addEventListener('change',function(e){if(e.target.matches('.raya-fields input[type=checkbox][name$="[enabled]"]'))e.target.closest('tr').classList.toggle('off',!e.target.checked);});
		function renumber(tb){Array.prototype.forEach.call(tb.children,function(tr,i){tr.querySelectorAll('[name]').forEach(function(el){el.name=el.name.replace(/\[(fields|delivery_options)\]\[[^\]]+\]/,'[$1]['+i+']');});});}
		document.querySelector('.raya-forms-admin form').addEventListener('submit',function(){document.querySelectorAll('.raya-fields tbody, .raya-rep tbody').forEach(renumber);});
	})();
	</script>
	<?php
}

function raya_admin_field_row( $form, $i, $f, $types ) {
	$p    = 'raya_forms[' . $form . '][fields][' . $i . ']';
	$core = ! empty( $f['core'] );
	$lock = $core && 'email' === $f['key'];
	$opt  = in_array( $f['type'], array( 'select', 'radio', 'checkbox' ), true );
	echo '<tr class="' . ( empty( $f['enabled'] ) ? 'off' : '' ) . '">';
	echo '<td><input type="hidden" name="' . esc_attr( $p . '[enabled]' ) . '" value="0"><input type="checkbox" name="' . esc_attr( $p . '[enabled]' ) . '" value="1" ' . checked( ! empty( $f['enabled'] ), true, false ) . ( $lock ? ' onclick="return false"' : '' ) . '>'
		. '<input type="hidden" name="' . esc_attr( $p . '[key]' ) . '" value="' . esc_attr( $f['key'] ) . '"><input type="hidden" name="' . esc_attr( $p . '[core]' ) . '" value="' . ( $core ? 1 : 0 ) . '"></td>';
	echo '<td><input type="text" name="' . esc_attr( $p . '[label]' ) . '" value="' . esc_attr( $f['label'] ) . '" placeholder="Label">' . ( $core ? '<span class="core-badge">built-in</span>' : '' ) . '</td>';
	echo '<td>';
	if ( $core ) {
		echo '<input type="hidden" name="' . esc_attr( $p . '[type]' ) . '" value="' . esc_attr( $f['type'] ) . '">' . esc_html( $types[ $f['type'] ] ?? $f['type'] );
	} else {
		echo '<select name="' . esc_attr( $p . '[type]' ) . '">';
		foreach ( $types as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $f['type'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
	}
	echo '</td>';
	echo '<td><input type="text" name="' . esc_attr( $p . '[placeholder]' ) . '" value="' . esc_attr( $f['placeholder'] ) . '"></td>';
	echo '<td><input type="text" name="' . esc_attr( $p . '[help]' ) . '" value="' . esc_attr( $f['help'] ) . '"></td>';
	echo '<td><input type="hidden" name="' . esc_attr( $p . '[required]' ) . '" value="0"><input type="checkbox" name="' . esc_attr( $p . '[required]' ) . '" value="1" ' . checked( ! empty( $f['required'] ), true, false ) . ( $lock ? ' onclick="return false"' : '' ) . '></td>';
	echo '<td><select name="' . esc_attr( $p . '[width]' ) . '"><option value="half">Half</option><option value="full" ' . selected( $f['width'], 'full', false ) . '>Full</option></select></td>';
	if ( 'quote' === $form ) {
		echo '<td><select name="' . esc_attr( $p . '[step]' ) . '">';
		for ( $s = 1; $s <= 4; $s++ ) {
			echo '<option value="' . $s . '" ' . selected( (int) $f['step'], $s, false ) . '>0' . $s . '</option>';
		}
		echo '</select></td>';
	} else {
		echo '<input type="hidden" name="' . esc_attr( $p . '[step]' ) . '" value="4">';
	}
	echo '<td>' . ( $core && ! $opt ? '<span class="description">—</span><input type="hidden" name="' . esc_attr( $p . '[options]' ) . '" value="">' : '<textarea name="' . esc_attr( $p . '[options]' ) . '" placeholder="Only for dropdown, choice, checkboxes">' . esc_textarea( $f['options'] ) . '</textarea>' ) . '</td>';
	echo '<td class="raya-move"><button type="button" class="button-link" data-up title="Move up">↑</button> <button type="button" class="button-link" data-down title="Move down">↓</button>' . ( $core ? '' : ' <button type="button" class="button-link del" data-del title="Delete">✕</button>' ) . '</td>';
	echo '</tr>';
}

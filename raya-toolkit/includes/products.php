<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'raya_register_product_types' );

function raya_register_product_types() {
	register_post_type( 'raya_product', array(
		'labels'        => array(
			'name'          => 'Products',
			'singular_name' => 'Product',
			'add_new_item'  => 'Add product',
			'edit_item'     => 'Edit product',
			'all_items'     => 'All products',
		),
		'public'        => false,
		'show_ui'       => true,
		'show_in_menu'  => false,
		'show_in_rest'  => true,
		'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
		'menu_icon'     => 'dashicons-products',
	) );
	register_taxonomy( 'raya_cat', 'raya_product', array(
		'labels'            => array( 'name' => 'Product categories', 'singular_name' => 'Product category' ),
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'hierarchical'      => true,
		'show_in_rest'      => true,
	) );
}

function raya_colour_map() {
	return array(
		'Navy'       => '#1b2a4a',
		'Grey'       => '#8a9099',
		'Orange'     => '#e8590c',
		'Black'      => '#111418',
		'Yellow'     => '#e2d100',
		'White'      => '#ffffff',
		'Beige'      => '#cdbb97',
		'Royal blue' => '#2f5bd0',
		'Light blue' => '#9db9da',
		'Charcoal'   => '#3a3d42',
		'Olive'      => '#5b5e45',
		'Natural'    => '#d8cdb8',
		'Check'      => '#9a9a9a',
	);
}

/**
 * All products, ready for the catalogue and the quote form.
 */
function raya_get_products() {
	$posts = get_posts( array(
		'post_type'      => 'raya_product',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	) );
	$out   = array();
	foreach ( $posts as $p ) {
		$terms   = get_the_terms( $p->ID, 'raya_cat' );
		$cat     = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
		$colours = array();
		foreach ( (array) get_post_meta( $p->ID, '_raya_colours', true ) as $c ) {
			if ( empty( $c['name'] ) ) {
				continue;
			}
			$img       = ! empty( $c['image'] ) ? wp_get_attachment_image_url( (int) $c['image'], 'large' ) : '';
			$colours[] = array(
				'name'  => $c['name'],
				'hex'   => ! empty( $c['hex'] ) ? $c['hex'] : '#cccccc',
				'image' => $img ? $img : '',
			);
		}
		$thumb = get_the_post_thumbnail_url( $p->ID, 'large' );
		$out[] = array(
			'id'      => $p->ID,
			'code'    => get_post_meta( $p->ID, '_raya_code', true ),
			'name'    => get_the_title( $p ),
			'cat'     => $cat,
			'glyph'   => get_post_meta( $p->ID, '_raya_glyph', true ) ?: 'shirt',
			'fabric'  => get_post_meta( $p->ID, '_raya_fabric', true ),
			'desc'    => get_post_meta( $p->ID, '_raya_desc', true ),
			'sizes'   => get_post_meta( $p->ID, '_raya_sizes', true ),
			'image'   => $thumb ? $thumb : '',
			'colours' => $colours,
		);
	}
	return $out;
}

/* ------------------------------------------------------------------ */
/* Product edit screen                                                 */
/* ------------------------------------------------------------------ */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'raya_product_details', 'Product details', 'raya_product_box', 'raya_product', 'normal', 'high' );
	add_meta_box( 'raya_product_colours', 'Colour variations', 'raya_colours_box', 'raya_product', 'normal', 'high' );
} );

function raya_product_box( $post ) {
	wp_nonce_field( 'raya_product_save', 'raya_product_nonce' );
	$f      = function ( $k ) use ( $post ) {
		return esc_attr( get_post_meta( $post->ID, $k, true ) );
	};
	$glyphs = array_keys( raya_glyph_paths() );
	$cur    = get_post_meta( $post->ID, '_raya_glyph', true );
	?>
	<table class="form-table">
		<tr><th><label for="raya_code">Style code</label></th><td><input id="raya_code" name="raya_code" value="<?php echo $f( '_raya_code' ); ?>" placeholder="HR-201"></td></tr>
		<tr><th><label for="raya_fabric">Fabric</label></th><td><input class="large-text" id="raya_fabric" name="raya_fabric" value="<?php echo $f( '_raya_fabric' ); ?>"><p class="description">Leave empty to show the range text instead.</p></td></tr>
		<tr><th><label for="raya_desc">Range text</label></th><td><input class="large-text" id="raya_desc" name="raya_desc" value="<?php echo $f( '_raya_desc' ); ?>"></td></tr>
		<tr><th><label for="raya_sizes">Sizes</label></th><td><input id="raya_sizes" name="raya_sizes" value="<?php echo $f( '_raya_sizes' ); ?>" placeholder="S to 4XL"></td></tr>
		<tr><th><label for="raya_glyph">Drawing (when a colour has no photo)</label></th><td><select id="raya_glyph" name="raya_glyph"><?php foreach ( $glyphs as $g ) : ?><option value="<?php echo esc_attr( $g ); ?>" <?php selected( $cur, $g ); ?>><?php echo esc_html( ucfirst( $g ) ); ?></option><?php endforeach; ?></select></td></tr>
	</table>
	<p class="description">The featured image is the main photo of the card. Each colour below can have its own photo: clicking that colour on the website swaps the photo.</p>
	<?php
}

function raya_colours_box( $post ) {
	$rows = (array) get_post_meta( $post->ID, '_raya_colours', true );
	$rows = array_values( array_filter( $rows, 'is_array' ) );
	?>
	<style>
		.raya-cv{width:100%;border-collapse:collapse}.raya-cv td,.raya-cv th{padding:6px;border-bottom:1px solid #e2e4e7;text-align:left;vertical-align:middle}
		.raya-cv .pv{width:64px;height:52px;background:#f1f3f6 center/cover no-repeat;border:1px solid #d9dde3;display:inline-block;vertical-align:middle}
		.raya-cv input[type=color]{width:44px;height:32px;padding:0;border:1px solid #ccc}
	</style>
	<table class="raya-cv" id="rayaCv">
		<thead><tr><th>Colour name</th><th>Swatch</th><th>Photo for this colour</th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $rows as $i => $r ) : raya_colour_row( $i, $r ); endforeach; ?>
		</tbody>
	</table>
	<p><button type="button" class="button" id="rayaCvAdd">Add colour</button></p>
	<script type="text/html" id="tmpl-raya-cv"><?php raya_colour_row( '__i__', array() ); ?></script>
	<script>
	(function(){
		var body=document.querySelector('#rayaCv tbody'),n=<?php echo (int) count( $rows ); ?>;
		document.getElementById('rayaCvAdd').addEventListener('click',function(){
			var t=document.getElementById('tmpl-raya-cv').innerHTML.replace(/__i__/g,'n'+(n++));
			body.insertAdjacentHTML('beforeend',t);
		});
		body.addEventListener('click',function(e){
			var row=e.target.closest('tr'); if(!row) return;
			if(e.target.classList.contains('raya-rm')){row.remove();return;}
			if(e.target.classList.contains('raya-pick')){
				var fr=wp.media({title:'Photo for this colour',multiple:false,library:{type:'image'}});
				fr.on('select',function(){var a=fr.state().get('selection').first().toJSON();row.querySelector('.raya-img').value=a.id;row.querySelector('.pv').style.backgroundImage='url('+(a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url)+')';});
				fr.open();
			}
			if(e.target.classList.contains('raya-clear')){row.querySelector('.raya-img').value='';row.querySelector('.pv').style.backgroundImage='';}
		});
	})();
	</script>
	<?php
}

function raya_colour_row( $i, $r ) {
	$name = isset( $r['name'] ) ? $r['name'] : '';
	$hex  = isset( $r['hex'] ) ? $r['hex'] : '#cccccc';
	$img  = isset( $r['image'] ) ? (int) $r['image'] : 0;
	$url  = $img ? wp_get_attachment_image_url( $img, 'thumbnail' ) : '';
	echo '<tr>';
	echo '<td><input name="raya_colours[' . esc_attr( $i ) . '][name]" value="' . esc_attr( $name ) . '" placeholder="Navy"></td>';
	echo '<td><input type="color" name="raya_colours[' . esc_attr( $i ) . '][hex]" value="' . esc_attr( $hex ) . '"></td>';
	echo '<td><span class="pv" style="' . ( $url ? 'background-image:url(' . esc_url( $url ) . ')' : '' ) . '"></span> <input type="hidden" class="raya-img" name="raya_colours[' . esc_attr( $i ) . '][image]" value="' . esc_attr( $img ? $img : '' ) . '"> <button type="button" class="button raya-pick">Choose photo</button> <button type="button" class="button-link raya-clear">Remove photo</button></td>';
	echo '<td><button type="button" class="button-link-delete raya-rm">Delete</button></td>';
	echo '</tr>';
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$s = get_current_screen();
	if ( $s && 'raya_product' === $s->post_type ) {
		wp_enqueue_media();
	}
} );

add_action( 'save_post_raya_product', function ( $post_id ) {
	if ( ! isset( $_POST['raya_product_nonce'] ) || ! wp_verify_nonce( $_POST['raya_product_nonce'], 'raya_product_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	foreach ( array( 'code', 'fabric', 'desc', 'sizes', 'glyph' ) as $k ) {
		if ( isset( $_POST[ 'raya_' . $k ] ) ) {
			update_post_meta( $post_id, '_raya_' . $k, sanitize_text_field( wp_unslash( $_POST[ 'raya_' . $k ] ) ) );
		}
	}
	$rows = array();
	if ( ! empty( $_POST['raya_colours'] ) && is_array( $_POST['raya_colours'] ) ) {
		foreach ( wp_unslash( $_POST['raya_colours'] ) as $r ) {
			$name = isset( $r['name'] ) ? sanitize_text_field( $r['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$rows[] = array(
				'name'  => $name,
				'hex'   => sanitize_hex_color( isset( $r['hex'] ) ? $r['hex'] : '' ) ?: '#cccccc',
				'image' => isset( $r['image'] ) ? absint( $r['image'] ) : 0,
			);
		}
	}
	update_post_meta( $post_id, '_raya_colours', $rows );
} );

/* Admin list columns */
add_filter( 'manage_raya_product_posts_columns', function ( $c ) {
	$new = array();
	foreach ( $c as $k => $v ) {
		if ( 'title' === $k ) {
			$new['raya_thumb'] = '';
			$new['raya_code']  = 'Code';
		}
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['raya_colours'] = 'Colours';
		}
	}
	unset( $new['date'] );
	return $new;
} );
add_action( 'manage_raya_product_posts_custom_column', function ( $col, $id ) {
	if ( 'raya_code' === $col ) {
		echo '<code>' . esc_html( get_post_meta( $id, '_raya_code', true ) ) . '</code>';
	}
	if ( 'raya_thumb' === $col ) {
		echo get_the_post_thumbnail( $id, array( 48, 48 ) ); // phpcs:ignore
	}
	if ( 'raya_colours' === $col ) {
		foreach ( (array) get_post_meta( $id, '_raya_colours', true ) as $c ) {
			if ( is_array( $c ) && ! empty( $c['name'] ) ) {
				echo '<span title="' . esc_attr( $c['name'] ) . '" style="display:inline-block;width:14px;height:14px;border-radius:50%;border:1px solid #4a5260;margin-right:3px;background:' . esc_attr( $c['hex'] ) . '"></span>';
			}
		}
	}
}, 10, 2 );

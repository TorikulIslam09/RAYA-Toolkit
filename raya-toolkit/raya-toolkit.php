<?php
/**
 * Plugin Name: RAYA Toolkit
 * Description: Products with colour variations, quotation requests and meeting booking for RAYA &amp; Co. Adds Elementor widgets: Product Catalogue, Quotation &amp; Meeting. Emails go to both the client and the admin.
 * Version: 1.0.0
 * Author: RAYA &amp; Co.
 * Text Domain: raya
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RAYA_VERSION', '1.0.0' );
define( 'RAYA_FILE', __FILE__ );
define( 'RAYA_DIR', plugin_dir_path( __FILE__ ) );
define( 'RAYA_URL', plugin_dir_url( __FILE__ ) );

require_once RAYA_DIR . 'includes/settings.php';
require_once RAYA_DIR . 'includes/forms.php';
require_once RAYA_DIR . 'includes/smtp.php';
require_once RAYA_DIR . 'includes/products.php';
require_once RAYA_DIR . 'includes/requests.php';
require_once RAYA_DIR . 'includes/emails.php';
require_once RAYA_DIR . 'includes/ajax.php';

/* ------------------------------------------------------------------ */
/* Assets                                                              */
/* ------------------------------------------------------------------ */
/* Our own fonts are loaded below; skip Elementor's Roboto defaults. */
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'raya-fonts', 'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&family=Jost:wght@500;600&display=swap', array(), null );
	wp_enqueue_style( 'raya', RAYA_URL . 'assets/raya.css', array(), filemtime( RAYA_DIR . 'assets/raya.css' ) );
	wp_register_script( 'raya', RAYA_URL . 'assets/raya.js', array(), filemtime( RAYA_DIR . 'assets/raya.js' ), true );
	wp_localize_script( 'raya', 'RAYA', raya_public_config() );
	wp_enqueue_script( 'raya' );
}, 20 );

/* Same look inside the Elementor editor preview. */
add_action( 'elementor/preview/enqueue_styles', function () {
	wp_enqueue_style( 'raya', RAYA_URL . 'assets/raya.css', array(), filemtime( RAYA_DIR . 'assets/raya.css' ) );
} );

function raya_public_config() {
	$s = raya_settings();
	return array(
		'ajax'        => admin_url( 'admin-ajax.php' ),
		'nonce'       => wp_create_nonce( 'raya_public' ),
		'minTotal'    => (int) $s['min_total'],
		'minPerStyle' => (int) $s['min_per_style'],
		'replyTime'   => $s['reply_time'],
		'quoteUrl'    => raya_page_url( 'quote' ),
		'productsUrl' => raya_page_url( 'products' ),
		'colours'     => raya_colour_map(),
		'tz'          => 'Europe/Amsterdam',
	);
}

function raya_page_url( $slug ) {
	$p = get_page_by_path( $slug );
	return $p ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
}

/* ------------------------------------------------------------------ */
/* Elementor widgets                                                   */
/* ------------------------------------------------------------------ */
add_action( 'elementor/elements/categories_registered', function ( $manager ) {
	$manager->add_category( 'raya', array( 'title' => 'RAYA & Co.', 'icon' => 'fa fa-shirt' ) );
} );

add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	require_once RAYA_DIR . 'widgets/class-catalogue.php';
	require_once RAYA_DIR . 'widgets/class-quote.php';
	require_once RAYA_DIR . 'widgets/class-glyph.php';
	$widgets_manager->register( new \Raya\Widget_Catalogue() );
	$widgets_manager->register( new \Raya\Widget_Quote() );
	$widgets_manager->register( new \Raya\Widget_Glyph() );
} );

add_filter( 'body_class', function ( $c ) {
	$c[] = 'raya-site';
	return $c;
} );

/* Year in footer text: [raya_year] */
add_shortcode( 'raya_year', function () {
	return esc_html( wp_date( 'Y' ) );
} );

/* Garment line drawings used by product tiles. */
function raya_glyph_paths() {
	return array(
		'shirt'    => '<path d="M35 14 L18 22 L8 40 L22 46 L28 38 L28 86 L72 86 L72 38 L78 46 L92 40 L82 22 L65 14 C62 20 56 23 50 23 C44 23 38 20 35 14 Z"/>',
		'jacket'   => '<path d="M36 12 L16 22 L10 80 L22 82 L28 44 L28 88 L72 88 L72 44 L78 82 L90 80 L84 22 L64 12 L50 22 Z"/><path class="ln" d="M50 22 L50 88"/><path class="ln" d="M36 12 L50 22 L64 12"/>',
		'trousers' => '<path d="M30 10 L70 10 L74 90 L54 90 L50 36 L46 90 L26 90 Z"/><path class="ln" d="M30 18 L70 18"/>',
		'apron'    => '<path d="M40 8 L60 8 L58 30 L76 34 L80 92 L20 92 L24 34 L42 30 Z"/><path class="ln" d="M38 62 H62 V78 H38 Z"/>',
		'cap'      => '<path d="M20 60 C20 38 34 26 52 26 C70 26 80 40 80 60 Z"/><path d="M80 60 L88 60 C94 60 96 66 96 66 L30 66 C24 66 20 63 20 60"/>',
		'coverall' => '<path d="M36 10 L18 20 L10 52 L22 54 L28 36 L30 90 L46 90 L50 56 L54 90 L70 90 L72 36 L78 54 L90 52 L82 20 L64 10 L50 20 Z"/><path class="ln" d="M50 20 L50 56"/>',
	);
}

function raya_glyph_svg( $glyph, $fill = '' ) {
	$paths = raya_glyph_paths();
	$inner = isset( $paths[ $glyph ] ) ? $paths[ $glyph ] : $paths['shirt'];
	$style = $fill ? ' style="--g-fill:' . esc_attr( $fill ) . '"' : '';
	return '<svg class="raya-glyph" viewBox="0 0 100 100" aria-hidden="true"' . $style . '>' . $inner . '</svg>';
}

/* ------------------------------------------------------------------ */
/* Activation                                                          */
/* ------------------------------------------------------------------ */
register_activation_hook( __FILE__, function () {
	raya_register_product_types();
	raya_register_request_types();
	flush_rewrite_rules();
} );

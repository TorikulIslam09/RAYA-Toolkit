<?php
namespace Raya;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widget_Glyph extends Widget_Base {

	public function get_name() {
		return 'raya-glyph';
	}

	public function get_title() {
		return 'Garment Tile';
	}

	public function get_icon() {
		return 'eicon-image-box';
	}

	public function get_categories() {
		return array( 'raya' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => 'Tile' ) );
		$opts = array();
		foreach ( array_keys( raya_glyph_paths() ) as $g ) {
			$opts[ $g ] = ucfirst( $g );
		}
		$this->add_control( 'glyph', array( 'label' => 'Drawing', 'type' => Controls_Manager::SELECT, 'options' => $opts, 'default' => 'jacket' ) );
		$this->add_control( 'image', array( 'label' => 'Photo (optional, replaces the drawing)', 'type' => Controls_Manager::MEDIA ) );
		$this->add_control( 'code', array( 'label' => 'Code label', 'type' => Controls_Manager::TEXT, 'default' => '' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$photo = ! empty( $s['image']['url'] ) && false === strpos( $s['image']['url'], 'placeholder' );
		echo '<div class="tile' . ( $photo ? ' photo' : '' ) . '">';
		if ( $photo ) {
			echo '<img src="' . esc_url( $s['image']['url'] ) . '" alt="' . esc_attr( isset( $s['image']['alt'] ) ? $s['image']['alt'] : '' ) . '" loading="lazy">';
		} else {
			echo raya_glyph_svg( $s['glyph'] ); // phpcs:ignore
		}
		if ( ! empty( $s['code'] ) ) {
			echo '<span class="code">' . esc_html( $s['code'] ) . '</span>';
		}
		echo '</div>';
	}
}

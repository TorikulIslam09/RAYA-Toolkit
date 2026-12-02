<?php
namespace Raya;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widget_Catalogue extends Widget_Base {

	public function get_name() {
		return 'raya-catalogue';
	}

	public function get_title() {
		return 'Product Catalogue';
	}

	public function get_icon() {
		return 'eicon-products';
	}

	public function get_categories() {
		return array( 'raya' );
	}

	public function get_keywords() {
		return array( 'product', 'catalogue', 'variation', 'colour', 'quote' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => 'Catalogue' ) );
		$this->add_control( 'note', array(
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => 'Products, colours and colour photos are managed in <b>WordPress admin &rarr; RAYA &amp; Co. &rarr; Products</b>.',
			'content_classes' => 'elementor-descriptor',
		) );
		$this->add_control( 'show_filters', array(
			'label'        => 'Category filter',
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		) );
		$this->add_control( 'all_label', array( 'label' => '"All" button', 'type' => Controls_Manager::TEXT, 'default' => 'All' ) );
		$this->add_control( 'add_label', array( 'label' => 'Add button', 'type' => Controls_Manager::TEXT, 'default' => 'Add to quotation' ) );
		$this->add_control( 'added_label', array( 'label' => 'Added button', 'type' => Controls_Manager::TEXT, 'default' => 'Added. Remove' ) );
		$this->add_control( 'tray_label', array( 'label' => 'Bottom bar button', 'type' => Controls_Manager::TEXT, 'default' => 'Review quotation' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$st       = $this->get_settings_for_display();
		$products = raya_get_products();
		$order    = array( 'Horeca' => 0, 'Workwear' => 1, 'Fashion' => 2 );
		usort( $products, function ( $a, $b ) use ( $order ) {
			$x = isset( $order[ $a['cat'] ] ) ? $order[ $a['cat'] ] : 9;
			$y = isset( $order[ $b['cat'] ] ) ? $order[ $b['cat'] ] : 9;
			return $x === $y ? 0 : ( $x < $y ? -1 : 1 );
		} );
		$cats = array();
		foreach ( $products as $p ) {
			if ( $p['cat'] && ! in_array( $p['cat'], $cats, true ) ) {
				$cats[] = $p['cat'];
			}
		}
		$labels = array(
			'add'   => $st['add_label'] ? $st['add_label'] : 'Add to quotation',
			'added' => $st['added_label'] ? $st['added_label'] : 'Added. Remove',
		);
		?>
		<div class="raya-catalogue" data-raya-catalogue data-labels="<?php echo esc_attr( wp_json_encode( $labels ) ); ?>">
			<?php if ( 'yes' === $st['show_filters'] ) : ?>
			<div class="filters" role="group" aria-label="Filter by category">
				<button type="button" class="chip" data-filter="All" aria-pressed="true"><?php echo esc_html( $st['all_label'] ? $st['all_label'] : 'All' ); ?></button>
				<?php foreach ( $cats as $c ) : ?>
				<button type="button" class="chip" data-filter="<?php echo esc_attr( $c ); ?>" aria-pressed="false"><?php echo esc_html( $c ); ?></button>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<p class="label count" aria-live="polite">Showing <?php echo (int) count( $products ); ?> styles</p>
			<div class="grid">
				<?php foreach ( $products as $p ) : $this->card( $p, $labels ); endforeach; ?>
			</div>
			<div class="tray" hidden><p class="tray-text"></p><a class="btn" href="<?php echo esc_url( raya_page_url( 'quote' ) ); ?>"><?php echo esc_html( $st['tray_label'] ); ?></a></div>
		</div>
		<?php
	}

	private function card( $p, $labels ) {
		$has_photo = (bool) $p['image'];
		?>
		<article class="card" data-code="<?php echo esc_attr( $p['code'] ); ?>" data-cat="<?php echo esc_attr( $p['cat'] ); ?>" data-name="<?php echo esc_attr( $p['name'] ); ?>">
			<div class="tile<?php echo $has_photo ? ' photo' : ''; ?>" data-default-img="<?php echo esc_url( $p['image'] ); ?>">
				<?php echo raya_glyph_svg( $p['glyph'] ); // phpcs:ignore ?>
				<img class="v-img" src="<?php echo $has_photo ? esc_url( $p['image'] ) : 'data:image/gif;base64,R0lGODlhAQABAAAAACw='; ?>" alt="<?php echo esc_attr( $p['name'] ); ?>" loading="lazy"<?php echo $has_photo ? '' : ' hidden'; ?>>
				<span class="code"><?php echo esc_html( $p['code'] ); ?></span>
			</div>
			<div class="card-body">
				<p class="label"><?php echo esc_html( $p['cat'] ); ?></p>
				<h3><?php echo esc_html( $p['name'] ); ?></h3>
				<dl class="spec">
					<?php if ( $p['fabric'] ) : ?>
						<div><dt>Fabric</dt><dd><?php echo esc_html( $p['fabric'] ); ?></dd></div>
					<?php elseif ( $p['desc'] ) : ?>
						<div><dt>Range</dt><dd><?php echo esc_html( $p['desc'] ); ?></dd></div>
					<?php endif; ?>
					<?php if ( $p['colours'] ) : ?>
						<div><dt>Colours</dt><dd class="swatches" role="group" aria-label="<?php echo esc_attr( 'Colours for ' . $p['name'] ); ?>">
						<?php foreach ( $p['colours'] as $i => $c ) : ?><?php if ( $i ) : ?><span class="sep">/</span><?php endif; ?><button type="button" class="sw" data-colour="<?php echo esc_attr( $c['name'] ); ?>" data-hex="<?php echo esc_attr( $c['hex'] ); ?>" data-img="<?php echo esc_url( $c['image'] ); ?>" aria-pressed="false"><span class="dot" style="background:<?php echo esc_attr( $c['hex'] ); ?>"></span><?php echo esc_html( $c['name'] ); ?></button><?php endforeach; ?>
						</dd></div>
					<?php endif; ?>
					<?php if ( $p['sizes'] ) : ?>
						<div><dt>Sizes</dt><dd><?php echo esc_html( $p['sizes'] ); ?></dd></div>
					<?php else : ?>
						<div><dt>Options</dt><dd>Multiple sizes</dd></div>
					<?php endif; ?>
				</dl>
				<button type="button" class="btn add" aria-pressed="false"><?php echo esc_html( $labels['add'] ); ?></button>
			</div>
		</article>
		<?php
	}
}

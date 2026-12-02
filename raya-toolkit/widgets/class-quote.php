<?php
namespace Raya;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widget_Quote extends Widget_Base {

	public function get_name() {
		return 'raya-quote';
	}

	public function get_title() {
		return 'Quotation & Meeting';
	}

	public function get_icon() {
		return 'eicon-form-horizontal';
	}

	public function get_categories() {
		return array( 'raya' );
	}

	public function get_keywords() {
		return array( 'quote', 'quotation', 'meeting', 'booking', 'form', 'calendar' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => 'Forms' ) );
		$this->add_control( 'note', array(
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => 'Requests are saved in <b>RAYA &amp; Co. &rarr; Quotation requests / Meeting bookings</b>. Both the client and the admin get an email. Admin addresses and meeting hours: <b>RAYA &amp; Co. &rarr; Settings</b>.',
			'content_classes' => 'elementor-descriptor',
		) );
		$this->add_control( 'forms_link', array(
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => '<a href="' . esc_url( admin_url( 'admin.php?page=raya-forms' ) ) . '" target="_blank">Edit fields, labels and options &rarr;</a><br><a href="' . esc_url( admin_url( 'admin.php?page=raya-settings#booking' ) ) . '" target="_blank">Edit meeting hours and booking rules &rarr;</a>',
			'content_classes' => 'elementor-descriptor',
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = raya_settings();
		$cfg  = raya_forms();
		$q    = $cfg['quote'];
		$m    = $cfg['meeting'];
		$uid  = 'rq' . $this->get_id();
		$days = ! empty( $m['enabled'] ) ? raya_available_days() : array();
		$products = array();
		foreach ( raya_get_products() as $p ) {
			$imgs = array();
			foreach ( $p['colours'] as $c ) {
				$imgs[] = $c['image'] ? $c['image'] : '';
			}
			$products[ $p['code'] ] = array(
				'name'    => $p['name'],
				'img'     => $p['image'],
				'glyph'   => $p['glyph'],
				'colours' => wp_list_pluck( $p['colours'], 'name' ),
				'hex'     => wp_list_pluck( $p['colours'], 'hex' ),
				'imgs'    => $imgs,
			);
		}
		$wa      = 'https://wa.me/' . preg_replace( '/\D/', '', $s['whatsapp'] );
		$icon    = function ( $k ) {
			$p = array(
				'doc'    => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/>',
				'cal'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
				'up'     => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v4h16v-4"/>',
				'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
				'video'  => '<path d="M3 7h12v10H3z"/><path d="M15 10l6-3v10l-6-3"/>',
				'office' => '<path d="M4 21V5l8-3 8 3v16"/><path d="M9 21v-5h6v5M8 8h2M14 8h2M8 12h2M14 12h2"/>',
				'pin'    => '<path d="M12 22s7-7.5 7-12a7 7 0 1 0-14 0c0 4.5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
				'phone'  => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
				'chat'   => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
			);
			return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p[ $k ] . '</svg>';
		};
		$fmt_icon = function ( $label ) {
			$l = strtolower( $label );
			if ( false !== strpos( $l, 'video' ) ) return 'video';
			if ( false !== strpos( $l, 'office' ) ) return 'office';
			if ( false !== strpos( $l, 'phone' ) || false !== strpos( $l, 'call' ) ) return 'phone';
			if ( false !== strpos( $l, 'location' ) || false !== strpos( $l, 'site' ) ) return 'pin';
			return 'chat';
		};
		$step_head = function ( $n, $title, $note = '' ) {
			return '<div class="rq-step-h"><span class="n">' . sprintf( '%02d', $n ) . '</span><h3>' . esc_html( $title ) . '</h3>' . ( $note ? '<p>' . wp_kses_post( $note ) . '</p>' : '' ) . '</div>';
		};
		$meeting_on = ! empty( $m['enabled'] );
		$side_on    = ! empty( $q['side_enabled'] );
		?>
		<div class="raya-quote<?php echo $side_on ? '' : ' no-side'; ?>" data-raya-quote data-products="<?php echo esc_attr( wp_json_encode( $products ) ); ?>" data-days="<?php echo esc_attr( wp_json_encode( $days ) ); ?>" data-min="<?php echo (int) $s['min_total']; ?>" data-min-style="<?php echo (int) $s['min_per_style']; ?>" data-length="<?php echo (int) $s['meeting_length']; ?>">
			<?php if ( $meeting_on ) : ?>
			<div class="rq-tabs" role="tablist" aria-label="Request type">
				<button class="tab" role="tab" id="<?php echo esc_attr( $uid ); ?>-tq" data-tab="quote" aria-controls="<?php echo esc_attr( $uid ); ?>-pq" aria-selected="true" type="button"><span class="ic"><?php echo $icon( 'doc' ); // phpcs:ignore ?></span><span><b><?php echo esc_html( $q['tab_title'] ); ?></b><small><?php echo esc_html( $q['tab_sub'] ); ?></small></span></button>
				<button class="tab" role="tab" id="<?php echo esc_attr( $uid ); ?>-tm" data-tab="meeting" aria-controls="<?php echo esc_attr( $uid ); ?>-pm" aria-selected="false" type="button"><span class="ic"><?php echo $icon( 'cal' ); // phpcs:ignore ?></span><span><b><?php echo esc_html( $m['tab_title'] ); ?></b><small><?php echo esc_html( $m['tab_sub'] ); ?></small></span></button>
			</div>
			<?php endif; ?>

			<div class="rq-wrap">
				<div class="rq-main">
					<div id="<?php echo esc_attr( $uid ); ?>-pq" class="panel" data-panel="quote" role="tabpanel">
						<form class="rq-card" data-form="quote" novalidate>
							<input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
							<?php
							$n = 0;
							for ( $step = 1; $step <= 4; $step++ ) {
								$fields  = raya_form_fields( 'quote', $step );
								$special = ( 2 === $step && ! empty( $q['show_styles'] ) ) || ( 3 === $step && ( ! empty( $q['branding_enabled'] ) || ! empty( $q['delivery_enabled'] ) ) ) || ( 4 === $step && ! empty( $q['upload_enabled'] ) );
								if ( ! $fields && ! $special ) {
									continue;
								}
								$n++;
								$note = '';
								if ( 1 === $n ) {
									$note = 'Fields with <span class="req">*</span> are required';
								} elseif ( 2 === $step && ! empty( $q['show_styles'] ) ) {
									$note = esc_html( $q['styles_note'] );
								}
								echo '<div class="rq-step">' . $step_head( $n, $q['steps'][ $step - 1 ], $note ); // phpcs:ignore
								if ( 2 === $step && ! empty( $q['show_styles'] ) ) {
									?>
									<div class="items-wrap">
										<div class="items" data-items aria-label="Styles in your quotation"></div>
										<div class="add-more"><span data-items-count>No styles added yet</span><a href="<?php echo esc_url( raya_page_url( 'products' ) ); ?>">+ Add styles</a></div>
									</div>
									<?php
								}
								if ( 3 === $step ) {
									if ( ! empty( $q['branding_enabled'] ) && raya_lines( $q['branding_options'] ) ) {
										echo '<div class="rq-block"><p class="lab">' . esc_html( $q['branding_label'] ) . '</p><div class="chips" role="group" aria-label="' . esc_attr( $q['branding_label'] ) . '">';
										foreach ( raya_lines( $q['branding_options'] ) as $o ) {
											echo '<label class="chip"><input type="checkbox" name="branding[]" value="' . esc_attr( $o ) . '"><span>' . esc_html( $o ) . '</span></label>';
										}
										echo '</div></div>';
									}
									if ( ! empty( $q['delivery_enabled'] ) && $q['delivery_options'] ) {
										echo '<div class="rq-block"><p class="lab">' . esc_html( $q['delivery_label'] ) . '</p><div class="opts" role="radiogroup" aria-label="' . esc_attr( $q['delivery_label'] ) . '">';
										foreach ( $q['delivery_options'] as $i => $o ) {
											echo '<label class="opt"><input type="radio" name="delivery" value="' . esc_attr( $o['title'] ) . '"' . ( 0 === $i ? ' checked' : '' ) . '><span><b>' . esc_html( $o['title'] ) . ( $o['tag'] ? ' <i class="tag">' . esc_html( $o['tag'] ) . '</i>' : '' ) . '</b>' . ( $o['desc'] ? '<small>' . esc_html( $o['desc'] ) . '</small>' : '' ) . '</span></label>';
										}
										echo '</div></div>';
									}
								}
								echo '<div class="rq-grid">';
								if ( 4 === $step && ! empty( $q['upload_enabled'] ) ) {
									?>
									<div class="f upload">
										<input type="file" id="<?php echo esc_attr( $uid ); ?>-design" accept="image/*" multiple>
										<label class="drop" for="<?php echo esc_attr( $uid ); ?>-design"><span class="ic"><?php echo $icon( 'up' ); // phpcs:ignore ?></span><span><b><?php echo esc_html( $q['upload_label'] ); ?></b><small><?php echo esc_html( $q['upload_help'] ); ?></small></span></label>
										<ul class="thumbs" data-thumbs aria-label="Pictures added"></ul>
										<p class="err" data-err="design" role="alert"></p>
									</div>
									<?php
								}
								foreach ( $fields as $f ) {
									echo raya_render_field( $f, $uid . 'q' ); // phpcs:ignore
								}
								echo '</div></div>';
							}
							?>
							<div class="rq-submit">
								<p><?php echo wp_kses_post( str_replace( 'privacy policy', '<a href="' . esc_url( get_privacy_policy_url() ) . '">privacy policy</a>', esc_html( $q['consent'] ) ) ); ?></p>
								<button class="btn" type="submit"><span class="t"><?php echo esc_html( $q['submit'] ); ?></span><?php echo $icon( 'arrow' ); // phpcs:ignore ?></button>
								<p class="form-msg" role="status"></p>
							</div>
						</form>
					</div>

					<?php if ( $meeting_on ) : ?>
					<div id="<?php echo esc_attr( $uid ); ?>-pm" class="panel" data-panel="meeting" role="tabpanel" hidden>
						<form class="rq-card booking" data-form="meeting" novalidate>
							<input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
							<div class="rq-step">
								<?php echo $step_head( 1, $m['steps'][0] ); // phpcs:ignore ?>
								<div class="days-wrap">
									<button type="button" class="days-nav prev" aria-label="Earlier days">&#8249;</button>
									<div class="days" data-days role="group" aria-label="Available days"></div>
									<button type="button" class="days-nav next" aria-label="Later days">&#8250;</button>
								</div>
							</div>
							<div class="rq-step">
								<?php echo $step_head( 2, $m['steps'][1], 'Amsterdam time · ' . (int) $s['meeting_length'] . ' minutes' ); // phpcs:ignore ?>
								<div class="slots" data-slots role="group" aria-label="Available times"></div>
								<p class="err" data-err="slot" role="alert"></p>
							</div>
							<?php $formats = raya_lines( $m['formats'] ); if ( $formats ) : ?>
							<div class="rq-step">
								<?php echo $step_head( 3, $m['steps'][2] ); // phpcs:ignore ?>
								<div class="formats" role="radiogroup" aria-label="Meeting format">
									<?php foreach ( $formats as $i => $label ) : ?>
										<label class="fmt"><input type="radio" name="format" value="<?php echo esc_attr( $label ); ?>"<?php echo 0 === $i ? ' checked' : ''; ?>><span><?php echo $fmt_icon( $label ) ? $icon( $fmt_icon( $label ) ) : ''; // phpcs:ignore ?><?php echo esc_html( $label ); ?></span></label>
									<?php endforeach; ?>
								</div>
							</div>
							<?php endif; ?>
							<div class="rq-step">
								<?php echo $step_head( $formats ? 4 : 3, $m['steps'][3], 'Fields with <span class="req">*</span> are required' ); // phpcs:ignore ?>
								<div class="rq-grid">
									<?php foreach ( raya_form_fields( 'meeting' ) as $f ) { echo raya_render_field( $f, $uid . 'm' ); } // phpcs:ignore ?>
								</div>
							</div>
							<div class="rq-submit">
								<div class="bk-sum"><span class="label">Your meeting</span><strong data-summary>Choose a day and time</strong></div>
								<button class="btn" type="submit"><span class="t"><?php echo esc_html( $m['submit'] ); ?></span><?php echo $icon( 'arrow' ); // phpcs:ignore ?></button>
								<p class="form-msg" role="status"></p>
							</div>
						</form>
					</div>
					<?php endif; ?>

					<div class="result rq-card" data-result hidden tabindex="-1">
						<div class="result-head"><span class="tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span><span data-result-title>Request sent</span></div>
						<div class="result-body">
							<p class="ref label" data-result-ref></p>
							<p class="big" data-result-main></p>
							<p data-result-text></p>
						</div>
						<div class="result-foot"><button type="button" class="btn ghost" data-again>Send another request</button><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back to home</a></div>
					</div>
				</div>

				<?php if ( $side_on ) : ?>
				<aside class="rq-side">
					<div class="side-pane" data-side="quote">
						<div class="rq-card sum">
							<span class="label">Your quotation</span>
							<div class="big"><span data-sum-total>0</span><small>of <?php echo (int) $s['min_total']; ?> pieces minimum</small></div>
							<div class="bar"><i data-sum-bar></i></div>
							<p class="hint" data-sum-hint>Add styles or enter a total quantity.</p>
							<ul data-sum-list></ul>
						</div>
						<?php if ( $q['next'] ) : ?>
						<div class="rq-card next"><span class="label"><?php echo esc_html( $q['next_title'] ); ?></span><ol><?php foreach ( $q['next'] as $i => $st ) : ?><li data-n="<?php echo esc_attr( sprintf( '%02d', $i + 1 ) ); ?>"><span><b><?php echo esc_html( $st['title'] ); ?></b><?php echo esc_html( $st['text'] ); ?></span></li><?php endforeach; ?></ol></div>
						<?php endif; ?>
						<?php if ( $q['help_link'] ) : ?>
						<div class="rq-card help"><span class="wa"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 14.96L2 22l5.2-1.5A9.9 9.9 0 1 0 12.04 2z"/></svg></span><span><?php echo esc_html( $q['help_text'] ); ?> <a href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $q['help_link'] ); ?></a></span></div>
						<?php endif; ?>
					</div>
					<?php if ( $meeting_on ) : ?>
					<div class="side-pane" data-side="meeting" hidden>
						<div class="rq-card sum">
							<span class="label">Your meeting</span>
							<div class="big-day" data-msum-day>Choose a day</div>
							<p class="hint" data-msum-time>and a time that suits you</p>
							<ul><li><span>Length</span><b><?php echo (int) $s['meeting_length']; ?> minutes</b></li><li><span>Time zone</span><b>Amsterdam</b></li><li><span>Format</span><b data-msum-format>—</b></li></ul>
						</div>
						<?php if ( $m['next'] ) : ?>
						<div class="rq-card next"><span class="label"><?php echo esc_html( $m['next_title'] ); ?></span><ol><?php foreach ( $m['next'] as $i => $st ) : ?><li data-n="<?php echo esc_attr( sprintf( '%02d', $i + 1 ) ); ?>"><span><b><?php echo esc_html( $st['title'] ); ?></b><?php echo esc_html( $st['text'] ); ?></span></li><?php endforeach; ?></ol></div>
						<?php endif; ?>
						<?php if ( $q['help_link'] ) : ?>
						<div class="rq-card help"><span class="wa"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 14.96L2 22l5.2-1.5A9.9 9.9 0 1 0 12.04 2z"/></svg></span><span><?php echo esc_html( $q['help_text'] ); ?> <a href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $q['help_link'] ); ?></a></span></div>
						<?php endif; ?>
					</div>
					<?php endif; ?>
				</aside>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}

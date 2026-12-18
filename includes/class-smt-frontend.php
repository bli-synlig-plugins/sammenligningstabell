<?php
/**
 * Front end: the [sammenligningstabell] shortcode.
 *
 * @package Sammenligningstabell
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMT_Frontend {

	public static function init(): void {
		add_shortcode( 'sammenligningstabell', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets(): void {
		wp_register_style( 'smt-frontend', SMT_PLUGIN_URL . 'assets/frontend.css', array(), SMT_VERSION );
		wp_register_script( 'smt-frontend', SMT_PLUGIN_URL . 'assets/frontend.js', array(), SMT_VERSION, true );
		if ( self::in_builder() ) {
			wp_enqueue_style( 'smt-frontend' );
			wp_enqueue_script( 'smt-frontend' );
		}
	}

	/**
	 * @param array|string $atts Shortcode attributes: id, class.
	 */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'     => '',
				'class'  => '',
				'layout' => '',
				'breakpoint' => '',
				'tabbar' => '',
				'title'  => '',
			),
			is_array( $atts ) ? $atts : array(),
			'sammenligningstabell'
		);
		return self::render( (int) $atts['id'], (string) $atts['class'], (string) $atts['layout'], (string) $atts['title'], (int) $atts['breakpoint'], (string) $atts['tabbar'] );
	}

	private static function style_vars( array $s, int $levels ): string {
		$map = array(
			'--smt-primary'     => $s['color_primary'],
			'--smt-header-text' => $s['color_header_text'],
			'--smt-check'       => $s['color_check'],
			'--smt-cross'       => $s['color_cross'],
			'--smt-addon'       => $s['color_addon'],
			'--smt-value'       => $s['color_value'],
			'--smt-text'        => $s['color_text'],
			'--smt-label-bg'    => $s['color_label_bg'],
			'--smt-cell-bg'     => $s['color_cell_bg'],
			'--smt-line'        => $s['color_line'],
			'--smt-tabs-card'   => $s['color_tabs_card'],
			'--smt-tabs-bar'    => $s['color_tabs_bar'],
			'--smt-tabs-text'   => $s['color_tabs_text'],
			'--smt-tabs-active' => $s['color_tabs_active'],
			'--smt-tabs-active-text' => $s['color_tabs_active_text'],
			'--smt-tabs-check'  => $s['color_tabs_check'],
			'--smt-tabs-line'   => $s['color_tabs_line'],
			'--smt-head-border' => ! empty( $s['header_border'] ) ? (int) $s['header_border_width'] . 'px solid ' . $s['color_header_border'] : '0 solid transparent',
			'--smt-radius'      => (int) $s['radius'] . 'px',
			'--smt-n'           => (string) $levels,
		);
		foreach ( array( 'm' => 'visible_mobile', 'd' => 'visible_desktop' ) as $suffix => $key ) {
			$vis                          = (int) $s[ $key ];
			// More levels than fit: show a fraction of the next one so people see there is more.
			$map[ '--smt-eff-' . $suffix ] = $levels > $vis ? (string) ( $vis + 0.35 ) : (string) max( 1, $levels );
		}
		$css = '';
		foreach ( $map as $k => $v ) {
			$css .= $k . ':' . $v . ';';
		}
		return $css;
	}

	private static function cell( array $cell, array $s ): string {
		switch ( $cell['t'] ) {
			case 'check':
				return '<span class="smt-cell smt-cell--check"><span class="smt-mark-wrap">' . self::mark( 'check' ) . '</span>' . '<span class="smt-sr">' . esc_html( $s['sr_check'] ) . '</span></span>';
			case 'cross':
				return '<span class="smt-cell smt-cell--cross"><span class="smt-mark-wrap">' . self::mark( 'cross' ) . '</span>' . '<span class="smt-sr">' . esc_html( $s['sr_cross'] ) . '</span></span>';
			case 'addon':
				$text = '' !== $cell['v'] ? $cell['v'] : $s['addon_label'];
				return '<span class="smt-cell smt-cell--addon">' . esc_html( $text ) . '</span>';
			case 'text':
				return '<span class="smt-cell smt-cell--text">' . esc_html( $cell['v'] ) . '</span>';
		}
		return '<span class="smt-cell smt-cell--empty">' . esc_html( $s['empty_label'] ) . '</span>';
	}

	private static function mark( string $type ): string {
		$d = 'check' === $type ? '<path d="M20 6 9 17l-5-5"></path>' : '<path d="M18 6 6 18"></path><path d="m6 6 12 12"></path>';
		return '<svg class="smt-mark" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
	}

	public static function render( int $id, string $extra_class = '', string $layout = '', string $title_mode = '', int $breakpoint = 0, string $tabbar = '' ): string {
		if ( ! SMT_Repository::exists( $id ) ) {
			return current_user_can( 'edit_posts' )
				? '<p class="smt-notice">' . esc_html__( 'Comparison table: choose a table.', 'sammenligningstabell' ) . '</p>'
				: '';
		}
		$data = SMT_Repository::data( $id );
		if ( ! $data['levels'] ) {
			return '';
		}
		$s      = SMT_Settings::get();
		$levels = $data['levels'];
		$n      = count( $levels );
		$uid    = 'smt-' . $id . '-' . wp_unique_id();
		$title  = SMT_Repository::title( $id );

		wp_enqueue_style( 'smt-frontend' );
		wp_enqueue_script( 'smt-frontend' );
		$h_assets = self::inline_assets();

		$layout = in_array( $layout, array( 'scroll', 'tabs', 'responsive' ), true ) ? $layout : (string) $s['layout'];
		if ( 'responsive' === $layout ) {
			// Both versions are in the page; a media query shows the right one. One root element.
			$bp   = $breakpoint >= 320 ? min( 1600, $breakpoint ) : (int) $s['layout_breakpoint'];
			$sid  = 'smt-sw-' . wp_unique_id();
			$css  = '@media (min-width:' . $bp . 'px){#' . $sid . ' .smt--tabs{display:none}}'
				. '@media (max-width:' . ( $bp - 1 ) . 'px){#' . $sid . ' .smt:not(.smt--tabs){display:none}}';
			return '<div class="smt-switch" id="' . esc_attr( $sid ) . '"><style>' . $css . '</style>'
				. self::render( $id, $extra_class, 'scroll', $title_mode )
				. self::render( $id, $extra_class, 'tabs', $title_mode, 0, $tabbar )
				. '</div>';
		}
		if ( 'tabs' === $layout ) {
			$show_title = 'hide' === $title_mode ? false : ( 'show' === $title_mode || ! empty( $s['tabs_title'] ) );
			$wrap = 'wrap' === $tabbar || ( 'scroll' !== $tabbar && 'wrap' === $s['tabs_overflow'] );
			return self::render_tabs( $data, $s, $uid, $title, $extra_class . ( $wrap ? ' smt--tabs-wrap' : '' ), $show_title, $h_assets );
		}

		$classes = trim( 'smt ' . ( ! empty( $s['icon_white'] ) ? 'smt--white-icons ' : '' ) . $extra_class );
		// One single root element: UX Builder's preview needs that, or it stacks old and new output.
		$h       = '<div class="' . esc_attr( $classes ) . '" style="' . esc_attr( self::style_vars( $s, $n ) ) . '" data-smt-table data-levels="' . esc_attr( (string) $n ) . '"' . ( ! empty( $s['sticky_header'] ) && ! self::in_builder() ? ' data-smt-sticky="' . esc_attr( (string) $s['sticky_selector'] ) . '"' : '' ) . '>' . $h_assets;
		$h .= '<div class="smt__frame">';
		$h .= '<div class="smt__scroller" data-smt-scroller tabindex="0" role="region" aria-label="' . esc_attr( $title ) . '">';
		$h .= '<div class="smt__grid" role="table" aria-label="' . esc_attr( $title ) . '">';

		// Header row.
		$h .= '<div class="smt__row smt__row--head" role="row">';
		$h .= '<div class="smt__corner" role="columnheader">';
		$h .= '<span class="smt-sr">' . esc_html( $title ) . '</span>';
		$h .= '<div class="smt__nav" data-smt-nav hidden>';
		$h .= '<button type="button" class="smt__arrow" data-smt-prev aria-label="' . esc_attr__( 'Scroll left', 'sammenligningstabell' ) . '">' . self::arrow( 'left' ) . '</button>';
		$h .= '<button type="button" class="smt__arrow" data-smt-next aria-label="' . esc_attr__( 'Scroll right', 'sammenligningstabell' ) . '">' . self::arrow( 'right' ) . '</button>';
		$h .= '</div></div>';
		foreach ( $levels as $level ) {
			$h .= '<div class="smt__head" role="columnheader">';
			$h .= self::level_image( (int) $level['image'] );
			$h .= '<span class="smt__head-label">' . esc_html( $level['label'] ) . '</span>';
			$h .= '</div>';
		}
		$h .= '</div>';

		foreach ( $data['rows'] as $i => $row ) {
			$has_desc = '' !== trim( wp_strip_all_tags( $row['description'] ) );
			$btn_id   = $uid . '-b' . $i;
			$panel_id = $uid . '-p' . $i;
			$h       .= '<div class="smt__row" role="row">';
			$h       .= '<div class="smt__label" role="rowheader">';
			if ( $has_desc ) {
				$h .= '<button type="button" class="smt__toggle" id="' . esc_attr( $btn_id ) . '" aria-expanded="false" aria-controls="' . esc_attr( $panel_id ) . '">';
				$h .= '<span class="smt__label-text">' . esc_html( $row['label'] ) . '</span>';
				$h .= '<svg class="smt__chevron" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"></path></svg>';
				$h .= '</button>';
			} else {
				$h .= '<span class="smt__label-text">' . esc_html( $row['label'] ) . '</span>';
			}
			$h .= '</div>';
			foreach ( $levels as $level ) {
				$cell = $row['cells'][ $level['id'] ] ?? array( 't' => 'empty', 'v' => '' );
				$h   .= '<div class="smt__cell" role="cell">' . self::cell( $cell, $s ) . '</div>';
			}
			$h .= '</div>';
			if ( $has_desc ) {
				$h .= '<div class="smt__panel" id="' . esc_attr( $panel_id ) . '" role="region" aria-labelledby="' . esc_attr( $btn_id ) . '" hidden>';
				$h .= '<div class="smt__panel-inner">' . wp_kses_post( wpautop( $row['description'] ) ) . '</div>';
				$h .= '</div>';
			}
		}

		$h .= '</div></div>';
		$h .= '<div class="smt__fade" aria-hidden="true"></div>';
		$h .= '</div></div>';
		return $h;
	}

	/**
	 * Tabs layout: one tab per level, the rows show the chosen level. Every level has its own panel in
	 * the HTML (only the first is visible), so it also works without JavaScript.
	 */
	private static function render_tabs( array $data, array $s, string $uid, string $title, string $extra_class, bool $show_title, string $h_assets ): string {
		$levels  = $data['levels'];
		$classes = trim( 'smt smt--tabs ' . ( ! empty( $s['tabs_card'] ) ? 'smt--card ' : '' ) . $extra_class );
		$h       = '<div class="' . esc_attr( $classes ) . '" style="' . esc_attr( self::style_vars( $s, count( $levels ) ) ) . '" data-smt-table data-smt-tabs>' . $h_assets;
		$h      .= '<div class="smt-tabs">';
		if ( $show_title && '' !== $title ) {
			$h .= '<h3 class="smt-tabs__title">' . esc_html( $title ) . '</h3>';
		}
		$h .= '<div class="smt-tabs__list" role="tablist" aria-label="' . esc_attr( $title ) . '">';
		foreach ( $levels as $li => $level ) {
			$tab_id   = $uid . '-t' . $li;
			$panel_id = $uid . '-tp' . $li;
			$h       .= '<button type="button" class="smt-tabs__tab" role="tab" id="' . esc_attr( $tab_id ) . '" aria-selected="' . ( 0 === $li ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $panel_id ) . '"' . ( 0 === $li ? '' : ' tabindex="-1"' ) . '>';
			$h       .= self::level_image( (int) $level['image'], 'smt-tabs__icon', 20 );
			$h       .= '<span class="smt-tabs__tab-label">' . esc_html( $level['label'] ) . '</span></button>';
		}
		$h .= '</div>';

		foreach ( $levels as $li => $level ) {
			$tab_id   = $uid . '-t' . $li;
			$panel_id = $uid . '-tp' . $li;
			$h       .= '<div class="smt-tabs__panel" role="tabpanel" id="' . esc_attr( $panel_id ) . '" aria-labelledby="' . esc_attr( $tab_id ) . '"' . ( 0 === $li ? '' : ' hidden' ) . '>';
			foreach ( $data['rows'] as $i => $row ) {
				$has_desc = '' !== trim( wp_strip_all_tags( $row['description'] ) );
				$btn_id   = $uid . '-l' . $li . 'b' . $i;
				$more_id  = $uid . '-l' . $li . 'p' . $i;
				$cell     = $row['cells'][ $level['id'] ] ?? array( 't' => 'empty', 'v' => '' );
				$h       .= '<div class="smt-tabs__item"><div class="smt-tabs__row">';
				if ( $has_desc ) {
					$h .= '<button type="button" class="smt-tabs__toggle" id="' . esc_attr( $btn_id ) . '" aria-expanded="false" aria-controls="' . esc_attr( $more_id ) . '">';
					$h .= '<span class="smt-tabs__label">' . esc_html( $row['label'] ) . '</span>';
					$h .= '<svg class="smt__chevron" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"></path></svg>';
					$h .= '</button>';
				} else {
					$h .= '<span class="smt-tabs__toggle smt-tabs__toggle--plain"><span class="smt-tabs__label">' . esc_html( $row['label'] ) . '</span></span>';
				}
				$h .= '<span class="smt-tabs__value">' . self::cell( $cell, $s ) . '</span></div>';
				if ( $has_desc ) {
					$h .= '<div class="smt-tabs__more" id="' . esc_attr( $more_id ) . '" role="region" aria-labelledby="' . esc_attr( $btn_id ) . '" hidden>';
					$h .= '<div class="smt__panel-inner">' . wp_kses_post( wpautop( $row['description'] ) ) . '</div></div>';
				}
				$h .= '</div>';
			}
			$h .= '</div>';
		}
		$h .= '</div></div>';
		return $h;
	}

	/**
	 * UX Builder renders the element through its own request, where enqueued assets are never printed.
	 * Print the stylesheet and script next to the table, once per request.
	 */
	private static function inline_assets(): string {
		static $done = false;
		if ( $done || ! self::in_builder() ) {
			return '';
		}
		$done = true;
		return '<link rel="stylesheet" href="' . esc_url( SMT_PLUGIN_URL . 'assets/frontend.css?ver=' . SMT_VERSION ) . '" />'
			. '<script src="' . esc_url( SMT_PLUGIN_URL . 'assets/frontend.js?ver=' . SMT_VERSION ) . '"></script>';
	}

	public static function in_builder(): bool {
		if ( function_exists( 'ux_builder_is_active' ) && ux_builder_is_active() ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_GET['app'] ) && 'uxbuilder' === sanitize_key( wp_unslash( $_GET['app'] ) ) || ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && 0 === strpos( (string) $_REQUEST['action'], 'ux_builder' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * The level's picture from the media library. Decorative: the name is next to it.
	 */
	private static function level_image( int $id, string $class = 'smt__head-icon', int $size = 28 ): string {
		if ( $id <= 0 ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $id, 'medium' );
		if ( ! $url ) {
			return '';
		}
		return '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $url ) . '" alt="" width="' . $size . '" height="' . $size . '" loading="lazy" decoding="async" />';
	}

	private static function arrow( string $dir ): string {
		$d = 'left' === $dir ? '<path d="m15 18-6-6 6-6"></path>' : '<path d="m9 18 6-6-6-6"></path>';
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
	}
}

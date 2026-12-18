<?php
/**
 * Global settings: colors, labels and column sizes.
 *
 * @package Sammenligningstabell
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMT_Settings {

	/**
	 * Defaults: color set A (WCAG AA), based on watercircles.se's teal (#009ab2) darkened for contrast.
	 */
	public static function defaults(): array {
		return array(
			'color_primary'     => '#00778c',
			'color_header_text' => '#ffffff',
			'color_check'       => '#00778c',
			'color_cross'       => '#c4162a',
			'color_addon'       => '#00778c',
			'color_value'       => '#005663',
			'color_text'        => '#262626',
			'color_label_bg'    => '#ffffff',
			'color_cell_bg'     => '#ffffff',
			'color_line'        => '#dfe6ea',
			'color_tabs_card'   => '#ffffff',
			'color_tabs_bar'    => '#edf1f3',
			'color_tabs_text'   => '#262626',
			'color_tabs_active' => '#ffffff',
			'color_tabs_active_text' => '#262626',
			'color_tabs_check'  => '#00778c',
			'color_tabs_line'   => '#dfe6ea',
			'color_header_border' => '#005663',
			'header_border'     => 0,
			'header_border_width' => 3,
			'layout'           => 'scroll',
			'layout_breakpoint' => 768,
			'tabs_overflow'    => 'scroll',
			'tabs_card'        => 1,
			'tabs_title'       => 1,
			'sticky_header'    => 0,
			'sticky_selector'  => 'header#header .header-wrapper',
			'icon_white'        => 1,
			'radius'            => 0,
			'addon_label'       => 'Tillägg',
			'empty_label'       => '—',
			'sr_check'          => 'Ingår',
			'sr_cross'          => 'Ingår inte',
			'visible_mobile'    => 3,
			'visible_desktop'   => 6,
		);
	}

	/**
	 * Keys that hold colors, with their admin labels.
	 */
	public static function color_fields(): array {
		return array(
			'color_primary'     => array( __( 'Header background', 'sammenligningstabell' ), __( 'Level headers and scroll buttons.', 'sammenligningstabell' ) ),
			'color_header_text' => array( __( 'Header text', 'sammenligningstabell' ), __( 'Text and icons on the level headers.', 'sammenligningstabell' ) ),
			'color_check'       => array( __( 'Check', 'sammenligningstabell' ), __( 'Included.', 'sammenligningstabell' ) ),
			'color_cross'       => array( __( 'Cross', 'sammenligningstabell' ), __( 'Not included.', 'sammenligningstabell' ) ),
			'color_addon'       => array( __( 'Add-on', 'sammenligningstabell' ), __( 'Available as an add-on.', 'sammenligningstabell' ) ),
			'color_value'       => array( __( 'Text values', 'sammenligningstabell' ), __( 'Prices and amounts in cells.', 'sammenligningstabell' ) ),
			'color_text'        => array( __( 'Body text', 'sammenligningstabell' ), __( 'Row labels and descriptions.', 'sammenligningstabell' ) ),
			'color_label_bg'    => array( __( 'Label column background', 'sammenligningstabell' ), __( 'The first, fixed column.', 'sammenligningstabell' ) ),
			'color_cell_bg'     => array( __( 'Cell background', 'sammenligningstabell' ), __( 'The level cells. White gives the cleanest look.', 'sammenligningstabell' ) ),
			'color_header_border' => array( __( 'Header border', 'sammenligningstabell' ), __( 'Bottom border of the header, when enabled below.', 'sammenligningstabell' ) ),
			'color_tabs_card'   => array( __( 'Tabs: card background', 'sammenligningstabell' ), __( 'The box around the tabs layout.', 'sammenligningstabell' ) ),
			'color_tabs_bar'    => array( __( 'Tabs: tab bar', 'sammenligningstabell' ), __( 'Background behind the tabs.', 'sammenligningstabell' ) ),
			'color_tabs_text'   => array( __( 'Tabs: tab text', 'sammenligningstabell' ), __( 'Text on the inactive tabs. Row labels use Body text.', 'sammenligningstabell' ) ),
			'color_tabs_active' => array( __( 'Tabs: active tab', 'sammenligningstabell' ), __( 'Background of the chosen tab.', 'sammenligningstabell' ) ),
			'color_tabs_active_text' => array( __( 'Tabs: active tab text', 'sammenligningstabell' ), __( 'Text on the chosen tab.', 'sammenligningstabell' ) ),
			'color_tabs_check'  => array( __( 'Tabs: check', 'sammenligningstabell' ), __( 'Check mark and values in the rows.', 'sammenligningstabell' ) ),
			'color_tabs_line'   => array( __( 'Tabs: dividers', 'sammenligningstabell' ), __( 'Row lines and the card border.', 'sammenligningstabell' ) ),
			'color_line'        => array( __( 'Row divider', 'sammenligningstabell' ), __( 'The thin line between rows.', 'sammenligningstabell' ) ),
		);
	}

	public static function get(): array {
		$saved = get_option( SMT_OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Cleans a settings payload. Unknown keys are dropped; empty colors fall back to defaults.
	 */
	public static function sanitize( array $raw ): array {
		$defaults = self::defaults();
		$out      = array();
		foreach ( array_keys( self::color_fields() ) as $key ) {
			$value       = isset( $raw[ $key ] ) ? smtui_color_input_sanitize( $raw[ $key ] ) : '';
			$out[ $key ] = '' !== $value ? $value : $defaults[ $key ];
		}
		$out['layout']                = ( isset( $raw['layout'] ) && in_array( $raw['layout'], array( 'tabs', 'responsive' ), true ) ) ? $raw['layout'] : 'scroll';
		$out['tabs_overflow']          = ( isset( $raw['tabs_overflow'] ) && 'wrap' === $raw['tabs_overflow'] ) ? 'wrap' : 'scroll';
		$out['layout_breakpoint']     = isset( $raw['layout_breakpoint'] ) ? max( 320, min( 1600, (int) $raw['layout_breakpoint'] ) ) : $defaults['layout_breakpoint'];
		$out['tabs_card']             = ! empty( $raw['tabs_card'] ) ? 1 : 0;
		$out['tabs_title']            = ! empty( $raw['tabs_title'] ) ? 1 : 0;
		$out['sticky_header']        = ! empty( $raw['sticky_header'] ) ? 1 : 0;
		$out['sticky_selector']      = isset( $raw['sticky_selector'] ) ? trim( wp_strip_all_tags( (string) $raw['sticky_selector'] ) ) : $defaults['sticky_selector'];
		$out['header_border']       = ! empty( $raw['header_border'] ) ? 1 : 0;
		$out['header_border_width'] = isset( $raw['header_border_width'] ) ? max( 1, min( 10, (int) $raw['header_border_width'] ) ) : $defaults['header_border_width'];
		$out['icon_white']      = ! empty( $raw['icon_white'] ) ? 1 : 0;
		$out['radius']          = isset( $raw['radius'] ) ? max( 0, min( 24, (int) $raw['radius'] ) ) : $defaults['radius'];
		$out['addon_label']     = isset( $raw['addon_label'] ) ? sanitize_text_field( (string) $raw['addon_label'] ) : $defaults['addon_label'];
		$out['empty_label']     = isset( $raw['empty_label'] ) ? sanitize_text_field( (string) $raw['empty_label'] ) : $defaults['empty_label'];
		$out['sr_check']        = isset( $raw['sr_check'] ) ? sanitize_text_field( (string) $raw['sr_check'] ) : $defaults['sr_check'];
		$out['sr_cross']        = isset( $raw['sr_cross'] ) ? sanitize_text_field( (string) $raw['sr_cross'] ) : $defaults['sr_cross'];
		$out['visible_mobile']  = isset( $raw['visible_mobile'] ) ? max( 1, min( 6, (int) $raw['visible_mobile'] ) ) : $defaults['visible_mobile'];
		$out['visible_desktop'] = isset( $raw['visible_desktop'] ) ? max( 2, min( 12, (int) $raw['visible_desktop'] ) ) : $defaults['visible_desktop'];
		return $out;
	}
}

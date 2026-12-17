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
	 * Defaults taken from watercircles.se (Flatsome primary #009ab2, secondary #005663, alert #ed1b2e).
	 */
	public static function defaults(): array {
		return array(
			'color_primary'     => '#009ab2',
			'color_header_text' => '#ffffff',
			'color_check'       => '#009ab2',
			'color_cross'       => '#ed1b2e',
			'color_addon'       => '#009ab2',
			'color_value'       => '#009ab2',
			'color_text'        => '#333333',
			'color_label_bg'    => '#ffffff',
			'color_cell_bg'     => '#e8f2f7',
			'color_border'      => '#ffffff',
			'color_line'        => '#ececec',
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
			'color_cell_bg'     => array( __( 'Cell background', 'sammenligningstabell' ), __( 'The level columns.', 'sammenligningstabell' ) ),
			'color_border'      => array( __( 'Cell gap', 'sammenligningstabell' ), __( 'The line between level cells.', 'sammenligningstabell' ) ),
			'color_line'        => array( __( 'Row divider', 'sammenligningstabell' ), __( 'The line under each row label.', 'sammenligningstabell' ) ),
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

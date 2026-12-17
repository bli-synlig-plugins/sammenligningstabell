<?php
/* wpui toggle-group@1.2.0 */
/**
 * Toggle group.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Segmented choice built from native radios, so arrow keys come from the browser.
 *
 * @param array $args Arguments.
 * @return string
 */
function smtui_toggle_group( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'legend'     => '',
			'name'       => '',
			'value'      => '',
			'options'    => array(),
			'data_field' => '',
			'disabled'   => false,
			'class'      => '',
			'attrs'      => array(),
		)
	);
	$a = smtui_filter_args( 'toggle_group', $a );

	$name = '' !== (string) $a['name'] ? (string) $a['name'] : smtui_uid( 'toggle' );
	$current = (string) $a['value'];
	$attrs = array(
		'class' => smtui_classes( 'smtui-toggle', $a['class'] ),
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$html = '<fieldset' . smtui_attrs( $attrs ) . '>';
	$legend = '' !== (string) $a['legend'] ? (string) $a['legend'] : __( 'Velg', 'sammenligningstabell' );
	$html .= '<legend class="smtui-sr-only">' . esc_html( $legend ) . '</legend>';
	if ( is_array( $a['options'] ) ) {
		foreach ( $a['options'] as $option ) {
			if ( is_string( $option ) ) {
				$option = array(
					'value' => $option,
					'label' => $option,
				);
			}
			if ( ! is_array( $option ) ) {
				continue;
			}
			$value = isset( $option['value'] ) ? (string) $option['value'] : '';
			$label = isset( $option['label'] ) ? (string) $option['label'] : $value;
			$input = array(
				'class' => 'smtui-toggle__input',
				'type'  => 'radio',
				'name'  => $name,
				'value' => $value,
			);
			if ( $value === $current ) {
				$input['checked'] = 'checked';
			}
			if ( $a['disabled'] || ! empty( $option['disabled'] ) ) {
				$input['disabled'] = 'disabled';
			}
			if ( '' !== (string) $a['data_field'] ) {
				$input['data-field'] = (string) $a['data_field'];
			}
			$html .= '<label class="smtui-toggle__item">';
			$html .= '<input' . smtui_attrs( $input ) . ' />';
			$html .= '<span class="smtui-toggle__label">' . esc_html( $label ) . '</span>';
			$html .= '</label>';
		}
	}
	$html .= '</fieldset>';
	return $html;
}

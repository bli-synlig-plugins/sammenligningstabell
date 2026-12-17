<?php
/* wpui label@1.1.0 */
/**
 * Label.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Form label.
 *
 * @param array $args {
 *     @type string $label    Visible text.
 *     @type string $for      id of the control.
 *     @type bool   $required Shows a required marker.
 *     @type string $class    Extra class.
 *     @type array  $attrs    Extra attributes.
 * }
 * @return string
 */
function smtui_label( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'    => '',
			'for'      => '',
			'required' => false,
			'class'    => '',
			'attrs'    => array(),
		)
	);
	$a = smtui_filter_args( 'label', $a );

	$attrs = array( 'class' => smtui_classes( 'smtui-label', $a['class'] ) );
	if ( '' !== (string) $a['for'] ) {
		$attrs['for'] = (string) $a['for'];
	}
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$html = esc_html( (string) $a['label'] );
	if ( $a['required'] ) {
		$html .= '<span class="smtui-label__required" aria-hidden="true">*</span>';
		$html .= '<span class="smtui-sr-only"> ' . esc_html__( '(påkrevd)', 'sammenligningstabell' ) . '</span>';
	}

	return '<label' . smtui_attrs( $attrs ) . '>' . $html . '</label>';
}

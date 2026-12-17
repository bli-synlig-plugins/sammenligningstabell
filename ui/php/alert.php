<?php
/* wpui alert@1.1.0 */
/**
 * Alert.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inline notice.
 *
 * @param array $args variant, title, description, class, attrs.
 * @return string
 */
function smtui_alert( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'variant'     => 'info',
			'title'       => '',
			'description' => '',
			'class'       => '',
			'attrs'       => array(),
		)
	);
	$a = smtui_filter_args( 'alert', $a );

	$a['variant'] = smtui_enum( $a['variant'], array( 'info', 'success', 'warning', 'destructive' ), 'info' );
	$icons = array(
		'info'        => 'info',
		'success'     => 'circle-check',
		'warning'     => 'circle-alert',
		'destructive' => 'circle-alert',
	);
	$role = ( 'warning' === $a['variant'] || 'destructive' === $a['variant'] ) ? 'alert' : 'status';
	$attrs = array(
		'class'        => smtui_classes( 'smtui-alert', $a['class'] ),
		'data-variant' => $a['variant'],
		'role'         => $role,
	);
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	$html = '<div' . smtui_attrs( $attrs ) . '>';
	$html .= '<span class="smtui-alert__icon" aria-hidden="true">' . smtui_icon( $icons[ $a['variant'] ], array( 'size' => 16 ) ) . '</span>';
	$html .= '<div class="smtui-alert__body">';
	if ( '' !== (string) $a['title'] ) {
		$html .= '<p class="smtui-alert__title">' . esc_html( (string) $a['title'] ) . '</p>';
	}
	if ( '' !== (string) $a['description'] ) {
		$html .= '<p class="smtui-alert__description">' . esc_html( (string) $a['description'] ) . '</p>';
	}
	$html .= '</div></div>';
	return $html;
}

<?php
/* wpui empty@1.1.0 */
/**
 * Empty state.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Empty state. Children are the action slot.
 *
 * @param array $args     icon, title, description, class, attrs.
 * @param mixed $children Action HTML.
 * @return string
 */
function smtui_empty( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'icon'        => 'search',
			'title'       => '',
			'description' => '',
			'class'       => '',
			'attrs'       => array(),
		)
	);
	$a = smtui_filter_args( 'empty', $a );
	$attrs = array( 'class' => smtui_classes( 'smtui-empty', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	$html = '<div' . smtui_attrs( $attrs ) . '>';
	if ( '' !== (string) $a['icon'] ) {
		$html .= '<div class="smtui-empty__media" aria-hidden="true">' . smtui_icon( (string) $a['icon'], array( 'size' => 20 ) ) . '</div>';
	}
	if ( '' !== (string) $a['title'] ) {
		$html .= '<p class="smtui-empty__title">' . esc_html( (string) $a['title'] ) . '</p>';
	}
	if ( '' !== (string) $a['description'] ) {
		$html .= '<p class="smtui-empty__description">' . esc_html( (string) $a['description'] ) . '</p>';
	}
	$actions = smtui_render_children( $children );
	if ( '' !== $actions ) {
		$html .= '<div class="smtui-empty__content">' . $actions . '</div>';
	}
	$html .= '</div>';
	return $html;
}

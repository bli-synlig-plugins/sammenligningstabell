<?php
/* wpui tabs@1.3.0 */
/**
 * Tabs.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabs. Vertical from 960px, horizontal below. Keyboard is in tabs.js.
 *
 * @param array $args label, active, tabs[{id,label,badge,content}], class, attrs.
 * @return string
 */
function smtui_tabs( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'  => '',
			'active' => '',
			'tabs'   => array(),
			'class'  => '',
			'attrs'  => array(),
		)
	);
	$a = smtui_filter_args( 'tabs', $a );

	$tabs = is_array( $a['tabs'] ) ? $a['tabs'] : array();
	$ids = array();
	foreach ( $tabs as $tab ) {
		if ( is_array( $tab ) && isset( $tab['id'] ) ) {
			$ids[] = (string) $tab['id'];
		}
	}
	$active = (string) $a['active'];
	if ( ! in_array( $active, $ids, true ) ) {
		$active = isset( $ids[0] ) ? $ids[0] : '';
	}

	$root = array(
		'class'    => smtui_classes( 'smtui-tabs', $a['class'] ),
		'data-smtui' => 'tabs',
	);
	if ( is_array( $a['attrs'] ) ) {
		$root = array_merge( $root, $a['attrs'] );
	}

	$list_label = '' !== (string) $a['label'] ? (string) $a['label'] : __( 'Faner', 'sammenligningstabell' );
	$html = '<div' . smtui_attrs( $root ) . '>';
	$html .= '<div class="smtui-tabs__list" role="tablist" aria-label="' . esc_attr( $list_label ) . '" aria-orientation="horizontal">';
	$panels = '';
	foreach ( $tabs as $tab ) {
		if ( ! is_array( $tab ) ) {
			continue;
		}
		$id = isset( $tab['id'] ) ? preg_replace( '/[^a-z0-9_-]/', '', (string) $tab['id'] ) : '';
		if ( '' === $id ) {
			$id = smtui_uid( 'tab' );
		}
		$label = isset( $tab['label'] ) ? (string) $tab['label'] : $id;
		$badge = isset( $tab['badge'] ) ? (string) $tab['badge'] : '';
		$content = isset( $tab['content'] ) ? (string) $tab['content'] : '';
		$on = $id === $active;
		$tab_id = 'smtui-tab-' . $id;
		$panel_id = 'smtui-panel-' . $id;
		$button = array(
			'class'           => 'smtui-tabs__tab',
			'type'            => 'button',
			'role'            => 'tab',
			'id'              => $tab_id,
			'aria-controls'   => $panel_id,
			'aria-selected'   => $on ? 'true' : 'false',
			'tabindex'        => $on ? '0' : '-1',
		);
		$html .= '<button' . smtui_attrs( $button ) . '>' . esc_html( $label );
		if ( '' !== $badge ) {
			$html .= smtui_badge(
				array(
					'label'   => $badge,
					'variant' => $on ? 'secondary' : 'outline',
					'shape'   => 'circle',
				)
			);
		}
		$html .= '</button>';
		$panel = array(
			'class'           => 'smtui-tabs__panel',
			'role'            => 'tabpanel',
			'id'              => $panel_id,
			'aria-labelledby' => $tab_id,
		);
		if ( ! $on ) {
			$panel['hidden'] = 'hidden';
		}
		$panels .= '<div' . smtui_attrs( $panel ) . '>' . $content . '</div>';
	}
	$html .= '</div>' . $panels . '</div>';
	return $html;
}

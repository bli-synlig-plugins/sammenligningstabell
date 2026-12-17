<?php
/* wpui admin-shell@1.5.0 */
/**
 * Admin Shell block.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starts the admin shell.
 *
 * @param array $args {
 *     @type string $title       Page title.
 *     @type string $description Page description.
 *     @type string $version     Version badge.
 *     @type array  $tabs        Array of array('id', 'label', 'badge').
 *     @type string $tabs_label  Accessible name of the tab list. Default «Seksjoner».
 *     @type string $nav         Ready HTML from smtui_nav_menu(), shown in the nav column instead of tabs.
 *     @type string $top_nav     Ready HTML from smtui_nav_menu( layout navbar ): a row above a sidebar menu. Used only with a sidebar $nav.
 *     @type string $nav_layout  Layout of that menu: 'sidebar' (default) or 'navbar' (a row above the content).
 * }
 * @return string
 */
function smtui_admin_start( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'       => '',
			'description' => '',
			'version'     => '',
			'tabs'        => array(),
			'tabs_label'  => __( 'Seksjoner', 'sammenligningstabell' ),
			'nav'         => '',
			'top_nav'     => '',
			'nav_layout'  => 'sidebar',
		)
	);
	$a = smtui_filter_args( 'admin_start', $a );

	// A nav menu (links between pages) takes the nav column when there are no tabs.
	$has_nav = empty( $a['tabs'] ) && '' !== (string) $a['nav'];
	// Without tabs or a nav menu there is no nav column: the main area takes the full width.
	$app = empty( $a['tabs'] ) && ! $has_nav ? 'smtui-app smtui-app--single' : 'smtui-app';
	if ( $has_nav ) {
		// The menu and the content form one framed panel; a navbar is the top row of it.
		$app .= 'navbar' === $a['nav_layout'] ? ' smtui-app--navbar' : ' smtui-app--framed';
	}
	// A navbar row above the sidebar: both menus in the same frame.
	$has_top = $has_nav && 'navbar' !== $a['nav_layout'] && '' !== (string) $a['top_nav'];
	if ( $has_top ) {
		$app .= ' smtui-app--top';
	}
	$html  = '<div class="wrap smtui-admin">';
	$html .= '<div class="' . $app . '"' . ( empty( $a['tabs'] ) ? '' : ' data-smtui="tabs"' ) . '>';

	// smtui_page_header() renders its own <header>, so the wrapper is a plain div.
	$top = '<div class="smtui-top">' . smtui_page_header(
		array(
			'title'         => $a['title'],
			'description'   => $a['description'],
			'badge'         => $a['version'],
			'badge_variant' => 'secondary',
		)
	) . '</div>';
	if ( ! $has_nav ) {
		$html .= $top;
	}

	if ( $has_top ) {
		// Built by smtui_nav_menu() and already escaped.
		$html .= '<div class="smtui-topnav">' . $a['top_nav'] . '</div>';
	}

	if ( ! empty( $a['tabs'] ) ) {
		$html .= '<div' . smtui_attrs(
			array(
				'class'            => 'smtui-nav smtui-tabs__list',
				'role'             => 'tablist',
				'aria-orientation' => 'vertical',
				'aria-label'       => (string) $a['tabs_label'],
			)
		) . '>';
		foreach ( array_values( $a['tabs'] ) as $i => $tab ) {
			$id    = isset( $tab['id'] ) ? preg_replace( '/[^a-z0-9_-]/', '', (string) $tab['id'] ) : '';
			$on    = 0 === $i;
			$badge = isset( $tab['badge'] ) && '' !== $tab['badge'] ? smtui_badge(
				array(
					'label'   => $tab['badge'],
					'variant' => 'secondary',
				)
			) : '';
			// Roving tabindex from the start: only the selected tab is in the Tab order, even before JS runs.
			$html .= '<button' . smtui_attrs(
				array(
					'class'         => 'smtui-tabs__tab',
					'type'          => 'button',
					'role'          => 'tab',
					'id'            => 'smtui-tab-btn-' . $id,
					'aria-controls' => 'smtui-tab-' . $id,
					'aria-selected' => $on ? 'true' : 'false',
					'tabindex'      => $on ? '0' : '-1',
				)
			) . '>';
			$html .= esc_html( isset( $tab['label'] ) ? (string) $tab['label'] : $id ) . $badge;
			$html .= '</button>';
		}
		$html .= '</div>';
	}

	if ( $has_nav ) {
		// The menu is built by smtui_nav_menu() and already escaped.
		$html .= '<div class="smtui-nav smtui-nav--menu">' . $a['nav'] . '</div>';
	}

	$html .= '<main class="smtui-main">';
	if ( $has_nav ) {
		// With a nav menu the header sits at the top of the framed content area.
		$html .= $top;
	}
	return $html;
}

/**
 * Ends the admin shell and prints the save bar and the toast region.
 *
 * @param array $save_bar Arguments for smtui_save_bar() (action, labels, …).
 * @return string
 */
function smtui_admin_end( array $save_bar = array() ) {
	$html  = '</main>';
	$html .= '</div>';
	$html .= smtui_save_bar( $save_bar );
	$html .= '</div>';
	return $html;
}

/**
 * Renders a tab panel.
 *
 * @param string $id    Tab id.
 * @param string $html  Panel content.
 * @param bool   $first Whether it's the first panel.
 * @return string
 */
function smtui_tab_panel( $id, $html, $first = false ) {
	$id     = preg_replace( '/[^a-z0-9_-]/', '', (string) $id );
	$hidden = $first ? '' : ' hidden';
	return '<section class="smtui-tab smtui-tabs__panel" role="tabpanel" id="smtui-tab-' . esc_attr( $id ) . '" aria-labelledby="smtui-tab-btn-' . esc_attr( $id ) . '"' . $hidden . '>' . $html . '</section>';
}

<?php
/* wpui nav-menu@1.1.0 */
/**
 * Nav Menu.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps an anchor id to characters that are safe in an id and a URL fragment.
 *
 * @param mixed $anchor Raw anchor.
 * @return string
 */
function smtui_nav_menu_anchor( $anchor ) {
	return preg_replace( '/[^A-Za-z0-9_:.-]/', '', ltrim( (string) $anchor, '#' ) );
}

/**
 * One link in the menu.
 *
 * @param array $item Item arguments (see smtui_nav_menu()).
 * @param array $ctx  Context: current, current_section, group_href, group_current, strings.
 * @return string Empty when the item has no label or nowhere to go.
 */
function smtui_nav_menu_item( array $item, array $ctx ) {
	$label  = isset( $item['label'] ) ? (string) $item['label'] : '';
	$anchor = isset( $item['anchor'] ) ? smtui_nav_menu_anchor( $item['anchor'] ) : '';
	$href   = isset( $item['href'] ) ? (string) $item['href'] : '';
	$id     = isset( $item['id'] ) ? (string) $item['id'] : '';

	if ( '' !== $anchor ) {
		// A section on the page you are on is a plain fragment. On another page it is that page plus the fragment.
		if ( '' === $href ) {
			$href = $ctx['group_current'] ? '' : (string) $ctx['group_href'];
		}
		$href .= '#' . $anchor;
	}
	if ( '' === $label || '' === $href ) {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Et menyelement trenger label og href (eller anchor).', 'sammenligningstabell' ), '1.5.0' );
		return '';
	}

	$attrs = array(
		'class' => 'smtui-nav-menu__link',
		'href'  => $href,
	);
	if ( '' !== $anchor ) {
		$attrs['data-anchor'] = $anchor;
	}

	$is_page = '' === $anchor && ( ( '' !== $id && $id === $ctx['current'] ) || ! empty( $item['current'] ) );
	if ( $is_page ) {
		$attrs['aria-current'] = 'page';
	} elseif ( '' !== $anchor && '' !== $ctx['current_section'] && $anchor === $ctx['current_section'] ) {
		$attrs['aria-current'] = 'location';
	}

	$external = ! empty( $item['external'] );
	if ( $external ) {
		$attrs['target'] = '_blank';
		$attrs['rel']    = 'noopener noreferrer';
	}
	if ( isset( $item['attrs'] ) && is_array( $item['attrs'] ) ) {
		$attrs = array_merge( $attrs, $item['attrs'] );
	}

	$inner = '';
	if ( ! empty( $item['icon'] ) ) {
		$inner .= smtui_icon( (string) $item['icon'] );
	}
	$inner .= '<span class="smtui-nav-menu__text">' . esc_html( $label ) . '</span>';

	if ( isset( $item['badge'] ) && '' !== (string) $item['badge'] ) {
		$badge_label = isset( $item['badge_label'] ) ? (string) $item['badge_label'] : '';
		$badge_args  = array(
			'label'   => (string) $item['badge'],
			'variant' => smtui_enum( isset( $item['badge_variant'] ) ? $item['badge_variant'] : 'secondary', array( 'default', 'secondary', 'outline', 'success', 'warning', 'destructive' ), 'secondary' ),
		);
		if ( '' !== $badge_label ) {
			// The number alone says little to a screen reader, so it hears the label instead.
			$badge_args['attrs'] = array( 'aria-hidden' => 'true' );
		}
		$inner .= smtui_badge( $badge_args );
		if ( '' !== $badge_label ) {
			$inner .= '<span class="smtui-sr-only">' . esc_html( $badge_label ) . '</span>';
		}
	}
	if ( $external ) {
		$inner .= smtui_icon( 'external-link', array( 'size' => 14 ) );
		$inner .= '<span class="smtui-sr-only">' . esc_html( $ctx['external_label'] ) . '</span>';
	}

	return '<li class="smtui-nav-menu__item"><a' . smtui_attrs( $attrs ) . '>' . $inner . '</a></li>';
}

/**
 * Navigation between pages, and between the sections of a page. Real links, not tabs.
 *
 * Items are { id, label, href, anchor, icon, badge, badge_label, badge_variant, current, external, attrs }.
 * Groups are { id, label, href, items }. A group with an href is a page of its own, and its title is a link.
 * An item with an anchor points at a section: "#anchor" when its group is the current page, otherwise the
 * group's href plus "#anchor". nav-menu.js scrolls to the section and follows it while the page scrolls.
 *
 * @param array $args {
 *     @type string $label           aria-label on the nav. Required: a page can have several navs.
 *     @type string $layout          navbar (a row, for the top of a page) | sidebar (a column, for the side).
 *     @type array  $items           Items without a group.
 *     @type array  $groups          Groups with their items. Used instead of items for sections.
 *     @type string $current         Id of the current page (an item or a group).
 *     @type string $current_section Anchor of the section marked as current from the start.
 *     @type string $toggle_label    Text on the button that opens a sidebar on narrow screens.
 *     @type bool   $collapse        Sidebar: becomes a button below 960px. False keeps the list open.
 *     @type bool   $scroll_spy      Sidebar: follow the scroll and scroll smoothly to sections.
 *     @type int    $heading_level   Level of the group titles, 2 to 4.
 *     @type string $external_label  Hidden text on links that open in a new tab.
 *     @type string $id              Id on the root.
 *     @type string $class           Extra class.
 *     @type array  $attrs           Extra attributes.
 * }
 * @return string
 */
function smtui_nav_menu( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'           => '',
			'layout'          => 'navbar',
			'items'           => array(),
			'groups'          => array(),
			'current'         => '',
			'current_section' => '',
			'toggle_label'    => __( 'Meny', 'sammenligningstabell' ),
			'collapse'        => true,
			'scroll_spy'      => true,
			'heading_level'   => 2,
			'external_label'  => __( '(åpnes i ny fane)', 'sammenligningstabell' ),
			'id'              => '',
			'class'           => '',
			'attrs'           => array(),
		)
	);
	$a = smtui_filter_args( 'nav_menu', $a );

	if ( '' === trim( (string) $a['label'] ) ) {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Menyen mangler label. Gi den et navn, for eksempel «Innstillinger», så skjermlesere kan skille den fra andre menyer.', 'sammenligningstabell' ), '1.5.0' );
	}

	$sidebar = 'sidebar' === smtui_enum( $a['layout'], array( 'navbar', 'sidebar' ), 'navbar' );
	$level   = min( 4, max( 2, (int) $a['heading_level'] ) );
	$current = (string) $a['current'];
	$section = smtui_nav_menu_anchor( $a['current_section'] );
	$groups  = is_array( $a['groups'] ) && array() !== $a['groups'] ? array_values( $a['groups'] ) : array( array( 'items' => $a['items'] ) );

	$ctx = array(
		'current'         => $current,
		'current_section' => $section,
		'external_label'  => (string) $a['external_label'],
		'group_href'      => '',
		'group_current'   => false,
	);

	$body          = '';
	$flat          = '';
	$toggle_group  = '';
	$toggle_detail = '';
	foreach ( $groups as $group ) {
		if ( ! is_array( $group ) ) {
			continue;
		}
		$group_id      = isset( $group['id'] ) ? (string) $group['id'] : '';
		$group_label   = isset( $group['label'] ) ? (string) $group['label'] : '';
		$group_href    = isset( $group['href'] ) ? (string) $group['href'] : '';
		$group_current = '' !== $group_id && $group_id === $current;

		$ctx['group_href']    = $group_href;
		$ctx['group_current'] = $group_current;

		$links = '';
		foreach ( isset( $group['items'] ) && is_array( $group['items'] ) ? $group['items'] : array() as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$link = smtui_nav_menu_item( $item, $ctx );
			if ( '' === $link ) {
				continue;
			}
			$links .= $link;
			if ( false !== strpos( $link, 'aria-current="page"' ) && '' === $toggle_group ) {
				$toggle_group = isset( $item['label'] ) ? (string) $item['label'] : '';
			}
			if ( false !== strpos( $link, 'aria-current="location"' ) ) {
				$toggle_detail = isset( $item['label'] ) ? (string) $item['label'] : '';
			}
		}
		if ( $group_current ) {
			$toggle_group = $group_label;
		}

		$flat .= $links;
		if ( ! $sidebar ) {
			continue;
		}

		$heading_id = '';
		$heading    = '';
		if ( '' !== $group_label ) {
			$heading_id = smtui_uid( 'nav-h' );
			$text       = esc_html( $group_label );
			if ( '' !== $group_href ) {
				$link_attrs = array(
					'class' => 'smtui-nav-menu__heading-link',
					'href'  => $group_href,
				);
				if ( $group_current ) {
					$link_attrs['aria-current'] = 'page';
				}
				$text = '<a' . smtui_attrs( $link_attrs ) . '>' . $text . '</a>';
			}
			$heading = '<h' . $level . ' class="smtui-nav-menu__heading" id="' . esc_attr( $heading_id ) . '">' . $text . '</h' . $level . '>';
		}
		$list = '';
		if ( '' !== $links ) {
			$list = '<ul class="smtui-nav-menu__list"' . ( '' !== $heading_id ? ' aria-labelledby="' . esc_attr( $heading_id ) . '"' : '' ) . '>' . $links . '</ul>';
		}
		if ( '' !== $heading || '' !== $list ) {
			$body .= '<div class="smtui-nav-menu__group">' . $heading . $list . '</div>';
		}
	}

	$root = array(
		'class'       => smtui_classes( 'smtui-nav-menu', $a['class'] ),
		'data-smtui'    => 'nav-menu',
		'data-layout' => $sidebar ? 'sidebar' : 'navbar',
		'aria-label'  => (string) $a['label'],
	);
	if ( '' !== (string) $a['id'] ) {
		$root['id'] = (string) $a['id'];
	}
	if ( $sidebar ) {
		$root['data-collapse']   = $a['collapse'] ? 'true' : 'false';
		$root['data-scroll-spy'] = $a['scroll_spy'] ? 'true' : 'false';
	}
	if ( is_array( $a['attrs'] ) ) {
		$root = array_merge( $root, $a['attrs'] );
	}

	$html = '<nav' . smtui_attrs( $root ) . '>';
	if ( ! $sidebar ) {
		return $html . '<ul class="smtui-nav-menu__list">' . $flat . '</ul></nav>';
	}

	if ( $a['collapse'] ) {
		$panel_id = smtui_uid( 'nav-panel' );
		$where    = '' !== $toggle_detail && '' !== $toggle_group ? $toggle_group . ' · ' . $toggle_detail : ( '' !== $toggle_detail ? $toggle_detail : $toggle_group );
		// The button starts hidden: without script the whole list stays open, so there is no dead button.
		$html .= '<button type="button" class="smtui-nav-menu__toggle" hidden aria-expanded="false" aria-controls="' . esc_attr( $panel_id ) . '">'
			. '<span class="smtui-nav-menu__toggle-text"><span class="smtui-nav-menu__toggle-prefix">' . esc_html( (string) $a['toggle_label'] ) . '</span> '
			. '<span class="smtui-nav-menu__toggle-current">' . esc_html( $where ) . '</span></span>'
			. smtui_icon( 'chevrons-up-down' ) . '</button>';
		$html .= '<div class="smtui-nav-menu__panel" id="' . esc_attr( $panel_id ) . '">' . $body . '</div>';
	} else {
		$html .= '<div class="smtui-nav-menu__panel">' . $body . '</div>';
	}
	return $html . '</nav>';
}

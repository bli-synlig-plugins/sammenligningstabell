<?php
/* wpui button@1.3.0 */
/**
 * Button.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Button or link styled as a button.
 *
 * @param array $args {
 *     @type string $label         Visible label. Escaped.
 *     @type string $variant       primary|secondary|ghost|destructive|link. Default primary.
 *     @type string $size          sm|md|icon. Default md.
 *     @type string $type          button|submit|reset. Default button. Ignored when href is set.
 *     @type string $href          When set, renders an anchor.
 *     @type string $icon          Lucide name before the label.
 *     @type string $icon_end      Lucide name after the label.
 *     @type bool   $loading       Busy state: aria-busy, aria-disabled, spinner instead of icons,
 *                                 screen-reader text. Same markup as Smtui.button.setLoading( btn, true ).
 *     @type string $loading_label Screen-reader text while loading. Default "Laster". Emitted as
 *                                 data-loading-label so Smtui.button.setLoading() can reuse it.
 *     @type bool   $disabled      Disabled attribute, or aria-disabled on links.
 *     @type string $aria_label    Required when size is icon.
 *     @type string $class         Extra class.
 *     @type array  $attrs         Extra attributes.
 * }
 * @return string
 */
function smtui_button( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'         => '',
			'variant'       => 'primary',
			'size'          => 'md',
			'type'          => 'button',
			'href'          => '',
			'icon'          => '',
			'icon_end'      => '',
			'loading'       => false,
			'loading_label' => '',
			'disabled'      => false,
			'aria_label'    => '',
			'class'         => '',
			'attrs'         => array(),
		)
	);
	$a = smtui_filter_args( 'button', $a );

	$a['variant'] = smtui_enum( $a['variant'], array( 'primary', 'secondary', 'ghost', 'destructive', 'link' ), 'primary' );
	$a['size'] = smtui_enum( $a['size'], array( 'sm', 'md', 'icon' ), 'md' );
	$a['type'] = smtui_enum( $a['type'], array( 'button', 'submit', 'reset' ), 'button' );

	if ( 'icon' === $a['size'] && '' === (string) $a['aria_label'] ) {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Ikonknapper må ha aria_label.', 'sammenligningstabell' ), '1.0.0' );
	}

	$attrs = array(
		'class'        => smtui_classes( 'smtui-btn', $a['class'] ),
		'data-variant' => $a['variant'],
		'data-size'    => $a['size'],
	);

	if ( '' !== (string) $a['aria_label'] ) {
		$attrs['aria-label'] = (string) $a['aria_label'];
	}
	$loading_label = '' !== (string) $a['loading_label'] ? (string) $a['loading_label'] : __( 'Laster', 'sammenligningstabell' );
	if ( $a['loading'] || '' !== (string) $a['loading_label'] ) {
		$attrs['data-loading-label'] = $loading_label;
	}
	if ( $a['loading'] ) {
		// aria-disabled, not disabled: the button keeps focus while busy. button.js blocks the click.
		$attrs['aria-busy'] = 'true';
		$attrs['aria-disabled'] = 'true';
	}
	if ( $a['disabled'] ) {
		if ( '' !== (string) $a['href'] ) {
			$attrs['aria-disabled'] = 'true';
			$attrs['tabindex'] = '-1';
		} else {
			$attrs['disabled'] = 'disabled';
		}
	}

	$inner = '';
	if ( $a['loading'] ) {
		$inner .= smtui_icon( 'loader-circle', array( 'size' => 16, 'class' => 'smtui-btn__spinner' ) );
	} elseif ( '' !== (string) $a['icon'] ) {
		$inner .= smtui_icon( (string) $a['icon'], array( 'size' => 16 ) );
	}
	if ( '' !== (string) $a['label'] && 'icon' !== $a['size'] ) {
		$inner .= '<span class="smtui-btn__label">' . esc_html( (string) $a['label'] ) . '</span>';
	}
	if ( '' !== (string) $a['icon_end'] && ! $a['loading'] ) {
		$inner .= smtui_icon( (string) $a['icon_end'], array( 'size' => 16 ) );
	}
	if ( $a['loading'] ) {
		$inner .= '<span class="smtui-sr-only" data-smtui-loading-text="">' . esc_html( $loading_label ) . '</span>';
	}

	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}

	if ( '' !== (string) $a['href'] ) {
		$attrs['href'] = (string) $a['href'];
		return '<a' . smtui_attrs( $attrs ) . '>' . $inner . '</a>';
	}

	$attrs['type'] = $a['type'];
	return '<button' . smtui_attrs( $attrs ) . '>' . $inner . '</button>';
}

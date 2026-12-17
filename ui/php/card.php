<?php
/* wpui card@1.2.0 */
/**
 * Card and its parts.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Card shell.
 *
 * @param array $args     class, attrs.
 * @param mixed $children string|Closure|string[].
 * @return string
 */
function smtui_card( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'class' => '',
			'attrs' => array(),
		)
	);
	$a = smtui_filter_args( 'card', $a );
	$attrs = array( 'class' => smtui_classes( 'smtui-card', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . smtui_attrs( $attrs ) . '>' . smtui_render_children( $children ) . '</div>';
}

/**
 * Card header. Title and description render the heading. Children are the action slot.
 *
 * @param array $args     title, description, description_html, class, attrs.
 * @param mixed $children Action HTML, already escaped.
 * @return string
 */
function smtui_card_header( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'            => '',
			'description'      => '',
			'description_html' => '',
			'class'            => '',
			'attrs'            => array(),
		)
	);
	$a = smtui_filter_args( 'card_header', $a );
	$action   = smtui_render_children( $children );
	$has_desc = '' !== (string) $a['description'] || '' !== (string) $a['description_html'];
	$inner = '';
	if ( '' !== (string) $a['title'] || $has_desc ) {
		$inner .= '<div class="smtui-card__heading">';
		if ( '' !== (string) $a['title'] ) {
			$inner .= smtui_card_title( array( 'title' => $a['title'] ) );
		}
		if ( $has_desc ) {
			$inner .= smtui_card_description(
				array(
					'description'      => $a['description'],
					'description_html' => $a['description_html'],
				)
			);
		}
		$inner .= '</div>';
	}
	if ( '' !== $action ) {
		$inner .= '<div class="smtui-card__action">' . $action . '</div>';
	}
	$attrs = array( 'class' => smtui_classes( 'smtui-card__header', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . smtui_attrs( $attrs ) . '>' . $inner . '</div>';
}

/**
 * Card title.
 *
 * @param array $args title.
 * @return string
 */
function smtui_card_title( array $args = array() ) {
	$a = wp_parse_args( $args, array( 'title' => '', 'class' => '' ) );
	$a = smtui_filter_args( 'card_title', $a );
	return '<h2 class="' . esc_attr( smtui_classes( 'smtui-card__title', $a['class'] ) ) . '">' . esc_html( (string) $a['title'] ) . '</h2>';
}

/**
 * Card description. Muted color is only used on the white card surface.
 *
 * description is escaped. description_html wins when set and keeps inline markup
 * only: code, strong, em, br and a (href, target, rel).
 *
 * @param array $args description, description_html, class.
 * @return string
 */
function smtui_card_description( array $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'description'      => '',
			'description_html' => '',
			'class'            => '',
		)
	);
	$a = smtui_filter_args( 'card_description', $a );
	if ( '' !== (string) $a['description_html'] ) {
		$text = wp_kses( (string) $a['description_html'], smtui_inline_html() );
	} else {
		$text = esc_html( (string) $a['description'] );
	}
	return '<p class="' . esc_attr( smtui_classes( 'smtui-card__description', $a['class'] ) ) . '">' . $text . '</p>';
}

/**
 * Card content.
 *
 * @param array $args     class, attrs.
 * @param mixed $children Content HTML.
 * @return string
 */
function smtui_card_content( array $args = array(), $children = '' ) {
	$a = wp_parse_args( $args, array( 'class' => '', 'attrs' => array() ) );
	$a = smtui_filter_args( 'card_content', $a );
	$attrs = array( 'class' => smtui_classes( 'smtui-card__content', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . smtui_attrs( $attrs ) . '>' . smtui_render_children( $children ) . '</div>';
}

/**
 * Card footer.
 *
 * @param array $args     class, attrs.
 * @param mixed $children Footer HTML.
 * @return string
 */
function smtui_card_footer( array $args = array(), $children = '' ) {
	$a = wp_parse_args( $args, array( 'class' => '', 'attrs' => array() ) );
	$a = smtui_filter_args( 'card_footer', $a );
	$attrs = array( 'class' => smtui_classes( 'smtui-card__footer', $a['class'] ) );
	if ( is_array( $a['attrs'] ) ) {
		$attrs = array_merge( $attrs, $a['attrs'] );
	}
	return '<div' . smtui_attrs( $attrs ) . '>' . smtui_render_children( $children ) . '</div>';
}

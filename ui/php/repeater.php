<?php
/* wpui repeater@2.4.0 */
/**
 * Repeater: Accordion rows with move up/down, delete (confirmed in a Dialog)
 * and new rows from a <template>.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Repeater list.
 *
 * Rows come from smtui_repeater_row(). Pass one more row rendered with
 * 'template' => true as the template. Inside the template, use __INDEX__ in
 * names (items[__INDEX__][q]); the JS renumbers names to 0..n-1 after every
 * add, move and delete, and gives every id in a new row a unique value
 * (for, aria-controls, aria-labelledby and aria-describedby follow).
 *
 * The list carries data-field-list="$field" and each row data-field-row, so the
 * save bar collects array( $field => array( array( key => value ), … ) ),
 * which smtui_ajax_register() sanitizes with array( 'type' => 'list', 'fields' => … ).
 *
 * @param array        $args {
 *     @type string $label     Heading (h3) above the list. Also the group's accessible name.
 *     @type string $name      Form name base, for example "faq". Used to renumber names.
 *     @type string $field     data-field-list key for the save bar. Default $name.
 *     @type string $template  Row HTML from smtui_repeater_row( array( 'template' => true ), … ).
 *     @type string $add_label Text on the add button. Default "Legg til rad".
 *     @type bool   $add_button Show the add button. Default true. With false, rows are added
 *                             from code with Smtui.repeater.add( root, values ).
 *     @type string $empty     Text shown when there are no rows.
 *     @type array  $labels    confirm_title, confirm_description, confirm_label, cancel_label,
 *                             added, removed, moved (%1$s position, %2$s count).
 *     @type string $class     Extra class.
 * }
 * @param string|array $children Rows from smtui_repeater_row().
 * @return string
 */
function smtui_repeater( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'label'      => '',
			'name'       => '',
			'field'      => null,
			'template'   => '',
			'add_label'  => __( 'Legg til rad', 'sammenligningstabell' ),
			'add_button' => true,
			'empty'      => __( 'Ingen rader ennå.', 'sammenligningstabell' ),
			'labels'     => array(),
			'class'      => '',
		)
	);
	$a = smtui_filter_args( 'repeater', $a );

	$labels = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'confirm_title'       => __( 'Slette raden?', 'sammenligningstabell' ),
			'confirm_description' => __( 'Raden fjernes fra listen nå. Endringen er ikke lagret før du trykker Lagre.', 'sammenligningstabell' ),
			'confirm_label'       => __( 'Slett', 'sammenligningstabell' ),
			'cancel_label'        => __( 'Avbryt', 'sammenligningstabell' ),
			/* translators: Screen reader announcement after a row is added. */
			'added'               => __( 'Rad lagt til.', 'sammenligningstabell' ),
			/* translators: Screen reader announcement after a row is deleted. */
			'removed'             => __( 'Rad slettet.', 'sammenligningstabell' ),
			/* translators: 1: new position, 2: number of rows. */
			'moved'               => __( 'Flyttet til posisjon %1$s av %2$s.', 'sammenligningstabell' ),
		)
	);

	$name  = preg_replace( '/[^A-Za-z0-9_\-\[\]]/', '', (string) $a['name'] );
	$field = null === $a['field'] ? $name : (string) $a['field'];
	$uid   = smtui_uid( 'repeater' );

	$root = array(
		'class'            => smtui_classes( 'smtui-repeater', $a['class'] ),
		'data-smtui'         => 'repeater',
		'data-name'        => $name,
		'data-dialog'      => $uid . '-confirm',
		'data-msg-added'   => (string) $labels['added'],
		'data-msg-removed' => (string) $labels['removed'],
		'data-msg-moved'   => (string) $labels['moved'],
	);
	if ( '' !== (string) $a['label'] ) {
		$root['role']            = 'group';
		$root['aria-labelledby'] = $uid . '-label';
	}

	$html = '<div' . smtui_attrs( $root ) . '>';
	if ( '' !== (string) $a['label'] ) {
		$html .= '<h3 class="smtui-repeater__label" id="' . esc_attr( $uid . '-label' ) . '">' . esc_html( (string) $a['label'] ) . '</h3>';
	}

	$rows = smtui_render_children( $children );
	$list = array(
		'class'         => 'smtui-accordion smtui-repeater__list',
		'data-smtui'      => 'accordion',
		'data-multiple' => 'true',
	);
	if ( '' !== $field ) {
		$list['data-field-list'] = $field;
	}
	$html .= '<div' . smtui_attrs( $list ) . '>' . $rows . '</div>';
	$html .= '<p class="smtui-repeater__empty"' . ( '' === trim( $rows ) ? '' : ' hidden' ) . '>' . esc_html( (string) $a['empty'] ) . '</p>';

	$html .= '<div class="smtui-repeater__footer"' . ( $a['add_button'] ? '' : ' hidden' ) . '>';
	$html .= smtui_button(
		array(
			'label'   => (string) $a['add_label'],
			'variant' => 'secondary',
			'icon'    => 'plus',
			'class'   => 'smtui-repeater__add',
		)
	);
	$html .= '</div>';

	if ( '' !== (string) $a['template'] ) {
		$html .= '<template class="smtui-repeater__template">' . (string) $a['template'] . '</template>';
	}

	$html .= '<div class="smtui-sr-only" data-smtui-repeater-live="" aria-live="polite" aria-atomic="true"></div>';

	$html .= smtui_dialog(
		array(
			'id'            => $uid . '-confirm',
			'title'         => (string) $labels['confirm_title'],
			'description'   => (string) $labels['confirm_description'],
			'confirm_label' => (string) $labels['confirm_label'],
			'cancel_label'  => (string) $labels['cancel_label'],
			'variant'       => 'destructive',
			'trigger'       => false,
		)
	);

	$html .= '</div>';
	return $html;
}

/**
 * One repeater row: an Accordion item whose actions sit next to the trigger,
 * never inside it.
 *
 * @param array        $args {
 *     @type string $title       Row title. Empty: "untitled" text.
 *     @type string $description Muted text after the title.
 *     @type bool   $open        Expanded on load. Default false.
 *     @type bool   $template    Row for the <template>. Ids get __INDEX__. Default false.
 *     @type string $heading     h3|h4|h5. Default h4 (under the repeater's h3).
 *     @type array  $labels      untitled, move_up, move_down, remove.
 * }
 * @param string|array $children The row's fields. Give a field data-row-title to mirror its
 *                               value into the row title as the user types.
 * @return string
 */
function smtui_repeater_row( array $args = array(), $children = '' ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'       => '',
			'description' => '',
			'open'        => false,
			'template'    => false,
			'heading'     => 'h4',
			'labels'      => array(),
		)
	);
	$a = smtui_filter_args( 'repeater_row', $a );

	$labels = wp_parse_args(
		is_array( $a['labels'] ) ? $a['labels'] : array(),
		array(
			'untitled'  => __( 'Uten tittel', 'sammenligningstabell' ),
			'move_up'   => __( 'Flytt opp', 'sammenligningstabell' ),
			'move_down' => __( 'Flytt ned', 'sammenligningstabell' ),
			'remove'    => __( 'Slett rad', 'sammenligningstabell' ),
		)
	);

	$heading = smtui_enum( $a['heading'], array( 'h3', 'h4', 'h5' ), 'h4' );
	$base    = $a['template'] ? 'smtui-rep-row-__INDEX__' : smtui_uid( 'rep-row' );
	$trigger = $base . '-trigger';
	$panel   = $base . '-panel';
	$open    = (bool) $a['open'];
	$title   = (string) $a['title'];

	$html  = '<div class="smtui-accordion__item smtui-repeater-row" data-field-row="">';
	$html .= '<div class="smtui-repeater-row__head">';
	$html .= '<' . $heading . ' class="smtui-accordion__heading smtui-repeater-row__heading">';
	$html .= '<button' . smtui_attrs(
		array(
			'type'          => 'button',
			'class'         => 'smtui-accordion__trigger smtui-repeater-row__trigger',
			'id'            => $trigger,
			'aria-expanded' => $open ? 'true' : 'false',
			'aria-controls' => $panel,
		)
	) . '>';
	$html .= '<span class="smtui-accordion__chevron" aria-hidden="true">' . smtui_icon( 'chevron-right', array( 'size' => 16 ) ) . '</span>';
	$html .= '<span class="smtui-repeater-row__num"></span>';
	$html .= '<span class="smtui-repeater-row__titles">';
	$html .= '<span class="smtui-repeater-row__title" data-untitled="' . esc_attr( (string) $labels['untitled'] ) . '">' . esc_html( '' !== $title ? $title : (string) $labels['untitled'] ) . '</span>';
	if ( '' !== (string) $a['description'] ) {
		$html .= '<span class="smtui-repeater-row__description">' . esc_html( (string) $a['description'] ) . '</span>';
	}
	$html .= '</span>';
	$html .= '</button>';
	$html .= '</' . $heading . '>';

	$html .= '<div class="smtui-repeater-row__actions">';
	$html .= smtui_button(
		array(
			'icon'       => 'arrow-up',
			'variant'    => 'ghost',
			'size'       => 'icon',
			'class'      => 'smtui-repeater-row__up',
			'aria_label' => (string) $labels['move_up'],
		)
	);
	$html .= smtui_button(
		array(
			'icon'       => 'arrow-down',
			'variant'    => 'ghost',
			'size'       => 'icon',
			'class'      => 'smtui-repeater-row__down',
			'aria_label' => (string) $labels['move_down'],
		)
	);
	$html .= smtui_button(
		array(
			'icon'       => 'trash-2',
			'variant'    => 'ghost',
			'size'       => 'icon',
			'class'      => 'smtui-repeater-row__remove',
			'aria_label' => (string) $labels['remove'],
		)
	);
	$html .= '</div>';
	$html .= '</div>';

	$panel_attrs = array(
		'class'           => 'smtui-accordion__panel smtui-repeater-row__panel',
		'id'              => $panel,
		'role'            => 'region',
		'aria-labelledby' => $trigger,
	);
	if ( ! $open ) {
		$panel_attrs['hidden'] = 'hidden';
	}
	$html .= '<div' . smtui_attrs( $panel_attrs ) . '>' . smtui_render_children( $children ) . '</div>';
	$html .= '</div>';

	return $html;
}

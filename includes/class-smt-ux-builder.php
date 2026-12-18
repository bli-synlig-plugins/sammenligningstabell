<?php
/**
 * Flatsome UX Builder element.
 *
 * @package Sammenligningstabell
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMT_Ux_Builder {

	public static function init(): void {
		add_action( 'ux_builder_setup', array( __CLASS__, 'register' ) );
	}

	public static function register(): void {
		if ( ! function_exists( 'add_ux_builder_shortcode' ) ) {
			return;
		}

		add_ux_builder_shortcode(
			'sammenligningstabell',
			array(
				'name'     => __( 'Comparison table', 'sammenligningstabell' ),
				'category' => __( 'Content', 'sammenligningstabell' ),
				'icon'     => 'dashicons-editor-table',
				'info'     => __( 'Compare levels in a table with expandable rows.', 'sammenligningstabell' ),
				'wrap'     => false,
				'options'  => array(
					'innhold_options'  => array(
						'type'    => 'group',
						'heading' => __( 'Content', 'sammenligningstabell' ),
						'options' => array(
							'id' => array(
								'type'        => 'select',
								'heading'     => __( 'Table', 'sammenligningstabell' ),
								'description' => __( 'Tables are made under Comparison tables in the admin menu.', 'sammenligningstabell' ),
								'default'     => '',
								'options'     => SMT_Repository::select_options(),
							),
							'layout' => array(
								'type'        => 'select',
								'heading'     => __( 'Layout', 'sammenligningstabell' ),
								'description' => __( 'Overrides the default layout from Settings.', 'sammenligningstabell' ),
								'default'     => '',
								'options'     => array(
									''       => __( 'Default (from Settings)', 'sammenligningstabell' ),
									'scroll' => __( 'Scroll table', 'sammenligningstabell' ),
									'tabs'   => __( 'Tabs', 'sammenligningstabell' ),
									'responsive' => __( 'Tabs on small screens, scroll table on large', 'sammenligningstabell' ),
								),
							),
							'breakpoint' => array(
								'type'        => 'textfield',
								'heading'     => __( 'Switch at screen width (px)', 'sammenligningstabell' ),
								'description' => __( 'Responsive layout only. Empty uses the value from Settings.', 'sammenligningstabell' ),
								'default'     => '',
							),
							'tabbar' => array(
								'type'        => 'select',
								'heading'     => __( 'Tab bar (tabs)', 'sammenligningstabell' ),
								'description' => __( 'What the tab bar does when the tabs do not fit.', 'sammenligningstabell' ),
								'default'     => '',
								'options'     => array(
									''       => __( 'Default (from Settings)', 'sammenligningstabell' ),
									'scroll' => __( 'Scroll sideways', 'sammenligningstabell' ),
									'wrap'   => __( 'Wrap onto several lines', 'sammenligningstabell' ),
								),
							),
							'title'  => array(
								'type'        => 'select',
								'heading'     => __( 'Title (tabs)', 'sammenligningstabell' ),
								'default'     => '',
								'options'     => array(
									''     => __( 'Default (from Settings)', 'sammenligningstabell' ),
									'show' => __( 'Show', 'sammenligningstabell' ),
									'hide' => __( 'Hide', 'sammenligningstabell' ),
								),
							),
						),
					),
					'advanced_options' => array(
						'type'    => 'group',
						'heading' => __( 'Advanced', 'sammenligningstabell' ),
						'options' => array(
							'class' => array(
								'type'       => 'textfield',
								'heading'    => __( 'Class', 'sammenligningstabell' ),
								'default'    => '',
								'full_width' => true,
							),
						),
					),
				),
			)
		);
	}
}

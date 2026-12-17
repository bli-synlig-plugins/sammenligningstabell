<?php
/**
 * Bootstrap and post type.
 *
 * @package Sammenligningstabell
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMT_Plugin {

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		SMT_Admin::init();
		SMT_Frontend::init();
		SMT_Ux_Builder::init();
	}

	/**
	 * One post per table. Edited on the plugin's own screen, never in post.php.
	 */
	public static function register_post_type(): void {
		register_post_type(
			SMT_POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Comparison tables', 'sammenligningstabell' ),
					'singular_name' => __( 'Comparison table', 'sammenligningstabell' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
			)
		);
	}
}

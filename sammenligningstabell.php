<?php
/**
 * Plugin Name: Sammenligningstabell
 * Plugin URI: https://www.kodekassa.no/plugins/sammenligningstabell
 * Description: Comparison tables for insurance levels, with expandable rows, horizontal scroll on narrow screens, a shortcode and a Flatsome UX Builder element.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: Benjamin Pedersen
 * Text Domain: sammenligningstabell
 *
 * @package Sammenligningstabell
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SMT_VERSION', '1.0.0' );
define( 'SMT_PLUGIN_FILE', __FILE__ );
define( 'SMT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SMT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SMT_POST_TYPE', 'smt_table' );
define( 'SMT_META', '_smt_table' );
define( 'SMT_OPTION', 'smt_settings' );

require_once SMT_PLUGIN_DIR . 'ui/ui.php';
require_once SMT_PLUGIN_DIR . 'includes/class-smt-icons.php';
require_once SMT_PLUGIN_DIR . 'includes/class-smt-settings.php';
require_once SMT_PLUGIN_DIR . 'includes/class-smt-repository.php';
require_once SMT_PLUGIN_DIR . 'includes/class-smt-plugin.php';
require_once SMT_PLUGIN_DIR . 'includes/class-smt-admin.php';
require_once SMT_PLUGIN_DIR . 'includes/class-smt-frontend.php';
require_once SMT_PLUGIN_DIR . 'includes/class-smt-ux-builder.php';

add_action( 'plugins_loaded', array( 'SMT_Plugin', 'init' ) );

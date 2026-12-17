<?php
/* wpui core@1.7.0 */
/**
 * Core helpers for kodekassa-ui.
 *
 * @package kodekassa-ui
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SMTUI_UI_VERSION' ) ) {
	define( 'SMTUI_UI_VERSION', '1.7.0' );
}

/**
 * Stable unique id for the current request.
 *
 * @param string $prefix Short name, for example "field".
 * @return string
 */
function smtui_uid( $prefix = 'field' ) {
	static $counts = array();
	$prefix = preg_replace( '/[^a-z0-9_-]/', '', (string) $prefix );
	if ( '' === $prefix ) {
		$prefix = 'field';
	}
	if ( ! isset( $counts[ $prefix ] ) ) {
		$counts[ $prefix ] = 0;
	}
	$counts[ $prefix ]++;
	return 'smtui-' . $prefix . '-' . $counts[ $prefix ];
}

/**
 * Whitelist an enum value.
 *
 * @param mixed  $value    Incoming value.
 * @param array  $allowed  Allowed strings.
 * @param string $fallback Fallback when the value is not allowed.
 * @return string
 */
function smtui_enum( $value, array $allowed, $fallback ) {
	$value = is_string( $value ) ? $value : '';
	return in_array( $value, $allowed, true ) ? $value : $fallback;
}

/**
 * Let the plugin adjust the arguments of a component before they are used.
 *
 * Every component function runs its arguments through the filter `smtui_<name>_args`, after the
 * defaults are filled in and before values are validated. Use it for plugin-wide defaults, an extra
 * class or attributes, without copying the component file. Return the array. Anything else is ignored.
 *
 * @param string $name Component function name without the prefix, for example "button".
 * @param array  $args Arguments with defaults filled in.
 * @return array
 */
function smtui_filter_args( $name, array $args ) {
	$filtered = apply_filters( 'smtui_' . $name . '_args', $args );
	return is_array( $filtered ) ? $filtered : $args;
}

/**
 * Build an HTML attribute string. Values are escaped. Event handlers are dropped.
 *
 * @param array $attrs Attribute map. True emits a boolean attribute. Null and false are skipped.
 * @return string Leading space plus attributes, or an empty string.
 */
function smtui_attrs( array $attrs ) {
	$html = '';
	foreach ( $attrs as $key => $value ) {
		if ( null === $value || false === $value ) {
			continue;
		}
		$key = strtolower( (string) $key );
		if ( ! preg_match( '/^[a-z][a-z0-9_:-]*$/', $key ) ) {
			continue;
		}
		if ( 0 === strpos( $key, 'on' ) ) {
			continue;
		}
		if ( true === $value ) {
			$html .= ' ' . $key;
			continue;
		}
		if ( 'href' === $key || 'src' === $key ) {
			$html .= ' ' . $key . '="' . esc_url( (string) $value ) . '"';
			continue;
		}
		$html .= ' ' . $key . '="' . esc_attr( (string) $value ) . '"';
	}
	return $html;
}

/**
 * Join a base class with an extra class string. Extra tokens must be safe identifiers.
 *
 * @param string $base  Base class.
 * @param string $extra Space-separated extra classes.
 * @return string
 */
function smtui_classes( $base, $extra = '' ) {
	$classes = array( $base );
	if ( is_string( $extra ) && '' !== $extra ) {
		foreach ( preg_split( '/\s+/', trim( $extra ) ) as $token ) {
			if ( '' !== $token && preg_match( '/^[A-Za-z0-9_-]+$/', $token ) ) {
				$classes[] = $token;
			}
		}
	}
	return implode( ' ', $classes );
}

/**
 * Render a children slot.
 *
 * Accepts a string, a list of strings, or a Closure. Only Closure instances run.
 * Strings are never treated as callables (a string such as "system" must not execute).
 *
 * @param mixed $children Children slot.
 * @return string
 */
function smtui_render_children( $children ) {
	if ( $children instanceof Closure ) {
		ob_start();
		$result = $children();
		$buffered = ob_get_clean();
		$buffered = is_string( $buffered ) ? $buffered : '';
		if ( is_string( $result ) ) {
			return $buffered . $result;
		}
		return $buffered;
	}
	if ( is_array( $children ) ) {
		$out = '';
		foreach ( $children as $child ) {
			if ( is_string( $child ) || $child instanceof Closure ) {
				$out .= smtui_render_children( $child );
			}
		}
		return $out;
	}
	if ( is_string( $children ) ) {
		return $children;
	}
	return '';
}

/**
 * HTML elements and attributes our components may emit.
 *
 * `data-*` is explicit because WordPress has allowed that wildcard since 5.0.
 * SVG attributes are lowercase so the WordPress 7.2 kses attribute normaliser
 * does not change the markup on the way out.
 *
 * @return array
 */
function smtui_allowed_html() {
	$common = array(
		'class'            => true,
		'id'               => true,
		'role'             => true,
		'hidden'           => true,
		'tabindex'         => true,
		'title'            => true,
		'aria-label'       => true,
		'aria-labelledby'  => true,
		'aria-describedby' => true,
		'aria-hidden'      => true,
		'aria-busy'        => true,
		'aria-disabled'    => true,
		'aria-invalid'     => true,
		'aria-expanded'    => true,
		'aria-selected'    => true,
		'aria-controls'    => true,
		'aria-live'        => true,
		'aria-atomic'      => true,
		'aria-orientation' => true,
		'aria-current'     => true,
		'aria-modal'       => true,
		'aria-autocomplete'=> true,
		'aria-activedescendant' => true,
		'aria-haspopup'    => true,
		'aria-checked'     => true,
		'aria-sort'        => true,
		'aria-pressed'     => true,
		'aria-valuemin'  => true,
		'aria-valuemax'  => true,
		'aria-valuenow'  => true,
		'aria-valuetext' => true,
		'data-*'           => true,
	);

	$allowed = array();
	foreach ( array( 'div', 'span', 'p', 'header', 'footer', 'main', 'nav', 'section', 'h1', 'h2', 'h3', 'h4', 'h5', 'hr', 'aside', 'ul', 'ol', 'li', 'strong', 'em', 'code', 'br', 'fieldset', 'legend', 'dialog' ) as $tag ) {
		$allowed[ $tag ] = $common;
	}

	foreach ( array( 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr' ) as $tag ) {
		$allowed[ $tag ] = $common;
	}
	foreach ( array( 'th', 'td' ) as $tag ) {
		$allowed[ $tag ] = array_merge(
			$common,
			array(
				'scope'   => true,
				'colspan' => true,
				'rowspan' => true,
			)
		);
	}

	$allowed['button'] = array_merge(
		$common,
		array(
			'type'     => true,
			'name'     => true,
			'value'    => true,
			'disabled' => true,
			'form'     => true,
		)
	);
	$allowed['a'] = array_merge(
		$common,
		array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		)
	);
	$allowed['label'] = array_merge(
		$common,
		array(
			'for' => true,
		)
	);
	$allowed['input'] = array_merge(
		$common,
		array(
			'type'         => true,
			'name'         => true,
			'value'        => true,
			'placeholder'  => true,
			'disabled'     => true,
			'required'     => true,
			'checked'      => true,
			'readonly'     => true,
			'maxlength'    => true,
			'minlength'    => true,
			'min'          => true,
			'max'          => true,
			'step'         => true,
			'autocomplete' => true,
			'inputmode'    => true,
			'pattern'      => true,
			'size'         => true,
		)
	);
	$allowed['textarea'] = array_merge(
		$common,
		array(
			'name'        => true,
			'placeholder' => true,
			'disabled'    => true,
			'required'    => true,
			'readonly'    => true,
			'rows'        => true,
			'cols'        => true,
			'maxlength'   => true,
		)
	);
	$allowed['select'] = array_merge(
		$common,
		array(
			'name'     => true,
			'disabled' => true,
			'required' => true,
			'multiple' => true,
		)
	);
	$allowed['option'] = array(
		'value'    => true,
		'selected' => true,
		'disabled' => true,
	);
	$allowed['svg'] = array(
		'class'           => true,
		'xmlns'           => true,
		'width'           => true,
		'height'          => true,
		'viewbox'         => true,
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'aria-hidden'     => true,
		'aria-label'      => true,
		'role'            => true,
		'focusable'       => true,
		'data-*'          => true,
	);
	$allowed['path']   = array(
		'd'      => true,
		'fill'   => true,
		'stroke' => true,
	);
	$allowed['circle'] = array(
		'cx'     => true,
		'cy'     => true,
		'r'      => true,
		'fill'   => true,
		'stroke' => true,
	);
	$allowed['line']   = array(
		'x1'     => true,
		'x2'     => true,
		'y1'     => true,
		'y2'     => true,
		'stroke' => true,
	);
	$allowed['img'] = array_merge(
		$common,
		array(
			'src'      => true,
			'alt'      => true,
			'width'    => true,
			'height'   => true,
			'loading'  => true,
			'decoding' => true,
		)
	);
	$allowed['form'] = array_merge(
		$common,
		array(
			'method' => true,
			'action' => true,
		)
	);
	$allowed['template'] = array(
		'id'    => true,
		'class' => true,
	);

	return $allowed;
}

/**
 * Inline markup allowed in short help texts (card descriptions): code, strong, em, br, a.
 *
 * @return array
 */
function smtui_inline_html() {
	return array(
		'code'   => array(),
		'strong' => array(),
		'em'     => array(),
		'br'     => array(),
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
	);
}

/**
 * Echo component HTML through the allow-list.
 *
 * M0 checked this against real wp_kses in WordPress 6.0 and 7.2. Components
 * emit lowercase SVG attributes and paired tags so the round trip stays stable.
 *
 * @param string $html Trusted markup from smtui_* functions, or already escaped HTML.
 * @return void
 */
function smtui_e( $html ) {
	$html = (string) $html;
	if ( false !== strpos( $html, 'data-smtui-unlabelled="true"' ) ) {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'En bryter eller avkrysning har ingen label. Gi den label eller aria_label, eller legg den i smtui_field() med label.', 'sammenligningstabell' ), '1.2.1' );
	}
	echo wp_kses( $html, smtui_allowed_html() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Locate the plugin root by walking up to wpui.json.
 *
 * @return string|null
 */
function smtui_plugin_root() {
	$dir = __DIR__;
	for ( $i = 0; $i < 8; $i++ ) {
		if ( file_exists( $dir . '/wpui.json' ) ) {
			return $dir;
		}
		$parent = dirname( $dir );
		if ( $parent === $dir ) {
			break;
		}
		$dir = $parent;
	}
	return null;
}

/**
 * Invoke a screen check without treating strings as callables.
 *
 * @param mixed $callback Closure, invokable, array callable, or bool.
 * @return bool
 */
function smtui_is_own_screen( $callback ) {
	if ( $callback instanceof Closure ) {
		return (bool) $callback();
	}
	if ( is_bool( $callback ) ) {
		return $callback;
	}
	if ( is_array( $callback ) && is_callable( $callback ) ) {
		return (bool) call_user_func( $callback );
	}
	if ( is_object( $callback ) && method_exists( $callback, '__invoke' ) ) {
		return (bool) $callback();
	}
	return false;
}

/**
 * Enqueue tokens, base, installed component CSS, and JS on the plugin's own screens.
 *
 * The file list comes from ui.manifest.json written by the CLI. Assets are not globbed.
 * Every component file gets the handle smtui-<file>. The handle smtui-ui (style and script)
 * depends on all of them, so plugin CSS and JS can depend on 'smtui-ui' and load last.
 *
 * @param mixed $is_own_screen Closure, array callable, or bool. Strings are ignored.
 * @return void
 */
function smtui_enqueue_assets( $is_own_screen ) {
	if ( ! smtui_is_own_screen( $is_own_screen ) ) {
		return;
	}

	$root = smtui_plugin_root();
	$manifest_file = __DIR__ . '/ui.manifest.json';
	if ( null === $root || ! is_readable( $manifest_file ) ) {
		return;
	}

	$config = json_decode( (string) file_get_contents( $root . '/wpui.json' ), true );
	$manifest = json_decode( (string) file_get_contents( $manifest_file ), true );
	if ( ! is_array( $config ) || ! is_array( $manifest ) ) {
		return;
	}

	// wpui 1.3+ writes the asset folder into the manifest (needed for the single ui/ folder).
	// Older manifests do not have it, so fall back to wpui.json and then the old default.
	if ( isset( $manifest['assets'] ) && is_string( $manifest['assets'] ) && '' !== $manifest['assets'] ) {
		$assets = $manifest['assets'];
	} elseif ( isset( $config['assets'] ) ) {
		$assets = (string) $config['assets'];
	} elseif ( isset( $config['ui'] ) ) {
		$assets = (string) $config['ui'];
	} else {
		$assets = 'assets/ui';
	}
	$assets = trim( str_replace( '\\', '/', $assets ), '/' );
	if ( '' === $assets || false !== strpos( $assets, '..' ) ) {
		return;
	}
	$anchor = $root . '/wpui.json';

	$css_files = isset( $manifest['css'] ) && is_array( $manifest['css'] ) ? $manifest['css'] : array();
	$prev        = array();
	$css_handles = array();
	$js_handles  = array();
	foreach ( $css_files as $file ) {
		$file = basename( (string) $file );
		if ( '' === $file ) {
			continue;
		}
		$handle = 'smtui-' . preg_replace( '/\.css$/', '', $file );
		$path = $root . '/' . $assets . '/css/' . $file;
		$ver = file_exists( $path ) ? (string) filemtime( $path ) : SMTUI_UI_VERSION;
		wp_enqueue_style( $handle, plugins_url( $assets . '/css/' . $file, $anchor ), $prev, $ver );
		$prev          = array( $handle );
		$css_handles[] = $handle;
	}

	$js_files = isset( $manifest['js'] ) && is_array( $manifest['js'] ) ? $manifest['js'] : array();
	foreach ( $js_files as $file ) {
		$file = basename( (string) $file );
		if ( '' === $file ) {
			continue;
		}
		$handle = 'smtui-' . preg_replace( '/\.js$/', '', $file );
		$path = $root . '/' . $assets . '/js/' . $file;
		$ver = file_exists( $path ) ? (string) filemtime( $path ) : SMTUI_UI_VERSION;
		$deps = ( 'smtui-core' === $handle ) ? array() : array( 'smtui-core' );
		wp_enqueue_script( $handle, plugins_url( $assets . '/js/' . $file, $anchor ), $deps, $ver, true );
		$js_handles[] = $handle;
	}

	// Stable handles for the plugin's own assets: depend on 'smtui-ui' and they load after
	// every installed component, whichever components the manifest lists.
	wp_register_style( 'smtui-ui', false, $css_handles, SMTUI_UI_VERSION );
	wp_enqueue_style( 'smtui-ui' );
	wp_register_script( 'smtui-ui', false, $js_handles, SMTUI_UI_VERSION, true );
	wp_enqueue_script( 'smtui-ui' );
}

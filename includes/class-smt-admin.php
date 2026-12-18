<?php
/**
 * Admin screens: table list, table editor and settings. Built with kodekassa-ui.
 *
 * @package Sammenligningstabell
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMT_Admin {

	private const SLUG       = 'sammenligningstabell';
	private const CAPABILITY = 'manage_options';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_smt_create', array( __CLASS__, 'handle_create' ) );
		add_action( 'admin_post_smt_duplicate', array( __CLASS__, 'handle_duplicate' ) );
		add_action( 'admin_post_smt_delete', array( __CLASS__, 'handle_delete' ) );

		smtui_ajax_register(
			array(
				'action'     => 'smt_save_table',
				'capability' => self::CAPABILITY,
				'sanitize'   => array(
					'title'  => 'text',
					'levels' => array(
						'type'   => 'list',
						'fields' => array(
							'id'    => 'text',
							'label' => 'text',
							'image' => 'int',
						),
					),
					'rows'   => array(
						'type'   => 'list',
						'fields' => array(
							'id'          => 'text',
							'label'       => 'text',
							'description' => 'html',
							'cells'       => array(
								'type'     => 'callback',
								'callback' => static function ( $value ) {
									$decoded = is_string( $value ) ? json_decode( $value, true ) : null;
									return is_array( $decoded ) ? wp_json_encode( $decoded ) : '{}';
								},
							),
						),
					),
				),
				'callback'   => static function ( array $data, $post_id ) {
					$post_id = (int) $post_id;
					if ( ! SMT_Repository::exists( $post_id ) ) {
						return new WP_Error( 'smt_missing', __( 'This table no longer exists.', 'sammenligningstabell' ) );
					}
					SMT_Repository::save( $post_id, $data );
					return array( 'message' => __( 'Table saved', 'sammenligningstabell' ) );
				},
				'messages'   => self::messages(),
			)
		);

		$settings_schema = array(
			'radius'          => 'int',
			'addon_label'     => 'text',
			'empty_label'     => 'text',
			'icon_white'      => 'bool',
			'layout'              => 'text',
			'layout_breakpoint'   => 'int',
			'tabs_overflow'       => 'text',
			'tabs_card'           => 'bool',
			'tabs_title'          => 'bool',
			'sticky_header'       => 'bool',
			'sticky_selector'     => 'text',
			'header_border'       => 'bool',
			'header_border_width' => 'int',
			'sr_check'        => 'text',
			'sr_cross'        => 'text',
			'visible_mobile'  => 'int',
			'visible_desktop' => 'int',
		);
		foreach ( array_keys( SMT_Settings::color_fields() ) as $key ) {
			$settings_schema[ $key ] = 'text';
		}
		smtui_ajax_register(
			array(
				'action'     => 'smt_save_settings',
				'capability' => self::CAPABILITY,
				'sanitize'   => $settings_schema,
				'callback'   => static function ( array $data ) {
					update_option( SMT_OPTION, SMT_Settings::sanitize( $data ) );
					return array( 'message' => __( 'Settings saved', 'sammenligningstabell' ) );
				},
				'messages'   => self::messages(),
			)
		);
	}

	private static function messages(): array {
		return array(
			'forbidden' => __( 'You are not allowed to save this.', 'sammenligningstabell' ),
			'invalid'   => __( 'Invalid data. Reload the page and try again.', 'sammenligningstabell' ),
			'failed'    => __( 'The changes were not saved.', 'sammenligningstabell' ),
		);
	}

	public static function menu(): void {
		add_menu_page(
			__( 'Comparison tables', 'sammenligningstabell' ),
			__( 'Comparison tables', 'sammenligningstabell' ),
			self::CAPABILITY,
			self::SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-editor-table',
			58
		);
	}

	private static function is_screen( string $hook ): bool {
		return 'toplevel_page_' . self::SLUG === $hook;
	}

	public static function assets( string $hook ): void {
		smtui_enqueue_assets(
			static function () use ( $hook ) {
				return self::is_screen( $hook );
			}
		);
		if ( ! self::is_screen( $hook ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'smt-admin', SMT_PLUGIN_URL . 'assets/admin.css', array( 'smtui-ui' ), SMT_VERSION );
		wp_enqueue_script( 'smt-admin', SMT_PLUGIN_URL . 'assets/admin.js', array( 'smtui-ui' ), SMT_VERSION, true );
		wp_localize_script(
			'smt-admin',
			'SMT_ADMIN',
			array(
				'types'  => self::type_labels(),
				'strings' => array(
					'cells'       => __( 'Cell values', 'sammenligningstabell' ),
					'value'       => __( 'Text', 'sammenligningstabell' ),
					'valueHint'   => __( 'e.g. 250 000 kr', 'sammenligningstabell' ),
					'addonHint'   => __( 'Optional, replaces the add-on label', 'sammenligningstabell' ),
					'bold'        => __( 'Bold', 'sammenligningstabell' ),
					'italic'      => __( 'Italic', 'sammenligningstabell' ),
					'link'        => __( 'Link', 'sammenligningstabell' ),
					'list'        => __( 'Bulleted list', 'sammenligningstabell' ),
					'linkPrompt'  => __( 'Link URL', 'sammenligningstabell' ),
					'copied'      => __( 'Shortcode copied', 'sammenligningstabell' ),
					'noLevels'    => __( 'Add a level first to fill in cells.', 'sammenligningstabell' ),
					'newLevel'    => __( 'New level', 'sammenligningstabell' ),
				),
			)
		);
	}

	public static function type_labels(): array {
		return array(
			'check' => __( 'Included (check)', 'sammenligningstabell' ),
			'cross' => __( 'Not included (cross)', 'sammenligningstabell' ),
			'addon' => __( 'Add-on', 'sammenligningstabell' ),
			'text'  => __( 'Text / price', 'sammenligningstabell' ),
			'empty' => __( 'Empty', 'sammenligningstabell' ),
		);
	}

	private static function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	private static function action_url( string $action, int $id = 0 ): string {
		$args = array( 'action' => $action );
		if ( $id ) {
			$args['table'] = $id;
		}
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), $action . $id );
	}

	/* ---------- admin-post handlers ---------- */

	private static function guard( string $action, int $id = 0 ): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sammenligningstabell' ), 403 );
		}
		check_admin_referer( $action . $id );
	}

	public static function handle_create(): void {
		self::guard( 'smt_create' );
		$id = SMT_Repository::create( __( 'New table', 'sammenligningstabell' ) );
		wp_safe_redirect( $id ? self::url( array( 'table' => $id ) ) : self::url() );
		exit;
	}

	public static function handle_duplicate(): void {
		$id = isset( $_GET['table'] ) ? absint( $_GET['table'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in guard().
		self::guard( 'smt_duplicate', $id );
		$new = SMT_Repository::duplicate( $id );
		wp_safe_redirect( $new ? self::url( array( 'table' => $new ) ) : self::url() );
		exit;
	}

	public static function handle_delete(): void {
		$id = isset( $_GET['table'] ) ? absint( $_GET['table'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in guard().
		self::guard( 'smt_delete', $id );
		SMT_Repository::delete( $id );
		wp_safe_redirect( self::url() );
		exit;
	}

	/* ---------- rendering ---------- */

	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$view    = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['table'] ) ? absint( $_GET['table'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tables  = SMT_Repository::all();

		if ( 'settings' !== $view && ( ! $current || ! SMT_Repository::exists( $current ) ) && $tables ) {
			$current = $tables[0]['id'];
		}

		$items = array();
		foreach ( $tables as $t ) {
			$items[] = array(
				'id'          => 'table-' . $t['id'],
				'label'       => $t['title'],
				'href'        => self::url( array( 'table' => $t['id'] ) ),
				'badge'       => (string) $t['rows'],
				'badge_label' => __( 'rows', 'sammenligningstabell' ),
			);
		}
		$nav = smtui_nav_menu(
			array(
				'label'   => __( 'Comparison tables', 'sammenligningstabell' ),
				'layout'  => 'sidebar',
				'current' => 'settings' === $view ? 'settings' : 'table-' . $current,
				'collapse' => false,
				'groups'  => array(
					array(
						'id'    => 'tables',
						'label' => __( 'Tables', 'sammenligningstabell' ),
						'items' => $items,
					),
					array(
						'id'    => 'other',
						'label' => __( 'Plugin', 'sammenligningstabell' ),
						'items' => array(
							array(
								'id'    => 'settings',
								'label' => __( 'Settings', 'sammenligningstabell' ),
								'href'  => self::url( array( 'view' => 'settings' ) ),
								'icon'  => 'settings',
							),
						),
					),
				),
			)
		);
		$new = smtui_button(
			array(
				'label'   => __( 'New table', 'sammenligningstabell' ),
				'icon'    => 'plus',
				'variant' => 'primary',
				'href'    => self::action_url( 'smt_create' ),
				'class'   => 'smt-new-table',
			)
		);

		$start = smtui_admin_start(
			array(
				'title'       => __( 'Comparison tables', 'sammenligningstabell' ),
				'description' => __( 'Build tables that compare insurance levels, and place them with a shortcode or the Flatsome UX Builder.', 'sammenligningstabell' ),
				'version'     => SMT_VERSION,
				'nav'         => $nav,
			)
		);
		// The page header opens the main column; put the button above it.
		$start = str_replace( '<main class="smtui-main">', '<main class="smtui-main"><div class="smt-main-actions">' . $new . '</div>', $start );
		smtui_e( $start );

		if ( 'settings' === $view ) {
			smtui_e( self::settings_screen() );
			smtui_e( self::end( 'smt_save_settings', 0 ) );
			return;
		}
		if ( ! $current ) {
			smtui_e(
				smtui_empty(
					array(
						'icon'        => 'columns-3',
						'title'       => __( 'No tables yet', 'sammenligningstabell' ),
						'description' => __( 'Create your first comparison table to get started.', 'sammenligningstabell' ),
					),
					$new
				)
			);
			smtui_e( self::end( '', 0 ) );
			return;
		}
		smtui_e( self::table_screen( $current ) );
		smtui_e( self::end( 'smt_save_table', $current ) );
	}

	private static function end( string $action, int $post_id ): string {
		return smtui_admin_end(
			array(
				'action'  => $action,
				'post_id' => $post_id,
				'labels'  => array(
					'message' => __( 'You have unsaved changes', 'sammenligningstabell' ),
					'reset'   => __( 'Reset', 'sammenligningstabell' ),
					'save'    => __( 'Save changes', 'sammenligningstabell' ),
					'saving'  => __( 'Saving', 'sammenligningstabell' ),
					'saved'   => __( 'Changes saved', 'sammenligningstabell' ),
					'error'   => __( 'The changes were not saved', 'sammenligningstabell' ),
					'network' => __( 'Could not reach the server. Check your connection.', 'sammenligningstabell' ),
					'retry'   => __( 'Try again', 'sammenligningstabell' ),
					'close'   => __( 'Close', 'sammenligningstabell' ),
				),
			)
		);
	}

	private static function level_row( array $level, int $index, bool $template = false ): string {
		return smtui_repeater_row(
			array(
				'title'    => $level['label'],
				'template' => $template,
				'labels'   => self::row_labels( __( 'Untitled level', 'sammenligningstabell' ) ),
			),
			'<input type="hidden" name="levels[' . $index . '][id]" value="' . esc_attr( $level['id'] ) . '" data-field="id" />'
			. smtui_field(
				array( 'label' => __( 'Level name', 'sammenligningstabell' ) ),
				smtui_input(
					array(
						'name'       => 'levels[' . $index . '][label]',
						'value'      => $level['label'],
						'data_field' => 'label',
						'attrs'      => array( 'data-row-title' => 'true' ),
					)
				)
			)
			. smtui_field(
				array(
					'label'       => __( 'Image', 'sammenligningstabell' ),
					'description' => __( 'Shown above the name in the column header. Optional. Pick from the media library, for example an SVG or PNG icon.', 'sammenligningstabell' ),
				),
				smtui_media_field(
					array(
						'name'       => 'levels[' . $index . '][image]',
						'value'      => $level['image'] ? (string) $level['image'] : '',
						'data_field' => 'image',
						'labels'     => array(
							'select'       => __( 'Choose image', 'sammenligningstabell' ),
							'hint'         => __( 'From the media library', 'sammenligningstabell' ),
							'replace'      => __( 'Replace', 'sammenligningstabell' ),
							'remove'       => __( 'Remove', 'sammenligningstabell' ),
							'frame_title'  => __( 'Choose image', 'sammenligningstabell' ),
							'frame_button' => __( 'Use this image', 'sammenligningstabell' ),
						),
					)
				)
			)
		);
	}

	private static function row_labels( string $untitled ): array {
		return array(
			'untitled'  => $untitled,
			'move_up'   => __( 'Move up', 'sammenligningstabell' ),
			'move_down' => __( 'Move down', 'sammenligningstabell' ),
			'remove'    => __( 'Delete', 'sammenligningstabell' ),
		);
	}

	private static function repeater_labels( string $what ): array {
		return array(
			/* translators: %s: "level" or "row" */
			'confirm_title'       => sprintf( __( 'Delete this %s?', 'sammenligningstabell' ), $what ),
			'confirm_description' => __( 'It is removed from the list now. The change is not saved until you press Save.', 'sammenligningstabell' ),
			'confirm_label'       => __( 'Delete', 'sammenligningstabell' ),
			'cancel_label'        => __( 'Cancel', 'sammenligningstabell' ),
			'added'               => __( 'Added.', 'sammenligningstabell' ),
			'removed'             => __( 'Deleted.', 'sammenligningstabell' ),
			/* translators: 1: position, 2: total */
			'moved'               => __( 'Moved to position %1$s of %2$s.', 'sammenligningstabell' ),
		);
	}

	private static function data_row( array $row, int $index, bool $template = false ): string {
		$editor_id = $template ? 'smt-desc-__INDEX__' : smtui_uid( 'smt-desc' );
		return smtui_repeater_row(
			array(
				'title'    => $row['label'],
				'template' => $template,
				'labels'   => self::row_labels( __( 'Untitled row', 'sammenligningstabell' ) ),
			),
			'<input type="hidden" name="rows[' . $index . '][id]" value="' . esc_attr( $row['id'] ) . '" data-field="id" />'
			. smtui_field(
				array( 'label' => __( 'Row label', 'sammenligningstabell' ) ),
				smtui_input(
					array(
						'name'       => 'rows[' . $index . '][label]',
						'value'      => $row['label'],
						'data_field' => 'label',
						'attrs'      => array( 'data-row-title' => 'true' ),
					)
				)
			)
			. '<div class="smt-rich" data-smt="rich">'
			. '<span class="smt-rich__label" id="' . esc_attr( $editor_id ) . '-label">' . esc_html__( 'Explanation', 'sammenligningstabell' ) . '</span>'
			. '<p class="smt-rich__hint">' . esc_html__( 'Shown when the row is expanded. Write things like the excess (Självrisk) here.', 'sammenligningstabell' ) . '</p>'
			. '<div class="smt-rich__toolbar" role="toolbar" aria-label="' . esc_attr__( 'Formatting', 'sammenligningstabell' ) . '"></div>'
			. '<div class="smt-rich__area" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="' . esc_attr( $editor_id ) . '-label"></div>'
			. '<textarea hidden name="rows[' . $index . '][description]" data-field="description">' . esc_textarea( $row['description'] ) . '</textarea>'
			. '</div>'
			. '<div class="smt-cells" data-smt="cells">'
			. '<input type="hidden" name="rows[' . $index . '][cells]" data-field="cells" value="' . esc_attr( wp_json_encode( (object) $row['cells'] ) ) . '" />'
			. '</div>'
		);
	}

	private static function table_screen( int $id ): string {
		$data   = SMT_Repository::data( $id );
		$title  = SMT_Repository::title( $id );
		$modified = get_post_modified_time( 'U', true, $id );

		$level_rows = array();
		foreach ( $data['levels'] as $i => $level ) {
			$level_rows[] = self::level_row( $level, $i );
		}
		$data_rows = array();
		foreach ( $data['rows'] as $i => $row ) {
			$data_rows[] = self::data_row( $row, $i );
		}

		$blank_level = array( 'id' => '', 'label' => '', 'image' => 0 );
		$blank_row   = array( 'id' => '', 'label' => '', 'description' => '', 'cells' => array() );

		$main  = smtui_card(
			array(),
			smtui_card_content(
				array(),
				smtui_field(
					array(
						'label'       => __( 'Title', 'sammenligningstabell' ),
						'description' => __( 'Only shown in the admin.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'name'       => 'title',
							'value'      => $title,
							'data_field' => 'title',
						)
					)
				)
			)
		);
		$main .= smtui_card(
			array( 'attrs' => array( 'id' => 'smt-levels' ) ),
			smtui_card_header(
				array(
					'title'       => __( 'Levels', 'sammenligningstabell' ),
					'description' => __( 'The columns of the table. The order here is the order on the page.', 'sammenligningstabell' ),
				)
			) . smtui_card_content(
				array(),
				smtui_repeater(
					array(
						'name'      => 'levels',
						'add_label' => __( 'Add level', 'sammenligningstabell' ),
						'empty'     => __( 'No levels yet.', 'sammenligningstabell' ),
						'labels'    => self::repeater_labels( __( 'level', 'sammenligningstabell' ) ),
						'template'  => self::level_row( $blank_level, 0, true ),
					),
					$level_rows
				)
			)
		);
		$main .= smtui_card(
			array( 'attrs' => array( 'id' => 'smt-rows' ) ),
			smtui_card_header(
				array(
					'title'       => __( 'Rows', 'sammenligningstabell' ),
					'description' => __( 'Click a row to edit its explanation and what each level gets. The dots show the status per level and can be clicked to change it.', 'sammenligningstabell' ),
				)
			) . smtui_card_content(
				array(),
				smtui_repeater(
					array(
						'name'      => 'rows',
						'add_label' => __( 'Add row', 'sammenligningstabell' ),
						'empty'     => __( 'No rows yet.', 'sammenligningstabell' ),
						'labels'    => self::repeater_labels( __( 'row', 'sammenligningstabell' ) ),
						'template'  => self::data_row( $blank_row, 0, true ),
					),
					$data_rows
				)
			)
		);

		$shortcode = '[sammenligningstabell id="' . $id . '"]';
		$side      = smtui_card(
			array(),
			smtui_card_header( array( 'title' => __( 'Actions', 'sammenligningstabell' ) ) )
			. smtui_card_content(
				array(),
				'<p class="smt-muted">' . esc_html(
					sprintf(
						/* translators: %s: date and time */
						__( 'Last updated %s', 'sammenligningstabell' ),
						$modified ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $modified ) : '—'
					)
				) . '</p>'
				. '<div class="smt-side-actions">'
				. smtui_button(
					array(
						'label'   => __( 'Duplicate table', 'sammenligningstabell' ),
						'variant' => 'secondary',
						'icon'    => 'plus',
						'href'    => self::action_url( 'smt_duplicate', $id ),
					)
				)
				. smtui_button(
					array(
						'label'   => __( 'Delete table', 'sammenligningstabell' ),
						'variant' => 'link',
						'attrs'   => array( 'data-smtui-dialog-open' => 'smt-delete-dialog' ),
						'class'   => 'smt-delete',
					)
				)
				. '</div>'
			)
		);
		$side .= smtui_card(
			array(),
			smtui_card_header( array( 'title' => __( 'Shortcode', 'sammenligningstabell' ) ) )
			. smtui_card_content(
				array(),
				'<code class="smt-shortcode" id="smt-shortcode">' . esc_html( $shortcode ) . '</code>'
				. smtui_button(
					array(
						'label'   => __( 'Copy', 'sammenligningstabell' ),
						'variant' => 'secondary',
						'attrs'   => array(
							'data-smt-copy' => $shortcode,
						),
					)
				)
				. '<p class="smt-muted">' . esc_html__( 'Paste on any page. With Flatsome you can also use the Comparison table element in UX Builder.', 'sammenligningstabell' ) . '</p>'
			)
		);

		$dialog = smtui_dialog(
			array(
				'id'            => 'smt-delete-dialog',
				'title'         => __( 'Delete this table?', 'sammenligningstabell' ),
				'description'   => __( 'The table and all its rows are deleted for good. Pages that use its shortcode will show nothing.', 'sammenligningstabell' ),
				'trigger'       => false,
				'variant'       => 'destructive',
				'confirm_label' => __( 'Delete table', 'sammenligningstabell' ),
				'cancel_label'  => __( 'Cancel', 'sammenligningstabell' ),
				'close_label'   => __( 'Close', 'sammenligningstabell' ),
				'attrs'         => array( 'data-smt-delete-url' => self::action_url( 'smt_delete', $id ) ),
			)
		);

		return '<div class="smt-editor" data-smt="editor" data-table="' . esc_attr( (string) $id ) . '">'
			. '<div class="smt-editor__main">' . $main . '</div>'
			. '<aside class="smt-editor__side">' . $side . '</aside>'
			. '</div>' . $dialog;
	}

	private static function settings_screen(): string {
		$s     = SMT_Settings::get();
		$cards = '';

		$color_html = '';
		$tabs_html  = '';
		foreach ( SMT_Settings::color_fields() as $key => $meta ) {
			$field = smtui_field(
				array(
					'label'       => $meta[0],
					'description' => $meta[1],
				),
				smtui_color_input(
					array(
						'name'       => $key,
						'value'      => $s[ $key ],
						'data_field' => $key,
						'alpha'      => false,
						'swatches'   => array( '#009ab2', '#005663', '#e2830e', '#ed1b2e', '#ffffff', '#333333' ),
						'labels'     => array(
							'swatch' => __( 'Pick color', 'sammenligningstabell' ),
						),
						'placeholder' => __( 'Default', 'sammenligningstabell' ),
						'swatch_label' => __( 'Pick color', 'sammenligningstabell' ),
					)
				)
			);
			if ( 0 === strpos( $key, 'color_tabs_' ) ) {
				$tabs_html .= $field;
			} else {
				$color_html .= $field;
			}
		}
		$cards .= smtui_card(
			array(),
			smtui_card_header(
				array(
					'title'       => __( 'Colors', 'sammenligningstabell' ),
					'description' => __( 'Defaults match watercircles.se. Empty fields go back to the default.', 'sammenligningstabell' ),
				)
			) . smtui_card_content( array( 'class' => 'smt-settings-grid' ), $color_html )
		);
		$cards .= smtui_card(
			array(),
			smtui_card_header(
				array(
					'title'       => __( 'Tabs colors', 'sammenligningstabell' ),
					'description' => __( 'Colors for the tabs layout. Empty fields go back to the default.', 'sammenligningstabell' ),
				)
			) . smtui_card_content( array( 'class' => 'smt-settings-grid' ), $tabs_html )
		);

		$cards .= smtui_card(
			array(),
			smtui_card_header(
				array(
					'title'       => __( 'Text and layout', 'sammenligningstabell' ),
					'description' => __( 'Cell text for add-ons and empty cells, and how many columns are visible before the table scrolls.', 'sammenligningstabell' ),
				)
			) . smtui_card_content(
				array( 'class' => 'smt-settings-grid' ),
				smtui_field(
					array(
						'label'       => __( 'Add-on label', 'sammenligningstabell' ),
						'description' => __( 'Shown in cells set to Add-on, unless the cell has its own text.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'name'       => 'addon_label',
							'value'      => $s['addon_label'],
							'data_field' => 'addon_label',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Empty cell text', 'sammenligningstabell' ),
						'description' => __( 'Shown in cells set to Empty.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'name'       => 'empty_label',
							'value'      => $s['empty_label'],
							'data_field' => 'empty_label',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Screen reader text: check', 'sammenligningstabell' ),
						'description' => __( 'Read aloud for the check mark. Not visible.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'name'       => 'sr_check',
							'value'      => $s['sr_check'],
							'data_field' => 'sr_check',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Screen reader text: cross', 'sammenligningstabell' ),
						'description' => __( 'Read aloud for the cross. Not visible.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'name'       => 'sr_cross',
							'value'      => $s['sr_cross'],
							'data_field' => 'sr_cross',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Visible columns on mobile', 'sammenligningstabell' ),
						'description' => __( 'Roughly how many level columns fit before the next one peeks in.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'type'       => 'number',
							'name'       => 'visible_mobile',
							'value'      => (string) $s['visible_mobile'],
							'data_field' => 'visible_mobile',
							'attrs'      => array( 'min' => '1', 'max' => '6' ),
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Visible columns on desktop', 'sammenligningstabell' ),
						'description' => __( 'Tables with fewer levels fill the width. More levels scroll.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'type'       => 'number',
							'name'       => 'visible_desktop',
							'value'      => (string) $s['visible_desktop'],
							'data_field' => 'visible_desktop',
							'attrs'      => array( 'min' => '2', 'max' => '12' ),
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'White level images', 'sammenligningstabell' ),
						'description' => __( 'Turns images in the level headers white, so dark icons stay visible on the colored header. Works with transparent PNG and SVG.', 'sammenligningstabell' ),
					),
					smtui_switch(
						array(
							'aria_label' => __( 'White level images', 'sammenligningstabell' ),
							'name'       => 'icon_white',
							'checked'    => ! empty( $s['icon_white'] ),
							'data_field' => 'icon_white',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Default layout', 'sammenligningstabell' ),
						'description' => __( 'Scroll: a table with horizontal scrolling. Tabs: one tab per level, the rows show the chosen level. A single element can override this with layout="scroll", "tabs" or "responsive".', 'sammenligningstabell' ),
					),
					smtui_select(
						array(
							'name'       => 'layout',
							'value'      => (string) $s['layout'],
							'data_field' => 'layout',
							'options'    => array(
								array( 'value' => 'scroll', 'label' => __( 'Scroll table', 'sammenligningstabell' ) ),
								array( 'value' => 'tabs', 'label' => __( 'Tabs', 'sammenligningstabell' ) ),
								array( 'value' => 'responsive', 'label' => __( 'Tabs on small screens, scroll table on large', 'sammenligningstabell' ) ),
							),
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Switch at screen width (px)', 'sammenligningstabell' ),
						'description' => __( 'Used by the responsive layout: narrower screens get tabs, wider screens get the scroll table. Can be set per element with breakpoint="…".', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'type'       => 'number',
							'name'       => 'layout_breakpoint',
							'value'      => (string) $s['layout_breakpoint'],
							'data_field' => 'layout_breakpoint',
							'attrs'      => array( 'min' => '320', 'max' => '1600' ),
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Tabs: when they do not fit', 'sammenligningstabell' ),
						'description' => __( 'Scroll: the tab bar scrolls sideways. Wrap: the tabs break onto several lines. Per element: tabbar="scroll" or tabbar="wrap".', 'sammenligningstabell' ),
					),
					smtui_select(
						array(
							'name'       => 'tabs_overflow',
							'value'      => (string) $s['tabs_overflow'],
							'data_field' => 'tabs_overflow',
							'options'    => array(
								array( 'value' => 'scroll', 'label' => __( 'Scroll sideways', 'sammenligningstabell' ) ),
								array( 'value' => 'wrap', 'label' => __( 'Wrap onto several lines', 'sammenligningstabell' ) ),
							),
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Tabs: card box', 'sammenligningstabell' ),
						'description' => __( 'Puts the tabs layout in a rounded box with a thin border and a soft shadow.', 'sammenligningstabell' ),
					),
					smtui_switch(
						array(
							'aria_label' => __( 'Tabs: card box', 'sammenligningstabell' ),
							'name'       => 'tabs_card',
							'checked'    => ! empty( $s['tabs_card'] ),
							'data_field' => 'tabs_card',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Tabs: show table title', 'sammenligningstabell' ),
						'description' => __( 'Shows the table title above the tabs. Can be hidden per element with title="hide".', 'sammenligningstabell' ),
					),
					smtui_switch(
						array(
							'aria_label' => __( 'Tabs: show table title', 'sammenligningstabell' ),
							'name'       => 'tabs_title',
							'checked'    => ! empty( $s['tabs_title'] ),
							'data_field' => 'tabs_title',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Sticky header', 'sammenligningstabell' ),
						'description' => __( 'Keeps the level headers (and scroll buttons) at the top of the screen while the table scrolls past.', 'sammenligningstabell' ),
					),
					smtui_switch(
						array(
							'aria_label' => __( 'Sticky header', 'sammenligningstabell' ),
							'name'       => 'sticky_header',
							'checked'    => ! empty( $s['sticky_header'] ),
							'data_field' => 'sticky_header',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Theme header selector', 'sammenligningstabell' ),
						'description' => __( 'CSS selector of a fixed or sticky site header. Its height, and the admin bar when visible, is kept free above the table header. Default fits Flatsome.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'type'       => 'text',
							'name'       => 'sticky_selector',
							'value'      => (string) $s['sticky_selector'],
							'data_field' => 'sticky_selector',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Header bottom border', 'sammenligningstabell' ),
						'description' => __( 'Adds a border under the level headers. Color is set under Colors.', 'sammenligningstabell' ),
					),
					smtui_switch(
						array(
							'aria_label' => __( 'Header bottom border', 'sammenligningstabell' ),
							'name'       => 'header_border',
							'checked'    => ! empty( $s['header_border'] ),
							'data_field' => 'header_border',
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Header border thickness (px)', 'sammenligningstabell' ),
						'description' => __( 'Used when the header bottom border is on.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'type'       => 'number',
							'name'       => 'header_border_width',
							'value'      => (string) $s['header_border_width'],
							'data_field' => 'header_border_width',
							'attrs'      => array( 'min' => '1', 'max' => '10' ),
						)
					)
				)
				. smtui_field(
					array(
						'label'       => __( 'Corner radius (px)', 'sammenligningstabell' ),
						'description' => __( 'Rounds the outer corners of the table.', 'sammenligningstabell' ),
					),
					smtui_input(
						array(
							'type'       => 'number',
							'name'       => 'radius',
							'value'      => (string) $s['radius'],
							'data_field' => 'radius',
							'attrs'      => array( 'min' => '0', 'max' => '24' ),
						)
					)
				)
			)
		);

		return '<div class="smt-settings">' . $cards . '</div>';
	}
}

<?php
/**
 * Reads and writes comparison tables.
 *
 * A table is a post of type smt_table. Levels and rows live in one meta value:
 *   levels: [ { id, label, icon } ]
 *   rows:   [ { id, label, description (HTML), cells: { levelId: { t: check|cross|addon|text|empty, v: string } } } ]
 *
 * @package Sammenligningstabell
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMT_Repository {

	public const CELL_TYPES = array( 'check', 'cross', 'addon', 'text', 'empty' );

	/**
	 * All tables, oldest first, with their row count.
	 *
	 * @return array<int,array{id:int,title:string,rows:int,levels:int,modified:string}>
	 */
	public static function all(): array {
		$posts = get_posts(
			array(
				'post_type'      => SMT_POST_TYPE,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 200,
				'orderby'        => 'date',
				'order'          => 'ASC',
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$data  = self::data( $post->ID );
			$out[] = array(
				'id'       => (int) $post->ID,
				'title'    => '' !== $post->post_title ? $post->post_title : __( '(untitled)', 'sammenligningstabell' ),
				'rows'     => count( $data['rows'] ),
				'levels'   => count( $data['levels'] ),
				'modified' => $post->post_modified_gmt,
			);
		}
		return $out;
	}

	public static function exists( int $id ): bool {
		return $id > 0 && SMT_POST_TYPE === get_post_type( $id );
	}

	public static function title( int $id ): string {
		return self::exists( $id ) ? (string) get_the_title( $id ) : '';
	}

	/**
	 * Select options for the UX Builder element.
	 *
	 * @return array<string,string>
	 */
	public static function select_options(): array {
		$out = array( '' => __( '— Choose a table —', 'sammenligningstabell' ) );
		foreach ( self::all() as $t ) {
			$out[ (string) $t['id'] ] = $t['title'] . ' (#' . $t['id'] . ')';
		}
		return $out;
	}

	/**
	 * Normalized levels and rows. Always returns both keys.
	 */
	public static function data( int $id ): array {
		$raw = get_post_meta( $id, SMT_META, true );
		return self::normalize( is_array( $raw ) ? $raw : array() );
	}

	public static function normalize( array $raw ): array {
		$levels = array();
		$ids    = array();
		foreach ( isset( $raw['levels'] ) && is_array( $raw['levels'] ) ? $raw['levels'] : array() as $level ) {
			if ( ! is_array( $level ) ) {
				continue;
			}
			$lid = self::clean_id( $level['id'] ?? '' );
			if ( '' === $lid || isset( $ids[ $lid ] ) ) {
				$lid = self::new_id( 'l' );
			}
			$ids[ $lid ] = true;
			$icon        = isset( $level['icon'] ) ? (string) $level['icon'] : '';
			$levels[]    = array(
				'id'    => $lid,
				'label' => isset( $level['label'] ) ? (string) $level['label'] : '',
				'icon'  => SMT_Icons::exists( $icon ) ? $icon : '',
			);
		}

		$rows = array();
		foreach ( isset( $raw['rows'] ) && is_array( $raw['rows'] ) ? $raw['rows'] : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$cells = array();
			foreach ( $levels as $level ) {
				$cell = isset( $row['cells'][ $level['id'] ] ) && is_array( $row['cells'][ $level['id'] ] ) ? $row['cells'][ $level['id'] ] : array();
				$type = isset( $cell['t'] ) ? (string) $cell['t'] : 'empty';
				$cells[ $level['id'] ] = array(
					't' => in_array( $type, self::CELL_TYPES, true ) ? $type : 'empty',
					'v' => isset( $cell['v'] ) ? (string) $cell['v'] : '',
				);
			}
			$rid    = self::clean_id( $row['id'] ?? '' );
			$rows[] = array(
				'id'          => '' !== $rid ? $rid : self::new_id( 'r' ),
				'label'       => isset( $row['label'] ) ? (string) $row['label'] : '',
				'description' => isset( $row['description'] ) ? (string) $row['description'] : '',
				'cells'       => $cells,
			);
		}

		return array(
			'levels' => $levels,
			'rows'   => $rows,
		);
	}

	/**
	 * Sanitizes a save payload from the admin and stores it.
	 *
	 * @param int   $id   Table id.
	 * @param array $data Sanitized by the save endpoint: title, levels, rows (cells as a JSON string).
	 */
	public static function save( int $id, array $data ): void {
		if ( isset( $data['title'] ) ) {
			wp_update_post(
				array(
					'ID'         => $id,
					'post_title' => (string) $data['title'],
				)
			);
		}
		$rows = array();
		foreach ( isset( $data['rows'] ) && is_array( $data['rows'] ) ? $data['rows'] : array() as $row ) {
			$cells = isset( $row['cells'] ) ? json_decode( (string) $row['cells'], true ) : array();
			$clean = array();
			foreach ( is_array( $cells ) ? $cells : array() as $lid => $cell ) {
				if ( ! is_array( $cell ) ) {
					continue;
				}
				$type                        = isset( $cell['t'] ) ? (string) $cell['t'] : 'empty';
				$clean[ self::clean_id( $lid ) ] = array(
					't' => in_array( $type, self::CELL_TYPES, true ) ? $type : 'empty',
					'v' => isset( $cell['v'] ) ? sanitize_text_field( (string) $cell['v'] ) : '',
				);
			}
			$row['cells'] = $clean;
			$rows[]       = $row;
		}
		update_post_meta(
			$id,
			SMT_META,
			self::normalize(
				array(
					'levels' => isset( $data['levels'] ) ? $data['levels'] : array(),
					'rows'   => $rows,
				)
			)
		);
	}

	public static function create( string $title ): int {
		$id = wp_insert_post(
			array(
				'post_type'   => SMT_POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => $title,
			)
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
		update_post_meta(
			$id,
			SMT_META,
			array(
				'levels' => array(
					array(
						'id'    => self::new_id( 'l' ),
						'label' => __( 'Level 1', 'sammenligningstabell' ),
						'icon'  => '',
					),
				),
				'rows'   => array(),
			)
		);
		return (int) $id;
	}

	public static function duplicate( int $id ): int {
		if ( ! self::exists( $id ) ) {
			return 0;
		}
		/* translators: %s: table title */
		$new = self::create( sprintf( __( '%s (copy)', 'sammenligningstabell' ), self::title( $id ) ) );
		if ( $new ) {
			update_post_meta( $new, SMT_META, self::data( $id ) );
		}
		return $new;
	}

	public static function delete( int $id ): bool {
		return self::exists( $id ) && (bool) wp_delete_post( $id, true );
	}

	public static function new_id( string $prefix ): string {
		return $prefix . strtolower( wp_generate_password( 8, false, false ) );
	}

	public static function clean_id( $id ): string {
		return substr( preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $id ), 0, 32 );
	}
}

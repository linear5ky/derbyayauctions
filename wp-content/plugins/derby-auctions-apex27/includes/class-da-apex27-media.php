<?php
/**
 * Sideloads Apex27 photos and floorplans into the Media Library.
 *
 * @package DerbyAuctionsApex27
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reuses an attachment when the source URL was imported before.
 */
class DA_Apex27_Media {

	/**
	 * @param int                                    $post_id Lot post ID.
	 * @param array<int,array{url:string,name:string}> $items   Remote files.
	 * @param string                                 $alt     Alt text for new images.
	 * @param bool                                   $as_title Use the Apex27 name as the attachment title.
	 * @return array{ids:int[],failed:int}
	 */
	public function sideload( int $post_id, array $items, string $alt, bool $as_title ): array {
		$ids    = array();
		$failed = 0;
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || empty( $item['url'] ) ) {
				continue;
			}
			$url  = esc_url_raw( (string) $item['url'] );
			$name = sanitize_text_field( (string) ( $item['name'] ?? '' ) );
			$id   = $this->attachment_for( $post_id, $url, $name, $alt, $as_title );
			if ( $id < 1 ) {
				++$failed;
				continue;
			}
			$ids[] = $id;
		}
		return array(
			'ids'    => $ids,
			'failed' => $failed,
		);
	}

	/**
	 * Gallery field value: attachment IDs, or a comma list when ACF Pro is absent.
	 *
	 * @param int[] $ids Attachment IDs.
	 * @return int[]|string
	 */
	public function gallery_value( array $ids ) {
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		$has = function_exists( 'acf_get_field_type' ) && acf_get_field_type( 'gallery' );
		return $has ? $ids : implode( ',', $ids );
	}

	private function attachment_for( int $post_id, string $url, string $name, string $alt, bool $as_title ): int {
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return 0;
		}

		$existing = $this->existing_attachment( $url );
		if ( $existing > 0 ) {
			$this->label( $existing, $name, $alt, $as_title );
			return $existing;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $url, 30 );
		if ( is_wp_error( $tmp ) ) {
			return 0;
		}

		$attachment_id = media_handle_sideload(
			array(
				'name'     => $this->filename( $url, $name ),
				'tmp_name' => $tmp,
			),
			$post_id
		);
		if ( is_wp_error( $attachment_id ) ) {
			if ( file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			return 0;
		}

		$attachment_id = (int) $attachment_id;
		update_post_meta( $attachment_id, '_apex_source_url', $url );
		$this->label( $attachment_id, $name, $alt, $as_title );
		return $attachment_id;
	}

	private function existing_attachment( string $url ): int {
		$query = new WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_key'               => '_apex_source_url',
				'meta_value'             => $url,
			)
		);
		if ( empty( $query->posts ) ) {
			return 0;
		}
		return (int) $query->posts[0];
	}

	private function label( int $attachment_id, string $name, string $alt, bool $as_title ): void {
		if ( $as_title && '' !== $name ) {
			wp_update_post(
				array(
					'ID'         => $attachment_id,
					'post_title' => $name,
				)
			);
		}
		if ( '' !== $alt ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
		}
	}

	private function filename( string $url, string $name ): string {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$base = sanitize_file_name( wp_basename( $path ) );
		if ( '' === $base || '.' === $base ) {
			$base = sanitize_file_name( $name );
		}
		if ( '' === $base ) {
			$base = 'property-photo';
		}
		if ( ! preg_match( '/\.(jpe?g|png|gif|webp)$/i', $base ) ) {
			$base .= '.jpg';
		}
		return $base;
	}
}

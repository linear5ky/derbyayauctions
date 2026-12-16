<?php
/**
 * Creates and updates lot posts from the Apex27 portal.
 *
 * @package DerbyAuctionsApex27
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One sync pass. Lots with no Apex id (the sample lots) are never touched.
 */
class DA_Apex27_Importer {

	/**
	 * Meta that should be removed when the feed no longer has a value.
	 *
	 * @var string[]
	 */
	private $optional = array(
		'auction_date',
		'lat',
		'lng',
		'legal_pack',
		'buyers_fee',
		'epc',
		'sale_method',
		'deposit',
		'completion',
		'occupancy',
		'nearby',
		'lot_number',
		'headline',
		'area_text',
		'sqft',
		'beds',
		'baths',
		'tenure',
		'council_tax',
	);

	/** @var DA_Apex27_Client */
	private $client;

	/** @var DA_Apex27_Mapper */
	private $mapper;

	/** @var DA_Apex27_Media */
	private $media;

	public function __construct( DA_Apex27_Client $client, DA_Apex27_Mapper $mapper, DA_Apex27_Media $media ) {
		$this->client = $client;
		$this->mapper = $mapper;
		$this->media  = $media;
	}

	/**
	 * @return array<string,int|string>|WP_Error
	 */
	public function run() {
		if ( get_transient( 'da_apex27_lock' ) ) {
			return new WP_Error(
				'da_apex27_busy',
				__( 'An Apex27 sync is already running.', 'derby-auctions-apex27' )
			);
		}

		set_transient( 'da_apex27_lock', '1', 15 * MINUTE_IN_SECONDS );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 );
		}

		try {
			return $this->sync();
		} finally {
			delete_transient( 'da_apex27_lock' );
		}
	}

	/**
	 * @return array<string,int|string>|WP_Error
	 */
	private function sync() {
		if ( ! post_type_exists( 'lot' ) ) {
			return new WP_Error(
				'da_apex27_post_type',
				__( 'The lot post type is not available.', 'derby-auctions-apex27' )
			);
		}

		$seen = $this->collect();
		if ( is_wp_error( $seen ) ) {
			return $seen;
		}

		$created      = 0;
		$updated      = 0;
		$skipped      = 0;
		$failed       = 0;
		$media_failed = 0;

		foreach ( $seen as $id => $info ) {
			$id       = (string) $id;
			$existing = $this->find( $id );
			$stamp    = (string) $info['updated'];
			if ( $existing && '' !== $stamp && (string) get_post_meta( $existing, 'apex_updated', true ) === $stamp ) {
				$stored = (string) get_post_meta( $existing, 'status', true );
				if ( ! in_array( $stored, array( 'sold', 'withdrawn' ), true ) && 'publish' !== get_post_status( $existing ) ) {
					wp_update_post(
						array(
							'ID'          => $existing,
							'post_status' => 'publish',
						)
					);
				}
				++$skipped;
				continue;
			}

			$listing = $this->client->get(
				'/get-listing',
				array(
					'id'         => (int) $id,
					'image_size' => 'large',
				)
			);
			if ( is_wp_error( $listing ) || empty( $listing['id'] ) ) {
				++$failed;
				continue;
			}

			$saved = $this->upsert( (string) $id, $listing, (string) $info['transaction_type'], $stamp, $existing );
			if ( is_wp_error( $saved ) ) {
				++$failed;
				continue;
			}
			$media_failed += (int) $saved['media_failed'];
			if ( $saved['created'] ) {
				++$created;
			} else {
				++$updated;
			}
		}

		// Reached only after every listing page succeeded. A failed poll returns above.
		$unpublished = $this->unpublish_missing( $seen );

		if ( 0 === count( $seen ) ) {
			$message = $unpublished > 0
				? __( 'Apex27 returned no listings. Imported lots were taken off the site.', 'derby-auctions-apex27' )
				: __( 'Apex27 returned no listings. Nothing was imported.', 'derby-auctions-apex27' );
		} elseif ( $failed > 0 ) {
			$message = __( 'Apex27 listings synced, but some properties could not be saved.', 'derby-auctions-apex27' );
		} else {
			$message = __( 'Apex27 listings synced.', 'derby-auctions-apex27' );
		}

		return array(
			'message'      => $message,
			'fetched'      => count( $seen ),
			'created'      => $created,
			'updated'      => $updated,
			'skipped'      => $skipped,
			'failed'       => $failed,
			'unpublished'  => $unpublished,
			'media_failed' => $media_failed,
		);
	}

	/**
	 * @return array<string,array{updated:string,transaction_type:string}>|WP_Error
	 */
	private function collect() {
		$types = apply_filters(
			'da_apex27_transaction_types',
			array( 'sale', 'land', 'commercial_sale', 'auctions' )
		);
		if ( ! is_array( $types ) || array() === $types ) {
			$types = array( 'sale', 'land', 'commercial_sale', 'auctions' );
		}

		$seen = array();
		foreach ( $types as $type ) {
			$type = sanitize_key( (string) $type );
			if ( '' === $type ) {
				continue;
			}
			$batch = $this->collect_type( $type );
			if ( is_wp_error( $batch ) ) {
				return $batch;
			}
			foreach ( $batch as $id => $info ) {
				// The same property can be in sales and auctions. Auctions is the catalogue type.
				if ( ! isset( $seen[ $id ] ) || 'auctions' === $info['transaction_type'] ) {
					$seen[ $id ] = $info;
				}
			}
		}
		return $seen;
	}

	/**
	 * Page cap is a hard stop: hitting it is a failure so we do not unpublish the rest.
	 *
	 * @return array<string,array{updated:string,transaction_type:string}>|WP_Error
	 */
	private function collect_type( string $type ) {
		$page       = 1;
		$page_count = 1;
		$found      = array();

		do {
			if ( $page > 40 ) {
				return new WP_Error(
					'da_apex27_pages',
					__( 'Stopped because the Apex27 feed was longer than expected.', 'derby-auctions-apex27' )
				);
			}

			$data = $this->client->get(
				'/get-listings',
				array(
					'transaction_type' => $type,
					'page'             => $page,
					'page_size'        => 50,
					'include_sstc'     => 1,
				)
			);
			if ( is_wp_error( $data ) ) {
				return $data;
			}

			$listings   = ( isset( $data['listings'] ) && is_array( $data['listings'] ) ) ? $data['listings'] : array();
			$page_count = max( 1, (int) ( $data['pageCount'] ?? 1 ) );
			if ( array() === $listings ) {
				break;
			}

			foreach ( $listings as $row ) {
				if ( ! is_array( $row ) || empty( $row['id'] ) ) {
					continue;
				}
				$id = (string) (int) $row['id'];
				if ( isset( $found[ $id ] ) ) {
					continue;
				}
				$found[ $id ] = array(
					'updated'          => isset( $row['timeUpdated'] ) ? (string) $row['timeUpdated'] : '',
					'transaction_type' => $type,
				);
			}
			++$page;
		} while ( $page <= $page_count );

		return $found;
	}

	/**
	 * @param array<string,mixed> $listing Full listing.
	 * @return array{created:bool,media_failed:int}|WP_Error
	 */
	private function upsert( string $id, array $listing, string $transaction_type, string $stamp, int $existing ) {
		$mapped = $this->mapper->map( $listing, $transaction_type );
		$post   = ( isset( $mapped['post'] ) && is_array( $mapped['post'] ) ) ? $mapped['post'] : array();
		$title  = sanitize_text_field( (string) ( $post['post_title'] ?? '' ) );
		if ( '' === $title ) {
			return new WP_Error( 'da_apex27_title', __( 'Listing has no title.', 'derby-auctions-apex27' ) );
		}

		$meta        = ( isset( $mapped['meta'] ) && is_array( $mapped['meta'] ) ) ? $mapped['meta'] : array();
		$lot_status  = (string) ( $meta['status'] ?? '' );
		$post_status = in_array( $lot_status, array( 'sold', 'withdrawn' ), true ) ? 'draft' : 'publish';
		$postarr     = array(
			'post_type'    => 'lot',
			'post_title'   => $title,
			'post_content' => wp_kses_post( (string) ( $post['post_content'] ?? '' ) ),
			'post_excerpt' => sanitize_textarea_field( (string) ( $post['post_excerpt'] ?? '' ) ),
			'post_status'  => $post_status,
		);

		if ( $existing > 0 ) {
			$postarr['ID'] = $existing;
			$post_id       = wp_update_post( wp_slash( $postarr ), true );
			$created       = false;
		} else {
			$gmt = (string) ( $post['post_date_gmt'] ?? '' );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $gmt ) ) {
				$postarr['post_date_gmt'] = $gmt;
				$postarr['post_date']     = get_date_from_gmt( $gmt );
			}
			$post_id = wp_insert_post( wp_slash( $postarr ), true );
			$created = true;
		}

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return new WP_Error( 'da_apex27_save', __( 'The lot could not be saved.', 'derby-auctions-apex27' ) );
		}
		$post_id = (int) $post_id;

		$meta['eig_id'] = $id;
		$this->write_meta( $post_id, $meta );

		$detail_stamp = isset( $listing['timeUpdated'] ) ? (string) $listing['timeUpdated'] : $stamp;
		update_post_meta( $post_id, 'apex_updated', '' !== $detail_stamp ? $detail_stamp : $stamp );
		update_post_meta( $post_id, 'apex_transaction_type', sanitize_key( $transaction_type ) );

		$alt      = $title;
		$photos   = $this->media->sideload( $post_id, $this->items( $mapped, 'images' ), $alt, false );
		$plans    = $this->media->sideload( $post_id, $this->items( $mapped, 'floorplans' ), $alt, true );
		$this->write_field( $post_id, 'gallery', $this->media->gallery_value( $photos['ids'] ) );
		$this->write_field( $post_id, 'floorplans', $this->media->gallery_value( $plans['ids'] ) );

		if ( $photos['ids'] ) {
			set_post_thumbnail( $post_id, $photos['ids'][0] );
		} else {
			delete_post_thumbnail( $post_id );
		}

		return array(
			'created'      => $created,
			'media_failed' => (int) $photos['failed'] + (int) $plans['failed'],
		);
	}

	/**
	 * @param array<string,mixed> $mapped Mapper payload.
	 * @return array<int,array{url:string,name:string}>
	 */
	private function items( array $mapped, string $key ): array {
		if ( ! isset( $mapped[ $key ] ) || ! is_array( $mapped[ $key ] ) ) {
			return array();
		}
		return $mapped[ $key ];
	}

	/**
	 * @param array<string,mixed> $meta Meta keys.
	 */
	private function write_meta( int $post_id, array $meta ): void {
		foreach ( $meta as $key => $value ) {
			$key = (string) $key;
			if ( is_array( $value ) ) {
				continue;
			}
			$value = is_scalar( $value ) || null === $value ? (string) $value : '';
			if ( '' === $value && in_array( $key, $this->optional, true ) ) {
				$this->write_field( $post_id, $key, null );
				continue;
			}
			$this->write_field( $post_id, $key, $this->acf_value( $key, $value ) );
		}
	}

	/**
	 * Number fields need a number. An empty one is removed.
	 *
	 * @return mixed
	 */
	private function acf_value( string $key, string $value ) {
		$field = $this->acf_field( $key );
		if ( is_array( $field ) && 'number' === ( $field['type'] ?? '' ) ) {
			return '' === $value ? null : 0 + $value;
		}
		return $value;
	}

	/**
	 * Save through the field key so ACF links the value to the Lot details group.
	 * Saving by name on a new lot stores a blank reference and the inputs stay empty.
	 *
	 * @param mixed $value Field value. Null deletes it.
	 */
	private function write_field( int $post_id, string $key, $value ): void {
		$field_key = 'field_da_' . $key;
		if ( function_exists( 'update_field' ) && $this->acf_field( $key ) ) {
			update_field( $field_key, $value, $post_id );
			return;
		}
		if ( null === $value || '' === $value ) {
			delete_post_meta( $post_id, $key );
			delete_post_meta( $post_id, '_' . $key );
			return;
		}
		update_post_meta( $post_id, $key, $value );
		update_post_meta( $post_id, '_' . $key, $field_key );
	}

	/**
	 * @return array<string,mixed>|false
	 */
	private function acf_field( string $key ) {
		if ( ! function_exists( 'acf_get_field' ) ) {
			return false;
		}
		$field = acf_get_field( 'field_da_' . $key );
		return is_array( $field ) ? $field : false;
	}

	private function find( string $apex_id ): int {
		$query = new WP_Query(
			array(
				'post_type'              => 'lot',
				'post_status'            => array( 'publish', 'pending', 'draft', 'private', 'future' ),
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					array(
						'key'   => 'eig_id',
						'value' => $apex_id,
					),
				),
			)
		);
		if ( empty( $query->posts ) ) {
			return 0;
		}
		return (int) $query->posts[0];
	}

	/**
	 * @param array<string,array{updated:string,transaction_type:string}> $seen Ids returned by Apex27.
	 */
	private function unpublish_missing( array $seen ): int {
		$query = new WP_Query(
			array(
				'post_type'              => 'lot',
				'post_status'            => array( 'publish', 'pending', 'private', 'future' ),
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					array(
						'key'     => 'eig_id',
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);

		$count = 0;
		foreach ( $query->posts as $post_id ) {
			$eid = (string) get_post_meta( (int) $post_id, 'eig_id', true );
			if ( '' === $eid || isset( $seen[ $eid ] ) ) {
				continue;
			}
			wp_update_post(
				array(
					'ID'          => (int) $post_id,
					'post_status' => 'draft',
				)
			);
			++$count;
		}
		return $count;
	}
}

<?php
/**
 * Maps an Apex27 listing onto the lot fields the theme already reads.
 *
 * @package DerbyAuctionsApex27
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure mapping. Does not write to the database.
 */
class DA_Apex27_Mapper {

	/**
	 * Build the post, meta, and media payload for one listing.
	 *
	 * @param array<string,mixed> $listing          Decoded /get-listing body.
	 * @param string              $transaction_type sale, land, commercial_sale, or auctions.
	 * @return array<string,mixed>
	 */
	public function map( array $listing, string $transaction_type ): array {
		$details  = $this->details( $listing );
		$area     = $this->area( $listing );
		$groups   = $this->category_and_group( $listing, $transaction_type );
		$coords   = $this->coordinates( $listing );
		$price    = $this->price( $listing );
		$mapped   = array(
			'post'       => array(
				'post_title'    => $this->title( $listing ),
				'post_content'  => $this->content( $listing ),
				'post_excerpt'  => $this->excerpt( $listing ),
				'post_date_gmt' => $this->marketed_gmt( $listing ),
			),
			'meta'       => array(
				'eig_id'         => isset( $listing['id'] ) ? (string) (int) $listing['id'] : '',
				'lot_number'     => $this->lot_number( $listing, $details ),
				'status'         => $this->status( $listing, $transaction_type ),
				'sale_type'      => ( 'auctions' === $transaction_type ) ? 'live' : 'online',
				'guide_price'    => $price,
				'guide_suffix'   => $this->guide_suffix( $listing ),
				'auction_date'   => $this->auction_date( $listing, $details ),
				'category'       => $groups[0],
				'property_group' => $groups[1],
				'property_type'  => $this->property_type( $listing ),
				'beds'           => $this->count_field( $listing, 'bedrooms' ),
				'baths'          => $this->count_field( $listing, 'bathrooms' ),
				'tenure'         => $this->tenure( $listing ),
				'sqft'           => $area['sqft'],
				'area_text'      => $area['area_text'],
				'headline'       => sanitize_text_field( (string) ( $listing['header'] ?? '' ) ),
				'headline_em'    => '',
				'key_features'   => $this->features( $listing ),
				'address'        => $this->address( $listing ),
				'town'           => sanitize_text_field( (string) ( $listing['city'] ?? '' ) ),
				'postcode'       => strtoupper( sanitize_text_field( (string) ( $listing['postalCode'] ?? '' ) ) ),
				'lat'            => null === $coords[0] ? '' : $this->coord( $coords[0] ),
				'lng'            => null === $coords[1] ? '' : $this->coord( $coords[1] ),
				'nearby'         => $this->nearby( $details['nearby'] ),
				'council_tax'    => sanitize_text_field( (string) ( $listing['councilTaxBand'] ?? '' ) ),
				'buyers_fee'     => $this->buyers_fee( $listing ),
				'epc'            => sanitize_text_field( $details['epc'] ),
				'sale_method'    => sanitize_text_field( $details['sale_method'] ),
				'deposit'        => sanitize_text_field( $details['deposit'] ),
				'completion'     => sanitize_text_field( $details['completion'] ),
				'occupancy'      => sanitize_text_field( $details['occupancy'] ),
				'legal_pack'     => $this->legal_pack( $listing, $details ),
			),
			'images'     => $this->media_list( $listing, array( 'images', 'gallery' ) ),
			'floorplans' => $this->media_list( $listing, array( 'floorplans' ) ),
		);

		$filtered = apply_filters( 'da_apex27_mapped_lot', $mapped, $listing, $transaction_type );
		return is_array( $filtered ) ? $filtered : $mapped;
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function title( array $listing ): string {
		$title = trim( (string) ( $listing['displayAddress'] ?? '' ) );
		if ( '' === $title ) {
			$title = trim( (string) ( $listing['address1'] ?? '' ) );
		}
		if ( '' === $title ) {
			$title = trim( (string) ( $listing['reference'] ?? '' ) );
		}
		if ( '' === $title ) {
			$title = sprintf(
				/* translators: %d: Apex27 listing ID */
				__( 'Property %d', 'derby-auctions-apex27' ),
				(int) ( $listing['id'] ?? 0 )
			);
		}
		$title = sanitize_text_field( $title );
		return function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 180 ) : substr( $title, 0, 180 );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function content( array $listing ): string {
		$html = trim( (string) ( $listing['description'] ?? '' ) );
		if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
			$html = trim( (string) ( $listing['summary'] ?? '' ) );
		}
		if ( '' !== $html && false === strpos( $html, '<' ) ) {
			$html = wpautop( $html );
		}
		return wp_kses_post( $html );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function excerpt( array $listing ): string {
		$summary = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) ( $listing['summary'] ?? '' ) ) ) );
		if ( '' === $summary ) {
			return '';
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $summary, 0, 400 ) : substr( $summary, 0, 400 );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function marketed_gmt( array $listing ): string {
		$stamp = $listing['timeMarketed'] ?? 0;
		if ( ! is_numeric( $stamp ) || (int) $stamp < 1000000000 ) {
			return '';
		}
		return gmdate( 'Y-m-d H:i:s', (int) $stamp );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 * @param array<string,string> $details Parsed additional details.
	 */
	private function lot_number( array $listing, array $details ): string {
		if ( '' !== $details['lot_number'] ) {
			$lot = $details['lot_number'];
			if ( preg_match( '/^\d{1,4}$/', $lot ) ) {
				$lot = 'Lot ' . $lot;
			}
			return sanitize_text_field( $lot );
		}
		$lot = trim( (string) ( $listing['reference'] ?? '' ) );
		if ( ! preg_match( '/^lot\b/i', $lot ) && ! preg_match( '/^\d{1,4}$/', $lot ) ) {
			return '';
		}
		if ( preg_match( '/^\d{1,4}$/', $lot ) ) {
			$lot = 'Lot ' . $lot;
		}
		return sanitize_text_field( $lot );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function status( array $listing, string $transaction_type ): string {
		$status   = strtolower( (string) ( $listing['status'] ?? '' ) );
		$progress = strtolower( (string) ( $listing['saleProgression'] ?? '' ) );

		if ( 'withdrawn' === $progress ) {
			return 'withdrawn';
		}
		if ( in_array( $status, array( 'sold', 'let' ), true ) || in_array( $progress, array( 'sold', 'exchange', 'completed', 'let' ), true ) ) {
			return 'sold';
		}
		if ( 'auctions' === $transaction_type && 'available' === $status ) {
			return 'live';
		}
		return 'upcoming';
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function price( array $listing ): string {
		$price = $listing['price'] ?? '';
		if ( is_numeric( $price ) && (float) $price > 0 ) {
			return (string) (int) round( (float) $price );
		}
		$digits = preg_replace( '/[^0-9.]/', '', (string) ( $listing['displayPrice'] ?? '' ) );
		if ( is_numeric( $digits ) && (float) $digits > 0 ) {
			return (string) (int) round( (float) $digits );
		}
		return '';
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function guide_suffix( array $listing ): string {
		$prefix = strtolower( (string) ( $listing['pricePrefix'] ?? '' ) );
		if ( in_array( $prefix, array( 'auction_guide_price', 'offers_in_excess_of', 'offers_over', 'from' ), true ) ) {
			return '+';
		}
		return '';
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 * @return array{0:string,1:string}
	 */
	private function category_and_group( array $listing, string $transaction_type ): array {
		$type = strtolower( (string) ( $listing['propertyType'] ?? '' ) );
		if ( ! empty( $listing['isCommercial'] ) || 0 === strpos( $transaction_type, 'commercial_' ) || $this->in_list( $type, $this->commercial_types() ) ) {
			return array( 'commercial', 'commercial' );
		}
		if ( 'land' === $transaction_type || $this->in_list( $type, array( 'land', 'plot', 'farm', 'smallholding', 'equestrian' ) ) ) {
			return array( 'land', 'land' );
		}
		if ( $this->in_list( $type, array( 'garage', 'parking' ) ) ) {
			return array( 'garage', 'garages' );
		}
		if ( false !== strpos( $type, 'bungalow' ) ) {
			return array( 'residential', 'bungalows' );
		}
		if ( false !== strpos( $type, 'flat' ) || $this->in_list( $type, array( 'apartment', 'flat', 'maisonette', 'studio', 'penthouse' ) ) ) {
			return array( 'residential', 'apartments' );
		}
		return array( 'residential', 'houses' );
	}

	/**
	 * @return string[]
	 */
	private function commercial_types(): array {
		return array(
			'bar',
			'bed_and_breakfast',
			'business_park',
			'cafe',
			'church',
			'commercial_property',
			'hotel',
			'industrial',
			'leisure',
			'light_industrial',
			'mill',
			'mixed_use',
			'nightclub',
			'office',
			'pub',
			'restaurant',
			'retail',
			'storage',
			'warehouse',
		);
	}

	/**
	 * @param string   $value Haystack token.
	 * @param string[] $list  Allowed tokens.
	 */
	private function in_list( string $value, array $list ): bool {
		return in_array( $value, $list, true );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function property_type( array $listing ): string {
		$display = trim( (string) ( $listing['displayPropertyType'] ?? '' ) );
		if ( '' === $display ) {
			$display = str_replace( '_', ' ', (string) ( $listing['propertyType'] ?? '' ) );
		}
		return sanitize_text_field( ucwords( $display ) );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function count_field( array $listing, string $key ): string {
		$value = $listing[ $key ] ?? '';
		if ( ! is_numeric( $value ) || (int) $value < 1 ) {
			return '';
		}
		return (string) (int) $value;
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function tenure( array $listing ): string {
		$map = array(
			'freehold'           => 'Freehold',
			'managed_freehold'   => 'Freehold',
			'flying_freehold'    => 'Freehold',
			'leasehold'          => 'Leasehold',
			'share_of_leasehold' => 'Leasehold',
			'share_of_freehold'  => 'Share of freehold',
			'commonhold'         => 'Share of freehold',
		);
		$raw = strtolower( (string) ( $listing['tenure'] ?? '' ) );
		return $map[ $raw ] ?? '';
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 * @return array{sqft:string,area_text:string}
	 */
	private function area( array $listing ): array {
		$internal = $this->one_area( (string) ( $listing['internalArea'] ?? '' ) );
		if ( '' !== $internal['sqft'] || '' !== $internal['area_text'] ) {
			return $internal;
		}
		return $this->one_area( (string) ( $listing['externalArea'] ?? '' ) );
	}

	/**
	 * @return array{sqft:string,area_text:string}
	 */
	private function one_area( string $value ): array {
		$value = trim( $value );
		if ( '' === $value ) {
			return array(
				'sqft'      => '',
				'area_text' => '',
			);
		}
		$lower = strtolower( $value );
		$metric = false !== strpos( $lower, 'acre' ) || false !== strpos( $lower, 'hect' ) || false !== strpos( $lower, 'sq m' ) || false !== strpos( $lower, 'sqm' );
		if ( ! $metric && preg_match( '/^[\d,]+(?:\.\d+)?(?:\s*(?:sq\.?\s*ft|sqft|square feet))?$/i', $value ) ) {
			$number = (float) str_replace( ',', '', (string) preg_replace( '/[^\d.]/', '', $value ) );
			if ( $number > 0 ) {
				return array(
					'sqft'      => (string) (int) round( $number ),
					'area_text' => '',
				);
			}
		}
		return array(
			'sqft'      => '',
			'area_text' => sanitize_text_field( $value ),
		);
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function features( array $listing ): string {
		$bullets = $listing['bullets'] ?? array();
		if ( is_string( $bullets ) ) {
			$lines = preg_split( '/\r\n|\r|\n|•/', $bullets );
		} elseif ( is_array( $bullets ) ) {
			$lines = $bullets;
		} else {
			$lines = array();
		}
		$clean = array();
		foreach ( $lines as $line ) {
			$line = trim( wp_strip_all_tags( (string) $line ) );
			if ( '' !== $line ) {
				$clean[] = sanitize_text_field( $line );
			}
		}
		return implode( "\n", $clean );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function address( array $listing ): string {
		$parts = array();
		foreach ( array( 'address1', 'address2', 'address3', 'address4' ) as $key ) {
			$part = sanitize_text_field( (string) ( $listing[ $key ] ?? '' ) );
			if ( '' !== $part ) {
				$parts[] = $part;
			}
		}
		if ( $parts ) {
			return implode( ', ', $parts );
		}
		return sanitize_text_field( (string) ( $listing['displayAddress'] ?? '' ) );
	}

	/**
	 * Portal listings expose a map embed, not coordinates. Use lat/lng when present.
	 *
	 * @param array<string,mixed> $listing Listing payload.
	 * @return array{0:?float,1:?float}
	 */
	private function coordinates( array $listing ): array {
		$geo = ( isset( $listing['geolocation'] ) && is_array( $listing['geolocation'] ) ) ? $listing['geolocation'] : array();
		$lat = $listing['latitude'] ?? ( $listing['lat'] ?? ( $geo['latitude'] ?? ( $geo['lat'] ?? null ) ) );
		$lng = $listing['longitude'] ?? ( $listing['lng'] ?? ( $geo['longitude'] ?? ( $geo['lng'] ?? null ) ) );
		if ( is_numeric( $lat ) && is_numeric( $lng ) && ! ( 0.0 === (float) $lat && 0.0 === (float) $lng ) ) {
			return array( (float) $lat, (float) $lng );
		}

		$embed = (string) ( $listing['mapEmbedUrl'] ?? '' );
		if ( '' !== $embed && ( preg_match( '/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/', $embed, $match ) || preg_match( '/@(-?\d+\.\d+),(-?\d+\.\d+)/', $embed, $match ) ) ) {
			return array( (float) $match[1], (float) $match[2] );
		}
		return array( null, null );
	}

	private function coord( float $value ): string {
		return rtrim( rtrim( number_format( $value, 6, '.', '' ), '0' ), '.' );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 * @param array<string,string> $details Parsed additional details.
	 */
	private function auction_date( array $listing, array $details ): string {
		foreach ( array( 'auctionDate', 'auction_date', 'dtsAuction' ) as $key ) {
			if ( empty( $listing[ $key ] ) ) {
				continue;
			}
			$parsed = $this->parse_datetime( (string) $listing[ $key ] );
			if ( '' !== $parsed ) {
				return $parsed;
			}
		}
		return $details['auction_date'];
	}

	private function parse_datetime( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		if ( is_numeric( $value ) && (int) $value > 1000000000 ) {
			return wp_date( 'Y-m-d H:i:s', (int) $value );
		}
		$formats = array( 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'j M Y H:i', 'j F Y H:i', 'j F Y' );
		foreach ( $formats as $format ) {
			$dt     = date_create_immutable_from_format( '!' . $format, $value, wp_timezone() );
			$errors = date_get_last_errors();
			if ( ! $dt instanceof DateTimeImmutable ) {
				continue;
			}
			if ( is_array( $errors ) && ( $errors['warning_count'] > 0 || $errors['error_count'] > 0 ) ) {
				continue;
			}
			return $dt->format( 'Y-m-d H:i:s' );
		}
		$dt = date_create_immutable( $value, wp_timezone() );
		return $dt instanceof DateTimeImmutable ? $dt->format( 'Y-m-d H:i:s' ) : '';
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 */
	private function buyers_fee( array $listing ): string {
		if ( empty( $listing['saleFeePayableByBuyer'] ) ) {
			return '';
		}
		$fee = trim( (string) ( $listing['saleFee'] ?? '' ) );
		if ( '' === $fee ) {
			return '';
		}
		if ( is_numeric( $fee ) ) {
			return '£' . number_format_i18n( (float) $fee );
		}
		return sanitize_text_field( $fee );
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 * @param array<string,string> $details Parsed additional details.
	 */
	private function legal_pack( array $listing, array $details ): string {
		if ( '' !== $details['legal_pack'] ) {
			return $details['legal_pack'];
		}
		foreach ( (array) ( $listing['brochures'] ?? array() ) as $brochure ) {
			if ( ! is_array( $brochure ) ) {
				continue;
			}
			$name = strtolower( (string) ( $brochure['name'] ?? '' ) );
			$url  = esc_url_raw( (string) ( $brochure['url'] ?? '' ) );
			if ( '' !== $url && false !== strpos( $name, 'legal' ) ) {
				return $url;
			}
		}
		return '';
	}

	/**
	 * Keep only lines the location template can render: Type | Place | Distance.
	 */
	private function nearby( string $text ): string {
		$keep = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			$bits = array_map( 'trim', explode( '|', (string) $line ) );
			if ( count( $bits ) >= 3 && '' !== $bits[0] && '' !== $bits[1] && '' !== $bits[2] ) {
				$keep[] = sanitize_text_field( $bits[0] . ' | ' . $bits[1] . ' | ' . $bits[2] );
			}
		}
		return implode( "\n", $keep );
	}

	/**
	 * Labels Apex27 may put in additionalDetails. Unknown labels are ignored.
	 *
	 * @param array<string,mixed> $listing Listing payload.
	 * @return array<string,string>
	 */
	private function details( array $listing ): array {
		$found = array(
			'auction_date' => '',
			'deposit'      => '',
			'completion'   => '',
			'occupancy'    => '',
			'epc'          => '',
			'sale_method'  => '',
			'nearby'       => '',
			'legal_pack'   => '',
			'lot_number'   => '',
		);
		foreach ( (array) ( $listing['additionalDetails'] ?? array() ) as $detail ) {
			if ( ! is_array( $detail ) ) {
				continue;
			}
			$label = strtolower( trim( (string) ( $detail['label'] ?? '' ) ) );
			$text  = trim( wp_strip_all_tags( (string) ( $detail['text'] ?? '' ) ) );
			if ( '' === $label || '' === $text ) {
				continue;
			}
			if ( false !== strpos( $label, 'auction' ) && false !== strpos( $label, 'date' ) ) {
				$found['auction_date'] = $this->parse_datetime( $text );
			} elseif ( preg_match( '/lot\s*(number|no)\b/', $label ) ) {
				$found['lot_number'] = sanitize_text_field( $text );
			} elseif ( false !== strpos( $label, 'deposit' ) ) {
				$found['deposit'] = sanitize_text_field( $text );
			} elseif ( false !== strpos( $label, 'completion' ) ) {
				$found['completion'] = sanitize_text_field( $text );
			} elseif ( false !== strpos( $label, 'occupan' ) || false !== strpos( $label, 'possession' ) ) {
				$found['occupancy'] = sanitize_text_field( $text );
			} elseif ( false !== strpos( $label, 'epc' ) ) {
				$found['epc'] = sanitize_text_field( $text );
			} elseif ( false !== strpos( $label, 'sale method' ) ) {
				$found['sale_method'] = sanitize_text_field( $text );
			} elseif ( false !== strpos( $label, 'nearby' ) ) {
				$found['nearby'] = $text;
			} elseif ( false !== strpos( $label, 'legal' ) ) {
				$found['legal_pack'] = esc_url_raw( $text );
			}
		}
		return $found;
	}

	/**
	 * @param array<string,mixed> $listing Listing payload.
	 * @param string[]            $keys    Media collection keys, in preference order.
	 * @return array<int,array{url:string,name:string}>
	 */
	private function media_list( array $listing, array $keys ): array {
		$items = array();
		$seen  = array();
		foreach ( $keys as $key ) {
			foreach ( (array) ( $listing[ $key ] ?? array() ) as $item ) {
				if ( is_string( $item ) ) {
					$url  = $item;
					$name = '';
				} elseif ( is_array( $item ) ) {
					$url  = (string) ( $item['url'] ?? '' );
					$name = (string) ( $item['name'] ?? '' );
				} else {
					continue;
				}
				$url = esc_url_raw( $url );
				if ( '' === $url || isset( $seen[ $url ] ) ) {
					continue;
				}
				$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
				if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
					continue;
				}
				$seen[ $url ] = true;
				$items[]      = array(
					'url'  => $url,
					'name' => sanitize_text_field( $name ),
				);
			}
		}
		return $items;
	}
}

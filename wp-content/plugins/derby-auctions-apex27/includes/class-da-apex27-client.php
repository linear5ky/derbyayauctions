<?php
/**
 * HTTP client for the Apex27 Portal API.
 *
 * @package DerbyAuctionsApex27
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads DA_APEX27_URL and DA_APEX27_KEY and calls the portal.
 */
class DA_Apex27_Client {

	/**
	 * Whether both wp-config constants are present.
	 */
	public function is_configured(): bool {
		return defined( 'DA_APEX27_URL' ) && '' !== trim( (string) DA_APEX27_URL )
			&& defined( 'DA_APEX27_KEY' ) && '' !== trim( (string) DA_APEX27_KEY );
	}

	/**
	 * Portal base, with /api appended when the constant is only the host.
	 */
	public function base_url(): string {
		if ( ! defined( 'DA_APEX27_URL' ) ) {
			return '';
		}
		$url = untrailingslashit( trim( (string) DA_APEX27_URL ) );
		if ( '' === $url ) {
			return '';
		}
		if ( '/api' !== substr( $url, -4 ) ) {
			$url .= '/api';
		}
		return $url;
	}

	/**
	 * GET a portal path. Query values are scalars. The key is added here and never returned.
	 *
	 * @param string               $path  Path beginning with /, for example /get-listings.
	 * @param array<string,scalar> $query Query arguments without the API key.
	 * @return array<string,mixed>|WP_Error
	 */
	public function get( string $path, array $query = array() ) {
		if ( ! $this->is_configured() ) {
			return new WP_Error(
				'da_apex27_config',
				__( 'DA_APEX27_URL and DA_APEX27_KEY are not set in wp-config.php.', 'derby-auctions-apex27' )
			);
		}

		$path           = '/' . ltrim( $path, '/' );
		$query['api_key'] = (string) DA_APEX27_KEY;
		$url            = add_query_arg( $query, $this->base_url() . $path );
		$response       = wp_remote_get(
			$url,
			array(
				'timeout'     => 30,
				'redirection' => 3,
				'headers'     => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'da_apex27_http',
				sprintf(
					/* translators: %s: transport error message */
					__( 'Could not reach Apex27: %s', 'derby-auctions-apex27' ),
					$response->get_error_message()
				)
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( 200 !== $code ) {
			return new WP_Error(
				'da_apex27_http',
				sprintf(
					/* translators: 1: HTTP status code, 2: API path */
					__( 'Apex27 returned HTTP %1$d for %2$s.', 'derby-auctions-apex27' ),
					$code,
					$path
				)
			);
		}

		$data = json_decode( $body, true );
		if ( ! is_array( $data ) ) {
			return new WP_Error(
				'da_apex27_json',
				sprintf(
					/* translators: %s: API path */
					__( 'Apex27 returned an unreadable response for %s.', 'derby-auctions-apex27' ),
					$path
				)
			);
		}

		if ( array_key_exists( 'success', $data ) && empty( $data['success'] ) ) {
			$message = isset( $data['message'] ) ? sanitize_text_field( (string) $data['message'] ) : '';
			if ( '' === $message ) {
				$message = __( 'Apex27 rejected the request.', 'derby-auctions-apex27' );
			}
			return new WP_Error( 'da_apex27_api', $message );
		}

		return $data;
	}
}

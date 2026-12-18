<?php
/**
 * @package   clicksyncr-for-drip
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

namespace ClickSyncr\Drip\API;

use ClickSyncr\Drip\Core\SubscriberStatus;
use ClickSyncr\Drip\Core\Val;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DripClient {

	private const API_BASE        = 'https://api.getdrip.com/v2';
	private const PAGE_SIZE       = 100;
	private const PAGE_MAX_ITER   = 10;
	private const RETRY_AFTER_CAP = 30;

	private const STANDARD_FIELDS = array(
		'first_name' => 'text',
		'last_name'  => 'text',
		'address1'   => 'text',
		'address2'   => 'text',
		'city'       => 'text',
		'state'      => 'text',
		'zip'        => 'text',
		'country'    => 'text',
		'phone'      => 'text',
		'time_zone'  => 'text',
	);

	private string $account_id = '';

	private string $api_key;
	public function __construct( string $api_key ) {
		$this->api_key = $api_key;
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function test(): array {
		$response = $this->get( '/accounts' );

		return array(
			'success' => $response['success'],
			'message' => $response['success']
				? __( 'Successfully connected to Drip', 'clicksyncr-for-drip' )
				: Val::str_or( $response['message'], __( 'Failed to connect to Drip', 'clicksyncr-for-drip' ) ),
			'data'    => $response['data'],
		);
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function get_groups(): array {
		$account_id = $this->account_id();
		if ( '' === $account_id ) {
			return array(
				'success' => false,
				'message' => __( 'Could not determine the Drip account for this API token', 'clicksyncr-for-drip' ),
				'data'    => array(),
			);
		}

		$rows = array();

		for ( $page = 1; $page <= self::PAGE_MAX_ITER; $page++ ) {
			$response = $this->get(
				'/' . rawurlencode( $account_id ) . '/campaigns?status=all&per_page=' . self::PAGE_SIZE . '&page=' . $page
			);
			if ( ! $response['success'] ) {
				return array(
					'success' => false,
					'message' => $response['message'],
					'data'    => array(),
				);
			}

			$campaigns = Val::arr( $response['data']['campaigns'] ?? null );
			foreach ( $campaigns as $campaign ) {
				$campaign = Val::arr( $campaign );
				$id       = Val::str( $campaign['id'] ?? '' );
				if ( '' === $id ) {
					continue;
				}
				$rows[] = array(
					'id'           => $id,
					'name'         => Val::str_or( Val::str( $campaign['name'] ?? '' ), $id ),
					'subscribers'  => Val::int( $campaign['active_subscriber_count'] ?? 0 ),
					'double_optin' => (bool) ( $campaign['double_optin'] ?? false ),
				);
			}

			$meta = Val::arr( $response['data']['meta'] ?? null );
			if ( $page >= max( 1, Val::int( $meta['total_pages'] ?? 1 ) ) ) {
				break;
			}
		}

		return array(
			'success' => true,
			'message' => '',
			'data'    => array( 'data' => $rows ),
		);
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function get_fields( string $group_id = '' ): array {
		unset( $group_id );

		$account_id = $this->account_id();
		if ( '' === $account_id ) {
			return array(
				'success' => false,
				'message' => __( 'Could not determine the Drip account for this API token', 'clicksyncr-for-drip' ),
				'data'    => array(),
			);
		}

		$response = $this->get( '/' . rawurlencode( $account_id ) . '/custom_field_identifiers' );
		if ( ! $response['success'] ) {
			return array(
				'success' => false,
				'message' => $response['message'],
				'data'    => array(),
			);
		}

		$rows = array();
		foreach ( self::STANDARD_FIELDS as $key => $type ) {
			$rows[] = array(
				'key'  => $key,
				'name' => $key,
				'type' => $type,
			);
		}

		foreach ( Val::arr( $response['data']['custom_field_identifiers'] ?? null ) as $identifier ) {
			$key = Val::str( $identifier );
			if ( '' === $key || isset( self::STANDARD_FIELDS[ $key ] ) || 'email' === strtolower( $key ) ) {
				continue;
			}
			$rows[] = array(
				'key'  => $key,
				'name' => $key,
				'type' => 'text',
			);
		}

		return array(
			'success' => true,
			'message' => '',
			'data'    => array( 'data' => $rows ),
		);
	}

	/**
	 * @param array<string,mixed>  $subscriber_data Keyed by field key, plus 'email'.
	 * @param array<string,string> $field_types     Key => type; display hints only.
	 * @return array<string,mixed>
	 */
	public function subscribe(
		string $group_id,
		array $subscriber_data,
		array $field_types = array(),
		?string $status = SubscriberStatus::Active
	): array {
		unset( $field_types );

		$email = sanitize_email( Val::str( $subscriber_data['email'] ?? '' ) );
		if ( '' === $email ) {
			return array(
				'success' => false,
				'message' => __( 'Email is required', 'clicksyncr-for-drip' ),
			);
		}

		if ( '' === $group_id ) {
			return array(
				'success' => false,
				'message' => __( 'No Drip campaign selected', 'clicksyncr-for-drip' ),
			);
		}

		if ( SubscriberStatus::Unconfirmed === $status ) {
			return array(
				'success' => true,
				'skipped' => true,
				'message' => '',
				'data'    => array( 'skipped_consent' => true ),
			);
		}

		$account_id = $this->account_id();
		if ( '' === $account_id ) {
			return array(
				'success' => false,
				'message' => __( 'Could not determine the Drip account for this API token', 'clicksyncr-for-drip' ),
			);
		}

		$subscriber = array( 'email' => $email );
		if ( SubscriberStatus::Active === $status ) {
			$subscriber['double_optin'] = false;
		}

		$custom_fields = array();
		foreach ( $subscriber_data as $key => $value ) {
			$key = (string) $key;
			if ( 'email' === $key ) {
				continue;
			}
			$value = sanitize_text_field( Val::flat( $value ) );
			if ( '' === $value ) {
				continue;
			}
			if ( isset( self::STANDARD_FIELDS[ $key ] ) ) {
				$subscriber[ $key ] = $value;
			} else {
				$custom_fields[ $key ] = $value;
			}
		}
		if ( array() !== $custom_fields ) {
			$subscriber['custom_fields'] = $custom_fields;
		}

		$profile = $this->request(
			'POST',
			'/' . rawurlencode( $account_id ) . '/subscribers',
			array( 'subscribers' => array( $subscriber ) )
		);
		if ( ! $profile['success'] ) {
			return $profile;
		}

		$enrollment = array_intersect_key(
			$subscriber,
			array(
				'email'        => true,
				'double_optin' => true,
			)
		);
		$result = $this->request(
			'POST',
			'/' . rawurlencode( $account_id ) . '/campaigns/' . rawurlencode( $group_id ) . '/subscribers',
			array( 'subscribers' => array( $enrollment ) )
		);

		if ( ! $result['success'] && ! self::already_enrolled( $result ) ) {
			return $result;
		}

		$first = $result['success']
			? Val::arr( Val::arr( $result['data']['subscribers'] ?? null )[0] ?? null )
			: Val::arr( Val::arr( $profile['data']['subscribers'] ?? null )[0] ?? null );

		return array(
			'success' => true,
			'message' => '',
			'data'    => array(
				'contact_id' => Val::str( $first['id'] ?? '' ),
				'list_id'    => $group_id,
			),
		);
	}

	/**
	 * @param array{success:bool,message:string,data:array<mixed>} $result Enrolment response.
	 */
	private static function already_enrolled( array $result ): bool {
		$data = Val::arr( $result['data'] );

		return 'uniqueness_error' === Val::str( $data['error_code'] ?? '' ) && 'email' === Val::str( $data['error_attribute'] ?? '' );
	}

	private function account_id(): string {
		if ( '' !== $this->account_id ) {
			return $this->account_id;
		}

		$response = $this->get( '/accounts' );
		if ( ! $response['success'] ) {
			return '';
		}

		$first            = Val::arr( Val::arr( $response['data']['accounts'] ?? null )[0] ?? null );
		$this->account_id = Val::str( $first['id'] ?? '' );

		return $this->account_id;
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function get( string $endpoint ): array {
		return $this->request( 'GET', $endpoint );
	}

	/**
	 * @param array<string,mixed> $data
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function request( string $method, string $endpoint, array $data = array() ): array {
		$args = array(
			'method'     => $method,
			'headers'    => array(
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP basic auth, not obfuscation.
				'Authorization' => 'Basic ' . base64_encode( $this->api_key . ':' ),
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			),
			'timeout'    => 30,
			'user-agent' => 'ClickSyncr-Drip/' . SYNCR_DR_VER . ' (WordPress)',
		);

		if ( array() !== $data && in_array( $method, array( 'POST', 'PUT' ), true ) ) {
			$body = wp_json_encode( $data );
			if ( ! is_string( $body ) ) {
				return array(
					'success' => false,
					'message' => __( 'Failed to encode request', 'clicksyncr-for-drip' ),
					'data'    => array(),
				);
			}
			$args['body'] = $body;
		}

		$response = wp_remote_request( self::API_BASE . $endpoint, $args );

		if ( ! is_wp_error( $response ) && 429 === wp_remote_retrieve_response_code( $response ) ) {
			$retry_after = Val::int( wp_remote_retrieve_header( $response, 'retry-after' ) );
			if ( $retry_after > 0 && $retry_after <= self::RETRY_AFTER_CAP ) {
				sleep( $retry_after );
				$response = wp_remote_request( self::API_BASE . $endpoint, $args );
			}
		}

		return $this->parse_response( $response );
	}

	/**
	 * @param array<mixed>|\WP_Error $response
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function parse_response( $response ): array {
		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
				'data'    => array(),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		/**
		 * @var array<array-key,mixed> $decoded
		 */
		$decoded = json_decode( $body, true );
		$decoded = is_array( $decoded ) ? $decoded : array();

		$errors = Val::arr( $decoded['errors'] ?? null );
		if ( array() !== $errors ) {
			$first = Val::arr( $errors[0] ?? null );

			return array(
				'success' => false,
				'message' => Val::str_or(
					Val::str( $first['message'] ?? '' ),
					__( 'Drip rejected the request', 'clicksyncr-for-drip' )
				),
				'data'    => array(
					'error_code'      => Val::str( $first['code'] ?? '' ),
					'error_attribute' => Val::str( $first['attribute'] ?? '' ),
				),
			);
		}

		if ( $code < 200 || $code >= 300 ) {
			return array(
				'success' => false,
				'message' => sprintf(
					/* translators: %d: HTTP status code. */
					__( 'Drip returned HTTP %d', 'clicksyncr-for-drip' ),
					$code
				),
				'data'    => array(),
			);
		}

		return array(
			'success' => true,
			'message' => '',
			'data'    => $decoded,
		);
	}
}

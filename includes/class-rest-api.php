<?php
/**
 * Custom REST API Endpoints for WP Service Demo.
 *
 * @package WP_Service_Demo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPSD_REST_API {

	/**
	 * REST API namespace.
	 *
	 * @var string
	 */
	const NAMESPACE = 'demo/v1';

	/**
	 * Maximum allowed requests per IP within the rate limit window.
	 *
	 * @var int
	 */
	const RATE_LIMIT_MAX = 5;

	/**
	 * Rate limit window in seconds (10 minutes).
	 *
	 * @var int
	 */
	const RATE_LIMIT_WINDOW = 600;

	/**
	 * Register REST API routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/services',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_services' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'category' => array(
						'required'          => false,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/requests',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'create_request' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'full_name'  => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'email'      => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_email',
					),
					'service_id' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Handle GET /demo/v1/services.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_services( WP_REST_Request $request ) {
		$services = WPSD_Database::get_services();

		if ( is_wp_error( $services ) ) {
			return $services;
		}

		$category = (string) $request->get_param( 'category' );
		$category = trim( $category );

		if ( '' !== $category && 'all' !== strtolower( $category ) ) {
			$services = array_values(
				array_filter(
					$services,
					static function ( $service ) use ( $category ) {
						return isset( $service['category'] ) && strcasecmp( $service['category'], $category ) === 0;
					}
				)
			);
		}

		return new WP_REST_Response(
			array(
				'success'  => true,
				'services' => $services,
			),
			200
		);
	}

	/**
	 * Handle POST /demo/v1/requests.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create_request( WP_REST_Request $request ) {
		// 1. Rate limiting: max 5 requests per 10 minutes per IP (every attempt counts).
		$ip_hash       = self::get_client_ip_hash();
		$transient_key = 'wpsd_rl_' . $ip_hash;
		$now           = time();
		$bucket        = get_transient( $transient_key );

		if ( ! is_array( $bucket ) || ! isset( $bucket['count'], $bucket['start'] ) || ( $now - (int) $bucket['start'] ) >= self::RATE_LIMIT_WINDOW ) {
			$bucket = array(
				'count' => 0,
				'start' => $now,
			);
		}

		$retry_after = max( 1, (int) $bucket['start'] + self::RATE_LIMIT_WINDOW - $now );

		if ( (int) $bucket['count'] >= self::RATE_LIMIT_MAX ) {
			$response = new WP_REST_Response(
				array(
					'code'    => 'wpsd_rate_limit_exceeded',
					'message' => __( 'تعداد درخواست‌های شما بیش از حد مجاز است. لطفاً ۱۰ دقیقه دیگر دوباره تلاش کنید.', 'wp-service-demo' ),
					'data'    => array( 'status' => 429 ),
				),
				429
			);
			$response->header( 'Retry-After', (string) $retry_after );
			return $response;
		}

		$bucket['count']++;
		set_transient( $transient_key, $bucket, $retry_after );

		// 2. Honeypot check: bots fill hidden fields. Pretend success so they don't adapt.
		$honeypot = sanitize_text_field( wp_unslash( (string) $request->get_param( 'wpsd_hp_check' ) ) );
		if ( '' !== trim( $honeypot ) ) {
			return new WP_REST_Response(
				array(
					'success' => true,
					'message' => __( 'درخواست مشاوره شما با موفقیت ثبت شد.', 'wp-service-demo' ),
				),
				201
			);
		}

		// 3. Validate and sanitize input fields.
		$full_name  = trim( (string) $request->get_param( 'full_name' ) );
		$email      = trim( (string) $request->get_param( 'email' ) );
		$service_id = trim( (string) $request->get_param( 'service_id' ) );

		if ( '' === $full_name || mb_strlen( $full_name ) < 2 ) {
			return new WP_Error(
				'wpsd_invalid_name',
				__( 'لطفاً نام و نام خانوادگی معتبر وارد کنید.', 'wp-service-demo' ),
				array( 'status' => 400 )
			);
		}

		if ( mb_strlen( $full_name ) > 150 ) {
			return new WP_Error(
				'wpsd_name_too_long',
				__( 'نام واردشده طولانی‌تر از حد مجاز است.', 'wp-service-demo' ),
				array( 'status' => 400 )
			);
		}

		if ( '' === $email || ! is_email( $email ) ) {
			return new WP_Error(
				'wpsd_invalid_email',
				__( 'لطفاً یک نشانی ایمیل معتبر وارد کنید.', 'wp-service-demo' ),
				array( 'status' => 400 )
			);
		}

		if ( strlen( $email ) > 190 ) {
			return new WP_Error(
				'wpsd_email_too_long',
				__( 'نشانی ایمیل طولانی‌تر از حد مجاز است.', 'wp-service-demo' ),
				array( 'status' => 400 )
			);
		}

		$service = WPSD_Database::get_service_by_id( $service_id );
		if ( null === $service ) {
			return new WP_Error(
				'wpsd_invalid_service',
				__( 'سرویس انتخاب‌شده معتبر نیست.', 'wp-service-demo' ),
				array( 'status' => 400 )
			);
		}

		// 4. Insert into custom table.
		$inserted_id = WPSD_Database::insert_request(
			array(
				'full_name'     => $full_name,
				'email'         => $email,
				'service_id'    => $service['id'],
				'service_title' => $service['title'],
				'ip_hash'       => $ip_hash,
			)
		);

		if ( is_wp_error( $inserted_id ) ) {
			return $inserted_id;
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'درخواست مشاوره شما با موفقیت ثبت شد.', 'wp-service-demo' ),
				'data'    => array(
					'id'            => $inserted_id,
					'full_name'     => $full_name,
					'email'         => $email,
					'service_id'    => $service['id'],
					'service_title' => $service['title'],
				),
			),
			201
		);
	}

	/**
	 * Hash client IP address for privacy-safe rate limiting.
	 *
	 * @return string
	 */
	private static function get_client_ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';

		/**
		 * Opt-in list of trusted proxy headers (e.g. array( 'HTTP_CF_CONNECTING_IP' )).
		 * Empty by default, because these headers can be spoofed when no proxy is in front.
		 */
		$proxy_headers = (array) apply_filters( 'wpsd_trusted_proxy_headers', array() );

		foreach ( $proxy_headers as $header ) {
			if ( empty( $_SERVER[ $header ] ) ) {
				continue;
			}
			$parts     = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) );
			$candidate = trim( $parts[0] );
			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				$ip = $candidate;
				break;
			}
		}

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$ip = '0.0.0.0';
		}

		return hash( 'sha256', $ip . wp_salt( 'auth' ) );
	}
}

<?php
/**
 * Database and Data Access Layer for WP Service Demo.
 *
 * @package WP_Service_Demo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPSD_Database {

	/**
	 * Get custom requests table name with WordPress prefix.
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'service_demo_requests';
	}

	/**
	 * Create or update the custom requests table on plugin activation.
	 *
	 * @return void
	 */
	public static function create_table() {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			full_name varchar(150) NOT NULL,
			email varchar(190) NOT NULL,
			service_id varchar(100) NOT NULL,
			service_title varchar(150) NOT NULL,
			ip_hash varchar(64) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY service_id (service_id),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Load services list from local JSON file.
	 *
	 * @return array<int, array<string, string>>|WP_Error
	 */
	public static function get_services() {
		$json_path = WPSD_PLUGIN_DIR . 'data/services.json';

		if ( ! file_exists( $json_path ) || ! is_readable( $json_path ) ) {
			return new WP_Error(
				'wpsd_missing_data',
				__( 'فایل اطلاعات سرویس‌ها یافت نشد.', 'wp-service-demo' ),
				array( 'status' => 500 )
			);
		}

		$raw_content = file_get_contents( $json_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$services    = json_decode( $raw_content, true );

		if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $services ) ) {
			return new WP_Error(
				'wpsd_invalid_data',
				__( 'ساختار فایل اطلاعات سرویس‌ها نامعتبر است.', 'wp-service-demo' ),
				array( 'status' => 500 )
			);
		}

		return $services;
	}

	/**
	 * Find a single valid service by its ID.
	 *
	 * @param string $service_id Service identifier.
	 * @return array<string, string>|null
	 */
	public static function get_service_by_id( $service_id ) {
		$services = self::get_services();

		if ( is_wp_error( $services ) ) {
			return null;
		}

		foreach ( $services as $service ) {
			if ( isset( $service['id'] ) && $service['id'] === $service_id ) {
				return $service;
			}
		}

		return null;
	}

	/**
	 * Insert a new consultation request into the custom table.
	 *
	 * @param array<string, string> $data Sanitized request fields.
	 * @return int|WP_Error Inserted row ID or WP_Error on failure.
	 */
	public static function insert_request( $data ) {
		global $wpdb;

		$table_name = self::get_table_name();

		$inserted = $wpdb->insert(
			$table_name,
			array(
				'full_name'     => $data['full_name'],
				'email'         => $data['email'],
				'service_id'    => $data['service_id'],
				'service_title' => $data['service_title'],
				'ip_hash'       => $data['ip_hash'],
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error(
				'wpsd_db_insert_error',
				__( 'خطا در ذخیره‌سازی درخواست در پایگاه داده.', 'wp-service-demo' ),
				array( 'status' => 500 )
			);
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Retrieve saved consultation requests ordered by newest first.
	 *
	 * @param int $limit  Maximum rows to fetch.
	 * @param int $offset Offset for pagination.
	 * @return array<int, object>
	 */
	public static function get_requests( $limit = 50, $offset = 0 ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$limit      = max( 1, absint( $limit ) );
		$offset     = max( 0, absint( $offset ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, full_name, email, service_id, service_title, created_at FROM {$table_name} ORDER BY id DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$limit,
				$offset
			)
		);
	}

	/**
	 * Count total saved consultation requests.
	 *
	 * @return int
	 */
	public static function count_requests() {
		global $wpdb;

		$table_name = self::get_table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Delete a single request by ID.
	 *
	 * @param int $id Request ID.
	 * @return bool
	 */
	public static function delete_request( $id ) {
		global $wpdb;

		$id = absint( $id );
		if ( $id <= 0 ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete(
			self::get_table_name(),
			array( 'id' => $id ),
			array( '%d' )
		);

		return false !== $deleted;
	}
}
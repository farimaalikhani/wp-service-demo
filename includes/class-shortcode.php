<?php
/**
 * Shortcode and Frontend Asset Loader for WP Service Demo.
 *
 * @package WP_Service_Demo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPSD_Shortcode {

	/**
	 * Register shortcode tag.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'wp_service_demo', array( __CLASS__, 'render' ) );
	}

	/**
	 * Enqueue frontend CSS and JS only when shortcode is rendered.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		wp_enqueue_style(
			'wpsd-frontend',
			WPSD_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			WPSD_VERSION
		);

		wp_enqueue_script(
			'wpsd-frontend',
			WPSD_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			WPSD_VERSION,
			true
		);

		wp_localize_script(
			'wpsd-frontend',
			'wpsdConfig',
			array(
				'restUrl' => esc_url_raw( rest_url( WPSD_REST_API::NAMESPACE ) ),
				'i18n'    => array(
					'loadingServices' => __( 'در حال دریافت فهرست سرویس‌ها...', 'wp-service-demo' ),
					'loadError'       => __( 'خطا در دریافت اطلاعات سرویس‌ها. لطفاً صفحه را رفرش کنید.', 'wp-service-demo' ),
					'noServices'      => __( 'سرویسی در این دسته‌بندی یافت نشد.', 'wp-service-demo' ),
					'submitting'      => __( 'در حال ثبت درخواست...', 'wp-service-demo' ),
					'requestButton'   => __( 'درخواست مشاوره', 'wp-service-demo' ),
					'categoryLabel'   => __( 'دسته‌بندی:', 'wp-service-demo' ),
					'priceLabel'      => __( 'قیمت فرضی:', 'wp-service-demo' ),
				),
			)
		);
	}

	/**
	 * Extract unique non-empty categories from services data.
	 *
	 * @return array<int, string>
	 */
	private static function get_available_categories() {
		$services = WPSD_Database::get_services();

		if ( is_wp_error( $services ) || ! is_array( $services ) ) {
			return array();
		}

		$categories = array();

		foreach ( $services as $service ) {
			if ( isset( $service['category'] ) && is_string( $service['category'] ) ) {
				$cat = trim( $service['category'] );
				if ( '' !== $cat ) {
					$categories[] = $cat;
				}
			}
		}

		return array_values( array_unique( $categories ) );
	}

	/**
	 * Render shortcode markup.
	 *
	 * @return string
	 */
	public static function render() {
		self::enqueue_assets();
		$categories = self::get_available_categories();

		ob_start();
		?>
		<div class="wpsd-app" id="wpsd-app" dir="rtl">
			<div class="wpsd-toolbar">
				<div class="wpsd-filters" role="group" aria-label="<?php esc_attr_e( 'فیلتر سرویس‌ها بر اساس دسته‌بندی', 'wp-service-demo' ); ?>">
					<button type="button" class="wpsd-filter-btn is-active" data-category="all">
						<?php esc_html_e( 'همه سرویس‌ها', 'wp-service-demo' ); ?>
					</button>
					<?php foreach ( $categories as $category ) : ?>
						<button type="button" class="wpsd-filter-btn" data-category="<?php echo esc_attr( $category ); ?>">
							<?php echo esc_html( $category ); ?>
						</button>
					<?php endforeach; ?>
					<?php
					/*
					 *
					 * <button type="button" class="wpsd-filter-btn" data-category="VPS">
					 *     <?php esc_html_e( 'VPS', 'wp-service-demo' ); ?>
					 * </button>
					 * <button type="button" class="wpsd-filter-btn" data-category="Dedicated">
					 *     <?php esc_html_e( 'Dedicated', 'wp-service-demo' ); ?>
					 * </button>
					 */
					?>
				</div>
			</div>

			<div class="wpsd-status" id="wpsd-services-status" role="status" aria-live="polite"></div>
			<div class="wpsd-services-grid" id="wpsd-services-grid"></div>

			<div class="wpsd-modal-backdrop" id="wpsd-modal" hidden aria-hidden="true">
				<div class="wpsd-modal-card" role="dialog" aria-modal="true" aria-labelledby="wpsd-modal-title">
					<button type="button" class="wpsd-modal-close" id="wpsd-modal-close" aria-label="<?php esc_attr_e( 'بستن پنجره', 'wp-service-demo' ); ?>">
						&times;
					</button>

					<h3 class="wpsd-modal-title" id="wpsd-modal-title">
						<?php esc_html_e( 'ثبت درخواست مشاوره', 'wp-service-demo' ); ?>
					</h3>

					<form id="wpsd-request-form" class="wpsd-form" novalidate>
						<input type="hidden" id="wpsd-service-id" name="service_id" value="" />

						<div class="wpsd-field">
							<label for="wpsd-selected-service"><?php esc_html_e( 'سرویس انتخاب‌شده', 'wp-service-demo' ); ?></label>
							<input type="text" id="wpsd-selected-service" name="service_title" readonly />
						</div>

						<div class="wpsd-field">
							<label for="wpsd-full-name"><?php esc_html_e( 'نام و نام خانوادگی', 'wp-service-demo' ); ?></label>
							<input type="text" id="wpsd-full-name" name="full_name" required placeholder="" />
						</div>

						<div class="wpsd-field">
							<label for="wpsd-email"><?php esc_html_e( 'ایمیل', 'wp-service-demo' ); ?></label>
							<input type="email" id="wpsd-email" name="email" required placeholder="example@gmail.com" />
						</div>

						<!-- Honeypot field: hidden from human users, traps simple bots -->
						<div class="wpsd-hp-field" aria-hidden="true" style="position:absolute;left:-9999px;opacity:0;pointer-events:none;">
							<label for="wpsd-website"><?php esc_html_e( 'وب‌سایت', 'wp-service-demo' ); ?></label>
							<input type="text" id="wpsd-website" name="wpsd_hp_check" tabindex="-1" autocomplete="new-password" value="" />
						</div>

						<div class="wpsd-form-feedback" id="wpsd-form-feedback" role="alert" aria-live="polite"></div>

						<div class="wpsd-form-actions">
							<button type="submit" class="wpsd-submit-btn" id="wpsd-submit-btn">
								<?php esc_html_e( 'ارسال درخواست', 'wp-service-demo' ); ?>
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
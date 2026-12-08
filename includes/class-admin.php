<?php
/**
 * Admin Dashboard Page for WP Service Demo.
 *
 * @package WP_Service_Demo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'WPSD_Admin' ) ) {
	return;
}

class WPSD_Admin {

	/**
	 * Menu slug.
	 *
	 * @var string
	 */
	const MENU_SLUG = 'wpsd-requests';

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_wpsd_delete_request', array( __CLASS__, 'handle_delete' ) );
	}

	/**
	 * Register admin menu page.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'درخواست‌های مشاوره', 'wp-service-demo' ),
			__( 'درخواست‌های سرویس', 'wp-service-demo' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-email-alt',
			26
		);
	}

	/**
	 * Handle request deletion securely via admin-post.php.
	 *
	 * @return void
	 */
	public static function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'شما اجازه انجام این عملیات را ندارید.', 'wp-service-demo' ) );
		}

		$request_id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;

		check_admin_referer( 'wpsd_delete_request_' . $request_id );

		$deleted = WPSD_Database::delete_request( $request_id );

		$redirect_url = add_query_arg(
			array(
				'page'    => self::MENU_SLUG,
				'deleted' => $deleted ? '1' : '0',
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Render admin requests page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$per_page    = 15;
		$paged       = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$offset      = ( $paged - 1 ) * $per_page;
		$total_items = WPSD_Database::count_requests();
		$total_pages = max( 1, (int) ceil( $total_items / $per_page ) );
		$requests    = WPSD_Database::get_requests( $per_page, $offset );

		$deleted_notice = isset( $_GET['deleted'] ) ? sanitize_text_field( wp_unslash( $_GET['deleted'] ) ) : '';
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'درخواست‌های مشاوره سرویس‌ها', 'wp-service-demo' ); ?></h1>
			<hr class="wp-header-end">

			<?php if ( '1' === $deleted_notice ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'درخواست مورد نظر با موفقیت حذف شد.', 'wp-service-demo' ); ?></p>
				</div>
			<?php elseif ( '0' === $deleted_notice ) : ?>
				<div class="notice notice-error is-dismissible">
					<p><?php esc_html_e( 'خطا در حذف درخواست.', 'wp-service-demo' ); ?></p>
				</div>
			<?php endif; ?>

			<p>
				<?php
				printf(
					/* translators: %d: total number of requests */
					esc_html__( 'تعداد کل درخواست‌های ثبت‌شده: %d', 'wp-service-demo' ),
					(int) $total_items
				);
				?>
			</p>

			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<th scope="col" style="width: 60px;"><?php esc_html_e( 'شناسه', 'wp-service-demo' ); ?></th>
						<th scope="col"><?php esc_html_e( 'نام و نام خانوادگی', 'wp-service-demo' ); ?></th>
						<th scope="col"><?php esc_html_e( 'ایمیل', 'wp-service-demo' ); ?></th>
						<th scope="col"><?php esc_html_e( 'سرویس انتخاب‌شده', 'wp-service-demo' ); ?></th>
						<th scope="col"><?php esc_html_e( 'تاریخ ثبت', 'wp-service-demo' ); ?></th>
						<th scope="col" style="width: 100px;"><?php esc_html_e( 'عملیات', 'wp-service-demo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $requests ) ) : ?>
						<tr>
							<td colspan="6"><?php esc_html_e( 'هنوز هیچ درخواستی ثبت نشده است.', 'wp-service-demo' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $requests as $item ) : ?>
							<tr>
								<td><?php echo (int) $item->id; ?></td>
								<td><strong><?php echo esc_html( $item->full_name ); ?></strong></td>
								<td>
									<a href="<?php echo esc_url( 'mailto:' . $item->email ); ?>">
										<?php echo esc_html( $item->email ); ?>
									</a>
								</td>
								<td>
									<?php echo esc_html( $item->service_title ); ?>
									<br>
									<small style="color: #646970;"><?php echo esc_html( $item->service_id ); ?></small>
								</td>
								<td><?php echo esc_html( $item->created_at ); ?></td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'آیا از حذف این درخواست مطمئن هستید؟', 'wp-service-demo' ) ); ?>');">
										<input type="hidden" name="action" value="wpsd_delete_request" />
										<input type="hidden" name="request_id" value="<?php echo (int) $item->id; ?>" />
										<?php wp_nonce_field( 'wpsd_delete_request_' . (int) $item->id ); ?>
										<button type="submit" class="button button-small button-link-delete">
											<?php esc_html_e( 'حذف', 'wp-service-demo' ); ?>
										</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<?php if ( $total_pages > 1 ) : ?>
				<div class="tablenav bottom">
					<div class="tablenav-pages">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%' ),
									'format'    => '',
									'prev_text' => __( '&laquo; قبلی', 'wp-service-demo' ),
									'next_text' => __( 'بعدی &raquo;', 'wp-service-demo' ),
									'total'     => $total_pages,
									'current'   => $paged,
								)
							)
						);
						?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
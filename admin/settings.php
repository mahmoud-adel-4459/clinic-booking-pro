<?php
if (!defined('ABSPATH')) exit;

define('CBP_OPTION_ACCOUNT_PAGE', 'cbp_account_page_id');
define('CBP_OPTION_BOOKING_PAGE', 'cbp_booking_page_id');
define('CBP_OPTION_MY_BOOKINGS_PAGE', 'cbp_my_bookings_page_id');

function cbp_settings_page() {
    if (!current_user_can('manage_options')) return;

    if (isset($_POST['cbp_settings_nonce']) && wp_verify_nonce($_POST['cbp_settings_nonce'], 'cbp_save_settings')) {
        $account = isset($_POST[CBP_OPTION_ACCOUNT_PAGE]) ? intval($_POST[CBP_OPTION_ACCOUNT_PAGE]) : 0;
        $booking = isset($_POST[CBP_OPTION_BOOKING_PAGE]) ? intval($_POST[CBP_OPTION_BOOKING_PAGE]) : 0;
        $my_bookings = isset($_POST[CBP_OPTION_MY_BOOKINGS_PAGE]) ? intval($_POST[CBP_OPTION_MY_BOOKINGS_PAGE]) : 0;
        update_option(CBP_OPTION_ACCOUNT_PAGE, $account);
        update_option(CBP_OPTION_BOOKING_PAGE, $booking);
        update_option(CBP_OPTION_MY_BOOKINGS_PAGE, $my_bookings);
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('تم حفظ الإعدادات.', 'clinic-booking-pro') . '</p></div>';
    }

    $account_id = get_option(CBP_OPTION_ACCOUNT_PAGE, 0);
    $booking_id = get_option(CBP_OPTION_BOOKING_PAGE, 0);
    $my_bookings_id = get_option(CBP_OPTION_MY_BOOKINGS_PAGE, 0);

    $pages = get_pages(['sort_column' => 'post_title', 'post_status' => 'publish']);
    ?>
    <div class="wrap" style="max-width: 640px;">
        <h1><?php esc_html_e('إعدادات حجز المواعيد', 'clinic-booking-pro'); ?></h1>
        <p><?php esc_html_e('حدد الصفحات التي تحتوي على الشورتكودات. تُستخدم هذه الروابط في رسائل «تسجيل/دخول» و«حجوزاتي» وغيرها.', 'clinic-booking-pro'); ?></p>

        <form method="post" action="">
            <?php wp_nonce_field('cbp_save_settings', 'cbp_settings_nonce'); ?>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="<?php echo esc_attr(CBP_OPTION_ACCOUNT_PAGE); ?>"><?php esc_html_e('صفحة الحساب (تسجيل / دخول)', 'clinic-booking-pro'); ?></label>
                    </th>
                    <td>
                        <select name="<?php echo esc_attr(CBP_OPTION_ACCOUNT_PAGE); ?>" id="<?php echo esc_attr(CBP_OPTION_ACCOUNT_PAGE); ?>">
                            <option value="0">— <?php esc_html_e('اختر الصفحة', 'clinic-booking-pro'); ?> —</option>
                            <?php foreach ($pages as $p) : ?>
                                <option value="<?php echo esc_attr($p->ID); ?>" <?php selected($account_id, $p->ID); ?>><?php echo esc_html($p->post_title); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('يجب أن تحتوي الصفحة على الشورتكود [cbp_account]', 'clinic-booking-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="<?php echo esc_attr(CBP_OPTION_BOOKING_PAGE); ?>"><?php esc_html_e('صفحة حجز الموعد', 'clinic-booking-pro'); ?></label>
                    </th>
                    <td>
                        <select name="<?php echo esc_attr(CBP_OPTION_BOOKING_PAGE); ?>" id="<?php echo esc_attr(CBP_OPTION_BOOKING_PAGE); ?>">
                            <option value="0">— <?php esc_html_e('اختر الصفحة', 'clinic-booking-pro'); ?> —</option>
                            <?php foreach ($pages as $p) : ?>
                                <option value="<?php echo esc_attr($p->ID); ?>" <?php selected($booking_id, $p->ID); ?>><?php echo esc_html($p->post_title); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('يجب أن تحتوي الصفحة على الشورتكود [clinic_booking]', 'clinic-booking-pro'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="<?php echo esc_attr(CBP_OPTION_MY_BOOKINGS_PAGE); ?>"><?php esc_html_e('صفحة حجوزاتي', 'clinic-booking-pro'); ?></label>
                    </th>
                    <td>
                        <select name="<?php echo esc_attr(CBP_OPTION_MY_BOOKINGS_PAGE); ?>" id="<?php echo esc_attr(CBP_OPTION_MY_BOOKINGS_PAGE); ?>">
                            <option value="0">— <?php esc_html_e('اختر الصفحة', 'clinic-booking-pro'); ?> —</option>
                            <?php foreach ($pages as $p) : ?>
                                <option value="<?php echo esc_attr($p->ID); ?>" <?php selected($my_bookings_id, $p->ID); ?>><?php echo esc_html($p->post_title); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('يجب أن تحتوي الصفحة على الشورتكود [cbp_my_bookings]', 'clinic-booking-pro'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" class="button button-primary"><?php esc_html_e('حفظ الإعدادات', 'clinic-booking-pro'); ?></button>
            </p>
        </form>

        <hr>
        <h2><?php esc_html_e('الشورتكودات', 'clinic-booking-pro'); ?></h2>
        <ul style="list-style: disc; margin-right: 1.5rem;">
            <li><code>[cbp_app]</code> — <?php esc_html_e('تطبيق كامل (هيدر + تسجيل/دخول + حجز + حجوزاتي + فوتر) — للموبايل', 'clinic-booking-pro'); ?></li>
            <li><code>[clinic_booking]</code> — <?php esc_html_e('نموذج حجز الموعد', 'clinic-booking-pro'); ?></li>
            <li><code>[cbp_account]</code> — <?php esc_html_e('تسجيل ودخول الحساب', 'clinic-booking-pro'); ?></li>
            <li><code>[cbp_my_bookings]</code> — <?php esc_html_e('عرض حجوزاتي', 'clinic-booking-pro'); ?></li>
        </ul>
    </div>
    <?php
}

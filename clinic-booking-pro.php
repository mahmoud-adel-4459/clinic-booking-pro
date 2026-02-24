<?php
/*
Plugin Name: Clinic Booking Pro
Plugin URI: https://www.qeematech.net/
Description: نظام حجز مواعيد العيادات — عيادات، مواعيد، أسعار (عادي/مستعجل)، تسجيل ودخول، حجوزاتي
Version: 1.0
Author: Mahmoud Diab
Author URI: https://github.com/mahmoud-adel-4459
Text Domain: clinic-booking-pro

Shortcodes:
  [cbp_app]          — تطبيق كامل (هيدر + تسجيل/دخول + حجز موعد + حجوزاتي + فوتر) للموبايل
  [clinic_booking]   — صفحة حجز موعد فقط
  [cbp_account]      — صفحة تسجيل / دخول الحساب
  [cbp_my_bookings]  — صفحة حجوزاتي (تتطلب دخول)
*/

if (!defined('ABSPATH')) exit;

define('CBP_PATH', plugin_dir_path(__FILE__));
define('CBP_URL', plugin_dir_url(__FILE__));

register_activation_hook(__FILE__, 'cbp_install');
function cbp_install(){
    require_once CBP_PATH.'install.php';
    update_option('cbp_db_version', 9);
}

add_action('init', 'cbp_maybe_upgrade');
function cbp_maybe_upgrade(){
    $v = (int) get_option('cbp_db_version', 0);
    if ($v >= 10) return;
    global $wpdb;
    if ($v < 5) {
        require_once CBP_PATH.'install.php';
        $t = $wpdb->prefix . 'cbp_clinics';
        $col = $wpdb->get_results("SHOW COLUMNS FROM `$t` LIKE 'notes'");
        if (empty($col)) {
            $wpdb->query("ALTER TABLE `$t` ADD COLUMN notes TEXT AFTER price_urgent_default");
        }
        update_option('cbp_db_version', 5);
    }
    if ($v < 6) {
        $t = $wpdb->prefix . 'cbp_clinics';
        $col = $wpdb->get_results("SHOW COLUMNS FROM `$t` LIKE 'max_bookings_per_day'");
        if (empty($col)) {
            $wpdb->query("ALTER TABLE `$t` ADD COLUMN max_bookings_per_day INT DEFAULT 0 AFTER notes");
        }
        update_option('cbp_db_version', 6);
    }
    if ($v < 7) {
        $t = $wpdb->prefix . 'cbp_clinics';
        $col = $wpdb->get_results("SHOW COLUMNS FROM `$t` LIKE 'working_dates'");
        if (empty($col)) {
            $wpdb->query("ALTER TABLE `$t` ADD COLUMN working_dates TEXT AFTER max_bookings_per_day");
        }
        update_option('cbp_db_version', 7);
    }
    if ($v < 8) {
        $t = $wpdb->prefix . 'cbp_slot_prices';
        $col = $wpdb->get_results("SHOW COLUMNS FROM `$t` LIKE 'capacity'");
        if (empty($col)) {
            $wpdb->query("ALTER TABLE `$t` ADD COLUMN capacity INT DEFAULT NULL AFTER price");
        }
        update_option('cbp_db_version', 8);
    }
    if ($v < 9) {
        $t = $wpdb->prefix . 'cbp_clinics';
        $col = $wpdb->get_results("SHOW COLUMNS FROM `$t` LIKE 'working_dates_capacity'");
        if (empty($col)) {
            $wpdb->query("ALTER TABLE `$t` ADD COLUMN working_dates_capacity TEXT AFTER working_dates");
        }
        update_option('cbp_db_version', 9);
    }
    if ($v < 10) {
        require_once CBP_PATH . 'install.php';
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$wpdb->prefix}cbp_patient_files (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) $charset;";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        update_option('cbp_db_version', 10);
    }
}

add_action('init', 'cbp_start_session', 1);
function cbp_start_session(){
    if (is_admin() && !wp_doing_ajax()) return;
    if (!session_id() && !headers_sent()) {
        @session_start();
    }
}

require_once CBP_PATH.'includes/slots.php';
require_once CBP_PATH.'admin/clinics.php';
require_once CBP_PATH.'admin/appointments.php';
require_once CBP_PATH.'admin/patient-files.php';
require_once CBP_PATH.'admin/settings.php';
require_once CBP_PATH.'frontend/booking-form.php';
require_once CBP_PATH.'frontend/account.php';
require_once CBP_PATH.'frontend/app.php';

add_action('admin_menu', 'cbp_admin_menu');
function cbp_admin_menu(){
    add_menu_page(__('Clinics', 'clinic-booking-pro'), __('Clinic Booking', 'clinic-booking-pro'), 'manage_options', 'cbp-clinics', 'cbp_clinics_page', 'dashicons-calendar-alt');
    add_submenu_page('cbp-clinics', __('العيادات', 'clinic-booking-pro'), __('العيادات', 'clinic-booking-pro'), 'manage_options', 'cbp-clinics', 'cbp_clinics_page');
    add_submenu_page('cbp-clinics', __('الحجوزات', 'clinic-booking-pro'), __('الحجوزات', 'clinic-booking-pro'), 'manage_options', 'cbp-appointments', 'cbp_appointments_page');
    add_submenu_page('cbp-clinics', __('ملفات التحليل', 'clinic-booking-pro'), __('ملفات التحليل', 'clinic-booking-pro'), 'manage_options', 'cbp-patient-files', 'cbp_patient_files_page');
    add_submenu_page('cbp-clinics', __('الإعدادات', 'clinic-booking-pro'), __('الإعدادات', 'clinic-booking-pro'), 'manage_options', 'cbp-settings', 'cbp_settings_page');
}

add_action('wp_dashboard_setup', 'cbp_dashboard_widget');
function cbp_dashboard_widget() {
    if (!current_user_can('manage_options')) return;
    wp_add_dashboard_widget('cbp_bookings_widget', __('حجوزات العيادة', 'clinic-booking-pro'), 'cbp_dashboard_widget_render');
}

function cbp_dashboard_widget_render() {
    global $wpdb;
    $rows = $wpdb->get_results(
        "SELECT a.id, a.booking_date, a.booking_time, a.status, c.name as clinic_name, p.name as patient_name, p.phone as patient_phone " .
        "FROM {$wpdb->prefix}cbp_appointments a " .
        "LEFT JOIN {$wpdb->prefix}cbp_clinics c ON c.id = a.clinic_id " .
        "LEFT JOIN {$wpdb->prefix}cbp_patients p ON p.id = a.patient_id " .
        "WHERE (a.status IS NULL OR a.status != 'cancelled') " .
        "ORDER BY a.booking_date DESC, a.booking_time DESC LIMIT 10"
    );
    $url = admin_url('admin.php?page=cbp-appointments');
    echo '<p><a href="' . esc_url($url) . '" class="button button-primary">عرض كل الحجوزات</a></p>';
    if (empty($rows)) {
        echo '<p>لا توجد حجوزات.</p>';
        return;
    }
    echo '<table class="widefat striped" style="margin-top:8px;"><thead><tr><th>التاريخ</th><th>الميعاد</th><th>العيادة</th><th>المريض</th><th>الحالة</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $st = ($r->status === 'confirmed') ? 'مؤكد' : 'في الانتظار';
        echo '<tr><td>' . esc_html($r->booking_date) . '</td><td>' . esc_html(date('H:i', strtotime($r->booking_time))) . '</td><td>' . esc_html($r->clinic_name ?: '-') . '</td><td>' . esc_html($r->patient_name ?: '-') . '</td><td>' . esc_html($st) . '</td></tr>';
    }
    echo '</tbody></table>';
}

add_action('admin_init', 'cbp_register_settings');
function cbp_register_settings(){
    register_setting('cbp_settings', CBP_OPTION_ACCOUNT_PAGE, ['type' => 'integer', 'default' => 0]);
    register_setting('cbp_settings', CBP_OPTION_BOOKING_PAGE, ['type' => 'integer', 'default' => 0]);
    register_setting('cbp_settings', CBP_OPTION_MY_BOOKINGS_PAGE, ['type' => 'integer', 'default' => 0]);
}

function cbp_get_account_page_url(){
    $id = get_option(CBP_OPTION_ACCOUNT_PAGE, 0);
    return $id ? get_permalink($id) : home_url('/');
}

function cbp_get_booking_page_url(){
    $id = get_option(CBP_OPTION_BOOKING_PAGE, 0);
    return $id ? get_permalink($id) : home_url('/');
}

function cbp_get_my_bookings_page_url(){
    $id = get_option(CBP_OPTION_MY_BOOKINGS_PAGE, 0);
    return $id ? get_permalink($id) : home_url('/');
}

add_shortcode('clinic_booking', 'cbp_booking_page');
add_shortcode('cbp_account', 'cbp_account_page');
add_shortcode('cbp_my_bookings', 'cbp_my_bookings_page');
add_shortcode('cbp_app', 'cbp_app_page');

add_action('wp_enqueue_scripts', 'cbp_scripts');

function cbp_enqueue_front_assets(){
    static $done = false;
    if ($done) return;
    $done = true;
    wp_enqueue_style('cbp-booking', CBP_URL . 'assets/css/booking.css', [], '1.0');
    wp_enqueue_script('cbp-booking', CBP_URL . 'assets/js/booking.js', ['jquery'], '1.0', true);
    wp_localize_script('cbp-booking', 'cbp_ajax', ['ajaxurl' => admin_url('admin-ajax.php')]);
}

function cbp_scripts(){
    global $post;
    if (is_a($post, 'WP_Post')) {
        $content = $post->post_content;
        if (has_shortcode($content, 'clinic_booking') || has_shortcode($content, 'cbp_account') || has_shortcode($content, 'cbp_my_bookings') || has_shortcode($content, 'cbp_app')) {
            cbp_enqueue_front_assets();
            return;
        }
    }
}

add_action('wp_ajax_cbp_get_dates','cbp_get_dates');
add_action('wp_ajax_nopriv_cbp_get_dates','cbp_get_dates');

add_action('wp_ajax_cbp_get_slots','cbp_get_slots');
add_action('wp_ajax_nopriv_cbp_get_slots','cbp_get_slots');

add_action('wp_ajax_cbp_save_booking','cbp_save_booking');
add_action('wp_ajax_nopriv_cbp_save_booking','cbp_save_booking');

add_action('wp_ajax_cbp_admin_get_slots','cbp_admin_get_slots');
add_action('wp_ajax_cbp_admin_get_suggested_slots','cbp_admin_get_suggested_slots');

add_action('wp_ajax_cbp_register','cbp_register');
add_action('wp_ajax_nopriv_cbp_register','cbp_register');
add_action('wp_ajax_cbp_login','cbp_login');
add_action('wp_ajax_nopriv_cbp_login','cbp_login');
add_action('wp_ajax_cbp_logout','cbp_logout');
add_action('wp_ajax_nopriv_cbp_logout','cbp_logout');
add_action('wp_ajax_cbp_cancel_booking','cbp_cancel_booking');
add_action('wp_ajax_nopriv_cbp_cancel_booking','cbp_cancel_booking');
add_action('wp_ajax_cbp_update_profile','cbp_update_profile');
    add_action('wp_ajax_nopriv_cbp_update_profile','cbp_update_profile');
    add_action('wp_ajax_cbp_upload_patient_file', 'cbp_upload_patient_file');
    add_action('wp_ajax_nopriv_cbp_upload_patient_file', 'cbp_upload_patient_file');
    add_action('wp_ajax_cbp_lookup_bookings','cbp_lookup_bookings');
    add_action('wp_ajax_nopriv_cbp_lookup_bookings','cbp_lookup_bookings');

function cbp_get_current_patient(){
    $id = isset($_SESSION['cbp_patient_id']) ? intval($_SESSION['cbp_patient_id']) : 0;
    if ($id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}cbp_patients WHERE id=%d", $id));
    }
    return null;
}

function cbp_get_dates(){
global $wpdb;
    $clinic_id = isset($_POST['clinic']) ? intval($_POST['clinic']) : 0;
    if (!$clinic_id) { echo json_encode([]); wp_die(); }
    $clinic = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}cbp_clinics WHERE id = %d", $clinic_id));
    if (!$clinic) { echo json_encode([]); wp_die(); }

    $available = [];
    $today = date('Y-m-d');
    $max_future = date('Y-m-d', strtotime('+60 days'));

    if (!empty($clinic->working_dates)) {
        $dates_raw = array_map('trim', preg_split('/[\s,،]+/', $clinic->working_dates));
        $has_times = !empty(cbp_generate_slot_times($clinic));
        foreach ($dates_raw as $d) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) continue;
            if ($d >= $today && $d <= $max_future) {
                $slots = cbp_generate_slots($clinic, $d);
                if (empty($slots) && $has_times) {
                    $slots = cbp_generate_slot_times($clinic);
                }
                if (!empty($slots)) $available[] = $d;
            }
        }
        sort($available);
    }

    if (empty($available)) {
        $working_days = $clinic->working_days ? explode(',', trim($clinic->working_days)) : [];
        $working_days = array_map('trim', $working_days);

        for ($i = 0; $i < 14; $i++) {
            $date = date('Y-m-d', strtotime("+$i days"));
            $slots = cbp_generate_slots($clinic, $date);
            if (!empty($slots)) {
                $available[] = $date;
            }
        }

        if (empty($available) && !empty($working_days)) {
            $day_map = ['sat'=>'sat','sun'=>'sun','mon'=>'mon','tue'=>'tue','wed'=>'wed','thu'=>'thu','fri'=>'fri'];
            for ($i = 0; $i < 14; $i++) {
                $date = date('Y-m-d', strtotime("+$i days"));
                $day_lower = strtolower(date('D', strtotime($date)));
                if (in_array($day_lower, $working_days)) {
                    $available[] = $date;
                }
            }
        }

        if (empty($available)) {
            for ($i = 0; $i < 14; $i++) {
                $available[] = date('Y-m-d', strtotime("+$i days"));
            }
        }
    }

    echo json_encode(array_values($available));
    wp_die();
}

function cbp_get_slots(){
    global $wpdb;

    $clinic_id = intval($_POST['clinic_id']);
    $date = sanitize_text_field($_POST['date']);
    if (!$clinic_id || !$date) { echo json_encode(['slots'=>[], 'remaining_for_day'=>null, 'max_per_day'=>0]); wp_die(); }

    $clinic = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}cbp_clinics WHERE id=%d", $clinic_id));
    if (!$clinic) { echo json_encode(['slots'=>[], 'remaining_for_day'=>null, 'max_per_day'=>0]); wp_die(); }

    $raw = cbp_generate_slots($clinic, $date);
    if (empty($raw)) {
        $day = strtolower(date('D', strtotime($date)));
        $map = ['sat'=>'sat','sun'=>'sun','mon'=>'mon','tue'=>'tue','wed'=>'wed','thu'=>'thu','fri'=>'fri'];
        $working_days = $clinic->working_days ? explode(',', $clinic->working_days) : [];
        $in_working_dates = false;
        if (!empty($clinic->working_dates)) {
            $wd_list = array_map('trim', preg_split('/[\s,،]+/', $clinic->working_dates));
            $in_working_dates = in_array($date, $wd_list);
        }
        if ($in_working_dates) {
            $raw = cbp_generate_slot_times($clinic);
        }
        if (empty($raw) && !empty($working_days) && in_array($map[$day], $working_days)) {
            $raw = $wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT slot_time FROM {$wpdb->prefix}cbp_slot_prices WHERE clinic_id=%d ORDER BY slot_time",
                $clinic_id
            ));
            $raw = array_map(function($t){ return date('H:i', strtotime($t)); }, $raw);
        }
    }

    $max_per_day = isset($clinic->max_bookings_per_day) ? max(0, (int) $clinic->max_bookings_per_day) : 0;
    if (!empty($clinic->working_dates)) {
        $wd_list = array_map('trim', preg_split('/[\s,،]+/', $clinic->working_dates));
        if (in_array($date, $wd_list) && !empty($clinic->working_dates_capacity)) {
            $cap_json = json_decode($clinic->working_dates_capacity, true);
            if (is_array($cap_json) && isset($cap_json[$date])) {
                $max_per_day = max(0, (int) $cap_json[$date]);
            }
        }
    }
    $app_table = $wpdb->prefix . 'cbp_appointments';
    $slot_prices_table = $wpdb->prefix . 'cbp_slot_prices';
    $slots = [];

    $per_slot_capacity = [];
    $rows_cap = $wpdb->get_results($wpdb->prepare(
        "SELECT slot_time, capacity FROM $slot_prices_table WHERE clinic_id = %d AND capacity IS NOT NULL",
        $clinic_id
    ));
    foreach ($rows_cap as $r) {
        $t = date('H:i', strtotime($r->slot_time));
        $per_slot_capacity[$t] = max(1, (int) $r->capacity);
    }
    $has_per_slot = !empty($per_slot_capacity);
    $total_slots = count($raw);
    $default_capacity = ($max_per_day > 0 && $total_slots > 0) ? max(1, (int) floor($max_per_day / $total_slots)) : 1;

    if ($has_per_slot || $max_per_day > 0) {
        $total_booked = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $app_table WHERE clinic_id=%d AND booking_date=%s AND (status IS NULL OR status != 'cancelled')",
            $clinic_id, $date
        ));
        $remaining_for_day = $max_per_day > 0 ? max(0, $max_per_day - $total_booked) : null;

        foreach ($raw as $time) {
            $cap = isset($per_slot_capacity[$time]) ? $per_slot_capacity[$time] : $default_capacity;
            $time_sql = strlen($time) === 5 ? $time . ':00' : $time;
            $booked_at_time = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $app_table WHERE clinic_id=%d AND booking_date=%s AND booking_time=%s AND (status IS NULL OR status != 'cancelled')",
                $clinic_id, $date, $time_sql
            ));
            if ($booked_at_time >= $cap) continue;
            $remaining_at_slot = $cap - $booked_at_time;
            $slots[] = [
                'time' => $time,
                'price_normal' => cbp_get_slot_price($wpdb, $clinic_id, 'normal', $time),
                'price_urgent' => cbp_get_slot_price($wpdb, $clinic_id, 'urgent', $time),
                'remaining_at_slot' => $remaining_at_slot,
            ];
        }
        echo json_encode(['slots'=>$slots, 'remaining_for_day'=>$remaining_for_day, 'max_per_day'=>$max_per_day]);
    } else {
        foreach ($raw as $time) {
            $cap = isset($per_slot_capacity[$time]) ? $per_slot_capacity[$time] : 1;
            $time_sql = strlen($time) === 5 ? $time . ':00' : $time;
            $booked_at_time = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $app_table WHERE clinic_id=%d AND booking_date=%s AND booking_time=%s AND (status IS NULL OR status != 'cancelled')",
                $clinic_id, $date, $time_sql
            ));
            if ($booked_at_time >= $cap) continue;
            $remaining_at_slot = $cap - $booked_at_time;
            $slots[] = [
                'time' => $time,
                'price_normal' => cbp_get_slot_price($wpdb, $clinic_id, 'normal', $time),
                'price_urgent' => cbp_get_slot_price($wpdb, $clinic_id, 'urgent', $time),
                'remaining_at_slot' => $remaining_at_slot,
            ];
        }
        echo json_encode(['slots'=>$slots, 'remaining_for_day'=>null, 'max_per_day'=>0]);
    }
    wp_die();
}

function cbp_admin_get_slots(){
    global $wpdb;
    if (!current_user_can('manage_options')) wp_die();

    $clinic_id = intval($_POST['clinic_id']);
    $clinic = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}cbp_clinics WHERE id=%d", $clinic_id));
    if (!$clinic) { echo json_encode(['slots'=>[]]); wp_die(); }

    $t = $wpdb->prefix . 'cbp_slot_prices';
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT slot_time, booking_type, price, capacity FROM $t WHERE clinic_id = %d ORDER BY slot_time",
        $clinic_id
    ));
    $by_time = [];
    foreach ($rows as $r) {
        $time = date('H:i', strtotime($r->slot_time));
        if (!isset($by_time[$time])) $by_time[$time] = ['time' => $time, 'price_normal' => 0, 'price_urgent' => 0, 'capacity' => null];
        if ($r->booking_type === 'normal') { $by_time[$time]['price_normal'] = (float) $r->price; if (isset($r->capacity) && $r->capacity !== null) $by_time[$time]['capacity'] = (int) $r->capacity; }
        if ($r->booking_type === 'urgent') { $by_time[$time]['price_urgent'] = (float) $r->price; if (isset($r->capacity) && $r->capacity !== null) $by_time[$time]['capacity'] = (int) $r->capacity; }
    }
    $slots = array_values($by_time);
    echo json_encode(['slots' => $slots]);
    wp_die();
}

function cbp_admin_get_suggested_slots(){
    global $wpdb;
    if (!current_user_can('manage_options')) wp_die();

    $clinic_id = intval($_POST['clinic_id']);
    $clinic = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}cbp_clinics WHERE id=%d", $clinic_id));
    if (!$clinic) { echo json_encode(['slots'=>[]]); wp_die(); }

    $times = cbp_generate_slot_times($clinic);
    $slots = [];
    foreach ($times as $time) {
        $cap = cbp_get_slot_capacity($wpdb, $clinic_id, $time);
        $slots[] = [
            'time' => $time,
            'price_normal' => cbp_get_slot_price($wpdb, $clinic_id, 'normal', $time),
            'price_urgent' => cbp_get_slot_price($wpdb, $clinic_id, 'urgent', $time),
            'capacity' => $cap !== null ? $cap : 1,
        ];
    }
    echo json_encode(['slots' => $slots]);
    wp_die();
}

function cbp_save_booking(){
    if (!session_id() && !headers_sent()) {
        @session_start();
    }
    global $wpdb;

    $patient = cbp_get_current_patient();
    if (!$patient || empty($patient->id)) {
        echo json_encode(['ok'=>false,'msg'=>'يجب تسجيل الدخول لحجز موعد.']);
        wp_die();
    }
    $patient_id = (int) $patient->id;

    $clinic_id = intval($_POST['clinic_id'] ?? 0);
    $date = sanitize_text_field($_POST['date'] ?? '');
    $time = sanitize_text_field($_POST['time'] ?? '');
    $booking_type = in_array($_POST['booking_type'] ?? '', ['normal','urgent']) ? $_POST['booking_type'] : 'normal';
    $price = floatval($_POST['price'] ?? 0);

    if (!$clinic_id || !$date || !$time) {
        echo json_encode(['ok'=>false,'msg'=>'بيانات ناقصة. اختر العيادة واليوم والميعاد.']);
        wp_die();
    }

    if (preg_match('/^\d{1,2}:\d{2}$/', $time)) {
        $time .= ':00';
    }
    if (!preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $time)) {
        $time = '09:00:00';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        echo json_encode(['ok'=>false,'msg'=>'تاريخ غير صحيح']);
        wp_die();
    }

    $clinic_row = $wpdb->get_row($wpdb->prepare("SELECT max_bookings_per_day, working_dates, working_dates_capacity FROM {$wpdb->prefix}cbp_clinics WHERE id=%d", $clinic_id));
    $max_per_day = ($clinic_row && isset($clinic_row->max_bookings_per_day)) ? max(0, (int) $clinic_row->max_bookings_per_day) : 0;
    if ($clinic_row && !empty($clinic_row->working_dates)) {
        $wd_list = array_map('trim', preg_split('/[\s,،]+/', $clinic_row->working_dates));
        if (in_array($date, $wd_list) && !empty($clinic_row->working_dates_capacity)) {
            $cap_json = json_decode($clinic_row->working_dates_capacity, true);
            if (is_array($cap_json) && isset($cap_json[$date])) {
                $max_per_day = max(0, (int) $cap_json[$date]);
            }
        }
    }

    $time_for_db = (strlen($time) === 5) ? $time . ':00' : $time;
    $capacity_per_slot = cbp_get_slot_capacity($wpdb, $clinic_id, $time);
    if ($capacity_per_slot === null) {
        if ($max_per_day > 0) {
            $clinic_full = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}cbp_clinics WHERE id=%d", $clinic_id));
            $raw_times = cbp_generate_slots($clinic_full, $date);
            if (empty($raw_times)) {
                $day = strtolower(date('D', strtotime($date)));
                $map = ['sat'=>'sat','sun'=>'sun','mon'=>'mon','tue'=>'tue','wed'=>'wed','thu'=>'thu','fri'=>'fri'];
                $working_days = $clinic_full->working_days ? explode(',', $clinic_full->working_days) : [];
                if (!empty($working_days) && in_array($map[$day], $working_days)) {
                    $raw_times = $wpdb->get_col($wpdb->prepare(
                        "SELECT DISTINCT slot_time FROM {$wpdb->prefix}cbp_slot_prices WHERE clinic_id=%d ORDER BY slot_time",
                        $clinic_id
                    ));
                    $raw_times = array_map(function($t){ return date('H:i', strtotime($t)); }, $raw_times);
                }
            }
            $total_slots = count($raw_times);
            $capacity_per_slot = $total_slots > 0 ? max(1, (int) floor($max_per_day / $total_slots)) : 1;
        } else {
            $capacity_per_slot = 1;
        }
    }
    if ($max_per_day > 0) {
        $total_booked = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}cbp_appointments WHERE clinic_id=%d AND booking_date=%s AND (status IS NULL OR status != 'cancelled')",
            $clinic_id, $date
        ));
        if ($total_booked >= $max_per_day) {
            echo json_encode(['ok'=>false,'msg'=>'تم استكمال العدد المسموح لهذا اليوم. اختر تاريخاً آخر أو حدّث العيادة.']);
            wp_die();
        }
    }
    $booked_at_time = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}cbp_appointments WHERE clinic_id=%d AND booking_date=%s AND booking_time=%s AND (status IS NULL OR status != 'cancelled')",
        $clinic_id, $date, $time_for_db
    ));
    if ($booked_at_time >= $capacity_per_slot) {
        echo json_encode(['ok'=>false,'msg'=>'هذا الموعد وصل للحد المسموح. اختر ميعاداً آخر.']);
        wp_die();
    }

    $inserted = $wpdb->insert($wpdb->prefix.'cbp_appointments', [
        'clinic_id'=>$clinic_id,
        'patient_id'=>$patient_id,
        'booking_date'=>$date,
        'booking_time'=>$time_for_db,
        'booking_type'=>$booking_type,
        'price'=>$price,
        'status'=>''
    ]);
    if ($inserted === false) {
        echo json_encode(['ok'=>false,'msg'=>'حدث خطأ أثناء الحفظ. جرّب مرة أخرى.']);
        wp_die();
    }
    $clinic = $wpdb->get_row($wpdb->prepare("SELECT name FROM {$wpdb->prefix}cbp_clinics WHERE id=%d", $clinic_id));
    $patient_row = $wpdb->get_row($wpdb->prepare("SELECT name, phone FROM {$wpdb->prefix}cbp_patients WHERE id=%d", $patient_id));
    $time_display = strlen($time_for_db) >= 5 ? substr($time_for_db, 0, 5) : $time_for_db;
    echo json_encode([
        'ok' => true,
        'msg' => 'تم الحجز بنجاح',
        'booking' => [
            'clinic_name' => $clinic ? $clinic->name : '',
            'booking_date' => $date,
            'booking_time' => $time_display,
            'booking_type' => $booking_type,
            'price' => $price,
            'patient_name' => $patient_row ? $patient_row->name : '',
            'patient_phone' => $patient_row ? $patient_row->phone : '',
        ]
    ]);
    wp_die();
}

function cbp_register(){
    global $wpdb;
    $name = sanitize_text_field($_POST['name'] ?? '');
    $phone = preg_replace('/\s+/', '', $_POST['phone'] ?? '');
    $phone = preg_replace('/[^0-9]/', '', $phone);
    $email = sanitize_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$name || !$phone || !$password) {
        echo json_encode(['ok'=>false,'msg'=>'أدخل الاسم ورقم الهاتف وكلمة المرور']);
        wp_die();
    }

    $name = trim($name);
    if (mb_strlen($name) < 2) {
        echo json_encode(['ok'=>false,'msg'=>'الاسم يجب أن يكون حرفين على الأقل']);
        wp_die();
    }
    if (mb_strlen($name) > 100) {
        echo json_encode(['ok'=>false,'msg'=>'الاسم طويل جداً']);
        wp_die();
    }

    if (strlen($phone) !== 11 || substr($phone, 0, 2) !== '01') {
        echo json_encode(['ok'=>false,'msg'=>'رقم الهاتف غير صحيح. استخدم 11 رقماً يبدأ بـ 01 (مثال: 01234567890)']);
        wp_die();
    }
    if (!preg_match('/^01[0125][0-9]{8}$/', $phone)) {
        echo json_encode(['ok'=>false,'msg'=>'رقم الهاتف غير صحيح. يجب أن يبدأ بـ 010 أو 011 أو 012 أو 015']);
        wp_die();
    }

    if ($email && !is_email($email)) {
        echo json_encode(['ok'=>false,'msg'=>'البريد الإلكتروني غير صحيح']);
        wp_die();
    }

    if (strlen($password) < 6) {
        echo json_encode(['ok'=>false,'msg'=>'كلمة المرور 6 أحرف على الأقل']);
        wp_die();
    }

    $exists = $wpdb->get_row($wpdb->prepare("SELECT id FROM {$wpdb->prefix}cbp_patients WHERE phone = %s", $phone));
    if ($exists) {
        echo json_encode(['ok'=>false,'msg'=>'رقم الهاتف مسجّل مسبقاً']);
        wp_die();
    }
    if ($email && $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}cbp_patients WHERE email = %s", $email))) {
        echo json_encode(['ok'=>false,'msg'=>'البريد الإلكتروني مسجّل مسبقاً']);
        wp_die();
    }
    $hash = wp_hash_password($password);
    $wpdb->insert($wpdb->prefix.'cbp_patients', [
        'name'=>$name,
        'phone'=>$phone,
        'email'=>$email,
        'password'=>$hash,
        'avatar'=>'',
        'user_id'=>0
    ]);
    $id = $wpdb->insert_id;
    if (!session_id() && !headers_sent()) session_start();
    $_SESSION['cbp_patient_id'] = $id;
    echo json_encode(['ok'=>true,'msg'=>'تم إنشاء الحساب بنجاح']);
    wp_die();
}

function cbp_login(){
    if (!session_id() && !headers_sent()) {
        @session_start();
    }
    global $wpdb;
    $login = isset($_POST['login']) ? sanitize_text_field(wp_unslash($_POST['login'])) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if (!$login || $password === '') {
        echo json_encode(['ok'=>false,'msg'=>'أدخل رقم الهاتف أو البريد وكلمة المرور']);
        wp_die();
    }
    $login = trim($login);
    $phone_only = preg_replace('/[^0-9]/', '', $login);
    $is_phone = (strlen($phone_only) === 11 && preg_match('/^01[0125][0-9]{8}$/', $phone_only));
    $phone_lookup = $is_phone ? $phone_only : $login;
    $email_lookup = $login;
    $patient = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}cbp_patients WHERE (phone = %s OR (email != '' AND email = %s)) AND password != '' AND password IS NOT NULL LIMIT 1",
        $phone_lookup,
        $email_lookup
    ));
    if (!$patient || !wp_check_password($password, $patient->password)) {
        echo json_encode(['ok'=>false,'msg'=>'بيانات الدخول غير صحيحة']);
        wp_die();
    }
    $_SESSION['cbp_patient_id'] = $patient->id;
    echo json_encode(['ok'=>true,'msg'=>'تم الدخول بنجاح']);
    wp_die();
}

function cbp_logout(){
    if (session_id()) {
        unset($_SESSION['cbp_patient_id']);
    }
    echo json_encode(['ok'=>true]);
    wp_die();
}

function cbp_cancel_booking(){
    if (!session_id() && !headers_sent()) {
        @session_start();
    }
    $patient = cbp_get_current_patient();
    if (!$patient || empty($patient->id)) {
        echo json_encode(['ok'=>false,'msg'=>'يجب تسجيل الدخول']);
        wp_die();
    }
    $booking_id = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;
    if (!$booking_id) {
        echo json_encode(['ok'=>false,'msg'=>'معرّف الحجز غير صحيح']);
        wp_die();
    }
    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}cbp_appointments WHERE id=%d AND patient_id=%d AND (status IS NULL OR status != 'cancelled')",
        $booking_id, $patient->id
    ));
    if (!$row) {
        echo json_encode(['ok'=>false,'msg'=>'الحجز غير موجود أو لا يمكن إلغاؤه']);
        wp_die();
    }
    $wpdb->update(
        $wpdb->prefix.'cbp_appointments',
        ['status' => 'cancelled'],
        ['id' => $booking_id]
    );
    echo json_encode(['ok'=>true,'msg'=>'تم إلغاء الحجز']);
    wp_die();
}

function cbp_update_profile(){
    $patient = cbp_get_current_patient();
    if (!$patient) {
        echo json_encode(['ok'=>false,'msg'=>'يجب تسجيل الدخول']);
        wp_die();
    }
    global $wpdb;
    $name = trim(sanitize_text_field($_POST['name'] ?? ''));
    $phone = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');

    if (!$name) {
        echo json_encode(['ok'=>false,'msg'=>'الاسم مطلوب']);
        wp_die();
    }
    if (mb_strlen($name) < 2) {
        echo json_encode(['ok'=>false,'msg'=>'الاسم يجب أن يكون حرفين على الأقل']);
        wp_die();
    }
    if (strlen($phone) !== 11 || !preg_match('/^01[0125][0-9]{8}$/', $phone)) {
        echo json_encode(['ok'=>false,'msg'=>'رقم الهاتف غير صحيح. استخدم 11 رقماً يبدأ بـ 010 أو 011 أو 012 أو 015']);
        wp_die();
    }
    if ($email && !is_email($email)) {
        echo json_encode(['ok'=>false,'msg'=>'البريد الإلكتروني غير صحيح']);
        wp_die();
    }
    $other = $wpdb->get_row($wpdb->prepare("SELECT id FROM {$wpdb->prefix}cbp_patients WHERE phone = %s AND id != %d", $phone, $patient->id));
    if ($other) {
        echo json_encode(['ok'=>false,'msg'=>'رقم الهاتف مستخدم من حساب آخر']);
        wp_die();
    }

    $avatar_url = $patient->avatar ?? '';
    if (!empty($_FILES['avatar']['tmp_name']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $allowed = ['jpg','jpeg','png','gif','webp'];
        $file = $_FILES['avatar'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            echo json_encode(['ok'=>false,'msg'=>'نوع الصورة غير مدعوم. استخدم jpg, png, gif أو webp']);
            wp_die();
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            echo json_encode(['ok'=>false,'msg'=>'حجم الصورة يجب أن يكون أقل من 2 ميجا']);
            wp_die();
        }
        $overrides = ['test_form' => false];
        $move = wp_handle_upload($file, $overrides);
        if (!empty($move['url'])) {
            $avatar_url = $move['url'];
        }
    }

    $wpdb->update(
        $wpdb->prefix . 'cbp_patients',
        [
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'avatar' => $avatar_url
        ],
        ['id' => $patient->id]
    );
    echo json_encode(['ok'=>true,'msg'=>'تم تحديث الملف الشخصي','avatar'=>$avatar_url]);
    wp_die();
}

function cbp_get_patient_files($patient_id) {
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare(
        "SELECT id, file_name, file_path, uploaded_at FROM {$wpdb->prefix}cbp_patient_files WHERE patient_id = %d ORDER BY uploaded_at DESC",
        $patient_id
    ));
}

function cbp_patient_file_url($file_path) {
    if (!$file_path) return '';
    $base = wp_upload_dir();
    return $base['baseurl'] . '/cbp-patient-files/' . ltrim($file_path, '/');
}

function cbp_upload_patient_file() {
    if (!session_id() && !headers_sent()) @session_start();
    $patient = cbp_get_current_patient();
    if (!$patient) {
        echo json_encode(['ok'=>false,'msg'=>'يجب تسجيل الدخول']);
        wp_die();
    }
    global $wpdb;
    if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
        echo json_encode(['ok'=>false,'msg'=>'لم يُرفع أي ملف']);
        wp_die();
    }
    $file = $_FILES['file'];
    $allowed = ['pdf','jpg','jpeg','png','gif','webp','doc','docx'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        echo json_encode(['ok'=>false,'msg'=>'نوع الملف غير مسموح. استخدم: PDF، صور، أو Word']);
        wp_die();
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        echo json_encode(['ok'=>false,'msg'=>'حجم الملف يجب أن يكون أقل من 10 ميجا']);
        wp_die();
    }
    $upload = wp_upload_dir();
    $dir = $upload['basedir'] . '/cbp-patient-files/' . $patient->id;
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
        if (!is_dir($dir)) {
            echo json_encode(['ok'=>false,'msg'=>'تعذر إنشاء مجلد الرفع']);
            wp_die();
        }
    }
    $safe_name = sanitize_file_name($file['name']);
    $unique = time() . '_' . wp_rand(1000, 9999) . '_' . $safe_name;
    $dest = $dir . '/' . $unique;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        echo json_encode(['ok'=>false,'msg'=>'تعذر حفظ الملف']);
        wp_die();
    }
    $relative_path = $patient->id . '/' . $unique;
    $wpdb->insert($wpdb->prefix . 'cbp_patient_files', [
        'patient_id' => $patient->id,
        'file_name' => $safe_name,
        'file_path' => $relative_path,
    ]);
    $url = $upload['baseurl'] . '/cbp-patient-files/' . $relative_path;
    echo json_encode(['ok'=>true,'msg'=>'تم رفع الملف','file'=>['id'=>$wpdb->insert_id,'file_name'=>$safe_name,'url'=>$url]]);
    wp_die();
}

function cbp_lookup_bookings(){
    global $wpdb;
    $phone = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
    $name = trim(sanitize_text_field($_POST['name'] ?? ''));

    if (strlen($phone) !== 11 || !preg_match('/^01[0125][0-9]{8}$/', $phone)) {
        echo json_encode(['ok'=>false,'msg'=>'رقم الهاتف غير صحيح. استخدم 11 رقماً يبدأ بـ 010 أو 011 أو 012 أو 015']);
        wp_die();
    }

    $patient = $wpdb->get_row($wpdb->prepare("SELECT id, name FROM {$wpdb->prefix}cbp_patients WHERE phone = %s", $phone));
    if (!$patient) {
        echo json_encode(['ok'=>false,'msg'=>'لا توجد حجوزات لهذا الرقم. تأكد من رقم الموبايل أو سجّل حساباً جديداً.']);
        wp_die();
    }
    if ($name !== '' && mb_stripos($patient->name, $name) === false) {
        echo json_encode(['ok'=>false,'msg'=>'الاسم لا يتطابق مع الحساب المرتبط برقم الموبايل.']);
        wp_die();
    }

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT a.*, c.name as clinic_name FROM {$wpdb->prefix}cbp_appointments a " .
        "LEFT JOIN {$wpdb->prefix}cbp_clinics c ON c.id = a.clinic_id " .
        "WHERE a.patient_id = %d AND (a.status IS NULL OR a.status != 'cancelled') ORDER BY a.booking_date DESC, a.booking_time DESC",
        $patient->id
    ));

    ob_start();
    if (empty($rows)) {
        echo '<p class="cbp-empty">لا توجد حجوزات.</p>';
    } else {
        echo '<table class="cbp-my-bookings-table"><thead><tr><th>التاريخ</th><th>الميعاد</th><th>العيادة</th><th>النوع</th><th>السعر</th><th>الحالة</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $st = ($r->status === 'confirmed') ? 'مؤكد' : 'في الانتظار';
            echo '<tr><td>' . esc_html($r->booking_date) . '</td><td>' . esc_html(date('H:i', strtotime($r->booking_time))) . '</td><td>' . esc_html($r->clinic_name ?: '-') . '</td><td>' . ($r->booking_type === 'urgent' ? 'مستعجل' : 'عادي') . '</td><td>' . esc_html($r->price) . ' ج.م</td><td>' . esc_html($st) . '</td></tr>';
        }
        echo '</tbody></table>';
    }
    $html = ob_get_clean();
    echo json_encode(['ok'=>true,'html'=>$html]);
wp_die();
}

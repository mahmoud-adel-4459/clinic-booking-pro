<?php
if (!defined('ABSPATH')) exit;

function cbp_appointments_page() {
    global $wpdb;
    if (isset($_GET['confirm']) && isset($_GET['_wpnonce'])) {
        $id = intval($_GET['confirm']);
        if ($id && wp_verify_nonce($_GET['_wpnonce'], 'cbp_confirm_' . $id)) {
            $wpdb->update($wpdb->prefix . 'cbp_appointments', ['status' => 'confirmed'], ['id' => $id]);
            echo '<div class="notice notice-success is-dismissible"><p>تم تأكيد الحجز.</p></div>';
        }
    }
    $search_name = isset($_GET['cbp_name']) ? sanitize_text_field($_GET['cbp_name']) : '';
    $search_phone = isset($_GET['cbp_phone']) ? preg_replace('/[^0-9]/', '', $_GET['cbp_phone']) : '';
    $filter_clinic = isset($_GET['cbp_clinic']) ? max(0, intval($_GET['cbp_clinic'])) : 0;

    $clinics = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}cbp_clinics ORDER BY name");

    $where = "1=1";
    $params = [];
    if ($filter_clinic > 0) {
        $where .= " AND a.clinic_id = %d";
        $params[] = $filter_clinic;
    }
    if ($search_phone !== '') {
        $where .= " AND p.phone LIKE %s";
        $params[] = '%' . $wpdb->esc_like($search_phone) . '%';
    }
    if ($search_name !== '') {
        $where .= " AND p.name LIKE %s";
        $params[] = '%' . $wpdb->esc_like($search_name) . '%';
    }

    $sql = "SELECT a.*, c.name as clinic_name, p.name as patient_name, p.phone as patient_phone " .
        "FROM {$wpdb->prefix}cbp_appointments a " .
        "LEFT JOIN {$wpdb->prefix}cbp_clinics c ON c.id = a.clinic_id " .
        "LEFT JOIN {$wpdb->prefix}cbp_patients p ON p.id = a.patient_id " .
        "WHERE $where " .
        "ORDER BY a.booking_date DESC, a.booking_time DESC";
    $rows = $params ? $wpdb->get_results($wpdb->prepare($sql, $params)) : $wpdb->get_results($sql);
    ?>
    <style>.cbp-row-cancelled { background-color: #f8f8f8 !important; color: #888; } .cbp-row-cancelled td { opacity: 0.85; }</style>
    <div class="wrap">
        <h1 class="wp-heading-inline">الحجوزات</h1>
        <hr class="wp-header-end">
        <p class="description" style="margin-bottom:0.5rem;">الحجوزات الملغاة تظهر في القائمة بحالة «ملغى».</p>
        <form method="get" class="cbp-admin-search" style="margin:1rem 0; display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <input type="hidden" name="page" value="cbp-appointments">
            <label for="cbp_filter_clinic" style="display:inline-flex; align-items:center; gap:4px;">العيادة:</label>
            <select name="cbp_clinic" id="cbp_filter_clinic" style="width:200px;">
                <option value="">— الكل —</option>
                <?php foreach ($clinics as $c): ?>
                    <option value="<?php echo esc_attr($c->id); ?>" <?php selected($filter_clinic, $c->id); ?>><?php echo esc_html($c->name); ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="cbp_name" value="<?php echo esc_attr($search_name); ?>" placeholder="بحث بالاسم" style="width:180px;">
            <input type="text" name="cbp_phone" value="<?php echo esc_attr($search_phone); ?>" placeholder="بحث برقم الموبايل" style="width:160px;" dir="ltr">
            <button type="submit" class="button button-primary">بحث</button>
            <?php if ($search_name !== '' || $search_phone !== '' || $filter_clinic > 0): ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=cbp-appointments')); ?>" class="button">إلغاء الفلتر</a>
            <?php endif; ?>
        </form>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>التاريخ</th>
                    <th>الميعاد</th>
                    <th>العيادة</th>
                    <th>المريض</th>
                    <th>رقم الموبايل</th>
                    <th>النوع</th>
                    <th>السعر</th>
                    <th>الحالة</th>
                    <th style="width:100px;">إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="9"><?php echo $search_name !== '' || $search_phone !== '' || $filter_clinic > 0 ? 'لا توجد نتائج.' : 'لا توجد حجوزات.'; ?></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r):
                        $is_cancelled = (isset($r->status) && $r->status === 'cancelled');
                        $status_label = $is_cancelled ? 'ملغى' : (($r->status === 'confirmed' || $r->status === null || $r->status === '') ? 'مؤكد' : ($r->status ?: 'في الانتظار'));
                        $confirm_url = ($is_cancelled || $r->status === 'confirmed') ? '' : wp_nonce_url(admin_url('admin.php?page=cbp-appointments&confirm=' . $r->id . '&cbp_name=' . urlencode($search_name) . '&cbp_phone=' . urlencode($search_phone) . ($filter_clinic > 0 ? '&cbp_clinic=' . $filter_clinic : '')), 'cbp_confirm_' . $r->id);
                    ?>
                        <tr class="<?php echo $is_cancelled ? 'cbp-row-cancelled' : ''; ?>">
                            <td><?php echo esc_html($r->booking_date); ?></td>
                            <td><?php echo esc_html(date('H:i', strtotime($r->booking_time))); ?></td>
                            <td><?php echo esc_html($r->clinic_name ?: '-'); ?></td>
                            <td><?php echo esc_html($r->patient_name ?: '-'); ?></td>
                            <td dir="ltr"><?php echo esc_html($r->patient_phone ?: '-'); ?></td>
                            <td><?php echo $r->booking_type === 'urgent' ? 'مستعجل' : 'عادي'; ?></td>
                            <td><?php echo esc_html($r->price); ?> ج.م</td>
                            <td><?php echo esc_html($status_label); ?></td>
                            <td><?php if ($confirm_url) : ?><a href="<?php echo esc_url($confirm_url); ?>" class="button button-small">تأكيد</a><?php else : ?>—<?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

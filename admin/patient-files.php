<?php
if (!defined('ABSPATH')) exit;

function cbp_patient_files_page() {
    global $wpdb;
    $files_table = $wpdb->prefix . 'cbp_patient_files';
    $patients_table = $wpdb->prefix . 'cbp_patients';

    $search = isset($_GET['s']) ? trim(sanitize_text_field(wp_unslash($_GET['s']))) : '';
    $sql = "SELECT f.id, f.patient_id, f.file_name, f.file_path, f.uploaded_at, p.name as patient_name, p.phone as patient_phone " .
           "FROM $files_table f " .
           "LEFT JOIN $patients_table p ON p.id = f.patient_id ";
    if ($search !== '') {
        $like = '%' . $wpdb->esc_like($search) . '%';
        $sql .= $wpdb->prepare("WHERE (p.name LIKE %s OR p.phone LIKE %s) ", $like, $like);
    }
    $sql .= "ORDER BY f.uploaded_at DESC";
    $rows = $wpdb->get_results($sql);

    $current_url = add_query_arg('page', 'cbp-patient-files', admin_url('admin.php'));
    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline">ملفات التحليل</h1>
        <p class="description">ملفات التحليل التي رفعها المرضى. تظهر هنا للدكتور للاطلاع أو التحميل.</p>
        <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="cbp-admin-search-form" style="margin: 1em 0 1.5em 0;">
            <input type="hidden" name="page" value="cbp-patient-files">
            <label for="cbp-files-search" class="screen-reader-text">بحث بالاسم أو رقم الموبايل</label>
            <input type="search" id="cbp-files-search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="ابحث بالاسم أو رقم الموبايل..." style="width: 280px; padding: 6px 10px;">
            <button type="submit" class="button">بحث</button>
            <?php if ($search !== ''): ?>
                <a href="<?php echo esc_url($current_url); ?>" class="button">إلغاء البحث</a>
            <?php endif; ?>
        </form>
        <?php if (empty($rows)): ?>
            <p><?php echo $search !== '' ? 'لا توجد نتائج لبحثك.' : 'لا توجد ملفات مرفوعة حتى الآن.'; ?></p>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>المريض</th>
                        <th>رقم الموبايل</th>
                        <th>اسم الملف</th>
                        <th>تاريخ الرفع</th>
                        <th style="width:120px;">إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r):
                        $file_url = cbp_patient_file_url($r->file_path);
                        $uploaded = $r->uploaded_at ? date('Y-m-d H:i', strtotime($r->uploaded_at)) : '—';
                    ?>
                        <tr>
                            <td><strong><?php echo esc_html($r->patient_name ?: '—'); ?></strong></td>
                            <td dir="ltr"><?php echo esc_html($r->patient_phone ?: '—'); ?></td>
                            <td><?php echo esc_html($r->file_name); ?></td>
                            <td><?php echo esc_html($uploaded); ?></td>
                            <td>
                                <?php if ($file_url): ?>
                                    <a href="<?php echo esc_url($file_url); ?>" target="_blank" rel="noopener" class="button button-small">عرض / تحميل</a>
                                <?php else: ?>
                                    <span class="description">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}


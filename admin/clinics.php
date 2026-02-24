<?php
if (!defined('ABSPATH')) exit;

function cbp_clinics_page() {
    global $wpdb;
    $action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
    $edit_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    // حذف عيادة
    if (isset($_GET['delete']) && isset($_GET['_wpnonce'])) {
        $id = intval($_GET['delete']);
        if (wp_verify_nonce($_GET['_wpnonce'], 'cbp_delete_clinic_' . $id)) {
            $wpdb->delete($wpdb->prefix . 'cbp_slot_prices', ['clinic_id' => $id]);
            $wpdb->delete($wpdb->prefix . 'cbp_clinics', ['id' => $id]);
            echo '<div class="notice notice-success"><p>تم حذف العيادة.</p></div>';
        }
        $action = '';
        $edit_id = 0;
    }

    // حفظ عيادة (إضافة أو تعديل)
    if (isset($_POST['cbp_save_clinic_nonce'])) {
        if (wp_verify_nonce($_POST['cbp_save_clinic_nonce'], 'cbp_save_clinic')) {
            $days = isset($_POST['days']) && is_array($_POST['days']) ? implode(',', array_map('sanitize_text_field', $_POST['days'])) : '';
            $price_normal = isset($_POST['price_normal_default']) ? floatval($_POST['price_normal_default']) : 0;
            $price_urgent = isset($_POST['price_urgent_default']) ? floatval($_POST['price_urgent_default']) : 0;
            $max_per_day = isset($_POST['max_bookings_per_day']) ? max(0, intval($_POST['max_bookings_per_day'])) : 0;
            $working_dates_raw = isset($_POST['working_dates']) ? sanitize_textarea_field($_POST['working_dates']) : '';
            $working_dates = implode(',', array_filter(array_map('trim', preg_split('/[\s,،]+/', $working_dates_raw)), function($d){ return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }));
            $working_dates_capacity = '';
            if (!empty($_POST['working_dates_capacity']) && is_string($_POST['working_dates_capacity'])) {
                $cap_json = json_decode(stripslashes($_POST['working_dates_capacity']), true);
                if (is_array($cap_json)) {
                    $out = [];
                    foreach ($cap_json as $d => $n) {
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) $out[$d] = max(0, (int) $n);
                    }
                    $working_dates_capacity = json_encode($out);
                }
            }
            $data = [
                'name' => sanitize_text_field($_POST['name']),
                'duration' => intval($_POST['duration']),
                'start_time' => sanitize_text_field($_POST['start']),
                'end_time' => sanitize_text_field($_POST['end']),
                'working_days' => $days,
                'price_normal_default' => $price_normal,
                'price_urgent_default' => $price_urgent,
                'notes' => isset($_POST['notes']) ? sanitize_textarea_field($_POST['notes']) : '',
                'max_bookings_per_day' => $max_per_day,
                'working_dates' => $working_dates,
            ];
            $id = isset($_POST['clinic_id']) ? intval($_POST['clinic_id']) : 0;
            if ($id) {
                $wpdb->update($wpdb->prefix . 'cbp_clinics', $data, ['id' => $id]);
                echo '<div class="notice notice-success"><p>تم تحديث بيانات العيادة.</p></div>';
                $edit_id = $id;
                $action = 'edit';
            } else {
                $wpdb->insert($wpdb->prefix . 'cbp_clinics', $data);
                $new_id = $wpdb->insert_id;
                echo '<div class="notice notice-success"><p>تمت إضافة العيادة. يمكنك الآن تحديد أسعار المواعيد أدناه.</p></div>';
                wp_redirect(admin_url('admin.php?page=cbp-clinics&action=edit&id=' . $new_id));
                exit;
            }
        }
    }

    // حفظ أسعار المواعيد (قائمة مواعيد حرة: وقت + عادي + مستعجل)
    if (isset($_POST['cbp_save_slots_nonce']) && isset($_POST['clinic_id'])) {
        $cid = intval($_POST['clinic_id']);
        if (wp_verify_nonce($_POST['cbp_save_slots_nonce'], 'cbp_save_slots_' . $cid)) {
            $wpdb->delete($wpdb->prefix . 'cbp_slot_prices', ['clinic_id' => $cid]);
            if (!empty($_POST['slots']) && is_array($_POST['slots'])) {
                foreach ($_POST['slots'] as $row) {
                    $t = isset($row['time']) ? preg_replace('/[^\d:]/', '', $row['time']) : '';
                    if ($t === '') continue;
                    if (preg_match('/^(\d{1,2}):(\d{2})$/', $t, $m)) {
                        $t = sprintf('%02d:%02d:00', (int) $m[1], (int) $m[2]);
                    } elseif (strlen($t) === 5 && substr_count($t, ':') === 1) {
                        $t = $t . ':00';
                    }
                    $pn = isset($row['normal']) ? floatval($row['normal']) : 0;
                    $pu = isset($row['urgent']) ? floatval($row['urgent']) : 0;
                    $cap = isset($row['capacity']) ? max(1, (int) $row['capacity']) : null;
                    if ($pn > 0) $wpdb->insert($wpdb->prefix . 'cbp_slot_prices', ['clinic_id' => $cid, 'booking_type' => 'normal', 'slot_time' => $t, 'price' => $pn, 'capacity' => $cap]);
                    if ($pu > 0) $wpdb->insert($wpdb->prefix . 'cbp_slot_prices', ['clinic_id' => $cid, 'booking_type' => 'urgent', 'slot_time' => $t, 'price' => $pu, 'capacity' => $cap]);
                }
            }
            echo '<div class="notice notice-success"><p>تم حفظ أسعار المواعيد.</p></div>';
        }
    }

    $clinics = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}cbp_clinics ORDER BY name");

    // ——— عرض القائمة ———
    if ($action !== 'edit' && $action !== 'add') {
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">العيادات</h1>
            <a href="<?php echo esc_url(admin_url('admin.php?page=cbp-clinics&action=add')); ?>" class="page-title-action">إضافة عيادة جديدة</a>
            <hr class="wp-header-end">

            <?php if (empty($clinics)) : ?>
                <p>لا توجد عيادات. <a href="<?php echo esc_url(admin_url('admin.php?page=cbp-clinics&action=add')); ?>">إضافة أول عيادة</a></p>
            <?php else : ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>الاسم</th>
                            <th>مدة الموعد</th>
                            <th>من</th>
                            <th>إلى</th>
                            <th>أيام العمل</th>
                            <th>الحد اليومي</th>
                            <th>سعر عادي</th>
                            <th>سعر مستعجل</th>
                            <th style="width:140px;">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $days_ar = ['sat' => 'سبت', 'sun' => 'أحد', 'mon' => 'إثنين', 'tue' => 'ثلاثاء', 'wed' => 'أربعاء', 'thu' => 'خميس', 'fri' => 'جمعة'];
                        foreach ($clinics as $c) :
                            $wd = $c->working_days ? array_map(function($d) use ($days_ar) { return isset($days_ar[$d]) ? $days_ar[$d] : $d; }, explode(',', $c->working_days)) : [];
                            $days_str = implode('، ', $wd);
                        ?>
                        <tr>
                            <td><strong><?php echo esc_html($c->name); ?></strong></td>
                            <td><?php echo esc_html($c->duration); ?> د</td>
                            <td><?php echo esc_html($c->start_time); ?></td>
                            <td><?php echo esc_html($c->end_time); ?></td>
                            <td><?php echo esc_html($days_str ?: '—'); ?></td>
                            <td><?php echo isset($c->max_bookings_per_day) && (int)$c->max_bookings_per_day > 0 ? (int)$c->max_bookings_per_day : '—'; ?></td>
                            <td><?php echo esc_html($c->price_normal_default); ?></td>
                            <td><?php echo esc_html($c->price_urgent_default); ?></td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=cbp-clinics&action=edit&id=' . $c->id)); ?>" class="button button-small">تعديل</a>
                                <?php
                                $del_url = wp_nonce_url(admin_url('admin.php?page=cbp-clinics&delete=' . $c->id), 'cbp_delete_clinic_' . $c->id);
                                ?>
                                <a href="<?php echo esc_url($del_url); ?>" class="button button-small" onclick="return confirm('حذف هذه العيادة؟');">حذف</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
        return;
    }

    // ——— نموذج إضافة أو تعديل ———
    $clinic = null;
    if ($edit_id) {
        $clinic = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}cbp_clinics WHERE id = %d", $edit_id));
        if (!$clinic) {
            echo '<div class="notice notice-error"><p>العيادة غير موجودة.</p></div>';
            return;
        }
    }

    $name = $clinic ? $clinic->name : '';
    $duration = $clinic ? $clinic->duration : 30;
    $start = $clinic ? $clinic->start_time : '09:00';
    $end = $clinic ? $clinic->end_time : '17:00';
    $days_arr = $clinic && $clinic->working_days ? explode(',', $clinic->working_days) : [];
    $price_normal = $clinic ? $clinic->price_normal_default : 0;
    $price_urgent = $clinic ? $clinic->price_urgent_default : 0;
    $notes = $clinic && isset($clinic->notes) ? $clinic->notes : '';
    $max_bookings_per_day = $clinic && isset($clinic->max_bookings_per_day) ? (int) $clinic->max_bookings_per_day : 0;
    $working_dates = $clinic && isset($clinic->working_dates) ? $clinic->working_dates : '';
    $working_dates_capacity = $clinic && isset($clinic->working_dates_capacity) ? $clinic->working_dates_capacity : '';
    ?>
    <style>
    .cbp-admin-clinic-edit .cbp-admin-hint { color: #646970; margin: 0 0 1em 0; }
    .cbp-admin-clinic-edit .cbp-admin-hint.small { font-size: 12px; margin-bottom: 0.5em; }
    .cbp-admin-clinic-edit .cbp-clinic-form { max-width: 560px; }
    .cbp-admin-clinic-edit .cbp-form-section { margin-bottom: 1.5em; padding: 1em 0; border-bottom: 1px solid #dcdcde; }
    .cbp-admin-clinic-edit .cbp-form-section-optional { border-bottom: none; }
    .cbp-admin-clinic-edit .cbp-section-title { margin: 0 0 0.6em 0; font-size: 1em; color: #1d2327; }
    .cbp-admin-clinic-edit .cbp-field { margin: 0 0 0.75em 0; }
    .cbp-admin-clinic-edit .cbp-field label { display: block; margin-bottom: 0.25em; font-weight: 600; }
    .cbp-admin-clinic-edit .cbp-field .description { font-weight: 400; color: #646970; font-size: 12px; }
    .cbp-admin-clinic-edit .cbp-field-inline { display: inline-block; margin-left: 1em; }
    .cbp-admin-clinic-edit .cbp-field-inline:first-of-type { margin-left: 0; }
    .cbp-admin-clinic-edit .cbp-days-wrap { display: flex; flex-wrap: wrap; gap: 0 1em; }
    .cbp-admin-clinic-edit .cbp-day-label { margin: 0; font-weight: 400; cursor: pointer; }
    .cbp-admin-clinic-edit .cbp-add-slot { margin: 0.5em 0; }
    /* تواريخ العمل — منتقي التقويم */
    .cbp-admin-clinic-edit .cbp-working-dates-picker { margin-top: 8px; }
    .cbp-admin-clinic-edit .cbp-working-dates-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 12px 14px; background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 6px; }
    .cbp-admin-clinic-edit .cbp-working-dates-row input[type="date"] { padding: 6px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 14px; min-width: 150px; }
    .cbp-admin-clinic-edit .cbp-working-dates-row input[type="date"]:focus { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; outline: none; }
    .cbp-admin-clinic-edit .cbp-working-dates-row #cbp_add_working_date { margin: 0; }
    .cbp-admin-clinic-edit .cbp-working-dates-list { margin-top: 12px; display: flex; flex-wrap: wrap; gap: 8px; min-height: 8px; }
    .cbp-admin-clinic-edit .cbp-working-date-chip { display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px 6px 12px; background: #fff; border: 1px solid #c3c4c7; border-radius: 6px; font-size: 13px; font-weight: 500; color: #1d2327; box-shadow: 0 1px 2px rgba(0,0,0,.04); transition: border-color .15s, box-shadow .15s; }
    .cbp-admin-clinic-edit .cbp-working-date-chip:hover { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; }
    .cbp-admin-clinic-edit .cbp-working-date-chip .cbp-remove-date { display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; padding: 0; font-size: 18px; line-height: 1; cursor: pointer; border: none; border-radius: 4px; background: transparent; color: #646970; transition: color .15s, background .15s; }
    .cbp-admin-clinic-edit .cbp-working-date-chip .cbp-remove-date:hover { color: #fff; background: #d63638; }
    .cbp-admin-clinic-edit .cbp-working-date-chip .cbp-date-capacity { width: 52px; padding: 2px 6px; margin: 0 4px; font-size: 12px; }
    .cbp-admin-clinic-edit .cbp-working-dates-list:empty { display: none; }
    .cbp-admin-clinic-edit .cbp-working-dates-list:not(:empty)::before { content: 'التواريخ المختارة (العدد = الحد الأقصى للحجوزات في ذلك اليوم):'; display: block; width: 100%; margin-bottom: 6px; font-size: 12px; color: #646970; font-weight: 400; }
    </style>
    <div class="wrap cbp-admin-clinic-edit">
        <p><a href="<?php echo esc_url(admin_url('admin.php?page=cbp-clinics')); ?>">← العودة للقائمة</a></p>
        <h1><?php echo $clinic ? 'تعديل العيادة' : 'إضافة عيادة'; ?></h1>
        <p class="cbp-admin-hint">أدخل البيانات الأساسية ثم احفظ. يمكنك لاحقاً ضبط أسعار كل ميعاد إن أردت.</p>

        <form method="post" class="cbp-clinic-form">
            <?php wp_nonce_field('cbp_save_clinic', 'cbp_save_clinic_nonce'); ?>
            <?php if ($edit_id) : ?><input type="hidden" name="clinic_id" value="<?php echo esc_attr($edit_id); ?>"><?php endif; ?>

            <div class="cbp-form-section">
                <h2 class="cbp-section-title">الاسم والملاحظات</h2>
                <p class="cbp-field">
                    <label for="cbp_name">اسم العيادة</label>
                    <input type="text" name="name" id="cbp_name" value="<?php echo esc_attr($name); ?>" class="regular-text" required placeholder="مثال: عيادة السكر">
                </p>
                <p class="cbp-field">
                    <label for="cbp_notes">ملاحظات للمريض <span class="description">(تظهر عند اختيار العيادة)</span></label>
                    <textarea name="notes" id="cbp_notes" class="large-text" rows="2" placeholder="مثال: العيادة في الدور الأول"><?php echo esc_textarea($notes); ?></textarea>
                </p>
            </div>

            <div class="cbp-form-section">
                <h2 class="cbp-section-title">أوقات العمل</h2>
                <p class="cbp-field cbp-field-inline">
                    <label for="cbp_start">من</label>
                    <input type="time" name="start" id="cbp_start" value="<?php echo esc_attr($start); ?>">
                </p>
                <p class="cbp-field cbp-field-inline">
                    <label for="cbp_end">إلى</label>
                    <input type="time" name="end" id="cbp_end" value="<?php echo esc_attr($end); ?>">
                </p>
                <p class="cbp-field cbp-field-inline">
                    <label for="cbp_duration">مدة الموعد <span class="description">(دقيقة)</span></label>
                    <input type="number" name="duration" id="cbp_duration" value="<?php echo esc_attr($duration); ?>" min="5" step="5" style="width:80px;">
                </p>
                <p class="cbp-field">
                    <label>أيام العمل</label>
                    <span class="cbp-days-wrap">
                        <?php foreach (['sat' => 'سبت', 'sun' => 'أحد', 'mon' => 'إثنين', 'tue' => 'ثلاثاء', 'wed' => 'أربعاء', 'thu' => 'خميس', 'fri' => 'جمعة'] as $v => $l) : ?>
                            <label class="cbp-day-label"><input type="checkbox" name="days[]" value="<?php echo esc_attr($v); ?>" <?php echo in_array($v, $days_arr) ? 'checked' : ''; ?>> <?php echo esc_html($l); ?></label>
                        <?php endforeach; ?>
                    </span>
                </p>
                <p class="cbp-field">
                    <label for="cbp_working_date_pick">تواريخ العمل <span class="description">(اختياري)</span></label>
                    <span class="description" style="display:block; margin-bottom:8px;">اختر من التقويم ثم اضغط «إضافة». لكل تاريخ يمكنك تحديد العدد الأقصى للحجوزات في ذلك اليوم. اتركه فارغاً لاستخدام «أيام العمل» أعلاه.</span>
                    <div class="cbp-working-dates-picker">
                        <div class="cbp-working-dates-row">
                            <input type="date" id="cbp_working_date_pick" class="regular-text" aria-label="اختر تاريخاً">
                            <button type="button" class="button" id="cbp_add_working_date">إضافة تاريخ</button>
                        </div>
                        <div id="cbp_working_dates_list" class="cbp-working-dates-list"></div>
                        <input type="hidden" name="working_dates" id="cbp_working_dates" value="<?php echo esc_attr($working_dates); ?>">
                        <input type="hidden" name="working_dates_capacity" id="cbp_working_dates_capacity" value="<?php echo esc_attr($working_dates_capacity); ?>">
                    </div>
                </p>
            </div>

            <div class="cbp-form-section">
                <h2 class="cbp-section-title">الحد الأقصى للحجوزات يومياً</h2>
                <p class="cbp-admin-hint small">عدد الحجوزات المسموح به لكل يوم في هذه العيادة. يُوزَّع تلقائياً على كل المواعيد (مثلاً 50 ÷ عدد المواعيد). اترك 0 لعدم تحديد حد (ميعاد واحد لكل وقت).</p>
                <p class="cbp-field cbp-field-inline">
                    <label for="cbp_max_bookings_per_day">الحد الأقصى للحجوزات يومياً</label>
                    <input type="number" name="max_bookings_per_day" id="cbp_max_bookings_per_day" value="<?php echo esc_attr($max_bookings_per_day); ?>" min="0" step="1" style="width:100px;" placeholder="0 = بدون حد">
                </p>
            </div>

            <div class="cbp-form-section">
                <h2 class="cbp-section-title">الأسعار الافتراضية</h2>
                <p class="cbp-admin-hint small">تُستخدم إن لم تُحدد سعراً مختلفاً لكل ميعاد.</p>
                <p class="cbp-field cbp-field-inline">
                    <label for="cbp_price_normal">عادي (ج.م)</label>
                    <input type="number" name="price_normal_default" id="cbp_price_normal" value="<?php echo esc_attr($price_normal); ?>" step="0.01" min="0" style="width:100px;">
                </p>
                <p class="cbp-field cbp-field-inline">
                    <label for="cbp_price_urgent">مستعجل (ج.م)</label>
                    <input type="number" name="price_urgent_default" id="cbp_price_urgent" value="<?php echo esc_attr($price_urgent); ?>" step="0.01" min="0" style="width:100px;">
                </p>
            </div>

            <p class="submit">
                <button type="submit" name="save_clinic" class="button button-primary button-hero"><?php echo $clinic ? 'حفظ' : 'إضافة العيادة'; ?></button>
            </p>
        </form>

        <script>
        jQuery(function($){
            var $hidden = $('#cbp_working_dates');
            var $capHidden = $('#cbp_working_dates_capacity');
            var $listEl = $('#cbp_working_dates_list');
            var $datePick = $('#cbp_working_date_pick');
            if (!$hidden.length || !$listEl.length) return;
            var list = [];
            var capacities = {};
            (function(){
                var raw = $capHidden.val();
                if (!raw) return;
                raw = String(raw).replace(/&quot;/g, '"').replace(/&amp;/g, '&');
                try { capacities = JSON.parse(raw) || {}; } catch(e) {}
            })();
            function parseDates(val){
                if (!val || !String(val).trim()) return [];
                return String(val).trim().split(/[\s,،]+/).map(function(d){ return d.trim(); }).filter(function(d){ return /^\d{4}-\d{2}-\d{2}$/.test(d); });
            }
            function syncHidden(){
                $hidden.val(list.join(','));
                var capOut = {};
                list.forEach(function(d){ if (capacities[d] !== undefined && capacities[d] !== '') capOut[d] = Math.max(0, parseInt(capacities[d], 10) || 0); });
                $capHidden.val(JSON.stringify(capOut));
            }
            function renderList(){
                var html = '';
                list.forEach(function(d){
                    var cap = capacities[d] !== undefined && capacities[d] !== '' ? capacities[d] : '';
                    html += '<span class="cbp-working-date-chip">' + d + ' <label>العدد:</label><input type="number" min="0" class="cbp-date-capacity" data-date="' + d + '" value="' + (cap !== '' ? cap : '') + '" placeholder="—"> <button type="button" class="cbp-remove-date" data-date="' + d + '" aria-label="حذف">×</button></span>';
                });
                $listEl.html(html);
            }
            list = parseDates($hidden.val() || '');
            renderList();
            syncHidden();
            $(document).on('click', '#cbp_add_working_date', function(e){
                e.preventDefault();
                e.stopPropagation();
                var d = $datePick.val();
                if (!d) return;
                if (list.indexOf(d) === -1) {
                    list.push(d);
                    list.sort();
                    if (capacities[d] === undefined) capacities[d] = '';
                    renderList();
                    syncHidden();
                }
            });
            $(document).on('click', '.cbp-remove-date', function(e){
                e.preventDefault();
                e.stopPropagation();
                var d = $(this).attr('data-date');
                if (!d) return;
                list = list.filter(function(x){ return x !== d; });
                delete capacities[d];
                renderList();
                syncHidden();
            });
            $(document).on('change input', '.cbp-date-capacity', function(){
                var d = $(this).attr('data-date');
                var v = $(this).val();
                capacities[d] = v;
                syncHidden();
            });
        });
        </script>

        <?php if ($edit_id) : ?>
        <div class="cbp-form-section cbp-form-section-optional">
            <h2 class="cbp-section-title">أسعار كل ميعاد <span class="description">(اختياري)</span></h2>
            <p class="cbp-admin-hint small">حدّد المواعيد والأسعار براحتك. الميعاد قابل للتعديل أو الحذف. إن تركت السعر فارغاً يُستخدم السعر الافتراضي للعيادة.</p>
            <form method="post" id="cbp_slot_prices_form">
                <?php wp_nonce_field('cbp_save_slots_' . $edit_id, 'cbp_save_slots_nonce'); ?>
                <input type="hidden" name="clinic_id" value="<?php echo esc_attr($edit_id); ?>">
                <p>
                    <button type="button" class="button" id="cbp_load_slot_prices">عرض المواعيد المحفوظة</button>
                    <button type="button" class="button" id="cbp_suggest_slots">اقتراح مواعيد من أوقات العمل</button>
                </p>
                <div id="cbp_slot_prices_table" style="display:none;">
                    <table class="widefat striped" style="max-width:480px;">
                        <thead><tr><th>الميعاد</th><th>عادي (ج.م)</th><th>مستعجل (ج.م)</th><th>العدد المتاح</th><th style="width:70px;"></th></tr></thead>
                        <tbody id="cbp_slot_prices_body"></tbody>
                    </table>
                    <p class="cbp-add-slot">
                        <input type="time" id="cbp_new_slot_time" value="10:00" step="300">
                        <input type="number" step="0.01" min="0" id="cbp_new_slot_normal" placeholder="عادي" class="small-text" style="width:70px;">
                        <input type="number" step="0.01" min="0" id="cbp_new_slot_urgent" placeholder="مستعجل" class="small-text" style="width:70px;">
                        <input type="number" min="1" id="cbp_new_slot_capacity" placeholder="1" class="small-text" style="width:60px;" title="العدد المتاح لهذا الميعاد">
                        <button type="button" class="button" id="cbp_add_slot_row">+ إضافة ميعاد</button>
                    </p>
                    <p class="submit">
                        <button type="submit" name="save_slot_prices" class="button button-primary">حفظ الأسعار</button>
                    </p>
                </div>
            </form>
        </div>
        <script>
        jQuery(function($){
            var slotIndex = 0;
            function escapeAttr(s){ return (s+'').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
            function rowHtml(idx, time, priceNormal, priceUrgent, capacity){
                var cap = capacity !== undefined && capacity !== null && capacity !== '' ? escapeAttr(String(capacity)) : '1';
                return '<tr data-idx="'+idx+'">'+
                    '<td><input type="time" name="slots['+idx+'][time]" value="'+escapeAttr(time)+'" class="small-text" style="width:90px;" step="300"></td>'+
                    '<td><input type="number" step="0.01" min="0" name="slots['+idx+'][normal]" value="'+escapeAttr(priceNormal)+'" class="small-text" placeholder="—" style="width:70px;"></td>'+
                    '<td><input type="number" step="0.01" min="0" name="slots['+idx+'][urgent]" value="'+escapeAttr(priceUrgent)+'" class="small-text" placeholder="—" style="width:70px;"></td>'+
                    '<td><input type="number" min="1" name="slots['+idx+'][capacity]" value="'+cap+'" class="small-text" placeholder="1" style="width:60px;" title="العدد المتاح"></td>'+
                    '<td><button type="button" class="button button-small cbp-remove-slot-row">حذف</button></td></tr>';
            }
            function loadSlots(){
                var clinicId = <?php echo (int) $edit_id; ?>;
                $.post(ajaxurl, { action: 'cbp_admin_get_slots', clinic_id: clinicId }, function(res){
                    var d = typeof res === 'string' ? JSON.parse(res) : res;
                    var html = '';
                    slotIndex = 0;
                    (d.slots || []).forEach(function(s){
                        html += rowHtml(slotIndex++, s.time || '10:00', s.price_normal != null ? s.price_normal : '', s.price_urgent != null ? s.price_urgent : '', s.capacity != null ? s.capacity : 1);
                    });
                    $('#cbp_slot_prices_body').html(html);
                    $('#cbp_slot_prices_table').show();
                });
            }
            function addSuggestedSlots(){
                var clinicId = <?php echo (int) $edit_id; ?>;
                $.post(ajaxurl, { action: 'cbp_admin_get_suggested_slots', clinic_id: clinicId }, function(res){
                    var d = typeof res === 'string' ? JSON.parse(res) : res;
                    var existing = {};
                    $('#cbp_slot_prices_body tr').each(function(){ existing[$(this).find('input[name*="[time]"]').val()] = 1; });
                    (d.slots || []).forEach(function(s){
                        var t = (s.time || '10:00').substring(0,5);
                        if (!existing[t]) {
                            $('#cbp_slot_prices_body').append(rowHtml(slotIndex++, t, s.price_normal != null ? s.price_normal : '', s.price_urgent != null ? s.price_urgent : '', s.capacity != null ? s.capacity : 1));
                            existing[t] = 1;
                        }
                    });
                });
            }
            $('#cbp_load_slot_prices').on('click', loadSlots);
            $('#cbp_suggest_slots').on('click', addSuggestedSlots);
            $(document).on('click', '#cbp_add_slot_row', function(){
                var t = $('#cbp_new_slot_time').val() || '10:00';
                var n = $('#cbp_new_slot_normal').val() || '';
                var u = $('#cbp_new_slot_urgent').val() || '';
                var cap = $('#cbp_new_slot_capacity').val();
                if (!t.match(/^\d{1,2}:\d{2}$/)) t = '10:00';
                $('#cbp_slot_prices_body').append(rowHtml(slotIndex++, t, n, u, cap || '1'));
            });
            $(document).on('click', '.cbp-remove-slot-row', function(){ $(this).closest('tr').remove(); });
            loadSlots();
        });
        </script>
        <?php endif; ?>
    </div>
    <?php
}

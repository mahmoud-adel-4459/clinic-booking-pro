<?php
/** Returns only the account form markup (for use inside [cbp_app]). */
function cbp_get_account_form_markup(){
    ob_start();
    ?>
        <div class="cbp-account-head">
            <h2 class="cbp-account-title">حسابي</h2>
            <p class="cbp-account-desc">سجّل دخولك أو أنشئ حساباً جديداً لحفظ حجوزاتك ومتابعتها.</p>
        </div>
        <div class="cbp-card cbp-auth-card">
            <div class="cbp-auth-tabs" role="tablist">
                <button type="button" class="cbp-auth-tab active" data-tab="register" role="tab" aria-selected="true">إنشاء حساب</button>
                <button type="button" class="cbp-auth-tab" data-tab="login" role="tab" aria-selected="false">دخول</button>
            </div>
            <div id="cbp_panel_register" class="cbp-auth-panel active" role="tabpanel">
                <p class="cbp-auth-hint">أدخل بياناتك لإنشاء حساب جديد. رقم الموبايل يُستخدم لاحقاً في الدخول.</p>
                <div class="cbp-form-row">
                    <label for="cbp_reg_name">الاسم الكامل</label>
                    <input type="text" id="cbp_reg_name" placeholder="الاسم">
                </div>
                <div class="cbp-form-row">
                    <label for="cbp_reg_phone">رقم الهاتف</label>
                    <input type="text" id="cbp_reg_phone" placeholder="01xxxxxxxxx">
                </div>
                <div class="cbp-form-row">
                    <label for="cbp_reg_email">البريد الإلكتروني (اختياري)</label>
                    <input type="email" id="cbp_reg_email" placeholder="info@bookdocktorna.com">
                </div>
                <div class="cbp-form-row">
                    <label for="cbp_reg_password">كلمة المرور (6 أحرف على الأقل)</label>
                    <input type="password" id="cbp_reg_password" placeholder="••••••••">
                </div>
                <button type="button" id="cbp_btn_register" class="cbp-submit-btn">تسجيل الحساب</button>
                <span id="cbp_reg_msg" class="cbp-msg"></span>
            </div>
            <div id="cbp_panel_login" class="cbp-auth-panel" role="tabpanel">
                <p class="cbp-auth-hint">أدخل رقم الموبايل أو البريد الإلكتروني مع كلمة المرور.</p>
                <div class="cbp-form-row">
                    <label for="cbp_login_input">رقم الهاتف أو البريد</label>
                    <input type="text" id="cbp_login_input" placeholder="01xxxxxxxxx أو info@bookdocktorna.com">
                </div>
                <div class="cbp-form-row">
                    <label for="cbp_login_password">كلمة المرور</label>
                    <input type="password" id="cbp_login_password" placeholder="••••••••">
                </div>
                <button type="button" id="cbp_btn_login" class="cbp-submit-btn">دخول</button>
                <span id="cbp_login_msg" class="cbp-msg"></span>
            </div>
        </div>
    <script>
    jQuery(function($){
        $('.cbp-auth-tab').on('click', function(){
            $('.cbp-auth-tab').removeClass('active');
            $('.cbp-auth-panel').removeClass('active');
            $(this).addClass('active');
            var t = $(this).data('tab');
            $('#cbp_panel_' + t).addClass('active');
        });
        $('#cbp_btn_register').on('click', function(){
            var name = $('#cbp_reg_name').val().trim();
            var phone = $('#cbp_reg_phone').val().replace(/\s/g,'').replace(/[^0-9]/g,'');
            var email = $('#cbp_reg_email').val().trim();
            var password = $('#cbp_reg_password').val();
            var $msg = $('#cbp_reg_msg');
            if (!name || !phone || !password) {
                $msg.removeClass('success').addClass('error').text('أدخل الاسم ورقم الهاتف وكلمة المرور');
                return;
            }
            if (name.length < 2) {
                $msg.removeClass('success').addClass('error').text('الاسم يجب أن يكون حرفين على الأقل');
                return;
            }
            if (name.length > 100) {
                $msg.removeClass('success').addClass('error').text('الاسم طويل جداً');
                return;
            }
            if (phone.length !== 11 || phone.substring(0,2) !== '01') {
                $msg.removeClass('success').addClass('error').text('رقم الهاتف غير صحيح. استخدم 11 رقماً يبدأ بـ 01 (مثال: 01234567890)');
                return;
            }
            if (!/^01[0125][0-9]{8}$/.test(phone)) {
                $msg.removeClass('success').addClass('error').text('رقم الهاتف غير صحيح. يجب أن يبدأ بـ 010 أو 011 أو 012 أو 015');
                return;
            }
            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                $msg.removeClass('success').addClass('error').text('البريد الإلكتروني غير صحيح');
                return;
            }
            if (password.length < 6) {
                $msg.removeClass('success').addClass('error').text('كلمة المرور 6 أحرف على الأقل');
                return;
            }
            $msg.text('جاري التسجيل...');
            $.post(cbp_ajax.ajaxurl, { action: 'cbp_register', name: name, phone: phone, email: email, password: password }, function(res){
                var d = typeof res === 'string' ? JSON.parse(res) : res;
                if (d.ok) {
                    $msg.removeClass('error').addClass('success').text(d.msg || 'تم إنشاء الحساب');
                    setTimeout(function(){ location.reload(); }, 1000);
                } else {
                    $msg.removeClass('success').addClass('error').text(d.msg || 'حدث خطأ');
                }
            });
        });
        $('#cbp_btn_login').on('click', function(){
            var login = $('#cbp_login_input').val().trim();
            var password = $('#cbp_login_password').val();
            var $msg = $('#cbp_login_msg');
            if (!login || !password) {
                $msg.removeClass('success').addClass('error').text('أدخل رقم الهاتف أو البريد وكلمة المرور');
                return;
            }
            $msg.removeClass('success').addClass('error').text('');
            $msg.text('جاري الدخول...');
            $.post(cbp_ajax.ajaxurl, { action: 'cbp_login', login: login, password: password })
                .done(function(res){
                    var d;
                    try { d = typeof res === 'string' ? JSON.parse(res) : res; } catch(e) { d = { ok: false, msg: 'استجابة غير صحيحة من الخادم' }; }
                    if (d.ok) {
                        $msg.removeClass('error').addClass('success').text(d.msg || 'تم الدخول');
                        setTimeout(function(){ location.reload(); }, 800);
                    } else {
                        $msg.removeClass('success').addClass('error').text(d.msg || 'بيانات الدخول غير صحيحة');
                    }
                })
                .fail(function(){
                    $msg.removeClass('success').addClass('error').text('حدث خطأ في الاتصال. جرّب مرة أخرى.');
                });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

function cbp_account_page(){
    cbp_enqueue_front_assets();
    $patient = cbp_get_current_patient();
    if ($patient) {
        $booking_url = esc_url(cbp_get_booking_page_url());
        $bookings_url = esc_url(cbp_get_my_bookings_page_url());
        $logout_url = esc_url(wp_logout_url(cbp_get_account_page_url()));
        $avatar_url = !empty($patient->avatar) ? esc_url($patient->avatar) : '';
        $phone = isset($patient->phone) ? esc_html($patient->phone) : '—';
        $email = !empty($patient->email) ? esc_html($patient->email) : '';
        $has_email = !empty($email);
        $edit_url = esc_url(cbp_get_booking_page_url()); /* التطبيق فيه تعديل الملف الشخصي */

        $avatar_html = $avatar_url
            ? '<img src="' . $avatar_url . '" alt="" class="cbp-profile-photo-img">'
            : '<span class="cbp-profile-photo-initial">' . esc_html(mb_substr($patient->name, 0, 1)) . '</span>';

        $verified = '<div class="cbp-profile-verified">';
        $verified .= '<div class="cbp-profile-verified-item"><span class="cbp-profile-verified-label">رقم الموبايل</span><span class="cbp-profile-verified-check" aria-hidden="true">✓</span></div>';
        $verified .= '<div class="cbp-profile-verified-item"><span class="cbp-profile-verified-label">' . ($has_email ? 'البريد الإلكتروني' : 'البريد غير مضاف') . '</span>' . ($has_email ? '<span class="cbp-profile-verified-check" aria-hidden="true">✓</span>' : '<span class="cbp-profile-verified-none">—</span>') . '</div>';
        $verified .= '</div>';

        return '<div class="cbp-booking-wrap"><div class="cbp-profile-card">' .
            '<div class="cbp-profile-avatar-wrap">' .
            '<div class="cbp-profile-avatar">' . $avatar_html . '</div>' .
            '<h2 class="cbp-profile-name">' . esc_html($patient->name) . '</h2>' .
            '<p class="cbp-profile-meta">عضو مسجّل</p>' .
            '</div>' .
            '<div class="cbp-profile-verified-section">' .
            '<h3 class="cbp-profile-verified-heading">معلومات مؤكدة</h3>' .
            $verified .
            '</div>' .
            '<div class="cbp-profile-actions">' .
            '<a href="' . $booking_url . '" class="cbp-account-action-btn cbp-account-action-primary">حجز موعد جديد</a>' .
            '<a href="' . $bookings_url . '" class="cbp-account-action-btn cbp-account-action-secondary">حجوزاتي</a>' .
            '</div>' .
            '<p class="cbp-account-logout-wrap"><a href="' . $logout_url . '" class="cbp-account-logout">تسجيل الخروج</a></p>' .
            '</div></div>';
    }
    return '<div class="cbp-booking-wrap"><div class="cbp-account-page">' . cbp_get_account_form_markup() . '</div></div>';
}

function cbp_my_bookings_lookup_form($in_app = false) {
    $account_url = cbp_get_account_page_url();
    ob_start();
    ?>
    <div class="cbp-booking-wrap">
        <div class="cbp-card">
            <div class="cbp-step-title"><span class="cbp-step-num">1</span> عرض الحجوزات بالاسم ورقم الموبايل</div>
            <p class="cbp-empty" style="margin-bottom:1rem;">أدخل رقم الموبايل والاسم للبحث عن حجوزاتك.</p>
            <form id="cbp_lookup_bookings_form" class="cbp-lookup-form">
                <div class="cbp-form-row">
                    <label for="cbp_lookup_phone">رقم الموبايل</label>
                    <input type="text" id="cbp_lookup_phone" name="phone" placeholder="01xxxxxxxxx" required dir="ltr">
                </div>
                <div class="cbp-form-row">
                    <label for="cbp_lookup_name">الاسم (للتأكيد)</label>
                    <input type="text" id="cbp_lookup_name" name="name" placeholder="الاسم كما في الحساب">
                </div>
                <button type="submit" class="cbp-submit-btn">بحث عن الحجوزات</button>
                <span id="cbp_lookup_msg" class="cbp-msg"></span>
            </form>
            <div id="cbp_lookup_result" class="cbp-lookup-result" style="margin-top:1.25rem; display:none;"></div>
            <p style="margin-top:1rem; font-size:0.9rem; color:#64748b;">لديك حساب؟ <?php if ($in_app): ?><a href="#" data-page="auth">تسجيل الدخول</a><?php else: ?><a href="<?php echo esc_url($account_url); ?>">تسجيل الدخول</a><?php endif; ?></p>
        </div>
    </div>
    <script>
    jQuery(function($){
        $('#cbp_lookup_bookings_form').on('submit', function(e){
            e.preventDefault();
            var phone = $('#cbp_lookup_phone').val().replace(/\s/g,'').replace(/[^0-9]/g,'');
            var name = $('#cbp_lookup_name').val().trim();
            var $msg = $('#cbp_lookup_msg');
            var $result = $('#cbp_lookup_result');
            if (phone.length !== 11 || !/^01[0125][0-9]{8}$/.test(phone)) {
                $msg.removeClass('success').addClass('error').text('رقم الهاتف غير صحيح. استخدم 11 رقماً يبدأ بـ 010 أو 011 أو 012 أو 015');
                return;
            }
            $msg.removeClass('error success').text('جاري البحث...');
            $result.hide().empty();
            $.post(cbp_ajax.ajaxurl, { action: 'cbp_lookup_bookings', phone: phone, name: name }, function(res){
                var d = typeof res === 'string' ? JSON.parse(res) : res;
                $msg.removeClass('error success');
                if (d.ok) {
                    $msg.text('');
                    $result.html(d.html).show();
                } else {
                    $msg.addClass('error').text(d.msg || 'حدث خطأ');
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

function cbp_my_bookings_page($in_app = false){
    cbp_enqueue_front_assets();
    global $wpdb;
    $patient = cbp_get_current_patient();
    if (!$patient) {
        return cbp_my_bookings_lookup_form($in_app);
    }
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT a.*, c.name as clinic_name FROM {$wpdb->prefix}cbp_appointments a " .
        "LEFT JOIN {$wpdb->prefix}cbp_clinics c ON c.id = a.clinic_id " .
        "WHERE a.patient_id = %d AND (a.status IS NULL OR a.status != 'cancelled') ORDER BY a.booking_date DESC, a.booking_time DESC",
        $patient->id
    ));
    ob_start();
    ?>
    <div class="cbp-booking-wrap">
        <div class="cbp-card">
            <div class="cbp-step-title"><span class="cbp-step-num">1</span> حجوزاتي</div>
            <?php if (empty($rows)): ?>
                <p class="cbp-empty">لا توجد حجوزات. <?php if ($in_app): ?><a href="#" data-page="booking">حجز موعد جديد</a><?php else: ?><a href="<?php echo esc_url(cbp_get_booking_page_url()); ?>">حجز موعد جديد</a><?php endif; ?></p>
            <?php else: ?>
                <div id="cbp_cancel_success_msg" class="cbp-cancel-success-msg" style="display:none;" role="alert"></div>
                <div class="cbp-bookings-list">
                    <?php foreach ($rows as $r):
                        $time_display = date('H:i', strtotime($r->booking_time));
                        $type_label = $r->booking_type === 'urgent' ? 'مستعجل' : 'عادي';
                        $status_label = ($r->status === 'confirmed') ? 'مؤكد' : 'في الانتظار';
                        $status_class = ($r->status === 'confirmed') ? 'cbp-booking-status-confirmed' : 'cbp-booking-status-pending';
                    ?>
                    <div class="cbp-booking-card" data-booking-id="<?php echo esc_attr($r->id); ?>">
                        <div class="cbp-booking-card-main">
                            <div class="cbp-booking-card-row cbp-booking-card-header">
                                <span class="cbp-booking-card-date"><?php echo esc_html($r->booking_date); ?></span>
                                <span class="cbp-booking-card-time"><?php echo esc_html($time_display); ?></span>
                            </div>
                            <div class="cbp-booking-card-row">
                                <span class="cbp-booking-card-label">العيادة</span>
                                <span class="cbp-booking-card-value"><?php echo esc_html($r->clinic_name ?: '-'); ?></span>
                            </div>
                            <div class="cbp-booking-card-row cbp-booking-card-meta">
                                <span class="cbp-booking-card-type"><?php echo esc_html($type_label); ?></span>
                                <span class="cbp-booking-card-price"><?php echo esc_html($r->price); ?> ج.م</span>
                            </div>
                            <div class="cbp-booking-card-row">
                                <span class="cbp-booking-status <?php echo esc_attr($status_class); ?>"><?php echo esc_html($status_label); ?></span>
                            </div>
                        </div>
                        <div class="cbp-booking-card-actions">
                            <button type="button" class="cbp-booking-cancel-btn" data-booking-id="<?php echo esc_attr($r->id); ?>" aria-label="إلغاء الحجز">إلغاء الحجز</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

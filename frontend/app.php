<?php
if (!defined('ABSPATH')) exit;

function cbp_app_page() {
    cbp_enqueue_front_assets();
    $patient = cbp_get_current_patient();
    $logged_in = !empty($patient);
    $avatar_url = ($logged_in && !empty($patient->avatar)) ? esc_url($patient->avatar) : '';

    $auth_content = $logged_in
        ? '<div class="cbp-card"><p class="cbp-empty">مرحباً، <strong>' . esc_html($patient->name) . '</strong>. <a href="#" data-page="booking">حجز موعد</a> | <a href="#" data-page="mybookings">حجوزاتي</a></p></div>'
        : '<div class="cbp-booking-wrap">' . cbp_get_account_form_markup() . '</div>';

    $default_section = $logged_in ? 'booking' : 'auth';
    $page_auth_class = ($default_section === 'auth') ? 'cbp-page-section active' : 'cbp-page-section';
    $page_booking_class = ($default_section === 'booking') ? 'cbp-page-section active' : 'cbp-page-section';
    $page_mybookings_class = 'cbp-page-section';
    $page_profile_class = 'cbp-page-section';
    $page_profileview_class = 'cbp-page-section';

    ob_start();
    ?>
    <div class="cbp-app" data-cbp-logged-in="<?php echo $logged_in ? '1' : '0'; ?>" dir="rtl">
        <header class="cbp-app-header">
            <div class="cbp-app-header-inner">
                <div class="cbp-app-logo-wrap">
                    <img src="<?php echo esc_url(CBP_URL . 'assets/images/logo.png'); ?>" alt="" class="cbp-app-logo-img">
                </div>
                <div class="cbp-app-nav cbp-app-nav-user" id="cbpNavUser" style="<?php echo $logged_in ? '' : 'display:none;'; ?>">
                    <span class="cbp-app-header-username" id="cbpHeaderUsername"><?php echo $logged_in ? esc_html($patient->name) : ''; ?></span>
                    <button type="button" class="cbp-app-profile-btn" id="cbpProfileBtn" aria-label="فتح القائمة">
                        <img src="<?php echo $avatar_url ?: ''; ?>" alt="" class="cbp-app-avatar-img" id="cbpHeaderAvatar" style="<?php echo $avatar_url ? '' : 'display:none;'; ?>">
                        <span class="cbp-app-avatar-icon" id="cbpHeaderAvatarIcon" style="<?php echo $avatar_url ? 'display:none;' : ''; ?>"><?php echo cbp_svg_user_icon(); ?></span>
                    </button>
                </div>
            </div>
        </header>

        <div class="cbp-app-body">
            <aside class="cbp-app-sidebar" id="cbpSidebar">
                <div class="cbp-app-sidebar-card cbp-sidebar-user" id="cbpSidebarUser" style="<?php echo $logged_in ? '' : 'display:none;'; ?>">
                    <div class="cbp-app-profile-menu-head">
                        <img src="<?php echo $avatar_url ?: ''; ?>" alt="" class="cbp-app-profile-menu-avatar" id="cbpMenuAvatar" style="<?php echo $avatar_url ? '' : 'display:none;'; ?>">
                        <span class="cbp-app-profile-menu-avatar cbp-app-avatar-placeholder" id="cbpMenuAvatarPlaceholder" style="<?php echo $avatar_url ? 'display:none;' : ''; ?>"><?php echo cbp_svg_user_icon(); ?></span>
                        <span class="cbp-app-profile-menu-name" id="cbpMenuName"><?php echo $logged_in ? esc_html($patient->name) : ''; ?></span>
                    </div>
                    <a href="#" class="cbp-app-profile-menu-item" data-page="profileview"><span class="cbp-app-menu-ico">👤</span> الحساب</a>
                    <a href="#" class="cbp-app-profile-menu-item" data-page="profile"><span class="cbp-app-menu-ico">✏️</span> تعديل الملف الشخصي</a>
                    <a href="#" class="cbp-app-profile-menu-item" data-page="mybookings"><span class="cbp-app-menu-ico">📋</span> حجوزاتي</a>
                    <a href="#" class="cbp-app-profile-menu-item" data-page="booking"><span class="cbp-app-menu-ico">📅</span> حجز موعد</a>
                    <button type="button" class="cbp-app-profile-menu-item cbp-app-menu-logout" id="cbp_btn_logout"><span class="cbp-app-menu-ico">🚪</span> خروج</button>
                </div>
                <div class="cbp-app-sidebar-card cbp-sidebar-guest" id="cbpSidebarGuest" style="<?php echo $logged_in ? 'display:none;' : ''; ?>">
                    <a href="#" class="cbp-app-profile-menu-item" data-page="auth"><span class="cbp-app-menu-ico">🔐</span> تسجيل / دخول</a>
                    <a href="#" class="cbp-app-profile-menu-item" data-page="mybookings"><span class="cbp-app-menu-ico">📋</span> حجوزاتي</a>
                </div>
            </aside>
            <div class="cbp-sidebar-backdrop" id="cbpSidebarBackdrop" aria-hidden="true"></div>

            <main class="cbp-app-main">
            <div id="cbpPageAuth" class="<?php echo esc_attr($page_auth_class); ?>">
                <?php echo $auth_content; ?>
            </div>
            <div id="cbpPageBooking" class="<?php echo esc_attr($page_booking_class); ?>">
                <?php echo cbp_booking_page(); ?>
            </div>
            <div id="cbpPageMybookings" class="<?php echo esc_attr($page_mybookings_class); ?>">
                <?php echo cbp_my_bookings_page(true); ?>
            </div>
            <div id="cbpPageProfileview" class="<?php echo esc_attr($page_profileview_class); ?>">
                <?php echo cbp_app_profile_view_markup($patient); ?>
            </div>
            <div id="cbpPageProfile" class="<?php echo esc_attr($page_profile_class); ?>">
                <?php echo cbp_get_profile_edit_markup($patient); ?>
            </div>
            </main>
        </div>

        <nav class="cbp-quick-nav" id="cbpQuickNav" aria-label="تنقل سريع">
            <a href="#" class="cbp-quick-nav-item" data-page="booking" title="حجز جديد">
                <span class="cbp-quick-nav-icon">📅</span>
                <span class="cbp-quick-nav-label">حجز جديد</span>
            </a>
            <a href="#" class="cbp-quick-nav-item" data-page="mybookings" title="حجوزاتي">
                <span class="cbp-quick-nav-icon">📋</span>
                <span class="cbp-quick-nav-label">حجوزاتي</span>
            </a>
            <a href="#" class="cbp-quick-nav-item" data-page="<?php echo $logged_in ? 'profileview' : 'auth'; ?>" title="<?php echo $logged_in ? 'الحساب' : 'دخول'; ?>">
                <span class="cbp-quick-nav-icon">👤</span>
                <span class="cbp-quick-nav-label"><?php echo $logged_in ? 'الحساب' : 'دخول'; ?></span>
            </a>
        </nav>

        <footer class="cbp-app-footer" id="cbpAppFooter">
            <div class="cbp-app-footer-inner">
                <p class="cbp-app-footer-tagline">عيادة د. محمد محمد اسماعيل — استاذ السكري والغدد الصماء</p>
                <p class="cbp-app-footer-copy">الحقوق محفوظة لدى <a href="https://www.qeematech.net/" target="_blank" rel="noopener">قيمة تك</a> — من تطوير <a href="https://github.com/mahmoud-adel-4459" target="_blank" rel="noopener">Mahmoud Diab</a></p>
            </div>
        </footer>
    </div>

    <script>
    jQuery(function($){
        var $app = $('.cbp-app');
        if (!$app.length) return;

        function showPage(pageId) {
            $('#cbpSidebar').removeClass('open');
            $app.find('.cbp-page-section').removeClass('active');
            var id = 'cbpPage' + pageId.charAt(0).toUpperCase() + pageId.slice(1);
            $app.find('#' + id).addClass('active');
            $app.find('.cbp-quick-nav-item').removeClass('active').filter('[data-page="' + pageId + '"]').addClass('active');
        }

        $('#cbpProfileBtn').on('click', function(e){
            e.stopPropagation();
            $('#cbpSidebar').toggleClass('open');
        });
        $(document).on('click', function(e){
            if (!$(e.target).closest('#cbpSidebar, #cbpProfileBtn').length)
                $('#cbpSidebar').removeClass('open');
        });
        $('#cbpSidebarBackdrop').on('click', function(){
            $('#cbpSidebar').removeClass('open');
        });

        $app.on('click', '[data-page]', function(e){
            e.preventDefault();
            var page = $(this).data('page');
            var loggedIn = $app.attr('data-cbp-logged-in') === '1';
            if (page === 'mybookings' && !loggedIn) {
                var $banner = $('#cbpAuthRequiredBanner');
                if (!$banner.length) {
                    $banner = $('<div id="cbpAuthRequiredBanner" class="cbp-auth-required-banner" role="alert">يجب تسجيل الدخول أولاً لعرض حجوزاتك.</div>');
                    $('#cbpPageAuth').prepend($banner);
                }
                $banner.show().text('يجب تسجيل الدخول أولاً لعرض حجوزاتك.');
                showPage('auth');
                return;
            }
            if (page === 'booking' && !loggedIn) {
                var $banner = $('#cbpAuthRequiredBanner');
                if (!$banner.length) {
                    $banner = $('<div id="cbpAuthRequiredBanner" class="cbp-auth-required-banner" role="alert"></div>');
                    $('#cbpPageAuth').prepend($banner);
                }
                $banner.show().text('يجب تسجيل الدخول أولاً لحجز موعد.');
                showPage('auth');
                return;
            }
            $('#cbpAuthRequiredBanner').hide();
            if (page) showPage(page);
        });

        var $activeSection = $app.find('.cbp-page-section.active');
        if ($activeSection.length) {
            var id = $activeSection.attr('id') || '';
            var pageId = id.replace('cbpPage', '').toLowerCase();
            if (pageId) pageId = pageId.charAt(0).toLowerCase() + pageId.slice(1);
            $app.find('.cbp-quick-nav-item').removeClass('active').filter('[data-page="' + pageId + '"]').addClass('active');
        }

        $('#cbp_btn_logout').on('click', function(){
            $.post(cbp_ajax.ajaxurl, { action: 'cbp_logout' }, function(){
                location.reload();
            });
        });

        (function(){
            var ptrStartY = 0, ptrPulled = false, PTR_THRESHOLD = 70;
            $app.on('touchstart', function(e){
                if (e.touches.length !== 1) return;
                ptrStartY = e.touches[0].pageY;
                ptrPulled = false;
            });
            $app.on('touchmove', function(e){
                if (e.touches.length !== 1 || ptrStartY === 0) return;
                var scrollTop = window.scrollY || document.documentElement.scrollTop;
                if (scrollTop <= 10 && e.touches[0].pageY - ptrStartY > PTR_THRESHOLD) ptrPulled = true;
            });
            $app.on('touchend', function(e){
                if (ptrPulled) {
                    ptrStartY = 0;
                    ptrPulled = false;
                    location.reload();
                }
            });
        })();

        $('#cbp_profile_form').on('submit', function(e){
            e.preventDefault();
            var $form = $(this);
            var $msg = $('#cbp_profile_msg');
            var name = $form.find('[name="name"]').val().trim();
            var phone = $form.find('[name="phone"]').val().replace(/\s/g,'').replace(/[^0-9]/g,'');
            var email = $form.find('[name="email"]').val().trim();
            if (name.length < 2) { $msg.removeClass('success').addClass('error').text('الاسم يجب أن يكون حرفين على الأقل'); return; }
            if (phone.length !== 11 || !/^01[0125][0-9]{8}$/.test(phone)) { $msg.removeClass('success').addClass('error').text('رقم الهاتف غير صحيح'); return; }
            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { $msg.removeClass('success').addClass('error').text('البريد الإلكتروني غير صحيح'); return; }
            $msg.removeClass('error').text('جاري الحفظ...');
            var fd = new FormData(this);
            fd.append('action', 'cbp_update_profile');
            $.ajax({
                url: cbp_ajax.ajaxurl,
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function(res){
                    var d = typeof res === 'string' ? JSON.parse(res) : res;
                    if (d.ok) {
                        $msg.removeClass('error').addClass('success').text(d.msg || 'تم التحديث');
                        if (d.avatar) {
                            $('#cbpHeaderAvatar').attr('src', d.avatar).show();
                            $('#cbpHeaderAvatarIcon').hide();
                            $('#cbpMenuAvatar').attr('src', d.avatar).show();
                            $('#cbpMenuAvatarPlaceholder').hide();
                            $('#cbp_profile_photo_preview').attr('src', d.avatar).show();
                            $('#cbp_profile_photo_placeholder').hide();
                            if ($('#cbp_profile_view_avatar').length) {
                                $('#cbp_profile_view_avatar').attr('src', d.avatar).show();
                                $('#cbp_profile_view_initial').hide();
                            } else if ($('#cbp_profile_view_avatar_wrap').length) {
                                var $wrap = $('#cbp_profile_view_avatar_wrap');
                                var $inner = $wrap.find('.cbp-profile-avatar-inner');
                                var $img = $('<img>').attr('src', d.avatar).addClass('cbp-profile-photo-img').attr('id', 'cbp_profile_view_avatar');
                                if ($inner.length) $inner.empty().append($img);
                                else $wrap.empty().append($img);
                                $('#cbp_profile_view_initial').hide();
                            }
                        }
                        $('#cbpMenuName').text(name);
                        $('#cbpHeaderUsername').text(name);
                        $('#cbp_profile_view_name').text(name);
                        if ($('#cbp_profile_view_initial').length) $('#cbp_profile_view_initial').text(name.charAt(0));
                        showPage('profileview');
                    } else {
                        $msg.removeClass('success').addClass('error').text(d.msg || 'حدث خطأ');
                    }
                },
                error: function(){
                    $msg.removeClass('success').addClass('error').text('حدث خطأ في الاتصال. جرّب مرة أخرى.');
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

function cbp_svg_user_icon() {
    return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
}

function cbp_svg_pencil_icon() {
    return '<svg class="cbp-icon-pencil" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>';
}

/** عرض الملف الشخصي داخل التطبيق (صورة، اسم، معلومات مؤكدة، ملف التحليل، أزرار، تعديل) */
function cbp_app_profile_view_markup($patient) {
    if (!$patient) return '<div class="cbp-card"><p class="cbp-empty">يجب تسجيل الدخول.</p></div>';
    $avatar_url = !empty($patient->avatar) ? esc_url($patient->avatar) : '';
    $has_email = !empty($patient->email);
    $avatar_html = $avatar_url
        ? '<img src="' . $avatar_url . '" alt="" class="cbp-profile-photo-img" id="cbp_profile_view_avatar">'
        : '<span class="cbp-profile-photo-initial" id="cbp_profile_view_initial">' . esc_html(mb_substr($patient->name, 0, 1)) . '</span>';
    $patient_files = cbp_get_patient_files($patient->id);
    ob_start();
    ?>
    <div class="cbp-profile-card cbp-app-profile-view">
        <div class="cbp-profile-avatar-wrap">
            <div class="cbp-profile-avatar" id="cbp_profile_view_avatar_wrap">
                <div class="cbp-profile-avatar-inner"><?php echo $avatar_html; ?></div>
                <a href="#" class="cbp-profile-edit-link cbp-profile-edit-icon" data-page="profile" aria-label="تعديل الملف الشخصي" title="تعديل"><?php echo cbp_svg_pencil_icon(); ?></a>
            </div>
            <h2 class="cbp-profile-name" id="cbp_profile_view_name"><?php echo esc_html($patient->name); ?></h2>
            <p class="cbp-profile-meta">عضو مسجّل</p>
        </div>
        <div class="cbp-profile-verified-section">
            <h3 class="cbp-profile-verified-heading">معلومات مؤكدة</h3>
            <div class="cbp-profile-verified">
                <div class="cbp-profile-verified-item"><span class="cbp-profile-verified-label">رقم الموبايل</span><span class="cbp-profile-verified-check" aria-hidden="true">✓</span></div>
                <div class="cbp-profile-verified-item"><span class="cbp-profile-verified-label"><?php echo $has_email ? 'البريد الإلكتروني' : 'البريد غير مضاف'; ?></span><?php echo $has_email ? '<span class="cbp-profile-verified-check" aria-hidden="true">✓</span>' : '<span class="cbp-profile-verified-none">—</span>'; ?></div>
            </div>
        </div>
        <div class="cbp-profile-analysis-section">
            <h3 class="cbp-profile-verified-heading">ملف التحليل</h3>
            <p class="cbp-profile-analysis-hint">ارفع تحاليلك أو التقارير الطبية ليطّلع عليها الدكتور.</p>
            <div class="cbp-analysis-upload-wrap">
                <label class="cbp-analysis-upload-label">
                    <input type="file" name="analysis_file" id="cbp_analysis_file_input" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx" style="display:none;">
                    <span class="cbp-account-action-btn cbp-account-action-secondary" style="display:inline-block; width:auto;">رفع ملف</span>
                </label>
                <span id="cbp_analysis_upload_msg" class="cbp-msg"></span>
            </div>
            <ul class="cbp-analysis-files-list" id="cbp_analysis_files_list">
                <?php foreach ($patient_files as $f):
                    $file_url = cbp_patient_file_url($f->file_path);
                    $date_str = $f->uploaded_at ? date('Y-m-d', strtotime($f->uploaded_at)) : '';
                ?>
                <li class="cbp-analysis-file-item">
                    <a href="<?php echo esc_url($file_url); ?>" target="_blank" rel="noopener"><?php echo esc_html($f->file_name); ?></a>
                    <?php if ($date_str): ?><span class="cbp-analysis-file-date"><?php echo esc_html($date_str); ?></span><?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php if (empty($patient_files)): ?>
            <p class="cbp-analysis-empty" id="cbp_analysis_empty">لا توجد ملفات مرفوعة.</p>
            <?php endif; ?>
        </div>
        <div class="cbp-profile-actions">
            <a href="#" class="cbp-account-action-btn cbp-account-action-primary" data-page="booking">حجز موعد جديد</a>
            <a href="#" class="cbp-account-action-btn cbp-account-action-secondary" data-page="mybookings">حجوزاتي</a>
        </div>
    </div>
    <script>
    jQuery(function($){
        $('#cbp_analysis_file_input').on('change', function(){
            var input = this;
            if (!input.files || !input.files[0]) return;
            var $msg = $('#cbp_analysis_upload_msg');
            $msg.removeClass('error success').text('جاري الرفع...');
            var fd = new FormData();
            fd.append('action', 'cbp_upload_patient_file');
            fd.append('file', input.files[0]);
            $.ajax({
                url: cbp_ajax.ajaxurl,
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function(res){
                    var d = typeof res === 'string' ? JSON.parse(res) : res;
                    if (d.ok && d.file) {
                        $msg.removeClass('error').addClass('success').text(d.msg || 'تم رفع الملف');
                        $('#cbp_analysis_empty').hide();
                        var li = '<li class="cbp-analysis-file-item"><a href="'+d.file.url+'" target="_blank" rel="noopener">'+d.file.file_name+'</a><span class="cbp-analysis-file-date">الآن</span></li>';
                        $('#cbp_analysis_files_list').append(li);
                        input.value = '';
                    } else {
                        $msg.removeClass('success').addClass('error').text(d.msg || 'حدث خطأ');
                    }
                },
                error: function(){ $msg.removeClass('success').addClass('error').text('حدث خطأ في الرفع'); }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

function cbp_get_profile_edit_markup($patient) {
    if (!$patient) return '<div class="cbp-card"><p class="cbp-empty">يجب تسجيل الدخول.</p></div>';
    $avatar = !empty($patient->avatar) ? esc_url($patient->avatar) : '';
    ob_start();
    ?>
    <div class="cbp-booking-wrap">
        <div class="cbp-card">
            <div class="cbp-step-title"><span class="cbp-step-num">1</span> تعديل الملف الشخصي</div>
            <form id="cbp_profile_form" enctype="multipart/form-data">
                <div class="cbp-profile-photo-wrap">
                    <?php if ($avatar) : ?>
                        <img src="<?php echo $avatar; ?>" alt="" class="cbp-profile-photo-preview" id="cbp_profile_photo_preview">
                        <span class="cbp-profile-photo-placeholder" id="cbp_profile_photo_placeholder" style="display:none;"><?php echo cbp_svg_user_icon(); ?></span>
                    <?php else : ?>
                        <img src="" alt="" class="cbp-profile-photo-preview" id="cbp_profile_photo_preview" style="display:none;">
                        <span class="cbp-profile-photo-placeholder" id="cbp_profile_photo_placeholder"><?php echo cbp_svg_user_icon(); ?></span>
                    <?php endif; ?>
                    <label class="cbp-profile-photo-upload">
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" id="cbp_avatar_input">
                        <span>تغيير الصورة</span>
                    </label>
                </div>
                <div class="cbp-form-row">
                    <label for="cbp_profile_name">الاسم</label>
                    <input type="text" name="name" id="cbp_profile_name" value="<?php echo esc_attr($patient->name); ?>" required>
                </div>
                <div class="cbp-form-row">
                    <label for="cbp_profile_phone">رقم الهاتف</label>
                    <input type="text" name="phone" id="cbp_profile_phone" value="<?php echo esc_attr($patient->phone); ?>" placeholder="01xxxxxxxxx" required>
                </div>
                <div class="cbp-form-row">
                    <label for="cbp_profile_email">البريد الإلكتروني (اختياري)</label>
                    <input type="email" name="email" id="cbp_profile_email" value="<?php echo esc_attr($patient->email ?? ''); ?>" placeholder="info@bookdocktorna.com">
                </div>
                <button type="submit" class="cbp-submit-btn">حفظ التعديلات</button>
                <span id="cbp_profile_msg" class="cbp-msg"></span>
            </form>
        </div>
    </div>
    <script>
    jQuery(function($){
        $('#cbp_avatar_input').on('change', function(){
            var f = this.files[0];
            if (!f || !f.type.match(/^image\//)) return;
            var r = new FileReader();
            r.onload = function(){ $('#cbp_profile_photo_preview').attr('src', r.result).show(); $('#cbp_profile_photo_placeholder').hide(); };
            r.readAsDataURL(f);
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

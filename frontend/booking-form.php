<?php
function cbp_booking_page(){
cbp_enqueue_front_assets();
global $wpdb;
$patient = cbp_get_current_patient();

if (!$patient) {
	ob_start();
	?>
	<div class="cbp-booking-wrap" data-logged-in="0">
		<div class="cbp-card">
			<p class="cbp-empty" style="margin:0;">حجز المواعيد متاح للمستخدمين المسجلين فقط.</p>
			<p style="margin:1rem 0 0 0;"><a href="#" class="cbp-account-action-btn cbp-account-action-primary" data-page="auth" style="display:inline-block;">تسجيل الدخول أو إنشاء حساب</a></p>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

$clinics = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}cbp_clinics");
ob_start();
?>
<div class="cbp-booking-wrap" data-logged-in="1">
	<div class="cbp-logo-card cbp-card" id="cbp_booking_logo">
		<div class="cbp-logo-circle-wrap">
			<div class="cbp-logo-circle">
				<img src="<?= esc_url(CBP_URL . 'assets/images/logo.png') ?>" alt="د. محمد محمد اسماعيل - استاذ السكري والغدد الصماء" class="cbp-logo-img">
			</div>
		</div>
	</div>
	<div class="cbp-card">
		<div class="cbp-step-title"><span class="cbp-step-num">1</span> اختر العيادة</div>
		<div class="cbp-select-wrap">
			<select id="cbp_clinic" name="cbp_clinic">
				<option value="">-- اختر العيادة --</option>
				<?php foreach($clinics as $clinic):
					$notes = isset($clinic->notes) ? $clinic->notes : '';
				?>
				<option value="<?= esc_attr($clinic->id) ?>" data-notes="<?= esc_attr($notes) ?>"><?= esc_html($clinic->name) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div id="cbp_clinic_notes" class="cbp-clinic-notes" style="display:none; margin-top:0.75rem; padding:0.75rem; background:#f1f5f9; border-radius:8px; font-size:0.9rem; color:#334155;"></div>
	</div>

	<div id="cbp_booking_type" class="cbp-card" style="display:none;">
		<div class="cbp-step-title"><span class="cbp-step-num">2</span> نوع الحجز</div>
		<div class="cbp-type-options">
			<div class="cbp-type-option">
				<input type="radio" name="cbp_type" id="cbp_type_normal" value="normal" checked>
				<label for="cbp_type_normal">عادي</label>
			</div>
			<div class="cbp-type-option">
				<input type="radio" name="cbp_type" id="cbp_type_urgent" value="urgent">
				<label for="cbp_type_urgent">مستعجل</label>
			</div>
		</div>
		<p class="cbp-next-wrap"><button type="button" class="cbp-next-btn" id="cbp_next_type">التالي</button></p>
	</div>

	<div id="cbp_dates" class="cbp-card" style="display:none;">
		<div class="cbp-step-title"><span class="cbp-step-num">3</span> اختر اليوم والشهر والسنة</div>
		<div class="cbp-date-picker-wrap">
			<label for="cbp_date_input">التاريخ</label>
			<input type="date" id="cbp_date_input" min="" max="" class="cbp-date-input">
		</div>
		<p class="cbp-date-hint">أو اختر من الأيام المتاحة:</p>
		<div class="cbp-dates-grid" id="cbp_dates_grid"></div>
		<p class="cbp-next-wrap cbp-next-dates-wrap" id="cbp_next_dates_wrap" style="display:none;"><button type="button" class="cbp-next-btn" id="cbp_next_dates">التالي</button></p>
	</div>
	<div id="cbp_slots" class="cbp-card" style="display:none;"></div>

	<div id="cbp_confirm" class="cbp-card" style="display:none;">
		<div class="cbp-step-title"><span class="cbp-step-num">5</span> تأكيد الحجز</div>
		<div class="cbp-confirm-summary" id="cbp_confirm_text"></div>
		<div id="cbp_guest_fields" class="cbp-guest-fields" style="<?= $patient ? 'display:none;' : '' ?>">
			<div class="cbp-form-row">
				<label for="cbp_name">الاسم</label>
				<input type="text" id="cbp_name" placeholder="الاسم الكامل" value="<?= $patient ? esc_attr($patient->name) : '' ?>">
			</div>
			<div class="cbp-form-row">
				<label for="cbp_phone">رقم الهاتف</label>
				<input type="text" id="cbp_phone" placeholder="01xxxxxxxxx" value="<?= $patient ? esc_attr($patient->phone) : '' ?>">
			</div>
		</div>
		<button type="button" id="cbp_submit_booking" class="cbp-submit-btn">تأكيد الحجز</button>
		<span id="cbp_msg" class="cbp-msg"></span>
	</div>

	<div id="cbp_thankyou" class="cbp-card cbp-thankyou-card" style="display:none;">
		<div class="cbp-thankyou-header">
			<span class="cbp-thankyou-icon">✓</span>
			<h2 class="cbp-thankyou-title">شكراً لك</h2>
			<p class="cbp-thankyou-subtitle">تم تسجيل حجزك بنجاح</p>
		</div>
		<div class="cbp-thankyou-details">
			<div class="cbp-thankyou-row"><span class="cbp-thankyou-label">الاسم</span><span id="cbp_ty_name" class="cbp-thankyou-value"></span></div>
			<div class="cbp-thankyou-row"><span class="cbp-thankyou-label">العيادة</span><span id="cbp_ty_clinic" class="cbp-thankyou-value"></span></div>
			<div class="cbp-thankyou-row"><span class="cbp-thankyou-label">التاريخ</span><span id="cbp_ty_date" class="cbp-thankyou-value"></span></div>
			<div class="cbp-thankyou-row"><span class="cbp-thankyou-label">الميعاد</span><span id="cbp_ty_time" class="cbp-thankyou-value"></span></div>
			<div class="cbp-thankyou-row"><span class="cbp-thankyou-label">نوع الحجز</span><span id="cbp_ty_type" class="cbp-thankyou-value"></span></div>
			<div class="cbp-thankyou-row"><span class="cbp-thankyou-label">السعر</span><span id="cbp_ty_price" class="cbp-thankyou-value"></span></div>
		</div>
		<div class="cbp-thankyou-actions">
			<a href="#" class="cbp-thankyou-btn cbp-thankyou-btn-primary" id="cbp_ty_new_booking">حجز موعد آخر</a>
			<a href="<?php echo esc_url(cbp_get_my_bookings_page_url()); ?>" id="cbp_ty_mybookings" class="cbp-thankyou-btn cbp-thankyou-btn-secondary">حجوزاتي</a>
		</div>
	</div>
</div>

<?php
return ob_get_clean();
}

jQuery(function($){

var cbpState = { clinic: '', date: '', slots: [], selectedSlot: null, selectedType: 'normal' };

function cbpLoading(show) {
    if (show) $('.cbp-booking-wrap').addClass('cbp-loading');
    else $('.cbp-booking-wrap').removeClass('cbp-loading');
}

function setDateInputBounds(){
    var today = new Date();
    var y = today.getFullYear(), m = today.getMonth()+1, d = today.getDate();
    var min = y + '-' + (m<10?'0':'') + m + '-' + (d<10?'0':'') + d;
    var max = (y+1) + '-' + (m<10?'0':'') + m + '-' + (d<10?'0':'') + d;
    $('#cbp_date_input').attr('min', min).attr('max', max).val('');
}

function loadDatesAndShow(){
    if (!cbpState.clinic) return;
    setDateInputBounds();
    $('#cbp_dates').show();
    cbpLoading(true);
    $.post(cbp_ajax.ajaxurl, { action: 'cbp_get_dates', clinic: cbpState.clinic }, function(res){
        cbpLoading(false);
        var dates = [];
        try {
            dates = typeof res === 'string' ? JSON.parse(res) : (res || []);
            if (!Array.isArray(dates)) dates = [];
        } catch(e) { dates = []; }
        var html = '';
        dates.forEach(function(d){
            html += '<button type="button" class="cbp-date-btn" data-date="'+d+'">'+d+'</button>';
        });
        $('#cbp_dates_grid').html(html);
        $('#cbp_next_dates_wrap').hide();
    }).fail(function(){
        cbpLoading(false);
        $('#cbp_dates_grid').html('<p class="cbp-empty">تعذر تحميل الأيام. تحقق من الاتصال وجرّب مرة أخرى.</p>');
    });
}

$('.cbp-booking-wrap').on('change', '#cbp_clinic', function(){
    cbpState.clinic = $(this).val();
    cbpState.date = '';
    $('#cbp_slots').empty().hide();
    $('#cbp_confirm').hide();
    $('#cbp_dates').hide();
    $('#cbp_date_input').val('');
    $('#cbp_next_dates_wrap').hide();
    var $logo = $('#cbp_booking_logo');
    var $notes = $('#cbp_clinic_notes');
    if (!cbpState.clinic) {
        if ($logo.length) $logo.show();
        $notes.hide().empty();
        $('#cbp_booking_type').hide();
        return;
    }
    if ($logo.length) $logo.hide();
    var notes = $('#cbp_clinic option:selected').data('notes') || '';
    if (notes) { $notes.html(notes).show(); } else { $notes.hide().empty(); }
    $('#cbp_booking_type').show();
});

$('#cbp_next_type').on('click', function(){
    if (!cbpState.clinic) return;
    loadDatesAndShow();
});

function loadSlotsForDate(date){
    if (!cbpState.clinic || !date) return;
    cbpState.date = date;
    cbpState.selectedSlot = null;
    $('#cbp_confirm').hide();
    cbpLoading(true);
    $.post(cbp_ajax.ajaxurl, {
        action: 'cbp_get_slots',
        clinic_id: cbpState.clinic,
        date: date
    }, function(res){
        cbpLoading(false);
        var data = typeof res === 'string' ? JSON.parse(res) : (res || {});
        cbpState.slots = data.slots || [];
        cbpState.remaining_for_day = data.remaining_for_day != null ? data.remaining_for_day : null;
        cbpState.max_per_day = data.max_per_day != null ? data.max_per_day : 0;
        cbpRenderSlots();
        $('#cbp_slots').show();
    }).fail(function(){
        cbpLoading(false);
        $('#cbp_slots').html('<div class="cbp-step-title"><span class="cbp-step-num">4</span> اختر الميعاد</div><p class="cbp-empty cbp-msg-unavailable">تعذر التحقق من المواعيد. جرّب مرة أخرى.</p>').show();
    });
}

$('#cbp_date_input').on('change', function(){
    var date = $(this).val();
    $('.cbp-date-btn').removeClass('active');
    if (!date) { $('#cbp_next_dates_wrap').hide(); $('#cbp_slots').hide(); return; }
    cbpState.date = date;
    $('#cbp_next_dates_wrap').show();
});

$(document).on('click', '.cbp-date-btn', function(){
    $('.cbp-date-btn').removeClass('active');
    $(this).addClass('active');
    var date = $(this).data('date');
    $('#cbp_date_input').val(date);
    cbpState.date = date;
    $('#cbp_next_dates_wrap').show();
});

$('#cbp_next_dates').on('click', function(){
    var date = cbpState.date || $('#cbp_date_input').val();
    if (!date) return;
    loadSlotsForDate(date);
});

function cbpRenderSlots(){
    var type = $('input[name="cbp_type"]:checked').val();
    cbpState.selectedType = type;
    var html = '<div class="cbp-step-title"><span class="cbp-step-num">4</span> اختر الميعاد <span style="font-weight:400;color:#64748b;font-size:0.9rem">(السعر حسب نوع الحجز)</span></div>';
    if (cbpState.max_per_day > 0 && cbpState.remaining_for_day != null) {
        html += '<p class="cbp-remaining-day"><span class="cbp-remaining-label">المتبقي لهذا اليوم:</span> <strong class="cbp-remaining-num">' + cbpState.remaining_for_day + '</strong> من ' + cbpState.max_per_day + '</p>';
    }
    if(!cbpState.slots.length){ html += '<p class="cbp-empty cbp-msg-unavailable">هذا اليوم غير متاح للعيادة المختارة. اختر تاريخاً آخر.</p>'; }
    else {
        html += '<div class="cbp-slots-grid">';
        cbpState.slots.forEach(function(s){
            var price = type === 'urgent' ? s.price_urgent : s.price_normal;
            var remain = s.remaining_at_slot != null ? '<span class="cbp-slot-remain">(' + s.remaining_at_slot + ' متبقي)</span>' : '';
            html += '<button type="button" class="cbp-slot-btn" data-time="'+s.time+'" data-price="'+price+'" data-price-normal="'+s.price_normal+'" data-price-urgent="'+s.price_urgent+'"><span>'+s.time+'</span> <span class="cbp-slot-price">'+price+' ج.م</span> '+remain+'</button>';
        });
        html += '</div>';
    }
    $('#cbp_slots').html(html);
}

$('input[name="cbp_type"]').on('change', function(){
    cbpRenderSlots();
});

$(document).on('click', '.cbp-slot-btn', function(){
    $('.cbp-slot-btn').removeClass('active');
    $(this).addClass('active');
    var time = $(this).data('time');
    var price = $(this).data('price');
    cbpState.selectedSlot = { time: time, price: price };
    $('#cbp_confirm_text').text('التاريخ: '+cbpState.date+' — الميعاد: '+time+' — السعر: '+price+' ج.م');
    $('#cbp_confirm').show();
    $('#cbp_msg').removeClass('success error').text('');
});

$('#cbp_submit_booking').on('click', function(){
    var loggedIn = $('.cbp-booking-wrap').data('logged-in') == 1;
    var name = $('#cbp_name').val().trim();
    var phone = $('#cbp_phone').val().replace(/\s/g,'').replace(/[^0-9]/g,'');
    var $msg = $('#cbp_msg');
    if(!loggedIn){
        if(!name || !phone){ $msg.removeClass('success').addClass('error').text('أدخل الاسم ورقم الهاتف'); return; }
        if(name.length < 2){ $msg.removeClass('success').addClass('error').text('الاسم يجب أن يكون حرفين على الأقل'); return; }
        if(phone.length !== 11 || phone.substring(0,2) !== '01' || !/^01[0125][0-9]{8}$/.test(phone)){ $msg.removeClass('success').addClass('error').text('رقم الهاتف غير صحيح. استخدم 11 رقماً يبدأ بـ 010 أو 011 أو 012 أو 015'); return; }
    }
    if(!cbpState.selectedSlot){ $msg.removeClass('success').addClass('error').text('اختر ميعاداً أولاً'); return; }
    $msg.removeClass('success error').addClass('cbp-loading-dots').text('جاري الحجز');
    $.post(cbp_ajax.ajaxurl, {
        action: 'cbp_save_booking',
        clinic_id: cbpState.clinic,
        date: cbpState.date,
        time: cbpState.selectedSlot.time,
        booking_type: cbpState.selectedType,
        price: cbpState.selectedSlot.price,
        name: name,
        phone: phone
    }, function(res){
        var data;
        try { data = typeof res === 'string' ? JSON.parse(res) : res; } catch(e) { data = { ok: false, msg: 'حدث خطأ في الاستجابة. جرّب مرة أخرى.' }; }
        $msg.removeClass('cbp-loading-dots');
        if(data && data.ok){
            var b = data.booking || {};
            $('#cbp_ty_name').text(b.patient_name || $('#cbp_name').val().trim() || '—');
            $('#cbp_ty_clinic').text(b.clinic_name || '—');
            $('#cbp_ty_date').text(b.booking_date || cbpState.date || '—');
            $('#cbp_ty_time').text(b.booking_time || (cbpState.selectedSlot && cbpState.selectedSlot.time) || '—');
            $('#cbp_ty_type').text(b.booking_type === 'urgent' ? 'مستعجل' : 'عادي');
            $('#cbp_ty_price').text((b.price != null ? b.price : (cbpState.selectedSlot && cbpState.selectedSlot.price)) + ' ج.م');
            $('#cbp_confirm').hide();
            $('#cbp_slots').hide();
            $('#cbp_dates').hide();
            $('#cbp_booking_type').hide();
            $('#cbp_thankyou').show();
            $msg.removeClass('error').text('');
            $('#cbp_name, #cbp_phone').val('');
            if (cbpState.max_per_day > 0 && cbpState.date) {
                loadSlotsForDate(cbpState.date);
            } else {
                cbpState.slots = cbpState.slots.filter(function(s){ return s.time !== cbpState.selectedSlot.time; });
                cbpRenderSlots();
            }
            $('.cbp-booking-wrap')[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            $msg.removeClass('success').addClass('error').text((data && data.msg) ? data.msg : 'حدث خطأ. جرّب مرة أخرى.');
        }
    }).fail(function(){
        $msg.removeClass('cbp-loading-dots success').addClass('error').text('تعذر الاتصال. تحقق من الإنترنت وجرّب مرة أخرى.');
    });
});

    /* إلغاء الحجز — حجوزاتي */
    $(document).on('click', '.cbp-booking-cancel-btn', function(){
        var id = $(this).data('booking-id');
        if (!id) return;
        if (!confirm('هل تريد إلغاء هذا الحجز؟')) return;
        var $btn = $(this);
        var $card = $btn.closest('.cbp-booking-card');
        $btn.prop('disabled', true).text('جاري الإلغاء...');
        $.post(cbp_ajax.ajaxurl, { action: 'cbp_cancel_booking', booking_id: id }, function(res){
            var data;
            try { data = typeof res === 'string' ? JSON.parse(res) : res; } catch(e) { data = { ok: false }; }
            if (data && data.ok) {
                var $msg = $('#cbp_cancel_success_msg');
                $msg.text(data.msg || 'تم إلغاء الحجز بنجاح').show().removeClass('cbp-cancel-success-msg-hide');
                $card.addClass('cbp-booking-card-cancelled').fadeOut(300, function(){ $(this).remove(); });
                setTimeout(function(){ $msg.addClass('cbp-cancel-success-msg-hide'); setTimeout(function(){ $msg.hide().text(''); }, 300); }, 4000);
            } else {
                $btn.prop('disabled', false).text('إلغاء الحجز');
                alert((data && data.msg) ? data.msg : 'تعذر إلغاء الحجز. جرّب مرة أخرى.');
            }
        }).fail(function(){
            $btn.prop('disabled', false).text('إلغاء الحجز');
            alert('تعذر الاتصال. تحقق من الإنترنت وجرّب مرة أخرى.');
        });
    });

    /* ثانكيو بيدج — حجز موعد آخر */
    $(document).on('click', '#cbp_ty_new_booking', function(e){
        e.preventDefault();
        if (!$('#cbp_thankyou').length) return;
        $('#cbp_thankyou').hide();
        cbpState.clinic = '';
        cbpState.date = '';
        cbpState.slots = [];
        cbpState.selectedSlot = null;
        cbpState.remaining_for_day = null;
        cbpState.max_per_day = 0;
        $('#cbp_clinic').val('');
        $('#cbp_date_input').val('');
        $('#cbp_booking_type, #cbp_dates, #cbp_slots, #cbp_confirm').hide();
        $('#cbp_next_dates_wrap').hide();
        $('#cbp_booking_logo').show();
        $('#cbp_clinic_notes').hide().empty();
    });

    $(document).on('click', '#cbp_ty_mybookings', function(e){
        if ($(this).closest('.cbp-app').length) {
            e.preventDefault();
            $(this).closest('.cbp-app').find('[data-page="mybookings"]').eq(0).click();
        }
    });
});

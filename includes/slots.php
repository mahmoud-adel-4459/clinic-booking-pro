<?php
function cbp_generate_slots($clinic,$date){

$day = strtolower(date('D',strtotime($date)));
$map = ['sat'=>'sat','sun'=>'sun','mon'=>'mon','tue'=>'tue','wed'=>'wed','thu'=>'thu','fri'=>'fri'];

$working_days = $clinic->working_days ? explode(',', $clinic->working_days) : [];
if (empty($working_days) || !in_array($map[$day], $working_days)) {
return [];
}

$start = strtotime($clinic->start_time);
$end   = strtotime($clinic->end_time);
$duration = $clinic->duration * 60;

$slots=[];
while($start < $end){
$slots[] = date('H:i',$start);
$start += $duration;
}

return $slots;
}

/** Generate list of slot times only (for admin pricing). */
function cbp_generate_slot_times($clinic) {
    $start = strtotime($clinic->start_time);
    $end   = strtotime($clinic->end_time);
    $duration = intval($clinic->duration) * 60;
    if ($duration <= 0) return [];
    $slots = [];
    while ($start < $end) {
        $slots[] = date('H:i', $start);
        $start += $duration;
    }
    return $slots;
}

/**
 * Get price for a slot: from cbp_slot_prices or clinic default.
 */
function cbp_get_slot_price($wpdb, $clinic_id, $booking_type, $slot_time) {
    $t = $wpdb->prefix . 'cbp_slot_prices';
    $c = $wpdb->prefix . 'cbp_clinics';
    if (strlen($slot_time) === 5) $slot_time .= ':00';
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT price FROM $t WHERE clinic_id = %d AND booking_type = %s AND slot_time = %s",
        $clinic_id, $booking_type, $slot_time
    ));
    if ($row) {
        return floatval($row->price);
    }
    $clinic = $wpdb->get_row($wpdb->prepare("SELECT price_normal_default, price_urgent_default FROM $c WHERE id = %d", $clinic_id));
    if (!$clinic) return 0;
    return $booking_type === 'urgent' ? floatval($clinic->price_urgent_default) : floatval($clinic->price_normal_default);
}

/**
 * Get per-slot capacity from cbp_slot_prices. Returns null if not set.
 */
function cbp_get_slot_capacity($wpdb, $clinic_id, $slot_time) {
    $t = $wpdb->prefix . 'cbp_slot_prices';
    if (strlen($slot_time) === 5) $slot_time .= ':00';
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT capacity FROM $t WHERE clinic_id = %d AND slot_time = %s AND capacity IS NOT NULL LIMIT 1",
        $clinic_id, $slot_time
    ));
    return $row && $row->capacity !== null ? max(1, (int) $row->capacity) : null;
}

<?php
global $wpdb;
$charset = $wpdb->get_charset_collate();
require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

$clinics = "CREATE TABLE {$wpdb->prefix}cbp_clinics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    duration INT,
    start_time TIME,
    end_time TIME,
    working_days TEXT,
    price_normal_default DECIMAL(10,2) DEFAULT 0,
    price_urgent_default DECIMAL(10,2) DEFAULT 0,
    notes TEXT,
    max_bookings_per_day INT DEFAULT 0,
    working_dates TEXT,
    working_dates_capacity TEXT
) $charset;";

$slot_prices = "CREATE TABLE {$wpdb->prefix}cbp_slot_prices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clinic_id INT NOT NULL,
    booking_type VARCHAR(20) NOT NULL,
    slot_time TIME NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    capacity INT DEFAULT NULL,
    UNIQUE KEY clinic_type_slot (clinic_id, booking_type, slot_time)
) $charset;";

$patients = "CREATE TABLE {$wpdb->prefix}cbp_patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    phone VARCHAR(20),
    email VARCHAR(255),
    password VARCHAR(255),
    avatar VARCHAR(500),
    user_id INT
) $charset;";

$appointments = "CREATE TABLE {$wpdb->prefix}cbp_appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clinic_id INT,
    patient_id INT,
    booking_date DATE,
    booking_time TIME,
    booking_type VARCHAR(20) DEFAULT 'normal',
    price DECIMAL(10,2) DEFAULT 0,
    status VARCHAR(20)
) $charset;";

$patient_files = "CREATE TABLE {$wpdb->prefix}cbp_patient_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP
) $charset;";

dbDelta($clinics);
dbDelta($slot_prices);
dbDelta($patients);
dbDelta($appointments);
dbDelta($patient_files);

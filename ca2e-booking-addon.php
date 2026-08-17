<?php
/**
 * Plugin Name: CA2E Booking Addon
 * Description: Extends Easy Booking for WooCommerce with dedicated database records, and booking collision validation.
 * Version: 1.0.0
 * Plugin URI:  https://github.com/aecarlosae/ca2e-booking-addon
 * Author: Carlos Espinoza
 * Author URI: https://aecarlosae.github.io
 * Text Domain: ca2e-booking-addon
 * Requires Plugins: woocommerce, woocommerce-easy-booking-system
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 */

if (!defined('ABSPATH')) {
    exit;
}

require 'vendor/autoload.php';

if (!class_exists('Aecarlosae\Ca2eBookingAddon\Ca2e_Booking_Addon')) {
    return;
}

Aecarlosae\Ca2eBookingAddon\Ca2e_Booking_Addon::get_instance();

<?php
/**
 * Uninstall ca2e-booking-addon.
 * 
 * @package     ca2e-booking-addon
 * @author      Carlos Espinoza
 * @copyright   2026 Carlos Espinoza
 * @license     MIT
 * @link        https://aecarlosae.github.io
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;
$table_name = $wpdb->prefix . 'ca2e_booked_products';
$wpdb->query( "DROP TABLE IF EXISTS $table_name" );

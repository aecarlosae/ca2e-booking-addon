<?php
/**
 * Ca2e Booking Addon plugin class.
 * 
 * @package     ca2e-booking-addon
 * @author      Carlos Espinoza
 * @copyright   2026 Carlos Espinoza
 * @license     MIT
 * @link        https://aecarlosae.github.io
 */

namespace Aecarlosae\Ca2eBookingAddon;

class Ca2e_Booking_Addon {
    /**
     * Table name for storing booking records.
     * @var string
     */
    const TABLE_NAME = 'ca2e_booked_products';

    /**
     * The single instance of the class.
     * @var \Ca2e_Booking_Addon
     */
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        
        return self::$instance;
    }

    
    private function __construct() {
        register_activation_hook(__FILE__, [$this, 'create_booking_table']);

        add_action('plugins_loaded', [$this, 'init_plugin']);
        
        add_action('init', function() {
            load_plugin_textdomain(
                'ca2e-booking-addon', 
                false, 
                dirname(plugin_basename(__FILE__)) . '/../languages'
            );
        });
    }

    public function init_plugin() {
        if (!$this->check_dependencies()) {
            return;
        }

        if (class_exists('WooCommerce')) {
            add_filter(
                'woocommerce_product_single_add_to_cart_text',
                [$this, 'change_wc_add_to_cart_button_text'],
                20,
                2
            );

            add_filter('woocommerce_add_to_cart_validation', [$this, 'validate_booking_collision'], 10, 2);

            // TODO: Add Support for classic shortcode checkout, woocommerce_checkout_order_processed hook

            // Support new blocks checkout
            add_action(
                'woocommerce_store_api_checkout_order_processed',
                [$this, 'save_booking_records_on_checkout'],
                10,
                2
            );

            // TODO: Add Support for classic shortcode checkout, woocommerce_checkout_process hook

            // Support new block checkout 
            add_action(
                'woocommerce_store_api_checkout_update_order_meta',
                [$this, 'validate_cart_before_order_processing'],
                10,
                2
            );

            add_action('woocommerce_check_cart_items', [$this, 'validate_cart_items_on_checkout_load']);
        }
    }

    /**
     * Validate cart items on checkout load
     * 
     * @throws \Exception If the date range is already booked
     */
    public function validate_cart_items_on_checkout_load() {
        if (!is_cart() && !is_checkout()) {
            return;
        }

        foreach (WC()->cart->get_cart() as $cart_item) {
            if (!isset($cart_item['_booking_start_date']) || !isset($cart_item['_booking_end_date'])) {
                continue;
            }

            $product_id = $cart_item['product_id'];
            $start_date = $cart_item['_booking_start_date'];
            $end_date   = $cart_item['_booking_end_date'];

            if ($this->is_date_range_booked($product_id, $start_date, $end_date)) {
                wc_add_notice(
                    /* translators: %s: Product name, %s: Start date, %s: End date */
                    sprintf(
                        __(
                            'Sorry, "%s" was booked by another customer for your selected dates (%s to %s) while 
                            it was in your cart. Please choose different dates or remove it.',
                            'rental-addon'
                        ),
                        get_the_title($product_id),
                        wp_date('F j, Y', strtotime($start_date)),
                        wp_date('F j, Y', strtotime($end_date))
                    ),
                    'error'
                );
            }
        }
    }

    /**
     * Validate cart before order processing
     * 
     * @param \WC_Order $order   The order object
     * @throws \Exception If the date range is already booked
     */
    public function validate_cart_before_order_processing($order) {
        foreach (WC()->cart->get_cart() as $cart_item) {
            if (!isset($cart_item['_booking_start_date']) || !isset($cart_item['_booking_end_date'])) {
                continue;
            }

            $product_id = $cart_item['product_id'];
            $start_date = $cart_item['_booking_start_date'];
            $end_date   = $cart_item['_booking_end_date'];

            if ($this->is_date_range_booked($product_id, $start_date, $end_date)) {
                throw new \Exception(sprintf(
                    /* translators: %1$s: Product name, %2$s: Start date, %3$s: End date */
                    __('Booking failed: "%1$s" is no longer available for %2$s to %3$s.', 'ca2e-booking-addon'),
                    get_the_title($product_id),
                    wp_date('F j, Y', strtotime($start_date)),
                    wp_date('F j, Y', strtotime($end_date))
                ));
            }
        }
    }

    /**
     * Check plugin dependencies (WooCommerce and Easy Booking).
     *
     * Registers admin notices and returns false if requirements are missing.
     *
     * @return bool True if all dependencies are satisfied, false otherwise.
     */
    public function check_dependencies() {
        $missing_plugins = [];

        if (!class_exists('WooCommerce')) {
            $missing_plugins[] = 'WooCommerce';
        }

        if (!class_exists('Easy_Booking')) {
            $missing_plugins[] = 'Easy Booking for WooCommerce';
        }

        if (!empty($missing_plugins)) {
            add_action('admin_notices', function() use ($missing_plugins) {
                $list = implode(' and ', $missing_plugins);

                if (function_exists('wp_admin_notice')) {
                    wp_admin_notice(
                        sprintf(
                            /* translators: %s: List of required plugin names */
                            __(
                                'CA2E Rental Booking Addon: Requires the following plugin(s) to be active: %s.',
                                'ca2e-booking-addon'
                            ),
                            '<strong>' . esc_html($list) . '</strong>'
                        ),
                        [
                            'type'        => 'error',
                            'dismissible' => false,
                        ]
                    );
                } else {
                    echo '<div class="notice notice-error"><p>' . sprintf(
                        esc_html__(
                            'CA2E Rental Booking Addon: Requires the following plugin(s) to be active: %s.',
                            'ca2e-booking-addon'
                        ),
                        '<strong>' . esc_html($list) . '</strong>'
                    ) . '</p></div>';
                }
            });
            return false;
        }

        return true;
    }

    /**
     * Create ca2e_booked_products database table for storing booking records.
     */
    public function create_booking_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id BIGINT UNSIGNED NOT NULL,
            customer_id BIGINT UNSIGNED NOT NULL,
            product_id BIGINT UNSIGNED NOT NULL,
            start_date date NOT NULL,
            end_date date NOT NULL,
            status varchar(50) DEFAULT 'confirmed' NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            KEY product_id (product_id),
            KEY date_range (start_date, end_date)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Change Add to Cart button text to "Book Now" for bookable items
     *
     * @param string     $text    The text to display
     * @param \WC_Product $product The product object
     * @return string The new button text
     */
    public function change_wc_add_to_cart_button_text($text, $product) {
        if ($product && $product->get_meta('_bookable') === 'yes') {
            return __('Book Now', 'ca2e-booking-addon');
        }
        return $text;
    }

    /**
     * Validate booking dates before adding to cart
     *
     * @param bool   $passed    Whether the item passed validation
     * @param int    $product_id The product ID
     * @param int    $quantity  The quantity
     * @param int    $variation_id The variation ID
     * @param array  $variations The variations
     * @param array  $cart_item_data The cart item data
     * @return bool Whether the item passed validation
     */
    public function validate_booking_collision(
        $passed,
        $product_id
    ) {
        if (!isset($_POST['start_date_submit']) || !isset($_POST['end_date_submit'])) {
            return $passed;
        }

        $start_date = sanitize_text_field($_POST['start_date_submit']);
        $end_date   = sanitize_text_field($_POST['end_date_submit']);

        if (empty($start_date) || empty($end_date)) {
            wc_add_notice(__('Please select a valid start and end date for your rental.', 'ca2e-booking-addon'), 'error');
            return false;
        }

        // Query to check if requested range overlaps with existing confirmed bookings
        $is_it_booked = $this->is_date_range_booked($product_id, $start_date, $end_date);

        if ($is_it_booked) {
            wc_add_notice(
                __(
                    'Sorry, this vehicle is already booked for the selected dates. Please choose different dates.',
                    'ca2e-booking-addon'
                ),
                'error'
            );
            
            return false;
        }

        return $passed;
    }

    /**
     * Query to check for booking date range conflicts
     * 
     * @param int    $product_id The product ID
     * @param string $start_date The start date
     * @param string $end_date   The end date
     * @return bool Whether the date range is booked
     */
    private function is_date_range_booked($product_id, $start_date, $end_date) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;

        $collision_count = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) FROM {$table_name}
            WHERE product_id = %d
            AND status IN ('confirmed', 'completed', 'processing', 'pending')
            AND (
                (start_date <= %s AND end_date >= %s) OR
                (start_date <= %s AND end_date >= %s) OR
                (start_date >= %s AND end_date <= %s)
            )
        ", $product_id, $start_date, $start_date, $end_date, $end_date, $start_date, $end_date));

        return ($collision_count > 0);
    }

    /**
     * Save bookings into database table on checkout
     *
     * @param \WC_Order $order The order object
     */
    public function save_booking_records_on_checkout($order) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE_NAME;
        $customer_id = $order->get_customer_id();

        /** @var \WC_Order_Item_Product $item */
        foreach ($order->get_items() as $item) {
            $start_date = $item->get_meta('_booking_start_date');
            $end_date   = $item->get_meta('_booking_end_date');

            if ($start_date && $end_date) {
                $wpdb->insert(
                    $table_name,
                    [
                        'order_id'    => $order->get_id(),
                        'customer_id' => $customer_id ? $customer_id : 0,
                        'product_id'  => $item->get_product_id(),
                        'start_date'  => $start_date,
                        'end_date'    => $end_date,
                        'status'      => 'confirmed',
                        'created_at'  => current_time('mysql')
                    ],
                    ['%d', '%d', '%d', '%s', '%s', '%s', '%s']
                );
            }
        }
    }
}

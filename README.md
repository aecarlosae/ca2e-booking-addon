# CA2E Booking Addon

[![WordPress Version](https://img.shields.io/badge/WordPress-6.4%2B-blue.svg)](https://wordpress.org)
[![WooCommerce Compatible](https://img.shields.io/badge/WooCommerce-Compatible-purple.svg)](https://woocommerce.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

An advanced developer-focused extension for the **Easy Booking for WooCommerce** plugin. This plugin add booking management feature, provides robust collision validation, and maintains a custom relational database table to track reservations efficiently.

---

## 🚀 The Problem This Plugin Solves

Standard WooCommerce booking plugins (including Easy Booking) require subscription to use it. This plugin provides a free alternative to the booking management feature of the Easy Booking for WooCommerce plugin.

### The CA2E Solution
* **Dedicated Database Schema:** Automatically creates a  custom table (`wp_ca2e_booked_products`) with indexes on the `product_id` and the booking dates (`start_date`, `end_date`), facilitating sub-millisecond query execution.
* **Three-Tier Booking Validation Loop:**
  1. **Add-to-Cart Validation:** Blocks adding a product to the cart if a conflict is detected.
  2. **Cart/Checkout Reload Verification:** Periodically re-validates cart items upon loading the checkout page to alert users if someone else booked their selected dates in the meantime.
  3. **Atomic Processing Safeguard:** Validates booking availability inside the WooCommerce checkout processing pipeline right before order generation, throwing an exception to halt double-booking at the database level.
* **UX Enhancements:** Dynamically rewrites WooCommerce "Add to Cart" button labels to "Book Now" for bookable inventory.

---

## 🏗️ Technical Architecture & Design Patterns

The plugin is structured around modern Object-Oriented PHP and WordPress architecture:

```
ca2e-booking-addon/
├── .github/
│   └── workflows/
│       └── release.yml
├── languages/
│   ├── ca2e-booking-addon.pot      # POT Template
│   └── ca2e-booking-addon-es_ES.mo # Compiled Spanish translation
├── src/
│   └── Ca2e_Booking_Addon.php      # Main Domain logic class
├── ca2e-booking-addon.php          # Plugin bootstrap entry point
├── composer.json                   # Composer configuration
├── uninstall.php                   # Database cleanup routines
└── LICENSE                         # MIT License
```

### 1. PSR-4 Autoloading
The plugin eschews legacy procedural `require_once` chains in favor of a modern **PSR-4 Autoloader** managed via Composer.
* The namespace `Aecarlosae\Ca2eBookingAddon\` maps directly to the `src/` directory.
* Classes are cleanly loaded on demand:
  ```json
  "autoload": {
      "psr-4": {
          "Aecarlosae\\Ca2eBookingAddon\\": "src/"
      }
  }
  ```

### 2. Singleton Design Pattern
To prevent redundant class instantiation and simplify hook registration, the main controller implements a static singleton wrapper:
```php
private static $instance = null;

public static function get_instance() {
    if (null === self::$instance) {
        self::$instance = new self();
    }
    return self::$instance;
}
```

### 3. WordPress & WooCommerce Best Practices
* **Native Dependency Checks (WP 6.5+):** Utilizes the modern `Requires Plugins: woocommerce, woocommerce-easy-booking-system` header metadata. WordPress natively locks the activation of this plugin until dependencies are met.
* **Fallback Guards:** Includes an early-exit callback in `plugins_loaded` to cleanly abort hook registrations if WooCommerce or Easy Booking is missing or deactivated.
* **Safe Schema Lifecycle:** Leverages WordPress `dbDelta` during activation to safely apply database migrations and indexes without losing data.
* **Clean Uninstallation:** Includes an isolated `uninstall.php` file to automatically purge custom relational tables when a user deletes the plugin, leaving the site database clean.
* **Internationalization (i18n):** Adheres strictly to WordPress i18n standards, featuring fully localizable strings, pluralized strings, and a translation-ready framework.

---

## 💼 Business & Commercial Applications

This addon is designed for high-concurrency booking platforms where real-time inventory locking is essential. Key industries include:

* **Car & Vehicle Rentals:** Ideal for fleet tracking where cars cannot be booked for overlapping time windows.
* **Heavy Machinery & Construction Tool Rentals:** Prevent costly equipment scheduling failures.
* **B2B Event Space & Venue Booking:** Maintain atomic reservation checks for premium assets.
* **Luxury Leisure Rentals:** Yachts, cabins, and premium villas.

---

## 🛠️ Developer & Translation Guides

### Installing Dependencies
Run the following composer command inside the plugin root to set up autoload files:
```bash
composer install --no-dev --optimize-autoloader
```

### Translation & Internationalization Workflow
A template `.pot` file is located in the `languages/` directory. The plugin includes a comprehensive Spanish (`es_ES`) translation file.

* **Regenerating the POT Template:**
  ```bash
  wp i18n make-pot . languages/ca2e-booking-addon.pot
  ```
* **Compiling Translating PO files to Binary MO files:**
  After updating translations inside `.po` files, compile the binary `.mo` file using `msgfmt`:
  ```bash
  msgfmt -o languages/ca2e-booking-addon-es_ES.mo languages/ca2e-booking-addon-es_ES.po
  ```

---

## 📄 License
This project is licensed under the **MIT License**. See the [LICENSE](file:///var/www/html/wordpress/car-rentals/wp-content/plugins/ca2e-booking-addon/LICENSE) file for details.
<?php
/**
 * Plugin Name: Woocommerce ACO - Auto-Complete Orders
 * Plugin URI:  https://github.com/chrstph-gg/woocommerce-aco
 * Description: Automatically sets WooCommerce orders to completed for selected products when paid.
 * Version:     1.0
 * Author:      chrstph.gg
 * License:     GPL3
 * Text Domain: woocommerce-aco
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

// Add a settings page to select products
add_action('admin_menu', 'aco_add_admin_menu');
add_action('admin_init', 'aco_settings_init');

function aco_add_admin_menu() {
    add_options_page(
        'Auto Complete Orders', 
        'Auto Complete Orders', 
        'manage_options', 
        'auto_complete_orders', 
        'aco_options_page'
    );
}

function aco_settings_init() {
    register_setting('aco_settings_group', 'aco_selected_products');

    add_settings_section(
        'aco_settings_section', 
        __('Select Products to Auto-Complete', 'auto-complete-orders'), 
        '__return_false', 
        'auto_complete_orders'
    );

    add_settings_field(
        'aco_selected_products', 
        __('Products:', 'auto-complete-orders'), 
        'aco_products_field_render', 
        'auto_complete_orders', 
        'aco_settings_section'
    );
}

function aco_products_field_render() {
    $selected_products = get_option('aco_selected_products', array());
    $products = wc_get_products(array('limit' => -1));

    echo '<select name="aco_selected_products[]" multiple style="width: 100%; max-width: 400px;">';
    foreach ($products as $product) {
        echo '<option value="' . esc_attr($product->get_id()) . '" ' . selected(in_array($product->get_id(), (array)$selected_products), true, false) . '>';
        echo esc_html($product->get_name());
        echo '</option>';
    }
    echo '</select>';
}

function aco_options_page() {
    echo '<div class="wrap"><h1>' . __('Auto Complete Orders', 'auto-complete-orders') . '</h1>';
    echo '<form method="post" action="options.php">';
    settings_fields('aco_settings_group');
    do_settings_sections('auto_complete_orders');
    submit_button();
    echo '</form></div>';
}

// Hook into WooCommerce order status change
add_action('woocommerce_payment_complete', 'aco_mark_order_complete', 20, 1);

function aco_mark_order_complete($order_id) {
    $order = wc_get_order($order_id);
    if (!$order) return;

    $selected_products = get_option('aco_selected_products', array());
    if (empty($selected_products)) return;

    foreach ($order->get_items() as $item) {
        if (in_array($item->get_product_id(), $selected_products)) {
            $order->update_status('completed');
            break;
        }
    }
}
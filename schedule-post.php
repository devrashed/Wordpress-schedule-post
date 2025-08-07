<?php

  /**
 * Plugin Name: Schedule post
 * Plugin URI: https://waatechdigital.com/
 * Description: A WordPress plugin that automates content creation using AI, enhancing your blogging experience with intelligent suggestions and optimizations.
 * Version: 1.0.1
 * Tested up to: 6.8.1
 * Author: waatechdigital
 * Author URI: https://waatechdigital.com
 * License: GPL2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: insert-keywords
 */

class Class_keyword_datainsert {

    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'custom_keywords';

        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);

        add_action('wp_ajax_insert_custom_keywords', [$this, 'data_insert_keywords']);
        add_action('wp_ajax_keyword_auto_publisher', [$this, 'keyword_auto_publisher']);
        add_action('wp_ajax_check_publish_status', [$this, 'check_publish_status']);

        add_action('publish_keyword_post_event', [$this, 'publish_keyword_post']);
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Insert Keywords', 'your-text-domain'),
            __('Insert Keywords', 'your-text-domain'),
            'manage_options',
            'insert-keywords',
            [$this, 'render_admin_page'],
            'dashicons-edit',
            30
        );
    }

    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script('custom-keyword-script', plugin_dir_url(__FILE__) . 'js/keyword-insert.js', ['jquery'], time(), true);
        wp_localize_script('custom-keyword-script', 'ajax_ob', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('insert_keywords_nonce'),
        ]);
    }

    public function render_admin_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Insert Keywords', 'your-text-domain'); ?></h1>
            <textarea id="blog_title" name="keywords" rows="4" cols="100" style="width:100%;resize:none;" placeholder="Enter keywords line by line..."></textarea>
            <button type="button" class="button button-primary" id="generate_button"><?php esc_html_e('Insert Keywords', 'your-text-domain'); ?></button>

            <hr>
            <h2>Keyword Auto Publisher</h2>
            <button id="start_publish" class="button button-primary">Start Publishing</button>
            <p id="status" style="margin-top: 15px;"></p>
        </div>
        <?php
    }

    public function data_insert_keywords() {
        check_ajax_referer('insert_keywords_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $raw_input = isset($_POST['keywords']) ? sanitize_textarea_field($_POST['keywords']) : '';
        $lines = array_filter(array_map('trim', explode("\n", $raw_input)));

        if (empty($lines)) {
            wp_send_json_error(['message' => 'Please enter at least one keyword.']);
        }

        global $wpdb;
        $result = $wpdb->insert($this->table_name, [
            'keywords' => maybe_serialize($lines),
        ]);

        if ($result) {
            wp_send_json_success(['message' => 'Keywords successfully inserted!']);
        } else {
            wp_send_json_error(['message' => 'Failed to insert keywords.']);
        }
    }

    public function get_display_keywords() {
        global $wpdb;
        $row = $wpdb->get_row("SELECT * FROM {$this->table_name} ORDER BY id DESC LIMIT 1");
        return $row ? maybe_unserialize($row->keywords) : [];
    }

    public function keyword_auto_publisher() {
        check_ajax_referer('insert_keywords_nonce', 'nonce');

        $keywords = $this->get_display_keywords();
        if (empty($keywords)) {
            wp_send_json_error('No keywords found');
        }

        $time = time();
        foreach ($keywords as $index => $keyword) {
            wp_schedule_single_event($time + ($index * 30), 'publish_keyword_post_event', [$keyword]);
        }

        update_option('total_keywords_to_publish', count($keywords));
        update_option('published_keywords_count', 0);
        update_option('keyword_publish_status', 'running');

        wp_send_json_success('Schedule started');
    }

    public function publish_keyword_post($keyword) {
        $post_data = [
            'post_title'   => $keyword,
            'post_content' => esc_html($keyword),
            'post_status'  => 'publish',
            'post_type'    => 'post',
            'post_author'  => get_current_user_id(),
        ];
        wp_insert_post($post_data);

        $completed = (int)get_option('published_keywords_count', 0);
        update_option('published_keywords_count', $completed + 1);

        $total = (int)get_option('total_keywords_to_publish', 0);
        if ($completed + 1 >= $total) {
            update_option('keyword_publish_status', 'completed');
        }
    }

    public function check_publish_status() {
        $status = get_option('keyword_publish_status', 'idle');
        wp_send_json_success(['status' => $status]);
    }
}

new Class_keyword_datainsert();

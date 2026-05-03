<?php
/**
 * Plugin Name: La Ville Cinematic Panels
 * Description: Full-frame 3-panel cinematic shortcode with global settings page.
 * Version: 1.10.1
 * Author: Home La Ville
 */

if (!defined('ABSPATH')) {
    exit;
}

class LaVilleCinematicPanels {
    const OPTION_KEY = 'laville_panels_settings';

    public function __construct() {
        add_action('admin_menu', [$this, 'register_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_bar_menu', [$this, 'register_admin_bar_link'], 100);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
        add_shortcode('laville_panels', [$this, 'render_shortcode']);
    }

    public function register_settings_page() {
        add_options_page(
            'La Ville Panels',
            'La Ville Panels',
            'manage_options',
            'laville-panels',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings() {
        register_setting(
            'laville_panels_group',
            self::OPTION_KEY,
            [$this, 'sanitize_settings']
        );
    }

    public function register_admin_bar_link($wp_admin_bar) {
        if (!is_admin_bar_showing() || !current_user_can('manage_options')) {
            return;
        }

        $wp_admin_bar->add_node([
            'id' => 'laville-panels-settings',
            'title' => 'La Ville Panels',
            'href' => admin_url('options-general.php?page=laville-panels'),
            'meta' => [
                'title' => 'Open La Ville Panels settings',
            ],
        ]);
    }

    public function enqueue_admin_assets($hook) {
        if ($hook !== 'settings_page_laville-panels') {
            return;
        }

        wp_enqueue_media();
        $admin_js_rel = 'assets/laville-panels-admin.js';
        $admin_js_path = plugin_dir_path(__FILE__) . $admin_js_rel;
        $admin_js_ver = file_exists($admin_js_path) ? (string) filemtime($admin_js_path) : '1.0.0';

        wp_enqueue_script(
            'laville-panels-admin',
            plugin_dir_url(__FILE__) . $admin_js_rel,
            ['jquery'],
            $admin_js_ver,
            true
        );
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $defaults = $this->get_defaults();
        $saved = get_option(self::OPTION_KEY, []);
        $data = is_array($saved) ? array_replace_recursive($defaults, $saved) : $defaults;

        echo '<div class="wrap">';
        echo '<h1>La Ville Panels Settings</h1>';
        echo '<p>Shortcode: <code>[laville_panels]</code></p>';
        echo '<style>.laville-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;max-width:1200px}.laville-grid label{display:block;font-weight:600;margin-bottom:4px}.laville-grid input,.laville-grid textarea,.laville-grid select{width:100%}.laville-section{margin-top:16px;padding:12px;border:1px solid #ddd;background:#fff;max-width:1200px}.laville-section h2{margin:0 0 10px;font-size:16px}.laville-note{font-size:12px;color:#666}</style>';

        echo '<form method="post" action="options.php">';
        settings_fields('laville_panels_group');

        echo '<h2>Global</h2>';
        echo '<div class="laville-grid">';
        $this->field('Desktop Main Height', self::OPTION_KEY . '[global][main_height_desktop]', $data['global']['main_height_desktop']);
        $this->field('Desktop Bottom Height', self::OPTION_KEY . '[global][bottom_height_desktop]', $data['global']['bottom_height_desktop']);
        $this->field('Mobile Main Height', self::OPTION_KEY . '[global][main_height_mobile]', $data['global']['main_height_mobile']);
        $this->field('Animation Speed (ms)', self::OPTION_KEY . '[global][animation_speed]', $data['global']['animation_speed'], 'number', '150', '3000', '10');
        $this->select_field('Transition Effect', self::OPTION_KEY . '[global][transition_effect]', $data['global']['transition_effect'], [
            'fade' => 'Fade',
            'zoom-in' => 'Zoom In',
            'zoom-out' => 'Zoom Out',
            'slide-left' => 'Slide Left',
            'slide-right' => 'Slide Right',
        ]);
        $this->field('Overlay Side Color', self::OPTION_KEY . '[global][overlay_side_color]', $data['global']['overlay_side_color'], 'color');
        $this->field('Link Classes', self::OPTION_KEY . '[global][link_classes]', $data['global']['link_classes']);
        $this->field('Button Classes', self::OPTION_KEY . '[global][button_classes]', $data['global']['button_classes']);
        $this->media_field('Initial Background Image URL', self::OPTION_KEY . '[global][initial_bg_image]', $data['global']['initial_bg_image']);
        $this->field('Autoplay Initial Delay (ms)', self::OPTION_KEY . '[global][autoplay_initial_delay]', $data['global']['autoplay_initial_delay'], 'number', '1000', '60000', '100');
        $this->field('Autoplay Section Pause (ms)', self::OPTION_KEY . '[global][autoplay_section_pause]', $data['global']['autoplay_section_pause'], 'number', '1000', '60000', '100');
        $this->field('Initial Return Delay (ms)', self::OPTION_KEY . '[global][initial_return_delay]', $data['global']['initial_return_delay'], 'number', '1000', '60000', '100');
        $this->media_field('Idle Background Image URL', self::OPTION_KEY . '[global][idle_bg_image]', $data['global']['idle_bg_image']);
        $this->field('Idle Background Max Width', self::OPTION_KEY . '[global][idle_bg_max_width]', $data['global']['idle_bg_max_width']);
        $this->select_field('Idle Bg Width Source', self::OPTION_KEY . '[global][idle_bg_width_source]', $data['global']['idle_bg_width_source'], [
            'max-width' => 'Use Idle Background Max Width',
            'overlay' => 'Match PNG Mask Overlay Width',
        ]);
        $this->media_field('PNG Mask Overlay URL', self::OPTION_KEY . '[global][overlay_image]', $data['global']['overlay_image']);
        echo '</div>';

        for ($i = 0; $i < 3; $i++) {
            $index = $i + 1;
            $section = $data['sections'][$i];
            echo '<div class="laville-section">';
            echo '<h2>Section ' . esc_html($index) . '</h2>';
            echo '<div class="laville-grid">';
            $this->media_field('Background Image URL', self::OPTION_KEY . "[sections][$i][bg_image]", $section['bg_image']);
            $this->field('Background Max Width', self::OPTION_KEY . "[sections][$i][bg_max_width]", $section['bg_max_width']);
            $this->field('Label', self::OPTION_KEY . "[sections][$i][title]", $section['title']);
            $this->field('Label CSS Style', self::OPTION_KEY . "[sections][$i][title_style]", $section['title_style']);
            $this->textarea_field('Text', self::OPTION_KEY . "[sections][$i][text]", $section['text']);
            $this->field('Desktop Bg Default', self::OPTION_KEY . "[sections][$i][bg_color_default_desktop]", $section['bg_color_default_desktop'], 'color');
            $this->field('Desktop Bg Hover', self::OPTION_KEY . "[sections][$i][bg_color_hover_desktop]", $section['bg_color_hover_desktop'], 'color');
            $this->field('Desktop Bg Active', self::OPTION_KEY . "[sections][$i][bg_color_active_desktop]", $section['bg_color_active_desktop'], 'color');
            $this->field('Mobile Bg Default', self::OPTION_KEY . "[sections][$i][bg_color_default_mobile]", $section['bg_color_default_mobile'], 'color');
            $this->field('Mobile Bg Hover', self::OPTION_KEY . "[sections][$i][bg_color_hover_mobile]", $section['bg_color_hover_mobile'], 'color');
            $this->field('Mobile Bg Active', self::OPTION_KEY . "[sections][$i][bg_color_active_mobile]", $section['bg_color_active_mobile'], 'color');
            $this->field('Text Color Default', self::OPTION_KEY . "[sections][$i][text_color_default]", $section['text_color_default'], 'color');
            $this->field('Text Color Hover', self::OPTION_KEY . "[sections][$i][text_color_hover]", $section['text_color_hover'], 'color');
            $this->field('Text Color Active', self::OPTION_KEY . "[sections][$i][text_color_active]", $section['text_color_active'], 'color');
            $this->field('Button Label', self::OPTION_KEY . "[sections][$i][button_label]", $section['button_label']);
            $this->field('Button URL', self::OPTION_KEY . "[sections][$i][button_url]", $section['button_url']);
            $this->select_field('Link Target', self::OPTION_KEY . "[sections][$i][button_target]", $section['button_target'], [
                '_self' => 'Same Tab',
                '_blank' => 'New Tab'
            ]);
            $this->field('Button Bg Color', self::OPTION_KEY . "[sections][$i][button_bg_color]", $section['button_bg_color'], 'color');
            $this->field('Button Text Color', self::OPTION_KEY . "[sections][$i][button_text_color]", $section['button_text_color'], 'color');
            $this->field('Button Border Radius', self::OPTION_KEY . "[sections][$i][button_border_radius]", $section['button_border_radius']);
            $this->field('Button Hover Bg', self::OPTION_KEY . "[sections][$i][button_bg_hover]", $section['button_bg_hover'], 'color');
            $this->field('Button Hover Text', self::OPTION_KEY . "[sections][$i][button_text_hover]", $section['button_text_hover'], 'color');
            $this->field('Button Hover Border', self::OPTION_KEY . "[sections][$i][button_border_hover]", $section['button_border_hover'], 'color');
            $this->field('Button Active Bg', self::OPTION_KEY . "[sections][$i][button_bg_active]", $section['button_bg_active'], 'color');
            $this->field('Button Active Text', self::OPTION_KEY . "[sections][$i][button_text_active]", $section['button_text_active'], 'color');
            $this->field('Button Active Border', self::OPTION_KEY . "[sections][$i][button_border_active]", $section['button_border_active'], 'color');
            $this->field('Second Button Label', self::OPTION_KEY . "[sections][$i][button2_label]", $section['button2_label']);
            $this->field('Second Button URL', self::OPTION_KEY . "[sections][$i][button2_url]", $section['button2_url']);
            $this->select_field('Second Link Target', self::OPTION_KEY . "[sections][$i][button2_target]", $section['button2_target'], [
                '_self' => 'Same Tab',
                '_blank' => 'New Tab'
            ]);
            $this->field('Second Button Bg Color', self::OPTION_KEY . "[sections][$i][button2_bg_color]", $section['button2_bg_color'], 'color');
            $this->field('Second Button Text Color', self::OPTION_KEY . "[sections][$i][button2_text_color]", $section['button2_text_color'], 'color');
            $this->field('Second Button Border Radius', self::OPTION_KEY . "[sections][$i][button2_border_radius]", $section['button2_border_radius']);
            echo '</div>';
            echo '</div>';
        }

        submit_button('Save Panels Settings');
        echo '</form>';
        echo '</div>';
    }

    private function field($label, $name, $value, $type = 'text', $min = '', $max = '', $step = '') {
        echo '<div>';
        echo '<label>' . esc_html($label) . '</label>';
        echo '<input type="' . esc_attr($type) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"';
        if ($min !== '') echo ' min="' . esc_attr($min) . '"';
        if ($max !== '') echo ' max="' . esc_attr($max) . '"';
        if ($step !== '') echo ' step="' . esc_attr($step) . '"';
        echo ' />';
        echo '</div>';
    }

    private function textarea_field($label, $name, $value) {
        echo '<div>';
        echo '<label>' . esc_html($label) . '</label>';
        echo '<textarea rows="3" name="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea>';
        echo '</div>';
    }

    private function media_field($label, $name, $value) {
        echo '<div class="laville-media-field">';
        echo '<label>' . esc_html($label) . '</label>';
        echo '<div style="display:flex;gap:8px;align-items:center">';
        echo '<input class="laville-media-input" type="text" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" />';
        echo '<button type="button" class="button laville-media-button" data-target-name="' . esc_attr($name) . '">Select</button>';
        echo '</div>';
        echo '</div>';
    }

    private function select_field($label, $name, $value, $options) {
        echo '<div>';
        echo '<label>' . esc_html($label) . '</label>';
        echo '<select name="' . esc_attr($name) . '">';
        foreach ($options as $k => $v) {
            echo '<option value="' . esc_attr($k) . '" ' . selected($value, $k, false) . '>' . esc_html($v) . '</option>';
        }
        echo '</select>';
        echo '</div>';
    }

    private function sanitize_class_list($value) {
        $parts = preg_split('/\s+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY);
        $sanitized = array_map('sanitize_html_class', $parts);
        $sanitized = array_filter($sanitized, static function ($cls) {
            return $cls !== '';
        });
        return implode(' ', $sanitized);
    }

    private function sanitize_css_size($value, $fallback = '') {
        $value = trim((string) $value);

        if ($value === '') {
            return $fallback;
        }

        return preg_match('/^\d+(?:\.\d+)?(?:px|em|rem|%|vh|vw|dvh|dvw)$/', $value) ? $value : $fallback;
    }

    private function sanitize_inline_style($value) {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $value = wp_strip_all_tags($value);
        $value = preg_replace('/[^a-zA-Z0-9:#;.,()%\-\s]/', '', $value);

        return trim((string) $value);
    }

    public function sanitize_settings($input) {
        $defaults = $this->get_defaults();
        $out = $defaults;

        $out['global']['main_height_desktop'] = sanitize_text_field($input['global']['main_height_desktop'] ?? $defaults['global']['main_height_desktop']);
        $out['global']['bottom_height_desktop'] = sanitize_text_field($input['global']['bottom_height_desktop'] ?? $defaults['global']['bottom_height_desktop']);
        $out['global']['main_height_mobile'] = sanitize_text_field($input['global']['main_height_mobile'] ?? $defaults['global']['main_height_mobile']);
        $out['global']['animation_speed'] = (string) max(150, min(3000, intval($input['global']['animation_speed'] ?? $defaults['global']['animation_speed'])));
        $out['global']['transition_effect'] = in_array(($input['global']['transition_effect'] ?? ''), ['fade', 'zoom-in', 'zoom-out', 'slide-left', 'slide-right'], true)
            ? $input['global']['transition_effect']
            : 'fade';
        $out['global']['overlay_side_color'] = sanitize_hex_color($input['global']['overlay_side_color'] ?? $defaults['global']['overlay_side_color']) ?: $defaults['global']['overlay_side_color'];
        $out['global']['link_classes'] = $this->sanitize_class_list($input['global']['link_classes'] ?? $defaults['global']['link_classes']);
        $out['global']['button_classes'] = $this->sanitize_class_list($input['global']['button_classes'] ?? $defaults['global']['button_classes']);
        $out['global']['initial_bg_image'] = esc_url_raw($input['global']['initial_bg_image'] ?? '');
        $out['global']['autoplay_initial_delay'] = (string) max(1000, min(60000, intval($input['global']['autoplay_initial_delay'] ?? $defaults['global']['autoplay_initial_delay'])));
        $out['global']['autoplay_section_pause'] = (string) max(1000, min(60000, intval($input['global']['autoplay_section_pause'] ?? $defaults['global']['autoplay_section_pause'])));
        $out['global']['initial_return_delay'] = (string) max(1000, min(60000, intval($input['global']['initial_return_delay'] ?? $defaults['global']['initial_return_delay'])));
        $out['global']['idle_bg_image'] = esc_url_raw($input['global']['idle_bg_image'] ?? '');
        $out['global']['idle_bg_max_width'] = $this->sanitize_css_size($input['global']['idle_bg_max_width'] ?? '', '');
        $out['global']['idle_bg_width_source'] = ($input['global']['idle_bg_width_source'] ?? 'max-width') === 'overlay' ? 'overlay' : 'max-width';
        $out['global']['overlay_image'] = esc_url_raw($input['global']['overlay_image'] ?? '');

        for ($i = 0; $i < 3; $i++) {
            $sec = $input['sections'][$i] ?? [];
            $legacy_global_text = sanitize_hex_color($input['global']['text_color'] ?? $defaults['global']['text_color']) ?: $defaults['global']['text_color'];
            $legacy_global_button_bg_hover = sanitize_hex_color($input['global']['button_bg_hover'] ?? $defaults['global']['button_bg_hover']) ?: $defaults['global']['button_bg_hover'];
            $legacy_global_button_text_hover = sanitize_hex_color($input['global']['button_text_hover'] ?? $defaults['global']['button_text_hover']) ?: $defaults['global']['button_text_hover'];
            $legacy_global_button_border_hover = sanitize_hex_color($input['global']['button_border_hover'] ?? $defaults['global']['button_border_hover']) ?: $defaults['global']['button_border_hover'];
            $legacy_global_button_bg_active = sanitize_hex_color($input['global']['button_bg_active'] ?? $defaults['global']['button_bg_active']) ?: $defaults['global']['button_bg_active'];
            $legacy_global_button_text_active = sanitize_hex_color($input['global']['button_text_active'] ?? $defaults['global']['button_text_active']) ?: $defaults['global']['button_text_active'];
            $legacy_global_button_border_active = sanitize_hex_color($input['global']['button_border_active'] ?? $defaults['global']['button_border_active']) ?: $defaults['global']['button_border_active'];
            $out['sections'][$i]['bg_image'] = esc_url_raw($sec['bg_image'] ?? '');
            $out['sections'][$i]['bg_max_width'] = $this->sanitize_css_size($sec['bg_max_width'] ?? '', '');
            $out['sections'][$i]['title'] = sanitize_text_field($sec['title'] ?? '');
            $out['sections'][$i]['title_style'] = $this->sanitize_inline_style($sec['title_style'] ?? '');
            $out['sections'][$i]['text'] = wp_kses_post($sec['text'] ?? '');
            $legacy_default = sanitize_hex_color($sec['bg_color_default'] ?? '') ?: '';
            $legacy_hover = sanitize_hex_color($sec['bg_color_hover'] ?? '') ?: '';
            $legacy_active = sanitize_hex_color($sec['bg_color_active'] ?? '') ?: '';
            $out['sections'][$i]['bg_color_default_desktop'] = sanitize_hex_color($sec['bg_color_default_desktop'] ?? $legacy_default) ?: $legacy_default;
            $out['sections'][$i]['bg_color_hover_desktop'] = sanitize_hex_color($sec['bg_color_hover_desktop'] ?? $legacy_hover) ?: $legacy_hover;
            $out['sections'][$i]['bg_color_active_desktop'] = sanitize_hex_color($sec['bg_color_active_desktop'] ?? $legacy_active) ?: $legacy_active;
            $out['sections'][$i]['bg_color_default_mobile'] = sanitize_hex_color($sec['bg_color_default_mobile'] ?? '') ?: '';
            $out['sections'][$i]['bg_color_hover_mobile'] = sanitize_hex_color($sec['bg_color_hover_mobile'] ?? '') ?: '';
            $out['sections'][$i]['bg_color_active_mobile'] = sanitize_hex_color($sec['bg_color_active_mobile'] ?? '') ?: '';
            $out['sections'][$i]['text_color_default'] = sanitize_hex_color($sec['text_color_default'] ?? $legacy_global_text) ?: $legacy_global_text;
            $out['sections'][$i]['text_color_hover'] = sanitize_hex_color($sec['text_color_hover'] ?? $legacy_global_text) ?: $legacy_global_text;
            $out['sections'][$i]['text_color_active'] = sanitize_hex_color($sec['text_color_active'] ?? $legacy_global_text) ?: $legacy_global_text;
            $out['sections'][$i]['button_label'] = sanitize_text_field($sec['button_label'] ?? '');
            $out['sections'][$i]['button_url'] = esc_url_raw($sec['button_url'] ?? '');
            $out['sections'][$i]['button_target'] = ($sec['button_target'] ?? '_self') === '_blank' ? '_blank' : '_self';
            $out['sections'][$i]['button_bg_color'] = sanitize_hex_color($sec['button_bg_color'] ?? '') ?: '';
            $out['sections'][$i]['button_text_color'] = sanitize_hex_color($sec['button_text_color'] ?? '') ?: '';
            $out['sections'][$i]['button_border_radius'] = $this->sanitize_css_size($sec['button_border_radius'] ?? '', '');
            $out['sections'][$i]['button_bg_hover'] = sanitize_hex_color($sec['button_bg_hover'] ?? $legacy_global_button_bg_hover) ?: $legacy_global_button_bg_hover;
            $out['sections'][$i]['button_text_hover'] = sanitize_hex_color($sec['button_text_hover'] ?? $legacy_global_button_text_hover) ?: $legacy_global_button_text_hover;
            $out['sections'][$i]['button_border_hover'] = sanitize_hex_color($sec['button_border_hover'] ?? $legacy_global_button_border_hover) ?: $legacy_global_button_border_hover;
            $out['sections'][$i]['button_bg_active'] = sanitize_hex_color($sec['button_bg_active'] ?? $legacy_global_button_bg_active) ?: $legacy_global_button_bg_active;
            $out['sections'][$i]['button_text_active'] = sanitize_hex_color($sec['button_text_active'] ?? $legacy_global_button_text_active) ?: $legacy_global_button_text_active;
            $out['sections'][$i]['button_border_active'] = sanitize_hex_color($sec['button_border_active'] ?? $legacy_global_button_border_active) ?: $legacy_global_button_border_active;
            $out['sections'][$i]['button2_label'] = sanitize_text_field($sec['button2_label'] ?? '');
            $out['sections'][$i]['button2_url'] = esc_url_raw($sec['button2_url'] ?? '');
            $out['sections'][$i]['button2_target'] = ($sec['button2_target'] ?? '_self') === '_blank' ? '_blank' : '_self';
            $out['sections'][$i]['button2_bg_color'] = sanitize_hex_color($sec['button2_bg_color'] ?? '') ?: '';
            $out['sections'][$i]['button2_text_color'] = sanitize_hex_color($sec['button2_text_color'] ?? '') ?: '';
            $out['sections'][$i]['button2_border_radius'] = $this->sanitize_css_size($sec['button2_border_radius'] ?? '', '');
        }

        return $out;
    }

    private function get_defaults() {
        return [
            'global' => [
                'main_height_desktop' => '90vh',
                'bottom_height_desktop' => '10vh',
                'main_height_mobile' => '60vh',
                'animation_speed' => '700',
                'transition_effect' => 'fade',
                'overlay_side_color' => '#ffffff',
                'link_classes' => '',
                'button_classes' => '',
                'initial_bg_image' => '',
                'autoplay_initial_delay' => '5000',
                'autoplay_section_pause' => '5000',
                'initial_return_delay' => '10000',
                'idle_bg_image' => '',
                'idle_bg_max_width' => '',
                'idle_bg_width_source' => 'max-width',
                'overlay_image' => '',
            ],
            'sections' => [
                [
                    'bg_image' => '',
                    'bg_max_width' => '',
                    'title' => 'Section One',
                    'title_style' => '',
                    'text' => 'Add a short cinematic line here.',
                    'bg_color_default_desktop' => '#111111',
                    'bg_color_hover_desktop' => '#d6b36a',
                    'bg_color_active_desktop' => '#d6b36a',
                    'bg_color_default_mobile' => '#111111',
                    'bg_color_hover_mobile' => '#d6b36a',
                    'bg_color_active_mobile' => '#d6b36a',
                    'text_color_default' => '#ffffff',
                    'text_color_hover' => '#ffffff',
                    'text_color_active' => '#ffffff',
                    'button_label' => 'Discover',
                    'button_url' => '#',
                    'button_target' => '_self',
                    'button_bg_color' => '',
                    'button_text_color' => '',
                    'button_border_radius' => '',
                    'button_bg_hover' => '#111111',
                    'button_text_hover' => '#ffffff',
                    'button_border_hover' => '#111111',
                    'button_bg_active' => '#111111',
                    'button_text_active' => '#ffffff',
                    'button_border_active' => '#111111',
                    'button2_label' => '',
                    'button2_url' => '',
                    'button2_target' => '_self',
                    'button2_bg_color' => '',
                    'button2_text_color' => '',
                    'button2_border_radius' => '',
                ],
                [
                    'bg_image' => '',
                    'bg_max_width' => '',
                    'title' => 'Section Two',
                    'title_style' => '',
                    'text' => 'Add a short cinematic line here.',
                    'bg_color_default_desktop' => '#111111',
                    'bg_color_hover_desktop' => '#d6b36a',
                    'bg_color_active_desktop' => '#d6b36a',
                    'bg_color_default_mobile' => '#111111',
                    'bg_color_hover_mobile' => '#d6b36a',
                    'bg_color_active_mobile' => '#d6b36a',
                    'text_color_default' => '#ffffff',
                    'text_color_hover' => '#ffffff',
                    'text_color_active' => '#ffffff',
                    'button_label' => 'Discover',
                    'button_url' => '#',
                    'button_target' => '_self',
                    'button_bg_color' => '',
                    'button_text_color' => '',
                    'button_border_radius' => '',
                    'button_bg_hover' => '#111111',
                    'button_text_hover' => '#ffffff',
                    'button_border_hover' => '#111111',
                    'button_bg_active' => '#111111',
                    'button_text_active' => '#ffffff',
                    'button_border_active' => '#111111',
                    'button2_label' => '',
                    'button2_url' => '',
                    'button2_target' => '_self',
                    'button2_bg_color' => '',
                    'button2_text_color' => '',
                    'button2_border_radius' => '',
                ],
                [
                    'bg_image' => '',
                    'bg_max_width' => '',
                    'title' => 'Section Three',
                    'title_style' => '',
                    'text' => 'Add a short cinematic line here.',
                    'bg_color_default_desktop' => '#111111',
                    'bg_color_hover_desktop' => '#d6b36a',
                    'bg_color_active_desktop' => '#d6b36a',
                    'bg_color_default_mobile' => '#111111',
                    'bg_color_hover_mobile' => '#d6b36a',
                    'bg_color_active_mobile' => '#d6b36a',
                    'text_color_default' => '#ffffff',
                    'text_color_hover' => '#ffffff',
                    'text_color_active' => '#ffffff',
                    'button_label' => 'Discover',
                    'button_url' => '#',
                    'button_target' => '_self',
                    'button_bg_color' => '',
                    'button_text_color' => '',
                    'button_border_radius' => '',
                    'button_bg_hover' => '#111111',
                    'button_text_hover' => '#ffffff',
                    'button_border_hover' => '#111111',
                    'button_bg_active' => '#111111',
                    'button_text_active' => '#ffffff',
                    'button_border_active' => '#111111',
                    'button2_label' => '',
                    'button2_url' => '',
                    'button2_target' => '_self',
                    'button2_bg_color' => '',
                    'button2_text_color' => '',
                    'button2_border_radius' => '',
                ],
            ],
        ];
    }

    public function register_assets() {
        $css_rel = 'assets/laville-panels.css';
        $js_rel = 'assets/laville-panels.js';
        $css_path = plugin_dir_path(__FILE__) . $css_rel;
        $js_path = plugin_dir_path(__FILE__) . $js_rel;

        $css_ver = file_exists($css_path) ? (string) filemtime($css_path) : '1.0.0';
        $js_ver = file_exists($js_path) ? (string) filemtime($js_path) : '1.0.0';

        wp_register_style('laville-panels-style', plugin_dir_url(__FILE__) . $css_rel, [], $css_ver);
        wp_register_script('laville-panels-script', plugin_dir_url(__FILE__) . $js_rel, [], $js_ver, true);
    }

    public function render_shortcode($atts) {
        $atts = shortcode_atts([
            'debug' => '0',
        ], $atts, 'laville_panels');

        $defaults = $this->get_defaults();
        $saved = get_option(self::OPTION_KEY, []);
        $data = is_array($saved) ? array_replace_recursive($defaults, $saved) : $defaults;
        $debug = ($atts['debug'] === '1' || isset($_GET['laville_debug'])) ? '1' : '0';

        wp_enqueue_style('laville-panels-style');
        wp_enqueue_script('laville-panels-script');

        $uid = 'laville-panels-' . wp_rand(1000, 99999);

        ob_start();
        ?>
        <section
            id="<?php echo esc_attr($uid); ?>"
            class="laville-panels"
            data-debug="<?php echo esc_attr($debug); ?>"
            data-effect="<?php echo esc_attr($data['global']['transition_effect']); ?>"
            data-initial-bg="<?php echo esc_url($data['global']['initial_bg_image']); ?>"
            data-autoplay-initial-delay="<?php echo esc_attr($data['global']['autoplay_initial_delay']); ?>"
            data-autoplay-section-pause="<?php echo esc_attr($data['global']['autoplay_section_pause']); ?>"
            data-initial-return-delay="<?php echo esc_attr($data['global']['initial_return_delay']); ?>"
            data-idle-bg="<?php echo esc_url($data['global']['idle_bg_image']); ?>"
            data-idle-bg-max-width="<?php echo esc_attr($data['global']['idle_bg_max_width']); ?>"
            data-idle-bg-width-source="<?php echo esc_attr($data['global']['idle_bg_width_source']); ?>"
            style="--lv-main-desktop:<?php echo esc_attr($data['global']['main_height_desktop']); ?>;--lv-bottom-desktop:<?php echo esc_attr($data['global']['bottom_height_desktop']); ?>;--lv-main-mobile:<?php echo esc_attr($data['global']['main_height_mobile']); ?>;--lv-speed:<?php echo esc_attr($data['global']['animation_speed']); ?>ms;--lv-overlay-side:<?php echo esc_attr($data['global']['overlay_side_color']); ?>"
        >
            <div class="laville-main" aria-live="polite">
                <div class="laville-main__bg laville-main__bg--a is-active"></div>
                <div class="laville-main__bg laville-main__bg--b"></div>
                <?php if (!empty($data['global']['overlay_image'])) : ?>
                    <div class="laville-main__mask-wrap" aria-hidden="true">
                        <img class="laville-main__mask" src="<?php echo esc_url($data['global']['overlay_image']); ?>" alt="" />
                    </div>
                <?php endif; ?>
            </div>
            <div class="laville-links" role="navigation" aria-label="Panel links">
                <?php foreach ($data['sections'] as $i => $section) : ?>
                    <div
                        class="laville-link <?php echo esc_attr($data['global']['link_classes']); ?>"
                        role="button"
                        tabindex="0"
                        data-index="<?php echo esc_attr((string) $i); ?>"
                        data-bg="<?php echo esc_url($section['bg_image']); ?>"
                        data-bg-max-width="<?php echo esc_attr($section['bg_max_width']); ?>"
                        style="--lv-link-item-bg-default-desktop:<?php echo esc_attr($section['bg_color_default_desktop']); ?>;--lv-link-item-bg-hover-desktop:<?php echo esc_attr($section['bg_color_hover_desktop']); ?>;--lv-link-item-bg-active-desktop:<?php echo esc_attr($section['bg_color_active_desktop']); ?>;--lv-link-item-bg-default-mobile:<?php echo esc_attr(!empty($section['bg_color_default_mobile']) ? $section['bg_color_default_mobile'] : $section['bg_color_default_desktop']); ?>;--lv-link-item-bg-hover-mobile:<?php echo esc_attr(!empty($section['bg_color_hover_mobile']) ? $section['bg_color_hover_mobile'] : $section['bg_color_hover_desktop']); ?>;--lv-link-item-bg-active-mobile:<?php echo esc_attr(!empty($section['bg_color_active_mobile']) ? $section['bg_color_active_mobile'] : $section['bg_color_active_desktop']); ?>;--lv-link-item-text-default:<?php echo esc_attr($section['text_color_default']); ?>;--lv-link-item-text-hover:<?php echo esc_attr($section['text_color_hover']); ?>;--lv-link-item-text-active:<?php echo esc_attr($section['text_color_active']); ?>;--lv-link-item-btn-bg:<?php echo esc_attr($section['button_bg_color']); ?>;--lv-link-item-btn-text:<?php echo esc_attr($section['button_text_color']); ?>;--lv-link-item-btn-radius:<?php echo esc_attr(!empty($section['button_border_radius']) ? $section['button_border_radius'] : '999px'); ?>;--lv-link-item-btn-bg-hover:<?php echo esc_attr($section['button_bg_hover']); ?>;--lv-link-item-btn-text-hover:<?php echo esc_attr($section['button_text_hover']); ?>;--lv-link-item-btn-border-hover:<?php echo esc_attr($section['button_border_hover']); ?>;--lv-link-item-btn-bg-active:<?php echo esc_attr($section['button_bg_active']); ?>;--lv-link-item-btn-text-active:<?php echo esc_attr($section['button_text_active']); ?>;--lv-link-item-btn-border-active:<?php echo esc_attr($section['button_border_active']); ?>;--lv-link-item-btn2-bg:<?php echo esc_attr($section['button2_bg_color']); ?>;--lv-link-item-btn2-text:<?php echo esc_attr($section['button2_text_color']); ?>;--lv-link-item-btn2-radius:<?php echo esc_attr(!empty($section['button2_border_radius']) ? $section['button2_border_radius'] : '999px'); ?>"
                    >
                        <span class="laville-link__title" style="<?php echo esc_attr($section['title_style']); ?>"><?php echo esc_html($section['title']); ?></span>
                        <div class="laville-link__text"><?php echo wp_kses_post($section['text']); ?></div>
                        <?php if (!empty($section['button_url']) || !empty($section['button2_url'])) : ?>
                            <div class="laville-link__buttons">
                                <?php if (!empty($section['button_url'])) : ?>
                                    <a
                                        class="laville-link__button laville-link__button--primary <?php echo esc_attr($data['global']['button_classes']); ?>"
                                        href="<?php echo esc_url($section['button_url']); ?>"
                                        target="<?php echo esc_attr($section['button_target']); ?>"
                                        <?php echo $section['button_target'] === '_blank' ? 'rel="noopener noreferrer"' : ''; ?>
                                    ><?php echo esc_html(!empty($section['button_label']) ? $section['button_label'] : 'Discover'); ?></a>
                                <?php endif; ?>
                                <?php if (!empty($section['button2_url'])) : ?>
                                    <a
                                        class="laville-link__button laville-link__button--secondary <?php echo esc_attr($data['global']['button_classes']); ?>"
                                        href="<?php echo esc_url($section['button2_url']); ?>"
                                        target="<?php echo esc_attr($section['button2_target']); ?>"
                                        <?php echo $section['button2_target'] === '_blank' ? 'rel="noopener noreferrer"' : ''; ?>
                                    ><?php echo esc_html(!empty($section['button2_label']) ? $section['button2_label'] : 'Discover'); ?></a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }
}

new LaVilleCinematicPanels();

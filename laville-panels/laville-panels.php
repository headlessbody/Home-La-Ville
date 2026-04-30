<?php
/**
 * Plugin Name: La Ville Cinematic Panels
 * Description: Full-frame 3-panel cinematic shortcode with global settings page.
 * Version: 1.2.2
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
        $this->field('Desktop Height', self::OPTION_KEY . '[global][height_desktop]', $data['global']['height_desktop']);
        $this->field('Mobile Height', self::OPTION_KEY . '[global][height_mobile]', $data['global']['height_mobile']);
        $this->field('Overlay Strength (0-1)', self::OPTION_KEY . '[global][overlay_strength]', $data['global']['overlay_strength'], 'number', '0', '1', '0.05');
        $this->field('Animation Speed (ms)', self::OPTION_KEY . '[global][animation_speed]', $data['global']['animation_speed'], 'number', '250', '2000', '10');
        $this->select_field('Mobile Mode', self::OPTION_KEY . '[global][mobile_mode]', $data['global']['mobile_mode'], [
            'tap-expand' => 'Tap Expand',
            'swipe' => 'Swipe'
        ]);
        $this->field('Accent Color', self::OPTION_KEY . '[global][accent_color]', $data['global']['accent_color'], 'color');
        $this->field('Text Color', self::OPTION_KEY . '[global][text_color]', $data['global']['text_color'], 'color');
        $this->media_field('Top Overlay Image URL', self::OPTION_KEY . '[global][overlay_image]', $data['global']['overlay_image']);
        $this->field('Desktop Idle Overlay Text', self::OPTION_KEY . '[global][overlay_idle_text]', $data['global']['overlay_idle_text']);
        echo '</div>';

        for ($i = 0; $i < 3; $i++) {
            $index = $i + 1;
            $section = $data['sections'][$i];
            echo '<div class="laville-section">';
            echo '<h2>Section ' . esc_html($index) . '</h2>';
            echo '<div class="laville-grid">';
            $this->media_field('Background Image URL', self::OPTION_KEY . "[sections][$i][bg_image]", $section['bg_image']);
            $this->media_field('Foreground Image URL', self::OPTION_KEY . "[sections][$i][fg_image]", $section['fg_image']);
            $this->field('Title', self::OPTION_KEY . "[sections][$i][title]", $section['title']);
            $this->field('Overlay Text', self::OPTION_KEY . "[sections][$i][overlay_text]", $section['overlay_text']);
            $this->textarea_field('Text', self::OPTION_KEY . "[sections][$i][text]", $section['text']);
            $this->field('Button Label', self::OPTION_KEY . "[sections][$i][button_label]", $section['button_label']);
            $this->field('Button URL', self::OPTION_KEY . "[sections][$i][button_url]", $section['button_url']);
            $this->select_field('Button Target', self::OPTION_KEY . "[sections][$i][button_target]", $section['button_target'], [
                '_self' => 'Same Tab',
                '_blank' => 'New Tab'
            ]);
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

    public function sanitize_settings($input) {
        $defaults = $this->get_defaults();
        $out = $defaults;

        $out['global']['height_desktop'] = sanitize_text_field($input['global']['height_desktop'] ?? $defaults['global']['height_desktop']);
        $out['global']['height_mobile'] = sanitize_text_field($input['global']['height_mobile'] ?? $defaults['global']['height_mobile']);
        $out['global']['overlay_strength'] = (string) max(0, min(1, floatval($input['global']['overlay_strength'] ?? $defaults['global']['overlay_strength'])));
        $out['global']['animation_speed'] = (string) max(250, min(2000, intval($input['global']['animation_speed'] ?? $defaults['global']['animation_speed'])));
        $out['global']['mobile_mode'] = in_array(($input['global']['mobile_mode'] ?? ''), ['tap-expand', 'swipe'], true) ? $input['global']['mobile_mode'] : 'tap-expand';
        $out['global']['accent_color'] = sanitize_hex_color($input['global']['accent_color'] ?? $defaults['global']['accent_color']) ?: $defaults['global']['accent_color'];
        $out['global']['text_color'] = sanitize_hex_color($input['global']['text_color'] ?? $defaults['global']['text_color']) ?: $defaults['global']['text_color'];
        $out['global']['overlay_image'] = esc_url_raw($input['global']['overlay_image'] ?? '');
        $out['global']['overlay_idle_text'] = sanitize_text_field($input['global']['overlay_idle_text'] ?? '');

        for ($i = 0; $i < 3; $i++) {
            $sec = $input['sections'][$i] ?? [];
            $out['sections'][$i]['bg_image'] = esc_url_raw($sec['bg_image'] ?? '');
            $out['sections'][$i]['fg_image'] = esc_url_raw($sec['fg_image'] ?? '');
            $out['sections'][$i]['title'] = sanitize_text_field($sec['title'] ?? '');
            $out['sections'][$i]['overlay_text'] = sanitize_text_field($sec['overlay_text'] ?? '');
            $out['sections'][$i]['text'] = sanitize_textarea_field($sec['text'] ?? '');
            $out['sections'][$i]['button_label'] = sanitize_text_field($sec['button_label'] ?? '');
            $out['sections'][$i]['button_url'] = esc_url_raw($sec['button_url'] ?? '');
            $out['sections'][$i]['button_target'] = ($sec['button_target'] ?? '_self') === '_blank' ? '_blank' : '_self';
        }

        return $out;
    }

    private function get_defaults() {
        return [
            'global' => [
                'height_desktop' => '100vh',
                'height_mobile' => '100dvh',
                'overlay_strength' => '0.45',
                'animation_speed' => '700',
                'mobile_mode' => 'tap-expand',
                'accent_color' => '#d6b36a',
                'text_color' => '#ffffff',
                'overlay_image' => '',
                'overlay_idle_text' => '',
            ],
            'sections' => [
                [
                    'bg_image' => '',
                    'fg_image' => '',
                    'title' => 'Section One',
                    'overlay_text' => 'Section One',
                    'text' => 'Add a short cinematic line here.',
                    'button_label' => 'Explore',
                    'button_url' => '#',
                    'button_target' => '_self',
                ],
                [
                    'bg_image' => '',
                    'fg_image' => '',
                    'title' => 'Section Two',
                    'overlay_text' => 'Section Two',
                    'text' => 'Add a short cinematic line here.',
                    'button_label' => 'Explore',
                    'button_url' => '#',
                    'button_target' => '_self',
                ],
                [
                    'bg_image' => '',
                    'fg_image' => '',
                    'title' => 'Section Three',
                    'overlay_text' => 'Section Three',
                    'text' => 'Add a short cinematic line here.',
                    'button_label' => 'Explore',
                    'button_url' => '#',
                    'button_target' => '_self',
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
            data-mobile-mode="<?php echo esc_attr($data['global']['mobile_mode']); ?>"
            data-debug="<?php echo esc_attr($debug); ?>"
            data-overlay-idle-text="<?php echo esc_attr($data['global']['overlay_idle_text']); ?>"
            style="--lv-h-desktop:<?php echo esc_attr($data['global']['height_desktop']); ?>;--lv-h-mobile:<?php echo esc_attr($data['global']['height_mobile']); ?>;--lv-overlay:<?php echo esc_attr($data['global']['overlay_strength']); ?>;--lv-speed:<?php echo esc_attr($data['global']['animation_speed']); ?>ms;--lv-accent:<?php echo esc_attr($data['global']['accent_color']); ?>;--lv-text:<?php echo esc_attr($data['global']['text_color']); ?>"
        >
            <div class="laville-top-overlay" aria-hidden="true">
                <?php if (!empty($data['global']['overlay_image'])) : ?>
                    <img class="laville-top-overlay__img" src="<?php echo esc_url($data['global']['overlay_image']); ?>" alt="" />
                <?php endif; ?>
                <div class="laville-top-overlay__text"><?php echo esc_html($data['sections'][0]['overlay_text'] ?: $data['sections'][0]['title']); ?></div>
            </div>
            <?php foreach ($data['sections'] as $i => $section) : ?>
                <article
                    class="laville-panel"
                    style="--lv-bg:url('<?php echo esc_url($section['bg_image']); ?>');background-image:url('<?php echo esc_url($section['bg_image']); ?>')"
                    data-index="<?php echo esc_attr((string) $i); ?>"
                    data-overlay-text="<?php echo esc_attr($section['overlay_text'] ?: $section['title']); ?>"
                    tabindex="0"
                >
                    <div class="laville-panel__bg"></div>
                    <div class="laville-panel__gradient"></div>
                    <?php if (!empty($section['bg_image'])) : ?>
                        <img class="laville-panel__bgimg" src="<?php echo esc_url($section['bg_image']); ?>" alt="" loading="eager" decoding="async" />
                    <?php endif; ?>
                    <?php if (!empty($section['fg_image'])) : ?>
                        <img class="laville-panel__fg" src="<?php echo esc_url($section['fg_image']); ?>" alt="<?php echo esc_attr($section['title']); ?>" loading="lazy" />
                    <?php endif; ?>
                    <div class="laville-panel__content">
                        <h2><?php echo esc_html($section['title']); ?></h2>
                        <p><?php echo esc_html($section['text']); ?></p>
                        <?php if (!empty($section['button_url']) && !empty($section['button_label'])) : ?>
                            <a class="laville-panel__btn" href="<?php echo esc_url($section['button_url']); ?>" target="<?php echo esc_attr($section['button_target']); ?>" <?php echo $section['button_target'] === '_blank' ? 'rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($section['button_label']); ?></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
        <?php
        return ob_get_clean();
    }
}

new LaVilleCinematicPanels();

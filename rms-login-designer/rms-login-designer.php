<?php
/**
 * Plugin Name: RMS Login Designer
 * Plugin URI: https://www.royalmedia.us/plugins/rms-login-designer
 * Description: Customize the WordPress login page with a glassmorphism design (logo/background/colors) from an admin settings page.
 * Version: 1.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Mike Gregson
 * Author URI: https://www.royalmedia.us
 * License: GPL v2 or later
 * Text Domain: rms-login-designer
 */

if (!defined('ABSPATH')) exit;

final class RMS_Login_Designer {
    const OPT       = 'rms_login_designer_settings';
    const PAGE_SLUG = 'rms-login-designer';
    const VER       = '1.1.0';

    public function __construct() {
        // Admin
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'register']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);

        // Login
        add_action('login_enqueue_scripts', [$this, 'login_assets']);
        add_action('login_footer', [$this, 'login_footer']);
        add_filter('login_body_class', [$this, 'login_body_class']);

        // Logo behavior
        add_filter('login_headerurl', fn() => home_url('/'));
        add_filter('login_headertext', fn() => get_bloginfo('name'));
    }

    private function defaults(): array {
        return [
            // Media
            'logo' => 'https://www.nepalipasal.ro/wp-content/uploads/2026/01/Nepali_Pasal_Logo.png',
            'bg'   => 'https://www.nepalipasal.ro/wp-content/uploads/2026/01/login_bg.jpg',
            'blob' => '',

            // Layout
            'card_width' => 520,
            'radius'     => 18,
            'blur'       => 16,
            'login_shift_vh' => 10, // move content down 10% (desktop); CSS will reduce on small screens
            'logo_size'  => 250,    // px (will clamp on small screens via CSS)

            // Glass
            'glass_opacity'  => 0.18,
            'border_opacity' => 0.20,

            // Text
            'text_opacity'  => 0.92,
            'muted_opacity' => 0.75,

            // Overlay
            'blob_opacity'  => 0.65,

            // Colors (rgba)
            'btn1' => 'rgba(255,255,255,.20)',
            'btn2' => 'rgba(255,255,255,.06)',
            'link_color' => 'rgba(255,255,255,.78)',
            'link_hover_color' => 'rgba(255,255,255,1)',
            'input_bg' => 'rgba(255,255,255,.16)',
            'footer_text_color' => 'rgba(255,255,255,.85)',

            // Behavior
            'hide_language_switcher' => 1,
            'hide_privacy_link_mobile' => 1,
        ];
    }

    private function get(): array {
        return wp_parse_args(get_option(self::OPT, []), $this->defaults());
    }

    public function menu() {
        add_options_page(
            'RMS Login Designer',
            'RMS Login Designer',
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'page']
        );
    }

    public function register() {
        register_setting('rms_login_designer_group', self::OPT, ['sanitize_callback' => [$this, 'sanitize']]);
        add_settings_section('rms_login_designer_sec', '', '__return_false', self::PAGE_SLUG);

        $fields = [
            // Media
            ['logo', 'Logo'],
            ['bg', 'Background image'],
            ['blob', 'Blob overlay (optional)'],

            // Layout
            ['card_width', 'Card width (px)'],
            ['radius', 'Card radius (px)'],
            ['blur', 'Glass blur (px)'],
            ['login_shift_vh', 'Vertical offset (vh)'],
            ['logo_size', 'Logo size (px)'],

            // Glass/text
            ['glass_opacity', 'Glass opacity (0–0.35)'],
            ['border_opacity', 'Border opacity (0–0.5)'],
            ['text_opacity', 'Text opacity (0–1)'],
            ['muted_opacity', 'Muted text opacity (0–1)'],
            ['blob_opacity', 'Blob opacity (0–1)'],

            // Colors
            ['btn1', 'Button gradient start (rgba)'],
            ['btn2', 'Button gradient end (rgba)'],
            ['link_color', 'Link color (rgba)'],
            ['link_hover_color', 'Link hover color (rgba)'],
            ['input_bg', 'Input background (rgba)'],
            ['footer_text_color', 'Footer text color (rgba)'],

            // Toggles
            ['hide_language_switcher', 'Hide language switcher'],
            ['hide_privacy_link_mobile', 'Hide privacy link on mobile/short screens'],
        ];

        foreach ($fields as [$key, $label]) {
            add_settings_field(
                $key,
                esc_html($label),
                [$this, 'field'],
                self::PAGE_SLUG,
                'rms_login_designer_sec',
                ['key' => $key]
            );
        }
    }

    public function sanitize($in) {
        $d = $this->defaults();
        $o = [];

        // URLs
        foreach (['logo','bg','blob'] as $k) {
            $o[$k] = isset($in[$k]) ? esc_url_raw($in[$k]) : $d[$k];
        }

        // ints
        $o['card_width'] = $this->clamp_int($in['card_width'] ?? $d['card_width'], 300, 720);
        $o['radius']     = $this->clamp_int($in['radius'] ?? $d['radius'], 0, 60);
        $o['blur']       = $this->clamp_int($in['blur'] ?? $d['blur'], 0, 30);
        $o['login_shift_vh'] = $this->clamp_int($in['login_shift_vh'] ?? $d['login_shift_vh'], 0, 20);
        $o['logo_size']  = $this->clamp_int($in['logo_size'] ?? $d['logo_size'], 80, 350);

        // floats
        $o['glass_opacity']  = $this->clamp_float($in['glass_opacity'] ?? $d['glass_opacity'], 0, 0.35);
        $o['border_opacity'] = $this->clamp_float($in['border_opacity'] ?? $d['border_opacity'], 0, 0.50);
        $o['text_opacity']   = $this->clamp_float($in['text_opacity'] ?? $d['text_opacity'], 0, 1);
        $o['muted_opacity']  = $this->clamp_float($in['muted_opacity'] ?? $d['muted_opacity'], 0, 1);
        $o['blob_opacity']   = $this->clamp_float($in['blob_opacity'] ?? $d['blob_opacity'], 0, 1);

        // rgba strings
        foreach (['btn1','btn2','link_color','link_hover_color','input_bg','footer_text_color'] as $k) {
            $val = isset($in[$k]) ? trim((string)$in[$k]) : $d[$k];
            $o[$k] = $this->is_rgba($val) ? $val : $d[$k];
        }

        // toggles
        $o['hide_language_switcher'] = !empty($in['hide_language_switcher']) ? 1 : 0;
        $o['hide_privacy_link_mobile'] = !empty($in['hide_privacy_link_mobile']) ? 1 : 0;

        return $o;
    }

    private function clamp_int($v, $min, $max): int {
        $v = (int)$v;
        return max($min, min($max, $v));
    }

    private function clamp_float($v, $min, $max): float {
        $v = (float)$v;
        return max($min, min($max, $v));
    }

    private function is_rgba(string $v): bool {
        return (bool) preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}(\s*,\s*(0(\.\d+)?|1(\.0+)?))?\s*\)$/i', $v);
    }

    public function admin_assets($hook) {
        if ($hook !== 'settings_page_' . self::PAGE_SLUG) return;

        wp_enqueue_media();
        wp_enqueue_script(
            'rms-login-designer-admin',
            plugin_dir_url(__FILE__) . 'assets/js/admin.js',
            ['jquery'],
            self::VER,
            true
        );
    }

    public function field($args) {
        $k = $args['key'];
        $s = $this->get();
        $name = self::OPT . '[' . esc_attr($k) . ']';
        $val = $s[$k] ?? '';

        // Media fields
        if (in_array($k, ['logo','bg','blob'], true)) {
            ?>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <input type="text" class="regular-text rms-media-url" name="<?php echo esc_attr($name); ?>"
                       value="<?php echo esc_attr($val); ?>" placeholder="Select an image..." />
                <button type="button" class="button rms-pick" data-target="<?php echo esc_attr($k); ?>">Select</button>
                <button type="button" class="button rms-clear" data-target="<?php echo esc_attr($k); ?>">Clear</button>
                <?php if (!empty($val)) : ?>
                    <div style="flex-basis:100%;margin-top:8px;">
                        <img src="<?php echo esc_url($val); ?>" alt=""
                             style="max-width:260px;height:auto;border:1px solid #ddd;border-radius:10px;background:#fff;" />
                    </div>
                <?php endif; ?>
            </div>
            <?php
            return;
        }

        // Toggle fields
        if (in_array($k, ['hide_language_switcher','hide_privacy_link_mobile'], true)) {
            $checked = !empty($val) ? 'checked' : '';
            $label = ($k === 'hide_language_switcher')
                ? 'Hide the WP language switcher on the login page'
                : 'Hide the Privacy Policy link on mobile/short screens (prevents overlap)';
            echo '<label><input type="checkbox" name="'.esc_attr($name).'" value="1" '.$checked.'> '.esc_html($label).'</label>';
            return;
        }

        // RGBA fields
        if (in_array($k, ['btn1','btn2','link_color','link_hover_color','input_bg','footer_text_color'], true)) {
            echo '<input type="text" class="regular-text" name="'.esc_attr($name).'" value="'.esc_attr($val).'" placeholder="rgba(255,255,255,.20)" />';
            echo '<p class="description">Use rgba(...) format. Example: rgba(255,255,255,.85)</p>';
            return;
        }

        // Float fields
        if (in_array($k, ['glass_opacity','border_opacity','text_opacity','muted_opacity','blob_opacity'], true)) {
            $step = 0.01;
            $min = 0; $max = 1;
            if ($k === 'glass_opacity') { $max = 0.35; }
            if ($k === 'border_opacity') { $max = 0.50; }
            echo '<input type="number" step="'.$step.'" min="'.$min.'" max="'.$max.'" class="small-text" name="'.esc_attr($name).'" value="'.esc_attr($val).'" />';
            return;
        }

        // Int fields
        echo '<input type="number" class="small-text" name="'.esc_attr($name).'" value="'.esc_attr($val).'" />';
    }

    public function page() {
        if (!current_user_can('manage_options')) return;
        ?>
        <div class="wrap">
            <h1>RMS Login Designer</h1>
            <p>These settings affect <code>/wp-login.php</code>. Use the preview button to check desktop/mobile behavior.</p>
            <p>
                <a class="button button-secondary" target="_blank" rel="noopener" href="<?php echo esc_url(wp_login_url()); ?>">
                    Open login preview
                </a>
            </p>

            <form method="post" action="options.php">
                <?php
                settings_fields('rms_login_designer_group');
                do_settings_sections(self::PAGE_SLUG);
                submit_button('Save');
                ?>
            </form>
        </div>
        <?php
    }

    public function login_assets() {
        $s = $this->get();

        wp_enqueue_style(
            'rms-login-designer-login',
            plugin_dir_url(__FILE__) . 'assets/css/login.css',
            [],
            self::VER
        );

        $glass_bg     = 'rgba(255,255,255,' . $s['glass_opacity'] . ')';
        $glass_border = 'rgba(255,255,255,' . $s['border_opacity'] . ')';
        $text         = 'rgba(255,255,255,' . $s['text_opacity'] . ')';
        $muted        = 'rgba(255,255,255,' . $s['muted_opacity'] . ')';

        $bg   = $s['bg']   ? "url('".esc_url_raw($s['bg'])."')" : 'none';
        $blob = $s['blob'] ? "url('".esc_url_raw($s['blob'])."')" : 'none';
        $logo = $s['logo'] ? "url('".esc_url_raw($s['logo'])."')" : 'none';

        $vars = "
:root{
  --card-w: {$s['card_width']}px;
  --radius: {$s['radius']}px;
  --blur: {$s['blur']}px;

  --glass-bg: {$glass_bg};
  --glass-border: {$glass_border};

  --text: {$text};
  --muted: {$muted};

  --btn1: {$s['btn1']};
  --btn2: {$s['btn2']};

  --link: {$s['link_color']};
  --link-hover: {$s['link_hover_color']};
  --input-bg: {$s['input_bg']};
  --footer-text: {$s['footer_text_color']};

  --bg: {$bg};
  --blob: {$blob};
  --blob-opacity: {$s['blob_opacity']};

  --logo: {$logo};
  --logo-size: {$s['logo_size']}px;

  --login-shift: {$s['login_shift_vh']}vh;
}
";
        wp_add_inline_style('rms-login-designer-login', $vars);
    }

    public function login_body_class($classes) {
        $s = $this->get();
        if (!empty($s['hide_language_switcher'])) {
            $classes[] = 'rms-hide-lang';
        }
        if (!empty($s['hide_privacy_link_mobile'])) {
            $classes[] = 'rms-hide-privacy-mobile';
        }
        return $classes;
    }

    public function login_footer() {
        ?>
        <div class="rms-login-footer">
            <div class="rms-login-footer-inner">
                <div class="rms-login-footer-copy">2026 © Nepali Pasal Market. All Rights Reserved!</div>
                <div class="rms-login-footer-made">
                    Made with 💗 by <a href="https://www.royalmedia.us/" target="_blank" rel="noopener">Royal Media Agency</a>
                </div>
            </div>
        </div>
        <?php
    }
}

new RMS_Login_Designer();

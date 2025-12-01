<?php
/*
Plugin Name: Security Headers
Description: Aggiunge header di sicurezza e nonce per CSP con pannello di configurazione.
Version:     1.3.2
Author:      VitaminaStudio.it
Author URI:  https://vitaminastudio.it
*/

// Aggiungi menu nel pannello admin
add_action('admin_menu', 'vsh_add_admin_menu');
add_action('admin_init', 'vsh_settings_init');

function vsh_add_admin_menu() {
    add_options_page(
        'Vit Security Headers',
        'Vit Security Headers',
        'manage_options',
        'vit_security_headers',
        'vsh_options_page'
    );
}

function vsh_settings_init() {
    register_setting('vsh_settings', 'vsh_options');

    add_settings_section(
        'vsh_section',
        'Configura le eccezioni per Content Security Policy',
        'vsh_settings_section_callback',
        'vsh_settings'
    );

    // Lista delle eccezioni configurabili
    $exceptions = vsh_get_exceptions_list();
    
    foreach ($exceptions as $key => $exception) {
        add_settings_field(
            $key,
            $exception['label'],
            'vsh_checkbox_render',
            'vsh_settings',
            'vsh_section',
            array('key' => $key, 'description' => $exception['description'])
        );
    }
}

function vsh_get_exceptions_list() {
    return array(
        'google' => array(
            'label' => 'Google / Google Tag Manager',
            'description' => 'Abilita script da Google e Google Tag Manager (analytics, tag manager)',
            'domains' => array('https://www.google.com', 'https://google.com', 'https://www.googletagmanager.com', 'https://googletagmanager.com')
        ),
        'google_analytics' => array(
            'label' => 'Google Analytics',
            'description' => 'Abilita connessioni a Google Analytics per il tracciamento',
            'domains' => array('https://region1.google-analytics.com')
        ),
        'google_fonts' => array(
            'label' => 'Google Fonts',
            'description' => 'Consente il caricamento di font da Google Fonts',
            'domains' => array('https://fonts.googleapis.com', 'https://fonts.gstatic.com')
        ),
        'iubenda' => array(
            'label' => 'Iubenda',
            'description' => 'Abilita script e connessioni per cookie banner e privacy policy di Iubenda',
            'domains' => array('https://cs.iubenda.com', 'https://cdn.iubenda.com', 'https://embeds.iubenda.com', 'https://idb.iubenda.com')
        ),
        'fontawesome' => array(
            'label' => 'Font Awesome',
            'description' => 'Consente il caricamento di icone da Font Awesome CDN',
            'domains' => array('https://use.fontawesome.com')
        ),
        'hcaptcha' => array(
            'label' => 'hCaptcha',
            'description' => 'Abilita il servizio hCaptcha per la protezione anti-bot nei form',
            'domains' => array('https://js.hcaptcha.com', 'https://newassets.hcaptcha.com')
        ),
        'recaptcha' => array(
            'label' => 'Google reCAPTCHA',
            'description' => 'Abilita Google reCAPTCHA per la protezione anti-spam nei form',
            'domains' => array('https://www.gstatic.com', 'https://www.google.com/recaptcha')
        ),
        'ncaptcha' => array(
            'label' => 'nCaptcha',
            'description' => 'Abilita il servizio nCaptcha per la protezione anti-bot',
            'domains' => array('https://js.ncaptcha.com')
        ),
        'leadchampion' => array(
            'label' => 'LeadChampion',
            'description' => 'Abilita script da LeadChampion per form e lead generation',
            'domains' => array('https://cdn.leadchampion.com')
        ),
        'wordpress_widgets' => array(
            'label' => 'WordPress.com Widgets',
            'description' => 'Abilita widget e contenuti da WordPress.com (s0.wp.com, widgets.wp.com)',
            'domains' => array('https://s0.wp.com', 'https://widgets.wp.com')
        ),
        'data_uri' => array(
            'label' => 'Data URI (data:)',
            'description' => 'Consente l\'uso di data: URI per font e immagini embedded inline',
            'domains' => array('data:')
        ),
        'unsafe_inline' => array(
            'label' => 'Script Inline (unsafe-inline)',
            'description' => 'Permette l\'esecuzione di script inline. ATTENZIONE: riduce la sicurezza',
            'domains' => array("'unsafe-inline'")
        )
    );
}

function vsh_settings_section_callback() {
    echo '<p>Seleziona le eccezioni da abilitare per il Content Security Policy. Abilita solo i servizi che utilizzi effettivamente sul tuo sito.</p>';
}

function vsh_checkbox_render($args) {
    $options = get_option('vsh_options');
    $key = $args['key'];
    $checked = isset($options[$key]) ? $options[$key] : '0';
    ?>
    <label>
        <input type='checkbox' name='vsh_options[<?php echo esc_attr($key); ?>]' <?php checked($checked, '1'); ?> value='1'>
        <span style="color: #666; font-size: 13px;"><?php echo esc_html($args['description']); ?></span>
    </label>
    <?php
}

function vsh_options_page() {
    ?>
    <div class="wrap">
        <h1>Vit Security Headers</h1>
        <form action='options.php' method='post'>
            <?php
            settings_fields('vsh_settings');
            do_settings_sections('vsh_settings');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// Invia gli header il prima possibile
add_action('template_redirect', 'cg_send_security_headers', 1);

// Genera nonce all'init
add_action('init', function() {
    if ( is_admin() ) {
        return;
    }
    if ( defined('ELEMENTOR_VERSION') && Elementor\Plugin::instance()->editor->is_edit_mode() ) {
        return;
    }
    if ( class_exists('ET_Builder_Plugin') && ET_Builder_Plugin::instance()->is_builder_plugin_active() ) {
        return;
    }
    if ( defined('WPB_VC_VERSION') && ( isset($_GET['vc_inline']) || isset($_GET['vc_editable']) ) ) {
        return;
    }

    // Genera nonce e rendilo disponibile globalmente
    if (!defined('CG_CSP_NONCE')) {
        $nonce = base64_encode(random_bytes(16));
        define('CG_CSP_NONCE', $nonce);
    }

    // Aggiunge nonce agli script e stili inline gestiti da WP
    add_filter('script_loader_tag', 'cg_add_nonce_script', 10, 3);
    add_filter('style_loader_tag', 'cg_add_nonce_style', 10, 4);
}, 1);

/**
 * Aggiunge il nonce al tag <script>
 */
function cg_add_nonce_script($tag, $handle, $src) {
    if ( defined('CG_CSP_NONCE') ) {
        return str_replace('<script ', "<script nonce=\"" . CG_CSP_NONCE . "\" ", $tag);
    }
    return $tag;
}

/**
 * Aggiunge il nonce al tag <link rel="stylesheet"> e <style>
 */
function cg_add_nonce_style($html, $handle, $href, $media) {
    if ( defined('CG_CSP_NONCE') ) {
        return str_replace('<link ', "<link nonce=\"" . CG_CSP_NONCE . "\" ", $html);
    }
    return $html;
}

/**
 * Invia direttamente gli header di sicurezza
 */
function cg_send_security_headers() {
    if ( is_admin() ) {
        return;
    }
    
    // Non inviare header se già inviati
    if ( headers_sent() ) {
        return;
    }
    
    $headers = cg_build_security_headers();
    foreach ($headers as $key => $value) {
        header($key . ': ' . $value, true);
    }
}

/**
 * Aggiunge header di sicurezza incluso CSP con nonce (per wp_headers filter)
 */
function cg_add_security_headers($headers) {
    if ( is_admin() ) {
        return $headers;
    }
    
    $security_headers = cg_build_security_headers();
    return array_merge($headers, $security_headers);
}

/**
 * Costruisce l'array degli header di sicurezza
 */
function cg_build_security_headers() {
    $nonce = defined('CG_CSP_NONCE') ? CG_CSP_NONCE : '';
    $options = get_option('vsh_options', array());
    $exceptions = vsh_get_exceptions_list();

    // Costruisci dinamicamente le liste di domini in base alle opzioni attive
    $script_domains = array("'self'");
    $style_domains = array("'self'");
    $font_domains = array("'self'");
    $connect_domains = array("'self'");
    $frame_domains = array("'self'");

    // Unsafe inline
    if (isset($options['unsafe_inline']) && $options['unsafe_inline'] == '1') {
        $script_domains[] = "'unsafe-inline'";
        $style_domains[] = "'unsafe-inline'";
    }

    // Google / Google Tag Manager
    if (isset($options['google']) && $options['google'] == '1') {
        $script_domains = array_merge($script_domains, $exceptions['google']['domains']);
        $frame_domains = array_merge($frame_domains, array('https://www.google.com'));
    }

    // Google Analytics
    if (isset($options['google_analytics']) && $options['google_analytics'] == '1') {
        $script_domains = array_merge($script_domains, $exceptions['google_analytics']['domains']);
        $connect_domains = array_merge($connect_domains, $exceptions['google_analytics']['domains']);
    }

    // Google Fonts
    if (isset($options['google_fonts']) && $options['google_fonts'] == '1') {
        $script_domains = array_merge($script_domains, $exceptions['google_fonts']['domains']);
        $style_domains = array_merge($style_domains, $exceptions['google_fonts']['domains']);
        $font_domains = array_merge($font_domains, $exceptions['google_fonts']['domains']);
    }

    // Iubenda
    if (isset($options['iubenda']) && $options['iubenda'] == '1') {
        $script_domains = array_merge($script_domains, array('https://cs.iubenda.com', 'https://cdn.iubenda.com', 'https://embeds.iubenda.com'));
        $connect_domains = array_merge($connect_domains, $exceptions['iubenda']['domains']);
    }

    // Font Awesome
    if (isset($options['fontawesome']) && $options['fontawesome'] == '1') {
        $script_domains = array_merge($script_domains, $exceptions['fontawesome']['domains']);
        $style_domains = array_merge($style_domains, $exceptions['fontawesome']['domains']);
        $font_domains = array_merge($font_domains, $exceptions['fontawesome']['domains']);
    }

    // hCaptcha
    if (isset($options['hcaptcha']) && $options['hcaptcha'] == '1') {
        $script_domains = array_merge($script_domains, array('https://js.hcaptcha.com'));
        $frame_domains = array_merge($frame_domains, array('https://newassets.hcaptcha.com'));
    }

    // reCAPTCHA
    if (isset($options['recaptcha']) && $options['recaptcha'] == '1') {
        $script_domains = array_merge($script_domains, $exceptions['recaptcha']['domains']);
        $frame_domains = array_merge($frame_domains, array('https://www.google.com'));
    }

    // nCaptcha
    if (isset($options['ncaptcha']) && $options['ncaptcha'] == '1') {
        $script_domains = array_merge($script_domains, $exceptions['ncaptcha']['domains']);
    }

    // LeadChampion
    if (isset($options['leadchampion']) && $options['leadchampion'] == '1') {
        $script_domains = array_merge($script_domains, $exceptions['leadchampion']['domains']);
    }

    // WordPress.com Widgets
    if (isset($options['wordpress_widgets']) && $options['wordpress_widgets'] == '1') {
        $script_domains = array_merge($script_domains, $exceptions['wordpress_widgets']['domains']);
        $style_domains = array_merge($style_domains, $exceptions['wordpress_widgets']['domains']);
        $frame_domains = array_merge($frame_domains, $exceptions['wordpress_widgets']['domains']);
    }

    // Data URI
    if (isset($options['data_uri']) && $options['data_uri'] == '1') {
        $font_domains = array_merge($font_domains, array('data:'));
    }

    // Rimuovi duplicati
    $script_domains = array_unique($script_domains);
    $style_domains = array_unique($style_domains);
    $font_domains = array_unique($font_domains);
    $connect_domains = array_unique($connect_domains);
    $frame_domains = array_unique($frame_domains);

    // Costruisci CSP
    $headers['Content-Security-Policy'] =
        "default-src 'self'; ".
        "script-src " . implode(' ', $script_domains) . "; ".
        "script-src-elem " . implode(' ', $script_domains) . "; ".
        "style-src " . implode(' ', $style_domains) . "; ".
        "style-src-elem " . implode(' ', $style_domains) . "; ".
        "img-src 'self' data: https:; ".
        "font-src " . implode(' ', $font_domains) . "; ".
        "connect-src " . implode(' ', $connect_domains) . "; ".
        "frame-src " . implode(' ', $frame_domains) . "; ".
        "media-src 'self'; ".
        "worker-src 'self' blob: https://www.gstatic.com; ".
        "object-src 'none'; ".
        "base-uri 'self'; ".
        "frame-ancestors 'self';";

    $headers['Strict-Transport-Security']    = 'max-age=31536000; includeSubDomains; preload';
    $headers['X-Frame-Options']              = 'SAMEORIGIN';
    $headers['X-Content-Type-Options']       = 'nosniff';
    $headers['Referrer-Policy']              = 'strict-origin-when-cross-origin';
    $headers['Permissions-Policy']           = 'geolocation=(), microphone=(), camera=()';
    $headers['Cross-Origin-Opener-Policy']   = 'same-origin';
    $headers['Cross-Origin-Resource-Policy'] = 'same-origin';

    return $headers;
}

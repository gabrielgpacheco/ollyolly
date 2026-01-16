<?php
/**
 * Plugin Name: Olly Olly Multi-step Form
 * Plugin URI: https://gabrielpacheco.com.br
 * Description: A custom multi-step form for WordPress with modal and page options.
 * Version: 1.0.0
 * Author: Gabriel Pacheco
 * License: GPL v2 or later
 * Text Domain: olly-olly
 */

// Prevenir acesso direto
if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes do plugin
define('OOMP_VERSION', '1.0.0');
define('OOMP_PLUGIN_FILE', __FILE__);
define('OOMP_PLUGIN_DIR', plugin_dir_path(OOMP_PLUGIN_FILE));
define('OOMP_PLUGIN_URL', plugin_dir_url(OOMP_PLUGIN_FILE));
define('OOMP_PLUGIN_BASENAME', plugin_basename(OOMP_PLUGIN_FILE));

// Incluir arquivos necessários
require_once OOMP_PLUGIN_DIR . 'includes/class-database.php';
require_once OOMP_PLUGIN_DIR . 'includes/class-form-shortcode.php';
require_once OOMP_PLUGIN_DIR . 'includes/class-form-handler.php';
// Não incluir class-admin-settings.php aqui - será incluído condicionalmente no admin

/**
 * Inicializar o plugin
 */
function oomp_initialize_plugin() {
    // Inicializar banco de dados
    OOMP_Database::init();
    
    // Inicializar shortcode do formulário
    OOMP_Form_Shortcode::init();
    
    // Inicializar handler do formulário
    OOMP_Form_Handler::init();
    
    // Inicializar configurações do admin (se estiver no admin)
    if (is_admin()) {
        require_once OOMP_PLUGIN_DIR . 'includes/class-admin-settings.php';
        OOMP_Admin_Settings::init();
    }
}

// Hook de ativação do plugin
register_activation_hook(OOMP_PLUGIN_FILE, ['OOMP_Database', 'create_tables']);

// Hook de desativação do plugin
register_deactivation_hook(OOMP_PLUGIN_FILE, 'oomp_deactivate_plugin');

/**
 * Função executada na desativação do plugin
 */
function oomp_deactivate_plugin() {
    // Limpar agendamentos se necessário
    if (wp_next_scheduled('oomp_daily_cleanup')) {
        wp_clear_scheduled_hook('oomp_daily_cleanup');
    }
}

// Carregar o plugin no hook apropriado
add_action('plugins_loaded', 'oomp_initialize_plugin');

/**
 * Carregar textdomain para traduções
 */
function oomp_load_textdomain() {
    load_plugin_textdomain(
        'olly-olly',
        false,
        dirname(OOMP_PLUGIN_BASENAME) . '/languages'
    );
}
add_action('init', 'oomp_load_textdomain');

/**
 * Enfileirar scripts e estilos
 */
function oomp_enqueue_scripts() {
    // CSS
    wp_enqueue_style(
        'oomp-frontend-style',
        OOMP_PLUGIN_URL . 'assets/css/frontend.css',
        [],
        OOMP_VERSION
    );
    
    // JS para formulário de página
    wp_enqueue_script(
        'oomp-frontend',
        OOMP_PLUGIN_URL . 'assets/js/frontend.js',
        ['jquery'],
        OOMP_VERSION,
        true
    );
    
    // JS para modal
    wp_enqueue_script(
        'oomp-modal',
        OOMP_PLUGIN_URL . 'assets/js/modal.js',
        ['jquery'],
        OOMP_VERSION,
        true
    );
    
    // Localizar script com MULTIPLOS nonces
    wp_localize_script('oomp-frontend', 'oomp_ajax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'get_form_nonce' => wp_create_nonce('olly_olly_get_form'),
        'submit_form_nonce' => wp_create_nonce('olly_olly_form_submit'),
        'save_step_nonce' => wp_create_nonce('olly_olly_save_step')
    ]);
    
    // Localizar script do modal
    wp_localize_script('oomp-modal', 'oomp_modal', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('olly_olly_get_form'),
        'strings' => [
            'loading' => __('Loading form...', 'olly-olly'),
            'close' => __('Close', 'olly-olly'),
            'error' => __('An error occurred. Please try again.', 'olly-olly')
        ]
    ]);
}
add_action('wp_enqueue_scripts', 'oomp_enqueue_scripts');

/**
 * Adicionar HTML do modal no footer
 */
function oomp_add_modal_html() {
    if (!is_admin()) {
        ?>
        <div id="olly-olly-modal" class="olly-olly-modal" style="display: none;">
            <div class="modal-overlay"></div>
            <div class="modal-container">
                <button class="modal-close" aria-label="Close modal">&times;</button>
                <div class="modal-content">
                    <!-- Form content loaded via AJAX -->
                </div>
            </div>
        </div>
        <?php
    }
}
add_action('wp_footer', 'oomp_add_modal_html');

add_action('admin_init', 'oomp_check_database_tables');
function oomp_check_database_tables() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'olly_olly_submissions';
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
    
    if (!$table_exists) {
        // Tabela não existe, criar
        OOMP_Database::create_tables();
        error_log('OOMP: Database table created');
    } else {
        // Verificar estrutura
        $columns = $wpdb->get_col("DESCRIBE $table_name");
        $required_columns = ['id', 'email', 'full_name', 'phone', 'form_data', 'status', 'ip_address', 'user_agent', 'source', 'created_at'];
        
        $missing_columns = array_diff($required_columns, $columns);
        
        if (!empty($missing_columns)) {
            error_log('OOMP: Missing columns: ' . implode(', ', $missing_columns));
            OOMP_Database::create_tables(); // Isso atualizará a tabela
        }
    }
}

// Adicione no arquivo principal olly-olly-multistep-form.php
add_action('wp_footer', function() {
    if (current_user_can('manage_options')) {
        echo '<div style="display:none;">';
        echo 'AJAX Actions registered: ';
        global $wp_filter;
        $ajax_actions = [];
        foreach (['wp_ajax_', 'wp_ajax_nopriv_'] as $prefix) {
            foreach ($wp_filter as $key => $value) {
                if (strpos($key, $prefix . 'olly_olly_') === 0) {
                    $ajax_actions[] = str_replace($prefix, '', $key);
                }
            }
        }
        echo implode(', ', array_unique($ajax_actions));
        echo '</div>';
    }
});
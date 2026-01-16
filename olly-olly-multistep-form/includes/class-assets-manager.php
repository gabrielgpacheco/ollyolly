<?php
/**
 * Assets Manager for Olly Olly Multi-step Form
 * 
 * @package OllyOllyMultiStepForm
 */

class OOMP_Assets_Manager {
    
    public static function init() {
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_frontend_assets']);
        add_action('wp_footer', [__CLASS__, 'add_modal_html']);
        add_action('wp_head', [__CLASS__, 'add_modal_styles']);
    }
    
public static function enqueue_frontend_assets() {
    // Google Fonts
    wp_enqueue_style(
        'olly-olly-google-fonts',
        'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Jost:wght@400&display=swap',
        [],
        null
    );
    
    // CSS principal
    wp_enqueue_style(
        'olly-olly-form-css',
        OOMP_PLUGIN_URL . 'assets/css/frontend.css',
        [],
        OOMP_VERSION
    );
    
    // Criar nonces - APENAS UMA VEZ
    $form_nonce = wp_create_nonce('olly_olly_form_submit');
    $modal_nonce = wp_create_nonce('olly_olly_get_form');
    
    // JS do modal - CARREGAR PRIMEIRO
    wp_enqueue_script(
        'olly-olly-modal-js',
        OOMP_PLUGIN_URL . 'assets/js/modal.js',
        ['jquery'],
        OOMP_VERSION,
        true
    );
    
    // JS principal do formulário
    wp_enqueue_script(
        'olly-olly-form-js',
        OOMP_PLUGIN_URL . 'assets/js/frontend.js',
        ['jquery', 'olly-olly-modal-js'], // Dependência do modal.js
        OOMP_VERSION,
        true
    );
    
    // Dados compartilhados para AMBOS os scripts
    $shared_data = [
        'ajax_url' => admin_url('admin-ajax.php'),
        'strings' => [
            'required_email' => __('Email is required', 'olly-olly'),
            'invalid_email' => __('Please enter a valid email address', 'olly-olly'),
            'loading' => __('Loading...', 'olly-olly'),
            'next' => __('Next', 'olly-olly'),
            'close' => __('Close', 'olly-olly'),
            'loading_form' => __('Loading form...', 'olly-olly'),
        ]
    ];
    
    // Localizar script do modal
    wp_localize_script('olly-olly-modal-js', 'oomp_modal', array_merge($shared_data, [
        'nonce' => $modal_nonce,
    ]));
    
    // Localizar script do formulário
    wp_localize_script('olly-olly-form-js', 'oomp_ajax', array_merge($shared_data, [
        'nonce' => $form_nonce,
    ]));
    
    // Também disponibilizar oomp_ajax globalmente para o modal
        add_action('wp_footer', function() use ($shared_data, $form_nonce) {
            ?>
            <script>
            // Garantir que oomp_ajax esteja disponível globalmente
            if (typeof window.oomp_ajax === 'undefined') {
                window.oomp_ajax = <?php echo json_encode(array_merge($shared_data, ['nonce' => $form_nonce])); ?>;
            }
            
            // Garantir que ajaxurl esteja disponível (para WordPress)
            if (typeof window.ajaxurl === 'undefined') {
                window.ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
            }
            </script>
            <?php
        }, 1); // Prioridade baixa para executar primeiro
}
    
    /**
     * Adicionar HTML do modal no footer
     */
 public static function add_modal_html() {
    if (is_admin()) {
        return;
    }
    ?>
    <div id="olly-olly-modal" class="olly-olly-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-overlay" tabindex="-1" data-modal-close></div>
        <div class="modal-container">
            <div class="modal-content">
                <div class="modal-loader">
                    <div class="loader-spinner"></div>
                    <p><?php esc_html_e('Loading form...', 'olly-olly'); ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php
}
    
    /**
     * Adicionar estilos inline para o modal (opcional, para performance)
     */
    public static function add_modal_styles() {
    ?>
    <style id="olly-olly-modal-inline-css">
        .olly-olly-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 999999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            box-sizing: border-box;
        }
        
        .olly-olly-modal.active {
            display: flex;
        }
        
        .modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1;
            cursor: pointer;
        }
        
        .modal-container {
            position: relative;
            background: #fff;
            border-radius: 24px;
            width: 100%;
            max-width: 800px;
            height: auto;
            max-height: 90vh;
            overflow-y: auto;
            z-index: 2;
            animation: modalSlideIn 0.3s ease-out;
            margin: auto;
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        /* Desktop Full HD (1920px) - Modal ocupa 50% da tela */
        @media (min-width: 1920px) {
            .modal-container {
                width: 50%;
            }
        }
        
        /* Desktop médio e tablets */
        @media (max-width: 1919px) and (min-width: 1024px) {
            .modal-container {
                width: 70%;
            }
        }
        
        /* Mobile - Modal menor para permitir clique fora */
        @media (max-width: 768px) {
            .olly-olly-modal {
                padding: 20px;
                align-items: flex-start;
                padding-top: 60px; /* Espaço para clique no topo */
            }
            
            .modal-container {
                width: 100%;
                max-height: 70vh; /* Reduzido para 70vh */
                border-radius: 24px;
                position: relative;
                animation: modalSlideUpMobile 0.3s ease-out;
            }
            
            @keyframes modalSlideUpMobile {
                from {
                    opacity: 0;
                    transform: translateY(30px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        }
        
        /* Mobile muito pequeno */
        @media (max-width: 480px) {
            .olly-olly-modal {
                padding: 10px;
                padding-top: 40px;
            }
            
            .modal-container {
                max-height: 65vh;
            }
        }
        
        .modal-content {
            padding: 40px;
        }
        
        .modal-loader {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 200px;
            text-align: center;
        }
        
        .loader-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #22B712;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
    <?php
}
}
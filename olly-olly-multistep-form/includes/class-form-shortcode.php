<?php
/**
 * Shortcode handler for Olly Olly Multi-step Form
 * 
 * @package OllyOllyMultiStepForm
 */

class OOMP_Form_Shortcode {
    
    public static function init() {
        add_shortcode('olly_olly_form', [__CLASS__, 'render_form']);
        add_action('wp_ajax_olly_olly_get_form', [__CLASS__, 'get_form_ajax']);
        add_action('wp_ajax_nopriv_olly_olly_get_form', [__CLASS__, 'get_form_ajax']);
        
        // Endpoints para cada step
        add_action('wp_ajax_olly_olly_get_step1', [__CLASS__, 'get_step1_ajax']);
        add_action('wp_ajax_nopriv_olly_olly_get_step1', [__CLASS__, 'get_step1_ajax']);
        
        add_action('wp_ajax_olly_olly_get_step2', [__CLASS__, 'get_step2_ajax']);
        add_action('wp_ajax_nopriv_olly_olly_get_step2', [__CLASS__, 'get_step2_ajax']);
        
        add_action('wp_ajax_olly_olly_get_step3', [__CLASS__, 'get_step3_ajax']);
        add_action('wp_ajax_nopriv_olly_olly_get_step3', [__CLASS__, 'get_step3_ajax']);

         add_action('wp_ajax_olly_olly_get_step4', [__CLASS__, 'get_step4_ajax']);
         add_action('wp_ajax_nopriv_olly_olly_get_step4', [__CLASS__, 'get_step4_ajax']);
        
        // Endpoint para salvar dados temporários
        add_action('wp_ajax_olly_olly_save_step_data', [__CLASS__, 'save_step_data_ajax']);
        add_action('wp_ajax_nopriv_olly_olly_save_step_data', [__CLASS__, 'save_step_data_ajax']);

        add_action('wp_ajax_olly_olly_refresh_nonce', [__CLASS__, 'refresh_nonce_ajax']);
        add_action('wp_ajax_nopriv_olly_olly_refresh_nonce', [__CLASS__, 'refresh_nonce_ajax']);
    }
    
    public static function render_form($atts) {
        // Se estiver no admin (editor de posts/páginas), mostrar preview simples
        if (is_admin() && !defined('DOING_AJAX')) {
            return '<div class="notice notice-info" style="padding: 20px; background: #f0f0f0; border-left: 4px solid #22B712;">Olly Olly Form Preview - The form will appear on the frontend.</div>';
        }
        
        // Para o frontend, renderizar o formulário completo
        return self::get_form_html();
    }
    
    /**
     * Endpoint AJAX para carregar o formulário no modal
     */
    public static function get_form_ajax() {
        // Verificar se é uma requisição AJAX
        if (!wp_doing_ajax()) {
            wp_die('Invalid request method');
        }
        
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'olly_olly_get_form')) {
            wp_send_json_error(['message' => 'Invalid security token. Please refresh the page.']);
        }
        
        $is_modal = isset($_POST['is_modal']) && $_POST['is_modal'] == '1';
        $form_html = self::get_form_html($is_modal);
        
        wp_send_json_success(['form' => $form_html]);
    }
    
    /**
     * Endpoint AJAX para carregar apenas o Step 1
     */
    public static function get_step1_ajax() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'olly_olly_get_form')) {
            wp_send_json_error(['message' => 'Invalid security token']);
        }
        
        $is_modal = isset($_POST['is_modal']) && $_POST['is_modal'] == '1';
        
        ob_start();
        include OOMP_PLUGIN_DIR . 'templates/step-1.php';
        $step1_html = ob_get_clean();
        
        wp_send_json_success(['html' => $step1_html]);
    }

    /**
     * Endpoint AJAX para carregar apenas o Step 2
     */
    public static function get_step2_ajax() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'olly_olly_get_form')) {
            wp_send_json_error(['message' => 'Invalid security token']);
        }
        
        $is_modal = isset($_POST['is_modal']) && $_POST['is_modal'] == '1';
        
        ob_start();
        include OOMP_PLUGIN_DIR . 'templates/step-2.php';
        $step2_html = ob_get_clean();
        
        wp_send_json_success(['html' => $step2_html]);
    }
    
    /**
     * Endpoint AJAX para carregar apenas o Step 3
     */
    public static function get_step3_ajax() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'olly_olly_get_form')) {
            wp_send_json_error(['message' => 'Invalid security token']);
        }
        
        $is_modal = isset($_POST['is_modal']) && $_POST['is_modal'] == '1';
        
        ob_start();
        include OOMP_PLUGIN_DIR . 'templates/step-3.php';
        $step3_html = ob_get_clean();
        
        wp_send_json_success(['html' => $step3_html]);
    }
    
    /**
     * Endpoint AJAX para carregar apenas o Step 4 (Thank You)
     */
    public static function get_step4_ajax() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'olly_olly_get_form')) {
            wp_send_json_error(['message' => 'Invalid security token']);
        }
        
        $is_modal = isset($_POST['is_modal']) && $_POST['is_modal'] == '1';
        
        ob_start();
        
        // Verificar se o arquivo existe
        if (!file_exists(OOMP_PLUGIN_DIR . 'templates/thank-you.php')) {
            // Fallback se o arquivo não existir
            ?>
            <div class="form-step step-4 thank-you-step" data-step="4">
                <div class="thank-you-content">
                    <div class="thank-you-icon">
                        <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M32 58.6666C46.7276 58.6666 58.6667 46.7275 58.6667 31.9999C58.6667 17.2723 46.7276 5.33325 32 5.33325C17.2724 5.33325 5.33337 17.2723 5.33337 31.9999C5.33337 46.7275 17.2724 58.6666 32 58.6666Z" fill="#22B712" fill-opacity="0.1"/>
                            <path d="M26.6666 32L31.9999 37.3333L45.3333 24" stroke="#22B712" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <h2 class="thank-you-title">Thank you!</h2>
                    <p class="thank-you-text">We've received your information and we'll get back to you soon.</p>
                    <button type="button" class="restart-form btn">
                        <span class="btn-text">Submit Another Response</span>
                    </button>
                </div>
            </div>
            <?php
        } else {
            include OOMP_PLUGIN_DIR . 'templates/thank-you.php';
        }
        
        $step4_html = ob_get_clean();
        
        wp_send_json_success(['html' => $step4_html]);
    }
    
    /**
     * Endpoint AJAX para salvar dados temporários do formulário
     */
    public static function save_step_data_ajax() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'olly_olly_save_step')) {
            wp_send_json_error(['message' => 'Invalid security token for saving step data']);
        }
        
        // Iniciar sessão se não estiver iniciada
        if (!session_id()) {
            session_start();
        }
        
        $step = isset($_POST['step']) ? intval($_POST['step']) : 0;
        $data = isset($_POST['data']) ? $_POST['data'] : [];
        
        // Sanitizar dados
        $sanitized_data = [];
        foreach ($data as $key => $value) {
            $sanitized_data[sanitize_key($key)] = sanitize_text_field($value);
        }
        
        // Salvar dados na sessão
        if (!isset($_SESSION['ollyolly_form_data'])) {
            $_SESSION['ollyolly_form_data'] = [];
        }
        
        $_SESSION['ollyolly_form_data'] = array_merge(
            $_SESSION['ollyolly_form_data'],
            $sanitized_data
        );
        
        wp_send_json_success([
            'message' => 'Data saved successfully',
            'step' => $step
        ]);
    }
    
    private static function get_form_html($is_modal = false) {
        ob_start();
        
        // Iniciar sessão para armazenar dados temporários
        if (!session_id()) {
            session_start();
        }
        
        // Configurações do formulário
        $step_title = get_option('oomp_step1_title', 'Don\'t wait any longer!');
        $step_subtitle = get_option('oomp_step1_subtitle', 'Fill out this form and we\'ll create the landscape of your dreams.');
        $email_label = get_option('oomp_email_label', 'Email*');
        $email_placeholder = get_option('oomp_email_placeholder', 'email@email.com');
        $consent_text = get_option('oomp_consent_text', 'By entering your email information, you accept to receive emails from Wonder-land.');
        $next_button_text = get_option('oomp_next_button_text', 'Next');
        
        // Recuperar dados da sessão se existirem
        $email_value = '';
        if (isset($_SESSION['ollyolly_form_data']['email'])) {
            $email_value = esc_attr($_SESSION['ollyolly_form_data']['email']);
        }
        
        // Adicionar classe específica para modal
        $container_class = $is_modal ? 'olly-olly-form-container modal-form' : 'olly-olly-form-container';
        ?>
        <div class="<?php echo esc_attr($container_class); ?>" id="ollyOllyForm">
            
            <!-- Form Steps -->
            <form id="ollyOllyMultiStepForm" method="post" novalidate>
                <?php wp_nonce_field('olly_olly_form_submit', 'olly_olly_form_nonce'); ?>
                
                <!-- Step 1: Email -->
                <div class="form-step step-1 active" data-step="1">
                    <!-- Step Title -->
                    <div class="step-title-wrapper">
                        <h2 class="step-title"><?php echo esc_html($step_title); ?></h2>
                        <p class="step-subtitle"><?php echo esc_html($step_subtitle); ?></p>
                    </div>

                    <!-- Email Input -->
                    <div class="form-group email-field-group">
                        <label for="form-email" class="form-label">
                            <?php echo esc_html($email_label); ?>
                        </label>
                        <input 
                            type="email" 
                            id="form-email" 
                            name="email" 
                            class="form-control email-input" 
                            placeholder="<?php echo esc_attr($email_placeholder); ?>"
                            value="<?php echo $email_value; ?>"
                            required
                            autocomplete="email"
                            data-validation="email"
                        >
                        <div class="form-hint"></div>
                    </div>

                    <!-- Consent Text -->
                    <div class="consent-text">
                        <?php echo wp_kses_post($consent_text); ?>
                    </div>

                    <!-- Navigation Buttons -->
                    <div class="form-actions step-1-actions">
                        <button type="button" class="btn-next btn-step-1" data-next="2">
                            <span class="btn-text"><?php echo esc_html($next_button_text); ?></span>
                        </button>
                    </div>

                    <!-- Progress Dots com linha horizontal - SEM NÚMEROS -->
                    <div class="progress-indicator step-1-progress">
                        <div class="progress-line-container">
                            <div class="progress-line">
                                <div class="progress-line-fill"></div>
                            </div>
                        </div>
                        <div class="progress-dots">
                            <?php for ($i = 1; $i <= 4; $i++): ?>
                                <div class="progress-dot <?php echo $i === 1 ? 'active' : ''; ?>" 
                                    data-step="<?php echo $i; ?>"
                                    title="<?php printf(esc_attr__('Step %d', 'olly-olly'), $i); ?>">
                                    <!-- Sem conteúdo dentro - apenas dot colorido -->
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Success Message -->
                <div class="form-step thank-you-message" style="display: none;">
                    <div class="thank-you-content">
                        <div class="thank-you-icon">
                            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M32 58.6666C46.7276 58.6666 58.6667 46.7275 58.6667 31.9999C58.6667 17.2723 46.7276 5.33325 32 5.33325C17.2724 5.33325 5.33337 17.2723 5.33337 31.9999C5.33337 46.7275 17.2724 58.6666 32 58.6666Z" fill="#22B712" fill-opacity="0.1"/>
                                <path d="M26.6666 32L31.9999 37.3333L45.3333 24" stroke="#22B712" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <h2 class="thank-you-title">Thank you!</h2>
                        <p class="thank-you-text">We've received your information and we'll get back to you.</p>
                        <button type="button" class="restart-form">
                            Submit Another Response
                        </button>
                    </div>
                </div>
                
                <input type="hidden" name="action" value="olly_olly_form_submit">
                <?php if ($is_modal): ?>
                <input type="hidden" name="is_modal" value="1">
                <?php endif; ?>
            </form>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * Função auxiliar para recuperar dados de sessão
     */
    public static function get_session_data($key = '') {
        if (!session_id()) {
            session_start();
        }
        
        if (empty($key)) {
            return isset($_SESSION['ollyolly_form_data']) ? $_SESSION['ollyolly_form_data'] : [];
        }
        
        return isset($_SESSION['ollyolly_form_data'][$key]) ? $_SESSION['ollyolly_form_data'][$key] : '';
    }
    
    /**
     * Função auxiliar para limpar dados da sessão
     */
    public static function clear_session_data() {
        if (!session_id()) {
            session_start();
        }
        
        unset($_SESSION['ollyolly_form_data']);
    }

    /**
     * Endpoint AJAX para renovar nonce
     */
    public static function refresh_nonce_ajax() {
        if (!isset($_POST['get_nonce']) || $_POST['get_nonce'] != '1') {
            wp_send_json_error(['message' => 'Invalid request']);
        }
        
        wp_send_json_success([
            'nonce' => wp_create_nonce('olly_olly_get_form')
        ]);
    }
}
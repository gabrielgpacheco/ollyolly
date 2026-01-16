<?php
/**
 * Form handler for Olly Olly Multi-step Form
 * 
 * @package OllyOllyMultiStepForm
 */

class OOMP_Form_Handler {
    
    public static function init() {
        add_action('wp_ajax_olly_olly_form_submit', [__CLASS__, 'handle_submission']);
        add_action('wp_ajax_nopriv_olly_olly_form_submit', [__CLASS__, 'handle_submission']);
        
        // Adicionar hook para limpeza periódica
        add_action('oomp_daily_cleanup', [__CLASS__, 'daily_cleanup']);
        
        // Agendar evento de limpeza se não existir
        if (!wp_next_scheduled('oomp_daily_cleanup')) {
            wp_schedule_event(time(), 'daily', 'oomp_daily_cleanup');
        }
    }
    
    public static function handle_submission() {
        // Verificar se é uma requisição AJAX
        if (!wp_doing_ajax()) {
            wp_die('Invalid request method');
        }
        
        // DEBUG
        error_log('=== FORM SUBMISSION STARTED ===');
        error_log('POST data: ' . print_r($_POST, true));
        
        // Verificar nonce - Duas possíveis chaves
        $nonce = $_POST['olly_olly_form_nonce'] ?? $_POST['nonce'] ?? '';
        
        if (empty($nonce) || !wp_verify_nonce($nonce, 'olly_olly_form_submit')) {
            error_log('Nonce verification failed');
            error_log('Nonce received: ' . $nonce);
            
            wp_send_json_error([
                'success' => false,
                'message' => 'Invalid form submission. Please refresh the page and try again.',
                'code' => 'invalid_nonce',
                'debug' => [
                    'nonce_received' => $nonce,
                    'expected_action' => 'olly_olly_form_submit'
                ]
            ], 400);
        }
        
        // Obter dados diretamente do POST (não da sessão!)
        $form_data = [
            'email' => isset($_POST['email']) ? sanitize_email($_POST['email']) : '',
            'full_name' => isset($_POST['full_name']) ? sanitize_text_field($_POST['full_name']) : '',
            'phone' => isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '',
            'is_modal' => isset($_POST['is_modal']) && $_POST['is_modal'] == '1' ? 'modal' : 'page',
            'metadata' => [
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'referrer' => $_SERVER['HTTP_REFERER'] ?? '',
                'language' => $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''
            ]
        ];
        
        error_log('Form data extracted from POST: ' . print_r($form_data, true));
        
        // Validar dados obrigatórios
        $validation_result = self::validate_form_data($form_data);
        
        if (!$validation_result['valid']) {
            wp_send_json_error([
                'success' => false,
                'message' => implode('<br>', $validation_result['errors']),
                'errors' => $validation_result['field_errors'],
                'code' => 'validation_failed'
            ]);
        }
        
        // Processar e salvar submissão
        $submission_result = self::save_submission($form_data);
        
        if ($submission_result['success']) {
            // Registrar sucesso
            self::log_success($submission_result['id'], $form_data);
            
            wp_send_json_success([
                'success' => true,
                'message' => 'Thank you! We\'ve received your information and we\'ll get back to you.',
                'submission_id' => $submission_result['id'],
                'code' => 'submission_success'
            ]);
        } else {
            wp_send_json_error([
                'success' => false,
                'message' => 'Failed to save submission. Please try again.',
                'debug' => $submission_result['debug'],
                'code' => 'save_failed'
            ]);
        }
    }
    
    /**
     * Validar dados do formulário
     */
    private static function validate_form_data($data) {
        $errors = [];
        $field_errors = [];
        
        // Validar email
        if (empty($data['email'])) {
            $errors[] = 'Email address is required';
            $field_errors['email'] = 'This field is required';
        } elseif (!is_email($data['email'])) {
            $errors[] = 'Please provide a valid email address';
            $field_errors['email'] = 'Invalid email format';
        }
        
        // Validar nome completo
        if (empty($data['full_name'])) {
            $errors[] = 'Full name is required';
            $field_errors['full_name'] = 'This field is required';
        } elseif (strlen($data['full_name']) < 2) {
            $errors[] = 'Full name must be at least 2 characters';
            $field_errors['full_name'] = 'Name too short';
        } elseif (strlen($data['full_name']) > 100) {
            $errors[] = 'Full name is too long';
            $field_errors['full_name'] = 'Name too long';
        }
        
        // Validar telefone
        if (empty($data['phone'])) {
            $errors[] = 'Phone number is required';
            $field_errors['phone'] = 'This field is required';
        } else {
            $phone_validation = self::validate_phone($data['phone']);
            if (!$phone_validation['valid']) {
                $errors[] = $phone_validation['message'];
                $field_errors['phone'] = $phone_validation['message'];
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'field_errors' => $field_errors
        ];
    }
    
    /**
     * Validar número de telefone
     */
    private static function validate_phone($phone) {
        // Limpar caracteres não numéricos
        $clean_phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Verificar comprimento mínimo (10 dígitos)
        if (strlen($clean_phone) < 10) {
            return [
                'valid' => false,
                'message' => 'Phone number must have at least 10 digits'
            ];
        }
        
        // Verificar se contém apenas dígitos válidos
        if (!preg_match('/^[0-9+\-()\s]{10,20}$/', $phone)) {
            return [
                'valid' => false,
                'message' => 'Invalid phone number format'
            ];
        }
        
        return [
            'valid' => true,
            'message' => '',
            'clean' => $clean_phone,
            'formatted' => self::format_phone($phone)
        ];
    }
    
    /**
     * Formatar número de telefone
     */
    private static function format_phone($phone) {
        $clean = preg_replace('/[^0-9]/', '', $phone);
        
        if (strlen($clean) === 10) {
            return '(' . substr($clean, 0, 3) . ') ' . substr($clean, 3, 3) . ' - ' . substr($clean, 6, 4);
        } elseif (strlen($clean) === 11 && substr($clean, 0, 1) === '1') {
            return '+1 (' . substr($clean, 1, 3) . ') ' . substr($clean, 4, 3) . ' - ' . substr($clean, 7, 4);
        }
        
        return $phone; // Retornar original se não conseguir formatar
    }
    
    /**
     * Salvar submissão no banco de dados
     */
    private static function save_submission($data) {
        global $wpdb;
        
        try {
            error_log('=== SAVING SUBMISSION ===');
            error_log('Data to save: ' . print_r($data, true));
            
            // Preparar dados para inserção
            $insert_data = [
                'email' => sanitize_email($data['email']),
                'full_name' => sanitize_text_field($data['full_name']),
                'phone' => self::sanitize_phone($data['phone']),
                'form_data' => json_encode([
                    'email' => sanitize_email($data['email']),
                    'full_name' => sanitize_text_field($data['full_name']),
                    'phone' => self::sanitize_phone($data['phone']),
                    'phone_formatted' => self::format_phone($data['phone']),
                    'submission_time' => current_time('mysql'),
                    'user_ip' => self::get_client_ip(),
                    'user_agent' => $data['metadata']['user_agent'],
                    'referrer' => $data['metadata']['referrer'],
                    'language' => $data['metadata']['language']
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'status' => 'pending',
                'ip_address' => self::get_client_ip(),
                'user_agent' => $data['metadata']['user_agent'],
                'source' => $data['is_modal'] ?? 'page',
                'created_at' => current_time('mysql')
            ];
            
            error_log('Insert data prepared: ' . print_r($insert_data, true));
            
            // Inserir usando a classe de banco de dados
            $table_name = $wpdb->prefix . 'olly_olly_submissions';
            error_log('Table name: ' . $table_name);
            
            $result = $wpdb->insert($table_name, $insert_data);
            error_log('Insert result: ' . ($result ? 'SUCCESS' : 'FAILED'));
            error_log('Insert ID: ' . $wpdb->insert_id);
            error_log('Last error: ' . $wpdb->last_error);
            
            if ($result) {
                $submission_id = $wpdb->insert_id;
                
                // Ações pós-salvamento
                self::post_save_actions($submission_id, $data);
                
                return [
                    'success' => true,
                    'id' => $submission_id,
                    'debug' => null
                ];
            } else {
                throw new Exception('Database insertion failed: ' . $wpdb->last_error);
            }
            
        } catch (Exception $e) {
            error_log('Exception in save_submission: ' . $e->getMessage());
            error_log('Trace: ' . $e->getTraceAsString());
            
            return [
                'success' => false,
                'id' => 0,
                'debug' => [
                    'error' => $e->getMessage(),
                    'wpdb_error' => $wpdb->last_error,
                    'trace' => $e->getTraceAsString()
                ]
            ];
        }
    }
    
    /**
     * Ações pós-salvamento
     */
    private static function post_save_actions($submission_id, $data) {
        // Enviar email de notificação
        self::send_notification_email($submission_id, $data);
        
        // Enviar webhook se configurado
        self::send_webhook($submission_id, $data);
        
        // Atualizar estatísticas
      //  self::update_statistics();
        
        // Hook para ações adicionais
        do_action('oomp_after_submission_saved', $submission_id, $data);
    }
    
    /**
     * Enviar email de notificação
     */
    private static function send_notification_email($submission_id, $data) {
        $notification_enabled = get_option('oomp_enable_email_notification', true);
        
        if (!$notification_enabled) {
            return;
        }
        
        $to = get_option('oomp_notification_email', get_option('admin_email'));
        $subject = get_option('oomp_email_subject', 'New Form Submission - Olly Olly');
        
        // Template de email
        $message = self::get_email_template($submission_id, $data);
        
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: Olly Olly Form <' . get_option('admin_email') . '>'
        ];
        
        // Adicionar cópia carbono se configurado
        $bcc = get_option('oomp_email_bcc', '');
        if (!empty($bcc)) {
            $headers[] = 'Bcc: ' . $bcc;
        }
        
        wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Template de email
     */
    private static function get_email_template($submission_id, $data) {
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #22B712; color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 20px; }
                .field { margin-bottom: 15px; }
                .label { font-weight: bold; color: #555; }
                .value { color: #222; }
                .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #777; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>New Form Submission</h1>
                    <p>Submission ID: #<?php echo esc_html($submission_id); ?></p>
                </div>
                <div class="content">
                    <div class="field">
                        <span class="label">Name:</span>
                        <span class="value"><?php echo esc_html($data['full_name']); ?></span>
                    </div>
                    <div class="field">
                        <span class="label">Email:</span>
                        <span class="value"><?php echo esc_html($data['email']); ?></span>
                    </div>
                    <div class="field">
                        <span class="label">Phone:</span>
                        <span class="value"><?php echo esc_html(self::format_phone($data['phone'])); ?></span>
                    </div>
                    <div class="field">
                        <span class="label">Submission Time:</span>
                        <span class="value"><?php echo esc_html(current_time('F j, Y, g:i a')); ?></span>
                    </div>
                    <div class="field">
                        <span class="label">IP Address:</span>
                        <span class="value"><?php echo esc_html(self::get_client_ip()); ?></span>
                    </div>
                    <div class="field">
                        <span class="label">Source:</span>
                        <span class="value"><?php echo esc_html($data['is_modal']); ?></span>
                    </div>
                </div>
                <div class="footer">
                    <p>This email was sent from the Olly Olly Multi-step Form plugin.</p>
                    <p>Submission ID: #<?php echo esc_html($submission_id); ?> | <?php echo esc_html(site_url()); ?></p>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Enviar webhook
     */
    private static function send_webhook($submission_id, $data) {
        $webhook_url = get_option('oomp_webhook_url', '');
        
        if (empty($webhook_url)) {
            return;
        }
        
        $webhook_data = [
            'event' => 'form_submission',
            'timestamp' => current_time('mysql'),
            'submission_id' => $submission_id,
            'site_url' => site_url(),
            'data' => [
                'email' => sanitize_email($data['email']),
                'full_name' => sanitize_text_field($data['full_name']),
                'phone' => self::sanitize_phone($data['phone']),
                'phone_formatted' => self::format_phone($data['phone']),
                'ip_address' => self::get_client_ip(),
                'user_agent' => $data['metadata']['user_agent'],
                'source' => $data['is_modal']
            ]
        ];
        
        $args = [
            'body' => json_encode($webhook_data),
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'timeout' => 15,
            'blocking' => false // Executar em background
        ];
        
        wp_remote_post($webhook_url, $args);
    }
    
    /**
     * Atualizar estatísticas
     */
    private static function update_statistics() {
        // Implementação de cache de estatísticas
        $stats = OOMP_Database::get_statistics();
        update_option('oomp_latest_stats', $stats);
        update_option('oomp_last_stat_update', current_time('mysql'));
        update_option('oomp_last_stat_update', current_time('mysql'));
    }
    
    /**
     * Sanitizar número de telefone
     */
    private static function sanitize_phone($phone) {
        return preg_replace('/[^0-9\+\-\(\)\s]/', '', sanitize_text_field($phone));
    }
    
    /**
     * Obter IP do cliente
     */
    private static function get_client_ip() {
        $ip_keys = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];
        
        foreach ($ip_keys as $key) {
            if (isset($_SERVER[$key]) && !empty($_SERVER[$key])) {
                $ip = trim(current(explode(',', $_SERVER[$key])));
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return '0.0.0.0';
    }
    
    /**
     * Log de erros
     */
    private static function log_error($message, $context = []) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('OOMP Error: ' . $message);
            if (!empty($context)) {
                error_log('Context: ' . print_r($context, true));
            }
        }
        
        // Salvar em log personalizado se necessário
        if (get_option('oomp_enable_error_logging', false)) {
            $log_entry = [
                'timestamp' => current_time('mysql'),
                'message' => $message,
                'context' => $context,
                'ip' => self::get_client_ip()
            ];
            
            $log_file = WP_CONTENT_DIR . '/uploads/oomp-errors.log';
            file_put_contents($log_file, json_encode($log_entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }
    
    /**
     * Log de sucesso
     */
    private static function log_success($submission_id, $data) {
        if (get_option('oomp_enable_success_logging', false)) {
            $log_entry = [
                'timestamp' => current_time('mysql'),
                'submission_id' => $submission_id,
                'email' => $data['email'],
                'ip' => self::get_client_ip()
            ];
            
            $log_file = WP_CONTENT_DIR . '/uploads/oomp-success.log';
            file_put_contents($log_file, json_encode($log_entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }
    
    /**
     * Limpeza diária
     */
    public static function daily_cleanup() {
        // Limpar dados antigos (mais de 30 dias)
        if (method_exists('OOMP_Database', 'cleanup_old_data')) {
            OOMP_Database::cleanup_old_data(30);
        }
        
        // Limpar logs antigos
        self::cleanup_old_logs();
        
        // Atualizar estatísticas
        self::update_statistics();
        
        // Hook para limpeza personalizada
        do_action('oomp_daily_cleanup_completed');
    }
    
    /**
     * Limpar logs antigos
     */
    private static function cleanup_old_logs() {
        $log_files = [
            WP_CONTENT_DIR . '/uploads/oomp-errors.log',
            WP_CONTENT_DIR . '/uploads/oomp-success.log'
        ];
        
        foreach ($log_files as $log_file) {
            if (file_exists($log_file) && filesize($log_file) > 10485760) { // 10MB
                $backup_file = $log_file . '.' . date('Y-m-d');
                if (copy($log_file, $backup_file)) {
                    file_put_contents($log_file, ''); // Limpar arquivo
                }
            }
        }
    }
    
    /**
     * Método auxiliar para debug
     */
    public static function debug($data, $label = '') {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            if (!empty($label)) {
                error_log('=== ' . $label . ' ===');
            }
            error_log(print_r($data, true));
        }
    }
}
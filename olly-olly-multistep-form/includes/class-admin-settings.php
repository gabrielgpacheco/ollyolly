<?php
/**
 * Admin settings for Olly Olly Multi-step Form
 * 
 * @package OllyOllyMultiStepForm
 */

class OOMP_Admin_Settings {
    
    public static function init() {
        add_action('admin_menu', [__CLASS__, 'add_admin_menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_scripts']);
        
        // Inicializar handlers AJAX
        self::init_ajax_handlers();
    }
    
    public static function add_admin_menu() {
        add_menu_page(
            'Olly Olly Form',
            'Olly Olly Form',
            'manage_options',
            'olly-olly-form',
            [__CLASS__, 'render_admin_page'],
            'dashicons-feedback',
            30
        );
        
        add_submenu_page(
            'olly-olly-form',
            'Submissions',
            'Submissions',
            'manage_options',
            'olly-olly-submissions',
            [__CLASS__, 'render_submissions_page']
        );
        
        add_submenu_page(
            'olly-olly-form',
            'Settings',
            'Settings',
            'manage_options',
            'olly-olly-settings',
            [__CLASS__, 'render_settings_page']
        );
    }
    
    public static function register_settings() {
        // Step 1 Settings
        register_setting('oomp_step1_settings', 'oomp_step1_title');
        register_setting('oomp_step1_settings', 'oomp_step1_subtitle');
        register_setting('oomp_step1_settings', 'oomp_email_label');
        register_setting('oomp_step1_settings', 'oomp_email_placeholder');
        register_setting('oomp_step1_settings', 'oomp_consent_text');
        register_setting('oomp_step1_settings', 'oomp_next_button_text');
        
        // Step 2 Settings
        register_setting('oomp_step2_settings', 'oomp_step2_title');
        register_setting('oomp_step2_settings', 'oomp_step2_subtitle');
        register_setting('oomp_step2_settings', 'oomp_name_label');
        register_setting('oomp_step2_settings', 'oomp_name_placeholder');
        register_setting('oomp_step2_settings', 'oomp_next_button_text_step2');
        
        // Step 3 Settings
        register_setting('oomp_step3_settings', 'oomp_step3_title');
        register_setting('oomp_step3_settings', 'oomp_step3_subtitle');
        register_setting('oomp_step3_settings', 'oomp_phone_label');
        register_setting('oomp_step3_settings', 'oomp_phone_placeholder');
        register_setting('oomp_step3_settings', 'oomp_next_button_text_step3');
        
        // General Settings
        register_setting('oomp_general_settings', 'oomp_back_button_text');
        register_setting('oomp_general_settings', 'oomp_enable_email_notification');
        register_setting('oomp_general_settings', 'oomp_notification_email');
        register_setting('oomp_general_settings', 'oomp_email_subject');
        register_setting('oomp_general_settings', 'oomp_email_bcc');
        register_setting('oomp_general_settings', 'oomp_webhook_url');
        register_setting('oomp_general_settings', 'oomp_enable_error_logging');
        register_setting('oomp_general_settings', 'oomp_enable_success_logging');
    }
    
    public static function render_admin_page() {
        ?>
        <div class="wrap oomp-admin">
            <h1><?php echo esc_html__('Olly Olly Multi-step Form', 'olly-olly'); ?></h1>
            
            <div class="oomp-admin-widgets">
                <div class="oomp-widget">
                    <h3><?php echo esc_html__('Quick Stats', 'olly-olly'); ?></h3>
                    <?php self::render_quick_stats(); ?>
                </div>
                
                <div class="oomp-widget">
                    <h3><?php echo esc_html__('Recent Submissions', 'olly-olly'); ?></h3>
                    <?php self::render_recent_submissions(); ?>
                </div>
                
                <div class="oomp-widget">
                    <h3><?php echo esc_html__('Quick Actions', 'olly-olly'); ?></h3>
                    <?php self::render_quick_actions(); ?>
                </div>
            </div>
        </div>
        <?php
    }
    
    public static function render_submissions_page() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        $per_page = 20;
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $offset = ($current_page - 1) * $per_page;
        
        // Filtros
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        
        $where = [];
        $params = [];
        
        if (!empty($search)) {
            $where[] = '(email LIKE %s OR full_name LIKE %s OR phone LIKE %s)';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }
        
        if (!empty($status)) {
            $where[] = 'status = %s';
            $params[] = $status;
        }
        
        $where_clause = '';
        if (!empty($where)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where);
        }
        
        // Total count
        $count_query = "SELECT COUNT(*) FROM $table_name $where_clause";
        if (!empty($params)) {
            $count_query = $wpdb->prepare($count_query, $params);
        }
        $total_items = $wpdb->get_var($count_query);
        $total_pages = ceil($total_items / $per_page);
        
        // Get submissions
        $query = "SELECT * FROM $table_name $where_clause ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = $per_page;
        $params[] = $offset;
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        $submissions = $wpdb->get_results($query);
        ?>
        
        <div class="wrap oomp-admin">
            <h1><?php echo esc_html__('Form Submissions', 'olly-olly'); ?></h1>
            
            <!-- Search and Filters -->
            <div class="oomp-submissions-header">
                <form method="get" action="">
                    <input type="hidden" name="page" value="olly-olly-submissions">
                    
                    <div class="oomp-filters">
                        <input type="text" 
                               name="s" 
                               value="<?php echo esc_attr($search); ?>" 
                               placeholder="<?php esc_attr_e('Search submissions...', 'olly-olly'); ?>"
                               class="oomp-search-input">
                        
                        <select name="status" class="oomp-status-select">
                            <option value=""><?php esc_html_e('All Statuses', 'olly-olly'); ?></option>
                            <option value="pending" <?php selected($status, 'pending'); ?>>
                                <?php esc_html_e('Pending', 'olly-olly'); ?>
                            </option>
                            <option value="contacted" <?php selected($status, 'contacted'); ?>>
                                <?php esc_html_e('Contacted', 'olly-olly'); ?>
                            </option>
                            <option value="completed" <?php selected($status, 'completed'); ?>>
                                <?php esc_html_e('Completed', 'olly-olly'); ?>
                            </option>
                        </select>
                        
                        <button type="submit" class="button">
                            <?php esc_html_e('Filter', 'olly-olly'); ?>
                        </button>
                        
                        <?php if (!empty($search) || !empty($status)): ?>
                        <a href="?page=olly-olly-submissions" class="button">
                            <?php esc_html_e('Clear Filters', 'olly-olly'); ?>
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
                
                <div class="oomp-export-actions">
                    <button type="button" class="button button-secondary" onclick="oompExportCSV()">
                        <?php esc_html_e('Export CSV', 'olly-olly'); ?>
                    </button>
                </div>
            </div>
            
            <!-- Submissions Table -->
            <table class="wp-list-table widefat fixed striped oomp-submissions-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'olly-olly'); ?></th>
                        <th><?php esc_html_e('Name', 'olly-olly'); ?></th>
                        <th><?php esc_html_e('Email', 'olly-olly'); ?></th>
                        <th><?php esc_html_e('Phone', 'olly-olly'); ?></th>
                        <th><?php esc_html_e('Status', 'olly-olly'); ?></th>
                        <th><?php esc_html_e('Source', 'olly-olly'); ?></th>
                        <th><?php esc_html_e('Date', 'olly-olly'); ?></th>
                        <th><?php esc_html_e('Actions', 'olly-olly'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($submissions)): ?>
                    <tr>
                        <td colspan="8" class="text-center">
                            <?php esc_html_e('No submissions found.', 'olly-olly'); ?>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($submissions as $submission): ?>
                        <tr>
                            <td><?php echo esc_html($submission->id); ?></td>
                            <td><?php echo esc_html($submission->full_name); ?></td>
                            <td><?php echo esc_html($submission->email); ?></td>
                            <td><?php echo esc_html($submission->phone); ?></td>
                            <td>
                                <span class="oomp-status-badge status-<?php echo esc_attr($submission->status); ?>">
                                    <?php echo esc_html(ucfirst($submission->status)); ?>
                                </span>
                            </td>
                            <td>
                                <span class="oomp-source-badge source-<?php echo esc_attr($submission->source); ?>">
                                    <?php echo esc_html(ucfirst($submission->source)); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($submission->created_at))); ?></td>
                            <td>
                                <div class="oomp-row-actions">
                                    <a href="#" 
                                       class="oomp-view-details" 
                                       data-id="<?php echo esc_attr($submission->id); ?>">
                                        <?php esc_html_e('View', 'olly-olly'); ?>
                                    </a>
                                    <span class="separator">|</span>
                                    <select class="oomp-status-select" 
                                            data-id="<?php echo esc_attr($submission->id); ?>"
                                            onchange="oompUpdateStatus(this)">
                                        <option value="pending" <?php selected($submission->status, 'pending'); ?>>
                                            <?php esc_html_e('Pending', 'olly-olly'); ?>
                                        </option>
                                        <option value="contacted" <?php selected($submission->status, 'contacted'); ?>>
                                            <?php esc_html_e('Contacted', 'olly-olly'); ?>
                                        </option>
                                        <option value="completed" <?php selected($submission->status, 'completed'); ?>>
                                            <?php esc_html_e('Completed', 'olly-olly'); ?>
                                        </option>
                                    </select>
                                    <span class="separator">|</span>
                                    <a href="#" 
                                       class="oomp-delete-submission" 
                                       data-id="<?php echo esc_attr($submission->id); ?>"
                                       onclick="return confirm('Are you sure you want to delete this submission?')">
                                        <?php esc_html_e('Delete', 'olly-olly'); ?>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="oomp-pagination">
                <?php
                echo paginate_links([
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => __('&laquo; Previous'),
                    'next_text' => __('Next &raquo;'),
                    'total' => $total_pages,
                    'current' => $current_page
                ]);
                ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- View Details Modal -->
        <div id="oomp-details-modal" class="oomp-modal" style="display: none;">
            <div class="oomp-modal-overlay"></div>
            <div class="oomp-modal-content">
                <div class="oomp-modal-header">
                    <h3><?php esc_html_e('Submission Details', 'olly-olly'); ?></h3>
                    <button type="button" class="oomp-modal-close">&times;</button>
                </div>
                <div class="oomp-modal-body" id="oomp-details-content">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>
        </div>
        
        <script>
        function oompUpdateStatus(select) {
            const submissionId = select.dataset.id;
            const newStatus = select.value;
            
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'oomp_update_submission_status',
                    id: submissionId,
                    status: newStatus,
                    nonce: '<?php echo wp_create_nonce('oomp_admin_nonce'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Failed to update status');
                    }
                }
            });
        }
        
        function oompExportCSV() {
            const search = '<?php echo esc_js($search); ?>';
            const status = '<?php echo esc_js($status); ?>';
            
            window.location.href = ajaxurl + '?action=oomp_export_csv&s=' + encodeURIComponent(search) + '&status=' + encodeURIComponent(status) + '&nonce=<?php echo wp_create_nonce("oomp_export_nonce"); ?>';
        }
        
        jQuery(document).ready(function($) {
            // View details
            $('.oomp-view-details').on('click', function(e) {
                e.preventDefault();
                const submissionId = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'GET',
                    data: {
                        action: 'oomp_get_submission_details',
                        id: submissionId,
                        nonce: '<?php echo wp_create_nonce('oomp_admin_nonce'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#oomp-details-content').html(response.data.html);
                            $('#oomp-details-modal').fadeIn();
                        }
                    }
                });
            });
            
            // Close modal
            $('.oomp-modal-close, .oomp-modal-overlay').on('click', function() {
                $('#oomp-details-modal').fadeOut();
            });
            
            // Delete submission
            $('.oomp-delete-submission').on('click', function(e) {
                e.preventDefault();
                if (!confirm('Are you sure you want to delete this submission?')) {
                    return false;
                }
                
                const submissionId = $(this).data('id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'oomp_delete_submission',
                        id: submissionId,
                        nonce: '<?php echo wp_create_nonce('oomp_admin_nonce'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Failed to delete submission');
                        }
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    public static function render_settings_page() {
        ?>
        <div class="wrap oomp-admin">
            <h1><?php echo esc_html__('Form Settings', 'olly-olly'); ?></h1>
            
            <div class="oomp-settings-tabs">
                <h2 class="nav-tab-wrapper">
                    <a href="#step1-settings" class="nav-tab nav-tab-active">
                        <?php esc_html_e('Step 1: Email', 'olly-olly'); ?>
                    </a>
                    <a href="#step2-settings" class="nav-tab">
                        <?php esc_html_e('Step 2: Name', 'olly-olly'); ?>
                    </a>
                    <a href="#step3-settings" class="nav-tab">
                        <?php esc_html_e('Step 3: Phone', 'olly-olly'); ?>
                    </a>
                    <a href="#general-settings" class="nav-tab">
                        <?php esc_html_e('General', 'olly-olly'); ?>
                    </a>
                </h2>
                
                <!-- Step 1 Settings -->
                <div id="step1-settings" class="oomp-tab-content active">
                    <form method="post" action="options.php">
                        <?php settings_fields('oomp_step1_settings'); ?>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="oomp_step1_title">
                                        <?php esc_html_e('Step Title', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_step1_title" 
                                           name="oomp_step1_title" 
                                           value="<?php echo esc_attr(get_option('oomp_step1_title', "Don't wait any longer!")); ?>" 
                                           class="regular-text">
                                    <p class="description">
                                        <?php esc_html_e('The main title for step 1.', 'olly-olly'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_step1_subtitle">
                                        <?php esc_html_e('Step Subtitle', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_step1_subtitle" 
                                           name="oomp_step1_subtitle" 
                                           value="<?php echo esc_attr(get_option('oomp_step1_subtitle', "Fill out this form and we'll create the landscape of your dreams.")); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_email_label">
                                        <?php esc_html_e('Email Label', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_email_label" 
                                           name="oomp_email_label" 
                                           value="<?php echo esc_attr(get_option('oomp_email_label', 'Email*')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_email_placeholder">
                                        <?php esc_html_e('Email Placeholder', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_email_placeholder" 
                                           name="oomp_email_placeholder" 
                                           value="<?php echo esc_attr(get_option('oomp_email_placeholder', 'email@email.com')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_consent_text">
                                        <?php esc_html_e('Consent Text', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <textarea id="oomp_consent_text" 
                                              name="oomp_consent_text" 
                                              rows="3" 
                                              class="large-text"><?php echo esc_textarea(get_option('oomp_consent_text', 'By entering your email information, you accept to receive emails from Wonder-land.')); ?></textarea>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_next_button_text">
                                        <?php esc_html_e('Next Button Text', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_next_button_text" 
                                           name="oomp_next_button_text" 
                                           value="<?php echo esc_attr(get_option('oomp_next_button_text', 'Next')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                        </table>
                        
                        <?php submit_button(); ?>
                    </form>
                </div>
                
                <!-- Step 2 Settings -->
                <div id="step2-settings" class="oomp-tab-content">
                    <form method="post" action="options.php">
                        <?php settings_fields('oomp_step2_settings'); ?>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="oomp_step2_title">
                                        <?php esc_html_e('Step Title', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_step2_title" 
                                           name="oomp_step2_title" 
                                           value="<?php echo esc_attr(get_option('oomp_step2_title', 'Tell us about yourself')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_step2_subtitle">
                                        <?php esc_html_e('Step Subtitle', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_step2_subtitle" 
                                           name="oomp_step2_subtitle" 
                                           value="<?php echo esc_attr(get_option('oomp_step2_subtitle', 'We need your name to personalize your experience.')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_name_label">
                                        <?php esc_html_e('Name Label', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_name_label" 
                                           name="oomp_name_label" 
                                           value="<?php echo esc_attr(get_option('oomp_name_label', 'First and last name*')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_name_placeholder">
                                        <?php esc_html_e('Name Placeholder', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_name_placeholder" 
                                           name="oomp_name_placeholder" 
                                           value="<?php echo esc_attr(get_option('oomp_name_placeholder', 'Enter your full name')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_next_button_text_step2">
                                        <?php esc_html_e('Next Button Text', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_next_button_text_step2" 
                                           name="oomp_next_button_text_step2" 
                                           value="<?php echo esc_attr(get_option('oomp_next_button_text_step2', 'Next')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                        </table>
                        
                        <?php submit_button(); ?>
                    </form>
                </div>
                
                <!-- Step 3 Settings -->
                <div id="step3-settings" class="oomp-tab-content">
                    <form method="post" action="options.php">
                        <?php settings_fields('oomp_step3_settings'); ?>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="oomp_step3_title">
                                        <?php esc_html_e('Step Title', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_step3_title" 
                                           name="oomp_step3_title" 
                                           value="<?php echo esc_attr(get_option('oomp_step3_title', 'How can we reach you?')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_step3_subtitle">
                                        <?php esc_html_e('Step Subtitle', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_step3_subtitle" 
                                           name="oomp_step3_subtitle" 
                                           value="<?php echo esc_attr(get_option('oomp_step3_subtitle', 'We need your phone number to contact you.')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_phone_label">
                                        <?php esc_html_e('Phone Label', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_phone_label" 
                                           name="oomp_phone_label" 
                                           value="<?php echo esc_attr(get_option('oomp_phone_label', 'Phone number*')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_phone_placeholder">
                                        <?php esc_html_e('Phone Placeholder', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_phone_placeholder" 
                                           name="oomp_phone_placeholder" 
                                           value="<?php echo esc_attr(get_option('oomp_phone_placeholder', '(000) 000 - 0000')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_next_button_text_step3">
                                        <?php esc_html_e('Next Button Text', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_next_button_text_step3" 
                                           name="oomp_next_button_text_step3" 
                                           value="<?php echo esc_attr(get_option('oomp_next_button_text_step3', 'Next')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                        </table>
                        
                        <?php submit_button(); ?>
                    </form>
                </div>
                
                <!-- General Settings -->
                <div id="general-settings" class="oomp-tab-content">
                    <form method="post" action="options.php">
                        <?php settings_fields('oomp_general_settings'); ?>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="oomp_back_button_text">
                                        <?php esc_html_e('Back Button Text', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_back_button_text" 
                                           name="oomp_back_button_text" 
                                           value="<?php echo esc_attr(get_option('oomp_back_button_text', 'Go back')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_enable_email_notification">
                                        <?php esc_html_e('Email Notifications', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <label>
                                        <input type="checkbox" 
                                               id="oomp_enable_email_notification" 
                                               name="oomp_enable_email_notification" 
                                               value="1" 
                                               <?php checked(get_option('oomp_enable_email_notification', true), 1); ?>>
                                        <?php esc_html_e('Enable email notifications for new submissions', 'olly-olly'); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_notification_email">
                                        <?php esc_html_e('Notification Email', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="email" 
                                           id="oomp_notification_email" 
                                           name="oomp_notification_email" 
                                           value="<?php echo esc_attr(get_option('oomp_notification_email', get_option('admin_email'))); ?>" 
                                           class="regular-text">
                                    <p class="description">
                                        <?php esc_html_e('Leave empty to use the admin email.', 'olly-olly'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_email_subject">
                                        <?php esc_html_e('Email Subject', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_email_subject" 
                                           name="oomp_email_subject" 
                                           value="<?php echo esc_attr(get_option('oomp_email_subject', 'New Form Submission - Olly Olly')); ?>" 
                                           class="regular-text">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_email_bcc">
                                        <?php esc_html_e('BCC Email Address', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" 
                                           id="oomp_email_bcc" 
                                           name="oomp_email_bcc" 
                                           value="<?php echo esc_attr(get_option('oomp_email_bcc', '')); ?>" 
                                           class="regular-text">
                                    <p class="description">
                                        <?php esc_html_e('Additional email addresses to BCC (comma separated).', 'olly-olly'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_webhook_url">
                                        <?php esc_html_e('Webhook URL', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="url" 
                                           id="oomp_webhook_url" 
                                           name="oomp_webhook_url" 
                                           value="<?php echo esc_attr(get_option('oomp_webhook_url', '')); ?>" 
                                           class="regular-text">
                                    <p class="description">
                                        <?php esc_html_e('Optional webhook URL to send submission data.', 'olly-olly'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_enable_error_logging">
                                        <?php esc_html_e('Error Logging', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <label>
                                        <input type="checkbox" 
                                               id="oomp_enable_error_logging" 
                                               name="oomp_enable_error_logging" 
                                               value="1" 
                                               <?php checked(get_option('oomp_enable_error_logging', false), 1); ?>>
                                        <?php esc_html_e('Enable error logging', 'olly-olly'); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="oomp_enable_success_logging">
                                        <?php esc_html_e('Success Logging', 'olly-olly'); ?>
                                    </label>
                                </th>
                                <td>
                                    <label>
                                        <input type="checkbox" 
                                               id="oomp_enable_success_logging" 
                                               name="oomp_enable_success_logging" 
                                               value="1" 
                                               <?php checked(get_option('oomp_enable_success_logging', false), 1); ?>>
                                        <?php esc_html_e('Enable success logging', 'olly-olly'); ?>
                                    </label>
                                </td>
                            </tr>
                        </table>
                        
                        <?php submit_button(); ?>
                    </form>
                </div>
            </div>
            
            <script>
            jQuery(document).ready(function($) {
                // Tab functionality
                $('.oomp-settings-tabs .nav-tab').on('click', function(e) {
                    e.preventDefault();
                    
                    // Update active tab
                    $('.nav-tab').removeClass('nav-tab-active');
                    $(this).addClass('nav-tab-active');
                    
                    // Show active content
                    const target = $(this).attr('href');
                    $('.oomp-tab-content').removeClass('active');
                    $(target).addClass('active');
                });
            });
            </script>
        </div>
        <?php
    }
    
    public static function render_quick_stats() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $total = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        $today = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE DATE(created_at) = %s",
            date('Y-m-d')
        ));
        $pending = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'pending'");
        ?>
        
        <div class="oomp-stats">
            <div class="oomp-stat">
                <span class="stat-number"><?php echo esc_html($total); ?></span>
                <span class="stat-label"><?php esc_html_e('Total Submissions', 'olly-olly'); ?></span>
            </div>
            <div class="oomp-stat">
                <span class="stat-number"><?php echo esc_html($today); ?></span>
                <span class="stat-label"><?php esc_html_e('Today', 'olly-olly'); ?></span>
            </div>
            <div class="oomp-stat">
                <span class="stat-number"><?php echo esc_html($pending); ?></span>
                <span class="stat-label"><?php esc_html_e('Pending', 'olly-olly'); ?></span>
            </div>
        </div>
        <?php
    }
    
    public static function render_recent_submissions() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $submissions = $wpdb->get_results(
            "SELECT id, full_name, email, created_at, status 
             FROM $table_name 
             ORDER BY created_at DESC 
             LIMIT 5"
        );
        
        if (empty($submissions)) {
            echo '<p>' . esc_html__('No submissions yet.', 'olly-olly') . '</p>';
            return;
        }
        
        echo '<ul class="oomp-recent-submissions">';
        foreach ($submissions as $submission) {
            $time_diff = human_time_diff(strtotime($submission->created_at), current_time('timestamp'));
            ?>
            <li>
                <span class="submission-name"><?php echo esc_html($submission->full_name); ?></span>
                <span class="submission-email"><?php echo esc_html($submission->email); ?></span>
                <span class="submission-time"><?php printf(esc_html__('%s ago', 'olly-olly'), $time_diff); ?></span>
                <span class="submission-status status-<?php echo esc_attr($submission->status); ?>">
                    <?php echo esc_html(ucfirst($submission->status)); ?>
                </span>
            </li>
            <?php
        }
        echo '</ul>';
        
        echo '<a href="' . esc_url(admin_url('admin.php?page=olly-olly-submissions')) . '" class="button">';
        esc_html_e('View All Submissions', 'olly-olly');
        echo '</a>';
    }
    
    public static function render_quick_actions() {
        ?>
        <div class="oomp-quick-actions">
            <a href="<?php echo esc_url(admin_url('admin.php?page=olly-olly-settings#step1-settings')); ?>" 
               class="button">
                <?php esc_html_e('Edit Form Text', 'olly-olly'); ?>
            </a>
            
            <a href="<?php echo esc_url(admin_url('admin.php?page=olly-olly-submissions')); ?>" 
               class="button">
                <?php esc_html_e('View Submissions', 'olly-olly'); ?>
            </a>
            
            <a href="<?php echo esc_url(admin_url('admin.php?page=olly-olly-settings#general-settings')); ?>" 
               class="button">
                <?php esc_html_e('Email Settings', 'olly-olly'); ?>
            </a>
        </div>
        <?php
    }

    public static function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'olly-olly') === false) {
            return;
        }
        
        wp_enqueue_style(
            'oomp-admin',
            OOMP_PLUGIN_URL . 'assets/css/admin.css',
            [],
            OOMP_VERSION
        );
        
        wp_enqueue_script(
            'oomp-admin',
            OOMP_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery'],
            OOMP_VERSION,
            true
        );
        
        wp_localize_script('oomp-admin', 'oomp_admin', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('oomp_admin_nonce')
        ]);
    }
    
    /**
     * Inicializar handlers AJAX para admin
     */
    public static function init_ajax_handlers() {
        add_action('wp_ajax_oomp_update_submission_status', [__CLASS__, 'ajax_update_submission_status']);
        add_action('wp_ajax_oomp_get_submission_details', [__CLASS__, 'ajax_get_submission_details']);
        add_action('wp_ajax_oomp_delete_submission', [__CLASS__, 'ajax_delete_submission']);
        add_action('wp_ajax_oomp_export_csv', [__CLASS__, 'ajax_export_csv']);
        
        // Para usuários não logados também, se necessário
        add_action('wp_ajax_nopriv_oomp_get_submission_details', [__CLASS__, 'ajax_get_submission_details']);
    }
    
    /**
     * Handler AJAX para atualizar status da submissão
     */
    public static function ajax_update_submission_status() {
        // Verificar nonce
        if (!wp_verify_nonce($_POST['nonce'], 'oomp_admin_nonce')) {
            wp_send_json_error(['message' => 'Invalid nonce']);
        }
        
        // Verificar permissões
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
        }
        
        $id = intval($_POST['id']);
        $status = sanitize_text_field($_POST['status']);
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $result = $wpdb->update(
            $table_name,
            ['status' => $status, 'updated_at' => current_time('mysql')],
            ['id' => $id],
            ['%s', '%s'],
            ['%d']
        );
        
        if ($result !== false) {
            wp_send_json_success(['message' => 'Status updated']);
        } else {
            wp_send_json_error(['message' => 'Failed to update status']);
        }
    }
    
    /**
     * Handler AJAX para obter detalhes da submissão
     */
    public static function ajax_get_submission_details() {
        // Verificar nonce
        if (!wp_verify_nonce($_GET['nonce'], 'oomp_admin_nonce')) {
            wp_send_json_error(['message' => 'Invalid nonce']);
        }
        
        // Verificar permissões
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
        }
        
        $id = intval($_GET['id']);
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $submission = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $id
        ));
        
        if (!$submission) {
            wp_send_json_error(['message' => 'Submission not found']);
        }
        
        $form_data = json_decode($submission->form_data, true);
        
        ob_start();
        ?>
        <div class="oomp-submission-details">
            <div class="detail-section">
                <h4><?php esc_html_e('Personal Information', 'olly-olly'); ?></h4>
                <table class="details-table">
                    <tr>
                        <th><?php esc_html_e('Name:', 'olly-olly'); ?></th>
                        <td><?php echo esc_html($submission->full_name); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Email:', 'olly-olly'); ?></th>
                        <td><?php echo esc_html($submission->email); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Phone:', 'olly-olly'); ?></th>
                        <td><?php echo esc_html($submission->phone); ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="detail-section">
                <h4><?php esc_html_e('Submission Details', 'olly-olly'); ?></h4>
                <table class="details-table">
                    <tr>
                        <th><?php esc_html_e('Status:', 'olly-olly'); ?></th>
                        <td>
                            <span class="oomp-status-badge status-<?php echo esc_attr($submission->status); ?>">
                                <?php echo esc_html(ucfirst($submission->status)); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Source:', 'olly-olly'); ?></th>
                        <td>
                            <span class="oomp-source-badge source-<?php echo esc_attr($submission->source); ?>">
                                <?php echo esc_html(ucfirst($submission->source)); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Date:', 'olly-olly'); ?></th>
                        <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($submission->created_at))); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('IP Address:', 'olly-olly'); ?></th>
                        <td><?php echo esc_html($submission->ip_address); ?></td>
                    </tr>
                </table>
            </div>
            
            <?php if (!empty($form_data) && is_array($form_data)): ?>
            <div class="detail-section">
                <h4><?php esc_html_e('Additional Data', 'olly-olly'); ?></h4>
                <pre class="form-data-json"><?php echo esc_html(json_encode($form_data, JSON_PRETTY_PRINT)); ?></pre>
            </div>
            <?php endif; ?>
        </div>
        <?php
        $html = ob_get_clean();
        
        wp_send_json_success(['html' => $html]);
    }
    
    /**
     * Handler AJAX para excluir submissão
     */
    public static function ajax_delete_submission() {
        // Verificar nonce
        if (!wp_verify_nonce($_POST['nonce'], 'oomp_admin_nonce')) {
            wp_send_json_error(['message' => 'Invalid nonce']);
        }
        
        // Verificar permissões
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
        }
        
        $id = intval($_POST['id']);
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $result = $wpdb->delete($table_name, ['id' => $id], ['%d']);
        
        if ($result) {
            wp_send_json_success(['message' => 'Submission deleted']);
        } else {
            wp_send_json_error(['message' => 'Failed to delete submission']);
        }
    }
    
    /**
     * Handler AJAX para exportar CSV
     */
    public static function ajax_export_csv() {
        // Verificar nonce
        if (!wp_verify_nonce($_GET['nonce'], 'oomp_export_nonce')) {
            wp_die('Invalid nonce');
        }
        
        // Verificar permissões
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        // Filtros
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        
        $where = [];
        $params = [];
        
        if (!empty($search)) {
            $where[] = '(email LIKE %s OR full_name LIKE %s OR phone LIKE %s)';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }
        
        if (!empty($status)) {
            $where[] = 'status = %s';
            $params[] = $status;
        }
        
        $where_clause = '';
        if (!empty($where)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where);
        }
        
        // Obter dados
        $query = "SELECT * FROM $table_name $where_clause ORDER BY created_at DESC";
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        $submissions = $wpdb->get_results($query);
        
        // Definir headers para download CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=ollyolly-submissions-' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // Cabeçalhos
        fputcsv($output, [
            'ID',
            'Name',
            'Email',
            'Phone',
            'Status',
            'Source',
            'IP Address',
            'User Agent',
            'Created At'
        ]);
        
        // Dados
        foreach ($submissions as $submission) {
            fputcsv($output, [
                $submission->id,
                $submission->full_name,
                $submission->email,
                $submission->phone,
                $submission->status,
                $submission->source,
                $submission->ip_address,
                $submission->user_agent,
                $submission->created_at
            ]);
        }
        
        fclose($output);
        exit;
    }

    // Adicione esta função para testar a submissão
public static function test_submission() {
    if (!current_user_can('manage_options')) {
        return;
    }
    
    if (isset($_POST['oomp_test_submission'])) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $test_data = [
            'email' => 'test@example.com',
            'full_name' => 'Test User',
            'phone' => '(123) 456-7890',
            'form_data' => json_encode(['test' => 'data']),
            'status' => 'test',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Agent',
            'source' => 'test'
        ];
        
        $result = $wpdb->insert($table_name, $test_data);
        
        if ($result) {
            echo '<div class="notice notice-success"><p>Test submission added to database. ID: ' . $wpdb->insert_id . '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>Failed to add test submission. Error: ' . $wpdb->last_error . '</p></div>';
        }
    }
}
}

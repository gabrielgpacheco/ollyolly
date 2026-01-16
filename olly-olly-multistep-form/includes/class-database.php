<?php
/**
 * Database handler for Olly Olly Multi-step Form
 * 
 * @package OllyOllyMultiStepForm
 */

class OOMP_Database {
    
    public static function init() {
        // Verificar e atualizar tabelas se necessário
        add_action('admin_init', [__CLASS__, 'check_table_updates']);
    }
    
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            email varchar(100) NOT NULL,
            full_name varchar(255) NOT NULL DEFAULT '',
            phone varchar(50) NOT NULL DEFAULT '',
            form_data longtext NOT NULL,
            status varchar(50) DEFAULT 'pending',
            ip_address varchar(45),
            user_agent text,
            source varchar(20) DEFAULT 'page',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY email (email),
            KEY full_name (full_name(191)),
            KEY phone (phone),
            KEY status (status),
            KEY created_at (created_at),
            KEY source (source),
            KEY email_status (email, status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Adicionar opção de versão do banco de dados
        update_option('oomp_db_version', '1.1');
    }
    
    /**
     * Verificar se há atualizações necessárias na tabela
     */
    public static function check_table_updates() {
        $current_db_version = get_option('oomp_db_version', '1.0');
        
        if (version_compare($current_db_version, '1.1', '<')) {
            self::update_to_v1_1();
        }
    }
    
    /**
     * Atualizar tabela para versão 1.1 (adicionar campos full_name e phone)
     */
    private static function update_to_v1_1() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        // Verificar se as colunas já existem
        $columns = $wpdb->get_col("DESCRIBE $table_name");
        
        // Adicionar coluna full_name se não existir
        if (!in_array('full_name', $columns)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN full_name varchar(255) NOT NULL DEFAULT '' AFTER email");
        }
        
        // Adicionar coluna phone se não existir
        if (!in_array('phone', $columns)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN phone varchar(50) NOT NULL DEFAULT '' AFTER full_name");
        }
        
        // Adicionar coluna updated_at se não existir
        if (!in_array('updated_at', $columns)) {
            $wpdb->query("ALTER TABLE $table_name ADD COLUMN updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
        }
        
        update_option('oomp_db_version', '1.1');
    }
    
    /**
     * Inserir uma nova submissão no banco de dados
     */
    public static function insert_submission($data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $defaults = [
            'email' => '',
            'full_name' => '',
            'phone' => '',
            'form_data' => '',
            'status' => 'pending',
            'ip_address' => '',
            'user_agent' => '',
            'source' => 'page',
        ];
        
        $data = wp_parse_args($data, $defaults);
        
        // Sanitizar dados
        $insert_data = [
            'email' => sanitize_email($data['email']),
            'full_name' => sanitize_text_field($data['full_name']),
            'phone' => self::sanitize_phone($data['phone']),
            'form_data' => is_array($data['form_data']) ? json_encode($data['form_data'], JSON_UNESCAPED_UNICODE) : $data['form_data'],
            'status' => sanitize_text_field($data['status']),
            'ip_address' => sanitize_text_field($data['ip_address']),
            'user_agent' => sanitize_textarea_field($data['user_agent']),
            'source' => sanitize_text_field($data['source']),
            'created_at' => current_time('mysql'),
        ];
        
        $result = $wpdb->insert($table_name, $insert_data);
        
        if ($result) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Obter submissões do banco de dados
     */
    public static function get_submissions($args = []) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $defaults = [
            'limit' => 50,
            'offset' => 0,
            'orderby' => 'created_at',
            'order' => 'DESC',
            'status' => '',
            'search' => '',
            'date_from' => '',
            'date_to' => '',
        ];
        
        $args = wp_parse_args($args, $defaults);
        
        $where = [];
        $params = [];
        
        // Filtro por status
        if (!empty($args['status'])) {
            $where[] = 'status = %s';
            $params[] = sanitize_text_field($args['status']);
        }
        
        // Filtro por data
        if (!empty($args['date_from'])) {
            $where[] = 'created_at >= %s';
            $params[] = sanitize_text_field($args['date_from']) . ' 00:00:00';
        }
        
        if (!empty($args['date_to'])) {
            $where[] = 'created_at <= %s';
            $params[] = sanitize_text_field($args['date_to']) . ' 23:59:59';
        }
        
        // Filtro por busca
        if (!empty($args['search'])) {
            $search = sanitize_text_field($args['search']);
            $where[] = '(email LIKE %s OR full_name LIKE %s OR phone LIKE %s)';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }
        
        // Construir cláusula WHERE
        $where_clause = '';
        if (!empty($where)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where);
        }
        
        // Construir query
        $query = "SELECT * FROM $table_name $where_clause ORDER BY {$args['orderby']} {$args['order']} LIMIT %d OFFSET %d";
        $params[] = intval($args['limit']);
        $params[] = intval($args['offset']);
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        return $wpdb->get_results($query);
    }
    
    /**
     * Obter contagem de submissões
     */
    public static function get_submissions_count($args = []) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'olly_olly_submissions';
        
        $defaults = [
            'status' => '',
            'search' => '',
            'date_from' => '',
            'date_to' => '',
        ];
        
        $args = wp_parse_args($args, $defaults);
        
        $where = [];
        $params = [];
        
        // Filtros
        if (!empty($args['status'])) {
            $where[] = 'status = %s';
            $params[] = sanitize_text_field($args['status']);
        }
        
        if (!empty($args['date_from'])) {
            $where[] = 'created_at >= %s';
            $params[] = sanitize_text_field($args['date_from']) . ' 00:00:00';
        }
        
        if (!empty($args['date_to'])) {
            $where[] = 'created_at <= %s';
            $params[] = sanitize_text_field($args['date_to']) . ' 23:59:59';
        }
        
        if (!empty($args['search'])) {
            $search = sanitize_text_field($args['search']);
            $where[] = '(email LIKE %s OR full_name LIKE %s OR phone LIKE %s)';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }
        
        $where_clause = '';
        if (!empty($where)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where);
        }
        
        $query = "SELECT COUNT(*) FROM $table_name $where_clause";
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        return (int) $wpdb->get_var($query);
    }
    
    /**
     * Sanitizar número de telefone
     */
    private static function sanitize_phone($phone) {
        // Remover todos os caracteres não numéricos, exceto +, (, ), - e espaço
        $phone = preg_replace('/[^0-9\+\-\(\)\s]/', '', $phone);
        return sanitize_text_field($phone);
    }

    /**
 * Obter estatísticas das submissões
 */
public static function get_statistics() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'olly_olly_submissions';
    
    // Verificar se a tabela existe
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name;
    
    if (!$table_exists) {
        return [
            'total' => 0,
            'pending' => 0,
            'today' => 0,
            'this_week' => 0,
            'this_month' => 0
        ];
    }
    
    $total = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    $pending = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE status = %s", 
        'pending'
    ));
    
    $today = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE DATE(created_at) = %s",
        current_time('Y-m-d')
    ));
    
    $this_week = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE YEARWEEK(created_at, 1) = YEARWEEK(%s, 1)",
        current_time('mysql')
    ));
    
    $this_month = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE YEAR(created_at) = YEAR(%s) AND MONTH(created_at) = MONTH(%s)",
        current_time('mysql'),
        current_time('mysql')
    ));
    
    return [
        'total' => (int) $total,
        'pending' => (int) $pending,
        'today' => (int) $today,
        'this_week' => (int) $this_week,
        'this_month' => (int) $this_month
    ];
}

/**
 * Limpar dados antigos
 */
public static function cleanup_old_data($days = 30) {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'olly_olly_submissions';
    
    $cutoff_date = date('Y-m-d H:i:s', strtotime("-$days days"));
    
    $result = $wpdb->query($wpdb->prepare(
        "DELETE FROM $table_name WHERE created_at < %s AND status = %s",
        $cutoff_date,
        'completed'
    ));
    
    return $result;
}

/**
 * Obter uma submissão específica por ID
 */
public static function get_submission($id) {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'olly_olly_submissions';
    
    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table_name WHERE id = %d",
        $id
    ));
}

/**
 * Atualizar status de uma submissão
 */
public static function update_submission_status($id, $status) {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'olly_olly_submissions';
    
    return $wpdb->update(
        $table_name,
        ['status' => $status],
        ['id' => $id],
        ['%s'],
        ['%d']
    );
}

}
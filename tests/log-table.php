<?php
// Run this isolated regression check with PHP from a WordPress installation.
namespace Dev4Press\v56\Core\Plugins {
    class DBLite {
        public string $logs = 'logs';
        public string $events = 'events';
        public string $logmeta = 'logmeta';
        public array $rows = array();
        public function prepare( $format, ...$args ) { return vsprintf( $format, $args ); }
        public function clean_ids_list( $ids ) { return $ids; }
        public function prepare_in_list( $ids, $type = '%s' ) { return implode( ',', $ids ); }
        public function get_results( $sql ) { return $this->rows; }
    }
    class DB extends DBLite {}
}
namespace Dev4Press\v56\WordPress\Admin {
    class Table {
        public array $_request_args = array();
        public array $items = array();
        public array $rendered = array();
        public function __construct( $args = array() ) {}
        public function has_items() { return ! empty( $this->items ); }
        public function display_rows_or_placeholder() { $this->rendered = array_keys( $this->items ); }
        protected function row_actions( $actions ) { return implode( '', $actions ); }
        protected function kses( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
        protected function _get_search_where( array $fields, string $search ) : string {
            return implode( ' OR ', array_map( fn( $field ) => "$field LIKE '%$search%'", $fields ) );
        }
    }
}
namespace Dev4Press\v56\Core\Quick {
    class Sanitize {
        public static function absint( $value ) { return abs( (int) $value ); }
        public static function text( $value ) { return (string) $value; }
        public static function slug( $value ) { return strtolower( (string) $value ); }
    }
}
namespace Dev4Press\Plugin\CoreActivity\Log {
    class Core { public static function i() { return new self(); } public function get( $key ) : string { return ''; } }
    class Display { public static function i() { return new self(); } }
    class Activity {
        public static function i() { return new self(); }
        public function get_object_type_label( $type ) { return $type; }
    }
}
namespace {
    define( 'ABSPATH', dirname( __DIR__, 4 ) . DIRECTORY_SEPARATOR );
    define( 'WPINC', 'wp-includes' );
    require ABSPATH . WPINC . '/functions.php';
    require ABSPATH . WPINC . '/class-wp-list-util.php';
    function coreactivity_settings() { return new class { public function get( $key ) { return false; } }; }
    function coreactivity_db() { global $fake_db; return $fake_db; }
    function apply_filters( $key, $value, ...$args ) { return $value; }
    function __( $text, $domain = '' ) { return $text; }
    function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
    function wp_kses( $value, $allowed ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
    function current_user_can( $cap ) { return false; }
    function is_multisite() { return false; }
    function sanitize_key( $value ) { return (string) $value; }
    function absint( $value ) { return abs( (int) $value ); }
    require ABSPATH . 'wp-content/plugins/coreactivity/core/basic/DB.php';
    require ABSPATH . 'wp-content/plugins/coreactivity/core/basic/Helper.php';
    require ABSPATH . 'wp-content/plugins/coreactivity/core/table/Logs.php';
    require ABSPATH . 'wp-content/plugins/coreactivity/core/table/Live.php';
    class TableGadget { public static int $wakeups = 0; public function __wakeup() { ++self::$wakeups; } }
    class LiveHarness extends \Dev4Press\Plugin\CoreActivity\Table\Live {
        public function args() { return $this->_request_args; }
        public function show_object( $item ) { return $this->column_object_name( $item ); }
        public function load_meta() { $this->query_metas( 'logmeta', 'log_id' ); }
        public function sql_for( $search, $snapshot = null ) {
            $this->search = $search; $this->_live_start_id = $snapshot;
            return $this->prepare_query_arguments();
        }
        public string $search = '';
        protected function _url() : string { return 'https://example.test/wp-admin/admin.php?page=coreactivity-logs'; }
        protected function prepare_query_settings() : array {
            return array_fill_keys( array( 'blog_id', 'min_id', 'user_id', 'event_id', 'component', 'context', 'method', 'ip', 'country_code', 'object_type', 'object_id', 'object_name', 'period' ), '' ) + array( 'search' => $this->search );
        }
    }
    function check_result( $condition, $message ) {
        if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
        echo "PASS: $message\n";
    }
    $fake_db = new \Dev4Press\Plugin\CoreActivity\Basic\DB();
    $keys = array( 'filter-blog_id', 'filter-user_id', 'filter-event_id', 'filter-ip', 'filter-component', 'filter-country_code', 'filter-context', 'filter-method', 'filter-object_type', 'filter-object_id', 'filter-object_name', 'view', 'search', 'period', 'orderby', 'order', 'paged', 'min_id' );
    $args = array_fill_keys( $keys, '' );
    $args['orderby'] = 'e.component'; $args['order'] = 'DESC'; $args['paged'] = 9;
    $grid = new LiveHarness( array( '_request_args' => $args ) );
    check_result( $grid->args()['orderby'] === 'l.log_id' && $grid->args()['order'] === 'ASC' && $grid->args()['paged'] === 1, 'live polling fetches oldest unseen batch from page one' );
    for ( $id = 101; $id <= 200; ++$id ) { $grid->items[$id] = (object) array( 'log_id' => $id ); }
    check_result( $grid->last_delivered_id() === 200, 'live cursor advances only to the last delivered ID' );
    $grid->display();
    check_result( $grid->rendered[0] === 200 && end( $grid->rendered ) === 101, 'live batch displays in newest-first order' );
    $sql = $grid->sql_for( 'needle', 42 );
    $where = implode( ' ', $sql['where'] );
    check_result( str_contains( $where, 'l.`log_id` <= 42' ) && str_contains( $where, 'l.`ip` LIKE' ) && ! str_contains( $where, 'e.`ip`' ) && str_contains( $where, 'e.`event` LIKE' ) && str_contains( $where, 'l.`request` LIKE' ), 'snapshot and search generate separate valid fields' );
    $payload = '/test" onmouseover="alert(1)';
    $item = (object) array( 'object_type' => 'route', 'object_name' => $payload, 'object_id' => 0 );
    $html = $grid->show_object( $item );
    check_result( str_contains( $html, '%22%20onmouseover%3D%22' ) && ! str_contains( $html, '" onmouseover="' ), 'object filter URL encodes attribute-breaking input' );
    $grid->items = array( 10 => (object) array( 'log_id' => 10 ) );
    $fake_db->rows = array( (object) array( 'log_id' => 10, 'meta_key' => 'login', 'meta_value' => serialize( new TableGadget() ) ) );
    $grid->load_meta();
    check_result( $grid->items[10]->meta['login'] instanceof \__PHP_Incomplete_Class && TableGadget::$wakeups === 0, 'log table safely reads old object metadata' );
}

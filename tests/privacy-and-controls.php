<?php
// Run this isolated regression check with PHP from a WordPress installation.
namespace Dev4Press\Plugin\CoreActivity\Base {
    class Component {
        public array $logged = array();
        public function __construct() {}
        public function is_active( $event ) { return true; }
        public function log( $event, $data, $meta ) { $this->logged = array( $event, $data, $meta ); }
    }
}
namespace Dev4Press\v56\Core\Admin {
    class GetBack { protected function get_single_action() { return 'do-not-log'; } }
}
namespace Dev4Press\v56\Core\Quick {
    class Sanitize {
        public static function _get_slug( $name ) { return 'option'; }
        public static function text( $text ) { return $text; }
    }
    class URL { public static function current_url_request() { return 'wp-json/demo?password=secret'; } }
}
namespace Dev4Press\v56\Core\Helpers {
    class IP { public static function visitor( $forwarded ) { return '127.0.0.1'; } public static function server() { return ''; } }
}
namespace Dev4Press\v56\Core {
    class Scope { public static function i() { return new self(); } public function is_multisite() { return false; } }
}
namespace Dev4Press\v56 {
    class WordPress { public static function i() { return new self(); } public function context() { return 'REST'; } }
}
namespace Dev4Press\Plugin\CoreActivity\Log {
    function fsockopen( $server, $port, &$errno, &$error, $timeout ) {
        $stream = fopen( 'php://temp', 'w+' );
        fwrite( $stream, str_repeat( 'X', 2 * 1024 * 1024 ) );
        rewind( $stream );
        return $stream;
    }
}
namespace {
    define( 'ABSPATH', dirname( __DIR__, 4 ) . DIRECTORY_SEPARATOR );
    function coreactivity_settings() {
        return new class {
            public function get( $key ) { return $GLOBALS['rest_settings'][ $key ] ?? ( $key === 'log_if_available_referer' ); }
        };
    }
    function wp_get_referer() { return 'https://example.test/previous?token=secret'; }
    function wp_get_server_protocol() { return 'HTTP/1.1'; }
    function get_site_transient( $key ) { return false; }
    function add_action( ...$args ) {}
    function is_multisite() { return true; }
    function current_user_can( $cap ) { global $permission; return $permission; }
    function esc_html__( $text, $domain ) { return $text; }
    function wp_die( $text ) { throw new \RuntimeException( $text ); }
    function wp_unslash( $text ) { return stripslashes( $text ); }
    function check_admin_referer( $nonce ) { throw new \RuntimeException( $nonce ); }
    function check_result( $condition, $message ) {
        if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
        echo "PASS: $message\n";
    }
    require ABSPATH . 'wp-content/plugins/coreactivity/core/log/Core.php';
    require ABSPATH . 'wp-content/plugins/coreactivity/core/components/RESTAPI.php';
    require ABSPATH . 'wp-content/plugins/coreactivity/core/admin/GetBack.php';
    require ABSPATH . 'wp-content/plugins/coreactivity/core/log/WhoIs.php';
    $core = \Dev4Press\Plugin\CoreActivity\Log\Core::i();
    check_result( $core->get( 'request' ) === 'wp-json/demo?password=secret' && $core->get( 'referer' ) === 'https://example.test/previous', 'request query is retained and referrer query is omitted' );
    $request = new class {
        public array $reads = array();
        public function get_method() { return 'POST'; }
        public function get_route() { return '/wp/v2/users'; }
        public function get_query_params() { $this->reads[] = 'query'; return array( 'page' => 2 ); }
        public function get_body_params() { $this->reads[] = 'body'; return array( 'title' => 'Example' ); }
    };
    $response = new class { public function get_data() { return array( 'code' => 'created' ); } public function get_status() { return 201; } };
    foreach ( array( array( false, false ), array( false, true ), array( true, false ), array( true, true ) ) as [ $body, $query ] ) {
        $rest_settings = array( 'rest_api_log_body' => $body, 'rest_api_log_query_params' => $query );
        $request->reads = array();
        $rest = new \Dev4Press\Plugin\CoreActivity\Components\RESTAPI();
        $rest->pre_serve_request( false, $response, $request, null );
        [ $event, $data, $meta ] = $rest->logged;
        $expected_meta = array();
        if ( $body ) { $expected_meta['body'] = array( 'title' => 'Example' ); }
        if ( $query ) { $expected_meta['query'] = array( 'page' => 2 ); }

        check_result(
            $event === 'rest-create-item' && $meta['method'] === 'POST' && $data['object_name'] === '/wp/v2/users'
            && $request->reads === array_keys( $expected_meta )
            && array_intersect_key( $meta, array_flip( array( 'body', 'query' ) ) ) === $expected_meta
            && ( $query ? ! array_key_exists( 'request', $data ) : $data['request'] === 'wp-json/demo' ),
            sprintf( 'REST metadata and Request field honor body=%d and query=%d', $body, $query )
        );
    }
    check_result( $core->get( 'request' ) === 'wp-json/demo?password=secret', 'REST filtering leaves the shared request cache intact' );
    $getback_class = new \ReflectionClass( \Dev4Press\Plugin\CoreActivity\Admin\GetBack::class );
    $getback = $getback_class->newInstanceWithoutConstructor();
    $method = $getback_class->getMethod( 'action_logs' );
    $permission = false;
    try { $method->invoke( $getback ); check_result( false, 'network permission is required' ); }
    catch ( \RuntimeException $e ) { check_result( str_contains( $e->getMessage(), 'not allowed' ), 'network permission is required' ); }
    $permission = true;
    $_GET['object-name'] = 'test-option';
    try { $method->invoke( $getback ); check_result( false, 'exception nonce binds type and name' ); }
    catch ( \RuntimeException $e ) { check_result( $e->getMessage() === 'coreactivity-do-not-log-option-test-option', 'exception nonce binds type and name' ); }
    $whois_class = new \ReflectionClass( \Dev4Press\Plugin\CoreActivity\Log\WhoIs::class );
    $whois = $whois_class->newInstanceWithoutConstructor();
    set_error_handler( fn() => true );
    $result = $whois_class->getMethod( 'get_from_server' )->invoke( $whois, 'example.test', '1.2.3.4' );
    restore_error_handler();
    check_result( strlen( $result ) === 1024 * 1024, 'WHOIS response is capped at one MiB' );
}

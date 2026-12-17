<?php
// Run this isolated regression check with PHP from a WordPress installation.
namespace Dev4Press\v56\Core\Plugins {
    class DB {
        public string $logs = 'logs';
        public string $logmeta = 'logmeta';
        public array $saved_meta = array();
        public function insert( ...$args ) { return 1; }
        public function get_insert_id() { return 42; }
        public function insert_meta_data( $table, $column, $id, $meta, ...$args ) {
            foreach ( $meta as $key => $value ) {
                $this->saved_meta[$key] = is_array( $value ) || is_object( $value ) ? maybe_serialize( $value ) : $value;
            }
        }
    }
}
namespace {
    define( 'ABSPATH', dirname( __DIR__, 4 ) . DIRECTORY_SEPARATOR );
    define( 'WPINC', 'wp-includes' );
    require ABSPATH . WPINC . '/functions.php';
    require ABSPATH . 'wp-content/plugins/coreactivity/core/basic/DB.php';
    require ABSPATH . 'wp-content/plugins/coreactivity/core/basic/Helper.php';
    class LogTestGadget {
        public static int $wakeups = 0;
        public function __wakeup() { ++self::$wakeups; }
    }
    function check_result( $condition, $message ) {
        if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
        echo "PASS: $message\n";
    }
    $class = \Dev4Press\Plugin\CoreActivity\Basic\Helper::class;
    $gadget = serialize( new LogTestGadget() );
    $legacy = $class::decode_log_meta( $gadget );
    check_result( $legacy instanceof \__PHP_Incomplete_Class && LogTestGadget::$wakeups === 0, 'legacy objects do not wake up' );
    $nested = $class::decode_log_meta( serialize( array( 'gadget' => new LogTestGadget() ) ) );
    check_result( $nested['gadget'] instanceof \__PHP_Incomplete_Class && LogTestGadget::$wakeups === 0, 'nested objects do not wake up' );
    $db = new \Dev4Press\Plugin\CoreActivity\Basic\DB();
    $db->log_event( array(), array( 'login' => $gadget, 'array' => array( 'foo' => 'bar' ), 'normal' => 'hello' ) );
    check_result( $class::decode_log_meta( $db->saved_meta['login'] ) === $gadget, 'serialized-looking input remains a string' );
    check_result( $class::decode_log_meta( $db->saved_meta['array'] ) === array( 'foo' => 'bar' ), 'legitimate serialized arrays still decode' );
    check_result( $class::decode_log_meta( $db->saved_meta['normal'] ) === 'hello', 'normal strings remain unchanged' );
    $autoloads = 0;
    spl_autoload_register( function ( $name ) use ( &$autoloads ) { ++$autoloads; } );
    $enum = 'E:14:"MissingEnum:No";';
    check_result( $class::decode_log_meta( $enum ) === $enum && $autoloads === 0, 'legacy enums cannot trigger autoloading' );
    $nested_enum = 'a:1:{i:0;' . $enum . '}';
    check_result( $class::decode_log_meta( $nested_enum ) === $nested_enum && $autoloads === 0, 'nested enums cannot trigger autoloading' );
    $spaced_enum = "  " . $enum;
    check_result( $class::decode_log_meta( $spaced_enum ) === $spaced_enum && $autoloads === 0, 'whitespace cannot bypass enum protection' );
}

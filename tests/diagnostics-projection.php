<?php
namespace {
    if (getenv('SWIMLOG_SYNTHETIC_TEST') !== '1') throw new RuntimeException('Disposable test flag required.');
    $syntheticPluginDir = sys_get_temp_dir() . '/swimlog-diagnostics-' . bin2hex(random_bytes(8)) . '/';
    if (!mkdir($syntheticPluginDir . 'includes', 0700, true)) throw new RuntimeException('Could not create synthetic plugin service directory.');
    define('SWIMLOG_EVALUATION_DIR', $syntheticPluginDir);
    file_put_contents($syntheticPluginDir . 'includes/class-workout-import-diagnostics.php', "<?php // Synthetic service loaded by the integration test.\n");
    file_put_contents($syntheticPluginDir . 'includes/class-sync-health.php', "<?php // Synthetic service loaded by the integration test.\n");
    $GLOBALS['diagnostic_synthetic_user'] = 7;
    $GLOBALS['diagnostic_synthetic_capabilities'] = true;
    function is_wp_error($value) { return $value instanceof WP_Error; }
    function current_user_can($capability) { return !empty($GLOBALS['diagnostic_synthetic_capabilities']); }
    function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
    function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
    function sanitize_title($value) { return strtolower(str_replace(' ', '-', (string) $value)); }
    function wp_date($format, $timestamp, $timezone) { return gmdate($format, $timestamp); }
    function wp_timezone() { return new DateTimeZone('UTC'); }
    class WP_Error {
        private $code;
        public function __construct($code) { $this->code = $code; }
        public function get_error_code() { return $this->code; }
    }
    require dirname(__DIR__) . '/app/ImportDiagnostics.php';
    require dirname(__DIR__) . '/app/SyncHealth.php';
}

namespace SwimlogStandalone {
    final class Auth {
        public static function cookieUser() { return (int) $GLOBALS['diagnostic_synthetic_user']; }
        public static function requireCapability($owner) { return (int) $owner === (int) $GLOBALS['diagnostic_synthetic_user']; }
    }
}

namespace SwimLogEvaluation {
    final class Workout_Import_Diagnostics {
        public static function for_owner($owner, $workoutId) {
            if ($owner !== 7 || $workoutId !== 123) return new \WP_Error('foreign');
            return array(
                'sources' => array(array('kind' => 'Garmin', 'format' => 'FIT', 'status' => 'complete', 'authority' => true,
                    'imported_at' => '2026-11-29 12:00:00', 'source_id' => 'PRIVATE_SOURCE_ID_CANARY',
                    'filename' => 'PRIVATE_FILENAME_CANARY', 'raw_payload' => 'PRIVATE_PAYLOAD_CANARY', 'private_note' => 'PRIVATE_NOTE_CANARY')),
                'metrics' => array('total_distance_m' => array('status' => 'recorded', 'value' => 99999, 'raw' => 'PRIVATE_METRIC_CANARY')),
                'counts' => array('laps' => 2, 'lengths' => 80, 'gps_points' => 9, 'heart_rate_samples' => 17,
                    'route' => 'PRIVATE_ROUTE_CANARY', 'samples' => 'PRIVATE_HR_SAMPLE_CANARY'),
                'has_health_connect' => true,
                'health_connect' => array('details_stored' => true,
                    'summary' => array('total_calories_kcal' => array('status' => 'recorded', 'value' => 1234)),
                    'series' => array('segments' => array('count' => 3, 'samples' => 'PRIVATE_HC_SAMPLE_CANARY'))),
                'notices' => array('distance_missing'), 'raw_error' => 'PRIVATE_ERROR_CANARY',
            );
        }
    }
    final class Sync_Health {
        public static function for_owner($owner) {
            if ($owner !== 7) return new \WP_Error('foreign');
            return array(array(
                'name' => 'Garmin activities', 'enabled' => true, 'status' => 'healthy',
                'counts' => array('imported' => 2, 'failed' => 0),
                'last_attempt' => 1795953600, 'last_success' => 1795953600,
                'next_scheduled' => null, 'last_completed_scan' => 1795953600, 'last_partial_scan' => null,
                'access_token' => 'PRIVATE_TOKEN_CANARY', 'source_id' => 'PRIVATE_SYNC_SOURCE_CANARY',
                'raw_error' => 'PRIVATE_SYNC_ERROR_CANARY', 'route' => 'PRIVATE_SYNC_ROUTE_CANARY',
                'heart_rate_samples' => 'PRIVATE_SYNC_HR_CANARY', 'private_note' => 'PRIVATE_SYNC_NOTE_CANARY',
            ));
        }
    }
}

namespace {
    $checks = 0;
    $assert = static function ($condition) use (&$checks) {
        ++$checks;
        if (!$condition) throw new RuntimeException('Diagnostics projection assertion ' . $checks . ' failed.');
    };
    $diagnostics = \SwimlogStandalone\ImportDiagnostics::load(7, 123);
    $health = \SwimlogStandalone\SyncHealth::load(7);
    $diagnosticsJson = json_encode($diagnostics);
    $healthJson = json_encode($health);
    foreach (array('PRIVATE_SOURCE_ID_CANARY', 'PRIVATE_FILENAME_CANARY', 'PRIVATE_PAYLOAD_CANARY', 'PRIVATE_NOTE_CANARY',
        'PRIVATE_METRIC_CANARY', 'PRIVATE_ROUTE_CANARY', 'PRIVATE_HR_SAMPLE_CANARY', 'PRIVATE_HC_SAMPLE_CANARY', 'PRIVATE_ERROR_CANARY') as $canary) {
        $assert(strpos($diagnosticsJson, $canary) === false);
    }
    foreach (array('PRIVATE_TOKEN_CANARY', 'PRIVATE_SYNC_SOURCE_CANARY', 'PRIVATE_SYNC_ERROR_CANARY', 'PRIVATE_SYNC_ROUTE_CANARY',
        'PRIVATE_SYNC_HR_CANARY', 'PRIVATE_SYNC_NOTE_CANARY') as $canary) {
        $assert(strpos($healthJson, $canary) === false);
    }
    $assert($diagnostics['sources'][0]['format'] === 'FIT' && $diagnostics['counts'][2]['count'] === 9);
    $assert($health['cards'][0]['counts']['imported'] === 2 && $health['cards'][0]['status'] === 'healthy');

    $GLOBALS['diagnostic_synthetic_user'] = 8;
    $assert(is_wp_error(\SwimlogStandalone\ImportDiagnostics::load(7, 123)));
    $assert(is_wp_error(\SwimlogStandalone\SyncHealth::load(7)));
    $GLOBALS['diagnostic_synthetic_user'] = 7;

    $syncHealth = $health;
    ob_start();
    require dirname(__DIR__) . '/app/sync-health.php';
    $html = ob_get_clean();
    foreach (array('PRIVATE_TOKEN_CANARY', 'PRIVATE_SYNC_SOURCE_CANARY', 'PRIVATE_SYNC_ERROR_CANARY', 'PRIVATE_SYNC_ROUTE_CANARY',
        'PRIVATE_SYNC_HR_CANARY', 'PRIVATE_SYNC_NOTE_CANARY') as $canary) {
        $assert(strpos($html, $canary) === false);
    }
    $assert(strpos($html, 'Garmin activities') !== false && strpos($html, 'Last sync succeeded') !== false);

    unlink($syntheticPluginDir . 'includes/class-workout-import-diagnostics.php');
    unlink($syntheticPluginDir . 'includes/class-sync-health.php');
    rmdir($syntheticPluginDir . 'includes');
    rmdir($syntheticPluginDir);
    echo 'Synthetic diagnostics projection passed: ' . $checks . " assertions.\n";
}

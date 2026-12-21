<?php
// Fresh process: the current WordPress host has not installed Phase 5 services.
namespace {
    if(getenv('SWIMLOG_SYNTHETIC_TEST')!=='1')throw new RuntimeException('Disposable test flag required.');
}
namespace SwimlogStandalone {
    final class Auth {public static function cookieUser(){return 7;}public static function requireCapability($owner){return (int)$owner===7;}}
}
namespace {
    class WP_Error {}
    function is_wp_error($value){return $value instanceof WP_Error;}
    function current_user_can($capability){return in_array($capability,array('swimlog_manage_own_workouts','swimlog_view_own_results'),true);}
    function update_user_meta(...$args){throw new RuntimeException('Read-only diagnostics must not write metadata.');}
    define('SWIMLOG_EVALUATION_DIR','/tmp/no-such-synthetic-plugin/');
    require dirname(__DIR__).'/app/ImportDiagnostics.php';
    require dirname(__DIR__).'/app/SyncHealth.php';
    $diagnostics=\SwimlogStandalone\ImportDiagnostics::load(7,123);
    $health=\SwimlogStandalone\SyncHealth::load(7);
    if(!empty($diagnostics['available'])||!empty($health['available'])||$diagnostics['sources']!==array()||$health['cards']!==array())throw new RuntimeException('Missing services must produce safe unavailable states.');
    echo "Missing diagnostics and sync-health services fail safely without writes.\n";
}

<?php
namespace SwimlogStandalone;

/** Read-only, current-owner view model for the plugin's synchronization health service. */
final class SyncHealth {
    private static function unavailable(){return array('available'=>false,'cards'=>array());}
    public static function load($owner){
        if(Auth::cookieUser()!==(int)$owner||!Auth::requireCapability($owner)||!current_user_can('swimlog_manage_own_workouts')||!current_user_can('swimlog_view_own_results'))return new \WP_Error('sync_health_forbidden','Synchronization status is available only to its owner.',array('status'=>403));
        if(!defined('SWIMLOG_EVALUATION_DIR'))return self::unavailable();
        $path=SWIMLOG_EVALUATION_DIR.'includes/class-sync-health.php';if(!is_readable($path))return self::unavailable();require_once $path;
        $class='SwimLogEvaluation\\Sync_Health';if(!class_exists($class,false)||!is_callable(array($class,'for_owner')))return self::unavailable();
        try{$raw=$class::for_owner((int)$owner);}catch(\Throwable $exception){return self::unavailable();}
        if(is_wp_error($raw)||!is_array($raw))return self::unavailable();
        $names=array('Garmin activities','Garmin measurements','iHealth measurements','Health Connect');$statuses=array('disabled','attention','running','never_run','stale','healthy');$countKeys=array('imported','already','pending','open_water_review','failed','added','updated','skipped','duplicates','possible_duplicates','conflicts','invalid','retry','rejected','workouts','measurements');$cards=array();
        foreach($raw as$card){if(!is_array($card)||!in_array($card['name']??'', $names,true))continue;$counts=array();foreach($countKeys as$key)if(isset($card['counts'][$key])&&is_numeric($card['counts'][$key]))$counts[$key]=max(0,min(1000000,(int)$card['counts'][$key]));
            $clean=array('name'=>$card['name'],'enabled'=>!empty($card['enabled']),'status'=>in_array($card['status']??'', $statuses,true)?$card['status']:'never_run','counts'=>$counts);
            foreach(array('last_attempt','last_success','next_scheduled','last_completed_scan','last_partial_scan')as$key){$value=$card[$key]??null;$clean[$key]=is_numeric($value)&&(int)$value>0?(int)$value:null;}
            $cards[]=$clean;
        }
        return array('available'=>true,'cards'=>$cards);
    }
}

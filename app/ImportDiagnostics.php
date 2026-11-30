<?php
namespace SwimlogStandalone;

/** Strict, read-only projection of the plugin's owner-scoped workout diagnostics. */
final class ImportDiagnostics {
    private static function unavailable(){return array('available'=>false,'sources'=>array(),'metrics'=>array(),'counts'=>array(),'health_connect'=>array(),'notices'=>array());}
    private static function format($value){$formats=array('FIT'=>'FIT','CSV'=>'CSV','GPX'=>'GPX','TCX'=>'TCX','MANUAL'=>'Manual entry','MANUAL_WORKOUT'=>'Manual entry','HEALTH CONNECT'=>'Health Connect','NOT RECORDED'=>'Not recorded');return $formats[strtoupper((string)$value)]??'Other';}
    public static function load($owner,$workoutId){
        if(Auth::cookieUser()!==(int)$owner||!Auth::requireCapability($owner))return new \WP_Error('diagnostics_forbidden','Workout diagnostics are unavailable.',array('status'=>404));
        if(!current_user_can('swimlog_manage_own_workouts')||!current_user_can('swimlog_view_own_results'))return self::unavailable();
        if(!defined('SWIMLOG_EVALUATION_DIR'))return self::unavailable();
        $path=SWIMLOG_EVALUATION_DIR.'includes/class-workout-import-diagnostics.php';
        if(!is_readable($path))return self::unavailable();require_once $path;
        $class='SwimLogEvaluation\\Workout_Import_Diagnostics';
        if(!class_exists($class,false)||!is_callable(array($class,'for_owner')))return self::unavailable();
        try{$raw=$class::for_owner((int)$owner,(int)$workoutId);}catch(\Throwable $exception){return self::unavailable();}
        if(is_wp_error($raw)||!is_array($raw))return self::unavailable();
        $result=self::unavailable();$result['available']=true;
        foreach((array)($raw['sources']??array())as$source){
            if(!is_array($source))continue;
            $result['sources'][]=array(
                'kind'=>in_array($source['kind']??'',array('Garmin','Health Connect','Manual entry','FIT file','CSV file','GPX file','TCX file','Imported activity'),true)?$source['kind']:'Imported activity',
                'format'=>self::format($source['format']??''),
                'status'=>in_array($source['status']??'',array('complete','pending','failed','processing','unknown','not_recorded'),true)?$source['status']:'unknown',
                'authority'=>!empty($source['authority']),
                'imported_at'=>is_string($source['imported_at']??null)&&preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}:\d{2})?$/D',$source['imported_at'])?$source['imported_at']:null,
            );
        }
        $metricLabels=array('total_distance_m'=>'Distance','elapsed_time_ms'=>'Elapsed time','moving_time_ms'=>'Moving time','average_heart_rate'=>'Average heart rate','max_heart_rate'=>'Maximum heart rate','average_cadence'=>'Average cadence','max_cadence'=>'Maximum cadence','device_manufacturer'=>'Device manufacturer','device_model'=>'Device model');
        foreach($metricLabels as$key=>$label){$entry=$raw['metrics'][$key]??array();$status=is_array($entry)?($entry['status']??'missing'):'missing';$result['metrics'][]=array('label'=>$label,'status'=>in_array($status,array('recorded','zero','missing'),true)?$status:'missing');}
        foreach(array('laps'=>'Laps','lengths'=>'Lengths','gps_points'=>'GPS points','heart_rate_samples'=>'Health Connect heart-rate samples')as$key=>$label)$result['counts'][]=array('label'=>$label,'count'=>max(0,min(1000000,(int)($raw['counts'][$key]??0))));
        $hc=(array)($raw['health_connect']??array());$result['has_health_connect']=!empty($raw['has_health_connect']);$result['health_connect']['details_stored']=!empty($hc['details_stored']);
        $summaryLabels=array('total_calories_kcal'=>'Total calories','active_calories_kcal'=>'Active calories','average_speed_mps'=>'Average speed','maximum_speed_mps'=>'Maximum speed','elevation_gain_m'=>'Elevation gain','floors_climbed'=>'Floors climbed');
        foreach($summaryLabels as$key=>$label){$entry=$hc['summary'][$key]??array();$status=is_array($entry)?($entry['status']??'missing'):'missing';$result['health_connect']['summary'][]=array('label'=>$label,'status'=>in_array($status,array('recorded','zero','missing'),true)?$status:'missing');}
        $seriesLabels=array('segments'=>'Exercise segments','speed_samples'=>'Speed samples','step_cadence_samples'=>'Step-cadence samples','cycling_cadence_samples'=>'Cycling-cadence samples','power_samples'=>'Power samples');
        foreach($seriesLabels as$key=>$label){$entry=$hc['series'][$key]??array();$result['health_connect']['series'][]=array('label'=>$label,'count'=>max(0,min(1000000,(int)(is_array($entry)?($entry['count']??0):0))));}
        $notices=array('distance_missing'=>'Distance is missing','duration_missing'=>'Duration is missing','no_recorded_route'=>'No GPS points are recorded','no_recorded_laps'=>'No laps are recorded','possible_cross_source_duplicate'=>'Health Connect marked a possible cross-source duplicate','no_health_connect_detail_payload'=>'Health Connect detail data is not stored','multiple_attached_sources'=>'Multiple source records are attached','additional_source_records_not_shown'=>'Additional source records were omitted','source_requires_attention'=>'An attached import status needs attention');
        foreach((array)($raw['notices']??array())as$notice)if(isset($notices[$notice]))$result['notices'][]=$notices[$notice];
        $result['source_records_truncated']=!empty($raw['source_records_truncated']);
        return $result;
    }
}

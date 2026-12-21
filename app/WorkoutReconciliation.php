<?php
namespace SwimlogStandalone;

use SwimLogEvaluation\Workout;

/** Owner-only standalone adapter for the plugin's pairwise duplicate review service. */
final class WorkoutReconciliation {
    const PAGE_SIZE = 20;

    private static function error($message,$status=400) {
        return new \WP_Error('standalone_reconciliation',$message,array('status'=>$status));
    }

    private static function authorized($owner) {
        return $owner>0&&Auth::cookieUser()===(int)$owner&&Auth::requireCapability($owner)
            &&current_user_can('swimlog_manage_own_workouts')&&current_user_can('swimlog_view_own_results');
    }

    private static function service() {
        if(!defined('SWIMLOG_EVALUATION_DIR')||!defined('SWIMLOG_EVALUATION_DB_VERSION')
            ||version_compare((string)get_option('swimlog_db_version','0'),SWIMLOG_EVALUATION_DB_VERSION,'<'))return false;
        $path=SWIMLOG_EVALUATION_DIR.'includes/class-workout-reconciliation.php';
        if(!is_readable($path))return false;
        require_once $path;
        return is_callable(array('SwimLogEvaluation\\Workout_Reconciliation','authorized'))
            &&is_callable(array('SwimLogEvaluation\\Workout_Reconciliation','ready'))
            &&is_callable(array('SwimLogEvaluation\\Workout_Reconciliation','candidates'))
            &&is_callable(array('SwimLogEvaluation\\Workout_Reconciliation','review'));
    }

    public static function load($owner,$page=1) {
        if(!self::authorized((int)$owner))return self::error('Duplicate review is available only to the workout owner.',403);
        if(!is_scalar($page)||!preg_match('/^[1-9][0-9]{0,5}$/D',(string)$page))return self::error('Choose a valid duplicate review page.');
        if(!self::service())return self::error('Update the WordPress Swim Log plugin to enable duplicate review.',503);
        if(!\SwimLogEvaluation\Workout_Reconciliation::ready())return self::error('The installed Swim Log plugin has not finished enabling duplicate review.',503);
        $raw=\SwimLogEvaluation\Workout_Reconciliation::candidates((int)$owner,(int)$page,self::PAGE_SIZE);
        if(is_wp_error($raw))return $raw;
        if(!is_array($raw)||!isset($raw['pairs'])||!is_array($raw['pairs']))return self::error('Duplicate candidates are unavailable.',503);
        $pairs=array();
        foreach($raw['pairs'] as$pair) {
            if(!is_array($pair)||!isset($pair['a'],$pair['b'],$pair['comparison']))continue;
            $a=self::record($owner,$pair['a']);$b=self::record($owner,$pair['b']);
            if(!$a||!$b||$a['id']===$b['id'])continue;
            $comparison=$pair['comparison'];$conflicts=array();
            foreach((array)($comparison['conflicts']??array())as$conflict)if(isset(self::conflictLabels()[$conflict]))$conflicts[]=self::conflictLabels()[$conflict];
            $decision=$pair['decision']??null;
            $status=is_object($decision)?($decision->status??''):'';
            $status=in_array($status,array('linked','dismissed'),true)?$status:'unreviewed';
            $preferred=is_object($decision)&&isset($decision->preferred_workout_id)?(int)$decision->preferred_workout_id:0;
            if(!in_array($preferred,array($a['id'],$b['id']),true))$preferred=0;
            $ids=array($a['id'],$b['id']);sort($ids,SORT_NUMERIC);
            $pairs[]=array(
                'a'=>$a,'b'=>$b,
                'classification'=>array('likely'=>'Likely match','possible'=>'Possible match','conflicting'=>'Conflicting measurements')[$comparison['classification']??'']??'Candidate pair',
                'start_delta_seconds'=>max(0,(int)($comparison['start_delta_seconds']??0)),
                'conflicts'=>$conflicts,
                'source_a'=>self::source($pair['source_a']??''),'source_b'=>self::source($pair['source_b']??''),
                'quality_a'=>self::quality($pair['quality_a']??array()),'quality_b'=>self::quality($pair['quality_b']??array()),
                'status'=>$status,'preferred_workout_id'=>$preferred,
                'revision'=>is_object($decision)?max(0,(int)($decision->revision??0)):0,
                'nonce'=>wp_create_nonce('swimlog_reconcile_'.$ids[0].'_'.$ids[1]),
            );
        }
        return array('pairs'=>$pairs,'page'=>(int)($raw['page']??$page),'pages'=>max(1,(int)($raw['pages']??1)),'total_workouts'=>max(0,(int)($raw['total_workouts']??0)));
    }

    private static function record($owner,$workout) {
        if(!is_object($workout)||!isset($workout->id,$workout->user_id)||(int)$workout->user_id!==(int)$owner)return null;
        $type=(string)($workout->workout_type??'');
        $labels=array('pool'=>'Pool swim','open_water'=>'Open-water swim','running'=>'Run','walking'=>'Walk','cycling'=>'Cycling','hiking'=>'Hike','indoor_rowing'=>'Indoor row');
        if(!isset($labels[$type]))return null;
        $date=is_string($workout->workout_start??null)&&preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/D',$workout->workout_start)?$workout->workout_start:'Date unavailable';
        if(in_array($type,array('running','walking','cycling','hiking','indoor_rowing'),true)) {
            require_once __DIR__.'/UnitPreferences.php';
            $distance=UnitPreferences::landDistance($workout->total_distance_m??null,$type,$owner,$workout->original_distance??null,$workout->original_distance_unit??'m');
        } elseif(isset($workout->original_distance)&&!empty($workout->original_distance_unit)) {
            require_once __DIR__.'/CalendarView.php';
            $distance=CalendarView::distance($workout->original_distance,$workout->original_distance_unit);
        } else {
            require_once __DIR__.'/CalendarView.php';
            $distance=CalendarView::distance($workout->total_distance_m??null);
        }
        return array('id'=>(int)$workout->id,'type'=>$labels[$type],'date'=>$date,'distance'=>$distance,
            'duration'=>Workout::format_duration($workout->elapsed_time_ms??null),
            'heart_rate'=>isset($workout->average_heart_rate)&&is_numeric($workout->average_heart_rate)&&(int)$workout->average_heart_rate>0?(int)$workout->average_heart_rate.' bpm':'—');
    }

    private static function source($source) {
        $allowed=array('Garmin','Health Connect','Manual','FIT upload','CSV upload','TCX upload','GPX upload','Imported file','Imported workout');
        return in_array($source,$allowed,true)?$source:'Imported workout';
    }

    private static function quality($quality) {
        $labels=array('laps'=>'Laps','lengths'=>'Lengths','gps_points'=>'GPS points','heart_rate_samples'=>'HR samples');$out=array();
        foreach($labels as$key=>$label)$out[]=array('label'=>$label,'count'=>max(0,min(1000000,(int)($quality[$key]??0))));
        return $out;
    }

    private static function conflictLabels() {
        return array('distance'=>'Distance differs','pool_course'=>'Pool course differs','heart_rate'=>'Average heart rate differs','elapsed_time'=>'Duration differs');
    }

    public static function submit($owner,array $input,$origin,$appOrigin) {
        if(!self::authorized((int)$owner))return self::error('Only the workout owner can review duplicate candidates.',403);
        $allowed=array('workout_a','workout_b','operation','preferred_workout_id','revision','nonce','page');
        if(array_diff(array_keys($input),$allowed))return self::error('Unexpected duplicate review fields.');
        foreach($input as$value)if(!is_scalar($value)||strlen((string)$value)>256)return self::error('Invalid duplicate review request.');
        if($origin!==$appOrigin)return self::error('The duplicate review request origin is invalid.',403);
        foreach(array('workout_a','workout_b')as$key)if(!preg_match('/^[1-9][0-9]{0,17}$/D',(string)($input[$key]??'')))return self::error('Choose a valid workout pair.');
        if(!in_array($input['operation']??'',array('link','dismiss','clear'),true)||!preg_match('/^\d{1,9}$/D',(string)($input['revision']??'')))return self::error('Choose a valid duplicate review action.');
        if(!preg_match('/^[1-9][0-9]{0,5}$/D',(string)($input['page']??'1')))return self::error('Choose a valid duplicate review page.');
        $preferred=$input['preferred_workout_id']??'0';if(!preg_match('/^(?:0|[1-9][0-9]{0,17})$/D',(string)$preferred))return self::error('Choose one of the compared workouts.');
        if(!self::service())return self::error('Update the WordPress Swim Log plugin to enable duplicate review.',503);
        return \SwimLogEvaluation\Workout_Reconciliation::review((int)$owner,(int)$input['workout_a'],(int)$input['workout_b'],
            $input['operation'],(int)$preferred,(int)$input['revision'],(string)($input['nonce']??''));
    }

    /** Keep history rows intact; filter only the aggregate input through the plugin contract. */
    public static function aggregateRows($owner,$rows) {
        if(!self::service()||!is_callable(array('SwimLogEvaluation\\Workout_Reconciliation','filter_non_preferred_rows')))return array_values((array)$rows);
        return \SwimLogEvaluation\Workout_Reconciliation::filter_non_preferred_rows((int)$owner,(array)$rows);
    }
}

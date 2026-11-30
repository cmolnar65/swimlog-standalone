<?php
if (getenv('SWIMLOG_SYNTHETIC_TEST') !== '1') throw new RuntimeException('Disposable test flag required.');
$owner=get_user_by('login','synthetic_swimmer');$now=current_time('mysql');$day=wp_date('Y-m-d');global $wpdb;
$workouts=\SwimLogEvaluation\Database::table('workouts');$imports=\SwimLogEvaluation\Database::table('imports');$ids=array();
foreach(array(array('import', 'Garmin duplicate fixture'),array('health_connect','Health Connect duplicate fixture')) as $index=>$seed){
    $start=$day.' 15:00:00';$data=array('user_id'=>$owner->ID,'workout_type'=>'running','source_type'=>$seed[0],'workout_start'=>$start,'workout_end'=>$day.' 15:30:00','total_distance_m'=>$index?3000:2990,'elapsed_time_ms'=>1800000,'average_heart_rate'=>$index?145:132,'notes'=>'PRIVATE_RECONCILIATION_NOTES_CANARY','created_at'=>$now,'updated_at'=>$now);
    if(!\SwimLogEvaluation\Database::write('insert',$workouts,$data))throw new RuntimeException('Synthetic reconciliation workout setup failed.');$ids[]=(int)$wpdb->insert_id;
}
if(!\SwimLogEvaluation\Database::write('insert',$imports,array('user_id'=>$owner->ID,'workout_id'=>$ids[0],'source_type'=>'fit','source_provider'=>'garmin','external_activity_id'=>'SECRET_RECONCILIATION_ACTIVITY_ID','original_filename'=>'PRIVATE_RECONCILIATION_FILENAME.fit','file_hash'=>hash('sha256','synthetic-reconciliation'),'import_status'=>'complete','imported_at'=>$now,'updated_at'=>$now)))throw new RuntimeException('Synthetic reconciliation provenance setup failed.');
$sameSource=array();foreach(array('16:00:00','16:00:15')as$time){if(!\SwimLogEvaluation\Database::write('insert',$workouts,array('user_id'=>$owner->ID,'workout_type'=>'walking','source_type'=>'manual','workout_start'=>$day.' '.$time,'workout_end'=>$day.' '.($time==='16:00:00'?'16:30:00':'16:30:15'),'total_distance_m'=>2500,'elapsed_time_ms'=>1800000,'created_at'=>$now,'updated_at'=>$now)))throw new RuntimeException('Synthetic same-source candidate setup failed.');$sameSource[]=(int)$wpdb->insert_id;}
update_user_meta($owner->ID,'standalone_reconciliation_fixture',array('pair'=>$ids,'same_source'=>$sameSource));
$path=getenv('SWIMLOG_WEB_FIXTURE');if($path&&is_readable($path)){$fixture=json_decode(file_get_contents($path),true);$fixture['reconciliation']=$ids;$fixture['same_source']=$sameSource;file_put_contents($path,wp_json_encode($fixture));chmod($path,0600);}

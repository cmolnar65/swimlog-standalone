<?php
if(getenv('SWIMLOG_SYNTHETIC_TEST')!=='1')throw new RuntimeException('Disposable test flag required.');
$owner=get_user_by('login','synthetic_swimmer');$ids=get_user_meta($owner->ID,'standalone_reconciliation_fixture',true);if(!$ids)return;global $wpdb;
$pair=$ids['pair'];$all=array_merge($pair,$ids['same_source']);$ledger=\SwimLogEvaluation\Database::table('workout_reconciliations');$workouts=\SwimLogEvaluation\Database::table('workouts');$imports=\SwimLogEvaluation\Database::table('imports');
\SwimLogEvaluation\Database::write('delete',$ledger,array('owner_id'=>$owner->ID,'workout_id_a'=>min($pair),'workout_id_b'=>max($pair)));
foreach($all as$id){\SwimLogEvaluation\Database::write('delete',$imports,array('workout_id'=>$id,'user_id'=>$owner->ID));\SwimLogEvaluation\Database::write('delete',$workouts,array('id'=>$id,'user_id'=>$owner->ID));}
delete_user_meta($owner->ID,'standalone_reconciliation_fixture');
$path=getenv('SWIMLOG_WEB_FIXTURE');if($path&&is_readable($path)){$fixture=json_decode(file_get_contents($path),true);unset($fixture['reconciliation'],$fixture['same_source']);file_put_contents($path,wp_json_encode($fixture));chmod($path,0600);}

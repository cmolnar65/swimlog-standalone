<?php
namespace SwimlogStandalone;

use SwimLogEvaluation\Health_Connect_Tokens as HCTokens;
use SwimLogEvaluation\IHealth_OAuth as IHealth;
use SwimLogEvaluation\IHealth_Weight_Import as WeightImport;
use SwimLogEvaluation\IHealth_Blood_Pressure_Import as BloodPressureImport;

final class Integrations {
    private static function error($message,$status=422){return new \WP_Error('standalone_integrations',$message,array('status'=>$status));}

    private static function loadServices(){
        if(!defined('SWIMLOG_EVALUATION_DIR')||!defined('SWIMLOG_EVALUATION_DB_VERSION')||version_compare((string)get_option('swimlog_db_version','0'),SWIMLOG_EVALUATION_DB_VERSION,'<'))return self::error('The Swim Log installation must be ready before opening integrations.',503);
        $files=array('health-connect-tokens','ihealth-oauth','ihealth-weight-import','ihealth-blood-pressure-import');
        foreach($files as$file){$path=SWIMLOG_EVALUATION_DIR.'includes/class-'.$file.'.php';if(!is_readable($path))return self::error('An installed integration service is unavailable.',503);require_once $path;}
        return true;
    }

    public static function view($owner){
        if(!Auth::requireCapability($owner)||Auth::cookieUser()!==$owner)return self::error('Integration access denied.',403);
        $ready=self::loadServices();if(is_wp_error($ready))return $ready;
        $manage=current_user_can('swimlog_manage_own_workouts');
        $admin=current_user_can('manage_options');
        return array(
            'health_connect_allowed'=>$manage,
            'health_connect_active'=>$manage?HCTokens::is_active((int)$owner):false,
            'ihealth_allowed'=>$admin,
            'ihealth_app'=>$admin?IHealth::application_view():null,
            'ihealth_connection'=>$admin?IHealth::connection((int)$owner):null,
            'ihealth_categories'=>$admin?IHealth::api_names():array(),
        );
    }

    public static function submit($owner,$input,$origin,$appOrigin){
        if(!Auth::requireCapability($owner)||Auth::cookieUser()!==$owner)return self::error('Integration access denied.',403);
        if($origin!==$appOrigin||!is_string($input['nonce']??null)||!wp_verify_nonce($input['nonce'],'standalone_integrations'))return self::error('This integration request expired. Reload the screen.',403);
        $op=$input['operation']??null;
        $allowed=array('health_connect_issue'=>array(),'health_connect_revoke'=>array(),'ihealth_save'=>array('client_id','client_secret','sc','weight_sv','blood_pressure_sv','api_names','revision'),'ihealth_connect'=>array(),'ihealth_import_weight'=>array('start_date','end_date','page_index'),'ihealth_import_blood_pressure'=>array('start_date','end_date','page_index'));
        if(!is_string($op)||!isset($allowed[$op]))return self::error('Unknown integration operation.');
        if(array_diff(array_keys($input),array_merge(array('operation','nonce'),$allowed[$op])))return self::error('This form cannot change ownership or unrelated integration settings.');
        foreach($input as$key=>$value){if($key==='api_names'){if(!is_array($value)||count($value)>9)return self::error('Choose supported iHealth categories.');foreach($value as$item)if(!is_string($item)||strlen($item)>40)return self::error('Invalid iHealth category.');}elseif(!is_string($value)||strlen($value)>2048)return self::error('Invalid integration field.');}
        $ready=self::loadServices();if(is_wp_error($ready))return $ready;
        if(strpos($op,'health_connect_')===0){
            if(!current_user_can('swimlog_manage_own_workouts'))return self::error('Your account cannot manage a Health Connect connection.',403);
            if($op==='health_connect_issue'){$token=HCTokens::issue((int)$owner);if(is_wp_error($token))return $token;nocache_headers();header('Cache-Control: no-store, private');return array('token'=>$token,'message'=>'Copy this token now. It is shown only once. Replacing a token immediately revokes the previous token.');}
            if(!HCTokens::revoke((int)$owner))return self::error('The Health Connect token could not be revoked.',503);
            return array('message'=>'The Health Connect token was revoked.');
        }
        if(!current_user_can('manage_options'))return self::error('iHealth setup and imports require WordPress administrator access.',403);
        if($op==='ihealth_save'){
            foreach(array('client_id','revision')as$key)if(!isset($input[$key])||!is_string($input[$key]))return self::error('Complete the iHealth application settings form.');
            $names=$input['api_names']??array();if(!is_array($names))return self::error('Choose supported iHealth categories.');
            $security=array('sc'=>$input['sc']??'','weight_sv'=>$input['weight_sv']??'','blood_pressure_sv'=>$input['blood_pressure_sv']??'');
            $saved=IHealth::save_application((int)$owner,$input['client_id'],$input['client_secret']??'',$names,$input['revision'],$security);
            if(is_wp_error($saved))return $saved;
            return array('message'=>'The encrypted iHealth application settings were saved. Authorize the account again if the selected categories changed.');
        }
        if($op==='ihealth_connect'){
            $url=IHealth::begin_authorization((int)$owner);if(is_wp_error($url))return $url;
            $parts=wp_parse_url($url);
            if(!is_array($parts)||($parts['scheme']??'')!=='https'||($parts['host']??'')!=='api.ihealthlabs.com'||(int)($parts['port']??0)!==8443||($parts['path']??'')!=='/OpenApiV2/OAuthv2/userauthorization/')return self::error('The iHealth authorization destination is invalid.',503);
            return array('redirect'=>$url);
        }
        $start=$input['start_date']??'';$end=$input['end_date']??'';$page=isset($input['page_index'])?absint($input['page_index']):1;
        $result=$op==='ihealth_import_weight'?WeightImport::import_page((int)$owner,$start,$end,$page):BloodPressureImport::import_page((int)$owner,$start,$end,$page);
        if(is_wp_error($result))return $result;
        $keys=$op==='ihealth_import_weight'?array('added','updated','skipped','duplicates','possible_duplicates','conflicts','invalid','page','has_more'):array('added','updated','skipped','invalid','page','has_more');
        $counts=array();foreach($keys as$key)$counts[$key]=$result[$key]??0;
        nocache_headers();header('Cache-Control: no-store, private');
        return array('message'=>'The requested iHealth page was processed.','counts'=>$counts,'kind'=>$op==='ihealth_import_weight'?'weight':'blood_pressure');
    }
}

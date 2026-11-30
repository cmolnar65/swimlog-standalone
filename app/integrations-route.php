<?php
use SwimlogStandalone\Integrations as I;
require_once __DIR__.'/Integrations.php';
if(!$owner){http_response_code(401);exit('Sign in to manage integrations.');}
$screen='integrations';$returnUrl='/?screen=integrations';$integrationOutcome=null;$integrationError=null;$integrationView=null;
if($action==='integrations_write'){
    if($method!=='POST'){http_response_code(405);header('Allow: POST');exit('POST required.');}
    $integrationOutcome=I::submit($owner,wp_unslash($_POST),$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
    if(is_wp_error($integrationOutcome)){$integrationError=$integrationOutcome;$integrationOutcome=null;http_response_code((int)($integrationError->get_error_data()['status']??422));}
    elseif(isset($integrationOutcome['redirect'])){header('Location: '.$integrationOutcome['redirect'],true,303);exit;}
}
$integrationView=I::view($owner);
if(is_wp_error($integrationView)){http_response_code((int)($integrationView->get_error_data()['status']??403));exit(esc_html($integrationView->get_error_message()));}
$signedIn=true;
require __DIR__.'/home.php';
exit;

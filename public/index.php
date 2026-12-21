<?php
use SwimlogStandalone\Auth;
try {
    $config = require dirname(__DIR__) . '/app/bootstrap.php';
    Auth::headers();
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self'; script-src 'self'; connect-src 'self'; form-action 'self' " . $config['wordpress_origin'] . "; frame-ancestors 'none'; base-uri 'none'");
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host !== parse_url($config['app_origin'], PHP_URL_HOST)) { http_response_code(400); exit('Invalid host.'); }
    if (!is_ssl()) {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { http_response_code(400); exit('HTTPS required.'); }
        header('Location: ' . $config['app_origin'] . '/', true, 303); exit;
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $action = $_GET['action'] ?? '';
    if (!is_string($action)) { http_response_code(400); exit('Invalid request.'); }
    if(isset($_GET['public_workout']))require dirname(__DIR__).'/app/public-workout-route.php';
    if ($action === 'callback') {
        if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit('POST required.'); }
        if (($_SERVER['HTTP_ORIGIN'] ?? '') !== $config['wordpress_origin']) Auth::loginFailure($config['app_origin']);
        $cookie = Auth::redeem($_POST['code'] ?? '', $_COOKIE[Auth::STATE_COOKIE] ?? '');
        Auth::cookie(LOGGED_IN_COOKIE, $cookie); // Same signed session, no lifetime extension; browser-session persistence.
        Auth::cookie(Auth::STATE_COOKIE, '', time() - 3600);
        header('Location: ' . $config['app_origin'] . '/', true, 303); exit;
    }
    if ($action === 'login') {
        if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit('POST required.'); }
        if (($_SERVER['HTTP_ORIGIN'] ?? '') !== $config['app_origin']) { http_response_code(403); exit('Invalid origin.'); }
        $verifier = Auth::random();
        Auth::cookie(Auth::STATE_COOKIE, $verifier, time() + 600);
        $url = $config['wordpress_origin'] . '/?swimlog_standalone_auth=1&challenge=' . hash('sha256', $verifier);
        header('Location: ' . $url, true, 303); exit;
    }
    $owner = Auth::cookieUser();
    wp_set_current_user($owner); // Refuse Application Password or other non-cookie identity.
    if ($action === 'integrations_write' || (($_GET['screen'] ?? null) === 'integrations')) require dirname(__DIR__).'/app/integrations-route.php';
    if ($action === 'logout') {
        if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit('POST required.'); }
        if (!$owner || ($_SERVER['HTTP_ORIGIN'] ?? '') !== $config['app_origin'] || !wp_verify_nonce(is_string($_POST['nonce'] ?? null) ? $_POST['nonce'] : '', 'swimlog_standalone_logout')) { http_response_code(403); exit('Logout request expired.'); }
        wp_logout();
        Auth::cookie(LOGGED_IN_COOKIE, '', time() - 3600);
        Auth::cookie(Auth::STATE_COOKIE, '', time() - 3600);
        header('Location: ' . $config['app_origin'] . '/?signed_out=1', true, 303); exit;
    }
    if(in_array($action,array('association_unlink','plan_delete'),true))require dirname(__DIR__).'/app/association-route.php';
    if(in_array($action,array('goal_save','goal_delete','goal_text_preview','goal_text_import'),true)) {
        if($method!=='POST'){http_response_code(405);header('Allow: POST');exit('POST required.');}
        if(!$owner){http_response_code(401);exit('Sign in again before changing a goal.');}
        require_once dirname(__DIR__).'/app/Goals.php';
        $input=wp_unslash($_POST);
        if($action==='goal_save')$result=\SwimlogStandalone\Goals::submit($owner,$input,$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
        elseif($action==='goal_delete')$result=\SwimlogStandalone\Goals::delete($owner,$input,$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
        elseif($action==='goal_text_import')$result=\SwimlogStandalone\Goals::importText($owner,$input,$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
        else $result=\SwimlogStandalone\Goals::previewText($owner,$input,$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
        if(is_wp_error($result)){
            if($action!=='goal_text_preview'){http_response_code((int)($result->get_error_data()['status']??400));exit(esc_html($result->get_error_message()));}
            $goalError=$result->get_error_message();$goalText=(string)($input['goal_text']??'');$goalPreview=null;$_GET['screen']='goals';
        } elseif($action==='goal_text_preview') {$goalPreview=$result;$goalText=(string)($input['goal_text']??'');$_GET['screen']='goals';}
        else {header('Location: '.$config['app_origin'].$result['url'],true,303);exit;}
    }
    if($action==='duplicate_review') {
        if($method!=='POST'){http_response_code(405);header('Allow: POST');exit('POST required.');}
        if(!$owner){http_response_code(401);exit('Sign in again before reviewing duplicate workouts.');}
        require_once dirname(__DIR__).'/app/WorkoutReconciliation.php';
        $result=\SwimlogStandalone\WorkoutReconciliation::submit($owner,wp_unslash($_POST),$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
        if(is_wp_error($result)){http_response_code((int)($result->get_error_data()['status']??400));exit(esc_html($result->get_error_message()));}
        $page=max(1,(int)($_POST['page']??1));
        header('Location: '.$config['app_origin'].'/?screen=duplicates&page='.$page.'&reviewed='.rawurlencode((string)($result['status']??'updated')),true,303);exit;
    }
    if(in_array($action,array('workout_write','workout_photo','workout_public_link'),true)||isset($_GET['edit_workout']))require dirname(__DIR__).'/app/workout-editor-route.php';
    if (in_array($action,array('settings_write','garmin_write'),true)||in_array($_GET['screen']??null,array('swimmer','locations','garmin_setup','garmin_activities','garmin_measurements','garmin_history'),true)) require dirname(__DIR__).'/app/configuration-route.php';
    if(in_array($action,array('pdf_upload','pdf_import'),true)||($_GET['screen']??null)==='training_pdf')require dirname(__DIR__).'/app/training-pdf-route.php';
    if (in_array($action,array('manual_save','manual_update','workout_upload'),true)||in_array($_GET['screen']??null,array('manual','import'),true)) require dirname(__DIR__).'/app/entry-route.php';
    if (in_array($action,array('structured_write','structured_download','structured_asset'),true)||($_GET['screen']??null)==='structures') require dirname(__DIR__).'/app/structured-route.php';
    if ($action === 'event_save') {
        if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit('POST required.'); }
        if (!$owner) { http_response_code(401); exit('Sign in again before saving an event.'); }
        require_once dirname(__DIR__).'/app/EventWorkflow.php';
        $out=\SwimlogStandalone\EventWorkflow::submit($owner,wp_unslash($_POST),$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
        if (is_wp_error($out)) { http_response_code((int)($out->get_error_data()['status']??400)); exit(esc_html($out->get_error_message())); }
        if (isset($out['id'])) { header('Location: '.$config['app_origin'].$out['url'],true,303); exit; }
        $eventForm=$out['form'];http_response_code((int)($eventForm['error']->get_error_data()['status']??422));
    }
    if ($action === 'event_detail') {
        if (!in_array($method,array('GET','HEAD'),true)) { header('Allow: GET, HEAD'); wp_send_json(array('error'=>'Read-only endpoint.'),405); }
        if (!$owner) wp_send_json(array('error'=>'Sign in to view event details.'),401);
        if (!Auth::requireCapability($owner)||!wp_verify_nonce((string)($_SERVER['HTTP_X_SWIMLOG_NONCE']??''),'swimlog_event_detail')) wp_send_json(array('error'=>'Event access denied. Refresh the calendar.'),403);
        require_once dirname(__DIR__).'/app/EventWorkflow.php';
        $detail=\SwimlogStandalone\EventWorkflow::detail($owner,$_GET['id']??null);
        if (is_wp_error($detail)) wp_send_json(array('error'=>$detail->get_error_message()),(int)($detail->get_error_data()['status']??400));
        wp_send_json(array('html'=>\SwimlogStandalone\EventWorkflow::render($detail)),200);
    }
    if ($action === 'plan_match') {
        if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit('POST required.'); }
        if (!$owner) { http_response_code(401); exit('Sign in again before matching a workout.'); }
        require_once dirname(__DIR__).'/app/PlanMatch.php';
        $out=\SwimlogStandalone\PlanMatch::submit($owner,wp_unslash($_POST),$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
        if (is_wp_error($out)) { http_response_code((int)($out->get_error_data()['status']??400)); exit(esc_html($out->get_error_message())); }
        if (isset($out['id'])) { header('Location: '.$config['app_origin'].$out['url'],true,303); exit; }
        $planMatchForm=$out['form'];
        http_response_code((int)($planMatchForm['error']->get_error_data()['status']??422));
    }
    if ($action === 'plan_drag_context') {
        if (!in_array($method,array('GET','HEAD'),true)) { header('Allow: GET, HEAD'); wp_send_json(array('error'=>'Read-only endpoint.'),405); }
        if (!$owner) wp_send_json(array('error'=>'Sign in again before moving a plan.'),401);
        if (!Auth::requireCapability($owner)||!current_user_can('swimlog_manage_own_workouts')||!wp_verify_nonce((string)($_SERVER['HTTP_X_SWIMLOG_NONCE']??''),'swimlog_plan_drag')) wp_send_json(array('error'=>'Refresh the calendar before moving a plan.'),403);
        require_once dirname(__DIR__).'/app/PlanActions.php';
        $form=\SwimlogStandalone\PlanActions::open($owner,$_GET['id']??null,'move',$_GET);
        if (is_wp_error($form)) wp_send_json(array('error'=>$form->get_error_message()),(int)($form->get_error_data()['status']??400));
        wp_send_json(array('plan_id'=>$form['id'],'operation'=>'move','nonce'=>wp_create_nonce('swimlog_plan_move_'.$form['id']),'revision'=>$form['revision'],'date'=>$form['context']['date'],'view'=>$form['context']['view']),200);
    }
    if ($action === 'plan_transfer') {
        if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit('POST required.'); }
        if (!$owner) { http_response_code(401); exit('Sign in again before moving or copying a plan.'); }
        require_once dirname(__DIR__).'/app/PlanActions.php';
        $out=\SwimlogStandalone\PlanActions::submit($owner,wp_unslash($_POST),$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
        if (is_wp_error($out)) { http_response_code((int)($out->get_error_data()['status']??400)); exit(esc_html($out->get_error_message())); }
        if (isset($out['id'])) { header('Location: '.$config['app_origin'].$out['url'],true,303); exit; }
        $planActionForm=$out['form'];
        http_response_code((int)($planActionForm['error']->get_error_data()['status']??422));
    }
    if ($action === 'plan_save') {
        if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit('POST required.'); }
        if (!$owner) { http_response_code(401); exit('Sign in again before saving a planned workout.'); }
        require_once dirname(__DIR__).'/app/PlanEditor.php';
        $out=\SwimlogStandalone\PlanEditor::submit($owner,wp_unslash($_POST),$_SERVER['HTTP_ORIGIN']??'',$config['app_origin']);
        if (is_wp_error($out)) { http_response_code((int)($out->get_error_data()['status']??400)); exit(esc_html($out->get_error_message())); }
        if (isset($out['id'])) { header('Location: '.$config['app_origin'].$out['url'],true,303); exit; }
        $planForm=$out['form'];
        http_response_code((int)($planForm['error']->get_error_data()['status']??422));
    }
    if ($action === 'planned_detail') {
        if (!in_array($method,array('GET','HEAD'),true)) { header('Allow: GET, HEAD'); wp_send_json(array('error'=>'Read-only endpoint.'),405); }
        if (!$owner) wp_send_json(array('error'=>'Sign in to view planned workout details.'),401);
        if (!Auth::requireCapability($owner) || !wp_verify_nonce((string)($_SERVER['HTTP_X_SWIMLOG_NONCE']??''),'swimlog_planned_detail')) wp_send_json(array('error'=>'Planned workout access denied. Refresh the calendar and try again.'),403);
        require_once dirname(__DIR__).'/app/PlannedDetails.php';
        $detail=\SwimlogStandalone\PlannedDetails::load($owner,$_GET['id']??null);
        if (is_wp_error($detail)) wp_send_json(array('error'=>$detail->get_error_message()),(int)($detail->get_error_data()['status']??400));
        wp_send_json(array('html'=>\SwimlogStandalone\PlannedDetails::render($detail)),200);
    }
    if ($action === 'workout_detail') {
        if (!in_array($method,array('GET','HEAD'),true)) { header('Allow: GET, HEAD'); wp_send_json(array('error'=>'Read-only endpoint.'),405); }
        if (!$owner) wp_send_json(array('error'=>'Sign in to view workout details.'),401);
        if (!Auth::requireCapability($owner) || !wp_verify_nonce((string)($_SERVER['HTTP_X_SWIMLOG_NONCE']??''),'swimlog_workout_detail')) wp_send_json(array('error'=>'Workout access denied. Refresh the calendar and try again.'),403);
        require_once dirname(__DIR__).'/app/WorkoutDetails.php';
        $detail=\SwimlogStandalone\WorkoutDetails::load($owner,$_GET['id']??null);
        if (is_wp_error($detail)) wp_send_json(array('error'=>$detail->get_error_message()),(int)($detail->get_error_data()['status']??400));
        wp_send_json(array('html'=>\SwimlogStandalone\WorkoutDetails::render($detail)),200);
    }
    if (!isset($eventForm) && !isset($planForm) && !isset($planActionForm) && !isset($planMatchForm) && ($action !== '' || !in_array($method, array('GET', 'HEAD'), true))) { http_response_code(404); exit('Not found.'); }
    if ($owner && !Auth::requireCapability($owner)) { http_response_code(403); exit('Your account does not have Swim Log access.'); }
    $signedIn = $owner > 0 && (isset($eventForm)||isset($planForm)||isset($planActionForm)||isset($planMatchForm)||!isset($_GET['login_error']));
    if ($signedIn) {
        $screen=(isset($eventForm)||isset($planForm)||isset($planActionForm)||isset($planMatchForm))?'calendar':($_GET['screen']??'calendar');
        if (!is_string($screen)||!in_array($screen,array('calendar','log','events','bests','volume','trends','pool','readiness','compare','compare_bests','pace','repeats','efficiency','plan_evaluation','balance','goals','sync_health','duplicates'),true)) { http_response_code(400); exit('Unknown screen.'); }
        $intents=array('plan','workout','edit_plan','plan_action','match_plan','event','edit_event','event_result');$intentCount=0;
        foreach($intents as$key)if(isset($_GET[$key]))++$intentCount;
        if($intentCount>1) { http_response_code(400); exit('Choose one calendar action.'); }
        if(!in_array($screen,array('calendar','events'),true)&&(isset($_GET['event'])||isset($_GET['edit_event'])||isset($_GET['event_result']))) { http_response_code(400); exit('Choose the calendar to view events.'); }
        require_once dirname(__DIR__).'/app/CalendarView.php';
        if (isset($eventForm)) {
            $returnUrl=$eventForm['context']['url'];
        } elseif($screen==='sync_health') {
            require_once dirname(__DIR__).'/app/SyncHealth.php';$syncHealth=\SwimlogStandalone\SyncHealth::load($owner);
            if(is_wp_error($syncHealth)){http_response_code((int)($syncHealth->get_error_data()['status']??403));exit(esc_html($syncHealth->get_error_message()));}
            $returnUrl='/?screen=sync_health';
        } elseif($screen==='duplicates') {
            require_once dirname(__DIR__).'/app/WorkoutReconciliation.php';
            $duplicateReview=\SwimlogStandalone\WorkoutReconciliation::load($owner,$_GET['page']??1);
            if(is_wp_error($duplicateReview)){http_response_code((int)($duplicateReview->get_error_data()['status']??400));$duplicateError=$duplicateReview->get_error_message();$duplicateReview=array('pairs'=>array(),'page'=>1,'pages'=>1,'total_workouts'=>0);}
            $returnUrl='/?screen=duplicates&page='.(int)$duplicateReview['page'];
        } elseif (isset($planMatchForm)) {
            $returnUrl=$planMatchForm['context']['url'];
        } elseif (isset($planActionForm)) {
            $returnUrl=$planActionForm['context']['url'];
        } elseif (isset($planForm)) {
            $returnUrl=$planForm['context']['url'];
        } elseif($screen==='balance'){
            require_once dirname(__DIR__).'/app/TrainingBalance.php';$balance=\SwimlogStandalone\TrainingBalance::load($owner,$_GET);
            if(is_wp_error($balance))http_response_code((int)($balance->get_error_data()['status']??400));$returnUrl='/?screen=balance';
        } elseif($screen==='efficiency'){
            require_once dirname(__DIR__).'/app/EfficiencyTrends.php';$efficiency=\SwimlogStandalone\EfficiencyTrends::load($owner,$_GET);
            if(is_wp_error($efficiency))http_response_code((int)($efficiency->get_error_data()['status']??400));$returnUrl='/?screen=efficiency';
        } elseif($screen==='plan_evaluation'){
            require_once dirname(__DIR__).'/app/PlanEvaluation.php';$planEvaluation=\SwimlogStandalone\PlanEvaluation::load($owner,$_GET);
            if(is_wp_error($planEvaluation))http_response_code((int)($planEvaluation->get_error_data()['status']??400));$returnUrl='/?screen=plan_evaluation';
        } elseif(in_array($screen,array('pace','repeats'),true)){
            require_once dirname(__DIR__).'/app/SwimSessionAnalysis.php';
            $sessionAnalysis=\SwimlogStandalone\SwimSessionAnalysis::load($owner,$_GET);
            if(is_wp_error($sessionAnalysis))http_response_code((int)($sessionAnalysis->get_error_data()['status']??400));
            $returnUrl='/?screen='.$screen;
        } elseif($screen==='compare_bests'){
            require_once dirname(__DIR__).'/app/PersonalBestComparison.php';
            $pbComparison=\SwimlogStandalone\PersonalBestComparison::load($owner,$_GET);
            if(is_wp_error($pbComparison))http_response_code((int)($pbComparison->get_error_data()['status']??400));
            $returnUrl='/?screen=compare_bests';
        } elseif($screen==='compare') {
            require_once dirname(__DIR__).'/app/SwimComparison.php';
            $comparison=\SwimlogStandalone\SwimComparison::load($owner,$_GET['compare']??null);
            if(is_wp_error($comparison))http_response_code((int)($comparison->get_error_data()['status']??400));
            $returnUrl='/?screen=log';
        } elseif($screen==='readiness') {
            require_once dirname(__DIR__).'/app/SwimEvaluation.php';
            $evaluation=\SwimlogStandalone\SwimEvaluation::load($owner,$_GET);
            if(is_wp_error($evaluation))http_response_code((int)($evaluation->get_error_data()['status']??400));
            $returnUrl=is_wp_error($evaluation)?'/?screen=readiness':\SwimlogStandalone\SwimEvaluation::url($evaluation);
        } elseif(in_array($screen,array('trends','pool'),true)) {
            require_once dirname(__DIR__).'/app/AnalyticsReports.php';
            $analyticsReport=\SwimlogStandalone\AnalyticsReports::load($owner,$screen,$_GET);
            if(is_wp_error($analyticsReport))http_response_code((int)($analyticsReport->get_error_data()['status']??400));
            $returnUrl='/?screen='.$screen;
        } elseif ($screen==='volume') {
            require_once dirname(__DIR__).'/app/TrainingVolume.php';
            $volume=\SwimlogStandalone\TrainingVolume::load($owner,$_GET);
            if(is_wp_error($volume))http_response_code((int)($volume->get_error_data()['status']??400));
            $returnUrl='/?screen=volume';
        } elseif ($screen==='bests') {
            require_once dirname(__DIR__).'/app/PersonalBests.php';
            $bests=\SwimlogStandalone\PersonalBests::load($owner,$_GET);
            if(is_wp_error($bests))http_response_code((int)($bests->get_error_data()['status']??400));
            $returnUrl=is_wp_error($bests)?'/?screen=bests':\SwimlogStandalone\PersonalBests::url($bests);
        } elseif ($screen==='log') {
            require_once dirname(__DIR__).'/app/WorkoutLog.php';
            $log=\SwimlogStandalone\WorkoutLog::load($owner,$_GET);
            $returnUrl=is_wp_error($log)?'/?screen=log':\SwimlogStandalone\WorkoutLog::url($log['filters'],$log['page']);
        } elseif ($screen==='events') {
            require_once dirname(__DIR__).'/app/EventList.php';
            $eventList=\SwimlogStandalone\EventList::load($owner,$_GET);
            $returnUrl='/?screen=events';
        } elseif ($screen==='goals') {
            require_once dirname(__DIR__).'/app/Goals.php';
            $goals=\SwimlogStandalone\Goals::load($owner);
            if(is_wp_error($goals)){http_response_code((int)($goals->get_error_data()['status']??400));$goalError=$goals->get_error_message();$goals=array('goals'=>array(),'default_unit'=>'m');}
            $returnUrl='/?screen=goals';
        } else {
            $calendar=\SwimlogStandalone\CalendarView::load($owner,$_GET);
            $returnUrl=is_wp_error($calendar)?'/':\SwimlogStandalone\CalendarView::url($calendar['date'],$calendar['view']);
        }
        if(isset($_GET['day'])) {
            if($screen!=='calendar'||$intentCount) { http_response_code(400); exit('Choose one day.'); }
            $dayCalendar=\SwimlogStandalone\CalendarView::load($owner,array('date'=>$_GET['day'],'view'=>'week'));
            if(is_wp_error($dayCalendar)) { http_response_code(400); exit(esc_html($dayCalendar->get_error_message())); }
            if(is_wp_error($calendar)) { http_response_code(400); exit(esc_html($calendar->get_error_message())); }
            $calendar['measurement_error']=$dayCalendar['measurement_error']??null;$calendar['days']=array($_GET['day']=>$dayCalendar['days'][$_GET['day']]);$calendar['weeks']=array();
        }
        if ((isset($_GET['edit_event'])||isset($_GET['event_result']))&&!isset($eventForm)) {
            require_once dirname(__DIR__).'/app/EventWorkflow.php';
            $operation=isset($_GET['event_result'])?'result':'edit';
            $eventForm=\SwimlogStandalone\EventWorkflow::open($owner,$_GET['event_result']??$_GET['edit_event'],$operation,$_GET);
            if (is_wp_error($eventForm)) { http_response_code((int)($eventForm->get_error_data()['status']??400)); exit(esc_html($eventForm->get_error_message())); }
        }
        if (isset($_GET['event'])) {
            require_once dirname(__DIR__).'/app/EventWorkflow.php';$eventDetail=\SwimlogStandalone\EventWorkflow::detail($owner,$_GET['event']);
            if (is_wp_error($eventDetail)) http_response_code((int)($eventDetail->get_error_data()['status']??400));
        }
        if (isset($_GET['match_plan']) && !isset($planMatchForm)) {
            if ($screen!=='calendar'||isset($_GET['plan'])||isset($_GET['workout'])||isset($_GET['edit_plan'])||isset($_GET['plan_action'])) { http_response_code(400); exit('Choose one planned workout action.'); }
            require_once dirname(__DIR__).'/app/PlanMatch.php';
            $planMatchForm=\SwimlogStandalone\PlanMatch::open($owner,$_GET['match_plan'],$_GET);
            if (is_wp_error($planMatchForm)) { http_response_code((int)($planMatchForm->get_error_data()['status']??400)); exit(esc_html($planMatchForm->get_error_message())); }
        }
        if (isset($_GET['plan_action']) && !isset($planActionForm)) {
            if ($screen!=='calendar'||isset($_GET['plan'])||isset($_GET['workout'])||isset($_GET['edit_plan'])) { http_response_code(400); exit('Choose one planned workout action.'); }
            require_once dirname(__DIR__).'/app/PlanActions.php';
            $planActionForm=\SwimlogStandalone\PlanActions::open($owner,$_GET['source_plan']??null,$_GET['plan_action'],$_GET);
            if (is_wp_error($planActionForm)) { http_response_code((int)($planActionForm->get_error_data()['status']??400)); exit(esc_html($planActionForm->get_error_message())); }
        }
        if (isset($_GET['edit_plan']) && !isset($planForm)) {
            if ($screen!=='calendar'||isset($_GET['plan'])||isset($_GET['workout'])) { http_response_code(400); exit('Choose one planned workout.'); }
            require_once dirname(__DIR__).'/app/PlanEditor.php';
            $planForm=\SwimlogStandalone\PlanEditor::open($owner,$_GET['edit_plan'],$_GET);
            if (is_wp_error($planForm)) { http_response_code((int)($planForm->get_error_data()['status']??400)); exit(esc_html($planForm->get_error_message())); }
        }
        if (isset($_GET['plan'],$_GET['workout'])) { http_response_code(400); exit('Choose one workout.'); }
        if (isset($_GET['plan'])) {
            require_once dirname(__DIR__).'/app/PlannedDetails.php';
            $plannedDetail=\SwimlogStandalone\PlannedDetails::load($owner,$_GET['plan']);
            if (is_wp_error($plannedDetail)) http_response_code((int)($plannedDetail->get_error_data()['status']??400));
        }
        if (isset($_GET['workout'])) {
            require_once dirname(__DIR__).'/app/WorkoutDetails.php';
            $workoutDetail=\SwimlogStandalone\WorkoutDetails::load($owner,$_GET['workout']);
            if (is_wp_error($workoutDetail)) http_response_code((int)($workoutDetail->get_error_data()['status']??400));
        }
    }
    require dirname(__DIR__) . '/app/home.php';
} catch (Throwable $error) {
    if (isset($action, $config['app_origin']) && $action === 'callback') Auth::loginFailure($config['app_origin']);
    http_response_code(isset($action) && $action === 'callback' ? 403 : 503);
    header('Cache-Control: no-store');
    // Never log exception text containing cookie, grant or credentials.
    error_log('Swimlog standalone: '.get_class($error).' at '.basename($error->getFile()).':'.$error->getLine().'.');
    echo 'Swim Log is unavailable or the login request expired. Return to the home page and try again.';
}

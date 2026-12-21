<?php
$healthStatuses=array('disabled'=>'Disabled','attention'=>'Needs attention','running'=>'In progress','never_run'=>'Not yet recorded','stale'=>'Last success is old','healthy'=>'Last sync succeeded');
$healthTime=static function($value){return $value===null?'No recorded event':wp_date('Y-m-d H:i:s T',(int)$value,wp_timezone());};
$countLabels=array('imported'=>'Imported','already'=>'Already present','pending'=>'Pending review','open_water_review'=>'Open-water review','failed'=>'Failed','added'=>'Added','updated'=>'Updated','skipped'=>'Skipped','duplicates'=>'Duplicates','possible_duplicates'=>'Possible duplicates','conflicts'=>'Conflicts','invalid'=>'Invalid','retry'=>'Retry','rejected'=>'Rejected','workouts'=>'Workouts','measurements'=>'Measurements');
?>
<section class="calendar-panel workout-page sync-health-panel" aria-labelledby="sync-health-title">
<div class="workout-page-heading"><h2 id="sync-health-title">Synchronization Health</h2><a class="control" href="/?screen=integrations">Data Integrations</a></div>
<p>This private, read-only summary uses the latest status recorded by Swim Log. Viewing it does not contact providers, start a sync, or change settings.</p>
<p class="detail-caption">A successful sync describes the saved job or batch result; it does not prove that an upstream provider supplied every available record. WordPress cron may be delayed. Health Connect is sent by the Android app and has no WordPress schedule.</p>
<?php if(empty($syncHealth['available'])): ?><p role="status">Synchronization health is not available in this installed Swim Log version.</p>
<?php elseif(empty($syncHealth['cards'])): ?><p role="status">No synchronization status streams are available.</p>
<?php else: foreach($syncHealth['cards']as$card): ?><section class="sync-health-card" aria-labelledby="sync-health-<?php echo esc_attr(sanitize_title($card['name'])); ?>"><h3 id="sync-health-<?php echo esc_attr(sanitize_title($card['name'])); ?>"><?php echo esc_html($card['name']); ?></h3><p><strong><?php echo esc_html($healthStatuses[$card['status']]??'Status unknown'); ?></strong> · <?php echo $card['enabled']?'Enabled':'Disabled'; ?></p>
<dl class="workout-metrics"><div><dt>Latest attempt</dt><dd><?php echo esc_html($healthTime($card['last_attempt'])); ?></dd></div><div><dt>Last full success</dt><dd><?php echo esc_html($healthTime($card['last_success'])); ?></dd></div>
<?php if(array_key_exists('last_completed_scan',$card)): ?><div><dt>Last completed scan</dt><dd><?php echo esc_html($healthTime($card['last_completed_scan'])); ?></dd></div><?php endif; ?>
<?php if(array_key_exists('last_partial_scan',$card)): ?><div><dt>Last partial scan</dt><dd><?php echo esc_html($healthTime($card['last_partial_scan'])); ?></dd></div><?php endif; ?>
<div><dt>Next scheduled task</dt><dd><?php echo esc_html($healthTime($card['next_scheduled'])); ?></dd></div></dl>
<?php if($card['counts']): ?><h4>Last recorded outcome counts</h4><ul class="sync-health-counts"><?php foreach($card['counts']as$key=>$count): ?><li><?php echo esc_html(($countLabels[$key]??'Other').': '.(int)$count); ?></li><?php endforeach; ?></ul><?php endif; ?></section><?php endforeach; endif; ?>
<p class="detail-caption">Provider credentials, raw errors, external identifiers, individual measurements, workout routes and heart-rate samples are not displayed.</p>
</section>

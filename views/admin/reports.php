<?php
defined('FORUM_APP') || exit;
?>
<?php [$total,$present,$absent]=AttendanceClass::totals($active); ?>
<a class="back" href="?p=admin">← Dashboard</a>
<div class="title"><h2><?=h($event['title'])?></h2><button class="dark print">Print report</button></div>
<p><?=schedule($event)?> · <?=h($event['status'])?></p>
<section class="panel">
<h3>Attendance report</h3>
<p><?=$total?> confirmed · <?=$event['capacity']?> capacity · <?=$event['capacity']-$total?> seats available</p>
<p><?=$present?> present · <?=$absent?> absent · <?=$total-$present-$absent?> unmarked · <?=$total?round(100*$present/$total,1).'%':'—'?> attendance</p>
<?php require __DIR__.'/attendees.php'; ?>
<?php if(!$total): ?>No active registrations.<?php elseif($event['status']==='Published' && strtotime($event['starts'])>time()): ?>
Attendance opens at the scheduled start time.
<?php endif ?>
</section>

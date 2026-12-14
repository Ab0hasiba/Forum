<?php
defined('FORUM_APP') || exit;
?>
<a class="back" href="?p=admin">← Dashboard</a>
<section class="panel editor">
<h2>Edit event</h2>
<form method="post" class="stack">
<?php token('save') ?>
<label>Title<input name="title" required maxlength="140" value="<?=h($event['title']??'')?>"></label>
<label>Description<textarea name="description" rows="4" required><?=h($event['description']??'')?></textarea></label>
<label>Location<input name="location" required value="<?=h($event['location']??'')?>"></label>
<label>Capacity<input name="capacity" type="number" max="2147483647" min="<?=max(1,count($active))?>" required value="<?=h($event['capacity']??'')?>"></label>
<?php foreach(['starts','ends'] as $key): ?>
<label><?=ucfirst($key)?> (<?=h(date_default_timezone_get())?>)<input type="datetime-local" name="<?=$key?>" required value="<?=h($_POST[$key]??($eid?date('Y-m-d\TH:i',strtotime($event[$key])):''))?>"></label>
<?php endforeach ?>
<?php foreach(['category'=>CATEGORIES,'status'=>['Draft','Published','Cancelled']] as $key=>$options): ?>
<label><?=ucfirst($key)?><select name="<?=$key?>">
<?php foreach($options as $option): ?><option <?=($event[$key]??'')===$option?'selected':''?> <?=$active && $option==='Draft'?'disabled':''?>><?=$option?></option><?php endforeach ?>
</select></label>
<?php endforeach ?>
<fieldset><legend class="fs-6">Cover image</legend>
<?php foreach(range(0,5) as $i): ?>
<label><input type="radio" name="image" value="<?=$i?>" <?=($event['image']??0)==$i?'checked':''?>><img width="85" height="54" src="assets/images/events/<?=$i?>.jpg" alt="Cover <?=$i+1?>"></label>
<?php endforeach ?></fieldset>
<button class="primary">Save event</button>
</form>
<?php if($eid && !$rows): ?><form class="mt-3 confirm" method="post"><?php token('delete') ?><button class="soft">Delete event</button></form>
<?php elseif($rows): ?><p class="mt-3 mb-0">This event has registration history. To close it, choose Cancelled and save.</p><?php endif ?>
</section>

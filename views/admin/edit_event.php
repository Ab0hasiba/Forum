<?php
defined('FORUM_APP') || exit;
?>
<a class="back" href="?p=admin">← Dashboard</a>
<section class="panel editor">
<h2>Edit event</h2>
<form method="post" class="stack" enctype="multipart/form-data">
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
<label>Upload a cover (optional)
 <input type="file" name="cover" accept="image/jpeg,image/png" aria-describedby="cover-help"></label>
<small id="cover-help">JPEG or PNG, up to 1 MB and 4096 × 4096. A new upload replaces the current cover.</small>
<img id="preview" width="180" height="105" alt="Cover preview" <?=empty($event['cover_version'])?'hidden':'src="'.h(coverUrl($event)).'"'?>>
<?php if (!empty($event['cover_version'])): ?>
<label><input type="checkbox" name="remove_cover" value="1"> Remove uploaded cover and use preset</label>
<?php endif ?>
<fieldset><legend class="fs-6">Preset cover</legend>
<?php foreach(range(0,5) as $i): ?>
<label><input type="radio" name="image" value="<?=$i?>" <?=($event['image']??0)==$i?'checked':''?>><img width="85" height="54" src="assets/images/events/<?=$i?>.jpg" alt="Cover <?=$i+1?>"></label>
<?php endforeach ?></fieldset>
<div id="save-feedback" hidden>
 <progress id="cover-progress" aria-label="Cover upload" max="100" value="0" hidden></progress>
 <span role="status" aria-live="polite" id="save-status"></span>
</div>
<button class="primary">Save event</button>
</form>
<?php if($eid && !$rows): ?><form class="mt-3 confirm" method="post"><?php token('delete') ?><button class="soft">Delete event</button></form>
<?php elseif($rows): ?><p class="mt-3 mb-0">This event has registration history. To close it, choose Cancelled and save.</p><?php endif ?>
</section>

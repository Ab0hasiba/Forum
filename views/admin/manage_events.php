<?php
defined('FORUM_APP') || exit;
$upcoming=$past=[];
foreach ($events as $item) {
    if (strtotime($item['ends'])<time()) $past[]=$item;
    else $upcoming[]=$item;
}
if (!$events): ?><p class="panel">Add your first event to start taking registrations.</p><?php endif ?>
<?php foreach (array_merge($upcoming,array_reverse($past)) as $e): ?>
<div class="panel rowline admin-event">
<img src="assets/images/events/<?=(int)$e['image']?>.jpg" alt="">
<div class="summary">
<span class="state <?=strtolower(h($e['status']))?>"><?=h($e['status'])?></span>
<h3><?=h($e['title'])?></h3>
<?=whenEvent($e,'D, M j, Y · g:i A')?> · <?=h($e['location'])?>
</div>
<div class="seats"><?=$e['booked']?> / <?=$e['capacity']?> booked
<progress aria-label="Booked seats" value="<?=(int)$e['booked']?>" max="<?=(int)$e['capacity']?>"></progress></div>
<div class="actions"><a class="soft" href="?p=edit&id=<?=$e['id']?>">Edit</a>
<a class="dark" href="?p=report&id=<?=$e['id']?>">Attendees & report</a></div>
</div>
<?php endforeach ?>

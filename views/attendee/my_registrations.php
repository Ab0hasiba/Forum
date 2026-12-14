<?php
defined('FORUM_APP') || exit;
?>
<?php foreach(array_reverse($bookings) as $b): $e=$events[$b['event_id']]; ?>
<div class="panel rowline">
<div><h3><a href="?p=detail&id=<?=$e['id']?>"><?=h($e['title'])?></a></h3>
<?=schedule($e)?> · <?=!$b['active'] || $e['status']==='Cancelled'?'Cancelled':h($b['mark']??'Confirmed')?> · <?=$e['capacity']-$e['booked']?> seats left</div>
<?php if($b['active']): ?><a class="soft" href="?p=ticket&id=<?=$e['id']?>">View confirmation</a><?php endif ?>
</div>
<?php endforeach ?>

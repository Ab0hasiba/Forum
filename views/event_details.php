<?php
defined('FORUM_APP') || exit;
$isTicket=$page==='ticket';
$open=$event['status']==='Published' && strtotime($event['starts'])>time();
$remaining=$event['capacity']-$event['booked']; ?>
<a class="back" href="<?=$admin?'?p=admin':($isTicket?'?p=mine':'./')?>">← <?=$admin?'Dashboard':($isTicket?'My registrations':'Discover')?></a>
<section class="panel detail">
<?php if(!$isTicket): ?><img src="<?=h(coverUrl($event))?>" alt=""><?php endif ?>
<div>
<div class="tag"><?=$isTicket?'Forum · Registration confirmation':h($event['category'])?></div>
<h2><?=h($event['title'])?></h2>
<p><?=icon('date')?> <?=schedule($event)?></p>
<p><?=icon('place')?> <?=h($event['location'])?></p>
<?php if($event['status']!=='Published'): ?><h3>Event <?=h(strtolower($event['status']))?></h3><?php endif ?>
<?php if($isTicket): ?>
<?php require __DIR__.'/attendee/confirmation.php'; ?>
<?php else: ?>
<p><?=nl2br(h($event['description']))?></p>
<?php if (!$open && $event['status']==='Published'): ?>
<p><b><?=strtotime($event['ends'])>time()?'In progress':'Event ended'?></b> · Registration closed</p>
<?php else: ?>
<p><b>Free</b> · <span id="seats" aria-live="polite"><?=$remaining?> of <?=$event['capacity']?> seats available</span></p>
<button type="button" hidden class="soft mb-3" id="refresh-seats" data-open="<?=(int)$open?>" data-remaining="<?=$remaining?>" data-id="<?=$eid?>">Refresh availability</button>
<?php endif ?>
<?php if($admin): ?><a class="dark" href="?p=report&id=<?=$eid?>">Manage attendees</a>
<?php elseif($ticket): ?><a class="dark" href="?p=ticket&id=<?=$eid?>">View confirmation</a>
<?php elseif($open && !$remaining): ?><b>Event full</b>
<?php elseif($open && !$user): ?><a class="primary" href="?p=login&id=<?=$eid?>">Sign in to register</a>
<?php elseif($open): ?><form method="post"><?php token('book') ?><button class="primary">Register for free</button></form>
<?php endif; endif ?>
<?php if($ticket && !$admin && $open): ?>
<form method="post" class="mt-3 confirm"><?php token('cancel') ?><button class="soft">Cancel registration</button></form>
<?php endif ?>
</div></section>

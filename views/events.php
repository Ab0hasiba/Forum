<?php
defined('FORUM_APP') || exit;
$upcoming=array_values(array_filter($events,fn($e)=>$e['status']==='Published' && strtotime($e['starts'])>time()));
$slides=array_slice($upcoming,0,3);
if ($slides): ?>
<section class="hero" aria-label="Featured events">
<?php foreach($slides as $index=>$e): ?>
<article <?= $index?'hidden':'' ?>>
<img src="assets/images/events/<?= (int)$e['image']?>.jpg" alt="">
<div class="copy">
<div class="eyebrow"><b></b> Featured <?=h($e['category'])?></div>
<h1><?=h($e['title'])?></h1>
<div class="facts"><span><?=icon('date')?> <?=whenEvent($e,'F j, Y')?></span><span><?=icon('place')?> <?=h($e['location'])?></span></div>
<a class="primary" href="?p=detail&id=<?=$e['id']?>">View event <?=icon('right')?></a>
</div>
</article>
<?php endforeach ?>
<?php if(count($slides)>1): ?>
<div class="controls">
<?php foreach($slides as $i=>$s): ?><button class="dot" aria-label="Show event <?=$i+1?>" aria-pressed="<?=$i?'false':'true'?>"></button><?php endforeach ?>
<button class="arrow" aria-label="Previous event"><?=icon('left')?></button>
<button class="arrow" aria-label="Next event"><?=icon('right')?></button>
</div>
<?php endif ?>
</section>
<?php endif ?>
<div class="title"><h2>Upcoming events</h2>
<label class="search"><?=icon('search')?><input type="search" placeholder="Search events" aria-label="Search events"></label></div>
<div class="filters">
<?php foreach(array_merge(['All'],CATEGORIES) as $category): ?>
<button aria-pressed="<?=$category==='All'?'true':'false'?>" data-category="<?=$category?>"><?=$category==='All'?'All events':$category.'s'?></button>
<?php endforeach ?>
</div>
<div class="grid">
<?php foreach($upcoming as $e):
$remaining=$e['capacity']-$e['booked']; ?>
<a class="event" data-type="<?=h($e['category'])?>" href="?p=detail&id=<?=$e['id']?>">
<div class="poster"><img src="assets/images/events/<?=(int)$e['image']?>.jpg" alt="">
<div class="stamp"><?=whenEvent($e,'M')?><strong><?=whenEvent($e,'d')?></strong></div></div>
<div class="info">
<div class="tag"><?=h($e['category'])?></div>
<h3><?=h($e['title'])?></h3>
<p><?=icon('date')?> <?=whenEvent($e,'D, M j · g:i A')?></p>
<p><?=icon('place')?> <?=h($e['location'])?></p>
<div class="bottom"><?=icon('people')?> <?=$remaining?$remaining.' seats left':'Full'?><strong>Free</strong></div>
</div></a>
<?php endforeach ?>
</div>
<p id="empty" <?=$upcoming?'hidden':''?>><?=$upcoming?'No matching events. Try another search or category.':'No upcoming events yet.'?></p>

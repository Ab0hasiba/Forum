<?php
defined('FORUM_APP') || exit;
?>
<div class="title"><h2>Manage events</h2><a href="?p=edit" class="primary">+ Add event</a></div>
<p><?=count($events)?> events · <?=count(array_filter($bookings,fn($r)=>$r['active']))?> active registrations</p>
<?php require __DIR__.'/manage_events.php'; ?>
